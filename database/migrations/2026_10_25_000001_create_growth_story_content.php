<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Built 25 Oct 2026 -- "Create Your Growth Story" product chooser, replacing the old separate
// Invest/Sell/Lease top-row tabs with one consolidated entry point. Same admin-editable
// landing_content_blocks convention every other section of the front page already uses (the
// 2026_10_19_000001 migration is the precedent) -- a new 'growth_story' section, picked up
// automatically by the existing Admin/LandingContentController/LandingContent.vue (both
// already iterate sections generically, confirmed by reading them first -- no admin code
// changes needed, just this seeded data). Destination hrefs are NOT stored here -- this
// codebase's own convention (Landing.vue's exploreOptions/joinCta) keeps routing in Vue script,
// only copy text in the DB; the 8 products' hrefs are hardcoded in GrowthStory.vue instead.
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $rows = [];
        $seq = 0;
        $add = function (string $key, string $label, string $value) use (&$rows, &$seq, $now) {
            $rows[] = [
                'id' => (string) Str::uuid(), 'section' => 'growth_story', 'block_key' => $key,
                'label' => $label, 'value' => $value, 'sequence' => $seq++, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ];
        };

        $add('hero_headline', 'Hero headline', 'Create Your own World');
        $add('hero_subtext', 'Hero sub-heading', 'Discover the Ways to Grow');

        $products = [
            1 => ['Invest', '🏠',
                "Co-own a real, growth or income-generating property with people you choose — starting with as little as you're ready to commit.",
                "Every decision that matters is made together — through a process you all agreed to, never by one person's call. And when you're ready, grow your stake, sell part, or step out entirely. The path stays yours to choose."],
            2 => ['Create Value', '🔑',
                "Lease your property, start rental income. Properties with recurring revenue are much sought after.",
                "Assets on lease open up real ahead: Sell the whole and encash the full value created or sell a part of your share at that enhanced value while keeping part ownership in a property that keeps paying you. Either way, the decision, and when to make it, stays yours."],
            3 => ['Restructure Your Asset', '🧩',
                "Already own a property! Sell a part of your share, whenever you choose, and free up real money without giving up the asset.",
                "You decide how much to sell. With the money you get, settle your loans or fund your next move. The part you keep goes on, in this property you still genuinely own."],
            4 => ['Free Up Investment', '💰',
                "When you feel to monetise, announce your property quoting your price and terms. WeGrowTogetherr increases your quick sale.",
                "We put you across the group of co-owners for direct negotiations. WeGrowTogetherr is hands off and in no way in your transactions. No commissions and no interference."],
            5 => ['Form Your own Group', '🤝',
                "For few who already have a taste of going and growing together. Join us with the gang and we curate your customized WeGrowTogetherr.",
                "We provide unlimited possibilities for co-ownership with bouquet of choices. Our proprietary consensus process makes it happen with no discords ever cropping, and your bonds only grow deeper."],
            6 => ['Divest', '🏁',
                "When the time is right, your group sells the whole property together — one clean close, not a drawn-out exit.",
                "The price is agreed by everyone, including you, aiming for the best value the sale can fetch — through the same process that's guided every decision from day one. Walk away with your full, fair share."],
            7 => ['Exit Your Investment', '🚪',
                "Feel free to step out of a group you've co-invested in! Exit on the terms your group agreed to from day one.",
                "No one else is forced to sell because you need to leave. Your exit runs through that same agreed process, at a fair value — smooth for you, with no resistance from the rest of your group."],
            8 => ['Reinvest', '🔁',
                "Don't let your money sit idle after an exit. Move it straight into your next property, the moment you're ready.",
                "You're already a known quantity here — so moving forward is quick, not a fresh beginning each time. Reinvest as much, or as little, and whenever you choose."],
        ];

        foreach ($products as $n => [$name, $emoji, $body1, $body2]) {
            $add("product_{$n}_name", "Product {$n} name", $name);
            $add("product_{$n}_emoji", "Product {$n} emoji", $emoji);
            $add("product_{$n}_body1", "Product {$n} body (visible)", $body1);
            $add("product_{$n}_body2", "Product {$n} body (expands on tap)", $body2);
        }

        DB::table('landing_content_blocks')->insert($rows);
    }

    public function down(): void
    {
        DB::table('landing_content_blocks')->where('section', 'growth_story')->delete();
    }
};
