<?php

namespace App\Http\Controllers;

use App\Traits\ComputesNextAction;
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

            $cards[] = [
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

        // Same gap, different user type: a Legal/Broker/Finance provider registrant had no
        // way to check their own approval status except navigating to their own profile page
        // directly -- nothing on the page they actually land on after login said "pending".
        $providerStatus = DB::table('resource_providers')
            ->where('user_id', $user->id)
            ->get(['provider_type', 'status'])
            ->map(fn($p) => ['type' => $p->provider_type, 'status' => $p->status])
            ->values();

        // Found 19 Oct 2026 during live production testing: an admin logging in landed on
        // this exact same member-facing dashboard with no indication they were an admin and
        // no link anywhere to the real admin panel (/admin/...) -- confirmed by checking
        // AppLayout.vue/Dashboard.vue, neither referenced is_admin at all. The only way in was
        // knowing the raw admin URL by heart. Surfaces a real entry point + live pending-action
        // counts instead, so admin never has to guess which /admin/... address does what.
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

        return Inertia::render('Dashboard', [
            'cards'          => $cards,
            'mlPrediction'   => $mlPrediction,
            'xp'             => $user->consensus_score ?? 0,
            'adminPanel'     => $adminPanel,
            'providerStatus' => $providerStatus,
        ]);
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
