<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// Built 19 Oct 2026 -- owner's own instruction: "all contents are to be written and editable
// resource in admin repository... all features shall have distinct space/location and
// independent so that they are editable/changeable by admin." A generic (section, block_key)
// text store rather than a dedicated column per piece of copy -- the landing page has ~50
// individual editable strings (hero headline, 4 "why invest" cards, 7 carousel steps, 4 "how
// different" cards, etc.) and a column-per-string table would need a new migration every time
// a section gains a field. Testimonials get their own real table since they're genuinely
// repeating records (one row per reviewer), not flat key/value copy.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_content_blocks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('section', 50);
            $table->string('block_key', 100);
            $table->string('label', 150);
            $table->text('value')->nullable();
            $table->smallInteger('sequence')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['section', 'block_key']);
        });

        Schema::create('landing_testimonials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reviewer_name', 100);
            $table->string('reviewer_location', 100)->nullable();
            $table->string('reviewer_photo_url', 500)->nullable();
            $table->smallInteger('rating'); // 1-5
            $table->string('heading', 150);
            $table->text('body_text');
            $table->smallInteger('sequence')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed the first-draft copy -- the owner's own exact dictated content where given
        // (the 7-step carousel, the 3-box income/growth/services row), honest first-draft
        // copy elsewhere (hero/why-invest/how-different), every string editable afterward via
        // the new admin screen. Deliberately NOT seeding any testimonial rows -- no real
        // reviews exist yet; the page shows an honest empty state until admin adds real ones.
        $now = now();
        $rows = [];
        $seq = 0;
        $add = function (string $section, string $key, string $label, string $value) use (&$rows, &$seq, $now) {
            $rows[] = [
                'id' => (string) Str::uuid(), 'section' => $section, 'block_key' => $key,
                'label' => $label, 'value' => $value, 'sequence' => $seq++, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ];
        };

        // hero
        $add('hero', 'headline_main', 'Headline (main)', 'Grow Togetherr');
        $add('hero', 'headline_accent', 'Headline (accent)', 'in Real Estate');
        $add('hero', 'learn_more_label', 'Learn More button label', 'Learn More About Co-Investing');
        $add('hero', 'right_tagline', 'Right-side tagline', 'Innovative Ways to Invest Small and Grow Big');
        $add('hero', 'get_started_label', 'Get Started button label', 'Get Started');
        $add('hero', 'invest_label', 'Invest button label', 'Invest');

        // why_invest -- 4 cards, concepts per the owner's own link-mapping table (19 Oct 2026):
        // keep the original reference's 4 concepts (Small to Large / Diversify Investments /
        // Technological Advantage / [Brand] Guarantee), renamed to this brand, not replaced with
        // different concepts. Each card also gets its own "Learn More" link (destination wired
        // in Landing.vue, same honest-placeholder convention as every other not-yet-built page).
        $add('why_invest', 'title', 'Section title', 'Why invest through WeGrowTogetherr?');
        $add('why_invest', 'card_1_icon', 'Card 1 icon', '📈');
        $add('why_invest', 'card_1_title', 'Card 1 title', 'Small To Large');
        $add('why_invest', 'card_1_text', 'Card 1 text', 'Pool a small stake with 2–5 members to co-own one full, income-generating property — ownership you could not afford alone.');
        $add('why_invest', 'card_1_learn_more', 'Card 1 Learn More label', 'Learn More →');
        $add('why_invest', 'card_2_icon', 'Card 2 icon', '🌆');
        $add('why_invest', 'card_2_title', 'Card 2 title', 'Diversify Investments');
        $add('why_invest', 'card_2_text', 'Card 2 text', 'Spread your capital across multiple properties and cities instead of locking it all into one.');
        $add('why_invest', 'card_2_learn_more', 'Card 2 Learn More label', 'Learn More →');
        $add('why_invest', 'card_3_icon', 'Card 3 icon', '💻');
        $add('why_invest', 'card_3_title', 'Card 3 title', 'Technological Advantage');
        $add('why_invest', 'card_3_text', 'Card 3 text', 'A real, software-driven consensus engine runs every group decision online, with a full digital audit trail of every vote and stake change.');
        $add('why_invest', 'card_3_learn_more', 'Card 3 Learn More label', 'Learn More →');
        $add('why_invest', 'card_4_icon', 'Card 4 icon', '🛡️');
        $add('why_invest', 'card_4_title', 'Card 4 title', 'WeGrowTogetherr Guarantee');
        $add('why_invest', 'card_4_text', 'Card 4 text', 'Every listing is admin-reviewed before it goes live, and every exit/distress term is agreed by the group upfront — no surprises after you buy in.');
        $add('why_invest', 'card_4_learn_more', 'Card 4 Learn More label', 'Learn More →');

        // seven_steps -- owner's own exact dictated content, 19 Oct 2026
        $add('seven_steps', 'heading', 'Section heading', 'Seven steps to get started with WeGrowTogetherr');
        $add('seven_steps', 'step_1_sub', 'Step 1 sub-line', 'Welcome');
        $add('seven_steps', 'step_1_caption', 'Step 1 caption', 'Please Register to Explore the new World');
        $add('seven_steps', 'step_2_sub', 'Step 2 sub-line', 'Find Investment of Your Choice');
        $add('seven_steps', 'step_2_caption', 'Step 2 caption', 'Join Co-investor Buddies');
        $add('seven_steps', 'step_3_sub', 'Step 3 sub-line', 'Tell Group Your preferences: Vote');
        $add('seven_steps', 'step_3_caption', 'Step 3 caption', 'Group Efforts to Align');
        $add('seven_steps', 'step_4_sub', 'Step 4 sub-line', 'Group Consensus on terms of Co-Investment');
        $add('seven_steps', 'step_4_caption', 'Step 4 caption', 'Proceed to Co-Own');
        $add('seven_steps', 'step_5_sub', 'Step 5 sub-line', 'Create Values');
        $add('seven_steps', 'step_5_caption', 'Step 5 caption', 'Own the Asset');
        $add('seven_steps', 'step_6_sub', 'Step 6 sub-line', 'Time-Stamped Digital Record of Ownership');
        $add('seven_steps', 'step_6_caption', 'Step 6 caption', 'Untampered Block Chain Property Records');
        $add('seven_steps', 'step_7_sub', 'Step 7 sub-line', 'Earn, Grow and Exit');
        $add('seven_steps', 'step_7_caption', 'Step 7 caption', 'Create values');

        // income_growth_services -- the 3-box row above Client Testimonials
        $add('income_growth_services', 'box_1_title', 'Box 1 title', 'Properties with Supplementing Income');
        $add('income_growth_services', 'box_1_cta', 'Box 1 button label', 'Invest');
        $add('income_growth_services', 'box_2_title', 'Box 2 title', 'Properties with Growth Potential');
        $add('income_growth_services', 'box_2_cta', 'Box 2 button label', 'Invest');
        $add('income_growth_services', 'box_3_title', 'Box 3 title', 'WeGrowTogetherr Services');
        $add('income_growth_services', 'box_3_cta', 'Box 3 button label', 'Services');

        // how_different
        $add('how_different', 'title', 'Section title', 'How Are We Different?');
        $add('how_different', 'card_1_icon', 'Card 1 icon', '🗳️');
        $add('how_different', 'card_1_title', 'Card 1 title', 'Structured Decision-Making');
        $add('how_different', 'card_1_text', 'Card 1 text', 'A real consensus process (KR1 → BATNA → MAQ) decides every deal-breaker question before a single rupee moves.');
        $add('how_different', 'card_2_icon', 'Card 2 icon', '🧩');
        $add('how_different', 'card_2_title', 'Card 2 title', 'Co-Own With People You Choose');
        $add('how_different', 'card_2_text', 'Card 2 text', 'Groups of 2–5 members, matched and approved deliberately — not a faceless pooled fund.');
        $add('how_different', 'card_3_icon', 'Card 3 icon', '🚪');
        $add('how_different', 'card_3_title', 'Card 3 title', 'Clear Exit Terms, Agreed Upfront');
        $add('how_different', 'card_3_text', 'Card 3 text', 'Early-exit and distress-exit protocols are agreed by the group before buying, not improvised later.');
        $add('how_different', 'card_4_icon', 'Card 4 icon', '💬');
        $add('how_different', 'card_4_title', 'Card 4 title', 'A Dedicated Coordinator');
        $add('how_different', 'card_4_text', 'Card 4 text', 'Every group gets a coordinator in its own chat, through consensus and deal close.');
        $add('how_different', 'buy_invest_label', 'Button: Buy and Invest', 'Buy and Invest');
        $add('how_different', 'sell_label', 'Button: Offer to Sell Property', 'Offer to Sell Property');
        $add('how_different', 'service_label', 'Button: Request for Service', 'Request for Service');

        // testimonials
        $add('testimonials', 'heading', 'Section heading', 'Client Testimonials');

        DB::table('landing_content_blocks')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_testimonials');
        Schema::dropIfExists('landing_content_blocks');
    }
};
