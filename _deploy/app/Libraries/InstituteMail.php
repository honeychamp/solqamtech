<?php

namespace App\Libraries;

class InstituteMail
{
    public function send(string $to, string $subject, string $body): void
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if (str_contains($host, 'localhost') || str_starts_with($host, '127.0.0.1')) {
            log_message('notice', 'Institute email skipped on local host: ' . $subject);

            return;
        }

        $cfg = config('Email');
        if ($cfg->protocol !== 'smtp' || $cfg->SMTPHost === '' || $cfg->SMTPUser === '' || $cfg->SMTPPass === '') {
            log_message('notice', 'Institute email skipped (SMTP not fully configured): ' . $subject);

            return;
        }

        $email = service('email');
        $email->clear(true);
        $email->setFrom($cfg->fromEmail, $cfg->fromName ?: 'SolqamTech Institute');
        $email->setTo($to);
        $email->setSubject($subject);
        $email->setMessage($body);

        try {
            if (! $email->send()) {
                log_message('error', 'Institute email failed: ' . $subject);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Institute email error: ' . $e->getMessage());
        }
    }

    public function accountPending(array $user): void
    {
        $role = ($user['role'] ?? '') === 'instructor' ? 'instructor' : 'student';

        $this->send(
            $user['email'],
            'SolqamTech Institute: signed in — desk pending approval',
            "Hello {$user['name']},\n\nYour {$role} account is signed in. The dashboard stays closed until an admin approves it.\n\n" . base_url('institute/dashboard') . "\n"
        );

        $admin = config('Institute')->adminEmail;
        $this->send(
            $admin,
            "New {$role} pending approval",
            "{$user['name']} ({$user['email']}) registered as a {$role} and is waiting for approval.\n\n" . admin_url() . "\n"
        );
    }

    public function accountApproved(array $user): void
    {
        $this->send(
            $user['email'],
            'SolqamTech Institute: account approved',
            "Hello {$user['name']},\n\nYour account is approved. Your dashboard is open.\n\n" . base_url('institute/dashboard') . "\n"
        );
    }

    public function instructorPending(array $user): void
    {
        $this->accountPending($user);
    }

    public function instructorApproved(array $user): void
    {
        $this->accountApproved($user);
    }

    public function classReminder(array $user, string $courseTitle, string $classTitle, string $startsAt, int $classId): void
    {
        $this->send(
            $user['email'],
            'SolqamTech Institute: class scheduled — ' . $classTitle,
            "Hello {$user['name']},\n\nA live class was scheduled for {$courseTitle}.\n{$classTitle}\nStarts: {$startsAt}\n\nJoin: " . base_url('institute/classroom/' . $classId) . "\n"
        );
    }

    public function certificateIssued(array $user, string $courseTitle, int $enrollmentId): void
    {
        $this->send(
            $user['email'],
            'SolqamTech Institute: certificate issued — ' . $courseTitle,
            "Hello {$user['name']},\n\nA certificate for {$courseTitle} is on your Institute desk. It is issued after the final brief and 70% of weekly briefs — not a job or income promise.\n\n" . base_url('institute/certificate/' . $enrollmentId) . "\n"
        );
    }

    public function recordingReady(array $user, string $title): void
    {
        $this->send(
            $user['email'],
            'SolqamTech Institute: class recording uploaded',
            "Hello {$user['name']},\n\nA recording for “{$title}” is now in the Institute library.\n\n" . base_url('institute/dashboard') . "\n"
        );
    }
}
