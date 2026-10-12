<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

// Evaluates guidance_content rows for a given question/option against one real
// member's real data -- registration profile, vote_history, and the group's
// anchor/consensus direction -- and returns only the facts that actually apply,
// in sequence, with calculated placeholders substituted. No UI logic here.
class GuidanceEngine
{
    public function getGuidanceForOption(string $questionCode, string $optionCode, string $memberId, string $groupId): array
    {
        $rows = DB::table('guidance_content')
            ->where('question_code', $questionCode)
            ->where('option_code', $optionCode)
            ->where('is_active', true)
            ->orderBy('domain_code')
            ->orderBy('sequence')
            ->get();

        if ($rows->isEmpty()) return [];

        $member = DB::table('group_members')->where('id', $memberId)->first();
        $user = $member ? DB::table('users')->where('id', $member->user_id)->first() : null;

        $currentOptionCode = $this->currentOptionCode($memberId, $questionCode);
        $group = DB::table('groups')->where('id', $groupId)->first();

        // Evaluate every row; group results by the atomic fact's own identity so an
        // OR-condition split across two rows (e.g. "entity_type=pvt_ltd OR option=(e)")
        // never renders the same fact twice. Identity is domain+text only, NOT sequence --
        // an OR-condition pair is necessarily seeded as two separate rows with two
        // different sequence numbers (condition_type is single-valued per row), so
        // keying on sequence as well let both rows through whenever a voter matched
        // both conditions at once (confirmed live: entity_type=pvt_ltd AND a past
        // vote_history option=(e) rendered the same 3 Legal facts twice each).
        $seen = [];
        $byDomain = [];

        foreach ($rows as $row) {
            $key = $row->domain_code . '|' . $row->fact_text;
            if (isset($seen[$key])) continue;

            if (!$this->conditionMatches($row, $user, $currentOptionCode, $memberId, $questionCode)) {
                continue;
            }

            $seen[$key] = true;
            $byDomain[$row->domain_code][] = [
                'id'            => $row->id,
                'heading'       => $row->heading,
                'content_class' => $row->content_class,
                'sequence'      => $row->sequence,
                'fact_text'     => $this->substitutePlaceholders($row->fact_text, $group),
            ];
        }

        return $byDomain;
    }

    private function currentOptionCode(string $memberId, string $questionCode): ?string
    {
        return DB::table('vote_history')
            ->where('member_id', $memberId)
            ->where('question_code', $questionCode)
            ->whereNotNull('option_code')
            ->orderByDesc('recorded_at')
            ->value('option_code');
    }

    private function conditionMatches($row, $user, ?string $currentOptionCode, string $memberId, string $questionCode): bool
    {
        switch ($row->condition_type) {
            case 'always':
                return true;

            case 'registration_profile':
                return $this->matchesProfileTag($row->condition_value, $user);

            case 'vote_history':
                // condition_value is "option=(x)" -- has this member EVER selected
                // option (x) on this question, at any point (current or past)?
                $wanted = $this->stripOptionCode($row->condition_value);
                if (!$wanted) return false;
                return DB::table('vote_history')
                    ->where('member_id', $memberId)
                    ->where('question_code', $questionCode)
                    ->where('option_code', $wanted)
                    ->exists();

            case 'comparison_context':
                // condition_value is "{current_letter}_{this_row_own_option_letter}"
                // e.g. "e_b" stored under option_code='b' (LLP) means: show this fact,
                // which lives on LLP's own guidance, when the voter's CURRENT (latest,
                // not "ever") selection is (e) Pvt Ltd. The second half is always the
                // same as this row's own option_code -- kept in the value only as a
                // human-readable label ("Pvt Ltd -> LLP"), not re-checked separately.
                if (!$currentOptionCode) return false;
                $fromCode = explode('_', (string) $row->condition_value)[0] ?? null;
                $fromCode = $fromCode ? trim($fromCode, '() ') : null;
                return $fromCode !== null && $fromCode === $currentOptionCode;

            default:
                return false;
        }
    }

    private function stripOptionCode(?string $value): ?string
    {
        if (!$value) return null;
        // stored as "option=(e)" or "option=e" -- normalise to the bare letter
        $value = str_replace('option=', '', $value);
        return trim($value, '() ');
    }

    private function matchesProfileTag(?string $tag, $user): bool
    {
        if (!$user || !$tag) return false;
        return match ($tag) {
            'BUDGET_SENSITIVE'   => in_array((int) $user->liquidity_tier, [1, 2]),
            'HIGH_CAPACITY'      => in_array((int) $user->liquidity_tier, [3, 4]),
            'GROWTH_FOCUSED'     => (int) $user->investment_interest === 1,
            'INCOME_FOCUSED'     => (int) $user->investment_interest === 2,
            'BALANCED_INVESTOR'  => (int) $user->investment_interest === 3,
            'GROUP_OPEN'         => (int) $user->joint_preference === 1,
            'ORIENTATION_NEEDED' => (int) $user->joint_preference === 2,
            'ENTITY_PVT_LTD'     => $user->entity_type === 'pvt_ltd',
            default              => false,
        };
    }

    private function substitutePlaceholders(string $text, $group): string
    {
        if (!$group) return $text;
        $replacements = [
            '[YIELD_DIFF_LLP_COOWNERSHIP]' => $group->yield_diff_llp_coownership ?? '2.00',
            '[YIELD_DIFF_LLP_PVTLTD]'      => $group->yield_diff_llp_pvtltd ?? '2.00',
        ];
        return str_replace(array_keys($replacements), array_values($replacements), $text);
    }
}
