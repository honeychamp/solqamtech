<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Institute extends BaseConfig
{
    public string $adminEmail = 'info@solqamtech.com';

    public string $adminPassword = 'SohailQamar@1969';

    /**
     * Public meet.jit.si shows ads and may drop — set institute.jitsiDomain in .env
     * to your self-hosted Jitsi (recommended) or 8x8 JaaS domain when ready.
     */
    public string $jitsiDomain = 'meet.jit.si';

    /** Full 40–60 min lecture webm (one file) — keep under host PHP upload_max_filesize too */
    public int $maxRecordingMb = 600;

    public function __construct()
    {
        parent::__construct();

        $domain = trim((string) (env('institute.jitsiDomain') ?: ''));
        if ($domain !== '') {
            $this->jitsiDomain = preg_replace('#^https?://#', '', $domain) ?: $this->jitsiDomain;
            $this->jitsiDomain = rtrim($this->jitsiDomain, '/');
        }

        $email = trim((string) (env('institute.adminEmail') ?: ''));
        if ($email !== '') {
            $this->adminEmail = $email;
        }
        $pass = (string) (env('institute.adminPassword') ?: '');
        if ($pass !== '') {
            $this->adminPassword = $pass;
        }
    }

    public int $loginWindowSeconds = 900;

    public int $loginMaxAttempts = 8;

    public int $joinEarlyMinutes = 15;

    /**
     * Six launch courses — 4 weeks each. Live Q&A is weekly; recorded work sits on the briefs.
     *
     * @var array<string, array{track: string, perWeek: int, modules: list<string>}>
     */
    public array $catalog = [
        'freelancing-basics' => [
            'track'   => 'track1H',
            'perWeek' => 3,
            'modules' => [
                'Week 1 — What freelancing is, platforms, picking a skill, market research; profile, photo, bio, Payoneer or local bank, account safety',
                'Week 2 — Gig title, description, packages, samples, keywords; Upwork proposals, cover letters, job filters',
                'Week 3 — Client talk, requirements, revisions, disputes; rates, deadlines, a working schedule',
                'Week 4 — Reviews, repeat clients, profile ranking, withdrawing money; live profile and five proposals as the final brief',
            ],
        ],
        'graphic-design' => [
            'track'   => 'track2H',
            'perWeek' => 3,
            'modules' => [
                'Week 1 — Colour, type, layout; Canva posts, stories, templates',
                'Week 2 — Photoshop: layers, selection, masking, photo editing',
                'Week 3 — Illustrator: vector, pen tool, logo, business card, flyer',
                'Week 4 — Ads, thumbnails, a portfolio a client can open; final brief: one brand kit (logo + 3 designs)',
            ],
        ],
        'video-editing' => [
            'track'   => 'track3H',
            'perWeek' => 3,
            'modules' => [
                'Week 1 — Resolution, fps, cuts, transitions, text, music in CapCut',
                'Week 2 — Premiere Pro: timeline, trimming, multi-track, shortcuts',
                'Week 3 — Noise removal, voiceover, colour; Reels and Shorts',
                'Week 4 — YouTube intro/outro, thumbnails, export, a Fiverr gig; final brief: 1 Reel + 1 YouTube cut',
            ],
        ],
        'ecommerce-ebay-amazon-shopify' => [
            'track'   => 'track4H',
            'perWeek' => 3,
            'modules' => [
                'Week 1 — Dropshipping vs wholesale, trending products, margin, suppliers',
                'Week 2 — eBay and Amazon: account, listing, photos, pricing, shipping policy',
                'Week 3 — Shopify store, Payoneer, courier, international shipping, returns',
                'Week 4 — Ads, search hygiene, customer service, account safety; final brief: 10 listings or one live store',
            ],
        ],
        'ai-tools-for-work' => [
            'track'   => 'track5H',
            'perWeek' => 2,
            'modules' => [
                'Week 1 — What AI can and cannot do, common tools, writing a useful prompt',
                'Week 2 — Blog and social posts, translation, summaries, fact-checking; images, thumbnails, voice tools',
                'Week 3 — Replies, product copy, email, spreadsheets; small automations (forms, sheets, reminders)',
                'Week 4 — Freelance gigs that use AI, mistakes and ethics; final brief: one business AI workflow',
            ],
        ],
        'spoken-english' => [
            'track'   => 'track6H',
            'perWeek' => 4,
            'modules' => [
                'Week 1 — Basic grammar, tenses, pronunciation, everyday sentences',
                'Week 2 — Introductions, questions, phone talk, vocabulary',
                'Week 3 — Emails, messages, meetings, client talk',
                'Week 4 — CV, mock interview, a 3-minute presentation; final test in the live room',
            ],
        ],
    ];
}
