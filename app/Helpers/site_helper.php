<?php

if (! function_exists('nav_active')) {
    function nav_active(string $needle): string
    {
        $path   = trim((string) uri_string(), '/');
        $needle = trim($needle, '/');

        if ($needle === '') {
            return $path === '' ? 'is-active' : '';
        }

        if ($path === $needle || str_starts_with($path, $needle . '/')) {
            return 'is-active';
        }

        return '';
    }
}

if (! function_exists('supported_langs')) {
    function supported_langs(): array
    {
        return ['en', 'ar', 'ur'];
    }
}

if (! function_exists('current_lang')) {
    function current_lang(): string
    {
        $locale = service('request')->getLocale();

        return in_array($locale, supported_langs(), true) ? $locale : 'en';
    }
}

if (! function_exists('is_rtl')) {
    function is_rtl(): bool
    {
        return in_array(current_lang(), ['ar', 'ur'], true);
    }
}

if (! function_exists('lang_badge')) {
    function lang_badge(): string
    {
        return match (current_lang()) {
            'ar' => 'AR',
            'ur' => 'UR',
            default => 'EN',
        };
    }
}

if (! function_exists('t')) {
    function t(string $key, array $replace = [], ?string $default = null): string
    {
        $line = lang('Ui.' . $key);

        if ($line === 'Ui.' . $key && current_lang() !== 'en') {
            $line = lang('Ui.' . $key, [], 'en');
        }

        if ($line === 'Ui.' . $key) {
            $line = $default ?? $key;
        }

        foreach ($replace as $name => $value) {
            $line = str_replace('{' . $name . '}', (string) $value, $line);
        }

        return $line;
    }
}

if (! function_exists('t_link')) {
    function t_link(string $key, string $href): string
    {
        return str_replace(
            ['{link}', '{/link}'],
            ['<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">', '</a>'],
            t($key)
        );
    }
}
if (! function_exists('lang_url')) {
    function lang_url(string $locale): string
    {
        $locale = in_array($locale, supported_langs(), true) ? $locale : 'en';
        $next   = current_url();

        return base_url('lang/' . $locale) . '?next=' . rawurlencode($next);
    }
}

if (! function_exists('apply_site_locale')) {
    function apply_site_locale(\Config\Site $site): \Config\Site
    {
        $lang = current_lang();
        if ($lang === 'en') {
            return $site;
        }

        $file = APPPATH . 'Language/' . $lang . '/site_data.php';
        if (! is_file($file)) {
            return $site;
        }

        $data = require $file;
        if (! is_array($data)) {
            return $site;
        }

        foreach ($data as $prop => $value) {
            if (property_exists($site, $prop)) {
                $site->{$prop} = $value;
            }
        }

        return $site;
    }
}

if (! function_exists('site_config')) {
    function site_config(): \Config\Site
    {
        static $site = null;
        if ($site instanceof \Config\Site) {
            return $site;
        }

        return $site = (new \App\Libraries\SiteStore())->apply(apply_site_locale(config('Site')));
    }
}

if (! function_exists('admin_url')) {
    function admin_url(string $path = ''): string
    {
        $path = ltrim($path, '/');

        return base_url($path === '' ? 'admin' : 'admin/' . $path);
    }
}

if (! function_exists('brand_mark')) {
    /**
     * @param array<string, string> $svgs
     */
    function brand_mark(string $name, array $svgs = []): string
    {
        if ($svgs === []) {
            $file = APPPATH . 'Views/partials/brand_svgs.php';
            $svgs = is_file($file) ? require $file : [];
        }
        if (! empty($svgs[$name])) {
            return $svgs[$name];
        }

        $letter = function_exists('mb_substr')
            ? mb_strtoupper(mb_substr($name, 0, 1))
            : strtoupper(substr($name, 0, 1));
        $letter = htmlspecialchars($letter !== '' ? $letter : 'S', ENT_QUOTES, 'UTF-8');

        return '<svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="50" fill="#10141c"/><text x="50" y="58" text-anchor="middle" fill="#7ee0ff" font-family="Outfit,Arial,sans-serif" font-size="36" font-weight="700">' . $letter . '</text></svg>';
    }
}

if (! function_exists('asset_v')) {
    function asset_v(string $relativePath): string
    {
        static $memo = [];
        $relativePath = ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');
        if (isset($memo[$relativePath])) {
            return $memo[$relativePath];
        }
        $path = FCPATH . $relativePath;

        return $memo[$relativePath] = (string) (@filemtime($path) ?: 1);
    }
}

if (! function_exists('asset_url')) {
    function asset_url(string $relativePath): string
    {
        $relativePath = ltrim($relativePath, '/');

        return base_url($relativePath) . '?v=' . asset_v($relativePath);
    }
}

if (! function_exists('logo_url')) {
    function logo_url(): string
    {
        if (is_file(FCPATH . 'assets/img/logo.jpg')) {
            return asset_url('assets/img/logo.jpg');
        }

        return asset_url('assets/img/logo.svg');
    }
}

if (! function_exists('video_url')) {
    function video_url(string $file): string
    {
        return asset_url('assets/video/' . ltrim($file, '/'));
    }
}

if (! function_exists('video_poster')) {
    function video_poster(string $file): string
    {
        $name = pathinfo($file, PATHINFO_FILENAME) . '.jpg';
        $rel  = 'assets/img/video/' . $name;
        if (! is_file(FCPATH . $rel)) {
            return '';
        }

        return asset_url($rel);
    }
}

if (! function_exists('inst_admission_open')) {
    function inst_admission_open(): bool
    {
        return (new \App\Libraries\InstituteStore())->admissionOpen();
    }
}

if (! function_exists('inst_instructor_ready')) {
    /**
     * @param array<string, mixed> $user
     */
    function inst_instructor_ready(array $user): bool
    {
        if (($user['role'] ?? '') !== 'instructor') {
            return true;
        }

        foreach (['headline', 'bio', 'qualification', 'experience', 'desks'] as $key) {
            if (trim((string) ($user[$key] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }
}

if (! function_exists('inst_local_input')) {
    function inst_local_input(?string $datetime): string
    {
        if ($datetime === null || $datetime === '') {
            return '';
        }
        $ts = strtotime($datetime);

        return $ts ? date('Y-m-d\TH:i', $ts) : '';
    }
}

if (! function_exists('inst_cert_progress')) {
    /**
     * @return array{total:int,submitted:int,need:int,finalDone:bool,eligible:bool,issued:bool,issued_at:?string}
     */
    function inst_cert_progress(int $studentId, int $courseId, ?string $issuedAt = null): array
    {
        $db    = db_connect();
        $tasks = $db->table('institute_assignments')
            ->where('course_id', $courseId)
            ->orderBy('due_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $total = count($tasks);
        $ids   = array_map(static fn ($row) => (int) $row['id'], $tasks);
        $finalId = $ids === [] ? 0 : (int) $tasks[$total - 1]['id'];
        $submitted = 0;
        $finalDone = false;
        if ($ids !== []) {
            $rows = $db->table('institute_submissions')
                ->where('student_id', $studentId)
                ->whereIn('assignment_id', $ids)
                ->get()
                ->getResultArray();
            $submitted = count($rows);
            foreach ($rows as $row) {
                if ((int) $row['assignment_id'] === $finalId) {
                    $finalDone = true;
                    break;
                }
            }
        }
        $need      = $total < 1 ? 0 : (int) ceil($total * 0.7);
        $issued    = $issuedAt !== null && $issuedAt !== '';
        $eligible  = $total > 0 && $submitted >= $need && $finalDone;

        return [
            'total'      => $total,
            'submitted'  => $submitted,
            'need'       => $need,
            'finalDone'  => $finalDone,
            'eligible'   => $eligible,
            'issued'     => $issued,
            'issued_at'  => $issued ? $issuedAt : null,
        ];
    }
}

if (! function_exists('inst_desk_progress')) {
    /**
     * @return array{pct:int,modules:int,modulesDone:int,briefs:int,briefsDone:int,held:int,present:int,cert:array<string,mixed>}
     */
    function inst_desk_progress(int $studentId, int $courseId, ?string $issuedAt = null): array
    {
        $db    = db_connect();
        $cert  = inst_cert_progress($studentId, $courseId, $issuedAt);
        $mods  = $db->table('institute_modules')->where('course_id', $courseId)->countAllResults();
        $done  = 0;
        if ($mods > 0) {
            $done = (int) $db->table('institute_module_done')
                ->join('institute_modules', 'institute_modules.id = institute_module_done.module_id')
                ->where('institute_modules.course_id', $courseId)
                ->where('institute_module_done.user_id', $studentId)
                ->countAllResults();
        }
        $held = $db->table('institute_classes')
            ->where('course_id', $courseId)
            ->whereIn('status', ['ended', 'live'])
            ->countAllResults();
        $present = 0;
        if ($held > 0) {
            $present = count($db->table('institute_attendance')
                ->select('institute_attendance.class_id')
                ->join('institute_classes', 'institute_classes.id = institute_attendance.class_id')
                ->where('institute_attendance.user_id', $studentId)
                ->where('institute_classes.course_id', $courseId)
                ->whereIn('institute_classes.status', ['ended', 'live'])
                ->groupBy('institute_attendance.class_id')
                ->get()
                ->getResultArray());
        }

        $parts = [];
        $parts[] = $mods > 0 ? (int) round(100 * $done / $mods) : null;
        $parts[] = $cert['total'] > 0 ? (int) round(100 * $cert['submitted'] / $cert['total']) : null;
        $parts[] = $held > 0 ? (int) round(100 * $present / $held) : null;
        $parts   = array_values(array_filter($parts, static fn ($n) => $n !== null));
        $pct     = $parts === [] ? 0 : (int) round(array_sum($parts) / count($parts));
        if ($cert['issued']) {
            $pct = 100;
        }

        return [
            'pct'         => min(100, $pct),
            'modules'     => $mods,
            'modulesDone' => $done,
            'briefs'      => $cert['total'],
            'briefsDone'  => $cert['submitted'],
            'held'        => $held,
            'present'     => $present,
            'cert'        => $cert,
        ];
    }
}

if (! function_exists('inst_when')) {
        function inst_when(?string $datetime, string $format = 'D, j M Y · H:i T'): string
    {
        if ($datetime === null || $datetime === '') {
            return '';
        }
        $ts = strtotime($datetime);

        return $ts ? date($format, $ts) : $datetime;
    }
}

if (! function_exists('st_icon')) {
    function st_icon(string $name): string
    {
        $paths = [
            'megaphone' => '<path d="M3 10v4h2l8 5V5L5 10H3z"/><path d="M19 8a4 4 0 0 1 0 8"/><path d="M7 14v4a2 2 0 0 0 2 2h1"/>',
            'search'    => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 5 5"/>',
            'monitor'   => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
            'palette'   => '<path d="M12 3a9 9 0 1 0 0 18h.5a2.5 2.5 0 0 0 0-5H14a3 3 0 0 1 3-3 9 9 0 0 0-5-10z"/><circle cx="7.5" cy="10" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="13.5" cy="7.5" r="1"/>',
            'spark'     => '<path d="M12 2v4M12 18v4M4.9 4.9l2.9 2.9M16.2 16.2l2.9 2.9M2 12h4M18 12h4M4.9 19.1l2.9-2.9M16.2 7.8l2.9-2.9"/><circle cx="12" cy="12" r="3.2"/>',
            'box'       => '<path d="M3 8.5 12 3l9 5.5v8L12 22 3 16.5v-8z"/><path d="M12 12v10M3 8.5 12 12l9-3.5"/>',
            'ads'       => '<path d="M4 19V5l10 7-10 7z"/><path d="M20 5v14"/>',
            'headset'   => '<path d="M4 12a8 8 0 0 1 16 0"/><path d="M4 12v5a2 2 0 0 0 2 2h1v-7H6a2 2 0 0 0-2 2zM20 12v5a2 2 0 0 1-2 2h-1v-7h1a2 2 0 0 1 2 2z"/>',
            'target'    => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="1.2"/>',
            'map'       => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.2"/>',
            'rocket'    => '<path d="M12 3c4 3 6 7 6 11 0 2-1 4-3 5l-3 2-3-2c-2-1-3-3-3-5 0-4 2-8 6-11z"/><circle cx="12" cy="11" r="2"/>',
            'check'     => '<path d="M20 6 9 17l-5-5"/>',
            'shield'    => '<path d="M12 3 5 6v6c0 5 3.2 7.8 7 9 3.8-1.2 7-4 7-9V6l-7-3z"/>',
            'clock'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
            'quote'     => '<path d="M8 17H4c0-4 2-7 5-8V6H4v11zm12 0h-4c0-4 2-7 5-8V6h-5v11z"/>',
            'pen'       => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/>',
            'camera'    => '<path d="M4 8h3l2-2h6l2 2h3v11H4V8z"/><circle cx="12" cy="13" r="3.4"/>',
            'users'     => '<circle cx="9" cy="8" r="3"/><path d="M3.5 19c.8-3 2.8-4.5 5.5-4.5S13.7 16 14.5 19"/><circle cx="17" cy="8.5" r="2.2"/><path d="M16 14.6c2 .4 3.6 1.6 4.2 4.4"/>',
            'store'     => '<path d="M4 10V20h16V10"/><path d="M3 7h18l-1.2 3H4.2L3 7z"/><path d="M10 20v-6h4v6"/>',
            'heart'     => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.5A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
            'globe'     => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 3 3.8 6 3.8 9s-1.3 6-3.8 9c-2.5-3-3.8-6-3.8-9S9.5 6 12 3z"/>',
            'file'      => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>',
            'layers'    => '<path d="M12 3 3 8l9 5 9-5-9-5z"/><path d="M3 12l9 5 9-5"/><path d="M3 16l9 5 9-5"/>',
            'flag'      => '<path d="M5 21V4"/><path d="M5 4h11l-2 3.5L16 11H5"/>',
            'mail'      => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4 7 8 6 8-6"/>',
            'phone'     => '<path d="M6.5 4.5h3l1.2 3.2-1.8 1.2a12 12 0 0 0 6.2 6.2l1.2-1.8 3.2 1.2v3A2 2 0 0 1 17.5 19 15 15 0 0 1 5 6.5a2 2 0 0 1 1.5-2Z"/>',
            'calendar'  => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M8 3v4M16 3v4M3.5 10h17"/>',
            'lock'      => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
            'book'      => '<path d="M5 5.5A2.5 2.5 0 0 1 7.5 3H20v16H7.5A2.5 2.5 0 0 0 5 21.5z"/><path d="M5 5.5v16"/>',
            'list'      => '<path d="M9 7h11M9 12h11M9 17h11"/><circle cx="5" cy="7" r="1"/><circle cx="5" cy="12" r="1"/><circle cx="5" cy="17" r="1"/>',
            'chat'      => '<path d="M5 18 3 21V7a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3H8z"/>',
            'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V6a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v1M3 12h18"/>',
            'warning'   => '<path d="M12 4 3 19h18L12 4z"/><path d="M12 9v5M12 16.5v.5"/>',
            'arrow'     => '<path d="M7 17 17 7"/><path d="M8 7h9v9"/>',
            'eye'       => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
            'eyeOff'    => '<path d="M3 3l18 18"/><path d="M10.6 10.6A2 2 0 0 0 12 14a2 2 0 0 0 1.4-.6"/><path d="M9.9 5.1A11 11 0 0 1 12 5c6.5 0 10 7 10 7a16 16 0 0 1-3.2 4.1"/><path d="M6.1 6.1A16 16 0 0 0 2 12s3.5 7 10 7a10 10 0 0 0 3.2-.5"/>',
            'mic'       => '<path d="M12 3a3 3 0 0 1 3 3v6a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3z"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
            'micOff'    => '<path d="M9 9v0a3 3 0 0 0 3 3"/><path d="M15 9V6a3 3 0 0 0-4.2-2.7"/><path d="M12 15a3 3 0 0 1-3-3V9"/><path d="M5 11a7 7 0 0 0 8 6.7M19 11a7 7 0 0 1-1.2 3.9M12 18v3M3 3l18 18"/>',
            'videoOff'  => '<path d="M3 3l18 18"/><path d="M10.5 6H17a2 2 0 0 1 2 2v3l3-2v8"/><path d="M7 7H5a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h10"/>',
            'hand'      => '<path d="M8 13V6.5a1.5 1.5 0 0 1 3 0V12"/><path d="M11 11.5V5.5a1.5 1.5 0 0 1 3 0V12"/><path d="M14 11V7.5a1.5 1.5 0 0 1 3 0V14c0 4-2 6-5 6h-1c-3.5 0-6-2.2-6-6v-3.5a1.5 1.5 0 0 1 3 0V13"/>',
            'share'     => '<rect x="3" y="8" width="12" height="12" rx="2"/><path d="M9 4h10v10"/><path d="M19 4 11 12"/>',
            'grid'      => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
            'board'     => '<rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 21h8M12 18v3M8 9h8M8 13h5"/>',
            'smile'     => '<circle cx="12" cy="12" r="9"/><path d="M8 10h.01M16 10h.01M8.5 14.5S10 16.5 12 16.5s3.5-2 3.5-2"/>',
            'panel'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M15 4v16"/>',
            'send'      => '<path d="M3 11 21 3 13 21l-2-8z"/>',
        ];

        $inner = $paths[$name] ?? $paths['spark'];

        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
    }
}
