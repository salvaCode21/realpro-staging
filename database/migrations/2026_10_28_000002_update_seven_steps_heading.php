<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 28 Oct 2026 -- owner's direct instruction: the Seven Steps section heading, dropped from
// display when the old text carousel was swapped for the real swipe deck earlier the same day,
// is restored as a real heading bar (see Landing.vue's new #seven-steps wrapper) and its text
// changed from "Seven steps to get started with WeGrowTogetherr" to
// "Seven Steps with WeGrowTogetherr" (corrected from an intermediate "...Journey with..." draft
// per the owner's own follow-up). Updates the existing `seven_steps.heading`
// landing_content_blocks row in place -- same admin-editable block, new value, not a new row.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('landing_content_blocks')
            ->where('section', 'seven_steps')
            ->where('block_key', 'heading')
            ->update(['value' => 'Seven Steps with WeGrowTogetherr', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('landing_content_blocks')
            ->where('section', 'seven_steps')
            ->where('block_key', 'heading')
            ->update(['value' => 'Seven steps to get started with WeGrowTogetherr', 'updated_at' => now()]);
    }
};
