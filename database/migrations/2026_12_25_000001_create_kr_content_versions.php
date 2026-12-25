<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * 25 Dec 2026 -- KR Texts table editor. Every save of a KR text, question or option
 * writes one row here (a full snapshot of the editable fields), so any earlier wording
 * can be shown side by side and restored. Version 1 of every existing row is backfilled
 * as the baseline, so history starts from what is live today.
 *
 * Messages already sent are NOT stored here -- goal_assignments.kr_text_final keeps the
 * personalised copy each member received, and nothing in this table rewrites it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kr_content_versions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('entity_type', 20);          // kr_text | question | option
            $t->uuid('entity_id');
            $t->unsignedInteger('version');
            $t->json('data');                       // snapshot of the editable fields after this save
            $t->string('note', 300)->nullable();    // admin's optional change note
            $t->uuid('edited_by')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->unique(['entity_type', 'entity_id', 'version']);
            $t->index(['entity_type', 'entity_id']);
        });

        Schema::table('kr_texts', function (Blueprint $t) {
            $t->uuid('updated_by')->nullable();
        });

        $now = now();
        $rows = [];
        foreach (DB::table('kr_texts')->get() as $k) {
            $rows[] = ['id' => Str::uuid()->toString(), 'entity_type' => 'kr_text', 'entity_id' => $k->id, 'version' => max(1, (int) $k->version),
                'data' => json_encode(['title' => $k->title, 'template_text' => $k->template_text, 'is_active' => (bool) $k->is_active]),
                'note' => 'Baseline (wording live when version history started)', 'edited_by' => null, 'created_at' => $k->created_at ?? $now];
        }
        foreach (DB::table('db_questions')->get() as $q) {
            $rows[] = ['id' => Str::uuid()->toString(), 'entity_type' => 'question', 'entity_id' => $q->id, 'version' => 1,
                'data' => json_encode(['label' => $q->label, 'question_text' => $q->question_text, 'anchor_option_code' => $q->anchor_option_code,
                    'consensus_threshold' => (float) $q->consensus_threshold, 'is_active' => (bool) $q->is_active]),
                'note' => 'Baseline (wording live when version history started)', 'edited_by' => null, 'created_at' => $q->created_at ?? $now];
        }
        foreach (DB::table('options')->get() as $o) {
            $rows[] = ['id' => Str::uuid()->toString(), 'entity_type' => 'option', 'entity_id' => $o->id, 'version' => 1,
                'data' => json_encode(['display_name' => $o->display_name, 'description' => $o->description]),
                'note' => 'Baseline (wording live when version history started)', 'edited_by' => null, 'created_at' => $o->created_at ?? $now];
        }
        foreach (array_chunk($rows, 200) as $chunk) DB::table('kr_content_versions')->insert($chunk);
    }

    public function down(): void
    {
        Schema::table('kr_texts', function (Blueprint $t) { $t->dropColumn('updated_by'); });
        Schema::dropIfExists('kr_content_versions');
    }
};
