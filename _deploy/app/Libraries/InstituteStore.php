<?php

namespace App\Libraries;

class InstituteStore
{
    /** @var array{admission_open:bool,term:string,updated_at:?string}|null */
    private static ?array $memo = null;

    public function path(): string
    {
        return WRITEPATH . 'institute.json';
    }

    /**
     * @return array{admission_open:bool,term:string,updated_at:?string}
     */
    public function read(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        $defaults = [
            'admission_open' => true,
            'term'           => '',
            'updated_at'     => null,
        ];
        if (! is_file($this->path())) {
            return self::$memo = $defaults;
        }

        $data = json_decode((string) file_get_contents($this->path()), true);
        if (! is_array($data)) {
            return self::$memo = $defaults;
        }

        return self::$memo = [
            'admission_open' => array_key_exists('admission_open', $data) ? (bool) $data['admission_open'] : true,
            'term'           => trim((string) ($data['term'] ?? '')),
            'updated_at'     => isset($data['updated_at']) ? (string) $data['updated_at'] : null,
        ];
    }

    public function admissionOpen(): bool
    {
        return $this->read()['admission_open'];
    }

    public function saveAdmission(bool $open, string $term = ''): bool
    {
        $payload = [
            'admission_open' => $open,
            'term'           => trim($term),
            'updated_at'     => date('c'),
        ];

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
