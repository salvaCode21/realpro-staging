<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remove emoji from admin-editable site content (landing blocks + FAQ).
 *
 * - Icon slots that still hold one of the original seeded emoji are switched to the
 *   equivalent Bootstrap Icons class, which ContentIcon.vue renders as a font icon.
 *   Icon slots an admin has since changed are left alone.
 * - Every other text value has emoji (plus their joiner / variation-selector
 *   characters) stripped and the leftover spacing tidied. Wording is unchanged.
 *
 * Plain text symbols used as content (✓ ✔ ✕ ✗ ★ → etc.) are deliberately kept.
 */
return new class extends Migration
{
    private const EMOJI = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{2712}\x{2719}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{20E3}]/u';

    private const ICONS = [
        'why_invest' => [
            'card_1_icon' => ['📈', 'bi-graph-up-arrow'],
            'card_2_icon' => ['🌆', 'bi-buildings'],
            'card_3_icon' => ['💻', 'bi-laptop'],
            'card_4_icon' => ['🛡', 'bi-shield-check'],
        ],
        'how_different' => [
            'card_1_icon' => ['🗳', 'bi-check2-square'],
            'card_2_icon' => ['🧩', 'bi-puzzle'],
            'card_3_icon' => ['🚪', 'bi-door-open'],
            'card_4_icon' => ['💬', 'bi-chat-dots'],
        ],
        'growth_story' => [
            'product_1_emoji' => ['🏠', 'bi-house-door'],
            'product_2_emoji' => ['🔑', 'bi-key'],
            'product_3_emoji' => ['🧩', 'bi-puzzle'],
            'product_4_emoji' => ['💰', 'bi-cash-coin'],
            'product_5_emoji' => ['🤝', 'bi-people'],
            'product_6_emoji' => ['🏁', 'bi-flag'],
            'product_7_emoji' => ['🚪', 'bi-door-open'],
            'product_8_emoji' => ['🔁', 'bi-arrow-repeat'],
        ],
    ];

    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('landing_content_blocks')) {
            foreach (self::ICONS as $section => $blocks) {
                foreach ($blocks as $key => [$emoji, $icon]) {
                    $row = DB::table('landing_content_blocks')->where('section', $section)->where('block_key', $key)->first();
                    if ($row && $this->strip((string) $row->value) === '' && str_contains((string) $row->value, $emoji)) {
                        DB::table('landing_content_blocks')->where('id', $row->id)->update(['value' => $icon, 'updated_at' => $now]);
                    }
                }
            }
            $this->cleanTable('landing_content_blocks', ['label', 'value']);
        }

        if (Schema::hasTable('faq_questions')) {
            $this->cleanTable('faq_questions', ['question']);
        }
        if (Schema::hasTable('faq_answer_blocks')) {
            $this->cleanTable('faq_answer_blocks', ['body']);
        }
    }

    public function down(): void
    {
        // Content cleanup only; the removed emoji are not restored.
    }

    private function cleanTable(string $table, array $cols): void
    {
        $hasUpdated = Schema::hasColumn($table, 'updated_at');
        foreach (DB::table($table)->get() as $row) {
            $changes = [];
            foreach ($cols as $col) {
                $v = $row->$col ?? null;
                if (! is_string($v) || ! preg_match(self::EMOJI, $v)) {
                    continue;
                }
                $clean = $this->strip($v);
                if ($clean !== '' && $clean !== $v) {
                    $changes[$col] = $clean;
                }
            }
            if ($changes) {
                if ($hasUpdated) {
                    $changes['updated_at'] = now();
                }
                DB::table($table)->where('id', $row->id)->update($changes);
            }
        }
    }

    private function strip(string $v): string
    {
        $e = substr(self::EMOJI, 1, -2); // the bare character class
        // Emoji opening a line: drop it with the space after it.
        $v = preg_replace('/(^|\n)(?:'.$e.')+[ \t]*/u', '$1', $v);
        // Any other emoji: drop it with the space before it. Other spacing is untouched.
        $v = preg_replace('/[ \t]*(?:'.$e.')+/u', '', $v);

        return trim($v);
    }
};
