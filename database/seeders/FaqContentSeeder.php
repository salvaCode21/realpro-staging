<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// FAQ content -- hand-authored from the owner's own FAQ_Content.xlsx (22 Oct 2026), same
// treatment as GuidanceContentSeeder: this is a one-time, hand-maintained content set, not a
// recurring bulk import like the KR/Property xlsx files, so it becomes a seeder rather than a
// DataImportController upload route.
//
// Source structure (owner's own spec, see CLAUDE.md): col B = main field (home listing this
// question belongs to), col C = question, col D = one or more content paragraphs shown one
// "page" at a time with a "...more..." tab between them and a "...back to {field}..." tab
// after the last, col E = sequence within the home field's own listing (blank = add at end),
// cols F/G ("secondary Tag"/"Another Tag") = 0-2 cross-cutting tags: a tag matching one of the
// 6 main fields appends this question to the END of that field's own listing (in addition to
// its home field, never removing it from there); the tag "Why WeGrowTogetherr" has no main
// field of its own -- it is pulled together only by the top-nav "WHAT IS UNIQUE" shortcut.
//
// Raw source value -> canonical name normalization applied during parsing (not stored here,
// already baked into faq_content_data.php): 'FAQ' (the template's own example row) -> General;
// 'General '/'Finance '/'Property Queries '/'Property Queries' -> trimmed + 'Property Queries'
// -> 'Property Related'; 'legal' -> 'Legal'; 'Why WeGrowTogetherr' as a col B *main field*
// value -> 'What is Unique' (its home field), while keeping 'Why WeGrowTogetherr' itself as
// that question's own cross-tag too, since these rows are inherently "why WeGrowTogetherr"
// content filed under the "What is Unique" main field.
class FaqContentSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('faq_answer_blocks')->delete();
        DB::table('faq_questions')->delete();

        $rows = include database_path('data/faq_content_data.php');

        foreach ($rows as $row) {
            $questionId = (string) Str::uuid();
            DB::table('faq_questions')->insert([
                'id' => $questionId,
                'main_field' => $row['main_field'],
                'question' => $row['question'],
                'home_sequence' => $row['sequence'],
                'secondary_tags' => empty($row['tags']) ? null : json_encode($row['tags']),
                'is_active' => $row['active'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($row['blocks'] as $i => $body) {
                DB::table('faq_answer_blocks')->insert([
                    'id' => (string) Str::uuid(),
                    'faq_question_id' => $questionId,
                    'position' => $i + 1,
                    'body' => $body,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
