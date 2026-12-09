<?php

namespace App\Libraries;

use Config\Site;

class SiteStore
{
    /** @var array<string, mixed>|null */
    private static ?array $memo = null;

    public function path(): string
    {
        return WRITEPATH . 'site.json';
    }

    /**
     * @return array<string, mixed>
     */
    public function read(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        if (! is_file($this->path())) {
            return self::$memo = [];
        }

        $data = json_decode((string) file_get_contents($this->path()), true);

        return self::$memo = is_array($data) ? $data : [];
    }

    public function forgetMemo(): void
    {
        self::$memo = null;
    }

    public function apply(Site $site): Site
    {
        $data = $this->read();
        foreach (['email', 'phone', 'whatsapp', 'address', 'hours', 'fromEmail', 'notifyEmail'] as $key) {
            if (! empty($data[$key]) && is_string($data[$key])) {
                $site->{$key} = $data[$key];
            }
        }
        if (! empty($data['social']) && is_array($data['social'])) {
            $site->social = array_merge($site->social, array_map('strval', $data['social']));
        }
        if (array_key_exists('brands', $data) && is_array($data['brands'])) {
            $site->brands = $this->normalizeBrands($data['brands']);
        }
        if (array_key_exists('videos', $data) && is_array($data['videos'])) {
            $site->videos = $this->normalizeVideos($data['videos']);
        }

        return $site;
    }

    /**
     * @return list<array{name: string, note: string}>
     */
    public function brands(?Site $fallback = null): array
    {
        $data = $this->read();
        if (array_key_exists('brands', $data) && is_array($data['brands'])) {
            return $this->normalizeBrands($data['brands']);
        }

        $site = $fallback ?? config(Site::class);

        return $this->normalizeBrands($site->brands);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function save(array $input): bool
    {
        $current = $this->read();
        $email   = strtolower(trim((string) ($input['email'] ?? '')));
        $payload = [
            'email'       => $email,
            'fromEmail'   => $email,
            'notifyEmail' => $email,
            'phone'       => trim((string) ($input['phone'] ?? '')),
            'whatsapp'    => preg_replace('/\D+/', '', (string) ($input['whatsapp'] ?? '')) ?: '',
            'address'     => trim((string) ($input['address'] ?? '')),
            'hours'       => trim((string) ($input['hours'] ?? '')),
            'social'      => [
                'linkedin'  => trim((string) ($input['linkedin'] ?? '')),
                'instagram' => trim((string) ($input['instagram'] ?? '')),
                'facebook'  => trim((string) ($input['facebook'] ?? '')),
                'tiktok'    => trim((string) ($input['tiktok'] ?? '')),
            ],
            'updated_at'  => date('c'),
        ];

        if (array_key_exists('brands', $input) && is_array($input['brands'])) {
            $payload['brands'] = $this->normalizeBrands($input['brands']);
        } elseif (isset($current['brands']) && is_array($current['brands'])) {
            $payload['brands'] = $this->normalizeBrands($current['brands']);
        }
        if (array_key_exists('videos', $input) && is_array($input['videos'])) {
            $payload['videos'] = $this->normalizeVideos($input['videos']);
        } elseif (isset($current['videos']) && is_array($current['videos'])) {
            $payload['videos'] = $this->normalizeVideos($current['videos']);
        }

        return $this->write($payload);
    }

    /**
     * @param list<array<string, mixed>> $brands
     */
    public function saveBrands(array $brands): bool
    {
        $payload               = $this->read();
        $payload['brands']     = $this->normalizeBrands($brands);
        $payload['updated_at'] = date('c');

        return $this->write($payload);
    }

    /**
     * @return list<array{id: string, title: string, caption: string, file: string, tag: string, in: float, dur: float}>
     */
    public function videos(?Site $fallback = null): array
    {
        $data = $this->read();
        if (array_key_exists('videos', $data) && is_array($data['videos'])) {
            return $this->normalizeVideos($data['videos']);
        }

        $site = $fallback ?? config(Site::class);

        return $this->normalizeVideos($site->videos);
    }

    /**
     * @param list<array<string, mixed>> $videos
     */
    public function saveVideos(array $videos): bool
    {
        $payload               = $this->read();
        $payload['videos']     = $this->normalizeVideos($videos);
        $payload['updated_at'] = date('c');

        return $this->write($payload);
    }

    /**
     * @param array<int, mixed> $brands
     *
     * @return list<array{name: string, note: string}>
     */
    public function normalizeBrands(array $brands): array
    {
        $out = [];
        foreach ($brands as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim(strip_tags((string) ($row['name'] ?? '')));
            $note = trim(strip_tags((string) ($row['note'] ?? '')));
            if ($name === '') {
                continue;
            }
            $out[] = [
                'name' => function_exists('mb_substr') ? mb_substr($name, 0, 80) : substr($name, 0, 80),
                'note' => function_exists('mb_substr') ? mb_substr($note, 0, 120) : substr($note, 0, 120),
            ];
            if (count($out) >= 24) {
                break;
            }
        }

        return $out;
    }

    /**
     * @param array<int, mixed> $videos
     *
     * @return list<array{id: string, title: string, caption: string, file: string, tag: string, in: float, dur: float}>
     */
    public function normalizeVideos(array $videos): array
    {
        $out = [];
        foreach ($videos as $row) {
            if (! is_array($row)) {
                continue;
            }
            $file = basename(str_replace('\\', '/', trim((string) ($row['file'] ?? ''))));
            if ($file === '' || str_contains($file, '..')) {
                continue;
            }
            if (! preg_match('/^[A-Za-z0-9._-]+\.(mp4|webm)$/', $file)) {
                continue;
            }
            $title = trim(strip_tags((string) ($row['title'] ?? '')));
            if ($title === '') {
                $title = pathinfo($file, PATHINFO_FILENAME);
            }
            $id = trim(strip_tags((string) ($row['id'] ?? '')));
            if ($id === '' || ! preg_match('/^[A-Za-z0-9_-]+$/', $id)) {
                $id = pathinfo($file, PATHINFO_FILENAME);
            }
            $dur = (float) ($row['dur'] ?? 6.5);
            $in  = (float) ($row['in'] ?? 0.2);
            $out[] = [
                'id'      => function_exists('mb_substr') ? mb_substr($id, 0, 40) : substr($id, 0, 40),
                'title'   => function_exists('mb_substr') ? mb_substr($title, 0, 80) : substr($title, 0, 80),
                'caption' => function_exists('mb_substr') ? mb_substr(trim(strip_tags((string) ($row['caption'] ?? ''))), 0, 240) : substr(trim(strip_tags((string) ($row['caption'] ?? ''))), 0, 240),
                'file'    => $file,
                'tag'     => function_exists('mb_substr') ? mb_substr(trim(strip_tags((string) ($row['tag'] ?? ''))), 0, 40) : substr(trim(strip_tags((string) ($row['tag'] ?? ''))), 0, 40),
                'in'      => max(0, min(30, $in)),
                'dur'     => max(1, min(90, $dur > 0 ? $dur : 6.5)),
            ];
            if (count($out) >= 8) {
                break;
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function write(array $payload): bool
    {
        $ok = file_put_contents(
            $this->path(),
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        ) !== false;
        if ($ok) {
            self::$memo = $payload;
        }

        return $ok;
    }
}
