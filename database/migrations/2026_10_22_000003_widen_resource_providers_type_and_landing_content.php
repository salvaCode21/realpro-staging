<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Owner's full landing-page instructions table (Instruct_Claude_22Oct26.docx), 22 Oct 2026 --
// the "More ▾" dropdown needs 4 more provider types (Developers / Channel Partners / Financial
// Funds / Financial Institutions), each built "same format" as Legal/Finance/Broker. Rather than
// growing `provider_type`'s enum/CHECK constraint every time a new type is added (this is
// already the 2nd growth after the original legal/broker/finance set), converted it to a plain
// validated string -- same reasoning this app already applied to `sub_type` ("free-form... not
// a fixed enum, since the options differ"). Also updates the 4 why-invest card copy changes
// the same table dictates, and adds the new "about_us" content section -- both via UPDATE/
// INSERT against the existing landing_content_blocks table, not a new table, since the shape
// (section, block_key, value) already fits.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE resource_providers DROP CONSTRAINT IF EXISTS resource_providers_provider_type_check');
        DB::statement('ALTER TABLE resource_providers ALTER COLUMN provider_type TYPE VARCHAR(30)');

        $updates = [
            ['why_invest', 'card_1_title', 'Small to Big'],
            ['why_invest', 'card_1_text', 'Start with a small share in a recurring income generating property in co-ownership with like-minded members in consensus with terms and conditions of investment.'],
            ['why_invest', 'card_2_title', 'Diversification'],
            ['why_invest', 'card_2_text', 'Spread your capital across multiple properties instead of locking all in one.'],
            ['why_invest', 'card_3_text', 'A real time algorithm driven consensus engine online with direct control of members, with a complete digital audit trail — time-stamped, non-tamperable and chronologically recorded via blockchain technology.'],
            ['why_invest', 'card_4_title', 'Better Exit Strategies'],
            ['why_invest', 'card_4_text', 'Unanimous multiple exit strategies make early exit speedier.'],
        ];
        foreach ($updates as [$section, $key, $value]) {
            DB::table('landing_content_blocks')
                ->where('section', $section)->where('block_key', $key)
                ->update(['value' => $value, 'updated_at' => now()]);
        }

        $aboutUs = [
            ['founder_1_name', 'Founder'],
            ['founder_1_bio', 'The Journey started in pursuit to provide methods and ways for access of small investors for direct play in real estate as real ownership.'],
            ['founder_2_name', 'Founder'],
            ['founder_2_bio', 'The Journey started in pursuit to provide methods and ways for creating possibilities for small investors for a pie in recurring revenue streams with Earn & Grow.'],
            ['contact_heading', 'Want to Connect'],
            ['contact_email', 'PRAs.WeGrowTogetherr@gmail.com'],
        ];
        $seq = 1;
        foreach ($aboutUs as [$key, $value]) {
            $exists = DB::table('landing_content_blocks')->where('section', 'about_us')->where('block_key', $key)->exists();
            if (!$exists) {
                DB::table('landing_content_blocks')->insert([
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'section' => 'about_us', 'block_key' => $key, 'label' => ucfirst(str_replace('_', ' ', $key)),
                    'value' => $value, 'sequence' => $seq, 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $seq++;
        }
    }

    public function down(): void
    {
        DB::table('landing_content_blocks')->where('section', 'about_us')->delete();
        // provider_type is left as varchar on rollback too -- reverting to a CHECK constraint
        // risks failing if any of the 4 new types have real rows by then, and the looser type
        // is harmless (still validated at the controller/Vue level).
    }
};
