<?php

namespace App\Http\Controllers;

use App\Traits\ComputesNextAction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    use ComputesNextAction;

    public function index()
    {
        $user = Auth::user();

        $myGroups = DB::table('groups')
            ->join('group_members', 'groups.id', '=', 'group_members.group_id')
            ->where('group_members.user_id', $user->id)
            ->where('group_members.status', 'active')
            ->select(
                'groups.id',
                'groups.name',
                'groups.status',
                'groups.property_cost',
                'groups.property_id',
                'group_members.id as member_id',
                'group_members.stake_pct',
                'group_members.anonymous_label'
            )
            ->get();

        $mlPrediction = DB::table('ml_predictions')
            ->where('is_synthetic', true)
            ->orderBy('created_at', 'desc')
            ->first();

        // Rebuilt 19 Oct 2026, owner's own correction: the original "Your Actions" list and
        // "Your Groups" list below it showed the SAME properties twice -- once as an action
        // row, once as a group card with a generic "Continue Quest ->" button that said
        // nothing new. Merged into ONE card per property: the group's own real next action is
        // shown directly on its card (replacing the generic button), with any second,
        // independent actionable for that same property (e.g. an accord signature) as a
        // secondary line on the same card rather than a duplicate card. Reuses the exact same
        // per-group next-action logic GroupHome itself uses (ComputesNextAction), so this feed
        // and each group's own page can never show two different answers for the same member.
        $cards = [];

        foreach ($myGroups as $row) {
            $realGroup = DB::table('groups')->where('id', $row->id)->first();
            $action = $this->resolveNextActionForMember($realGroup, $row->member_id);

            $property = $row->property_id
                ? DB::table('properties')->where('id', $row->property_id)->first()
                : null;

            // Found 19 Oct 2026: this only ever checked the Stage 1 Consensus Record --
            // a pending Stage 2 (Deal Record) or Stage 3 (Registration Record) signature
            // silently never showed up anywhere for a member. See pendingSignatureActions().
            $extraActions = $this->pendingSignatureActions($row->id, $row->member_id, false);

            $cards[] = [
                'property_ref'    => $property->reference_code ?? null,
                'property_label'  => $property
                    ? trim(($property->property_sub_type ?: $property->property_type) . ' · ' . $property->city)
                    : null,
                'group_name'      => $row->name,
                'status_label'    => $this->statusLabel($row->status),
                'member_label'    => $row->anonymous_label,
                'stake_pct'       => $row->stake_pct,
                'action_title'    => $action['label'],
                'url'             => $action['url'],
                'has_cta'         => $action['btn'],
                'extra_actions'   => $extraActions,
            ];
        }

        // Property interests still awaiting admin approval -- no group yet, informational only.
        $pendingInterests = DB::table('property_interests')
            ->join('properties', 'properties.id', '=', 'property_interests.property_id')
            ->where('property_interests.user_id', $user->id)
            ->where('property_interests.status', 'pending')
            ->select(
                'properties.id as property_id',
                'properties.reference_code',
                'properties.city',
                'properties.property_type',
                'properties.property_sub_type',
                'property_interests.requested_stake_pct'
            )
            ->get();

        foreach ($pendingInterests as $pi) {
            $cards[] = [
                'property_ref'   => $pi->reference_code,
                'property_label' => trim(($pi->property_sub_type ?: $pi->property_type) . ' · ' . $pi->city),
                'group_name'     => null,
                'status_label'   => 'Interest Submitted',
                'member_label'   => null,
                'stake_pct'      => $pi->requested_stake_pct,
                'action_title'   => 'Awaiting Admin Approval',
                'url'            => "/properties/{$pi->property_id}",
                'has_cta'        => false,
                'extra_actions'  => [],
            ];
        }

        // Found 19 Oct 2026, checking "does every user type's first page show their real
        // pending work" directly rather than assuming: a seller admitted to a group's buy
        // process (groups.seller_user_id) had ZERO visibility anywhere in the app once
        // admitted. They are never a group_members row, so the query at the top of this
        // method never includes them, and Sell/MySell.vue only tracks their OWN property-
        // listing submission stages (Stage 1/2/3), a completely different, earlier
        // relationship -- not groups they've since been admitted to as seller. Before this
        // fix, the only way a seller would ever discover their own deal existed was an admin
        // manually sending them the group URL outside the platform.
        foreach ($this->sellerCards($user) as $sc) $cards[] = $sc;

        // Same gap, different user type: a Legal/Broker/Finance provider registrant had no
        // way to check their own approval status except navigating to their own profile page
        // directly -- nothing on the page they actually land on after login said "pending".
        $providerStatus = $this->providerStatus($user);

        // Found 19 Oct 2026 during live production testing: an admin logging in landed on
        // this exact same member-facing dashboard with no indication they were an admin and
        // no link anywhere to the real admin panel (/admin/...) -- confirmed by checking
        // AppLayout.vue/Dashboard.vue, neither referenced is_admin at all. The only way in was
        // knowing the raw admin URL by heart. Surfaces a real entry point + live pending-action
        // counts instead, so admin never has to guess which /admin/... address does what.
        $adminPanel = $this->adminPanel($user);

        return Inertia::render('Dashboard', [
            'header'         => $this->headerSummary($user),
            'tracker'        => (new \App\Services\DashboardConsensusTracker())->tabsFor($user),
            'cards'          => $cards,
            'mlPrediction'   => $mlPrediction,
            'xp'             => $user->consensus_score ?? 0,
            'adminPanel'     => $adminPanel,
            'providerStatus' => $providerStatus,
        ]);
    }

    // Seller cards (one per group the user was admitted to as seller), provider registration
    // statuses and the admin pending-work counts -- shared by the Overview and "My roles".
    public function sellerCards($user): array
    {
        $out = [];
        $sellerGroups = DB::table('groups')->where('seller_user_id', $user->id)->get();
        foreach ($sellerGroups as $sg) {
            $property = $sg->property_id ? DB::table('properties')->where('id', $sg->property_id)->first() : null;
            $deal = DB::table('group_deal_records')->where('group_id', $sg->id)->first();

            $sellerActions = $this->pendingSignatureActions($sg->id, $user->id, true);

            if (!empty($sellerActions)) {
                $primary = array_shift($sellerActions);
                $actionTitle = $primary['title'];
                $actionUrl   = $primary['url'];
            } elseif (!$deal || $deal->status !== 'succeeded') {
                $actionTitle = 'Update Deal Status →';
                $actionUrl   = "/groups/{$sg->id}/deal-record";
            } else {
                $actionTitle = 'Open Group Chat →';
                $actionUrl   = "/groups/{$sg->id}/chat";
            }

            $out[] = [
                'property_ref'    => $property->reference_code ?? null,
                'property_label'  => $property
                    ? trim(($property->property_sub_type ?: $property->property_type) . ' · ' . $property->city)
                    : null,
                'group_name'      => $sg->name,
                'status_label'    => 'Seller — ' . $this->statusLabel($sg->status),
                'member_label'    => 'You (Seller)',
                'stake_pct'       => null,
                'action_title'    => $actionTitle,
                'url'             => $actionUrl,
                'has_cta'         => true,
                'extra_actions'   => $sellerActions,
            ];
        }

        return $out;
    }

    public function providerStatus($user)
    {
        $providerStatus = DB::table('resource_providers')
            ->where('user_id', $user->id)
            ->get(['provider_type', 'status'])
            ->map(fn($p) => ['type' => $p->provider_type, 'status' => $p->status])
            ->values();

        return $providerStatus;
    }

    public function adminPanel($user): ?array
    {
        $adminPanel = null;
        if ($user->is_admin) {
            // Found 19 Oct 2026: this card's whole purpose is "everything admin has pending
            // work on, in one glance" -- but it only ever covered 4 of the app's real admin
            // queues. Checked every admin review screen in the app directly (not guessed) and
            // found 2 more real ones missing entirely: resource-provider registrations
            // (confirmed live -- a just-submitted Legal Agent registration sat at
            // resource_providers.status='pending' with zero visibility here) and accord
            // documents awaiting Stage 1 PDF generation (accord_records rows that exist, with
            // consensus + 100% stake both resolved, but pdf_generated_at still null).
            $adminPanel = [
                'pending_interests'      => DB::table('property_interests')->where('status', 'pending')->count(),
                'groups_needing_permit'  => DB::table('groups')->where('status', 'forming')->where('creation_permitted', false)->count(),
                'pending_listings'       => DB::table('properties')->where('submission_stage', 3)->where('admin_status', 'pending')->count(),
                'pending_visit_requests' => DB::table('property_visit_requests')->where('status', 'pending')->count(),
                'pending_providers'      => DB::table('resource_providers')->where('status', 'pending')->count(),
                'pending_accord_docs'    => DB::table('accord_records')->whereNull('pdf_generated_at')->count(),
                // 27 Oct 2026 -- the cross-group Question Proposals queue (AdminController::
                // questionProposalsQueue()) is the real actionable list; this count just gives
                // the same one-glance visibility every other queue already has here.
                'pending_proposals'      => DB::table('question_proposals')->whereIn('status', ['voting', 'approved'])->count(),
                // 2 Dec 2026 -- Exit Your Investment's new outside-buyer relisting request queue.
                'pending_exit_relistings' => DB::table('group_member_exits')->where('relisting_status', 'requested')->count(),
            ];
        }

        return $adminPanel;
    }

    // 22 Dec 2026 -- "My Records" document vault (owner spec). One index of every Consensus /
    // Deal / Registration Record PDF across every group the user is part of (as an active
    // member or as the admitted seller), every signature they have given, and each group's
    // Accord Card. Nothing new is stored: it only gathers accord_records, group_deal_records,
    // group_registration_records and group_document_signatures, which until now were only
    // reachable one property at a time. Files still download through the existing secured
    // route (GroupDocumentController::download), which re-checks access on every request.
    public function records()
    {
        $user = Auth::user();

        $memberships = DB::table('group_members')->join('groups', 'groups.id', '=', 'group_members.group_id')
            ->where('group_members.user_id', $user->id)->where('group_members.status', 'active')
            ->get(['groups.id', 'groups.name', 'groups.property_id', 'groups.status', 'group_members.id as member_id']);
        $sellerGroups = DB::table('groups')->where('seller_user_id', $user->id)
            ->get(['id', 'name', 'property_id', 'status'])->map(function ($g) { $g->member_id = null; return $g; });

        $groups = [];
        foreach ($memberships as $g) $groups[$g->id] = ['g' => $g, 'as_seller' => false];
        foreach ($sellerGroups as $g) if (!isset($groups[$g->id])) $groups[$g->id] = ['g' => $g, 'as_seller' => true];

        $docTypes = [
            'consensus_record'    => ['label' => 'Consensus Record',    'table' => 'accord_records',             'pdf' => 'charter_pdf_url', 'page' => 'accord'],
            'deal_record'         => ['label' => 'Deal Record',         'table' => 'group_deal_records',         'pdf' => 'pdf_url',         'page' => 'deal-record'],
            'registration_record' => ['label' => 'Registration Record', 'table' => 'group_registration_records', 'pdf' => 'pdf_url',         'page' => 'registration-record'],
        ];

        $properties = [];
        $signatures = [];
        foreach ($groups as $gid => $entry) {
            $g = $entry['g'];
            $signerId = $entry['as_seller'] ? $user->id : $g->member_id;
            $property = $g->property_id ? DB::table('properties')->where('id', $g->property_id)->first() : null;
            $type = $property ? ($property->property_sub_type ?: $property->property_type) : null;
            $title = $property ? (trim(implode(' · ', array_filter([$type ? ucwords(str_replace('_', ' ', $type)) : null, $property->city]))) ?: $g->name) : $g->name;

            $mySigs = DB::table('group_document_signatures')->where('group_id', $gid)
                ->where('member_id', $signerId)->where('signed_as_seller', $entry['as_seller'])->get()->keyBy('document_type');

            $docs = [];
            foreach ($docTypes as $key => $cfg) {
                $rec = DB::table($cfg['table'])->where('group_id', $gid)->first();
                $generated = $rec && $rec->pdf_generated_at;
                $sig = $mySigs[$key] ?? null;
                $docs[] = [
                    'key'          => $key,
                    'label'        => $cfg['label'],
                    'exists'       => (bool) $rec,
                    'generated_at' => $generated ? Carbon::parse($rec->pdf_generated_at)->toIso8601String() : null,
                    'pdf_url'      => $generated ? ($rec->{$cfg['pdf']} ?? null) : null,
                    'page_url'     => "/groups/{$gid}/{$cfg['page']}",
                    'signed_at'    => $sig?->signed_at ? Carbon::parse($sig->signed_at)->toIso8601String() : null,
                    'signed_name'  => $sig?->signed_name,
                    'needs_signature' => $generated && !$sig,
                ];
                if ($sig) {
                    $signatures[] = [
                        'signed_at' => $sig->signed_at ? Carbon::parse($sig->signed_at)->toIso8601String() : null,
                        'document'  => $cfg['label'], 'property' => $title, 'group' => $g->name,
                        'signed_name' => $sig->signed_name, 'as_seller' => (bool) $sig->signed_as_seller,
                        'page_url'  => "/groups/{$gid}/{$cfg['page']}",
                    ];
                }
            }

            $deal = DB::table('group_deal_records')->where('group_id', $gid)->first();
            $reg = DB::table('group_registration_records')->where('group_id', $gid)->first();
            $attachments = array_values(array_filter([
                $deal?->company_registration_doc_url ? ['label' => 'Company registration document', 'url' => $deal->company_registration_doc_url] : null,
                $reg?->registration_proof_url ? ['label' => 'Property registration proof' . ($reg->registration_number ? " ({$reg->registration_number})" : ''), 'url' => $reg->registration_proof_url] : null,
            ]));

            $accord = DB::table('accord_records')->where('group_id', $gid)->first();
            $properties[] = [
                'group_id'    => $gid,
                'title'       => $title,
                'ref'         => $property->reference_code ?? null,
                'group_name'  => $g->name,
                'as_seller'   => $entry['as_seller'],
                'accord'      => $accord ? [
                    'url' => "/groups/{$gid}/accord",
                    'reached_at' => $accord->accord_reached_at ? Carbon::parse($accord->accord_reached_at)->toIso8601String() : null,
                ] : null,
                'docs'        => $docs,
                'attachments' => $attachments,
            ];
        }

        usort($signatures, fn ($a, $b) => strcmp((string) $b['signed_at'], (string) $a['signed_at']));
        $all = collect($properties)->flatMap(fn ($p) => $p['docs']);

        return Inertia::render('DashboardRecords', [
            'properties' => $properties,
            'signatures' => $signatures,
            'summary'    => [
                'documents'  => $all->where('pdf_url', '!=', null)->count(),
                'signed'     => count($signatures),
                'to_sign'    => $all->where('needs_signature', true)->count(),
                'accords'    => collect($properties)->whereNotNull('accord')->count(),
            ],
            'tracker'    => (new \App\Services\DashboardConsensusTracker())->tabsFor($user),
        ]);
    }

    // 22 Dec 2026 -- member Financials page (owner spec "FINANCIALS [PARTIALLY REAL]").
    // Per property: stake % and Rs pledged (real), outcome badge (real, from groups.status +
    // the member's own status), and projected returns from the property page's own calculator
    // (PropertyFinancials), scaled to this member's stake -- illustrative, not actual money.
    // Realised gain/loss and cash movements do not exist anywhere yet (no payment rail;
    // escrow_records is unused), so the page says so instead of showing invented numbers.
    public function financials()
    {
        $user = Auth::user();
        $rows = [];
        $seen = [];

        $memberships = DB::table('group_members')
            ->join('groups', 'groups.id', '=', 'group_members.group_id')
            ->leftJoin('properties', 'properties.id', '=', 'groups.property_id')
            ->where('group_members.user_id', $user->id)
            ->whereIn('group_members.status', ['active', 'waiting_list', 'reserve_list', 'exit_request_pending', 'exited'])
            ->orderBy('group_members.joined_at')
            ->get(['groups.id as group_id', 'groups.name as group_name', 'groups.status as group_status', 'groups.property_cost',
                   'group_members.status as member_status', 'group_members.stake_pct', 'group_members.stake_inr', 'properties.*']);

        foreach ($memberships as $m) {
            $rows[] = $this->financialRow($m, (float) $m->stake_pct, $m->stake_inr !== null ? (float) $m->stake_inr : null,
                $this->outcome($m->group_status, $m->member_status), $m->group_name, "/groups/{$m->group_id}");
            if ($m->group_id && property_exists($m, 'id') && $m->id) $seen[$m->id] = true;
        }

        $interests = DB::table('property_interests')
            ->join('properties', 'properties.id', '=', 'property_interests.property_id')
            ->where('property_interests.user_id', $user->id)
            ->whereIn('property_interests.status', ['pending', 'approved'])
            ->orderByDesc('property_interests.created_at')
            ->get(['properties.*', 'property_interests.requested_stake_pct']);
        foreach ($interests as $p) {
            if (isset($seen[$p->id])) continue;
            $seen[$p->id] = true;
            $rows[] = $this->financialRow($p, (float) $p->requested_stake_pct, null,
                ['key' => 'interest', 'label' => 'Interest submitted'], null, null);
        }

        $live = array_filter($rows, fn ($r) => !in_array($r['outcome']['key'], ['exited']));
        $sum = fn ($k) => array_sum(array_map(fn ($r) => $r['projection'][$k] ?? 0, $live));

        return Inertia::render('DashboardFinancials', [
            'rows'    => $rows,
            'totals'  => [
                'pledged_inr'       => array_sum(array_map(fn ($r) => $r['pledged_inr'] ?? 0, $live)),
                'annual_cashflow'   => $sum('annual_cashflow'),
                'gain_5y'           => $sum('gain_5y'),
                'gain_10y'          => $sum('gain_10y'),
                'properties'        => count($live),
            ],
            'tracker' => (new \App\Services\DashboardConsensusTracker())->tabsFor($user),
        ]);
    }

    private function outcome(string $groupStatus, string $memberStatus): array
    {
        if ($memberStatus === 'exited') return ['key' => 'exited', 'label' => 'Exited'];
        if ($memberStatus === 'exit_request_pending') return ['key' => 'exiting', 'label' => 'Exit requested'];
        if ($memberStatus === 'reserve_list') return ['key' => 'reserved', 'label' => 'Reserved'];
        if (in_array($groupStatus, ['agreement', 'complete', 'llp_formation', 'communications'])) {
            return ['key' => 'succeeded', 'label' => 'Succeeded'];
        }
        return ['key' => 'progress', 'label' => 'In progress'];
    }

    private function financialRow($p, float $stakePct, ?float $stakeInr, array $outcome, ?string $groupName, ?string $groupUrl): array
    {
        $hasPrice = !empty($p->expected_price_lacs);
        $priceInr = $hasPrice ? (float) $p->expected_price_lacs * 100000 : (isset($p->property_cost) && $p->property_cost ? (float) $p->property_cost : null);
        $pledged = $stakeInr ?? ($priceInr ? round($priceInr * $stakePct / 100) : null);

        $projection = null;
        if ($hasPrice && $stakePct > 0) {
            $f = \App\Services\PropertyFinancials::compute($p, $stakePct / 100);
            $projection = [
                'monthly_cashflow' => $f['monthly_net_cashflow'],
                'annual_cashflow'  => $f['annual_net_cashflow'],
                'gain_1y'          => $f['projection'][1]['appreciation_gain'],
                'gain_3y'          => $f['projection'][3]['appreciation_gain'],
                'gain_5y'          => $f['projection'][5]['appreciation_gain'],
                'gain_10y'         => $f['projection'][10]['appreciation_gain'],
                'gross_yield_pct'  => $f['gross_yield_pct'] !== null ? (float) $f['gross_yield_pct'] : null,
                'appreciation_pct' => $f['annual_appreciation_pct'],
            ];
        }

        $type = ($p->property_sub_type ?? null) ?: ($p->property_type ?? null);
        return [
            'title'       => trim(implode(' · ', array_filter([$type ? ucwords(str_replace('_', ' ', $type)) : null, $p->city ?? null]))) ?: ($groupName ?? 'Property'),
            'ref'         => $p->reference_code ?? null,
            'group_name'  => $groupName,
            'group_url'   => $groupUrl,
            'property_url'=> !empty($p->id) ? "/properties/{$p->id}" : null,
            'stake_pct'   => $stakePct,
            'pledged_inr' => $pledged,
            'pledged_is_estimate' => $stakeInr === null && $pledged !== null,
            'price_inr'   => $priceInr,
            'outcome'     => $outcome,
            'projection'  => $projection,
        ];
    }

    // 22 Dec 2026 -- "Do you wish to change voting" on the dashboard's KR table. Changes one DB
    // vote without leaving the dashboard, but only while a KR round is actually open for the
    // group (DashboardConsensusTracker::CHANGE_ROUND), and by calling the exact same save path
    // the round's own page uses -- VoteController::store() for KR1, WindowController::submit()
    // for the KR1 window / KR2 -- so history logging, consensus recalculation and stage moves
    // are identical to voting on that page.
    public function changeVote(Request $request, string $groupId)
    {
        $data = $request->validate([
            'question_id' => 'required|uuid',
            'option_id'   => 'required|uuid',
        ]);
        $user = Auth::user();

        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)
            ->where('status', 'active')->first();
        if (!$member) abort(403);

        $group = DB::table('groups')->where('id', $groupId)->first();
        $round = \App\Services\DashboardConsensusTracker::CHANGE_ROUND[$group->status] ?? null;
        if ($round === null) {
            return back()->withErrors(['vote' => 'This voting round has closed, so the vote can no longer be changed here.']);
        }

        $question = (new \App\Services\ConsensusEngineService())->questionsForBasket($groupId, 'DB')
            ->firstWhere('id', $data['question_id']);
        if (!$question) abort(404);
        if (!DB::table('options')->where('id', $data['option_id'])->where('question_id', $question->id)->exists()) {
            return back()->withErrors(['vote' => 'That option does not belong to this question.']);
        }
        if (!DB::table('votes')->where('group_id', $groupId)->where('member_id', $member->id)
            ->where('question_id', $question->id)->where('is_current', true)->exists()) {
            return back()->withErrors(['vote' => 'Cast your first vote on the voting page before changing it.']);
        }

        if ($round === 1) {
            $request->merge(['votes' => [['question_id' => $question->id, 'option_id' => $data['option_id'], 'round' => 1]]]);
            app(VoteController::class)->store($request, $groupId);
        } else {
            $request->merge(['revisions' => [$question->id => $data['option_id']]]);
            app(WindowController::class)->submit($request, $groupId);
        }

        $label = DB::table('options')->where('id', $data['option_id'])->value('display_name');
        return redirect()->route('dashboard')->with('status', "Your {$question->code} vote is now \"{$label}\".");
    }

    // 21 Dec 2026 -- dashboard header (owner spec): first name, role badges (Seller / Admin /
    // Provider, only those that apply), how many properties the user has shown share interest
    // in, and the total value committed in shares at each property's listed price.
    // A property counts once: an active group stake wins over the interest request that led to
    // it; otherwise the latest pending/approved interest request is used. Rejected requests and
    // exited/reserve memberships are left out. Value = stake % x listed price
    // (expected_price_lacs, falling back to the group's agreed property_cost).
    public function headerSummary($user): array
    {
        $stakes = []; // property_id => ['pct' => float, 'price_inr' => float|null]

        $memberships = DB::table('group_members')
            ->join('groups', 'groups.id', '=', 'group_members.group_id')
            ->leftJoin('properties', 'properties.id', '=', 'groups.property_id')
            ->where('group_members.user_id', $user->id)
            ->where('group_members.status', 'active')
            ->whereNotNull('groups.property_id')
            ->get(['groups.property_id', 'group_members.stake_pct', 'properties.expected_price_lacs', 'groups.property_cost']);

        foreach ($memberships as $m) {
            $price = $m->expected_price_lacs !== null ? (float) $m->expected_price_lacs * 100000
                : ($m->property_cost !== null ? (float) $m->property_cost : null);
            $prev = $stakes[$m->property_id]['pct'] ?? 0;
            $stakes[$m->property_id] = ['pct' => $prev + (float) $m->stake_pct, 'price_inr' => $price];
        }

        $interests = DB::table('property_interests')
            ->join('properties', 'properties.id', '=', 'property_interests.property_id')
            ->where('property_interests.user_id', $user->id)
            ->whereIn('property_interests.status', ['pending', 'approved'])
            ->orderBy('property_interests.created_at', 'desc')
            ->get(['property_interests.property_id', 'property_interests.requested_stake_pct', 'properties.expected_price_lacs']);

        foreach ($interests as $pi) {
            if (isset($stakes[$pi->property_id])) continue; // group stake or a newer request already counted
            $stakes[$pi->property_id] = [
                'pct'       => (float) $pi->requested_stake_pct,
                'price_inr' => $pi->expected_price_lacs !== null ? (float) $pi->expected_price_lacs * 100000 : null,
            ];
        }

        $committed = 0.0;
        foreach ($stakes as $s) {
            if ($s['price_inr'] !== null) $committed += $s['pct'] / 100 * $s['price_inr'];
        }

        // Badges: first, always the role the user picked when they created their account
        // (users.role, keys from config/roles.php) -- Buyer included. Then any extra role that
        // applies: Seller (has listed a property / admitted as a group's seller), Admin, and
        // approved provider registrations (resource_providers.provider_type uses the same keys).
        $roleNames = [
            'buyer' => 'Buyer', 'seller' => 'Seller',
            'broker' => 'Broker / Agent', 'legal' => 'Legal Advisor', 'finance' => 'Finance Agent',
            'developer' => 'Developer', 'channel-partner' => 'Channel Partner',
            'financial-fund' => 'Financial Fund', 'financial-institution' => 'Financial Institution',
        ];
        $roles = [];
        if ($user->role) $roles[] = $roleNames[$user->role] ?? ucwords(str_replace('-', ' ', $user->role));
        // 27 Dec 2026 -- lease listings show as "Leaser"; every other listing intent as "Seller".
        if (DB::table('properties')->where('seller_user_id', $user->id)->where('listing_intent', '!=', 'lease')->exists()
            || DB::table('groups')->where('seller_user_id', $user->id)->exists()) $roles[] = 'Seller';
        if (DB::table('properties')->where('seller_user_id', $user->id)->where('listing_intent', 'lease')->exists()) $roles[] = 'Leaser';
        if ($user->is_admin) $roles[] = 'Admin';
        DB::table('resource_providers')->where('user_id', $user->id)->where('status', 'approved')
            ->pluck('provider_type')
            ->each(function ($t) use (&$roles, $roleNames) { $roles[] = $roleNames[$t] ?? 'Provider'; });
        $roles = array_values(array_unique($roles));

        return [
            'first_name'          => trim(explode(' ', trim((string) $user->name))[0] ?? '') ?: 'there',
            'roles'               => $roles,
            'interest_properties' => count($stakes),
            'committed_inr'       => round($committed),
        ];
    }

    // Checks all 3 document stages for an unsigned record by this signer, not just Stage 1 --
    // the gap found 19 Oct 2026 where only consensus_record was ever checked, so a pending
    // Stage 2/3 signature silently never surfaced for anyone, buyer or seller. $asSeller picks
    // which half of group_document_signatures.signed_as_seller to check, since the seller has
    // no group_members row and signs under their own user_id instead (see that table's own
    // migration comment).
    private function pendingSignatureActions(string $groupId, string $signerId, bool $asSeller): array
    {
        $stages = [
            'consensus_record'    => ['table' => 'accord_records',             'url' => "/groups/{$groupId}/accord",              'label' => 'Sign the Consensus Record →'],
            'deal_record'         => ['table' => 'group_deal_records',         'url' => "/groups/{$groupId}/deal-record",         'label' => 'Sign the Deal Record →'],
            'registration_record' => ['table' => 'group_registration_records', 'url' => "/groups/{$groupId}/registration-record", 'label' => 'Sign the Registration Record →'],
        ];

        $actions = [];
        foreach ($stages as $docType => $cfg) {
            $generated = DB::table($cfg['table'])->where('group_id', $groupId)->whereNotNull('pdf_generated_at')->exists();
            if (!$generated) continue;

            $signed = DB::table('group_document_signatures')
                ->where('group_id', $groupId)
                ->where('document_type', $docType)
                ->where('signed_as_seller', $asSeller)
                ->where('member_id', $signerId)
                ->exists();

            if (!$signed) {
                $actions[] = ['title' => $cfg['label'], 'url' => $cfg['url']];
            }
        }

        return $actions;
    }

    // Same label map Dashboard.vue's own script already carried for its old "Your Groups"
    // status badges -- moved server-side now that the merged card needs it alongside the
    // real next-action text, so both come from the same single source.
    private function statusLabel($status)
    {
        $map = [
            'forming'       => 'Forming',
            'active'        => 'Active',
            'voting'        => 'KR1 Voting',
            'polis_shown'   => 'Pol.is Reveal',
            'doodle_shown'  => 'Position Map',
            'window_open'   => '48hr Window',
            'window_closed' => 'Window Closed',
            'goal_fired'    => 'GOAL Guidance',
            // 25 Nov 2026 -- the 3 new deadline-chain statuses were added to
            // ComputesNextAction's own map but missed here, a second, separate status-label
            // map that existed without being checked during that build -- found and fixed
            // while confirming the build is one coherent piece, not grafted parts.
            'kr2_pending'   => 'KR2 Starting Soon',
            'kr2'           => 'KR2 Voting',
            'batna_pending' => 'BATNA Starting Soon',
            'batna'         => 'BATNA',
            'maq'           => 'MAQ',
            'consensus_stalled' => 'Consensus Stalled',
            'reserve_list'  => 'Reserve List',
            'stake_reconciliation' => 'Stake Reconciliation',
            'valuation'     => 'Valuation Q',
            'purchase_vote' => 'Purchase Vote',
            'seller_discussion' => 'Seller Discussion',
            'agreement'     => 'Agreement',
            'complete'      => 'Complete',
        ];
        return $map[$status] ?? $status;
    }

    private function memberIdFor($groupId, $userId)
    {
        return DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $userId)
            ->value('id');
    }
}
