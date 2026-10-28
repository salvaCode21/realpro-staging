<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// 28 Oct 2026 -- porting the "Steps to Grow" swipe-deck (built and corrected as an Artifact
// mockup first, per this project's own established workflow) into the real `seven_steps`
// landing_content_blocks section. Two real content changes, both per the owner's own direct
// instruction:
// (1) Steps 5 and 6 are swapped -- the owner's own words: "Step 5 and Step 6 are interchanged:
//     so step 6 contents card comes as Step 5. Step 5 becomes Step 6." This swaps the VALUES
//     under the existing step_5_*/step_6_* keys so every other part of the app that reads
//     `seven_steps.step_5_sub` etc. keeps working unchanged -- no key renaming.
// (2) 7 new `step_N_tag` blocks -- the swipe deck's hashtag sticker. The owner asked only for
//     Step 1's tag to be renamed ("Starttoday" -> "Let's start" -- written literally, no "#"
//     prefix per the owner's own exact wording); the other 6 are new text (the handoff's own
//     invented tags were explicitly not reused, since they didn't match our real step content).
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // -- swap step 5 <-> step 6 VALUES --
        $existing = DB::table('landing_content_blocks')
            ->where('section', 'seven_steps')
            ->whereIn('block_key', ['step_5_sub', 'step_5_caption', 'step_6_sub', 'step_6_caption'])
            ->get()->keyBy('block_key');

        $swap = [
            'step_5_sub' => 'step_6_sub',
            'step_5_caption' => 'step_6_caption',
            'step_6_sub' => 'step_5_sub',
            'step_6_caption' => 'step_5_caption',
        ];
        foreach ($swap as $fromKey => $toKey) {
            if (isset($existing[$fromKey])) {
                DB::table('landing_content_blocks')->where('id', $existing[$fromKey]->id)
                    ->update(['value' => $existing[$toKey]->value, 'updated_at' => $now]);
            }
        }

        // -- new hashtag-tag blocks, one per step --
        $tags = [
            1 => "Let's start",
            2 => '#FindYourSquad',
            3 => '#YourVoiceCounts',
            4 => '#DealLocked',
            5 => '#OnChain',
            6 => '#OwnIt',
            7 => '#GrowAndExit',
        ];
        $rows = [];
        $seq = 100;
        foreach ($tags as $n => $tag) {
            $rows[] = [
                'id' => (string) Str::uuid(), 'section' => 'seven_steps', 'block_key' => "step_{$n}_tag",
                'label' => "Step {$n} hashtag tag", 'value' => $tag, 'sequence' => $seq++, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }
        DB::table('landing_content_blocks')->insert($rows);
    }

    public function down(): void
    {
        $now = now();
        $existing = DB::table('landing_content_blocks')
            ->where('section', 'seven_steps')
            ->whereIn('block_key', ['step_5_sub', 'step_5_caption', 'step_6_sub', 'step_6_caption'])
            ->get()->keyBy('block_key');
        $swap = [
            'step_5_sub' => 'step_6_sub', 'step_5_caption' => 'step_6_caption',
            'step_6_sub' => 'step_5_sub', 'step_6_caption' => 'step_5_caption',
        ];
        foreach ($swap as $fromKey => $toKey) {
            if (isset($existing[$fromKey])) {
                DB::table('landing_content_blocks')->where('id', $existing[$fromKey]->id)
                    ->update(['value' => $existing[$toKey]->value, 'updated_at' => $now]);
            }
        }

        DB::table('landing_content_blocks')
            ->where('section', 'seven_steps')
            ->where(function ($q) {
                for ($n = 1; $n <= 7; $n++) {
                    $q->orWhere('block_key', "step_{$n}_tag");
                }
            })->delete();
    }
};
