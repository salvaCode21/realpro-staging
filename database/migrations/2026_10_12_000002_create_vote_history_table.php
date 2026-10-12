<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Append-only log of every real entry a member has ever made across the consensus
// engine -- votes, BATNA, MAQ, valuation, purchase -- in one place. Built per the
// project owner's explicit decision ("vote_history: a table: yes"), intended as the
// substrate for future AI-driven KR/guidance/consensus/BATNA refinement, per their
// own words ("as the project develops/matures we shall built ai into the vote_history
// field"). ai_features is reserved, nullable, and not populated by any code yet --
// flagged honestly rather than faked.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vote_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('member_id');
            $table->uuid('group_id');
            $table->string('question_code', 10)->nullable(); // DB1/DB2/DB3/VAL/PUR
            $table->smallInteger('round')->nullable();
            $table->string('option_code', 5)->nullable();
            $table->string('response_type', 20); // vote | batna | maq | valuation | purchase
            $table->string('response_value', 20)->nullable(); // yes/no, go/no, or an option code
            $table->smallInteger('deviance_score')->nullable();
            $table->timestamp('recorded_at');
            $table->json('ai_features')->nullable(); // reserved for future AI use -- not populated yet
            $table->timestamps();

            $table->foreign('member_id')->references('id')->on('group_members')->onDelete('cascade');
            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->index(['member_id', 'question_code'], 'vote_history_member_question_idx');
            $table->index(['group_id', 'question_code', 'option_code'], 'vote_history_group_question_option_idx');
        });

        // One-time backfill: every real entry that already exists in the live tables
        // gets a vote_history row too, so a member's guidance personalisation isn't
        // starting blind for anyone who voted before this table existed.
        //
        // Done via the query builder (PHP-generated id/timestamps), not raw SQL --
        // the rest of this codebase never generates a uuid or a timestamp inside SQL
        // itself (every insert elsewhere uses Str::uuid()->toString() / now() in PHP,
        // e.g. RecordsVoteHistory, VoteController, AdminController), and a raw
        // gen_random_uuid()/now() statement only runs on Postgres -- this project's
        // own default DB connection is sqlite (config/database.php, .env.example).

        DB::table('votes as v')
            ->join('db_questions as q', 'q.id', '=', 'v.question_id')
            ->leftJoin('options as o', 'o.id', '=', 'v.option_id')
            ->select('v.member_id', 'v.group_id', 'q.code as question_code', 'v.round', 'o.code as option_code', 'v.deviance_score', 'v.created_at as recorded_at')
            ->orderBy('v.id')
            ->chunk(500, function ($rows) {
                $now = now();
                DB::table('vote_history')->insert($rows->map(fn ($row) => [
                    'id'             => (string) Str::uuid(),
                    'member_id'      => $row->member_id,
                    'group_id'       => $row->group_id,
                    'question_code'  => $row->question_code,
                    'round'          => $row->round,
                    'option_code'    => $row->option_code,
                    'response_type'  => 'vote',
                    'response_value' => $row->option_code,
                    'deviance_score' => $row->deviance_score,
                    'recorded_at'    => $row->recorded_at,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ])->all());
            });

        DB::table('batna_responses as b')
            ->join('db_questions as q', 'q.id', '=', 'b.question_id')
            ->leftJoin('options as o', 'o.id', '=', 'b.option_id')
            ->select('b.member_id', 'b.group_id', 'q.code as question_code', 'o.code as option_code', 'b.response', 'b.created_at as recorded_at')
            ->orderBy('b.id')
            ->chunk(500, function ($rows) {
                $now = now();
                DB::table('vote_history')->insert($rows->map(fn ($row) => [
                    'id'             => (string) Str::uuid(),
                    'member_id'      => $row->member_id,
                    'group_id'       => $row->group_id,
                    'question_code'  => $row->question_code,
                    'option_code'    => $row->option_code,
                    'response_type'  => 'batna',
                    'response_value' => $row->response,
                    'recorded_at'    => $row->recorded_at,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ])->all());
            });

        DB::table('maq_responses as m')
            ->join('db_questions as q', 'q.id', '=', 'm.question_id')
            ->select('m.member_id', 'm.group_id', 'q.code as question_code', 'm.response', 'm.created_at as recorded_at')
            ->orderBy('m.id')
            ->chunk(500, function ($rows) {
                $now = now();
                DB::table('vote_history')->insert($rows->map(fn ($row) => [
                    'id'             => (string) Str::uuid(),
                    'member_id'      => $row->member_id,
                    'group_id'       => $row->group_id,
                    'question_code'  => $row->question_code,
                    'response_type'  => 'maq',
                    'response_value' => $row->response,
                    'recorded_at'    => $row->recorded_at,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ])->all());
            });

        DB::table('valuation_votes as vv')
            ->leftJoin('options as o', 'o.id', '=', 'vv.option_id')
            ->select('vv.member_id', 'vv.group_id', 'o.code as option_code', 'vv.created_at as recorded_at')
            ->orderBy('vv.id')
            ->chunk(500, function ($rows) {
                $now = now();
                DB::table('vote_history')->insert($rows->map(fn ($row) => [
                    'id'             => (string) Str::uuid(),
                    'member_id'      => $row->member_id,
                    'group_id'       => $row->group_id,
                    'question_code'  => 'VAL',
                    'option_code'    => $row->option_code,
                    'response_type'  => 'valuation',
                    'response_value' => $row->option_code,
                    'recorded_at'    => $row->recorded_at,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ])->all());
            });

        DB::table('purchase_votes as p')
            ->select('p.member_id', 'p.group_id', 'p.vote', 'p.created_at as recorded_at')
            ->orderBy('p.id')
            ->chunk(500, function ($rows) {
                $now = now();
                DB::table('vote_history')->insert($rows->map(fn ($row) => [
                    'id'             => (string) Str::uuid(),
                    'member_id'      => $row->member_id,
                    'group_id'       => $row->group_id,
                    'question_code'  => 'PUR',
                    'response_type'  => 'purchase',
                    'response_value' => $row->vote,
                    'recorded_at'    => $row->recorded_at,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('vote_history');
    }
};
