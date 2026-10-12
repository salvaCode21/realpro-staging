<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Writes one real row to vote_history alongside every vote/BATNA/MAQ/valuation/
// purchase entry a member makes -- the append-only log the project owner asked for
// ("vote_history: a table: yes"), going forward from this build. Historical rows
// from before this table existed were backfilled once by the table's own migration.
trait RecordsVoteHistory
{
    protected function recordVoteHistory(
        string $groupId,
        string $memberId,
        ?string $questionCode,
        ?int $round,
        ?string $optionCode,
        string $responseType,
        ?string $responseValue,
        ?int $devianceScore = null
    ): void {
        DB::table('vote_history')->insert([
            'id'             => Str::uuid()->toString(),
            'member_id'      => $memberId,
            'group_id'       => $groupId,
            'question_code'  => $questionCode,
            'round'          => $round,
            'option_code'    => $optionCode,
            'response_type'  => $responseType,
            'response_value' => $responseValue,
            'deviance_score' => $devianceScore,
            'recorded_at'    => now(),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    protected function questionCodeFor(string $questionId): ?string
    {
        return DB::table('db_questions')->where('id', $questionId)->value('code');
    }

    protected function optionCodeFor(?string $optionId): ?string
    {
        // Guard against the hardcoded fallback valuation option ids (e.g. "val-a")
        // used when no real VAL db_question exists yet -- those are never real uuids
        // and would otherwise throw a DB type error against the uuid `options.id` column.
        if (!$optionId || !Str::isUuid($optionId)) return null;
        return DB::table('options')->where('id', $optionId)->value('code');
    }
}
