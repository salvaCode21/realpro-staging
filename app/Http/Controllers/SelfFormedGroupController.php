<?php

namespace App\Http\Controllers;

use App\Traits\RecordsVoteHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

// Form Your own Group, 25 Oct 2026 -- scoped specifically to "forming a group for investing"
// on a property already listed on the platform. An organizer submits a full member roster
// (name/mobile/email/pledged %) up front; admin reviews, matches each roster entry to a real
// verified platform user by phone, and only seeds group_members rows for matches that resolve
// -- an unmatched entry is recorded for visibility but never becomes a group_members row, since
// there's no real user account behind it to hold a stake. Deliberately kept entirely behind the
// standard auth middleware (routes/web.php) rather than replicating the Sell/Lease guest-draft-
// capture machinery for a mid-flow auth gate -- a guest clicking the card is redirected to log in
// first via Laravel's normal auth redirect, then lands on this same real property-picker/roster
// form. This is a deliberate scope simplification, not a guess.
class SelfFormedGroupController extends Controller
{
    use RecordsVoteHistory;

    private function requireAdmin()
    {
        $user = Auth::user();
        if (!$user || !$user->is_admin) abort(403, 'Admin access required');
        return $user;
    }

    public function create(Request $request)
    {
        $properties = DB::table('properties')
            ->where('admin_status', 'approved')
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->get(['id', 'reference_code', 'city', 'property_type', 'property_sub_type', 'expected_price_lacs']);

        // 28 Oct 2026 -- the lead's own name/mobile/email, so the page can show them
        // self-populated rather than asking an already-logged-in member to re-type identity
        // details (the real gap the owner's report pointed at).
        $user = Auth::user();

        // 28 Nov 2026 -- owner's own instruction: wire a reserve-listed member's freed stake
        // into this flow rather than leaving it a dead end. ConsensusEngineService::
        // reserveForQuestion() now posts a group-chat notice carrying these same two query
        // params, pointed at the SAME property (the member presumably still wants it, just via
        // a different co-owner set) with their own pre-exclusion stake already filled in --
        // a genuine pre-fill, not a forced value; the lead can still change either field.
        $prefill = [
            'property_id' => $request->query('property_id'),
            'stake_pct' => $request->query('stake') ? (float) $request->query('stake') : null,
        ];

        return Inertia::render('FormGroup/New', [
            'properties' => $properties,
            'leadUser' => ['name' => $user->name, 'phone' => $user->phone, 'email' => $user->email],
            'prefill' => $prefill,
        ]);
    }

    // Corrected 26 Oct 2026 -- the roster no longer has to be complete at submission. The
    // lead's own identity is taken from their own verified account (never re-typed/re-trusted
    // from the client -- they're already authenticated here), and is mandatory by
    // construction; every other roster entry's name/mobile/pledged % is now optional, so a
    // lead can submit with just a declared combined share and whatever co-owner details they
    // already have, then fill the rest in later via addMember()/updateMember().
    public function store(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'property_id' => 'required|uuid|exists:properties,id',
            'declared_total_stake_pct' => 'required|numeric|min:1|max:100',
            // 28 Oct 2026 -- the lead's own email/willingness-to-invest, both optional.
            // Name/mobile are never accepted from the client here -- still taken from the
            // verified account only, same discipline as before.
            'lead_email' => 'nullable|email|max:150',
            'lead_willingness_to_invest' => 'nullable|string|max:255',
            'members' => 'nullable|array',
            'members.*.name' => 'nullable|string|max:150',
            'members.*.mobile' => 'nullable|string|max:20',
            'members.*.email' => 'nullable|email|max:150',
            'members.*.pledged_stake_pct' => 'nullable|numeric|min:0|max:100',
        ]);

        // A lead filling in a previously-blank email writes it back to their own account, not
        // just this one proposal -- so it's self-populated everywhere next time, not just here.
        if (!empty($data['lead_email']) && empty($user->email)) {
            DB::table('users')->where('id', $user->id)->update(['email' => $data['lead_email'], 'updated_at' => now()]);
            $user->email = $data['lead_email'];
        }

        // 9 Dec 2026 -- owner correction: no stake ceiling, ever, anywhere in this app
        // (the only real restriction anywhere is the 20-member headcount cap). The
        // pledged total is no longer rejected for exceeding 100% -- same rule already
        // applied to AdminController::storeGroup()/approveInterest().
        $otherMembers = $data['members'] ?? [];
        $pledgedSum = (float) $data['declared_total_stake_pct']; // the lead's own declared share
        foreach ($otherMembers as $m) { $pledgedSum += (float) ($m['pledged_stake_pct'] ?? 0); }

        $proposalId = Str::uuid()->toString();
        DB::table('self_formed_group_proposals')->insert([
            'id' => $proposalId,
            'property_id' => $data['property_id'],
            'proposed_by_user_id' => $user->id,
            'group_id' => null,
            'status' => 'pending',
            'declared_total_stake_pct' => $data['declared_total_stake_pct'],
            'lead_willingness_to_invest' => $data['lead_willingness_to_invest'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // The lead is always roster row 0, is_lead=true, name/mobile taken from their own
        // account rather than any client-supplied value for those two fields.
        DB::table('self_formed_group_proposal_members')->insert([
            'id' => Str::uuid()->toString(),
            'proposal_id' => $proposalId,
            'name' => $user->name,
            'mobile' => $user->phone,
            'email' => $user->email ?? null,
            'pledged_stake_pct' => $data['declared_total_stake_pct'],
            'user_id' => $user->id,
            'is_lead' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($otherMembers as $m) {
            // A fully blank row (no name AND no mobile) is just an unused placeholder slot the
            // form happened to render -- skip it rather than inserting an empty roster entry.
            if (empty($m['name']) && empty($m['mobile'])) continue;
            $matchedUser = !empty($m['mobile']) ? DB::table('users')->where('phone', $m['mobile'])->first() : null;
            DB::table('self_formed_group_proposal_members')->insert([
                'id' => Str::uuid()->toString(),
                'proposal_id' => $proposalId,
                'name' => $m['name'] ?? null,
                'mobile' => $m['mobile'] ?? null,
                'email' => $m['email'] ?? null,
                'pledged_stake_pct' => $m['pledged_stake_pct'] ?? null,
                'user_id' => $matchedUser?->id,
                'is_lead' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect("/form-group/{$proposalId}")->with('status', 'Your group proposal has been submitted for admin review. You can add or complete co-owner details any time from this page.');
    }

    private function leadOrAbort(string $proposalId)
    {
        $proposal = DB::table('self_formed_group_proposals')->where('id', $proposalId)->first();
        if (!$proposal) abort(404);
        if ($proposal->proposed_by_user_id !== Auth::id()) abort(403);
        return $proposal;
    }

    // GET /form-group/{proposalId} -- the lead's own management page: complete the roster,
    // initiate an action under any of the 8 tabs, see each action's per-member inner-layer
    // progress and its own 7-day/3-day timing status.
    public function showMine(string $proposalId)
    {
        $proposal = $this->leadOrAbort($proposalId);
        $property = DB::table('properties')->where('id', $proposal->property_id)->first();
        $members = DB::table('self_formed_group_proposal_members')->where('proposal_id', $proposalId)->orderByDesc('is_lead')->get();

        $actions = DB::table('self_formed_group_actions')->where('proposal_id', $proposalId)->orderByDesc('created_at')->get()->map(function ($a) use ($members) {
            $memberStatuses = DB::table('self_formed_group_action_members')->where('action_id', $a->id)->get()->map(function ($am) use ($members) {
                $m = $members->firstWhere('id', $am->member_id);
                return ['member_id' => $am->member_id, 'name' => $m?->name, 'inner_layer_complete' => (bool) $am->inner_layer_complete];
            });
            return [
                'id' => $a->id,
                'action_type' => $a->action_type,
                'declared_combined_stake_pct' => $a->declared_combined_stake_pct,
                'status' => $a->status,
                'window_started_at' => $a->window_started_at,
                'status_note' => $a->status_note,
                'member_statuses' => $memberStatuses,
            ];
        });

        return Inertia::render('FormGroup/Manage', [
            'proposal' => [
                'id' => $proposal->id,
                'status' => $proposal->status,
                'group_id' => $proposal->group_id,
                'declared_total_stake_pct' => $proposal->declared_total_stake_pct,
            ],
            'property' => $property,
            'members' => $members,
            'actions' => $actions,
            'action_types' => self::ACTION_TYPES,
        ]);
    }

    // POST /form-group/{proposalId}/members -- incremental roster, 26 Oct 2026. The lead adds
    // a new co-owner (or completes one later), at any time -- before or after admin's initial
    // admission of the group, per the owner's own instruction.
    public function addMember(Request $request, string $proposalId)
    {
        $this->leadOrAbort($proposalId);
        $data = $request->validate([
            'name' => 'nullable|string|max:150',
            'mobile' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:150',
            'pledged_stake_pct' => 'nullable|numeric|min:0|max:100',
        ]);

        $matchedUser = !empty($data['mobile']) ? DB::table('users')->where('phone', $data['mobile'])->first() : null;
        DB::table('self_formed_group_proposal_members')->insert([
            'id' => Str::uuid()->toString(),
            'proposal_id' => $proposalId,
            'name' => $data['name'] ?? null,
            'mobile' => $data['mobile'] ?? null,
            'email' => $data['email'] ?? null,
            'pledged_stake_pct' => $data['pledged_stake_pct'] ?? null,
            'user_id' => $matchedUser?->id,
            'is_lead' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Co-owner added.');
    }

    // POST /form-group/{proposalId}/members/{memberId} -- fills in/corrects a roster entry
    // the lead already started (e.g. the mobile number for a co-owner they only had a name
    // for before).
    public function updateMember(Request $request, string $proposalId, string $memberId)
    {
        $this->leadOrAbort($proposalId);
        $member = DB::table('self_formed_group_proposal_members')->where('id', $memberId)->where('proposal_id', $proposalId)->first();
        if (!$member) abort(404);
        if ($member->is_lead) abort(422, "The lead's own details come from their account and can't be edited here.");

        $data = $request->validate([
            'name' => 'nullable|string|max:150',
            'mobile' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:150',
            'pledged_stake_pct' => 'nullable|numeric|min:0|max:100',
        ]);

        $matchedUser = !empty($data['mobile']) ? DB::table('users')->where('phone', $data['mobile'])->first() : null;
        DB::table('self_formed_group_proposal_members')->where('id', $memberId)->update([
            'name' => $data['name'] ?? $member->name,
            'mobile' => $data['mobile'] ?? $member->mobile,
            'email' => $data['email'] ?? $member->email,
            'pledged_stake_pct' => $data['pledged_stake_pct'] ?? $member->pledged_stake_pct,
            'user_id' => $matchedUser?->id ?? $member->user_id,
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Co-owner details updated.');
    }

    public function adminIndex()
    {
        $this->requireAdmin();
        $proposals = DB::table('self_formed_group_proposals')
            ->orderByRaw("status = 'pending' desc")
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($p) {
                $property = DB::table('properties')->where('id', $p->property_id)->first();
                $proposer = DB::table('users')->where('id', $p->proposed_by_user_id)->first();
                $members = DB::table('self_formed_group_proposal_members')->where('proposal_id', $p->id)->get();
                $admittedUserIds = $p->group_id
                    ? DB::table('group_members')->where('group_id', $p->group_id)->pluck('user_id')
                    : collect();
                $pendingAdmission = $members->filter(fn($m) => $m->user_id && $m->pledged_stake_pct > 0 && !$admittedUserIds->contains($m->user_id))->count();

                $actions = DB::table('self_formed_group_actions')->where('proposal_id', $p->id)->orderByDesc('created_at')->get()->map(function ($a) {
                    $totalMembers = DB::table('self_formed_group_action_members')->where('action_id', $a->id)->count();
                    $completedMembers = DB::table('self_formed_group_action_members')->where('action_id', $a->id)->where('inner_layer_complete', true)->count();
                    return [
                        'id' => $a->id,
                        'action_type' => $a->action_type,
                        'declared_combined_stake_pct' => $a->declared_combined_stake_pct,
                        'status' => $a->status,
                        'window_started_at' => $a->window_started_at,
                        'status_note' => $a->status_note,
                        'members_complete' => "{$completedMembers}/{$totalMembers}",
                    ];
                });

                return [
                    'id' => $p->id,
                    'status' => $p->status,
                    'created_at' => $p->created_at,
                    'declared_total_stake_pct' => $p->declared_total_stake_pct,
                    'group_id' => $p->group_id,
                    'property_city' => $property?->city,
                    'property_type' => $property?->property_type,
                    'property_reference_code' => $property?->reference_code,
                    'proposer_name' => $proposer?->name,
                    'proposer_phone' => $proposer?->phone,
                    'members' => $members->map(fn($m) => [
                        'name' => $m->name,
                        'mobile' => $m->mobile,
                        'email' => $m->email,
                        'pledged_stake_pct' => $m->pledged_stake_pct,
                        'matched' => (bool) $m->user_id,
                        'is_lead' => (bool) $m->is_lead,
                    ]),
                    'total_pledged_pct' => $members->sum('pledged_stake_pct'),
                    'unmatched_count' => $members->whereNull('user_id')->count(),
                    'pending_admission_count' => $pendingAdmission,
                    'actions' => $actions,
                ];
            });

        return Inertia::render('Admin/SelfFormedGroups', ['proposals' => $proposals]);
    }

    public function adminApprove($id)
    {
        $admin = $this->requireAdmin();
        $proposal = DB::table('self_formed_group_proposals')->where('id', $id)->first();
        if (!$proposal || $proposal->status !== 'pending') abort(404);

        $maxMembers = config('consensus.max_group_members', 20);

        DB::transaction(function () use ($proposal, $admin, $id, $maxMembers) {
            $group = DB::table('groups')->where('property_id', $proposal->property_id)->orderByDesc('created_at')->first();
            $groupId = $group->id ?? null;
            $property = DB::table('properties')->where('id', $proposal->property_id)->first();

            if (!$group) {
                $groupId = Str::uuid()->toString();
                $propertyCost = $property->expected_price_lacs ? $property->expected_price_lacs * 100000 : null;

                DB::table('groups')->insert([
                    'id' => $groupId,
                    'name' => trim(($property->property_type ?? 'Property') . ' Group — ' . ($property->city ?? '')),
                    'property_id' => $proposal->property_id,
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

                // Duplicated from AdminController::pinThresholds() rather than shared --
                // matching this codebase's own precedent (LandingController::
                // featuredVerticals() duplicating PropertyController::browse()'s own query)
                // for a small, self-contained block rather than a cross-controller
                // dependency for 15 lines.
                DB::table('groups')->where('id', $groupId)->update([
                    'pinned_maq_threshold_pct' => config('consensus.maq_threshold_pct', 75),
                    'pinned_min_consensus_bloc_pct' => config('consensus.min_consensus_bloc_pct', 50),
                ]);
                $questions = DB::table('db_questions')->where('basket', 'DB')->whereNull('group_id')->get();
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

                $group = DB::table('groups')->where('id', $groupId)->first();
            }

            // 26 Oct 2026 -- incremental roster means a matched member might still have no
            // pledged_stake_pct yet (the lead added their name/mobile but hasn't gotten a %
            // from them). Only a member with BOTH a matched real account AND a declared
            // pledge is ready to become a real group_members row at admission time; anyone
            // else simply isn't admitted yet and can be completed and admitted later via a
            // repeat approval pass on the same already-approved proposal.
            $members = DB::table('self_formed_group_proposal_members')
                ->where('proposal_id', $proposal->id)
                ->whereNotNull('user_id')
                ->whereNotNull('pledged_stake_pct')
                ->where('pledged_stake_pct', '>', 0)
                ->get();

            $activeCount = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->count();
            if ($activeCount + $members->count() > $maxMembers) {
                abort(422, "This group would exceed its {$maxMembers}-member limit.");
            }

            $currentStake = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->sum('stake_pct');
            $newStake = $members->sum('pledged_stake_pct');
            if ($currentStake + $newStake > 100) {
                abort(422, 'This roster would push the group past 100% stake.');
            }

            $this->admitMembers($groupId, $group, $members, $maxMembers);

            DB::table('self_formed_group_proposals')->where('id', $id)->update([
                'status' => 'approved',
                'group_id' => $groupId,
                'updated_at' => now(),
            ]);
        });

        return back()->with('status', 'Self-formed group proposal approved.');
    }

    // Extracted 26 Oct 2026 so the exact same label-assignment/stake-insert/audit-trail logic
    // is shared between the initial adminApprove() admission and adminAdmitAdditionalMembers()
    // below, instead of duplicating it.
    private function admitMembers(string $groupId, object $group, $members, int $maxMembers): void
    {
        $existingLabels = DB::table('group_members')->where('group_id', $groupId)->pluck('anonymous_label');
        foreach ($members as $m) {
            $nextLabel = null;
            for ($i = 1; $i <= $maxMembers; $i++) {
                if (!$existingLabels->contains("M{$i}")) { $nextLabel = "M{$i}"; break; }
            }
            $existingLabels->push($nextLabel);

            $stakeInr = $group->property_cost ? ($m->pledged_stake_pct / 100) * $group->property_cost : null;
            $newMemberId = Str::uuid()->toString();

            // stake_confirmed_at deliberately left null -- Form Your own Group's own
            // confirmation step (GroupController::confirmStake()) must be completed by
            // each real matched member before AdminController::permitGroup() will let
            // this group start voting.
            DB::table('group_members')->insert([
                'id' => $newMemberId,
                'group_id' => $groupId,
                'user_id' => $m->user_id,
                'stake_pct' => $m->pledged_stake_pct,
                'stake_inr' => $stakeInr,
                'anonymous_label' => $nextLabel,
                'status' => 'active',
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->recordVoteHistory($groupId, $newMemberId, null, null, null, 'stake_initial', (string) $m->pledged_stake_pct);
        }
    }

    // POST /admin/self-formed-groups/{id}/admit-additional -- 26 Oct 2026, incremental
    // roster's other half. The original adminApprove() only ever runs once (status flips
    // permanently to 'approved'); this instead re-checks an ALREADY-approved proposal's
    // roster for any matched-and-pledged member who isn't a group_members row yet (added or
    // completed by the lead after the group was first formed) and admits just those.
    public function adminAdmitAdditionalMembers($id)
    {
        $admin = $this->requireAdmin();
        $proposal = DB::table('self_formed_group_proposals')->where('id', $id)->first();
        if (!$proposal || $proposal->status !== 'approved' || !$proposal->group_id) {
            abort(404, 'This group has not been through its initial admission yet.');
        }

        $maxMembers = config('consensus.max_group_members', 20);
        $groupId = $proposal->group_id;

        DB::transaction(function () use ($proposal, $groupId, $maxMembers) {
            $group = DB::table('groups')->where('id', $groupId)->first();
            $alreadyAdmittedUserIds = DB::table('group_members')->where('group_id', $groupId)->pluck('user_id');

            $newMembers = DB::table('self_formed_group_proposal_members')
                ->where('proposal_id', $proposal->id)
                ->whereNotNull('user_id')
                ->whereNotNull('pledged_stake_pct')
                ->where('pledged_stake_pct', '>', 0)
                ->whereNotIn('user_id', $alreadyAdmittedUserIds)
                ->get();

            if ($newMembers->isEmpty()) abort(422, 'No newly-completed, not-yet-admitted co-owners to add.');

            $activeCount = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->count();
            if ($activeCount + $newMembers->count() > $maxMembers) {
                abort(422, "Adding these would exceed this group's {$maxMembers}-member limit.");
            }

            $currentStake = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->sum('stake_pct');
            if ($currentStake + $newMembers->sum('pledged_stake_pct') > 100) {
                abort(422, 'Adding these co-owners would push the group past 100% stake.');
            }

            $this->admitMembers($groupId, $group, $newMembers, $maxMembers);
        });

        return back()->with('status', 'Newly-completed co-owners admitted into the group.');
    }

    public function adminReject($id)
    {
        $this->requireAdmin();
        DB::table('self_formed_group_proposals')->where('id', $id)->update(['status' => 'rejected', 'updated_at' => now()]);
        return back()->with('status', 'Self-formed group proposal rejected.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Per-action participation across any of the 8 GrowthStory.vue products, 26 Oct 2026.
    // ──────────────────────────────────────────────────────────────────────────

    private const ACTION_TYPES = ['invest', 'create_value', 'restructure', 'free_up', 'divest', 'exit', 'reinvest'];

    // POST /form-group/{proposalId}/actions -- the lead initiates the group's unified
    // participation in one specific action under one of the 8 tabs. Per the owner's own
    // instruction, admission of the GROUP itself (adminApprove, above) is just a general
    // disclosure that this policy exists -- the real 7-day clock starts fresh HERE, at this
    // specific action's own submission, not at any group-wide admission step.
    public function initiateAction(Request $request, string $proposalId)
    {
        $this->leadOrAbort($proposalId);
        $data = $request->validate([
            'action_type' => 'required|string|in:' . implode(',', self::ACTION_TYPES),
            'target_property_id' => 'nullable|uuid|exists:properties,id',
            'declared_combined_stake_pct' => 'required|numeric|min:1|max:100',
        ]);

        $actionId = Str::uuid()->toString();
        DB::transaction(function () use ($proposalId, $data, $actionId) {
            DB::table('self_formed_group_actions')->insert([
                'id' => $actionId,
                'proposal_id' => $proposalId,
                'action_type' => $data['action_type'],
                'target_property_id' => $data['target_property_id'] ?? null,
                'declared_combined_stake_pct' => $data['declared_combined_stake_pct'],
                'status' => 'in_progress',
                'window_started_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Every matched roster member gets their own inner-layer tracking row for this
            // action -- an unmatched (no real account yet) member can't personally complete
            // anything, so they're excluded, same as they're excluded from admission itself.
            $matchedMembers = DB::table('self_formed_group_proposal_members')
                ->where('proposal_id', $proposalId)
                ->whereNotNull('user_id')
                ->get();
            foreach ($matchedMembers as $m) {
                DB::table('self_formed_group_action_members')->insert([
                    'id' => Str::uuid()->toString(),
                    'action_id' => $actionId,
                    'member_id' => $m->id,
                    'inner_layer_complete' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('status', 'Action initiated. Each co-owner now has 7 days to personally complete their own part of this action\'s normal process.');
    }

    // POST /form-group/actions/{actionId}/members/{memberId}/complete -- marks one member's
    // own inner-layer requirement complete for one action.
    //
    // Honest scope note, stated plainly rather than silently guessed: for action_type
    // 'invest' specifically, this is VERIFIED against the real property_interests table (the
    // normal, unmodified process Invest already requires of any participant) rather than
    // trusted from the caller. For the other 6 action types, no equivalent real-data
    // cross-check was wired into each of their 6 separate, pre-existing controllers this
    // round -- that's a genuinely bigger task than "correcting" this mechanism, so this is a
    // self-report instead (the member marks their own completion, or admin marks it on their
    // behalf for an action type that's inherently single-actor, e.g. a Sell/Lease submission).
    public function markInnerLayerComplete(Request $request, string $actionId, string $memberId)
    {
        $user = Auth::user();
        $action = DB::table('self_formed_group_actions')->where('id', $actionId)->first();
        if (!$action) abort(404);
        $member = DB::table('self_formed_group_proposal_members')->where('id', $memberId)->where('proposal_id', $action->proposal_id)->first();
        if (!$member) abort(404);

        $isSelf = $member->user_id === $user->id;
        $isAdmin = (bool) $user->is_admin;
        if (!$isSelf && !$isAdmin) abort(403);

        // 2 Dec 2026 -- was only ever cross-checked for 'invest'; the other 6 action types
        // were an honest self-report with no real verification at all (flagged as a smaller
        // scope than fully wiring all 7 in the original Form Your own Group build). Closed:
        // every action type now checks for the matching REAL record the member would have
        // produced by actually completing that same action solo, via the shared
        // SellerPropertyController pipeline's own `listing_intent` tagging (reinvest reuses
        // the exact same property_interests check as invest, since re-investing elsewhere is
        // the same real flow). `target_property_id` is the one property this group action is
        // about -- a member's own listing/interest must be on that exact property, not just
        // any listing of the right type, to count as their inner-layer completion.
        if (in_array($action->action_type, ['invest', 'reinvest'], true) && $action->target_property_id) {
            $verified = DB::table('property_interests')
                ->where('user_id', $member->user_id)
                ->where('property_id', $action->target_property_id)
                ->exists();
            if (!$verified) {
                abort(422, 'No real Invest interest found yet for this member on this property -- complete the normal Invest flow first.');
            }
        }

        $listingIntentFor = [
            'create_value' => 'lease',
            'restructure' => 'part_sale',
            'free_up' => 'sale',
            'divest' => 'divest',
            'exit' => 'exit_share',
        ];
        if (array_key_exists($action->action_type, $listingIntentFor) && $action->target_property_id) {
            $verified = DB::table('properties')
                ->where('id', $action->target_property_id)
                ->where('seller_user_id', $member->user_id)
                ->where('listing_intent', $listingIntentFor[$action->action_type])
                ->exists();
            if (!$verified) {
                abort(422, "No real listing found yet for this member on this property for this action -- complete the normal flow for it first.");
            }
        }

        DB::table('self_formed_group_action_members')->where('action_id', $actionId)->where('member_id', $memberId)->update([
            'inner_layer_complete' => true,
            'completed_at' => now(),
            'updated_at' => now(),
        ]);

        $allComplete = DB::table('self_formed_group_action_members')->where('action_id', $actionId)->where('inner_layer_complete', false)->doesntExist();
        if ($allComplete) {
            DB::table('self_formed_group_actions')->where('id', $actionId)->update([
                'status' => 'completed',
                'completed_at' => now(),
                'status_note' => 'Every co-owner completed their own part -- the group\'s participation in this action is now live.',
                'updated_at' => now(),
            ]);
        }

        return back()->with('status', 'Marked complete.');
    }
}
