<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Config\Institute;

class InstituteDeskRemainderSeeder extends Seeder
{
    public function run()
    {
        if (! $this->db->fieldExists('level', 'institute_courses')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $catalog = config(Institute::class)->catalog ?? [];
        $courses = [];
        foreach ($this->db->table('institute_courses')->get()->getResultArray() as $row) {
            $courses[$row['slug']] = $row;
        }

        foreach ($courses as $slug => $course) {
            $id = (int) $course['id'];
            $modules = $catalog[$slug]['modules'] ?? [];
            foreach ($modules as $i => $title) {
                $exists = $this->db->table('institute_modules')
                    ->where('course_id', $id)
                    ->where('title', $title)
                    ->get()
                    ->getRowArray();
                if (is_array($exists)) {
                    continue;
                }
                $this->db->table('institute_modules')->insert([
                    'course_id'  => $id,
                    'sort'       => $i + 1,
                    'title'      => $title,
                    'created_at' => $now,
                ]);
            }
        }

        $this->seedAssignments($courses, $now);
    }

    /**
     * @param array<string, array<string, mixed>> $courses
     */
    private function seedAssignments(array $courses, string $now): void
    {
        $items = [
            'freelancing-basics' => [
                ['title' => 'Live profile and five proposals', 'days' => 28, 'body' => 'Submit the URL of your Fiverr or Upwork profile and the text of five proposals you sent (or would send). Do not invent reviews or earnings.'],
            ],
            'graphic-design' => [
                ['title' => 'Brand kit — logo plus three designs', 'days' => 28, 'body' => 'One logo and three matching pieces (post, story, or card). Name the colours and type. This is practice, not a print-ready guarantee.'],
            ],
            'video-editing' => [
                ['title' => 'One Reel and one YouTube cut', 'days' => 28, 'body' => 'Links or file notes for 1 Reel and 1 YouTube cut you edited. Write the export settings. No view-count claim.'],
            ],
            'ecommerce-ebay-amazon-shopify' => [
                ['title' => 'Ten listings or one live store', 'days' => 28, 'body' => 'Either ten listing drafts (title, price, shipping) or a Shopify URL. No sales or ACOS figure.'],
            ],
            'ai-tools-for-work' => [
                ['title' => 'One business AI workflow', 'days' => 28, 'body' => 'Name the tools, the prompts, and the human check. One workflow a small business could run this week.'],
            ],
            'spoken-english' => [
                ['title' => 'Mock interview notes', 'days' => 28, 'body' => 'A short CV paragraph and the outline of your 3-minute presentation for week 4. The test itself is in the live room.'],
            ],
        ];

        $keep = [];
        foreach ($items as $briefs) {
            foreach ($briefs as $item) {
                $keep[] = $item['title'];
            }
        }
        if ($keep !== []) {
            $this->db->table('institute_assignments')->whereNotIn('title', $keep)->delete();
        }

        foreach ($items as $slug => $briefs) {
            $course = $courses[$slug] ?? null;
            if (! is_array($course)) {
                continue;
            }
            foreach ($briefs as $item) {
                $exists = $this->db->table('institute_assignments')
                    ->where('course_id', (int) $course['id'])
                    ->where('title', $item['title'])
                    ->get()
                    ->getRowArray();
                if (is_array($exists)) {
                    continue;
                }
                $this->db->table('institute_assignments')->insert([
                    'course_id'  => (int) $course['id'],
                    'class_id'   => null,
                    'title'      => $item['title'],
                    'body'       => $item['body'],
                    'due_at'     => date('Y-m-d H:i:s', strtotime('+' . (int) $item['days'] . ' days') ?: time()),
                    'created_at' => $now,
                ]);
            }
        }
    }
}
