<?php

namespace App\Libraries;

use App\Models\InstituteAttendanceModel;
use App\Models\InstituteEnrollmentModel;
use App\Models\InstituteLiveAskModel;
use App\Models\InstituteMessageModel;
use App\Models\InstitutePollModel;
use App\Models\InstituteUserModel;

/**
 * Builds an Excel-friendly spreadsheet of what happened in a live class.
 */
class ClassLectureSheet
{
    public function dir(): string
    {
        $dir = WRITEPATH . 'institute' . DIRECTORY_SEPARATOR . 'reports';
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        return $dir;
    }

    /**
     * @param array<string, mixed> $class
     *
     * @return array{path: string, filename: string, url: string}|null
     */
    public function build(array $class): ?array
    {
        $classId  = (int) ($class['id'] ?? 0);
        $courseId = (int) ($class['course_id'] ?? 0);
        if ($classId < 1) {
            return null;
        }

        $safe = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($class['title'] ?? 'class')) ?: 'class';
        $safe = trim($safe, '-') ?: 'class';
        $file = $classId . '_' . $safe . '_' . date('Ymd_His') . '.xls';
        $path = $this->dir() . DIRECTORY_SEPARATOR . $file;

        $rows = $this->rows($class);
        $xml  = $this->toSpreadsheetMl($rows);
        if (file_put_contents($path, $xml) === false) {
            return null;
        }

        return [
            'path'     => $path,
            'filename' => $file,
            'url'      => 'institute/recordings/report/' . $classId,
        ];
    }

    public function latestForClass(int $classId): ?string
    {
        $files = glob($this->dir() . DIRECTORY_SEPARATOR . $classId . '_*.xls') ?: [];
        if ($files === []) {
            return null;
        }
        rsort($files);

        return $files[0];
    }

    /**
     * @param array<string, mixed> $class
     */
    public function notifyEveryone(array $class, string $url): void
    {
        $courseId = (int) ($class['course_id'] ?? 0);
        $title    = t('institute.lectureSheetTitle', ['class' => (string) ($class['title'] ?? '')]);
        $body     = t('institute.lectureSheetBody', ['class' => (string) ($class['title'] ?? '')]);
        $note = new InstituteNotify();
        // Students + hosts (instructor + admins) — one notice each role path
        $note->toCourseStudents($courseId, 'report', $title, $body, $url);
        $note->toClassHosts($class, 'report', $title, $body, $url);
    }

    /**
     * @param array<string, mixed> $class
     *
     * @return list<list<string>>
     */
    private function rows(array $class): array
    {
        $classId  = (int) $class['id'];
        $courseId = (int) $class['course_id'];
        $rows     = [];
        $rows[]   = ['SolqamTech Institute — lecture sheet'];
        $rows[]   = ['Class', (string) ($class['title'] ?? '')];
        $rows[]   = ['Course', (string) ($class['course_title'] ?? '')];
        $rows[]   = ['Instructor', (string) ($class['instructor_name'] ?? '')];
        $rows[]   = ['Started', (string) ($class['starts_at'] ?? '')];
        $rows[]   = ['Ended', (string) ($class['ends_at'] ?? date('Y-m-d H:i:s'))];
        $rows[]   = ['Room', (string) ($class['room_code'] ?? '')];
        $rows[]   = [];
        $rows[]   = ['Section', 'Who', 'Role', 'When', 'Detail'];

        foreach (model(InstituteAttendanceModel::class)->roster($classId) as $row) {
            if (($row['role'] ?? '') === 'admin' && empty($row['joined_at'])) {
                continue;
            }
            $detail = 'admit=' . ($row['admit_status'] ?? '') . '; present=' . (! empty($row['present']) ? 'yes' : 'no');
            $rows[] = ['Attendance', (string) ($row['name'] ?? ''), (string) ($row['role'] ?? ''), (string) ($row['joined_at'] ?? ''), $detail];
            if (! empty($row['left_at'])) {
                $rows[] = ['Leave', (string) ($row['name'] ?? ''), (string) ($row['role'] ?? ''), (string) $row['left_at'], 'left class'];
            }
        }

        $messages = model(InstituteMessageModel::class)->forClass($classId, 0, true, 0);
        foreach ($messages as $msg) {
            $rows[] = [
                'Chat',
                (string) ($msg['name'] ?? ''),
                (string) ($msg['kind'] ?? 'public'),
                (string) ($msg['created_at'] ?? ''),
                (string) ($msg['body'] ?? ''),
            ];
        }

        $asks = model(InstituteLiveAskModel::class)->forClass($classId, true, 0);
        foreach ($asks as $ask) {
            $detail = (string) ($ask['body'] ?? '');
            if (! empty($ask['answer'])) {
                $detail .= ' | Answer: ' . $ask['answer'];
            }
            $rows[] = [
                'Live Q&A',
                (string) ($ask['name'] ?? ''),
                (string) ($ask['status'] ?? ''),
                (string) ($ask['created_at'] ?? ''),
                $detail,
            ];
        }

        $poll = model(InstitutePollModel::class)->payload($classId, 0);
        if (! empty($poll['question'])) {
            $opts = [];
            foreach ($poll['options'] ?? [] as $i => $opt) {
                $votes = $poll['votes'][$i] ?? 0;
                $opts[] = $opt . ' (' . $votes . ')';
            }
            $rows[] = [
                'Poll',
                'class',
                (string) ($poll['status'] ?? ''),
                '',
                (string) $poll['question'] . ' — ' . implode('; ', $opts),
            ];
        }

        if (! empty($class['agenda'])) {
            $rows[] = ['Agenda', '', '', '', (string) $class['agenda']];
        }
        if (! empty($class['recap_notes'])) {
            $rows[] = ['Recap', '', '', '', (string) $class['recap_notes']];
        }

        $students = model(InstituteEnrollmentModel::class)->studentsForCourse($courseId);
        $rows[]   = [];
        $rows[]   = ['Enrolled students'];
        foreach ($students as $student) {
            $rows[] = [
                'Enrolment',
                (string) ($student['name'] ?? ''),
                'student',
                (string) ($student['enrolled_at'] ?? $student['created_at'] ?? ''),
                (string) ($student['email'] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * @param list<list<string>> $rows
     */
    private function toSpreadsheetMl(array $rows): string
    {
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $out .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" '
            . 'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
            . '<Styles><Style ss:ID="h"><Font ss:Bold="1"/></Style></Styles>'
            . '<Worksheet ss:Name="Lecture"><Table>';

        foreach ($rows as $i => $row) {
            $out .= '<Row' . ($i === 0 || ($row[0] ?? '') === 'Section' ? ' ss:StyleID="h"' : '') . '>';
            foreach ($row as $cell) {
                $text = htmlspecialchars((string) $cell, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $type = is_numeric($cell) && $cell !== '' ? 'Number' : 'String';
                $out .= '<Cell><Data ss:Type="' . $type . '">' . $text . '</Data></Cell>';
            }
            $out .= '</Row>';
        }

        $out .= '</Table></Worksheet></Workbook>';

        return $out;
    }
}
