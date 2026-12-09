<?php

namespace App\Libraries;

/**
 * Validate / normalize classroom recordings so downloads are playable.
 */
class RecordingMedia
{
    public const MIN_BYTES = 24_576; // reject tiny stub / empty webm

    /**
     * True when file looks like a real WebM/MP4 container (not a test stub).
     */
    public function isPlayable(string $path): bool
    {
        if (! is_file($path)) {
            return false;
        }
        $size = (int) filesize($path);
        if ($size < self::MIN_BYTES) {
            return false;
        }

        $fh = fopen($path, 'rb');
        if ($fh === false) {
            return false;
        }
        $head = (string) fread($fh, 64);
        fclose($fh);
        if ($head === '') {
            return false;
        }

        // EBML / WebM
        if (str_starts_with($head, "\x1a\x45\xdf\xa3")) {
            // Stub seeds used EBML + repeated 'V' (0x56) — reject that pattern
            $sample = substr($head, 4);
            if ($sample !== '' && preg_match('/^\x56{8,}/', $sample)) {
                return false;
            }
            // Real Chrome WebM includes "webm" DocType soon after EBML
            $probe = (string) file_get_contents($path, false, null, 0, 256);
            if (! str_contains($probe, 'webm') && ! str_contains($probe, 'matroska')) {
                return false;
            }

            return true;
        }

        // ISO BMFF / MP4
        if (strlen($head) >= 8 && (str_contains(substr($head, 4, 8), 'ftyp'))) {
            return true;
        }

        return false;
    }

    /**
     * Prefer H.264 MP4 for Windows Players when ffmpeg is available.
     *
     * @return array{filename:string,mime:string,size:int}|null
     */
    public function preferMp4(string $dir, string $filename, string $mime): ?array
    {
        $src = $dir . DIRECTORY_SEPARATOR . $filename;
        if (! is_file($src) || ! str_contains(strtolower($mime . $filename), 'webm')) {
            return null;
        }

        $ffmpeg = $this->ffmpegBin();
        if ($ffmpeg === '') {
            return null;
        }

        $base = pathinfo($filename, PATHINFO_FILENAME);
        $outName = $base . '.mp4';
        $out = $dir . DIRECTORY_SEPARATOR . $outName;
        $cmd = $ffmpeg
            . ' -y -i ' . escapeshellarg($src)
            . ' -c:v libx264 -pix_fmt yuv420p -preset veryfast -crf 23'
            . ' -c:a aac -b:a 128k -movflags +faststart '
            . escapeshellarg($out) . ' 2>&1';
        @exec($cmd, $lines, $code);
        if ($code !== 0 || ! is_file($out) || filesize($out) < self::MIN_BYTES) {
            if (is_file($out)) {
                @unlink($out);
            }

            return null;
        }

        @unlink($src);

        return [
            'filename' => $outName,
            'mime'     => 'video/mp4',
            'size'     => (int) filesize($out),
        ];
    }

    public function downloadName(array $row): string
    {
        $base = preg_replace('/[^\w.\-]+/', '_', (string) ($row['title'] ?: $row['original_name'] ?: 'lecture')) ?: 'lecture';
        $base = rtrim($base, '._-');
        $file = (string) ($row['filename'] ?? '');
        $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (! in_array($ext, ['webm', 'mp4', 'mkv'], true)) {
            $mime = strtolower((string) ($row['mime'] ?? ''));
            $ext  = str_contains($mime, 'mp4') ? 'mp4' : 'webm';
        }

        return $base . '.' . $ext;
    }

    public function contentType(array $row): string
    {
        $mime = trim((string) ($row['mime'] ?? ''));
        if ($mime !== '' && $mime !== 'application/octet-stream') {
            return $mime;
        }
        $ext = strtolower(pathinfo((string) ($row['filename'] ?? ''), PATHINFO_EXTENSION));

        return match ($ext) {
            'mp4' => 'video/mp4',
            'mkv' => 'video/x-matroska',
            default => 'video/webm',
        };
    }

    private function ffmpegBin(): string
    {
        $where = trim((string) shell_exec('where ffmpeg 2>NUL'));
        if ($where !== '') {
            $line = strtok($where, "\r\n");

            return $line !== false ? $line : '';
        }
        $which = trim((string) shell_exec('command -v ffmpeg 2>/dev/null'));

        return $which;
    }
}
