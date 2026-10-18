<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 3-stage legal document system, 18 Oct 2026 -- owner confirmed (directly, "yes") a new
// human-readable property reference code is wanted for the legal documents, since "property
// number reference on our website" is one of the common agreement details every stage's PDF
// must show. Checked first: no property-name/building-name column and no reference-code-like
// column exist anywhere on `properties` (confirmed by reading every Stage I/II/III migration) --
// this is genuinely new, not a rename. Format: WGT-{year}-{5-digit sequence}, e.g. WGT-2026-00001.
// A real Postgres sequence (not a max()+1 scan) avoids a race between two sellers submitting
// Stage 1 at the same moment.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE IF NOT EXISTS properties_reference_seq START 1');

        Schema::table('properties', function (Blueprint $table) {
            $table->string('reference_code', 30)->nullable()->unique()->after('id');
        });

        // Backfill existing rows, oldest first, so reference codes stay chronological.
        $properties = DB::table('properties')->orderBy('created_at')->pluck('id');
        foreach ($properties as $id) {
            $seq = DB::selectOne("SELECT nextval('properties_reference_seq') as n")->n;
            $code = 'WGT-' . now()->year . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            DB::table('properties')->where('id', $id)->update(['reference_code' => $code]);
        }
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('reference_code');
        });
        DB::statement('DROP SEQUENCE IF EXISTS properties_reference_seq');
    }
};
