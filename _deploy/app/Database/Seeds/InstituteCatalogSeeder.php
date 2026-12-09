<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Config\Institute;

class InstituteCatalogSeeder extends Seeder
{
    public function run()
    {
        $now  = date('Y-m-d H:i:s');
        $admin = $this->db->table('institute_users')->where('role', 'admin')->get()->getRowArray();
        $instructorId = (int) ($admin['id'] ?? 1);

        $keep = array_keys(config(Institute::class)->catalog);
        if ($keep !== []) {
            $this->db->table('institute_courses')->whereNotIn('slug', $keep)->delete();
        }

        $courses = $this->courses();
        $courseIds = [];
        foreach ($courses as $course) {
            $row = $this->db->table('institute_courses')->where('slug', $course['slug'])->get()->getRowArray();
            $payload = [
                'instructor_id'  => $instructorId,
                'title'          => $course['title'],
                'slug'           => $course['slug'],
                'summary'        => $course['summary'],
                'description'    => $course['description'],
                'level'          => $course['level'],
                'hours'          => $course['hours'],
                'language'       => $course['language'],
                'prerequisites'  => $course['prerequisites'],
                'outcomes'       => $course['outcomes'],
                'track'          => $course['track'],
                'status'         => 'published',
                'updated_at'     => $now,
            ];
            if (is_array($row)) {
                $this->db->table('institute_courses')->where('id', $row['id'])->update($payload);
                $courseIds[$course['slug']] = (int) $row['id'];
            } else {
                $payload['created_at'] = $now;
                $this->db->table('institute_courses')->insert($payload);
                $courseIds[$course['slug']] = (int) $this->db->insertID();
            }
        }

        if ($this->db->tableExists('institute_classes')) {
            $this->db->table('institute_classes')->emptyTable();
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function courses(): array
    {
        $need = 'Approved student account. A browser that can join Jitsi. Pakistan time on the class card. Thirty minutes of practice on the days there is no live room.';
        $lang = 'English';

        return [
            [
                'slug'          => 'freelancing-basics',
                'title'         => 'Freelancing Basics',
                'summary'       => 'Four weeks to a live Fiverr or Upwork profile and a first gig or proposal — platforms, gigs, clients, and money out.',
                'description'   => "This desk is practical. Theory stays short so you leave with a profile a client can open.\n\nWeek 1 — What freelancing is, Fiverr, Upwork, Freelancer, picking a skill, market research; then the account: photo, bio, Payoneer or a local bank, safety.\nWeek 2 — Gig title, description, packages, samples, keywords. Upwork proposals, cover letters, job filters.\nWeek 3 — Client talk, requirements, revisions, staying out of disputes. Rates, deadlines, a schedule you can keep.\nWeek 4 — Reviews, repeat clients, profile ranking, tax and withdrawing money. Final brief: live profile and five proposals submitted on this Institute.\n\nThree sessions a week. Live Q&A once a week from the G-13/4 studio. Batch size for the live room is 30. Certificate only after the final brief and 70% of desk briefs are in — not a job promise.",
                'level'         => 'Beginner',
                'hours'         => 12,
                'language'      => $lang,
                'prerequisites' => $need,
                'outcomes'      => 'You work on a live freelancer profile and a first gig or proposal. No guaranteed clients or income.',
                'track'         => 'track1H',
            ],
            [
                'slug'          => 'graphic-design',
                'title'         => 'Graphic Design',
                'summary'       => 'Four weeks of Canva, Photoshop, and Illustrator so you can show 4–5 pieces and a small brand kit.',
                'description'   => "The end of the month is a small portfolio a client can look at — not a software tour.\n\nWeek 1 — Colour, type, layout. Canva posts, stories, templates.\nWeek 2 — Photoshop: layers, selection, masking, photo editing.\nWeek 3 — Illustrator: vector, pen tool, logo, business card, flyer.\nWeek 4 — Social ads, thumbnails, Behance or Fiverr layout, pricing. Final brief: one brand kit (logo + three designs).\n\nThree sessions a week. Live Q&A weekly. Certificate after the final brief and 70% of desk briefs.",
                'level'         => 'Beginner',
                'hours'         => 12,
                'language'      => $lang,
                'prerequisites' => $need,
                'outcomes'      => 'You leave with 4–5 pieces and a brand kit you made. No job or freelance-income promise.',
                'track'         => 'track2H',
            ],
            [
                'slug'          => 'video-editing',
                'title'         => 'Video Editing',
                'summary'       => 'CapCut and Premiere Pro for Reels, YouTube, and short ads — cuts, audio, colour, export.',
                'description'   => "You should be able to cut a Reel, a YouTube video, and a short ad yourself by week 4.\n\nWeek 1 — Resolution, fps, cuts, transitions, text, music in CapCut.\nWeek 2 — Premiere Pro timeline, trimming, multi-track, shortcuts.\nWeek 3 — Noise removal, voiceover, colour; Reels and Shorts.\nWeek 4 — YouTube intro/outro, thumbnails, export, a Fiverr gig. Final brief: one Reel and one YouTube cut.\n\nThree sessions a week. Live Q&A from Islamabad. No view-count promise.",
                'level'         => 'Beginner',
                'hours'         => 12,
                'language'      => $lang,
                'prerequisites' => $need,
                'outcomes'      => 'You edit a Reel and a YouTube cut yourself. Views and clients are not sold here.',
                'track'         => 'track3H',
            ],
            [
                'slug'          => 'ecommerce-ebay-amazon-shopify',
                'title'         => 'E-commerce (eBay, Amazon, Shopify)',
                'summary'       => 'Find a product, list it, and ship an order — eBay, Amazon, and a Shopify store in four weeks.',
                'description'   => "The point is to start an online shop workflow: research, listing, payment, courier.\n\nWeek 1 — Dropshipping vs wholesale, trending products, margin, suppliers.\nWeek 2 — eBay and Amazon accounts, listings, photos, pricing, shipping policy.\nWeek 3 — Shopify store, Payoneer, courier, international shipping, returns.\nWeek 4 — Ads, search hygiene, customer service, account safety. Final brief: ten listings or one live store.\n\nThree sessions a week. Live Q&A weekly. No sales or ACOS promise.",
                'level'         => 'Beginner',
                'hours'         => 12,
                'language'      => $lang,
                'prerequisites' => $need,
                'outcomes'      => 'You practise product research, listings, and a store setup. Sales are not guaranteed.',
                'track'         => 'track4H',
            ],
            [
                'slug'          => 'ai-tools-for-work',
                'title'         => 'AI Tools for Work',
                'summary'       => 'Prompts, content, research, images, and small automations — then a workflow a small business can actually run.',
                'description'   => "AI is treated as a desk tool: what it can do, what it invents, and where a human still checks.\n\nWeek 1 — Limits of the tools, common apps, writing a prompt that is useful.\nWeek 2 — Blog and social posts, translation, summaries, fact-checking; images, thumbnails, voice tools.\nWeek 3 — Customer replies, product copy, email, spreadsheets; automating forms, sheets, reminders.\nWeek 4 — Freelance gigs that use AI, mistakes and ethics. Final brief: one business AI workflow.\n\nTwo sessions a week. Live Q&A weekly.",
                'level'         => 'Beginner',
                'hours'         => 8,
                'language'      => $lang,
                'prerequisites' => $need,
                'outcomes'      => 'You build one AI workflow for a real set of tasks. Paid work is not promised.',
                'track'         => 'track5H',
            ],
            [
                'slug'          => 'spoken-english',
                'title'         => 'Spoken English',
                'summary'       => 'Four weeks of speaking practice for interviews and client calls — 30 minutes a day on the days there is no live room.',
                'description'   => "The live room is for speaking. Thirty minutes a day outside class is part of the desk, not optional flavour.\n\nWeek 1 — Basic grammar, tenses, pronunciation, everyday sentences.\nWeek 2 — Introductions, questions, phone talk, vocabulary.\nWeek 3 — Emails, messages, meetings, client talk.\nWeek 4 — CV, mock interview, a 3-minute presentation. Final test in the live room.\n\nFour sessions a week. Live Q&A is the class. Certificate after the final test and 70% of briefs.",
                'level'         => 'Beginner',
                'hours'         => 16,
                'language'      => $lang,
                'prerequisites' => $need . ' Thirty minutes of speaking practice on non-live days.',
                'outcomes'      => 'You practise interview and client talk. Fluency in four weeks is not promised.',
                'track'         => 'track6H',
            ],
        ];
    }
}
