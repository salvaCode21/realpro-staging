<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// 27 Oct 2026 -- the "Right Partners Hero" block, inserted on the public landing page just
// below the existing banner photo and before "Why invest through WeGrowTogetherr", per the
// owner's own mockup review (3 rounds of content/layout correction over several turns). Reuses
// the existing landing_content_blocks table (no new migration needed for the store itself --
// it's a generic section/block_key store, already read and admin-edited generically by
// LandingController::index() and Admin/LandingContentController) -- this migration only seeds
// two new sections' worth of rows: `right_partners_hero` (the narrative + two-line headline +
// 3 "how it happens" paragraphs + CTA labels) and `market_comparison` (the "Who Really Owns
// the Asset?" REIT/SM-REIT/promoter comparison, 4 rows).
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $rows = [];
        $add = function (string $section, string $key, string $label, string $value, int $seq) use (&$rows, $now) {
            $rows[] = [
                'id' => (string) Str::uuid(), 'section' => $section, 'block_key' => $key,
                'label' => $label, 'value' => $value, 'sequence' => $seq, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ];
        };

        $s = 0;
        $add('right_partners_hero', 'narrative', 'Opening narrative (Gen Z / millennials)',
            'Property prices keep climbing — and for most of Gen Z and millennials, owning a piece of real estate has quietly slipped out of reach. WeGrowTogetherr changes that story. Meet like-minded partners, reach accord on your terms through our proprietary Consensus Engine, and buy as a group. Unlike other co-ownership models out there, what you hold is real — a legal share, ownership in your name, with title. Everyone earns where rents come in and profits where the property grows.',
            $s++);
        $add('right_partners_hero', 'headline_line1', 'Headline — line 1',
            'Real Estate will no longer need Your large Funds', $s++);
        $add('right_partners_hero', 'headline_line2', 'Headline — line 2 (accent color)',
            'You will need the Right Partners.', $s++);
        $add('right_partners_hero', 'para_spot', 'How it happens — paragraph 1',
            'Spot your investment opportunity and discover the like-minded partners to make it happen.', $s++);
        $add('right_partners_hero', 'para_wegrow', 'How it happens — paragraph 2',
            'WeGrowTogetherr brings like-minded investors together to co-own the property.', $s++);
        $add('right_partners_hero', 'para_every', 'How it happens — paragraph 3',
            'Every business decision — from ownership structure to exit rules — is agreed mutually with you, through our built-in Consensus Engine. Unlike other market products, your share and ownership title is direct, legal and real.', $s++);
        $add('right_partners_hero', 'cta_get_started_label', 'CTA — primary button label', 'Get Started', $s++);
        $add('right_partners_hero', 'cta_learn_more_label', 'CTA — secondary button label', 'Learn More About Co-Investing', $s++);

        $s = 0;
        $add('market_comparison', 'title', 'Section title', 'Who Really Owns the Asset?', $s++);
        $add('market_comparison', 'subtitle', 'Section subtitle', 'How WeGrowTogetherr compares to REITs, SM-REITs, and fractional ownership platforms', $s++);
        $add('market_comparison', 'tag_market', 'Column tag — left', 'The Market Way', $s++);
        $add('market_comparison', 'tag_ours', 'Column tag — right', 'The WeGrowTogetherr Way', $s++);
        $add('market_comparison', 'row1_market', 'Row 1 — Market Way (REIT)',
            'Listed REITs let you buy units in a large, professionally managed portfolio of commercial properties on the stock exchange — but you own a slice of the whole trust, not a specific property, and have no say in how any of it is run.', $s++);
        $add('market_comparison', 'row1_ours', 'Row 1 — WeGrowTogetherr Way',
            "You choose the exact property you want to co-own — not a slice of someone else's portfolio — with the partners you pick, not a fund manager you've never met.", $s++);
        $add('market_comparison', 'row2_market', 'Row 2 — Market Way (FOP/SPV + regulatory history)',
            'A promoter buys or builds the asset, sets up the SPV, and sells you tokenized shares in it — often priced above what the asset actually cost them. These Fractional Ownership platforms came under regulatory concern, which is why REIT and SM-REIT were brought in as the allowed, regulated routes.', $s++);
        $add('market_comparison', 'row2_ours', 'Row 2 — WeGrowTogetherr Way',
            "There's no promoter standing between you and the property — you and your partners hold the asset, together.", $s++);
        $add('market_comparison', 'row3_market', 'Row 3 — Market Way (no decisions)',
            'The promoter runs the business of the SPV. You hold a claim on the outcome — but the decisions, and the value they create or lose, are theirs, not yours.', $s++);
        $add('market_comparison', 'row3_ours', 'Row 3 — WeGrowTogetherr Way',
            "Every business decision — ownership structure, exit rules, everything — is yours and your partners' to make, reached together through the Consensus Engine. Not a promoter's call.", $s++);
        $add('market_comparison', 'row4_market', 'Row 4 — Market Way (SM-REIT specifics)',
            'SM-REITs (SEBI, 2024) regulate this exact model: pooled, promoter-run, traded in units — ₹10 lakh minimum, ₹50 crore+ scale, built for institutional size.', $s++);
        $add('market_comparison', 'row4_ours', 'Row 4 — WeGrowTogetherr Way',
            'Built for the opposite: a few partners, one property, your decisions — sized for what you can actually put in, not an institutional minimum.', $s++);

        DB::table('landing_content_blocks')->insert($rows);
    }

    public function down(): void
    {
        DB::table('landing_content_blocks')->whereIn('section', ['right_partners_hero', 'market_comparison'])->delete();
    }
};
