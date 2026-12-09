<?php

namespace App\Libraries;

/**
 * Turns raw spoken lecture transcript into cleaned text + key teaching points for Excel.
 */
class LectureDigest
{
    /**
     * @return array{transcript: string, points: list<string>}
     */
    public function digest(string $raw): array
    {
        $clean = $this->cleanTranscript($raw);
        $points = $this->extractPoints($clean);

        return [
            'transcript' => $clean,
            'points'     => $points,
        ];
    }

    public function cleanTranscript(string $raw): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $raw);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;
        $lines = [];
        foreach (preg_split('/\n+/', trim($text)) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $this->isFiller($line)) {
                continue;
            }
            $lines[] = $line;
        }

        return trim(implode("\n", $lines));
    }

    /**
     * @return list<string>
     */
    public function extractPoints(string $clean): array
    {
        if ($clean === '') {
            return [];
        }

        $chunks = preg_split('/(?<=[.!?۔؟])\s+|\n+/u', $clean) ?: [];
        $scored = [];
        foreach ($chunks as $chunk) {
            $s = trim($chunk, " \t\"'“”");
            if ($s === '' || $this->isFiller($s)) {
                continue;
            }
            $len = mb_strlen($s);
            if ($len < 28) {
                continue;
            }
            $score = min(40, (int) floor($len / 8));
            if (preg_match('/\b(important|remember|key|step|first|second|third|always|never|must|example|tip|note|matlab|yani|zaroori|yaad|pehle|dosra|teesa|مثال|مهم|تذكر|خطوة)\b/iu', $s)) {
                $score += 12;
            }
            if (preg_match('/^\d+[\).\-\:]/', $s) || preg_match('/\b(week|module|brief|assignment|gig|listing|profile)\b/iu', $s)) {
                $score += 6;
            }
            $scored[] = ['t' => $s, 's' => $score];
        }

        usort($scored, static fn ($a, $b) => $b['s'] <=> $a['s']);
        $out = [];
        $seen = [];
        foreach ($scored as $row) {
            $key = mb_strtolower(mb_substr($row['t'], 0, 48));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $row['t'];
            if (count($out) >= 35) {
                break;
            }
        }

        // Keep roughly lecture order for readability: re-sort by first appearance
        usort($out, static function ($a, $b) use ($clean) {
            $ia = mb_stripos($clean, $a);
            $ib = mb_stripos($clean, $b);
            $ia = $ia === false ? PHP_INT_MAX : $ia;
            $ib = $ib === false ? PHP_INT_MAX : $ib;

            return $ia <=> $ib;
        });

        return $out;
    }

    private function isFiller(string $s): bool
    {
        $t = mb_strtolower(trim($s));
        if ($t === '') {
            return true;
        }
        if (mb_strlen($t) < 12 && preg_match('/^(ok|okay|haan|han|ji|yes|no|nahi|hmm+|uh+|um+|acha|theek|hello|hi|thanks|thank you|bye)[\s!.]*$/u', $t)) {
            return true;
        }

        return (bool) preg_match('/^(can you hear|mute|unmute|share screen|one second|hold on)\b/u', $t);
    }
}
