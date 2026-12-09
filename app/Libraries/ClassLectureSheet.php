<?php

namespace App\Libraries;

use App\Models\InstituteAttendanceModel;
use App\Models\InstituteLiveAskModel;
use App\Models\InstituteMessageModel;

/**
 * Builds an Excel lecture sheet focused on what the instructor taught.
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
        $classId = (int) ($class['id'] ?? 0);
        if ($classId < 1) {
            return null;
        }

        // Refresh latest transcript fields before export
        $fresh = model(\App\Models\InstituteClassModel::class)->withCourse($classId);
        if (is_array($fresh)) {
            $class = array_merge($class, $fresh);
        }

        $digest = new LectureDigest();
        $raw    = trim((string) ($class['lecture_transcript'] ?? ''));
        if ($raw === '') {
            // Fallback: host-only chat lines as spoken/taught notes the instructor typed
            $bits = [];
            foreach (model(InstituteMessageModel::class)->forClass($classId, 0, true, 0) as $msg) {
                if (($msg['kind'] ?? '') === 'host') {
                    $bits[] = trim((string) ($msg['body'] ?? ''));
                }
            }
            $raw = trim(implode("\n", array_filter($bits)));
        }

        $digested = $digest->digest($raw);
        $points   = $digested['points'];
        if ($points === [] && trim((string) ($class['lecture_points'] ?? '')) !== '') {
            foreach (preg_split('/\n+/', (string) $class['lecture_points']) ?: [] as $line) {
                $line = trim($line, " \t•\-");
                if ($line !== '') {
                    $points[] = $line;
                }
            }
        }

        // Persist digest so admin UI / re-download stay stable
        model(\App\Models\InstituteClassModel::class)->update($classId, [
            'lecture_transcript' => $digested['transcript'] !== '' ? $digested['transcript'] : ($class['lecture_transcript'] ?? null),
            'lecture_points'     => $points !== [] ? implode("\n", $points) : ($class['lecture_points'] ?? null),
        ]);

        $safe = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($class['title'] ?? 'class')) ?: 'class';
        $safe = trim($safe, '-') ?: 'class';
        $file = $classId . '_' . $safe . '_' . date('Ymd_His') . '.xls';
        $path = $this->dir() . DIRECTORY_SEPARATOR . $file;

        $rows = $this->rows($class, $digested['transcript'], $points);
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
        $note     = new InstituteNotify();
        $note->toCourseStudents($courseId, 'report', $title, $body, $url);
        $note->toAdmins('report', $title, $body, 'admin/recordings', $courseId);
        $instructor = (int) ($class['instructor_id'] ?? 0);
        if ($instructor > 0) {
            $note->toUser($instructor, 'report', $title, $body, $url, $courseId);
        }
    }

    /**
     * @param array<string, mixed> $class
     * @param list<string>        $points
     *
     * @return list<list<string>>
     */
    private function rows(array $class, string $transcript, array $points): array
    {
        $classId = (int) $class['id'];
        $rows    = [];
        $rows[]  = ['SolqamTech Institute — lecture sheet (what was taught)'];
        $rows[]  = ['Class', (string) ($class['title'] ?? '')];
        $rows[]  = ['Course', (string) ($class['course_title'] ?? '')];
        $rows[]  = ['Instructor', (string) ($class['instructor_name'] ?? '')];
        $rows[]  = ['Started', (string) ($class['starts_at'] ?? '')];
        $rows[]  = ['Ended', (string) ($class['ends_at'] ?? date('Y-m-d H:i:s'))];
        $rows[]  = [];

        $rows[] = ['WHAT WAS TAUGHT — main points from the instructor lecture'];
        if ($points === []) {
            $rows[] = ['(No spoken lecture transcript was captured. Instructor should allow mic captions during class, or type host chat notes.)'];
        } else {
            $n = 1;
            foreach ($points as $point) {
                $rows[] = [(string) $n, $point];
                $n++;
            }
        }

        $rows[] = [];
        $rows[] = ['FULL LECTURE TRANSCRIPT (from instructor voice / host notes)'];
        if ($transcript === '') {
            $rows[] = ['(Empty — enable lecture captions in the live room so speech becomes text.)'];
        } else {
            foreach (preg_split('/\n+/', $transcript) ?: [] as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $rows[] = [$line];
                }
            }
        }

        if (! empty($class['agenda'])) {
            $rows[] = [];
            $rows[] = ['Planned agenda'];
            $rows[] = [(string) $class['agenda']];
        }

        // Light appendix — not the main content
        $asks = model(InstituteLiveAskModel::class)->forClass($classId, true, 0);
        $answered = array_values(array_filter($asks, static fn ($a) => ! empty($a['answer'])));
        if ($answered !== []) {
            $rows[] = [];
            $rows[] = ['Live Q&A answered in class'];
            foreach ($answered as $ask) {
                $rows[] = [
                    (string) ($ask['name'] ?? ''),
                    (string) ($ask['body'] ?? ''),
                    'Answer: ' . (string) ($ask['answer'] ?? ''),
                ];
            }
        }

        $present = 0;
        foreach (model(InstituteAttendanceModel::class)->roster($classId) as $row) {
            if (($row['role'] ?? '') === 'student' && ($row['admit_status'] ?? '') === 'admitted') {
                $present++;
            }
        }
        $rows[] = [];
        $rows[] = ['Attendance summary'];
        $rows[] = ['Students admitted/present (count)', (string) $present];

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
            $head = $i === 0
                || str_starts_with((string) ($row[0] ?? ''), 'WHAT WAS')
                || str_starts_with((string) ($row[0] ?? ''), 'FULL LECTURE')
                || in_array((string) ($row[0] ?? ''), ['Planned agenda', 'Live Q&A answered in class', 'Attendance summary'], true);
            $out .= '<Row' . ($head ? ' ss:StyleID="h"' : '') . '>';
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
