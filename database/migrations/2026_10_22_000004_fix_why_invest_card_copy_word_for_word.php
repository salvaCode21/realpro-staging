<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Owner demanded word-for-word compliance with Instruct_Claude_22Oct26.docx's landing-page
// link table, 22 Oct 2026. Re-checking migration 2026_10_22_000003's own card copy against the
// table's exact cell text (not my earlier paraphrase of it) found 2 real literal mismatches:
// card_1_text had "terms and conditions" where the table literally says "term and conditions"
// (a grammar "fix" I made unasked), and card_3_text restructured the back half of the sentence
// ("chronologically recorded via blockchain technology" vs. the table's own "chronologically
// block chain technology records") well beyond the one harmless typo fix
// ("non-tamper able" -> "non-tamperable") that migration's own comment claimed was the only
// change. Corrected both to the table's exact wording, keeping only that one spacing fix.
return new class extends Migration
{
    public function up(): void
    {
        $updates = [
            ['why_invest', 'card_1_text', 'Start with a small share in a recurring income generating property in co-ownership with like-minded members in consensus with term and conditions of investment.'],
            ['why_invest', 'card_3_text', 'A real time algorithm driven consensus engine online with direct control of members with a complete digital audit trail with time-stamped, non-tamperable and chronologically block chain technology records.'],
        ];
        foreach ($updates as [$section, $key, $value]) {
            DB::table('landing_content_blocks')
                ->where('section', $section)->where('block_key', $key)
                ->update(['value' => $value, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Intentionally left as the corrected, word-for-word text on rollback too -- the
        // "down" of a copy fix is another copy fix, not a reversion to the known-wrong text.
    }
};
