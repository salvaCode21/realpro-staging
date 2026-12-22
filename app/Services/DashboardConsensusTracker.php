<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 22 Dec 2026 -- buyer dashboard "Reminders / flashing alerts" panel (owner spec).
 *
 * One tab per property the user has a share interest in (active group membership, or an
 * interest request still waiting for a group). Each tab carries:
 *   - stages: the 7 horizontal boxes DB, KR1, KR2, BATNA, MAQ, MH, MI, each with this member's
 *     own state for that stage (pending = needs action and flashes, voted, upcoming, soon,
 *     locked, not_required, closed) plus the link that opens that stage's existing page;
 *   - db_rows: one row per DB question -- option voted, KR response received, and whether the
 *     vote can still be changed right now (only while a KR round is actually open);
 *   - batna_rows / maq_rows: shown once those rounds have started for this member.
 *
 * Read-only. Every applicability rule mirrors the existing stage pages (VoterController::
 * batna()/maq(), VoteController, WindowController, ConsensusEngineService::miIsUnlocked) so
 * the dashboard can never disagree with the page it links to.
 */
class DashboardConsensusTracker
{
    // groups.status -> position in the DB-basket stage chain. Anything not listed is past MAQ
    // (stake reconciliation, seller discussion, documents ...) and counts as "consensus done".
    private const ORDER = [
        'forming' => 0, 'active' => 1, 'voting' => 1,
        'polis_shown' => 2, 'doodle_shown' => 2, 'window_open' => 2, 'window_closed' => 2, 'goal_fired' => 2,
        'kr2_pending' => 3, 'kr2' => 4, 'batna_pending' => 5, 'batna' => 6,
        'maq' => 7, 'consensus_stalled' => 7,
    ];
    private const DONE = 9;

    // Statuses in which a DB vote may be changed from the dashboard, and the round it lands in.
    public const CHANGE_ROUND = [
        'active' => 1, 'voting' => 1,
        'polis_shown' => 2, 'doodle_shown' => 2, 'window_open' => 2,
        'kr2' => 3,
    ];

    public function tabsFor($user): array
    {
        $tabs = [];
        $seen = [];

        $memberships = DB::table('group_members')
            ->join('groups', 'groups.id', '=', 'group_members.group_id')
            ->where('group_members.user_id', $user->id)
            ->where('group_members.status', 'active')
            ->orderBy('group_members.joined_at')
            ->get(['groups.*', 'group_members.id as member_id', 'group_members.stake_pct as my_stake']);

        foreach ($memberships as $g) {
            $tabs[] = $this->groupTab($g);
            if ($g->property_id) $seen[$g->property_id] = true;
        }

        $interests = DB::table('property_interests')
            ->join('properties', 'properties.id', '=', 'property_interests.property_id')
            ->where('property_interests.user_id', $user->id)
            ->whereIn('property_interests.status', ['pending', 'approved'])
            ->orderByDesc('property_interests.created_at')
            ->get(['properties.*', 'property_interests.requested_stake_pct', 'property_interests.status as interest_status']);

        foreach ($interests as $p) {
            if (isset($seen[$p->id])) continue;
            $seen[$p->id] = true;
            $tabs[] = $this->interestTab($p);
        }

        foreach ($tabs as $i => &$t) {
            $t['label'] = 'Property ' . ($i + 1);
            $t['alerts'] = count(array_filter($t['stages'], fn ($s) => $s['state'] === 'pending'));
        }

        return $tabs;
    }

    private function propertyTitle($p): ?string
    {
        if (!$p) return null;
        $type = $p->property_sub_type ?: $p->property_type;
        return trim(implode(' · ', array_filter([$type ? ucwords(str_replace('_', ' ', $type)) : null, $p->city]))) ?: null;
    }

    private function interestTab($p): array
    {
        $wait = ['state' => 'upcoming', 'note' => 'Opens once your group is formed', 'url' => null, 'cta' => null];
        $stages = [];
        foreach (['DB', 'KR1', 'KR2', 'BATNA', 'MAQ', 'MH', 'MI'] as $k) $stages[] = ['key' => $k] + $wait;
        $stages[0]['note'] = 'Your share interest is awaiting admin approval. DB voting opens when the group is formed.';

        return [
            'key'          => 'p-' . $p->id,
            'title'        => $this->propertyTitle($p) ?? 'Property',
            'ref'          => $p->reference_code,
            'group_id'     => null,
            'group_name'   => null,
            'stage_label'  => 'Interest submitted',
            'my_stake'     => (float) $p->requested_stake_pct,
            'property_url' => "/properties/{$p->id}",
            'group_url'    => null,
            'deadline'     => null,
            'stages'       => $stages,
            'db_rows'      => [],
            'batna_rows'   => [],
            'maq_rows'     => [],
            'can_change'   => false,
            'history'      => null,
            'batna_open'   => false,
            'maq_open'     => false,
        ];
    }

    private function groupTab($g): array
    {
        $engine   = new ConsensusEngineService();
        $memberId = $g->member_id;
        $idx      = self::ORDER[$g->status] ?? self::DONE;
        $deadline = $this->stageDeadline($g);

        // ---- DB questions + this member's current vote / KR message on each ----
        $dbQs = $engine->questionsForBasket($g->id, 'DB');
        $optionsByQ = DB::table('options')->whereIn('question_id', $dbQs->pluck('id'))->orderBy('sequence')->get()->groupBy('question_id');
        $myVotes = DB::table('votes')->where('group_id', $g->id)->where('member_id', $memberId)
            ->whereIn('question_id', $dbQs->pluck('id'))->where('is_current', true)
            ->orderByDesc('round')->orderByDesc('created_at')->get()->unique('question_id')->keyBy('question_id');
        $roundsVoted = DB::table('votes')->where('group_id', $g->id)->where('member_id', $memberId)
            ->whereIn('question_id', $dbQs->pluck('id'))->pluck('round')->unique()->all();
        $goal = DB::table('goal_assignments')->where('group_id', $g->id)->where('member_id', $memberId)
            ->whereIn('question_id', $dbQs->pluck('id'))->orderByDesc('fired_at')->get()->groupBy('question_id');

        $changeRound = self::CHANGE_ROUND[$g->status] ?? null;
        $roundName = [1 => 'KR1', 2 => 'KR1 window', 3 => 'KR2'];

        $dbRows = [];
        foreach ($dbQs as $q) {
            $v = $myVotes[$q->id] ?? null;
            $opts = $optionsByQ[$q->id] ?? collect();
            $opt = $v ? $opts->firstWhere('id', $v->option_id) : null;
            $kr = ($goal[$q->id] ?? collect())->first(fn ($a) => in_array((int) $a->round, [1, 3]));
            $dbRows[] = [
                'question_id' => $q->id,
                'code'        => $q->code,
                'label'       => $q->label,
                'voted'       => $opt ? ['id' => $opt->id, 'code' => $opt->code, 'name' => $opt->display_name, 'is_anchor' => (bool) $opt->is_anchor] : null,
                'voted_in'    => $v ? ($roundName[(int) $v->round] ?? 'Round ' . $v->round) : null,
                'kr'          => $kr ? ['stage' => (int) $kr->round === 3 ? 'KR2' : 'KR1', 'code' => $kr->goal_code, 'label' => $kr->goal_label, 'text' => $kr->kr_text_final] : null,
                'options'     => $opts->map(fn ($o) => ['id' => $o->id, 'code' => $o->code, 'name' => $o->display_name, 'is_anchor' => (bool) $o->is_anchor])->values(),
                // Changing needs an existing KR1 vote; a member who never voted is sent to the vote page.
                'can_change'  => $changeRound !== null && $v !== null,
            ];
        }
        $dbAllVoted = $dbQs->isNotEmpty() && count(array_filter($dbRows, fn ($r) => $r['voted'])) === $dbQs->count();
        $hasKr1Vote = in_array(1, $roundsVoted);

        // ---- BATNA rows: same rule as VoterController::batna() -- every DB question where this
        // member's current vote is off the anchor option. Only listed once BATNA has started.
        $batnaRows = [];
        if ($idx >= 6) {
            $responses = DB::table('batna_responses')->where('group_id', $g->id)->where('member_id', $memberId)->get()->keyBy('question_id');
            $batnaTexts = DB::table('goal_assignments')->where('group_id', $g->id)->where('member_id', $memberId)->where('round', 2)->get()->keyBy('question_id');
            foreach ($dbRows as $r) {
                if (!$r['voted'] || $r['voted']['is_anchor']) continue;
                $resp = $responses[$r['question_id']] ?? null;
                $batnaRows[] = [
                    'code' => $r['code'], 'label' => $r['label'], 'current' => $r['voted'],
                    'response' => $resp?->response, 'text' => $batnaTexts[$r['question_id']]->kr_text_final ?? null,
                ];
            }
        }

        // ---- MAQ rows: same rule as VoterController::maq() -- round-4 assignments only.
        $maqRows = [];
        if ($idx >= 7) {
            $assign = DB::table('goal_assignments')->where('group_id', $g->id)->where('member_id', $memberId)->where('round', 4)->get();
            $maqResp = DB::table('maq_responses')->where('group_id', $g->id)->where('member_id', $memberId)->get()->keyBy('question_id');
            foreach ($assign as $a) {
                $q = $dbQs->firstWhere('id', $a->question_id);
                if (!$q) continue;
                $maqRows[] = ['code' => $q->code, 'label' => $q->label, 'response' => $maqResp[$a->question_id]->response ?? null, 'text' => $a->kr_text_final];
            }
        }

        $gid = $g->id;
        $stages = [];

        // DB -- the member's own KR1 vote on every DB question.
        if ($idx === 0) {
            $stages[] = $this->st('DB', 'upcoming', 'Voting opens once admin permits the group');
        } elseif ($dbAllVoted) {
            $stages[] = $this->st('DB', 'voted', 'All ' . $dbQs->count() . ' DB questions voted');
        } else {
            $stages[] = $this->st('DB', 'pending', 'You have not voted on every DB question yet', "/groups/{$gid}/vote", 'Vote on DB Questions');
        }

        // KR1 -- guidance + the self-correction window after everyone has voted.
        if ($idx < 2) {
            $stages[] = $this->st('KR1', 'upcoming', 'Starts after every member has voted');
        } elseif ($idx === 2) {
            $stages[] = in_array(2, $roundsVoted)
                ? $this->st('KR1', 'voted', 'You revised in the KR1 window')
                : $this->st('KR1', 'pending', 'Read your KR1 response and confirm or change your vote', $this->nextUrl($g), 'Review KR1');
        } else {
            $stages[] = $this->st('KR1', $hasKr1Vote ? 'voted' : 'closed', 'KR1 round closed');
        }

        // KR2 -- round-3 response window.
        if ($idx < 3) {
            $stages[] = $this->st('KR2', 'upcoming', 'Starts after the KR1 window');
        } elseif ($idx === 3) {
            $stages[] = $this->st('KR2', 'soon', 'KR2 starts soon -- any member may start it early', "/groups/{$gid}/window", 'Request KR2 now', $deadline);
        } elseif ($idx === 4) {
            $stages[] = in_array(3, $roundsVoted)
                ? $this->st('KR2', 'voted', 'You responded in KR2', null, null, $deadline)
                : $this->st('KR2', 'pending', 'Revise or confirm your position in KR2', "/groups/{$gid}/window", 'Respond to KR2', $deadline);
        } else {
            $stages[] = $this->st('KR2', in_array(3, $roundsVoted) ? 'voted' : 'closed', 'KR2 round closed');
        }

        // BATNA -- only for members whose vote is off the anchor on some question.
        if ($idx < 5) {
            $stages[] = $this->st('BATNA', 'upcoming', 'Starts after KR2 if consensus is not reached');
        } elseif ($idx === 5) {
            $stages[] = $this->st('BATNA', 'soon', 'BATNA starts soon -- any member may start it early', "/groups/{$gid}/batna", 'Request BATNA now', $deadline);
        } elseif ($idx === 6) {
            $open = array_filter($batnaRows, fn ($r) => $r['response'] === null);
            $stages[] = !$batnaRows
                ? $this->st('BATNA', 'not_required', 'Your votes are already on the anchor options')
                : ($open
                    ? $this->st('BATNA', 'pending', count($open) . ' BATNA question(s) need your answer', "/groups/{$gid}/batna", 'Answer BATNA', $deadline)
                    : $this->st('BATNA', 'voted', 'BATNA answered', null, null, $deadline));
        } else {
            $answered = DB::table('batna_responses')->where('group_id', $gid)->where('member_id', $memberId)->exists();
            $stages[] = $this->st('BATNA', $answered ? 'voted' : 'not_required', $answered ? 'BATNA round closed' : 'Not needed for you');
        }

        // MAQ
        if ($idx < 7) {
            $stages[] = $this->st('MAQ', 'upcoming', 'Only if BATNA does not settle a question');
        } elseif ($idx === 7) {
            if ($g->status === 'consensus_stalled') {
                $stages[] = $this->st('MAQ', 'closed', 'Consensus stalled -- see the group chat', "/groups/{$gid}/chat", 'Open group chat');
            } else {
                $open = array_filter($maqRows, fn ($r) => $r['response'] === null);
                $stages[] = !$maqRows
                    ? $this->st('MAQ', 'not_required', 'No MAQ question for you -- check if your consent is asked', "/groups/{$gid}/maq", 'Open MAQ', $deadline)
                    : ($open
                        ? $this->st('MAQ', 'pending', count($open) . ' MAQ question(s) need your answer', "/groups/{$gid}/maq", 'Answer MAQ', $deadline)
                        : $this->st('MAQ', 'voted', 'MAQ answered', null, null, $deadline));
            }
        } else {
            $answered = DB::table('maq_responses')->where('group_id', $gid)->where('member_id', $memberId)->exists();
            $stages[] = $this->st('MAQ', $answered ? 'voted' : 'not_required', $answered ? 'MAQ round closed' : 'Not needed for you');
        }

        // MH / MI -- parallel baskets, independent of groups.status.
        foreach (['MH', 'MI'] as $basket) {
            $qs = $engine->questionsForBasket($gid, $basket);
            if ($idx === 0 || $qs->isEmpty()) {
                $stages[] = $this->st($basket, 'upcoming', $qs->isEmpty() ? 'No questions yet' : 'Opens once the group is permitted');
                continue;
            }
            if ($basket === 'MI' && !$engine->miIsUnlocked($gid)) {
                $stages[] = $this->st('MI', 'locked', 'Opens once DB and MH are mostly agreed');
                continue;
            }
            $votedCount = DB::table('votes')->where('group_id', $gid)->where('member_id', $memberId)
                ->whereIn('question_id', $qs->pluck('id'))->where('round', 1)->distinct()->count('question_id');
            $name = $basket === 'MH' ? 'Must-Have' : 'Lifecycle';
            $stages[] = $votedCount >= $qs->count()
                ? $this->st($basket, 'voted', "All {$qs->count()} {$name} questions voted")
                : $this->st($basket, 'pending', "{$votedCount} of {$qs->count()} {$name} questions voted", "/groups/{$gid}/vote/" . strtolower($basket), "Vote on {$basket} Questions");
        }

        $property = $g->property_id ? DB::table('properties')->where('id', $g->property_id)->first() : null;

        return [
            'key'          => 'g-' . $gid,
            'title'        => $this->propertyTitle($property) ?? $g->name,
            'ref'          => $property->reference_code ?? null,
            'group_id'     => $gid,
            'group_name'   => $g->name,
            'stage_label'  => $this->statusLabel($g->status),
            'my_stake'     => (float) $g->my_stake,
            'property_url' => $property ? "/properties/{$property->id}" : null,
            'group_url'    => "/groups/{$gid}",
            'deadline'     => $deadline,
            'stages'       => $stages,
            'db_rows'      => $dbRows,
            'batna_rows'   => $batnaRows,
            'maq_rows'     => $maqRows,
            'can_change'   => $changeRound !== null,
            'history'      => $this->history($gid, $memberId, $dbQs, $optionsByQ),
            'batna_open'   => $idx === 6,
            'maq_open'     => $g->status === 'maq',
        ];
    }

    /**
     * Voting history for the dashboard's Share / DB / BATNA / MAQ tabs, read from vote_history
     * (the append-only audit log every vote, BATNA, MAQ and stake change already writes).
     * Each tab is a grid: one row per question (or "Your share"), one column per moment the
     * member changed something (events within the same minute = one submission = one column),
     * and the cell holds what they chose at that moment, flagged when it differs from before.
     */
    private function history(string $groupId, string $memberId, $dbQs, $optionsByQ): array
    {
        $events = DB::table('vote_history')->where('group_id', $groupId)->where('member_id', $memberId)
            ->orderBy('recorded_at')->orderBy('created_at')->get();

        $optName = [];
        foreach ($dbQs as $q) {
            foreach ($optionsByQ[$q->id] ?? [] as $o) $optName[$q->code][$o->code] = $o->display_name;
        }
        $roundName = [1 => 'KR1', 2 => 'KR1 window', 3 => 'KR2'];
        $dbRows = $dbQs->map(fn ($q) => ['code' => $q->code, 'label' => $q->label])->all();

        $db = $this->grid($events->where('response_type', 'vote')->whereIn('question_code', $dbQs->pluck('code')),
            $dbRows,
            fn ($e) => ['value' => strtoupper((string) $e->option_code), 'title' => $optName[$e->question_code][$e->option_code] ?? null, 'cmp' => $e->option_code],
            fn ($e) => $roundName[(int) $e->round] ?? null);

        $yn = fn ($v) => $v === 'yes' ? 'Yes' : ($v === 'no' ? 'No' : ucfirst((string) $v));
        $batna = $this->grid($events->where('response_type', 'batna'), $dbRows,
            fn ($e) => ['value' => $yn($e->response_value) . ($e->option_code ? ' · ' . strtoupper($e->option_code) : ''), 'title' => $e->option_code ? ($optName[$e->question_code][$e->option_code] ?? null) : null, 'cmp' => $e->response_value . $e->option_code],
            fn () => 'BATNA');

        $maq = $this->grid($events->whereIn('response_type', ['maq', 'maq_consent']), $dbRows,
            fn ($e) => $e->response_type === 'maq'
                ? ['value' => $yn($e->response_value), 'title' => 'MAQ answer', 'cmp' => 'a' . $e->response_value]
                : ['value' => $e->response_value === 'agreed' ? 'Consent: agreed' : 'Consent: declined', 'title' => 'Consent to set aside members', 'cmp' => 'c' . $e->response_value],
            fn ($e) => $e->response_type === 'maq' ? 'MAQ' : 'MAQ consent');

        $shareTypes = ['stake_initial', 'stake_confirmed', 'stake_change', 'exit_initiated', 'exit_claimed'];
        $share = $this->grid($events->whereIn('response_type', $shareTypes)->map(function ($e) { $e->question_code = 'SHARE'; return $e; }),
            [['code' => 'SHARE', 'label' => 'Your share']],
            function ($e) {
                $v = (string) $e->response_value;
                $pct = fn ($x) => rtrim(rtrim(number_format((float) $x, 2, '.', ''), '0'), '.') . '%';
                return match ($e->response_type) {
                    'stake_change'    => (function () use ($v, $pct) { [$a, $b] = array_pad(array_map('trim', explode('->', $v)), 2, null);
                                            return ['value' => $pct($a) . ' → ' . $pct($b), 'title' => 'Share changed', 'cmp' => $b]; })(),
                    'stake_initial'   => ['value' => $pct($v), 'title' => 'Initial share', 'cmp' => (float) $v],
                    'stake_confirmed' => ['value' => $pct($v) . ' confirmed', 'title' => 'Share confirmed', 'cmp' => (float) $v],
                    'exit_initiated'  => ['value' => 'Exit started (' . $pct($v) . ')', 'title' => 'Exit requested', 'cmp' => 'exit'],
                    'exit_claimed'    => ['value' => '+' . $pct($v) . ' claimed', 'title' => 'Claimed from an exit', 'cmp' => 'claim' . $v],
                };
            },
            fn ($e) => ['stake_initial' => 'Initial', 'stake_confirmed' => 'Confirmed', 'stake_change' => 'Change', 'exit_initiated' => 'Exit', 'exit_claimed' => 'Claim'][$e->response_type] ?? null);

        return ['share' => $share, 'db' => $db, 'batna' => $batna, 'maq' => $maq];
    }

    // Rows x time-columns grid. Rows with no event at all are dropped (except when every row
    // is empty, in which case the grid is simply empty).
    private function grid($events, array $rows, callable $cell, callable $tag): array
    {
        $cols = [];
        $cells = [];
        $last = [];
        foreach ($events as $e) {
            $at = Carbon::parse($e->recorded_at);
            $key = $at->format('Y-m-d H:i');
            if (!isset($cols[$key])) $cols[$key] = ['key' => $key, 'at' => $at->toIso8601String(), 'tags' => []];
            $t = $tag($e);
            if ($t && !in_array($t, $cols[$key]['tags'])) $cols[$key]['tags'][] = $t;
            $c = $cell($e);
            $code = $e->question_code;
            $c['changed'] = array_key_exists($code, $last) && $last[$code] !== $c['cmp'];
            $c['first'] = !array_key_exists($code, $last);
            $last[$code] = $c['cmp'];
            unset($c['cmp']);
            $cells[$code][$key] = $c;
        }
        $outRows = [];
        foreach ($rows as $r) {
            if (empty($cells[$r['code']])) continue;
            $outRows[] = $r + ['cells' => $cells[$r['code']]];
        }
        return ['columns' => array_values($cols), 'rows' => $outRows];
    }

    private function st(string $key, string $state, string $note, ?string $url = null, ?string $cta = null, ?string $deadline = null): array
    {
        return compact('key', 'state', 'note', 'url', 'cta', 'deadline');
    }

    // When the group's current timed stage closes (same clocks ConsensusTimelineService uses).
    private function stageDeadline($g): ?string
    {
        if (!$g->stage_entered_at) return null;
        $start = Carbon::parse($g->stage_entered_at);
        $end = match ($g->status) {
            'kr2_pending'   => $start->copy()->addDays((int) config('consensus.kr2_wait_days', 3)),
            'kr2'           => $start->copy()->addDays((int) config('consensus.kr2_response_days', 3)),
            'batna_pending' => $start->copy()->addDays((int) config('consensus.batna_wait_days', 3)),
            'batna'         => $start->copy()->addDays((int) config('consensus.batna_response_days', 5)),
            'maq'           => $start->copy()->addHours((int) config('consensus.maq_response_hours', 72)),
            default         => null,
        };
        return $end?->toIso8601String();
    }

    private function nextUrl($g): string
    {
        return match ($g->status) {
            'polis_shown'  => "/groups/{$g->id}/polis",
            'doodle_shown' => "/groups/{$g->id}/position-map",
            default        => "/groups/{$g->id}/window",
        };
    }

    private function statusLabel(string $status): string
    {
        return [
            'forming' => 'Forming', 'active' => 'KR1 voting', 'voting' => 'KR1 voting',
            'polis_shown' => 'Values reveal', 'doodle_shown' => 'Position map', 'window_open' => 'KR1 window',
            'window_closed' => 'KR1 window closed', 'goal_fired' => 'KR1 guidance sent',
            'kr2_pending' => 'KR2 starting soon', 'kr2' => 'KR2', 'batna_pending' => 'BATNA starting soon',
            'batna' => 'BATNA', 'maq' => 'MAQ', 'consensus_stalled' => 'Consensus stalled',
            'stake_reconciliation' => 'Stake reconciliation', 'seller_discussion' => 'Seller discussion',
            'agreement' => 'Agreement', 'complete' => 'Complete',
        ][$status] ?? ucwords(str_replace('_', ' ', $status));
    }
}
