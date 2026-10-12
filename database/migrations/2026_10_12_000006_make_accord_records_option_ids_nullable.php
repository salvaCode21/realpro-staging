<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// accord_records.db1_option_id/db2_option_id/db3_option_id/valuation_option_id were all
// declared NOT NULL, as if one single write populates all four at once. In reality, every
// real writer touches this table incrementally and separately: valuationQSubmit() writes
// only valuation_option_id (+increment_pct) when the valuation vote first hits 80%;
// purchaseVoteSubmit() writes only purchase_vote_pct+accord_reached_at when GO hits 75%;
// GenerateAccordCard (dispatched right after) never wrote any of the four DB1/DB2/DB3
// option ids at all -- confirmed by a repo-wide grep, no writer for them exists anywhere.
// The very first insert from any of these paths violated a NOT NULL constraint on columns
// it never meant to set yet. Making all four nullable so the incremental-write pattern the
// code already uses can actually succeed; does not by itself make db1/db2/db3_option_id
// start getting written -- that's a separate, bigger gap (see CLAUDE.md).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE accord_records ALTER COLUMN db1_option_id DROP NOT NULL');
        DB::statement('ALTER TABLE accord_records ALTER COLUMN db2_option_id DROP NOT NULL');
        DB::statement('ALTER TABLE accord_records ALTER COLUMN db3_option_id DROP NOT NULL');
        DB::statement('ALTER TABLE accord_records ALTER COLUMN valuation_option_id DROP NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE accord_records ALTER COLUMN db1_option_id SET NOT NULL');
        DB::statement('ALTER TABLE accord_records ALTER COLUMN db2_option_id SET NOT NULL');
        DB::statement('ALTER TABLE accord_records ALTER COLUMN db3_option_id SET NOT NULL');
        DB::statement('ALTER TABLE accord_records ALTER COLUMN valuation_option_id SET NOT NULL');
    }
};
