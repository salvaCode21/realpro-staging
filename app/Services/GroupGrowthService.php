<?php

namespace App\Services;

use App\Http\Controllers\Admin\AdminController;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 24 Dec 2026 -- Analytics "Group growth": how each group's filled share and member count
 * changed over time, and what each change led to (gap opened / closed, fully funded, full).
 *
 * History is rebuilt by replaying, in time order:
 *  - a member joining   -> vote_history 'stake_initial' (or group_members.joined_at)
 *  - a share change     -> vote_history 'stake_change' ("old -> new")
 *  - a member leaving   -> status reserve_list / exited (exit record time, else updated_at)
 * plus consensus_timeline_events as context. Only members who were ever active count;
 * waiting-list members never held a share.
 */
class GroupGrowthService
{
    private const ACTIVE_LIKE = ['active', 'reserve_list', 'exited', 'exit_request_pending'];
    private const TIMELINE_LABELS = [
        'maq_triggered'        => 'MAQ round started',
        'maq_failed_reserved'  => 'MAQ failed: dissenting members moved to reserve',
        'low_voting_broadcast' => 'Low voting turnout reminder sent',
    ];

    /**
     * @param array $bucketKeys ordered 'Y-m-d' bucket starts (same as the trend charts)
     */
    public function build(Carbon $from, Carbon $now, array $bucketKeys): array
    {
        $groups = DB::table('groups')->leftJoin('properties as p', 'p.id', '=', 'groups.property_id')->orderBy('groups.name')
            ->get(['groups.id', 'groups.name', 'groups.status', 'groups.created_at', 'groups.property_cost', 'p.expected_price_lacs', 'p.city', 'groups.property_city']);
        $max = (int) config('consensus.max_group_members', 20);

        $members = DB::table('group_members as gm')->leftJoin('users as u', 'u.id', '=', 'gm.user_id')
            ->whereIn('gm.status', self::ACTIVE_LIKE)
            ->get(['gm.id', 'gm.group_id', 'gm.stake_pct', 'gm.status', 'gm.anonymous_label', 'gm.joined_at', 'gm.created_at', 'gm.updated_at', 'u.name'])
            ->groupBy('group_id');
        $hist = DB::table('vote_history')->whereIn('response_type', ['stake_initial', 'stake_change'])
            ->orderBy('recorded_at')->get(['member_id', 'group_id', 'response_type', 'response_value', 'recorded_at'])->groupBy('member_id');
        $exits = DB::table('group_member_exits')->get(['exiting_member_id', 'stake_transferred_at', 'resolved_at', 'created_at'])
            ->keyBy('exiting_member_id');
        $timeline = DB::table('consensus_timeline_events')->where('created_at', '>=', $from)->orderBy('created_at')
            ->get(['group_id', 'event_type', 'created_at'])->groupBy('group_id');

        $phaseOf = [];
        foreach (AdminController::GROUP_PHASES as $ph => $sts) foreach ($sts as $s) $phaseOf[$s] = $ph;

        // Bucket end times (exclusive): each bucket ends where the next starts; the last ends now.
        $ends = [];
        $keys = array_values($bucketKeys);
        foreach ($keys as $i => $k) $ends[] = isset($keys[$i + 1]) ? Carbon::parse($keys[$i + 1]) : $now->copy()->addSecond();

        $out = [];
        $feed = [];
        $totals = ['members' => array_fill(0, count($ends), 0), 'funded' => array_fill(0, count($ends), 0)];

        foreach ($groups as $g) {
            $events = $this->eventsFor($members[$g->id] ?? collect(), $hist, $exits);
            // replay
            $cur = []; $share = 0.0; $count = 0; $points = []; $log = [];
            foreach ($events as $e) {
                $beforeShare = $share; $beforeCount = $count;
                if ($e['kind'] === 'join') { $cur[$e['member']] = $e['pct']; $count++; $share += $e['pct']; }
                elseif ($e['kind'] === 'change') {
                    $old = $cur[$e['member']] ?? $e['old'];
                    $cur[$e['member']] = $e['new']; $share += $e['new'] - $old; $e['old'] = $old;
                } else { // leave
                    $e['pct'] = $cur[$e['member']] ?? 0; $share -= $e['pct']; unset($cur[$e['member']]); $count--;
                }
                $share = round($share, 2);
                $points[] = ['t' => $e['t'], 'share' => $share, 'members' => $count];
                $log[] = $this->describe($e, $beforeShare, $share, $beforeCount, $count, $max);
            }
            foreach ($timeline[$g->id] ?? [] as $t) {
                $log[] = ['t' => Carbon::parse($t->created_at), 'type' => 'consensus', 'title' => self::TIMELINE_LABELS[$t->event_type] ?? ucfirst(str_replace('_', ' ', $t->event_type)),
                    'share_delta' => 0, 'member_delta' => 0, 'share_after' => null, 'members_after' => null, 'consequences' => []];
            }
            usort($log, fn ($a, $b) => $a['t'] <=> $b['t']);

            // state at a moment = last point at/before it
            $at = function (Carbon $t) use ($points) {
                $s = ['share' => 0.0, 'members' => 0];
                foreach ($points as $p) { if ($p['t']->lt($t)) $s = $p; else break; }
                return $s;
            };
            $start = $at($from);
            $shareSeries = []; $memberSeries = [];
            foreach ($ends as $i => $end) {
                $s = $at($end);
                $shareSeries[] = $s['share']; $memberSeries[] = $s['members'];
                $totals['members'][$i] += $s['members'];
                if ($s['share'] >= 99.99) $totals['funded'][$i]++;
            }
            $inRange = array_values(array_filter($log, fn ($l) => $l['t']->gte($from)));
            $nowShare = $share; $nowCount = $count;
            $cost = $g->property_cost > 0 ? (float) $g->property_cost : ($g->expected_price_lacs ? (float) $g->expected_price_lacs * 1e5 : null);

            $out[] = [
                'id' => $g->id, 'name' => $g->name, 'city' => $g->city ?: $g->property_city,
                'phase' => $phaseOf[$g->status] ?? 'consensus', 'status' => $g->status,
                'share_now' => $nowShare, 'share_start' => (float) $start['share'], 'share_delta' => round($nowShare - (float) $start['share'], 2),
                'members_now' => $nowCount, 'members_start' => (int) $start['members'], 'members_delta' => $nowCount - (int) $start['members'],
                'joined' => count(array_filter($inRange, fn ($l) => $l['type'] === 'join')),
                'left' => count(array_filter($inRange, fn ($l) => in_array($l['type'], ['reserve', 'exit'], true))),
                'gap' => round(max(0, 100 - $nowShare), 2),
                'gap_inr' => $cost ? round(max(0, 100 - $nowShare) / 100 * $cost) : null,
                'max_members' => $max,
                'outlook' => $this->outlook($nowShare, $nowCount, $max, $g->status),
                'series' => ['share' => $shareSeries, 'members' => $memberSeries],
                'events' => array_map(fn ($l) => $this->export($l), array_reverse(array_slice($log, -60))),
            ];
            foreach ($inRange as $l) $feed[] = $this->export($l) + ['group' => $g->name, 'group_id' => $g->id];
        }

        usort($feed, fn ($a, $b) => strcmp($b['at'], $a['at']));
        $n = count($out);
        return [
            'groups' => $out,
            'feed' => array_slice($feed, 0, 80),
            'series' => $totals,
            'summary' => [
                // gross movement in the period: every increase / every drop, not the net per group
                'share_added' => round(array_sum(array_map(fn ($e) => max(0, $e['share_delta']), $feed)), 1),
                'share_lost' => round(array_sum(array_map(fn ($e) => min(0, $e['share_delta']), $feed)), 1),
                'members_joined' => array_sum(array_column($out, 'joined')),
                'members_left' => array_sum(array_column($out, 'left')),
                'funded' => count(array_filter($out, fn ($g) => $g['share_now'] >= 99.99)),
                'with_gap' => count(array_filter($out, fn ($g) => $g['share_now'] < 99.99 && $g['members_now'] > 0)),
                'avg_fill' => $n ? round(array_sum(array_column($out, 'share_now')) / $n, 1) : 0,
            ],
        ];
    }

    private function eventsFor($members, $hist, $exits): array
    {
        $ev = [];
        foreach ($members as $m) {
            $rows = $hist[$m->id] ?? collect();
            $init = $rows->firstWhere('response_type', 'stake_initial');
            $changes = $rows->where('response_type', 'stake_change');
            $deltas = 0.0;
            $parsed = [];
            foreach ($changes as $c) {
                [$o, $n] = array_map(fn ($v) => (float) trim($v), array_pad(explode('->', (string) $c->response_value), 2, 0));
                $parsed[] = ['t' => Carbon::parse($c->recorded_at), 'old' => $o, 'new' => $n];
                $deltas += $n - $o;
            }
            $label = $m->anonymous_label ?: 'Member';
            $who = $m->name ? "{$m->name} ({$label})" : $label;
            $joinT = $init ? Carbon::parse($init->recorded_at) : Carbon::parse($m->joined_at ?: $m->created_at);
            $joinPct = $init ? (float) $init->response_value : max(0, (float) $m->stake_pct - $deltas);
            $ev[] = ['kind' => 'join', 't' => $joinT, 'member' => $m->id, 'who' => $who, 'pct' => $joinPct];
            foreach ($parsed as $p) {
                if ($p['t']->lt($joinT)) $p['t'] = $joinT->copy()->addSecond();
                $ev[] = ['kind' => 'change', 'member' => $m->id, 'who' => $who] + $p;
            }
            if (in_array($m->status, ['reserve_list', 'exited'], true)) {
                $x = $exits[$m->id] ?? null;
                $t = Carbon::parse($x->stake_transferred_at ?? $x->resolved_at ?? $m->updated_at ?? $m->created_at);
                if ($t->lt($joinT)) $t = $joinT->copy()->addSeconds(2);
                $ev[] = ['kind' => 'leave', 't' => $t, 'member' => $m->id, 'who' => $who, 'reason' => $m->status === 'exited' ? 'exit' : 'reserve'];
            }
        }
        usort($ev, fn ($a, $b) => $a['t'] <=> $b['t'] ?: (['join' => 0, 'change' => 1, 'leave' => 2][$a['kind']] <=> ['join' => 0, 'change' => 1, 'leave' => 2][$b['kind']]));
        return $ev;
    }

    private function describe(array $e, float $s0, float $s1, int $c0, int $c1, int $max): array
    {
        $pct = fn ($v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') . '%';
        $cons = [];
        if ($s0 < 99.99 && $s1 >= 99.99) $cons[] = ['tone' => 'good', 'text' => 'Property is now fully funded (100%). The group can move on to buying.'];
        elseif ($s1 > 100.01) $cons[] = ['tone' => 'critical', 'text' => 'Share is over-allocated by ' . $pct($s1 - 100) . '. Someone must reduce their share.'];
        elseif ($s0 >= 99.99 && $s1 < 99.99) $cons[] = ['tone' => 'critical', 'text' => 'A gap of ' . $pct(100 - $s1) . ' opened. Existing members can top up or new members can join.'];
        elseif ($s1 > $s0) $cons[] = ['tone' => 'good', 'text' => 'Gap narrowed to ' . $pct(max(0, 100 - $s1)) . '.'];
        elseif ($s1 < $s0) $cons[] = ['tone' => 'serious', 'text' => 'Gap widened to ' . $pct(100 - $s1) . '.'];
        if ($c1 >= $max && $c0 < $max) $cons[] = ['tone' => 'warning', 'text' => "Group reached its member limit ({$max}). No new members can join."];
        if ($e['kind'] === 'leave' && $c1 === 0) $cons[] = ['tone' => 'critical', 'text' => 'No active members left in this group.'];

        [$type, $title] = match ($e['kind']) {
            'join' => ['join', "{$e['who']} joined with " . $pct($e['pct'])],
            'change' => [$e['new'] >= $e['old'] ? 'increase' : 'decrease',
                "{$e['who']} " . ($e['new'] >= $e['old'] ? 'raised' : 'reduced') . ' share ' . $pct($e['old']) . ' → ' . $pct($e['new'])],
            default => [$e['reason'], "{$e['who']} " . ($e['reason'] === 'exit' ? 'exited the group' : 'moved to the reserve list') . ' (' . $pct($e['pct']) . ')'],
        };
        return ['t' => $e['t'], 'type' => $type, 'title' => $title, 'share_delta' => round($s1 - $s0, 2), 'member_delta' => $c1 - $c0,
                'share_after' => $s1, 'members_after' => $c1, 'consequences' => $cons];
    }

    private function outlook(float $share, int $count, int $max, string $status): array
    {
        if ($count === 0) return ['tone' => 'neutral', 'text' => 'No active members yet'];
        if ($share > 100.01) return ['tone' => 'critical', 'text' => 'Over-allocated: share must be reduced'];
        if ($share >= 99.99) return ['tone' => 'good', 'text' => in_array($status, ['seller_discussion', 'agreement', 'complete', 'llp_formation', 'valuation', 'purchase_vote'], true)
            ? 'Fully funded and buying' : 'Fully funded: ready once all deal-breakers agree'];
        if ($count >= $max) return ['tone' => 'critical', 'text' => 'Member limit reached with a gap: existing members must top up'];
        if ($share >= 75) return ['tone' => 'warning', 'text' => 'Close: a top-up or one new member can close the gap'];
        return ['tone' => 'serious', 'text' => 'Needs more members to fill the property'];
    }

    private function export(array $l): array
    {
        return ['at' => $l['t']->toIso8601String(), 'type' => $l['type'], 'title' => $l['title'], 'share_delta' => $l['share_delta'],
                'member_delta' => $l['member_delta'], 'share_after' => $l['share_after'], 'members_after' => $l['members_after'],
                'consequences' => $l['consequences']];
    }
}
