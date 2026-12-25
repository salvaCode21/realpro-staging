<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

/**
 * 22 Dec 2026 -- admin Analytics: users, properties, groups / consensus and engagement, with a
 * time-range switch (30 days / 90 days / 12 months / all time). Trend series are bucketed by
 * day, week or month to match the range; headline numbers carry a delta vs the previous period
 * of the same length. Replaces the old GOAL-effectiveness-only page (whose query read a column
 * that does not exist -- goal_assignments has voter_moved_after, not moved_after).
 * Permission: view_analytics (route name admin.analytics).
 */
class AnalyticsController extends Controller
{
    private const RANGES = [
        '30d' => ['days' => 30, 'bucket' => 'day', 'label' => 'Last 30 days'],
        '90d' => ['days' => 90, 'bucket' => 'week', 'label' => 'Last 90 days'],
        '12m' => ['days' => 365, 'bucket' => 'month', 'label' => 'Last 12 months'],
        'all' => ['days' => null, 'bucket' => 'month', 'label' => 'All time'],
    ];

    public function index(Request $request)
    {
        $key = array_key_exists($request->query('range'), self::RANGES) ? $request->query('range') : '90d';
        $cfg = self::RANGES[$key];
        $now = now();

        if ($cfg['days'] === null) {
            $first = collect(['users', 'properties', 'groups'])->map(fn ($t) => DB::table($t)->min('created_at'))->filter()->min();
            $from = $first ? Carbon::parse($first)->startOfMonth() : $now->copy()->subMonths(11)->startOfMonth();
            if ($from->diffInMonths($now) < 5) $from = $now->copy()->subMonths(5)->startOfMonth();
        } else {
            $from = $now->copy()->subDays($cfg['days'] - 1)->startOfDay();
        }
        $prevFrom = $cfg['days'] === null ? null : $from->copy()->subDays($cfg['days']);
        $bucket = $cfg['bucket'];

        // ---------- helpers
        $nonAdmin = fn () => DB::table('users')->where('is_admin', false);
        $between = fn ($q, $col, $a, $b) => $q->where($col, '>=', $a)->where($col, '<', $b);
        $kpi = function (callable $base, string $col = 'created_at') use ($from, $prevFrom, $now, $between) {
            $cur = $between($base(), $col, $from, $now->copy()->addSecond())->count();
            $prev = $prevFrom ? $between($base(), $col, $prevFrom, $from)->count() : null;
            return ['value' => $cur, 'prev' => $prev];
        };

        $labels = $this->bucketKeys($from, $now, $bucket);
        $series = function (callable $base, string $col = 'created_at') use ($from, $bucket, $labels) {
            $rows = $base()->where($col, '>=', $from)
                ->selectRaw("date_trunc('{$bucket}', {$col}) as b, count(*) as n")->groupByRaw('1')->pluck('n', 'b');
            $map = [];
            foreach ($rows as $b => $n) $map[Carbon::parse($b)->format('Y-m-d')] = (int) $n;
            return array_map(fn ($k) => $map[$k] ?? 0, array_keys($labels));
        };
        $has = fn ($t) => Schema::hasTable($t);

        // ---------- overview KPIs (period counts + deltas)
        $kpis = [
            'signups'   => $kpi($nonAdmin),
            'listings'  => $kpi(fn () => DB::table('properties')),
            'interests' => $kpi(fn () => DB::table('property_interests')),
            'groups'    => $kpi(fn () => DB::table('groups')),
            'votes'     => $kpi(fn () => DB::table('votes')),
            'messages'  => $has('group_messages') ? $kpi(fn () => DB::table('group_messages')) : ['value' => 0, 'prev' => null],
        ];

        $totals = [
            'users'          => $nonAdmin()->count(),
            'admins'         => DB::table('users')->where('is_admin', true)->count(),
            'properties_live' => DB::table('properties')->where('admin_status', 'approved')->where('is_active', true)->count(),
            'properties'     => DB::table('properties')->count(),
            'groups'         => DB::table('groups')->count(),
            'groups_active'  => DB::table('groups')->whereNotIn('status', ['forming', 'complete'])->count(),
            'members'        => DB::table('group_members')->where('status', 'active')->distinct('user_id')->count('user_id'),
            // Agreed cost, or the linked property's asking price when no cost is set yet.
            'value_in_groups' => (float) DB::table('groups')->leftJoin('properties', 'properties.id', '=', 'groups.property_id')
                ->selectRaw('coalesce(sum(case when groups.property_cost > 0 then groups.property_cost else properties.expected_price_lacs * 100000 end), 0) as v')->value('v'),
        ];

        $trends = [
            'labels'    => array_values($labels),
            'signups'   => $series($nonAdmin),
            'interests' => $series(fn () => DB::table('property_interests')),
            'groups'    => $series(fn () => DB::table('groups')),
            'listings'  => $series(fn () => DB::table('properties')),
            'votes'     => $series(fn () => DB::table('votes')),
            'messages'  => $has('group_messages') ? $series(fn () => DB::table('group_messages')) : array_fill(0, count($labels), 0),
        ];

        // ---------- funnels (all time)
        $investorFunnel = [
            ['label' => 'Registered users', 'value' => $totals['users']],
            ['label' => 'Showed interest in a property', 'value' => DB::table('property_interests')->distinct('user_id')->count('user_id')],
            ['label' => 'Interest approved', 'value' => DB::table('property_interests')->where('status', 'approved')->distinct('user_id')->count('user_id')],
            ['label' => 'Active group member', 'value' => $totals['members']],
            ['label' => 'In a group at agreement or complete', 'value' => DB::table('group_members')->join('groups', 'groups.id', '=', 'group_members.group_id')
                ->where('group_members.status', 'active')->whereIn('groups.status', ['agreement', 'complete'])->distinct('group_members.user_id')->count('group_members.user_id')],
        ];
        $listingFunnel = [
            ['label' => 'Listing started', 'value' => DB::table('properties')->count()],
            ['label' => 'Stage 2 done', 'value' => DB::table('properties')->where('submission_stage', '>=', 2)->count()],
            ['label' => 'Stage 3 submitted', 'value' => DB::table('properties')->where('submission_stage', '>=', 3)->count()],
            ['label' => 'Approved', 'value' => DB::table('properties')->where('admin_status', 'approved')->count()],
            ['label' => 'Live on site', 'value' => $totals['properties_live']],
        ];

        // ---------- users
        $users = [
            'by_role' => $this->countBy($nonAdmin(), 'role', fn ($v) => $this->roleLabel($v)),
            'by_city' => $this->countBy($nonAdmin(), 'city', fn ($v) => $v ? ucwords(strtolower($v)) : 'Not given', 10),
            // Codes as asked in ProfileSetup.vue.
            'liquidity' => $this->countBy($nonAdmin(), 'liquidity_tier', fn ($v) => [1 => 'Under ₹10L', 2 => '₹10L – ₹25L', 3 => '₹25L – ₹50L', 4 => 'Above ₹50L'][(int) $v] ?? 'Not answered'),
            'interest' => $this->countBy($nonAdmin(), 'investment_interest', fn ($v) => [1 => 'Capital growth', 2 => 'Rental income', 3 => 'Both'][(int) $v] ?? 'Not answered'),
            'joint' => $this->countBy($nonAdmin(), 'joint_preference', fn ($v) => [1 => 'Open to anyone', 2 => 'Wants to know more', 3 => 'Flexible'][(int) $v] ?? 'Not answered'),
            'ui_flow' => $this->countBy($nonAdmin(), 'ui_flow_preference', fn ($v) => ['classic' => 'Classic list', 'swipe' => 'Swipe cards'][$v] ?? 'Not chosen'),
            'recent' => $nonAdmin()->orderByDesc('created_at')->limit(8)->get(['name', 'city', 'role', 'created_at'])
                ->map(fn ($u) => ['name' => $u->name, 'city' => $u->city, 'role' => $this->roleLabel($u->role), 'at' => $this->iso($u->created_at)]),
        ];

        // ---------- properties
        $priceBands = [['Under ₹50 L', 0, 50], ['₹50 L – 1 Cr', 50, 100], ['₹1 – 2 Cr', 100, 200], ['₹2 – 5 Cr', 200, 500], ['₹5 Cr +', 500, null]];
        $properties = [
            'by_status' => $this->countBy(DB::table('properties'), 'admin_status', fn ($v) => ucfirst($v ?: 'pending')),
            'by_type'   => $this->countBy(DB::table('properties'), 'property_type', fn ($v) => $v ? ucwords(str_replace('_', ' ', $v)) : 'Not given'),
            'by_city'   => $this->countBy(DB::table('properties'), 'city', fn ($v) => $v ? ucwords(strtolower($v)) : 'Not given', 10),
            'price_bands' => collect($priceBands)->map(fn ($b) => ['label' => $b[0], 'value' => DB::table('properties')
                ->whereNotNull('expected_price_lacs')->where('expected_price_lacs', '>=', $b[1])
                ->when($b[2] !== null, fn ($q) => $q->where('expected_price_lacs', '<', $b[2]))->count()])->values(),
            'avg_price_lacs' => round((float) DB::table('properties')->whereNotNull('expected_price_lacs')->avg('expected_price_lacs'), 1),
            'top' => $this->topProperties(),
        ];

        // ---------- groups & consensus
        $phases = AdminController::GROUP_PHASES;
        $statusCounts = DB::table('groups')->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $phaseNames = ['forming' => 'Forming', 'consensus' => 'Consensus voting', 'resolution' => 'BATNA / MAQ', 'stake' => 'Stake top-up', 'buying' => 'Buying', 'agreement' => 'Agreement', 'complete' => 'Complete'];
        $byPhase = collect($phases)->map(fn ($sts, $ph) => ['label' => $phaseNames[$ph], 'key' => $ph, 'value' => collect($sts)->sum(fn ($s) => (int) ($statusCounts[$s] ?? 0))])->values();

        $sizes = DB::table('group_members')->where('status', 'active')->selectRaw('group_id, count(*) as n, sum(stake_pct) as stake')->groupBy('group_id')->get();
        $sizeBands = [['1–2', 1, 2], ['3–5', 3, 5], ['6–10', 6, 10], ['11–20', 11, 20], ['20 +', 21, 9999]];
        $stakeBands = [['Under 50%', 0, 50], ['50–75%', 50, 75], ['75–99%', 75, 99.995], ['100%', 99.995, 1000]];

        $dbQuestions = DB::table('db_questions')->whereNull('group_id')->where('is_active', true)->where('basket', 'DB')->orderBy('sequence')->get(['id', 'code', 'label']);
        $groupsVoting = max(1, DB::table('group_consensus')->distinct('group_id')->count('group_id'));
        $resolvedByQ = DB::table('group_consensus')->where('status', 'resolved')->selectRaw('question_id, count(*) as n')->groupBy('question_id')->pluck('n', 'question_id');
        $anchorByQ = DB::table('group_consensus')->selectRaw('question_id, avg(anchor_pct) as a')->groupBy('question_id')->pluck('a', 'question_id');

        $goal = DB::table('goal_assignments')->selectRaw('goal_code, count(*) as total, sum(case when voter_moved_after then 1 else 0 end) as moved, sum(case when dispatched then 1 else 0 end) as sent')
            ->groupBy('goal_code')->orderBy('goal_code')->get()
            ->map(fn ($g) => ['code' => $g->goal_code, 'total' => (int) $g->total, 'moved' => (int) $g->moved, 'sent' => (int) $g->sent]);

        $yesNo = fn ($t) => $has($t) ? DB::table($t)->selectRaw('response, count(*) as n')->groupBy('response')->pluck('n', 'response') : collect();
        $batna = $yesNo('batna_responses');
        $maq = $yesNo('maq_responses');

        $groups = [
            'by_phase' => $byPhase,
            'sizes' => collect($sizeBands)->map(fn ($b) => ['label' => $b[0] . ' members', 'value' => $sizes->filter(fn ($s) => $s->n >= $b[1] && $s->n <= $b[2])->count()])->values(),
            'stake' => collect($stakeBands)->map(fn ($b) => ['label' => $b[0], 'value' => $sizes->filter(fn ($s) => $s->stake >= $b[1] && $s->stake < $b[2])->count()])->values(),
            'avg_members' => $sizes->count() ? round($sizes->avg('n'), 1) : 0,
            'avg_stake' => $sizes->count() ? round($sizes->avg('stake'), 1) : 0,
            'deal_breakers' => $dbQuestions->map(fn ($q) => [
                'code' => $q->code, 'label' => $q->label,
                'resolved' => (int) ($resolvedByQ[$q->id] ?? 0),
                'groups' => $groupsVoting,
                'avg_anchor' => isset($anchorByQ[$q->id]) ? round((float) $anchorByQ[$q->id], 1) : null,
            ])->values(),
            'goal' => $goal,
            'batna' => ['yes' => (int) ($batna['yes'] ?? 0), 'no' => (int) ($batna['no'] ?? 0)],
            'maq' => ['yes' => (int) ($maq['yes'] ?? 0), 'no' => (int) ($maq['no'] ?? 0)],
            'reserve' => DB::table('group_members')->where('status', 'reserve_list')->count(),
            'exits' => DB::table('group_members')->where('status', 'exit_request_pending')->count(),
            'votes_by_round' => DB::table('votes')->selectRaw('round, count(*) as n')->groupBy('round')->orderBy('round')->get()
                ->map(fn ($r) => ['label' => ['1' => 'KR1', '2' => '48-hour window', '3' => 'KR2', '4' => 'BATNA', '5' => 'Final'][(string) $r->round] ?? "Round {$r->round}", 'value' => (int) $r->n])->values(),
            'list' => $this->groupTable(),
        ];

        // ---------- engagement
        $engagement = [
            'visits'   => $has('property_visit_requests') ? $this->countBy(DB::table('property_visit_requests'), 'status', fn ($v) => ucfirst($v)) : [],
            'interests_status' => $this->countBy(DB::table('property_interests'), 'status', fn ($v) => ucfirst($v)),
            'saved'    => $has('saved_properties') ? DB::table('saved_properties')->count() : 0,
            'savers'   => $has('saved_properties') ? DB::table('saved_properties')->distinct('user_id')->count('user_id') : 0,
            'providers' => $has('resource_providers') ? DB::table('resource_providers')->selectRaw('provider_type, status, count(*) as n')->groupBy('provider_type', 'status')->get()
                ->groupBy('provider_type')->map(fn ($rows, $type) => [
                    'label' => ucwords(str_replace(['-', '_'], ' ', $type)),
                    'approved' => (int) $rows->where('status', 'approved')->sum('n'),
                    'pending' => (int) $rows->where('status', 'pending')->sum('n'),
                    'rejected' => (int) $rows->where('status', 'rejected')->sum('n'),
                ])->values() : [],
            'testimonials' => Schema::hasColumn('landing_testimonials', 'status') ? [
                'approved' => DB::table('landing_testimonials')->where('status', 'approved')->count(),
                'pending' => DB::table('landing_testimonials')->where('status', 'pending')->count(),
                'avg_rating' => round((float) DB::table('landing_testimonials')->where('status', 'approved')->avg('rating'), 1),
            ] : null,
            'ledger' => $has('property_ledger_entries') ? [
                'income' => (float) DB::table('property_ledger_entries')->whereIn('kind', array_keys(\App\Http\Controllers\MemberAreaController::INCOME))->sum('amount_inr'),
                'deductions' => (float) DB::table('property_ledger_entries')->whereIn('kind', array_keys(\App\Http\Controllers\MemberAreaController::DEDUCTIONS))->sum('amount_inr'),
            ] : null,
        ];

        return Inertia::render('Admin/Analytics', [
            'range'      => $key,
            'ranges'     => collect(self::RANGES)->map(fn ($r, $k) => ['key' => $k, 'label' => $r['label']])->values(),
            'bucket'     => $bucket,
            'hasPrev'    => $prevFrom !== null,
            'kpis'       => $kpis,
            'totals'     => $totals,
            'trends'     => $trends,
            'funnels'    => ['investor' => $investorFunnel, 'listing' => $listingFunnel],
            'users'      => $users,
            'properties' => $properties,
            'groups'     => $groups,
            'engagement' => $engagement,
            // 24 Dec 2026 -- each group's share filled / member count over time, and what each change led to.
            'growth'     => (new \App\Services\GroupGrowthService)->build($from, $now, array_keys($labels)),
            'generatedAt' => $now->toIso8601String(),
        ]);
    }

    /** Ordered bucket start dates (Y-m-d => display label) from $from to $now. */
    private function bucketKeys(Carbon $from, Carbon $now, string $bucket): array
    {
        $out = [];
        $start = match ($bucket) {
            'day' => $from->copy()->startOfDay(),
            'week' => $from->copy()->startOfWeek(Carbon::MONDAY),
            default => $from->copy()->startOfMonth(),
        };
        $step = ['day' => '1 day', 'week' => '1 week', 'month' => '1 month'][$bucket];
        foreach (CarbonPeriod::create($start, $step, $now) as $d) {
            $out[$d->format('Y-m-d')] = match ($bucket) {
                'day' => $d->format('j M'),
                'week' => $d->format('j M'),
                default => $d->format('M Y'),
            };
        }
        return $out;
    }

    private function countBy($query, string $col, callable $label, ?int $limit = null): array
    {
        $rows = $query->selectRaw("{$col} as k, count(*) as n")->groupBy($col)->orderByDesc('n')->get();
        $out = $rows->map(fn ($r) => ['label' => $label($r->k), 'value' => (int) $r->n]);
        if ($limit && $out->count() > $limit) {
            $rest = $out->slice($limit)->sum('value');
            $out = $out->take($limit)->push(['label' => 'Other', 'value' => $rest]);
        }
        // merge rows that map to the same label (e.g. "pune" and "Pune")
        return $out->groupBy('label')->map(fn ($g, $l) => ['label' => $l, 'value' => $g->sum('value')])
            ->sortByDesc(fn ($r) => $r['label'] === 'Other' ? -1 : $r['value'])->values()->all();
    }

    private function topProperties(): array
    {
        $interests = DB::table('property_interests')->selectRaw("property_id, count(*) as n, sum(case when status in ('pending','approved') then requested_stake_pct else 0 end) as pct")
            ->groupBy('property_id')->get()->keyBy('property_id');
        $saves = Schema::hasTable('saved_properties') ? DB::table('saved_properties')->selectRaw('property_id, count(*) as n')->groupBy('property_id')->pluck('n', 'property_id') : collect();
        $visits = Schema::hasTable('property_visit_requests') ? DB::table('property_visit_requests')->selectRaw('property_id, count(*) as n')->groupBy('property_id')->pluck('n', 'property_id') : collect();

        return DB::table('properties')->where('admin_status', 'approved')->get(['id', 'reference_code', 'property_type', 'property_sub_type', 'city', 'expected_price_lacs', 'is_active'])
            ->map(function ($p) use ($interests, $saves, $visits) {
                $type = $p->property_sub_type ?: $p->property_type;
                return [
                    'id' => $p->id, 'ref' => $p->reference_code,
                    'title' => trim(implode(' · ', array_filter([$type ? ucwords(str_replace('_', ' ', $type)) : null, $p->city]))) ?: 'Property',
                    'price_lacs' => $p->expected_price_lacs !== null ? (float) $p->expected_price_lacs : null,
                    'live' => (bool) $p->is_active,
                    'interests' => (int) ($interests[$p->id]->n ?? 0),
                    'taken_pct' => round(min(100, (float) ($interests[$p->id]->pct ?? 0)), 1),
                    'saves' => (int) ($saves[$p->id] ?? 0),
                    'visits' => (int) ($visits[$p->id] ?? 0),
                ];
            })
            ->sortByDesc(fn ($p) => $p['interests'] * 3 + $p['saves'] * 2 + $p['visits'])->take(10)->values()->all();
    }

    private function groupTable(): array
    {
        $agg = DB::table('group_members')->selectRaw("group_id, sum(case when status='active' then 1 else 0 end) as n, sum(case when status='active' then stake_pct else 0 end) as stake")
            ->groupBy('group_id')->get()->keyBy('group_id');
        $resolved = DB::table('group_consensus')->where('status', 'resolved')->selectRaw('group_id, count(*) as n')->groupBy('group_id')->pluck('n', 'group_id');
        $votes = DB::table('votes')->selectRaw('group_id, count(*) as n')->groupBy('group_id')->pluck('n', 'group_id');
        $phaseOf = [];
        foreach (AdminController::GROUP_PHASES as $ph => $sts) foreach ($sts as $s) $phaseOf[$s] = $ph;

        return DB::table('groups')->leftJoin('properties', 'properties.id', '=', 'groups.property_id')->orderByDesc('groups.created_at')
            ->get(['groups.id', 'groups.name', 'groups.status', 'groups.property_city', 'groups.property_cost', 'groups.created_at', 'properties.city as p_city', 'properties.expected_price_lacs'])
            ->map(fn ($g) => [
                'id' => $g->id, 'name' => $g->name, 'city' => $g->p_city ?: $g->property_city, 'status' => $g->status,
                'phase' => $phaseOf[$g->status] ?? 'consensus',
                'members' => (int) ($agg[$g->id]->n ?? 0), 'stake' => round((float) ($agg[$g->id]->stake ?? 0), 1),
                'resolved' => (int) ($resolved[$g->id] ?? 0), 'votes' => (int) ($votes[$g->id] ?? 0),
                'value' => $g->property_cost > 0 ? (float) $g->property_cost : ($g->expected_price_lacs ? (float) $g->expected_price_lacs * 100000 : null),
                'created_at' => $this->iso($g->created_at),
            ])->values()->all();
    }

    private function roleLabel(?string $role): string
    {
        foreach (config('roles.groups', []) as $g) {
            if (isset($g['roles'][$role])) {
                $r = $g['roles'][$role];
                return is_array($r) ? ($r['label'] ?? $role) : $r;
            }
        }
        return $role ? ucwords(str_replace(['-', '_'], ' ', $role)) : 'Not chosen';
    }

    private function iso($ts): ?string
    {
        return $ts ? Carbon::parse($ts)->toIso8601String() : null;
    }
}
