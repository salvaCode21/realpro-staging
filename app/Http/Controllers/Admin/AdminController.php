<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\RecordsVoteHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AdminController extends Controller
{
    use RecordsVoteHistory;

    private function requireAdmin()
    {
        $user = Auth::user();
        if (!$user || !$user->is_admin) abort(403, 'Admin access required');
        return $user;
    }

    // Stage -> phase buckets for the Groups dashboard pipeline (22 Dec 2026).
    public const GROUP_PHASES = [
        'forming'    => ['forming'],
        'consensus'  => ['active', 'voting', 'polis_shown', 'doodle_shown', 'window_open', 'window_closed', 'goal_fired', 'kr2_pending', 'kr2'],
        'resolution' => ['batna_pending', 'batna', 'maq', 'consensus_stalled'],
        'stake'      => ['stake_reconciliation'],
        'buying'     => ['valuation', 'purchase_vote', 'seller_discussion', 'llp_formation'],
        'agreement'  => ['agreement'],
        'complete'   => ['complete'],
    ];

    public function dashboard()
    {
        $this->requireAdmin();

        $groups = DB::table('groups')->orderByDesc('created_at')->get();
        $ids = $groups->pluck('id')->all();

        // One aggregate query per figure instead of several queries per group.
        $memberAgg = DB::table('group_members')->whereIn('group_id', $ids)
            ->selectRaw("group_id,
                sum(case when status = 'active' then 1 else 0 end) as active_count,
                sum(case when status in ('reserve_list', 'waiting_list') then 1 else 0 end) as reserve_count,
                sum(case when status = 'exit_request_pending' then 1 else 0 end) as exit_pending,
                coalesce(sum(case when status = 'active' then stake_pct else 0 end), 0) as active_stake")
            ->groupBy('group_id')->get()->keyBy('group_id');
        $kr1Voted = DB::table('votes')->whereIn('group_id', $ids)->where('round', 1)->where('is_current', true)
            ->selectRaw('group_id, count(distinct member_id) as n')->groupBy('group_id')->pluck('n', 'group_id');
        $lastVote = DB::table('votes')->whereIn('group_id', $ids)->selectRaw('group_id, max(created_at) as t')->groupBy('group_id')->pluck('t', 'group_id');
        $lastMsg = DB::table('group_messages')->whereIn('group_id', $ids)->selectRaw('group_id, max(created_at) as t')->groupBy('group_id')->pluck('t', 'group_id');
        // Deal-breaker (DB basket) questions only -- the ones that must all agree before buying.
        $resolved = DB::table('group_consensus')->join('db_questions', 'db_questions.id', '=', 'group_consensus.question_id')
            ->whereIn('group_consensus.group_id', $ids)->where('group_consensus.status', 'resolved')->where('db_questions.basket', 'DB')
            ->selectRaw('group_consensus.group_id, count(*) as n')->groupBy('group_consensus.group_id')->pluck('n', 'group_id');
        $globalQs = DB::table('db_questions')->whereNull('group_id')->where('is_active', true)->where('basket', 'DB')->count();
        $groupQs = DB::table('db_questions')->whereIn('group_id', $ids)->where('is_active', true)->where('basket', 'DB')
            ->selectRaw('group_id, count(*) as n')->groupBy('group_id')->pluck('n', 'group_id');
        $openProposals = DB::table('question_proposals')->whereIn('group_id', $ids)->whereIn('status', ['voting', 'approved'])
            ->selectRaw('group_id, count(*) as n')->groupBy('group_id')->pluck('n', 'group_id');

        $propIds = $groups->pluck('property_id')->filter()->unique()->values()->all();
        $props = DB::table('properties')->whereIn('id', $propIds)
            ->get(['id', 'reference_code', 'property_type', 'property_sub_type', 'city', 'locality', 'expected_price_lacs'])->keyBy('id');
        $photos = DB::table('property_media')->whereIn('property_id', $propIds)->whereNotIn('media_type', ['video', 'virtual_tour'])
            ->orderBy('sequence')->get(['property_id', 'url'])->unique('property_id')->pluck('url', 'property_id');
        $pendingInterests = DB::table('property_interests')->whereIn('property_id', $propIds)->where('status', 'pending')
            ->selectRaw('property_id, count(*) as n')->groupBy('property_id')->pluck('n', 'property_id');
        $links = DB::table('property_links')->whereIn('group_id', $ids)->where('is_selected', true)->get()->keyBy('group_id');

        $phaseOf = [];
        foreach (self::GROUP_PHASES as $phase => $statuses) foreach ($statuses as $st) $phaseOf[$st] = $phase;
        $maxMembers = (int) config('consensus.max_group_members', 20);

        $rows = $groups->map(function ($g) use ($memberAgg, $kr1Voted, $lastVote, $lastMsg, $resolved, $globalQs, $groupQs, $openProposals, $props, $photos, $pendingInterests, $links, $phaseOf, $maxMembers) {
            $m = $memberAgg[$g->id] ?? null;
            $p = $g->property_id ? ($props[$g->property_id] ?? null) : null;
            $link = $links[$g->id] ?? null;
            $type = $p ? ($p->property_sub_type ?: $p->property_type) : null;
            $last = collect([$g->updated_at, $lastVote[$g->id] ?? null, $lastMsg[$g->id] ?? null])->filter()->max();
            $priceInr = $g->property_cost > 0 ? (float) $g->property_cost : ($p && $p->expected_price_lacs ? (float) $p->expected_price_lacs * 100000 : null);
            return [
                'id'             => $g->id,
                'name'           => $g->name,
                'status'         => $g->status,
                'phase'          => $phaseOf[$g->status] ?? 'consensus',
                'property_id'    => $g->property_id,
                'property_title' => $p ? trim(implode(' · ', array_filter([$type ? ucwords(str_replace('_', ' ', $type)) : null, $p->locality ?? null, $p->city]))) : ($link ? $link->property_title : null),
                'property_ref'   => $p?->reference_code,
                'portal'         => $link?->portal_name,
                'photo'          => $g->property_id ? ($photos[$g->property_id] ?? null) : null,
                'city'           => $p?->city ?: $g->property_city,
                'price_inr'      => $priceInr,
                'member_count'   => (int) ($m->active_count ?? 0),
                'max_members'    => $maxMembers,
                'reserve_count'  => (int) ($m->reserve_count ?? 0),
                'exit_pending'   => (int) ($m->exit_pending ?? 0),
                'stake_pct'      => round((float) ($m->active_stake ?? 0), 2),
                'voted_count'    => (int) ($kr1Voted[$g->id] ?? 0),
                'questions_total'    => $globalQs + (int) ($groupQs[$g->id] ?? 0),
                'questions_resolved' => (int) ($resolved[$g->id] ?? 0),
                'open_proposals' => (int) ($openProposals[$g->id] ?? 0),
                'pending_interests' => $g->property_id ? (int) ($pendingInterests[$g->property_id] ?? 0) : 0,
                'seller_admitted' => !empty($g->seller_user_id),
                'permitted'      => (bool) $g->creation_permitted,
                'created_at'     => $g->created_at ? \Carbon\Carbon::parse($g->created_at)->toIso8601String() : null,
                'last_activity'  => $last ? \Carbon\Carbon::parse($last)->toIso8601String() : null,
            ];
        });

        $phaseCounts = collect(array_keys(self::GROUP_PHASES))->mapWithKeys(fn ($ph) => [$ph => $rows->where('phase', $ph)->count()]);

        $count = fn ($table, $cb) => \Illuminate\Support\Facades\Schema::hasTable($table) ? (int) $cb(DB::table($table)) : 0;
        $queues = [
            'interests'  => $count('property_interests', fn ($q) => $q->where('status', 'pending')->count()),
            'listings'   => $count('properties', fn ($q) => $q->where('admin_status', 'pending')->where('submission_stage', '>=', 3)->count()),
            'visits'     => $count('property_visit_requests', fn ($q) => $q->where('status', 'pending')->count()),
            'proposals'  => $count('question_proposals', fn ($q) => $q->where('status', 'approved')->count()),
            'providers'  => $count('resource_providers', fn ($q) => $q->where('status', 'pending')->count()),
            'testimonials' => \Illuminate\Support\Facades\Schema::hasColumn('landing_testimonials', 'status')
                ? (int) DB::table('landing_testimonials')->where('status', 'pending')->count() : 0,
        ];

        return Inertia::render('Admin/Dashboard', [
            'groups' => $rows->values(),
            'phaseCounts' => $phaseCounts,
            'queues' => $queues,
            'stats'  => [
                'total_groups'  => $rows->count(),
                'active_groups' => $rows->whereNotIn('phase', ['forming', 'complete'])->count(),
                'forming'       => $phaseCounts['forming'],
                'complete'      => $phaseCounts['complete'],
                'members'       => $rows->sum('member_count'),
                'total_users'   => DB::table('users')->where('is_admin', false)->count(),
                'new_users_7d'  => DB::table('users')->where('is_admin', false)->where('created_at', '>=', now()->subDays(7))->count(),
                'total_votes'   => DB::table('votes')->where('round', 1)->where('is_current', true)->count(),
                'kr_sent'       => DB::table('kr_texts')->where('send_count', '>', 0)->count(),
                'value_inr'     => $rows->sum('price_inr'),
                'avg_stake'     => $rows->count() ? round($rows->avg('stake_pct'), 1) : 0,
            ],
        ]);
    }

    public function groupDetail($id)
    {
        $this->requireAdmin();
        $group = DB::table('groups')->where('id',$id)->first();
        if (!$group) abort(404);
        $members = DB::table('group_members')->where('group_id',$id)->get()->map(function($m) use ($id) {
            $user  = DB::table('users')->where('id',$m->user_id)->first();
            $votes = DB::table('votes')->where('group_id',$id)->where('member_id',$m->id)->where('is_current',true)->get()->map(function($v) {
                $opt = DB::table('options')->where('id',$v->option_id)->first();
                $q   = DB::table('db_questions')->where('id',$v->question_id)->first();
                return ['question_code'=>$q?->code,'option_code'=>$opt?->code,'option_name'=>$opt?->display_name,'deviance'=>$v->deviance_score,'round'=>$v->round,'is_anchor'=>(bool)($opt?->is_anchor)];
            });
            // 28 Nov 2026 -- owner's own report: "KR if sent do not show what case KR sent."
            // Admin had zero visibility into which GOAL case (A-G/MAQ) fired for a member on
            // any question, on this page or anywhere else -- goal_assignments was never
            // queried here at all. Rounds: 1=KR1, 3=KR2, 2=BATNA (new chain), 4=MAQ.
            $goals = DB::table('goal_assignments')->where('group_id',$id)->where('member_id',$m->id)->orderByDesc('fired_at')->get()->map(function($ga) {
                $q = DB::table('db_questions')->where('id',$ga->question_id)->first();
                $stageLabel = match ((int) $ga->round) { 1 => 'KR1', 2 => 'BATNA', 3 => 'KR2', 4 => 'MAQ', 5 => 'Final', default => "R{$ga->round}" };
                return ['question_code'=>$q?->code,'stage'=>$stageLabel,'goal_code'=>$ga->goal_code,'goal_label'=>$ga->goal_label,'fired_at'=>$ga->fired_at,'dispatched'=>(bool)$ga->dispatched];
            });
            return ['id'=>$m->id,'label'=>$m->anonymous_label,'stake_pct'=>$m->stake_pct,'status'=>$m->status,'user_name'=>$user?->name,'user_phone'=>$user?->phone,'votes'=>$votes,'goals'=>$goals,'maq_response'=>$m->maq_response ?? null];
        });
        // Group-scoped (14 Oct 2026) — see VoteController::show() for why.
        $questions = DB::table('db_questions')
            ->whereNotIn('code', ['VAL', 'PUR'])
            ->where(function ($q) use ($id) { $q->whereNull('group_id')->orWhere('group_id', $id); })
            ->orderBy('sequence')->get()->map(function($q) use ($id) {
            $options = DB::table('options')->where('question_id',$q->id)->orderBy('sequence')->get();
            $voteCounts = DB::table('votes')->where('group_id',$id)->where('question_id',$q->id)->where('round',1)->where('is_current',true)->select('option_id',DB::raw('count(*) as cnt'))->groupBy('option_id')->get()->keyBy('option_id')->map(fn($v) => ['cnt' => $v->cnt])->toArray();
            $totalMembers = DB::table('group_members')->where('group_id',$id)->where('status','active')->count();
            $anchorVotes = 0;
            foreach($options as $o) { if($o->is_anchor) $anchorVotes += ($voteCounts[$o->id]->cnt ?? 0); }
            $anchorPct = $totalMembers > 0 ? round(($anchorVotes/$totalMembers)*100) : 0;
            return ['id'=>$q->id,'code'=>$q->code,'label'=>$q->label,'question_text'=>$q->question_text,'options'=>$options,'vote_counts'=>$voteCounts,'anchor_pct'=>$anchorPct,'total_members'=>$totalMembers];
        });
        $krTexts = DB::table('kr_texts')->orderBy('goal_code')->get(['id','goal_code','title','template_text','send_count','move_count','admin_notes']);
        $propertyLinks = DB::table('property_links')->whereNull('group_id')->orWhere('group_id',$id)->get();

        // 27 Nov 2026 -- owner's correction on the xlsx audit (Files 1's "Buyer Profile" /
        // "Consensus Dashboard" sheets): generic, live-computed admin dashboards, not hardcoded
        // per-group content. buyerProfile uses the shared ConsensusEngineService method so this
        // page and any future caller can never disagree on the numbers.
        $engine = new \App\Services\ConsensusEngineService();
        $buyerProfile = $engine->buyerAlignmentProfile($id);
        $activeMembers = DB::table('group_members')->where('group_id', $id)->where('status', 'active')->get();
        $consensusDashboard = collect(\App\Services\ConsensusEngineService::BASKETS)
            ->flatMap(fn($basket) => $engine->questionsForBasket($id, $basket))
            ->map(function ($question) use ($engine, $id, $activeMembers) {
                $tally = $engine->tally($id, $question);
                $votedMemberIds = DB::table('votes')->where('group_id', $id)->where('question_id', $question->id)
                    ->where('is_current', true)->pluck('member_id')->all();
                $nonRespondentLabels = $activeMembers->whereNotIn('id', $votedMemberIds)->pluck('anonymous_label')->all();
                $pivot = $engine->pivotStatus($tally);
                $status = $engine->consensusStatus($tally, $question);
                return [
                    'code' => $question->code,
                    'label' => $question->label,
                    'basket' => $question->basket,
                    'anchor_pct' => $tally['anchor_pct'],
                    'majority_pct' => $tally['majority_pct'],
                    'threshold' => $question->consensus_threshold,
                    'status' => $status,
                    'kr_level' => $engine->krLevel($status),
                    'pivot_type' => $pivot['type'],
                    'pivot_basis' => $pivot['basis'],
                    'blocking_buyers' => implode(', ', array_column($tally['non_anchor_voters'], 'label')),
                    'action' => $engine->recommendedAction($tally, $question, $activeMembers->count(), $nonRespondentLabels),
                    // 22 Dec 2026 -- extra detail for the interactive Dashboard tab.
                    'question_id' => $question->id,
                    'question_text' => $question->question_text,
                    'voted_count' => count(array_unique($votedMemberIds)),
                    'member_total' => $activeMembers->count(),
                    'non_respondents' => array_values($nonRespondentLabels),
                    'blockers' => array_map(fn ($v) => ['label' => $v['label'], 'stake_pct' => (float) $v['stake_pct'], 'deviance' => $v['deviance']], $tally['non_anchor_voters']),
                    'pos_dev_pct' => $tally['pos_dev_pct'] ?? 0,
                    'neg_dev_pct' => $tally['neg_dev_pct'] ?? 0,
                    'options' => DB::table('options')->where('question_id', $question->id)->orderBy('sequence')->get()
                        ->map(fn ($o) => [
                            'code' => $o->code, 'name' => $o->display_name, 'is_anchor' => (bool) $o->is_anchor,
                            'deviance' => $o->deviance_score,
                            'pct' => ($tally['total_stake'] ?? 0) > 0 ? round((($tally['weighted_by_option'][$o->id] ?? 0) / $tally['total_stake']) * 100, 1) : 0,
                        ])->values(),
                ];
            })->values();

        // 22 Dec 2026 -- member x question alignment map for the Dashboard tab heatmap: each
        // member's latest current vote on every DB/MH/MI question (same rule as
        // buyerAlignmentProfile: is_current, highest round wins).
        $mapQuestions = collect(\App\Services\ConsensusEngineService::BASKETS)
            ->flatMap(fn ($basket) => $engine->questionsForBasket($id, $basket))->values();
        $mapVotes = DB::table('votes')->join('options', 'options.id', '=', 'votes.option_id')
            ->where('votes.group_id', $id)->where('votes.is_current', true)
            ->orderByDesc('votes.round')
            ->get(['votes.member_id', 'votes.question_id', 'votes.round', 'options.code', 'options.display_name', 'options.is_anchor', 'options.deviance_score', 'options.is_indeterminate'])
            ->unique(fn ($v) => $v->member_id . '|' . $v->question_id);
        $alignmentMap = [
            'questions' => $mapQuestions->map(fn ($q) => ['id' => $q->id, 'code' => $q->code, 'label' => $q->label, 'basket' => $q->basket])->values(),
            'cells' => $mapVotes->groupBy('member_id')->map(fn ($vs) => $vs->mapWithKeys(fn ($v) => [$v->question_id => [
                'code' => $v->code, 'name' => $v->display_name, 'anchor' => (bool) $v->is_anchor,
                'deviance' => $v->deviance_score, 'indeterminate' => (bool) ($v->is_indeterminate ?? false), 'round' => $v->round,
            ]])),
        ];
        $statusSummary = $engine->statusSummary($id);

        // 27 Nov 2026 -- File 2's "Reserve List Template" sheet, admin half: the only piece
        // that was ever missing was giving admin a real action to reinstate a ready member --
        // the member's own live view (VoterController::reserveList()) already existed.
        $reserveListMembers = DB::table('group_members')->where('group_id', $id)->where('status', 'reserve_list')->get()
            ->map(function ($m) use ($id) {
                $wlq = json_decode($m->waiting_list_questions ?? '[]', true);
                $items = collect($wlq)->map(function ($qid) use ($id) {
                    $q = DB::table('db_questions')->where('id', $qid)->first();
                    if (!$q) return null;
                    $anchor = DB::table('options')->where('question_id', $qid)->where('is_anchor', true)->first();
                    return ['question_id' => $qid, 'question_code' => $q->code, 'question_label' => $q->label,
                        'anchor_option_id' => $anchor?->id, 'anchor_option_name' => $anchor?->display_name];
                })->filter()->values();
                return ['member_id' => $m->id, 'label' => $m->anonymous_label, 'stake_pct' => $m->stake_pct, 'items' => $items];
            })->filter(fn($r) => $r['items']->isNotEmpty())->values();

        // 27 Nov 2026 -- File 2's "BATNA Status -- Current Group" sheet, Column J ("Reserve
        // List Risk"): owner's own framing is that this forecast is real-time information for
        // admin to act on, not just a post-mortem -- so it's computed live whenever the group is
        // in 'maq' (the only stage with a real forced-reservation deadline to forecast against),
        // via the exact same shared method CheckMaqWindow itself calls at the deadline.
        $reserveListRiskForecast = $group->status === 'maq' ? $engine->reserveListRiskForecast($id) : [];

        // 28 Nov 2026 -- owner's own instruction: an optional write-in box per MAQ vote,
        // captured and shown on this exact dashboard.
        $maqComments = DB::table('maq_responses')
            ->where('group_id', $id)->whereNotNull('comment')->where('comment', '!=', '')
            ->orderByDesc('updated_at')->get()
            ->map(function ($r) {
                $m = DB::table('group_members')->where('id', $r->member_id)->first();
                $q = DB::table('db_questions')->where('id', $r->question_id)->first();
                return ['member_label' => $m?->anonymous_label, 'question_code' => $q?->code,
                    'question_label' => $q?->label, 'response' => $r->response, 'comment' => $r->comment,
                    'updated_at' => $r->updated_at];
            });

        // 28 Nov 2026 -- owner's own spec: a real round-to-round member vote/stake movement
        // matrix, color-coded by deviance. One per question that has ever had a real vote.
        $voteMatrices = collect(\App\Services\ConsensusEngineService::BASKETS)
            ->flatMap(fn ($basket) => $engine->questionsForBasket($id, $basket))
            ->map(fn ($q) => ['question_id' => $q->id, 'question_code' => $q->code, 'question_label' => $q->label, 'matrix' => $engine->memberVoteMatrix($id, $q->id)])
            ->filter(fn ($m) => !empty($m['matrix']['rows']))
            ->values();

        return Inertia::render('Admin/GroupDetail', ['group'=>$group,'members'=>$members,'questions'=>$questions,'kr_texts'=>$krTexts,'property_links'=>$propertyLinks,'accord_record'=>null,'buyer_profile'=>$buyerProfile,'consensus_dashboard'=>$consensusDashboard,'status_summary'=>$statusSummary,'reserve_list_members'=>$reserveListMembers,'reserve_list_risk_forecast'=>$reserveListRiskForecast,'maq_comments'=>$maqComments,'vote_matrices'=>$voteMatrices,'alignment_map'=>$alignmentMap]);
    }

    /**
     * 27 Nov 2026 -- File 2's "Reserve List Template" sheet, the one real missing piece: the
     * member's own live "I'm ready to rejoin" signal already happens informally in group chat
     * (the sheet's own "no additional paperwork needed" framing) -- what never existed was any
     * action, member- or admin-facing, that actually moved a reserve_list row back to active,
     * updated their vote, and recalculated consensus. Admin-driven here (matching the sheet's
     * own "Admin updates your vote" step), defaulting the option to the question's own current
     * anchor (what a member "agreeing with the current majority/anchor" means), but accepting
     * any valid option_id so admin can record exactly what the member actually agreed to.
     */
    public function reinstateFromReserveList(Request $request, $groupId)
    {
        $this->requireAdmin();
        $request->validate(['member_id' => 'required|uuid', 'question_id' => 'required|uuid', 'option_id' => 'required|uuid']);

        $member = DB::table('group_members')->where('id', $request->member_id)->where('group_id', $groupId)->first();
        if (!$member || $member->status !== 'reserve_list') abort(422, 'Member is not on the Reserve List.');

        $option = DB::table('options')->where('id', $request->option_id)->where('question_id', $request->question_id)->first();
        if (!$option) abort(422, 'Option does not belong to this question.');

        DB::transaction(function () use ($request, $groupId, $member, $option) {
            $maxRound = (int) DB::table('votes')->where('group_id', $groupId)->where('member_id', $member->id)
                ->where('question_id', $request->question_id)->max('round');
            DB::table('votes')->where('group_id', $groupId)->where('member_id', $member->id)
                ->where('question_id', $request->question_id)->update(['is_current' => false, 'updated_at' => now()]);
            DB::table('votes')->insert([
                'id' => Str::uuid()->toString(), 'group_id' => $groupId, 'member_id' => $member->id,
                'question_id' => $request->question_id, 'option_id' => $option->id, 'round' => $maxRound + 1,
                'is_current' => true, 'deviance_score' => $option->deviance_score, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->recordVoteHistory($groupId, $member->id, null, $maxRound + 1, $option->code, 'reserve_list_rejoin', $option->code);

            $wlq = array_values(array_diff(json_decode($member->waiting_list_questions ?? '[]', true), [$request->question_id]));
            $update = ['waiting_list_questions' => json_encode($wlq), 'updated_at' => now()];
            if (empty($wlq)) $update['status'] = 'active';
            DB::table('group_members')->where('id', $member->id)->update($update);
        });

        \App\Jobs\RecalculateConsensus::dispatch($groupId, 1, 'DB');

        return back()->with('status', "{$member->anonymous_label} reinstated on this question and consensus recalculated.");
    }

    public function createGroup()
    {
        $this->requireAdmin();
        $users = DB::table('users')->where('is_admin',false)->orderBy('name')->get(['id','name','phone','city']);
        $properties = DB::table('property_links')->orderByDesc('created_at')->get();
        return Inertia::render('Admin/CreateGroup', ['users'=>$users,'properties'=>$properties]);
    }

    public function storeGroup(Request $request)
    {
        $this->requireAdmin();
        $request->validate(['name'=>'required|string','property_city'=>'required','property_type'=>'required','property_cost'=>'required|numeric','members'=>'required|array|min:2','members.*.user_id'=>'required','members.*.stake_pct'=>'required|numeric']);
        // 9 Dec 2026 -- owner correction: there is no real total-stake ceiling on a group at
        // all, ever (the only hard restriction is the 20-member headcount, checked below via
        // max_group_members). A group's combined stake can legitimately exceed 100% -- some
        // members may not reach consensus and leave/get excluded later, the same way the real
        // interest-approval pipeline (approveInterest()) no longer caps either. This method
        // previously hard-rejected any batch whose total exceeded 100%; that rejection is
        // removed, not replaced with capping -- admin's own typed-in numbers are never
        // silently rewritten.
        if (count($request->members) + 0 > config('consensus.max_group_members', 20)) {
            return back()->withErrors(['members' => 'This batch has more members than the ' . config('consensus.max_group_members', 20) . '-member limit.']);
        }
        $groupId = Str::uuid()->toString();
        DB::transaction(function() use ($request,$groupId) {
            DB::table('groups')->insert(['id'=>$groupId,'name'=>$request->name,'property_city'=>$request->property_city,'property_type'=>$request->property_type,'property_cost'=>$request->property_cost,'status'=>'forming','creation_permitted'=>false,'created_at'=>now(),'updated_at'=>now()]);
            $labels = ['M1','M2','M3','M4','M5','M6','M7','M8','M9','M10'];
            foreach ($request->members as $i => $m) {
                $memberId = Str::uuid()->toString();
                DB::table('group_members')->insert(['id'=>$memberId,'group_id'=>$groupId,'user_id'=>$m['user_id'],'stake_pct'=>$m['stake_pct'],'stake_inr'=>($m['stake_pct']/100)*$request->property_cost,'anonymous_label'=>$labels[$i] ?? 'M'.($i+1),'status'=>'active','joined_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
                // Fixed 14 Oct 2026 -- initial share assignment had no audit trail.
                $this->recordVoteHistory($groupId, $memberId, null, null, null, 'stake_initial', (string) $m['stake_pct']);
            }
            if ($request->property_link_id) {
                DB::table('property_links')->where('id',$request->property_link_id)->update(['group_id'=>$groupId,'is_selected'=>true,'updated_at'=>now()]);
            }
            $this->pinThresholds($groupId);
        });
        return redirect()->route('admin.group.detail',$groupId)->with('status','Group created');
    }

    // Built 14 Oct 2026 -- owner requirement: a group must keep running on the
    // consensus/MAQ thresholds that were in effect when it started, even if admin
    // changes the defaults later for new groups. Snapshots config('consensus.
    // maq_threshold_pct'/'min_consensus_bloc_pct') onto the group, and each
    // currently-applicable DB question's own consensus_threshold into
    // group_question_thresholds. Called once, at formation, from both real group
    // creation paths (storeGroup() and approveInterest()'s auto-create branch).
    private function pinThresholds(string $groupId): void
    {
        DB::table('groups')->where('id', $groupId)->update([
            'pinned_maq_threshold_pct' => config('consensus.maq_threshold_pct', 75),
            'pinned_min_consensus_bloc_pct' => config('consensus.min_consensus_bloc_pct', 50),
        ]);

        $questions = DB::table('db_questions')->whereNotIn('code', ['VAL', 'PUR'])->whereNull('group_id')->get();
        foreach ($questions as $q) {
            DB::table('group_question_thresholds')->insert([
                'id' => Str::uuid()->toString(),
                'group_id' => $groupId,
                'question_id' => $q->id,
                'consensus_threshold_pct' => $q->consensus_threshold,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function permitGroup($id)
    {
        $this->requireAdmin();

        // Form Your own Group, 25 Oct 2026 -- a group formed from an approved self-formed-group
        // proposal cannot start voting until every one of its real, matched founding members has
        // explicitly confirmed their pledged stake (GroupController::confirmStake()).
        $matchedUserIds = DB::table('self_formed_group_proposal_members')
            ->whereIn('proposal_id', function ($q) use ($id) {
                $q->select('id')->from('self_formed_group_proposals')->where('group_id', $id)->where('status', 'approved');
            })
            ->whereNotNull('user_id')
            ->pluck('user_id');

        if ($matchedUserIds->isNotEmpty()) {
            $unconfirmed = DB::table('group_members')
                ->where('group_id', $id)
                ->whereIn('user_id', $matchedUserIds)
                ->whereNull('stake_confirmed_at')
                ->count();
            if ($unconfirmed > 0) {
                abort(422, "{$unconfirmed} founding member(s) still need to confirm their pledged stake before this group can be permitted.");
            }
        }

        DB::table('groups')->where('id',$id)->update(['status'=>'active','creation_permitted'=>true,'permitted_at'=>now(),'updated_at'=>now()]);
        return back()->with('status','Group permitted — voting now active');
    }

    public function triggerPolis($id)
    {
        $this->requireAdmin();
        DB::table('groups')->where('id',$id)->update(['status'=>'polis_shown','updated_at'=>now()]);
        return back()->with('status','Pol.is Values Reveal triggered');
    }

    public function triggerDoodle($id)
    {
        $this->requireAdmin();
        DB::table('groups')->where('id',$id)->update(['status'=>'doodle_shown','updated_at'=>now()]);
        return back()->with('status','Doodle Position Map triggered');
    }

    public function triggerWindow($id)
    {
        $this->requireAdmin();
        DB::table('groups')->where('id',$id)->update(['status'=>'window_open','updated_at'=>now()]);
        return back()->with('status','48hr window opened');
    }

    public function closeWindow($id)
    {
        $this->requireAdmin();
        DB::table('groups')->where('id',$id)->update(['status'=>'window_closed','updated_at'=>now()]);
        // 9 Dec 2026 -- owner correction: "the same app shall recalculate all codes for
        // it." This is the admin-preponed window close -- previously dispatched nothing
        // at all, so preponing meant consensus never recalculated for ANY basket, not
        // even DB. Fixed to dispatch the one engine for all 3 baskets, same as
        // Check48hrWindow.php's own two close paths.
        foreach (\App\Services\ConsensusEngineService::BASKETS as $basket) {
            \App\Jobs\RecalculateConsensus::dispatch($id, 1, $basket);
        }
        return back()->with('status','Window closed');
    }

    public function sendKr(Request $request, $id)
    {
        $this->requireAdmin();
        $member = DB::table('group_members')->where('id',$request->member_id)->first();
        DB::table('kr_texts')->where('id',$request->kr_text_id)->update(['send_count'=>DB::raw('send_count + 1'),'updated_at'=>now()]);
        return back()->with('status','KR text sent to '.$member->anonymous_label);
    }

    public function triggerKr2($id)
    {
        $this->requireAdmin();
        // 25 Nov 2026 -- delegates to the real deadline-chain trigger (stamps
        // stage_entered_at, fires the actual round=3 GOAL round, notifies the group) instead
        // of just flipping a status label with nothing behind it. Gated to kr2_pending --
        // this button used to fire unconditionally from ANY status, an old, uncoordinated
        // bypass of the new timed sequencing (e.g. forcing KR2 while a group was still mid
        // 48hr-window would have skipped straight past the window's own close). Admin now
        // acts exactly like the member early-request route: it can only pull the clock
        // forward from the correct pending state, never jump the sequence.
        $status = DB::table('groups')->where('id', $id)->value('status');
        if ($status !== 'kr2_pending') {
            return back()->withErrors(['kr2' => "KR2 is not currently pending for this group (status: {$status})."]);
        }
        (new \App\Services\ConsensusTimelineService())->triggerKr2($id, 'kr2_triggered');
        return back()->with('status','KR2 triggered');
    }

    public function triggerBatna($id)
    {
        $this->requireAdmin();
        // 25 Nov 2026 -- same gating fix as triggerKr2() above.
        $status = DB::table('groups')->where('id', $id)->value('status');
        if ($status !== 'batna_pending') {
            return back()->withErrors(['batna' => "BATNA is not currently pending for this group (status: {$status})."]);
        }
        (new \App\Services\ConsensusTimelineService())->triggerBatna($id, 'batna_triggered');
        return back()->with('status','BATNA triggered');
    }

    public function sendMaq(Request $request, $id)
    {
        $this->requireAdmin();
        // 25 Nov 2026 -- gated to 'batna' (MAQ's own real precondition in the chain: it fires
        // the moment BATNA's response window closes, with no separate wait of its own) --
        // same reasoning as triggerKr2()/triggerBatna() above.
        $status = DB::table('groups')->where('id', $id)->value('status');
        if ($status !== 'batna') {
            return back()->withErrors(['maq' => "MAQ cannot be triggered from this group's current status ({$status}) -- it follows BATNA."]);
        }
        (new \App\Services\ConsensusTimelineService())->triggerMaq($id);
        return back()->with('status','MAQ dispatched');
    }

    public function recordMaqResponse(Request $request, $id)
    {
        $this->requireAdmin();
        DB::table('group_members')->where('id',$request->member_id)->update(['maq_response'=>$request->response,'updated_at'=>now()]);
        if ($request->response === 'no') {
            DB::table('group_members')->where('id',$request->member_id)->update(['status'=>'reserve_list','updated_at'=>now()]);
        }
        return back()->with('status','MAQ response recorded');
    }

    public function triggerValuation($id)
    {
        $this->requireAdmin();
        DB::table('groups')->where('id',$id)->update(['status'=>'valuation','updated_at'=>now()]);
        \App\Jobs\FireValuationQ::dispatch($id);
        return back()->with('status','Valuation Q triggered');
    }

    // Retired 14 Oct 2026 by owner decision -- see CLAUDE.md Still Open #15. The buy decision
    // is the moment DB consensus resolves and stake is back at 100%, not a separate GO/NO-GO
    // poll. Left in place (dead route, unlinked) rather than deleted, same handling as the
    // Discover.vue/Properties.vue duplication found the same session.
    public function triggerPurchaseVote($id)
    {
        $this->requireAdmin();
        DB::table('groups')->where('id',$id)->update(['status'=>'purchase_vote','updated_at'=>now()]);
        return back()->with('status','Purchase Vote triggered');
    }

    // Built 14 Oct 2026 -- the real post-consensus step per owner design: "purchase vote
    // journey starts after two things are achieved: (i) the structured consensus... (ii) 100%
    // share are achieved... AFTER THIS THERE IS NO VOTE. IT MOVES AS A PROCESS. THE GROUP CHAT
    // ONBOARDS THE SELLER." Gated on both conditions rather than trusting admin judgement alone,
    // since this is the same condition StakeFillController checks before dispatching
    // GenerateAccordCard -- the two should never disagree about whether the group is ready.
    public function admitSeller(Request $request, $id)
    {
        $this->requireAdmin();
        $request->validate(['user_id' => 'required|uuid']);

        $group = DB::table('groups')->where('id', $id)->first();
        if (!$group) abort(404);

        $questionIds = DB::table('db_questions')
            ->whereNotIn('code', ['VAL', 'PUR'])
            ->where(function ($q) use ($id) { $q->whereNull('group_id')->orWhere('group_id', $id); })
            ->pluck('id');
        $resolvedCount = DB::table('group_consensus')->where('group_id', $id)->whereIn('question_id', $questionIds)->where('status', 'resolved')->count();
        if ($questionIds->isEmpty() || $resolvedCount !== $questionIds->count()) {
            abort(422, 'DB consensus is not fully resolved for this group yet.');
        }

        $activeStake = DB::table('group_members')->where('group_id', $id)->where('status', 'active')->sum('stake_pct');
        if (round($activeStake, 2) < 100) {
            abort(422, 'Group stake is not yet reconciled to 100%.');
        }

        DB::table('groups')->where('id', $id)->update(['seller_user_id' => $request->user_id, 'updated_at' => now()]);

        DB::table('group_messages')->insert([
            'id' => Str::uuid()->toString(),
            'group_id' => $id,
            'sender_user_id' => $request->user_id,
            'sender_role' => 'seller',
            'body' => 'Seller has joined the group chat to discuss terms.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Seller admitted to group chat');
    }

    // Built 15 Oct 2026 -- the admin half of "Group-added questions" (CLAUDE.md Still Open
    // #15): lists every proposal for a group, with its live stake-weighted yes% so admin can
    // see which ones have crossed the group's pinned threshold and are ready to populate.
    public function questionProposals($groupId)
    {
        $this->requireAdmin();
        $group = DB::table('groups')->where('id', $groupId)->first();
        if (!$group) abort(404);

        $threshold = (float) ($group->pinned_maq_threshold_pct ?? config('consensus.maq_threshold_pct', 75));
        $activeMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        $totalStake = $activeMembers->sum('stake_pct') ?: 1;

        $proposals = DB::table('question_proposals')
            ->join('users', 'users.id', '=', 'question_proposals.proposed_by')
            ->where('question_proposals.group_id', $groupId)
            ->orderByDesc('question_proposals.created_at')
            ->select('question_proposals.*', 'users.name as proposed_by_name')
            ->get()
            ->map(function ($p) use ($activeMembers, $totalStake) {
                $votes = DB::table('question_proposal_votes')->where('proposal_id', $p->id)->get()->keyBy('member_id');
                $yesStake = $activeMembers->filter(fn($m) => ($votes[$m->id]->vote ?? null) === 'yes')->sum('stake_pct');
                return [
                    'id' => $p->id, 'title' => $p->title, 'question_text' => $p->question_text,
                    'proposed_by_name' => $p->proposed_by_name, 'status' => $p->status,
                    'yes_pct' => round(($yesStake / $totalStake) * 100, 2),
                ];
            });

        return Inertia::render('Admin/QuestionProposals', [
            'groupId' => $groupId, 'groupName' => $group->name, 'threshold' => $threshold,
            'proposals' => $proposals,
        ]);
    }

    // Admin manually populates an approved proposal into a real, group-scoped db_questions row
    // -- the vote only gates whether this should happen, per the owner's own spec ("admin
    // populates it"), not a fully self-service pipeline.
    public function populateProposal(Request $request, $proposalId)
    {
        $this->requireAdmin();
        $proposal = DB::table('question_proposals')->where('id', $proposalId)->first();
        if (!$proposal) abort(404);
        if ($proposal->status !== 'approved') abort(422, 'This proposal has not crossed its approval threshold yet.');

        $request->validate([
            'anchor_option_code' => 'required|string|max:5',
            'consensus_threshold' => 'nullable|numeric|min:1|max:100',
            'options' => 'required|array|min:2',
            'options.*.code' => 'required|string|max:5',
            'options.*.display_name' => 'required|string|max:100',
        ]);

        $anchorCode = $request->anchor_option_code;
        if (!collect($request->options)->pluck('code')->contains($anchorCode)) {
            abort(422, 'anchor_option_code must match one of the supplied options.');
        }

        DB::transaction(function () use ($request, $proposal, $anchorCode) {
            $questionId = Str::uuid()->toString();
            $threshold = $request->consensus_threshold ?? 90.00;

            DB::table('db_questions')->insert([
                'id' => $questionId,
                'code' => 'GQ-' . strtoupper(Str::random(6)),
                'label' => $proposal->title,
                'question_text' => $proposal->question_text,
                'anchor_option_code' => $anchorCode,
                'consensus_threshold' => $threshold,
                'sequence' => 100,
                'is_active' => true,
                'group_id' => $proposal->group_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($request->options as $i => $opt) {
                DB::table('options')->insert([
                    'id' => Str::uuid()->toString(),
                    'question_id' => $questionId,
                    'code' => $opt['code'],
                    'display_name' => $opt['display_name'],
                    // options.description is NOT NULL (confirmed via live insert error, 15 Oct
                    // 2026) -- fall back to the display name itself when admin doesn't supply one.
                    'description' => $opt['description'] ?? $opt['display_name'],
                    'deviance_score' => $opt['code'] === $anchorCode ? 0 : ($i + 1) * 10,
                    'is_anchor' => $opt['code'] === $anchorCode,
                    'is_anchor_compatible' => $opt['code'] === $anchorCode,
                    'sequence' => $i + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Same per-group threshold pinning RecalculateConsensus already reads for every
            // other question (see pinThresholds()) -- a group-added question needs its own row
            // too, since it didn't exist at the group's original formation time.
            DB::table('group_question_thresholds')->insert([
                'id' => Str::uuid()->toString(),
                'group_id' => $proposal->group_id,
                'question_id' => $questionId,
                'consensus_threshold_pct' => $threshold,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('question_proposals')->where('id', $proposal->id)->update([
                'status' => 'populated', 'populated_question_id' => $questionId,
                'decided_by' => Auth::id(), 'decided_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('status', 'Question populated into the live consensus engine.');
    }

    // 27 Oct 2026 -- cross-group review queue, owner's own words: "No need to go from group to
    // group for admin. Let the form show up when he clicks a row showing a proposal with group
    // name, contents of proposal and voting." Previously the only entry point was per-group
    // (questionProposals($groupId) above), reachable only from inside that one group's own
    // admin detail page -- no way to discover, from one screen, that any group across the whole
    // platform has a proposal waiting. Shows every proposal not yet decided (voting/approved),
    // pending-first, same ordering convention as resourceProviderQueries() below.
    public function questionProposalsQueue()
    {
        $this->requireAdmin();

        $proposals = DB::table('question_proposals as qp')
            ->join('groups', 'groups.id', '=', 'qp.group_id')
            ->join('users', 'users.id', '=', 'qp.proposed_by')
            ->orderByRaw("qp.status in ('voting','approved') desc")
            ->orderByDesc('qp.created_at')
            ->select('qp.*', 'groups.name as group_name', 'users.name as proposed_by_name')
            ->get()
            ->map(function ($p) {
                $activeMembers = DB::table('group_members')->where('group_id', $p->group_id)->where('status', 'active')->get();
                $totalStake = $activeMembers->sum('stake_pct') ?: 1;
                $votes = DB::table('question_proposal_votes')->where('proposal_id', $p->id)->get()->keyBy('member_id');
                $yesStake = $activeMembers->filter(fn($m) => ($votes[$m->id]->vote ?? null) === 'yes')->sum('stake_pct');

                return [
                    'id' => $p->id, 'group_id' => $p->group_id, 'group_name' => $p->group_name,
                    'title' => $p->title, 'question_text' => $p->question_text,
                    'proposed_by_name' => $p->proposed_by_name, 'status' => $p->status,
                    'yes_pct' => round(($yesStake / $totalStake) * 100, 2),
                    'admin_remarks' => $p->admin_remarks,
                ];
            });

        return Inertia::render('Admin/QuestionProposalsQueue', ['proposals' => $proposals]);
    }

    // The detail/decision page the row click above lands on -- full proposal content, the
    // group's own pinned threshold, and a per-member vote breakdown, so admin can decide
    // without having to open the group separately.
    public function questionProposalDetail($proposalId)
    {
        $this->requireAdmin();
        $proposal = DB::table('question_proposals')
            ->join('users', 'users.id', '=', 'question_proposals.proposed_by')
            ->where('question_proposals.id', $proposalId)
            ->select('question_proposals.*', 'users.name as proposed_by_name')
            ->first();
        if (!$proposal) abort(404);

        $group = DB::table('groups')->where('id', $proposal->group_id)->first();
        $threshold = (float) ($group->pinned_maq_threshold_pct ?? config('consensus.maq_threshold_pct', 75));

        $activeMembers = DB::table('group_members')->where('group_id', $proposal->group_id)->where('status', 'active')->get();
        $totalStake = $activeMembers->sum('stake_pct') ?: 1;
        $votes = DB::table('question_proposal_votes')->where('proposal_id', $proposalId)->get()->keyBy('member_id');
        $yesStake = $activeMembers->filter(fn($m) => ($votes[$m->id]->vote ?? null) === 'yes')->sum('stake_pct');

        $memberVotes = $activeMembers->map(fn($m) => [
            'label' => $m->anonymous_label, 'stake_pct' => $m->stake_pct,
            'vote' => $votes[$m->id]->vote ?? null,
        ])->values();

        $decidedBy = $proposal->decided_by ? DB::table('users')->where('id', $proposal->decided_by)->value('name') : null;

        return Inertia::render('Admin/QuestionProposalDetail', [
            'proposal' => [
                'id' => $proposal->id, 'title' => $proposal->title, 'question_text' => $proposal->question_text,
                'status' => $proposal->status, 'proposed_by_name' => $proposal->proposed_by_name,
                'admin_remarks' => $proposal->admin_remarks, 'decided_by_name' => $decidedBy,
                'decided_at' => $proposal->decided_at,
            ],
            'groupId' => $group->id, 'groupName' => $group->name,
            'threshold' => $threshold, 'yesPct' => round(($yesStake / $totalStake) * 100, 2),
            'memberVotes' => $memberVotes,
        ]);
    }

    // The new capability the owner asked for directly -- admin can tell a proposal "no" with a
    // required reason, same as "ok" (populateProposal above) is a real decision. A rejected
    // proposal never auto-reopens; the group would need to float a new one.
    public function rejectProposal(Request $request, $proposalId)
    {
        $this->requireAdmin();
        $proposal = DB::table('question_proposals')->where('id', $proposalId)->first();
        if (!$proposal) abort(404);
        if ($proposal->status === 'populated') abort(422, 'This proposal has already been populated into the consensus engine.');

        $request->validate(['admin_remarks' => 'required|string|max:1000']);

        DB::table('question_proposals')->where('id', $proposalId)->update([
            'status' => 'rejected', 'admin_remarks' => $request->admin_remarks,
            'decided_by' => Auth::id(), 'decided_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('status', 'Proposal rejected.');
    }

    public function recordGo($id)
    {
        $this->requireAdmin();
        // 'communications' was never a valid groups.status value (confirmed
        // 13 Oct 2026 -- the 13-value enum doesn't have it) -- would have
        // thrown a real CHECK-constraint error. purchaseVoteSubmit() already
        // sets 'agreement' automatically at the same moment; this manual
        // admin action now matches it instead of inventing a separate value
        // for the same event. Fixed 14 Oct 2026 (deferred from the earlier
        // enum-fix pass, where this exact line was found but not yet edited).
        DB::table('groups')->where('id',$id)->update(['status'=>'agreement','updated_at'=>now()]);
        return back()->with('status','GO decision recorded');
    }

    public function triggerLlp($id)
    {
        $this->requireAdmin();
        // 26 Nov 2026 -- was "LLP-SPV formation triggered" unconditionally. DB2 (Ownership
        // Structure, post-24-Nov-restoration) can resolve to several real options (LLP, "Any
        // other", Individual, Co-ownership, 100% self-ownership), not only LLP-SPV -- that
        // name is leftover from the pre-restoration question this status was written against.
        DB::table('groups')->where('id',$id)->update(['status'=>'llp_formation','updated_at'=>now()]);
        return back()->with('status','Entity formation triggered');
    }

    public function activatePayment($id)
    {
        $this->requireAdmin();
        DB::table('groups')->where('id',$id)->update(['status'=>'agreement','updated_at'=>now()]);
        return back()->with('status','Payment node activated');
    }

    public function markComplete($id)
    {
        $this->requireAdmin();
        DB::table('groups')->where('id',$id)->update(['status'=>'complete','updated_at'=>now()]);
        return back()->with('status','Group marked complete');
    }

    public function propertyInterests()
    {
        $this->requireAdmin();
        $interests = DB::table('property_interests')
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->get()
            ->map(function ($i) {
                $property = DB::table('properties')->where('id', $i->property_id)->first();
                $user = DB::table('users')->where('id', $i->user_id)->first();
                $existingGroup = DB::table('groups')->where('property_id', $i->property_id)->first();
                $currentStake = $existingGroup
                    ? (float) DB::table('group_members')->where('group_id', $existingGroup->id)->where('status', 'active')->sum('stake_pct')
                    : 0.0;
                return [
                    'id' => $i->id,
                    'property_id' => $i->property_id,
                    'requested_stake_pct' => $i->requested_stake_pct,
                    'created_at' => $i->created_at,
                    'user_name' => $user?->name,
                    'user_phone' => $user?->phone,
                    'property_city' => $property?->city,
                    'property_type' => $property?->property_type,
                    'property_address' => $property?->property_address,
                    'group_exists' => (bool) $existingGroup,
                    'group_member_count' => $existingGroup
                        ? DB::table('group_members')->where('group_id', $existingGroup->id)->where('status', 'active')->count()
                        : 0,
                    // 9 Dec 2026 -- owner correction: there is no stake ceiling to measure
                    // "room" against any more (no capping, ever -- see approveInterest()).
                    // This is now purely informational: how much stake this property's own
                    // group currently holds, so the admin has context, not a limit.
                    'current_stake_total_pct' => round($currentStake, 2),
                ];
            });
        return Inertia::render('Admin/PropertyInterests', ['interests' => $interests]);
    }

    // 26 Oct 2026 -- extracted out of approveInterest() so the same get-or-create-group logic
    // (including the part_sale seller-seeding) can be reused by approveInterestsProportionately()
    // below without copy-pasting it a second time. Must be called from inside a DB::transaction().
    private function getOrCreateGroupForProperty(string $propertyId, $admin): object
    {
        // Look up by property, not by property_interests.group_id -- that column is only ever
        // populated AFTER an approval runs, so it's always null going in and can never find a
        // group a prior approval already created for this same property.
        $group = DB::table('groups')->where('property_id', $propertyId)->orderByDesc('created_at')->first();
        if ($group) return $group;

        $property = DB::table('properties')->where('id', $propertyId)->first();
        $groupId = Str::uuid()->toString();
        $propertyCost = $property->expected_price_lacs ? $property->expected_price_lacs * 100000 : null;

        DB::table('groups')->insert([
            'id' => $groupId,
            'name' => trim(($property->property_type ?? 'Property') . ' Group — ' . ($property->city ?? '')),
            'property_id' => $propertyId,
            'property_city' => $property->city ?? null,
            'property_type' => $property->property_type ?? null,
            'property_cost' => $propertyCost,
            'status' => 'forming',
            'business_head_user_id' => $admin->id,
            'creation_permitted' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('group_messages')->insert([
            'id' => Str::uuid()->toString(),
            'group_id' => $groupId,
            'sender_user_id' => $admin->id,
            'body' => 'Group chat created for this property. Welcome aboard.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->pinThresholds($groupId);

        // Restructure Your Asset (part_sale): the seller retains (100 -
        // restructure_sell_pct)% and is seeded into the group as its first member, before
        // any real investor's own approval runs. The stake-room check every caller below
        // performs then naturally caps investor approvals at whatever % the seller actually
        // offered for sale.
        if (($property->listing_intent ?? null) === 'part_sale' && $property->seller_user_id && $property->restructure_sell_pct) {
            $sellerMemberId = Str::uuid()->toString();
            $sellerStakePct = 100 - $property->restructure_sell_pct;
            DB::table('group_members')->insert([
                'id' => $sellerMemberId,
                'group_id' => $groupId,
                'user_id' => $property->seller_user_id,
                'stake_pct' => $sellerStakePct,
                'stake_inr' => $propertyCost ? ($sellerStakePct / 100) * $propertyCost : null,
                'anonymous_label' => 'M1',
                'status' => 'active',
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->recordVoteHistory($groupId, $sellerMemberId, null, null, null, 'stake_initial', (string) $sellerStakePct);
        }

        return DB::table('groups')->where('id', $groupId)->first();
    }

    public function approveInterest($id)
    {
        $admin = $this->requireAdmin();
        $interest = DB::table('property_interests')->where('id', $id)->first();
        if (!$interest || $interest->status !== 'pending') abort(404);

        // 2 Dec 2026 -- Exit Your Investment's outside-buyer relisting: this property is a
        // clone of an existing group's own listing, created ONLY to offer one exited member's
        // vacated stake to a non-group-member investor (see GroupExitController's own
        // doc-comment). Approving interest on it must admit the buyer into the EXISTING group
        // at the exact vacated %, never spin up a brand-new group the normal way below.
        $property = DB::table('properties')->where('id', $interest->property_id)->first();
        if ($property && $property->relisting_of_exit_id) {
            return $this->approveRelistingInterest($interest, $property, $admin);
        }

        $maxMembers = config('consensus.max_group_members', 20);

        DB::transaction(function () use ($interest, $admin, $id, $maxMembers) {
            $group = $this->getOrCreateGroupForProperty($interest->property_id, $admin);
            $groupId = $group->id;

            $activeCount = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->count();
            if ($activeCount >= $maxMembers) {
                abort(422, "This group is already at its {$maxMembers}-member limit.");
            }

            // 9 Dec 2026 -- owner correction: no stake-based cap at all, at any total. The
            // only real restriction on a group is the member-count limit, checked above.
            // Previously capped an over-limit request to whatever room remained (26 Oct
            // 2026); that whole concept of "room" is removed -- a member is admitted at
            // exactly their requested %, even if the group's total then exceeds 100%, to be
            // resolved later by consensus/MAQ/exit, never by capping anyone's share upfront.
            $approvedPct = (float) $interest->requested_stake_pct;

            $existingLabels = DB::table('group_members')->where('group_id', $groupId)->pluck('anonymous_label');
            $nextLabel = null;
            for ($i = 1; $i <= $maxMembers; $i++) {
                if (!$existingLabels->contains("M{$i}")) { $nextLabel = "M{$i}"; break; }
            }

            $stakeInr = $group->property_cost ? ($approvedPct / 100) * $group->property_cost : null;
            $newMemberId = Str::uuid()->toString();

            DB::table('group_members')->insert([
                'id' => $newMemberId,
                'group_id' => $groupId,
                'user_id' => $interest->user_id,
                'stake_pct' => $approvedPct,
                'stake_inr' => $stakeInr,
                'anonymous_label' => $nextLabel,
                'status' => 'active',
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Fixed 14 Oct 2026 -- initial share assignment had no audit trail.
            $this->recordVoteHistory($groupId, $newMemberId, null, null, null, 'stake_initial', (string) $approvedPct);

            DB::table('property_interests')->where('id', $id)->update([
                'status' => 'approved',
                'approved_stake_pct' => $approvedPct,
                'group_id' => $groupId,
                'decided_by' => $admin->id,
                'decided_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('status', 'Interest approved — member added to property group at their full requested stake.');
    }

    // 9 Dec 2026 -- owner correction: proportional scaling to fit a 100% "room" is removed,
    // same as approveInterest() above -- there is no stake ceiling to fit into, ever. This
    // bulk action now simply approves every pending interest on the property at its own full
    // requested %, one click instead of Approve on each row individually. The property's own
    // seller/initiator retained stake (part_sale's restructure_sell_pct seed) is never
    // touched -- it isn't a pending interest row at all, so it's structurally excluded.
    public function approveInterestsProportionately(Request $request, string $propertyId)
    {
        $admin = $this->requireAdmin();
        $maxMembers = config('consensus.max_group_members', 20);

        DB::transaction(function () use ($propertyId, $admin, $maxMembers) {
            $pending = DB::table('property_interests')
                ->where('property_id', $propertyId)
                ->where('status', 'pending')
                ->orderBy('created_at')
                ->get();
            if ($pending->isEmpty()) abort(404, 'No pending interests for this property.');

            $group = $this->getOrCreateGroupForProperty($propertyId, $admin);
            $groupId = $group->id;

            $existingLabels = DB::table('group_members')->where('group_id', $groupId)->pluck('anonymous_label')->toArray();

            foreach ($pending as $interest) {
                $activeCount = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->count();
                if ($activeCount >= $maxMembers) {
                    abort(422, "This group is already at its {$maxMembers}-member limit.");
                }

                $approvedPct = (float) $interest->requested_stake_pct;

                $nextLabel = null;
                for ($n = 1; $n <= $maxMembers; $n++) {
                    if (!in_array("M{$n}", $existingLabels, true)) { $nextLabel = "M{$n}"; break; }
                }
                $existingLabels[] = $nextLabel;

                $stakeInr = $group->property_cost ? ($approvedPct / 100) * $group->property_cost : null;
                $newMemberId = Str::uuid()->toString();

                DB::table('group_members')->insert([
                    'id' => $newMemberId,
                    'group_id' => $groupId,
                    'user_id' => $interest->user_id,
                    'stake_pct' => $approvedPct,
                    'stake_inr' => $stakeInr,
                    'anonymous_label' => $nextLabel,
                    'status' => 'active',
                    'joined_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $this->recordVoteHistory($groupId, $newMemberId, null, null, null, 'stake_initial', (string) $approvedPct);

                DB::table('property_interests')->where('id', $interest->id)->update([
                    'status' => 'approved',
                    'approved_stake_pct' => $approvedPct,
                    'group_id' => $groupId,
                    'decided_by' => $admin->id,
                    'decided_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('status', 'All pending requests on this property approved at their full requested stake.');
    }

    // 2 Dec 2026 -- the Exit Your Investment outside-buyer relisting's own interest-approval
    // path. Admits the buyer straight into the EXISTING group that exit belongs to (never a
    // new one), via GroupExitController::admitRelistingBuyer() -- which mirrors claim() but
    // for a brand-new, non-group-member buyer -- rather than this method's own normal
    // new-group-or-existing-group-by-property_id logic above, which would be wrong here (this
    // cloned listing's own property_id never matches the real group's property_id).
    private function approveRelistingInterest(object $interest, object $property, object $admin)
    {
        $exitId = $property->relisting_of_exit_id;
        $exit = DB::table('group_member_exits')->where('id', $exitId)->first();
        if (!$exit) abort(404);

        $newMemberId = app(\App\Http\Controllers\GroupExitController::class)
            ->admitRelistingBuyer($exit->group_id, $exitId, $interest->user_id);

        DB::table('property_interests')->where('id', $interest->id)->update([
            'status' => 'approved',
            'approved_stake_pct' => $exit->stake_pct,
            'group_id' => $exit->group_id,
            'decided_by' => $admin->id,
            'decided_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', "Outside investor admitted into the existing group at the exited {$exit->stake_pct}% -- the Minutes of Sale now await every required signature before it actually transfers.");
    }

    // 2 Dec 2026 -- Exit Your Investment outside-buyer relisting review queue. Admin's own
    // explicit approval gate, per the owner's exact build spec ("it shall request admin").
    public function exitRelistingQueue()
    {
        $this->requireAdmin();
        $rows = DB::table('group_member_exits')
            ->join('group_members', 'group_members.id', '=', 'group_member_exits.exiting_member_id')
            ->join('groups', 'groups.id', '=', 'group_member_exits.group_id')
            ->whereIn('group_member_exits.relisting_status', ['requested', 'approved', 'rejected'])
            ->orderByRaw("group_member_exits.relisting_status = 'requested' DESC")
            ->orderByDesc('group_member_exits.relisting_requested_at')
            ->get([
                'group_member_exits.id', 'group_member_exits.group_id', 'group_member_exits.stake_pct',
                'group_member_exits.channel_label', 'group_member_exits.relisting_status',
                'group_member_exits.relisting_requested_at', 'group_member_exits.relisting_decided_at',
                'group_member_exits.relisted_property_id', 'group_member_exits.fixed_terms_deadline_at',
                'group_members.anonymous_label as exiting_label',
                'groups.name as group_name',
            ]);

        return Inertia::render('Admin/ExitRelistings', ['rows' => $rows]);
    }

    // POST /admin/exit-relistings/{exitId}/approve -- clones the group's own property into a
    // standalone listing (Restructure Your Asset's own part_sale shape: the exiting member's
    // vacated % is "the % to be sold," the rest is simply not part of this listing at all),
    // admin-approved outright (this property is already known/approved -- it's not a fresh
    // seller submission going through Stage 1-3 review), seller_user_id set to the exiting
    // member's own user id. Opens a 14-day fixed-terms window (see
    // GroupExitController::admitRelistingBuyer()).
    public function approveExitRelisting(string $exitId)
    {
        $admin = $this->requireAdmin();
        $exit = DB::table('group_member_exits')->where('id', $exitId)->first();
        if (!$exit || $exit->relisting_status !== 'requested') abort(422, 'This exit has no pending relisting request.');
        if ($exit->status !== 'open_for_claim') abort(422, 'This exit is no longer open -- nothing left to relist.');

        $group = DB::table('groups')->where('id', $exit->group_id)->first();
        if (!$group->property_id) abort(422, 'This group has no underlying property to clone a listing from.');
        $source = (array) DB::table('properties')->where('id', $group->property_id)->first();
        $exitingMember = DB::table('group_members')->where('id', $exit->exiting_member_id)->first();

        DB::transaction(function () use ($exit, $exitId, $source, $exitingMember, $admin) {
            $newId = Str::uuid()->toString();
            unset($source['id'], $source['reference_code']);
            $seq = DB::selectOne("SELECT nextval('properties_reference_seq') as n")->n;

            DB::table('properties')->insert(array_merge($source, [
                'id' => $newId,
                'reference_code' => 'WGT-'.now()->year.'-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
                'listing_intent' => 'part_sale',
                'restructure_sell_pct' => $exit->stake_pct,
                'relisting_of_exit_id' => $exit->id,
                'seller_user_id' => $exitingMember->user_id,
                'admin_status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now(),
                'is_active' => true,
                'submission_stage' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $deadline = now()->addDays(14);
            DB::table('group_member_exits')->where('id', $exitId)->update([
                'relisting_status' => 'approved',
                'relisting_decided_by' => $admin->id,
                'relisting_decided_at' => now(),
                'relisted_property_id' => $newId,
                'fixed_terms_deadline_at' => $deadline,
                'updated_at' => now(),
            ]);

            DB::table('group_messages')->insert([
                'id' => Str::uuid()->toString(),
                'group_id' => $exit->group_id,
                'sender_user_id' => $admin->id,
                'sender_role' => 'admin',
                'body' => "{$exitingMember->anonymous_label}'s exited {$exit->stake_pct}% has been approved for outside listing -- a new investor has 14 days (until {$deadline->format('d M Y')}) to accept the group's existing resolved terms as-is; after that it opens to a normal vote.",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('status', 'Relisting approved -- the vacated stake is now listed for outside investors, with a 14-day fixed-terms window.');
    }

    public function rejectExitRelisting(string $exitId)
    {
        $admin = $this->requireAdmin();
        $exit = DB::table('group_member_exits')->where('id', $exitId)->first();
        if (!$exit || $exit->relisting_status !== 'requested') abort(422, 'This exit has no pending relisting request.');

        DB::table('group_member_exits')->where('id', $exitId)->update([
            'relisting_status' => 'rejected',
            'relisting_decided_by' => $admin->id,
            'relisting_decided_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Relisting request declined -- the exit stays open to internal claim/distribution only.');
    }

    public function rejectInterest($id)
    {
        $admin = $this->requireAdmin();
        $interest = DB::table('property_interests')->where('id', $id)->first();
        if (!$interest || $interest->status !== 'pending') abort(404);

        DB::table('property_interests')->where('id', $id)->update([
            'status' => 'rejected',
            'decided_by' => $admin->id,
            'decided_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Interest rejected.');
    }

    public function propertyLinks()
    {
        $this->requireAdmin();
        $links = DB::table('property_links')->orderByDesc('created_at')->get()->map(function($l) {
            $group = $l->group_id ? DB::table('groups')->where('id',$l->group_id)->first() : null;
            return array_merge((array)$l,['group_name'=>$group?->name]);
        });
        return Inertia::render('Admin/PropertyLinks',['links'=>$links]);
    }

    public function storePropertyLink(Request $request)
    {
        $admin = $this->requireAdmin();
        $request->validate(['portal_name'=>'required','property_title'=>'required','url'=>'required|url','city'=>'required','property_type'=>'required']);
        DB::table('property_links')->insert(['id'=>Str::uuid()->toString(),'group_id'=>null,'added_by'=>$admin->id,'portal_name'=>$request->portal_name,'property_title'=>$request->property_title,'url'=>$request->url,'city'=>$request->city,'property_type'=>$request->property_type,'listed_price_inr'=>$request->listed_price_inr,'admin_note'=>$request->admin_note,'is_active'=>true,'is_selected'=>false,'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('status','Property link added');
    }

    public function deletePropertyLink($id)
    {
        $this->requireAdmin();
        DB::table('property_links')->where('id',$id)->delete();
        return back()->with('status','Property link deleted');
    }

    public function users()
    {
        $this->requireAdmin();
        $users = DB::table('users')->orderByDesc('created_at')->get()->map(function($u) {
            $groupCount = DB::table('group_members')->where('user_id',$u->id)->where('status','active')->count();
            return ['id'=>$u->id,'name'=>$u->name,'phone'=>$u->phone,'city'=>$u->city,'xp'=>$u->consensus_score,'group_count'=>$groupCount,'created_at'=>$u->created_at,'is_admin'=>$u->is_admin];
        });
        return Inertia::render('Admin/Users',['users'=>$users]);
    }

    public function makeAdmin($userId)
    {
        $this->requireAdmin();
        DB::table('users')->where('id',$userId)->update(['is_admin'=>true,'updated_at'=>now()]);
        return back()->with('status','User promoted to admin');
    }

    public function krTexts()
    {
        $this->requireAdmin();
        $texts = DB::table('kr_texts')->orderBy('goal_code')->get(['id','goal_code','title','template_text','send_count','move_count','admin_notes']);
        return Inertia::render('Admin/KrTexts',['texts'=>$texts]);
    }

    public function updateKrText(Request $request, $id)
    {
        $this->requireAdmin();
        DB::table('kr_texts')->where('id',$id)->update(['template_text'=>$request->template_text,'updated_at'=>now()]);
        return back()->with('status','KR text updated');
    }

    public function analytics()
    {
        $this->requireAdmin();
        $mlPredictions = DB::table('ml_predictions')->orderByDesc('created_at')->limit(10)->get();
        $goalEffectiveness = DB::table('goal_assignments')->select('goal_code',DB::raw('count(*) as total'),DB::raw('sum(case when moved_after then 1 else 0 end) as moved'))->groupBy('goal_code')->get();
        return Inertia::render('Admin/Analytics',['ml_predictions'=>$mlPredictions,'goal_effectiveness'=>$goalEffectiveness]);
    }

    // Seller Listing Pipeline v2 -- built 15 Oct 2026. The admin-side review queue for
    // properties submitted through the real 3-stage seller form, finally wiring the
    // admin_status/approved_by/approved_at gate that existed in schema since 6 Sept 2026
    // but had no writer before this build.
    public function propertyListings()
    {
        $this->requireAdmin();
        $listings = DB::table('properties')
            ->where('admin_status', '!=', 'rejected')
            ->orderByDesc('created_at')
            ->get(['id','seller_name','seller_phone','property_type','city','expected_price_lacs','submission_stage','admin_status','live_status','created_at']);
        return Inertia::render('Admin/PropertyListings', ['listings' => $listings]);
    }

    public function propertyListingDetail($id)
    {
        $this->requireAdmin();
        $property = DB::table('properties')->where('id', $id)->first();
        if (!$property) abort(404);

        return Inertia::render('Admin/PropertyListingDetail', [
            'property' => $property,
            'neighbourhood' => DB::table('property_neighbourhood_entries')->where('property_id', $id)->get(),
            'ownershipChain' => DB::table('property_ownership_chain')->where('property_id', $id)->orderBy('owner_sequence')->get(),
            'documents' => DB::table('property_documents')->where('property_id', $id)->get(),
            'media' => DB::table('property_media')->where('property_id', $id)->orderBy('sequence')->get(),
            'paymentPlan' => DB::table('property_payment_plan_stages')->where('property_id', $id)->orderBy('sequence')->get(),
            'queries' => DB::table('property_admin_queries')->where('property_id', $id)->orderByDesc('created_at')->get(),
        ]);
    }

    public function raisePropertyQuery(Request $request, $id)
    {
        $admin = $this->requireAdmin();
        $request->validate([
            'stage' => 'required|integer|min:1|max:3',
            'field_key' => 'required|string|max:100',
            'admin_query' => 'required|string',
        ]);

        DB::table('property_admin_queries')->insert([
            'id' => Str::uuid()->toString(), 'property_id' => $id,
            'stage' => $request->stage, 'field_key' => $request->field_key,
            'admin_query' => $request->admin_query, 'status' => 'open',
            'raised_by' => $admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('status', 'Query raised with seller.');
    }

    public function approveListing(Request $request, $id)
    {
        $this->requireAdmin();
        $property = DB::table('properties')->where('id', $id)->first();
        if (!$property) abort(404);
        if ($property->submission_stage < 3) {
            abort(422, 'Seller has not completed all 3 stages yet.');
        }

        // Rating (17 Oct 2026, owner's explicit rating model): "after admin approval of
        // property listing with data points, this rating data point is also given." Given
        // alongside approval here, but not required to approve -- updatePropertyRating() below
        // lets admin set/adjust it independently at any later point too.
        $request->validate(['admin_rating' => 'nullable|numeric|min:0|max:5']);

        $update = [
            'admin_status' => 'approved', 'is_active' => true,
            'live_status' => 'live', 'live_start_date' => now()->toDateString(),
            'approved_by' => Auth::id(), 'approved_at' => now(), 'updated_at' => now(),
        ];
        if ($request->filled('admin_rating')) {
            $update['admin_rating'] = $request->admin_rating;
        }

        DB::table('properties')->where('id', $id)->update($update);

        return back()->with('status', 'Listing approved and live.');
    }

    public function rejectListing(Request $request, $id)
    {
        $this->requireAdmin();
        DB::table('properties')->where('id', $id)->update([
            'admin_status' => 'rejected', 'is_active' => false,
            'live_status' => 'closed', 'updated_at' => now(),
        ]);

        return back()->with('status', 'Listing rejected.');
    }

    // Built 17 Oct 2026 -- lets admin set/adjust the rating independently of approval (e.g. a
    // listing already live gets re-rated later), same real admin_rating column approveListing()
    // above can also set.
    public function updatePropertyRating(Request $request, $id)
    {
        $this->requireAdmin();
        $request->validate([
            'admin_rating' => 'required|numeric|min:0|max:5',
            'admin_rating_notes' => 'nullable|string|max:1000',
        ]);

        DB::table('properties')->where('id', $id)->update([
            'admin_rating' => $request->admin_rating,
            'admin_rating_notes' => $request->admin_rating_notes,
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Rating updated.');
    }

    // "Plan a Visit" admin/coordinator queue -- built 17 Oct 2026. Pending-first so the
    // coordinator sees what still needs a response at the top.
    public function visitRequests()
    {
        $this->requireAdmin();
        $requests = DB::table('property_visit_requests as v')
            ->join('properties as p', 'p.id', '=', 'v.property_id')
            ->join('users as u', 'u.id', '=', 'v.user_id')
            ->orderByRaw("CASE WHEN v.status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('v.created_at')
            ->get([
                'v.id', 'v.property_id', 'v.visitor_name', 'v.visitor_phone',
                'v.requested_date', 'v.requested_time_slot', 'v.note', 'v.status',
                'v.confirmed_date', 'v.confirmed_time_slot', 'v.admin_note', 'v.created_at',
                'p.city as property_city', 'p.property_type', 'p.property_address',
                'u.name as user_name',
            ]);

        return Inertia::render('Admin/VisitRequests', ['requests' => $requests]);
    }

    public function respondVisitRequest(Request $request, $id)
    {
        $admin = $this->requireAdmin();
        $request->validate([
            'status' => 'required|in:confirmed,countered,declined',
            'confirmed_date' => 'nullable|date',
            'confirmed_time_slot' => 'nullable|string|max:30',
            'admin_note' => 'nullable|string|max:500',
        ]);

        DB::table('property_visit_requests')->where('id', $id)->update([
            'status' => $request->status,
            'confirmed_date' => $request->confirmed_date,
            'confirmed_time_slot' => $request->confirmed_time_slot,
            'admin_note' => $request->admin_note,
            'confirmed_by' => $admin->id,
            'confirmed_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Visit request updated.');
    }

    // Resource Providers -- built 16 Oct 2026, Finance Agent role first
    public function resourceProviders($type)
    {
        $this->requireAdmin();
        $providers = DB::table('resource_providers')
            ->where('provider_type', $type)
            ->orderByRaw("status = 'pending' desc")
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('Admin/ResourceProviders', ['type' => $type, 'providers' => $providers]);
    }

    public function approveResourceProvider($id)
    {
        $admin = $this->requireAdmin();
        DB::table('resource_providers')->where('id', $id)->update([
            'status' => 'approved', 'approved_by' => $admin->id, 'approved_at' => now(), 'updated_at' => now(),
        ]);
        return back()->with('status', 'Provider approved.');
    }

    public function rejectResourceProvider($id)
    {
        $this->requireAdmin();
        DB::table('resource_providers')->where('id', $id)->update([
            'status' => 'rejected', 'updated_at' => now(),
        ]);
        return back()->with('status', 'Provider rejected.');
    }

    // Admin visibility for the new "Query/Consultation" + "Fix an appointment" captures (built
    // 20 Oct 2026) -- cross-type, pending-first, so a submission is never written with nothing
    // to surface it. Deliberately minimal: this is submission visibility + a status flip, not
    // the full staff-routed admin-approval ticket pipeline described separately in CLAUDE.md's
    // front-end clarifications (that one needs real Legal/Property/Finance staff accounts that
    // don't exist yet).
    public function resourceProviderQueries()
    {
        $this->requireAdmin();
        $queries = DB::table('resource_provider_queries as q')
            ->join('resource_providers as p', 'p.id', '=', 'q.provider_id')
            ->orderByRaw("q.status = 'pending' desc")
            ->orderByDesc('q.created_at')
            ->get(['q.*', 'p.company_name', 'p.provider_type']);
        $appointments = DB::table('resource_provider_appointments as a')
            ->join('resource_providers as p', 'p.id', '=', 'a.provider_id')
            ->orderByRaw("a.status = 'pending' desc")
            ->orderByDesc('a.created_at')
            ->get(['a.*', 'p.company_name', 'p.provider_type']);

        return Inertia::render('Admin/ResourceProviderQueries', [
            'queries' => $queries, 'appointments' => $appointments,
        ]);
    }

    public function markQueryAnswered($id)
    {
        $this->requireAdmin();
        DB::table('resource_provider_queries')->where('id', $id)->update(['status' => 'answered', 'updated_at' => now()]);
        return back()->with('status', 'Query marked answered.');
    }

    public function respondProviderAppointment(Request $request, $id)
    {
        $this->requireAdmin();
        $request->validate(['status' => 'required|in:confirmed,declined']);
        DB::table('resource_provider_appointments')->where('id', $id)->update([
            'status' => $request->status, 'updated_at' => now(),
        ]);
        return back()->with('status', 'Appointment updated.');
    }
}
