<?php

namespace App\Http\Controllers;

use App\Services\ExitTermsResolver;
use App\Traits\BuildsAccordDocumentData;
use App\Traits\RecordsVoteHistory;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

// "Exit Your Investment" -- 26 Oct 2026, THREE corrections made 26 Oct 2026 (all per the
// owner's own direct, final instructions):
//
// (1) Penalty direction -- a DB3 penalty is deducted from the EXITING member's own net
//     proceeds, never added to what the buying group member pays. The buyer always pays the
//     full, normal, agreed/planned disposal value, unchanged. See ExitTermsResolver.
// (2) A real automatic 7-day claim window replaces the earlier admin-only manual-judgment-call
//     mechanism -- see claim_deadline_at / CheckExitClaimWindow.
// (3) THE PENALTY DOESN'T VANISH. Owner's own worked example: property worth 1cr, exiting
//     member holds 50% (agreed value 50L), a 10% DB3 penalty applies. The buyer pays the full
//     50L (unchanged). The exiting member nets 45L. The 5L difference is owed BY the exiting
//     member TO the remaining existing shareholders -- every active member other than the
//     exiting one, as they stood immediately before the exit -- split proportionate to THEIR
//     OWN pre-exit stake_pct. Applies always, regardless of who ends up buying the vacated
//     stake (claim() or autoDistribute()); a remaining shareholder who is ALSO the buyer still
//     collects their own proportionate penalty cut, on top of whatever they pay to buy. This
//     becomes the 4th stage of the existing legal-document system (see
//     BuildsAccordDocumentData/resources/views/pdf/exit-sale-record.blade.php) -- and the
//     "papers of ownership" (the actual group_members stake transfer) are now deferred until
//     every required signer (the exiting member + every buyer_breakdown/penalty_breakdown
//     member) has signed via group_exit_signatures. claim()/autoDistribute() now only
//     DETERMINE these terms; signExitRecord() is what actually executes the transfer, the
//     moment the last required signature lands.
//
// Un-inerts GrowthStory.vue's 7th product card. Deliberately NOT a context-free public
// destination (picker() aside) -- exiting requires knowing which group, so the real per-group
// flow is reached from GroupHome.vue's own "Request to Exit ->" button.
class GroupExitController extends Controller
{
    use BuildsAccordDocumentData, RecordsVoteHistory;

    private function memberOrAbort(string $groupId)
    {
        $user = Auth::user();
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->first();
        if (!$member) abort(403);
        return $member;
    }

    // Same discipline as VoterController::memberOrAdminView() (CLAUDE.md Still Open #31) --
    // admin is never a group_members row, so a strict memberOrAbort() would 403 them out of
    // every group's Exit page. Used only by the read-only show() screen; every action
    // (store/claim/sign) still uses memberOrAbort() unchanged -- admin has no real member seat
    // to exit, claim, or sign a member-to-member stake transfer with.
    private function memberOrAdminView(string $groupId)
    {
        $user = Auth::user();
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->first();
        if ($member) return $member;
        if ($user->is_admin) {
            return (object) ['id' => null, 'anonymous_label' => 'Admin', 'stake_pct' => 0, 'status' => 'active'];
        }
        abort(403);
    }

    // Reads the group's current resolved DB6 (Early Exit Mechanism channel)/DB3 (Distress Exit
    // Mechanism penalty) answers straight from group_consensus --
    // the same authoritative per-question resolution point GenerateAccordCard itself reads
    // from (not accord_records, which may not exist yet if the group hasn't fully closed its
    // stake gap even though its DB terms are already resolved).
    private function resolvedDbOption(string $groupId, string $questionCode): ?string
    {
        $question = DB::table('db_questions')->where('code', $questionCode)->whereNull('group_id')->first();
        if (!$question) return null;

        $consensus = DB::table('group_consensus')
            ->where('group_id', $groupId)
            ->where('question_id', $question->id)
            ->where('status', 'resolved')
            ->first();
        if (!$consensus || !$consensus->majority_option_id) return null;

        $option = DB::table('options')->where('id', $consensus->majority_option_id)->first();
        return $option?->code;
    }

    // Agreed value of the given member's own stake, in INR -- prefers the member's own
    // snapshotted stake_inr (set when they joined, against the property_cost in effect then);
    // falls back to a fresh group.property_cost * stake_pct% computation if stake_inr was
    // never set; returns null (never fabricated) if neither is known. Never read anywhere
    // else in this app as a payment instruction -- see the migration's own doc-comment on why
    // these are informational figures only.
    private function agreedValueInr(object $member, ?object $group): ?float
    {
        if ($member->stake_inr !== null) {
            return (float) $member->stake_inr;
        }
        if ($group && $group->property_cost !== null) {
            return round((float) $group->property_cost * ((float) $member->stake_pct / 100), 2);
        }
        return null;
    }

    // GET /groups/exit/new -- lets the user pick which of their own active group memberships
    // to initiate an exit from.
    public function picker()
    {
        $user = Auth::user();
        $groups = DB::table('group_members')
            ->join('groups', 'groups.id', '=', 'group_members.group_id')
            ->where('group_members.user_id', $user->id)
            ->where('group_members.status', 'active')
            ->select('groups.id', 'groups.name', 'groups.property_city', 'groups.property_type', 'group_members.stake_pct')
            ->orderByDesc('groups.created_at')
            ->get();

        return Inertia::render('Exit/PickGroup', ['groups' => $groups]);
    }

    // GET /groups/{id}/exit
    public function show(string $groupId)
    {
        $member = $this->memberOrAdminView($groupId);
        $group = DB::table('groups')->where('id', $groupId)->first();
        if (!$group) abort(404);

        // 27 Nov 2026 -- was reading 'DB2'. The channel-governing question (DB2's real pre-
        // restoration identity) was restored as DB6; see ExitTermsResolver's own doc-comment.
        $channel = $this->resolvedDbOption($groupId, 'DB6');
        $db3 = $this->resolvedDbOption($groupId, 'DB3');
        $bothResolved = $channel && $db3;

        $terms = $bothResolved ? app(ExitTermsResolver::class)->resolve($channel, $db3) : null;
        $myAgreedValueInr = ($member->id && $bothResolved) ? $this->agreedValueInr($member, $group) : null;
        $mySellerNetInr = ($myAgreedValueInr !== null && $terms && $terms['seller_net_multiplier'] !== null)
            ? round($myAgreedValueInr * $terms['seller_net_multiplier'], 2) : null;

        $myExit = $member->id ? DB::table('group_member_exits')
            ->where('group_id', $groupId)
            ->where('exiting_member_id', $member->id)
            ->whereIn('status', ['open_for_claim', 'pending_signatures', 'unresolved_routed_to_restructure'])
            ->orderByDesc('created_at')
            ->first() : null;

        $claimable = DB::table('group_member_exits')
            ->where('group_id', $groupId)
            ->where('status', 'open_for_claim')
            ->when($member->id, fn ($q) => $q->where('exiting_member_id', '!=', $member->id))
            ->get()
            ->map(function ($e) {
                $exitingMember = DB::table('group_members')->where('id', $e->exiting_member_id)->first();
                return [
                    'id' => $e->id,
                    'exiting_label' => $exitingMember?->anonymous_label,
                    'stake_pct' => $e->stake_pct,
                    'channel_label' => $e->channel_label,
                    'buyer_pays_inr' => $e->buyer_pays_inr,
                    'seller_net_inr' => $e->seller_net_inr,
                    'seller_net_label' => $e->seller_net_label,
                    'claim_deadline_at' => $e->claim_deadline_at,
                    // Display only, not a trigger condition (CheckExitClaimWindow's own job
                    // query does the real timestamp comparison) -- deliberately NOT passing
                    // absolute=true here: per this Carbon version's own semantics (confirmed
                    // live while fixing Check48hrWindow/CheckSelfFormedGroupActionWindow),
                    // now()->diffInDays(other) signed = other - now, which is exactly "days
                    // left" (negative once the deadline has passed, clamped to 0 below).
                    'days_left' => $e->claim_deadline_at
                        ? max(0, (int) round(now()->diffInDays(\Carbon\Carbon::parse($e->claim_deadline_at))))
                        : null,
                ];
            });

        $myExitOut = null;
        if ($myExit) {
            $myExitOut = (array) $myExit;
            $myExitOut['days_left'] = $myExit->claim_deadline_at
                ? max(0, (int) round(now()->diffInDays(\Carbon\Carbon::parse($myExit->claim_deadline_at))))
                : null;
        }

        // Every exit in this group still needing/having had signatures -- not just the
        // viewer's own. A member who is a buyer/penalty-recipient on someone ELSE's exit also
        // needs to see it to sign, and anyone in the group can see the live state.
        $pendingOrDone = DB::table('group_member_exits')
            ->where('group_id', $groupId)
            ->whereIn('status', ['pending_signatures', 'completed'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($e) => $this->exitDocSummary($e, $member->id));

        return Inertia::render('Groups/Exit', [
            'group_id' => $groupId,
            'group_name' => $group->name,
            'my_stake_pct' => $member->stake_pct,
            'channel_resolved' => $channel,
            'db3_resolved' => $db3,
            'both_resolved' => $bothResolved,
            'terms' => $terms,
            'my_agreed_value_inr' => $myAgreedValueInr,
            'my_seller_net_inr' => $mySellerNetInr,
            'my_open_exit' => $myExitOut,
            'claimable_exits' => $claimable,
            'pending_exits' => $pendingOrDone,
            'is_admin' => (bool) Auth::user()->is_admin,
        ]);
    }

    // Shared shaping for the "pending signatures / completed" exit cards shown on the Exit
    // page -- decodes the JSON breakdowns, works out what the CURRENT viewer owes/receives (if
    // anything), and whether they've already signed.
    private function exitDocSummary(object $e, ?string $viewerMemberId): array
    {
        $exitingMember = DB::table('group_members')->where('id', $e->exiting_member_id)->first();
        $buyerBreakdown = $e->buyer_breakdown ? json_decode($e->buyer_breakdown, true) : [];
        $penaltyBreakdown = $e->penalty_breakdown ? json_decode($e->penalty_breakdown, true) : [];
        $signatures = DB::table('group_exit_signatures')->where('exit_id', $e->id)->get();
        $requiredSignerIds = $this->requiredSignerIds($e->exiting_member_id, $buyerBreakdown, $penaltyBreakdown);

        $myBuyerShare = collect($buyerBreakdown)->firstWhere('member_id', $viewerMemberId);
        $myPenaltyShare = collect($penaltyBreakdown)->firstWhere('member_id', $viewerMemberId);
        $amIExiting = $viewerMemberId && $viewerMemberId === $e->exiting_member_id;

        return [
            'id' => $e->id,
            'status' => $e->status,
            'exiting_label' => $exitingMember?->anonymous_label,
            'am_i_exiting' => $amIExiting,
            'stake_pct' => $e->stake_pct,
            'channel_label' => $e->channel_label,
            'agreed_value_inr' => $e->agreed_value_inr,
            'seller_net_inr' => $e->seller_net_inr,
            'penalty_amount_inr' => $e->penalty_amount_inr,
            'buyer_breakdown' => $buyerBreakdown,
            'penalty_breakdown' => $penaltyBreakdown,
            'stake_transferred_at' => $e->stake_transferred_at,
            'pdf_url' => $e->pdf_url,
            'signatures' => $signatures->map(fn ($s) => ['signed_name' => $s->signed_name, 'signed_at' => $s->signed_at]),
            'required_signer_count' => count($requiredSignerIds),
            'signed_count' => $signatures->count(),
            'am_i_required_signer' => $viewerMemberId && in_array($viewerMemberId, $requiredSignerIds, true),
            'have_i_signed' => $viewerMemberId && $signatures->contains('member_id', $viewerMemberId),
            'my_buyer_obligation_inr' => $myBuyerShare['amount_owed_inr'] ?? null,
            'my_penalty_receipt_inr' => $myPenaltyShare['penalty_share_inr'] ?? null,
        ];
    }

    // The exiting member + the union of every buyer_breakdown/penalty_breakdown member_id --
    // every one of these must sign before the transfer executes.
    private function requiredSignerIds(string $exitingMemberId, array $buyerBreakdown, array $penaltyBreakdown): array
    {
        $ids = array_merge(
            [$exitingMemberId],
            array_column($buyerBreakdown, 'member_id'),
            array_column($penaltyBreakdown, 'member_id')
        );
        return array_values(array_unique($ids));
    }

    // An internal claim/distribution took the vacated stake first -- if an outside-buyer
    // relisting was also approved and still sitting open, it's now moot. Deactivate the cloned
    // listing so it stops accepting further interest on a stake that's no longer available.
    private function deactivateRelistingIfAny(object $exit): void
    {
        if ($exit->relisted_property_id) {
            DB::table('properties')->where('id', $exit->relisted_property_id)->update(['is_active' => false, 'updated_at' => now()]);
        }
    }

    // Every ACTIVE member other than the exiting one, as they stand right now (i.e. before any
    // transfer from this exit has touched their stake) -- the shared "remaining existing
    // shareholders" set both the penalty split and the buyer-proportionate split are built
    // from, ordered by join date for deterministic rounding-absorption.
    private function remainingMembers(string $groupId, string $exitingMemberId)
    {
        return DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('status', 'active')
            ->where('id', '!=', $exitingMemberId)
            ->orderBy('joined_at')
            ->get();
    }

    // Splits $penaltyAmountInr proportionately across $remaining by each member's OWN
    // stake_pct as it stands right now (before this exit's transfer) -- the owner's own rule:
    // the penalty split depends only on who held stake before the exit, never on who ends up
    // buying. Last member absorbs rounding drift so the shares sum exactly to the total.
    private function computePenaltyBreakdown($remaining, ?float $penaltyAmountInr): array
    {
        if (!$penaltyAmountInr || $penaltyAmountInr <= 0 || $remaining->isEmpty()) return [];

        $remainingTotal = (float) $remaining->sum('stake_pct');
        $count = $remaining->count();
        $allocated = 0.0;
        $breakdown = [];
        foreach ($remaining as $i => $m) {
            $share = $remainingTotal > 0
                ? $penaltyAmountInr * ((float) $m->stake_pct / $remainingTotal)
                : $penaltyAmountInr / $count;
            $amount = ($i === $count - 1) ? round($penaltyAmountInr - $allocated, 2) : round($share, 2);
            $allocated = round($allocated + $amount, 2);
            $breakdown[] = [
                'member_id' => $m->id,
                'label' => $m->anonymous_label,
                'stake_pct_before_exit' => (float) $m->stake_pct,
                'penalty_share_inr' => $amount,
            ];
        }
        return $breakdown;
    }

    // POST /groups/{id}/exit -- the member initiates exiting their own stake.
    public function store(string $groupId)
    {
        $member = $this->memberOrAbort($groupId);
        if ($member->status !== 'active') abort(422, 'Only an active member can request to exit.');

        $already = DB::table('group_member_exits')
            ->where('group_id', $groupId)
            ->where('exiting_member_id', $member->id)
            ->whereIn('status', ['open_for_claim', 'pending_signatures', 'unresolved_routed_to_restructure'])
            ->exists();
        if ($already) abort(422, 'You already have an exit request in progress for this group.');

        $group = DB::table('groups')->where('id', $groupId)->first();
        $channel = $this->resolvedDbOption($groupId, 'DB6');
        $db3 = $this->resolvedDbOption($groupId, 'DB3');

        $exitId = Str::uuid()->toString();

        if (!$channel || !$db3) {
            // The group never actually agreed a real exit protocol -- no matrix to run.
            // Per the build directive: route the share into the existing Restructure Your
            // Asset flow instead (a fresh listing for this member's own stake fraction,
            // seeking new co-owners), rather than inventing a fallback mechanism of our own.
            DB::table('group_member_exits')->insert([
                'id' => $exitId,
                'group_id' => $groupId,
                'exiting_member_id' => $member->id,
                'exiting_user_id' => $member->user_id,
                'stake_pct' => $member->stake_pct,
                'status' => 'unresolved_routed_to_restructure',
                'resolved_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return redirect()->route('restructure.stage1.show')->with('status',
                "This group never resolved a real DB6/DB3 exit protocol, so there's no agreed channel or price to run. ".
                "Your {$member->stake_pct}% has been routed here -- list it via Restructure Your Asset to find new co-owners."
            );
        }

        $terms = app(ExitTermsResolver::class)->resolve($channel, $db3);
        $agreedValueInr = $this->agreedValueInr($member, $group);
        $buyerPaysInr = $agreedValueInr; // the owner's own correction: always the full agreed value, unchanged
        $sellerNetInr = ($agreedValueInr !== null && $terms['seller_net_multiplier'] !== null)
            ? round($agreedValueInr * $terms['seller_net_multiplier'], 2) : null;
        // Real gap this build closes: the penalty amount itself was never computed/persisted
        // here at all -- only the two end figures (buyer_pays_inr/seller_net_inr) were. The
        // difference between them IS the penalty owed by the exiting member to the remaining
        // shareholders (see computePenaltyBreakdown()) -- must be known before claim()/
        // runDistribution() can split it.
        $penaltyAmountInr = ($agreedValueInr !== null && $sellerNetInr !== null && $sellerNetInr < $agreedValueInr)
            ? round($agreedValueInr - $sellerNetInr, 2) : null;
        $claimDeadline = now()->addDays(7);

        DB::transaction(function () use ($groupId, $member, $terms, $exitId, $agreedValueInr, $buyerPaysInr, $sellerNetInr, $penaltyAmountInr, $claimDeadline) {
            DB::table('group_member_exits')->insert([
                'id' => $exitId,
                'group_id' => $groupId,
                'exiting_member_id' => $member->id,
                'exiting_user_id' => $member->user_id,
                'stake_pct' => $member->stake_pct,
                'channel_option_code' => $terms['channel_option_code'],
                'db3_option_code' => $terms['db3_option_code'],
                'channel_label' => $terms['channel_label'],
                'seller_net_rule' => $terms['seller_net_rule'],
                'seller_net_label' => $terms['seller_net_label'],
                'agreed_value_inr' => $agreedValueInr,
                'buyer_pays_inr' => $buyerPaysInr,
                'seller_net_inr' => $sellerNetInr,
                'penalty_amount_inr' => $penaltyAmountInr,
                'status' => 'open_for_claim',
                'claim_deadline_at' => $claimDeadline,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $valueLine = $agreedValueInr !== null
                ? "Buyer pays: ₹".number_format($buyerPaysInr, 2).". {$member->anonymous_label} nets: ₹".number_format($sellerNetInr, 2)." ({$terms['seller_net_label']})"
                : "{$terms['seller_net_label']} (no agreed property value on file to compute an exact figure).";

            $noticeId = Str::uuid()->toString();
            $body = "{$member->anonymous_label} wants to exit their {$member->stake_pct}% stake. ".
                "Channel: {$terms['channel_label']}. {$valueLine} ".
                "Open to claim for 7 days (until {$claimDeadline->format('d M Y')}) -- reply here, or claim it from the Exit page.";
            DB::table('group_messages')->insert([
                'id' => $noticeId,
                'group_id' => $groupId,
                'sender_user_id' => $member->user_id,
                'sender_role' => 'owner',
                'body' => $body,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('group_member_exits')->where('id', $exitId)->update(['notice_message_id' => $noticeId]);

            $this->recordVoteHistory($groupId, $member->id, null, null, null, 'exit_initiated', (string) $member->stake_pct);
        });

        return back()->with('status', 'Exit requested -- the group has been notified. Open to claim for 7 days.');
    }

    // POST /groups/{id}/exit/{exitId}/claim -- another active member determines they'll buy
    // the vacated stake, at the resolved buyer price (always the full agreed value -- see
    // ExitTermsResolver). Does NOT transfer the stake yet -- see signExitRecord().
    public function claim(string $groupId, string $exitId)
    {
        $claimer = $this->memberOrAbort($groupId);
        $exit = DB::table('group_member_exits')->where('id', $exitId)->where('group_id', $groupId)->first();
        if (!$exit || $exit->status !== 'open_for_claim') abort(422, 'This exit is no longer open to claim.');
        if ($exit->exiting_member_id === $claimer->id) abort(403, "You can't claim your own exit.");
        if ($claimer->status !== 'active') abort(403);

        DB::transaction(function () use ($groupId, $claimer, $exit) {
            $exitingMember = DB::table('group_members')->where('id', $exit->exiting_member_id)->first();
            $remaining = $this->remainingMembers($groupId, $exitingMember->id);

            // Single buyer: the claimer, for the FULL vacated stake.
            $buyerBreakdown = [[
                'member_id' => $claimer->id,
                'label' => $claimer->anonymous_label,
                'portion_of_vacated_stake_pct' => (float) $exit->stake_pct,
                'amount_owed_inr' => $exit->buyer_pays_inr !== null ? (float) $exit->buyer_pays_inr : null,
            ]];
            // Every remaining member (claimer included) gets their own proportionate penalty
            // cut, based on their own pre-exit stake -- independent of who's buying.
            $penaltyBreakdown = $this->computePenaltyBreakdown($remaining, $exit->penalty_amount_inr ?? null);

            DB::table('group_member_exits')->where('id', $exit->id)->update([
                'status' => 'pending_signatures',
                'claimed_by_member_id' => $claimer->id,
                'claimed_at' => now(),
                'buyer_breakdown' => json_encode($buyerBreakdown),
                'penalty_breakdown' => json_encode($penaltyBreakdown),
                'updated_at' => now(),
            ]);

            $this->recordVoteHistory($groupId, $claimer->id, null, null, null, 'exit_claimed', (string) $exit->stake_pct);
            $this->deactivateRelistingIfAny($exit);

            $this->generateExitPdf($groupId, $exit->id);
            $this->postPendingSignaturesNotice($groupId, $exit->id, $exitingMember, $claimer->anonymous_label, $buyerBreakdown, $penaltyBreakdown);
        });

        return back()->with('status', 'You have claimed the exited stake -- signatures are now required before it transfers.');
    }

    // POST /groups/{id}/exit/{exitId}/distribute -- admin-only EARLY trigger. The real,
    // primary mechanism is now CheckExitClaimWindow's own automatic 7-day close (see that
    // job's doc-comment) -- this stays available so admin can still act sooner if they judge
    // nobody will claim, same underlying split either way (see runDistribution()).
    public function distributeProportionately(string $groupId, string $exitId)
    {
        $admin = Auth::user();
        if (!$admin || !$admin->is_admin) abort(403);

        $exit = DB::table('group_member_exits')->where('id', $exitId)->where('group_id', $groupId)->first();
        if (!$exit || $exit->status !== 'open_for_claim') abort(422, 'This exit is not open for distribution.');

        $this->runDistribution($groupId, $exit, false);

        return back()->with('status', 'Terms determined -- split proportionately among remaining members. Signatures are now required before it transfers.');
    }

    // Called by CheckExitClaimWindow once claim_deadline_at has passed with nobody claiming --
    // no admin-auth check here (this IS the automatic path), but re-checks the exit is still
    // genuinely open_for_claim first (it may have been claimed, or already distributed, in the
    // moments before this job ran).
    public function autoDistribute(string $groupId, string $exitId): void
    {
        $exit = DB::table('group_member_exits')->where('id', $exitId)->where('group_id', $groupId)->first();
        if (!$exit || $exit->status !== 'open_for_claim') return;

        $this->runDistribution($groupId, $exit, true);
    }

    // Shared by the admin's early-trigger action and the automatic 7-day job -- DETERMINES
    // (does not yet execute) a proportionate split of the vacated stake among the OTHER
    // currently-active members, by their existing relative stake, AND the same group's
    // proportionate penalty split. The exiting member's own seat is excluded entirely from
    // both splits' base, never counted in either.
    private function runDistribution(string $groupId, object $exit, bool $automatic): void
    {
        DB::transaction(function () use ($groupId, $exit, $automatic) {
            $exitingMember = DB::table('group_members')->where('id', $exit->exiting_member_id)->first();
            $remaining = $this->remainingMembers($groupId, $exitingMember->id);

            if ($remaining->isEmpty()) {
                if (!$automatic) abort(422, 'No other active members to distribute to.');
                return; // automatic path: nothing to do, leave it open rather than abort a queue job
            }

            $remainingTotal = (float) $remaining->sum('stake_pct');
            $vacated = (float) $exit->stake_pct;
            $allocatedPct = 0.0;
            $count = $remaining->count();

            $buyerBreakdown = [];
            foreach ($remaining as $i => $m) {
                $sharePct = $remainingTotal > 0
                    ? $vacated * ((float) $m->stake_pct / $remainingTotal)
                    : $vacated / $count; // every remaining member somehow at 0% -- split evenly rather than divide by zero
                $deltaPct = ($i === $count - 1) ? round($vacated - $allocatedPct, 2) : round($sharePct, 2);
                $allocatedPct = round($allocatedPct + $deltaPct, 2);

                // The INR owed for this member's portion is scaled by the exact same ratio
                // (deltaPct / vacated) used for the % split itself, so the member absorbing
                // rounding drift on the % side absorbs it on the INR side too -- the two never
                // drift apart from independently-rounded figures.
                $amountOwed = ($exit->buyer_pays_inr !== null && $vacated > 0)
                    ? round((float) $exit->buyer_pays_inr * ($deltaPct / $vacated), 2) : null;

                $buyerBreakdown[] = [
                    'member_id' => $m->id,
                    'label' => $m->anonymous_label,
                    'portion_of_vacated_stake_pct' => $deltaPct,
                    'amount_owed_inr' => $amountOwed,
                ];
            }

            // Same remaining set, same pre-exit stake proportions -- every remaining member
            // also gets their own proportionate penalty cut, independent of the buyer split
            // above (the owner's own rule: penalty depends only on who held stake before the
            // exit, never on who's buying).
            $penaltyBreakdown = $this->computePenaltyBreakdown($remaining, $exit->penalty_amount_inr ?? null);

            DB::table('group_member_exits')->where('id', $exit->id)->update([
                'status' => 'pending_signatures',
                'auto_distributed' => $automatic,
                'buyer_breakdown' => json_encode($buyerBreakdown),
                'penalty_breakdown' => json_encode($penaltyBreakdown),
                'updated_at' => now(),
            ]);

            $this->deactivateRelistingIfAny($exit);
            $this->generateExitPdf($groupId, $exit->id);

            $reason = $automatic ? "nobody claimed it within the 7-day claim window" : "admin judged nobody would claim it";
            $this->postPendingSignaturesNotice($groupId, $exit->id, $exitingMember, null, $buyerBreakdown, $penaltyBreakdown, $reason);
        });
    }

    private function postPendingSignaturesNotice(
        string $groupId, string $exitId, object $exitingMember, ?string $claimerLabel,
        array $buyerBreakdown, array $penaltyBreakdown, ?string $reason = null
    ): void {
        $buyerLines = collect($buyerBreakdown)->map(fn ($b) =>
            "{$b['label']} owes ".($b['amount_owed_inr'] !== null ? '₹'.number_format($b['amount_owed_inr'], 2) : 'an amount to be confirmed')." for {$b['portion_of_vacated_stake_pct']}%"
        )->implode('; ');
        $penaltyLines = collect($penaltyBreakdown)->map(fn ($p) =>
            "{$p['label']} receives ".($p['penalty_share_inr'] !== null ? '₹'.number_format($p['penalty_share_inr'], 2) : 'a share to be confirmed')
        )->implode('; ');

        $intro = $claimerLabel
            ? "{$claimerLabel} has claimed {$exitingMember->anonymous_label}'s exited stake."
            : "{$exitingMember->anonymous_label}'s exited stake has been split proportionately among the remaining members".($reason ? " -- {$reason}" : '').".";

        $body = "{$intro} Buyer side: {$buyerLines}."
            .($penaltyLines ? " Penalty owed by {$exitingMember->anonymous_label}: {$penaltyLines}." : '')
            ." The stake transfers only once every required signer has signed the minutes of sale -- see the Exit page.";

        DB::table('group_messages')->insert([
            'id' => Str::uuid()->toString(),
            'group_id' => $groupId,
            'sender_user_id' => $exitingMember->user_id,
            'sender_role' => $claimerLabel ? 'owner' : 'admin',
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // POST /groups/{id}/exit/{exitId}/sign -- the tick + typed-name sign-off, shared by every
    // required signer (the exiting member + every buyer_breakdown/penalty_breakdown member).
    // Executes the actual group_members stake transfer the moment the LAST required signer
    // signs -- never before.
    public function signExitRecord(Request $request, string $groupId, string $exitId)
    {
        $signer = $this->memberOrAbort($groupId);
        $exit = DB::table('group_member_exits')->where('id', $exitId)->where('group_id', $groupId)->first();
        if (!$exit || $exit->status !== 'pending_signatures') abort(422, 'This exit is not awaiting signatures.');

        $buyerBreakdown = $exit->buyer_breakdown ? json_decode($exit->buyer_breakdown, true) : [];
        $penaltyBreakdown = $exit->penalty_breakdown ? json_decode($exit->penalty_breakdown, true) : [];
        $requiredSignerIds = $this->requiredSignerIds($exit->exiting_member_id, $buyerBreakdown, $penaltyBreakdown);
        if (!in_array($signer->id, $requiredSignerIds, true)) {
            abort(403, 'You are not a required signer on this exit.');
        }

        $request->validate(['signed_name' => 'required|string|max:150', 'agreed' => 'required|boolean']);
        if (!$request->boolean('agreed')) abort(422, 'You must tick "I agree" to sign.');

        DB::transaction(function () use ($groupId, $exitId, $signer, $request, $exit, $buyerBreakdown, $penaltyBreakdown, $requiredSignerIds) {
            $existing = DB::table('group_exit_signatures')->where('exit_id', $exitId)->where('member_id', $signer->id)->first();
            $values = ['signed_name' => $request->signed_name, 'agreed' => true, 'signed_at' => now(), 'updated_at' => now()];
            if ($existing) {
                DB::table('group_exit_signatures')->where('id', $existing->id)->update($values);
            } else {
                DB::table('group_exit_signatures')->insert(array_merge($values, [
                    'id' => Str::uuid()->toString(), 'exit_id' => $exitId, 'member_id' => $signer->id, 'created_at' => now(),
                ]));
            }

            // Real gap found and fixed once already in this exact document system (see
            // GroupDocumentController's own doc-comment): a document generated before a member
            // signs would otherwise show a stale sign-off list forever. Regenerate every time.
            $this->generateExitPdf($groupId, $exitId);

            $signedCount = DB::table('group_exit_signatures')->where('exit_id', $exitId)->whereIn('member_id', $requiredSignerIds)->count();
            if ($signedCount < count($requiredSignerIds)) {
                return; // still waiting on someone else -- no transfer yet.
            }

            // Every required signer has now signed -- execute the transfer.
            $exitingMember = DB::table('group_members')->where('id', $exit->exiting_member_id)->first();
            DB::table('group_members')->where('id', $exitingMember->id)->update(['status' => 'exited', 'updated_at' => now()]);
            $this->recordVoteHistory($groupId, $exitingMember->id, null, null, null, 'exit_resolved', 'completed');

            foreach ($buyerBreakdown as $b) {
                $m = DB::table('group_members')->where('id', $b['member_id'])->first();
                if (!$m) continue;
                $newStakePct = round((float) $m->stake_pct + (float) $b['portion_of_vacated_stake_pct'], 2);
                DB::table('group_members')->where('id', $m->id)->update(['stake_pct' => $newStakePct, 'updated_at' => now()]);
                $this->recordVoteHistory($groupId, $m->id, null, null, null, 'stake_change', sprintf('%s -> %s', $m->stake_pct, $newStakePct));
            }
            foreach ($penaltyBreakdown as $p) {
                if (($p['penalty_share_inr'] ?? null) !== null) {
                    $this->recordVoteHistory($groupId, $p['member_id'], null, null, null, 'exit_penalty', (string) $p['penalty_share_inr']);
                }
            }

            DB::table('group_member_exits')->where('id', $exitId)->update([
                'status' => 'completed',
                'stake_transferred_at' => now(),
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);

            $this->generateExitPdf($groupId, $exitId); // one final re-render reflecting "completed"

            $buyerLines = collect($buyerBreakdown)->map(fn ($b) =>
                "{$b['label']} paid ".($b['amount_owed_inr'] !== null ? '₹'.number_format($b['amount_owed_inr'], 2) : 'the agreed amount')." for {$b['portion_of_vacated_stake_pct']}%"
            )->implode('; ');
            $penaltyLines = collect($penaltyBreakdown)->map(fn ($p) =>
                "{$p['label']} received ".($p['penalty_share_inr'] !== null ? '₹'.number_format($p['penalty_share_inr'], 2) : 'their share')
            )->implode('; ');
            DB::table('group_messages')->insert([
                'id' => Str::uuid()->toString(),
                'group_id' => $groupId,
                'sender_user_id' => $exitingMember->user_id,
                'sender_role' => 'admin',
                'body' => "All signatures are in -- {$exitingMember->anonymous_label}'s exit is complete and the stake has transferred. {$buyerLines}."
                    .($penaltyLines ? " {$penaltyLines}." : ''),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('status', 'Signature recorded.');
    }

    // POST /groups/{id}/exit/{exitId}/request-relisting -- "Exit Your Investment has no real
    // third-party/Platform buyer mechanism" -- owner's own build spec, 2 Dec 2026: the exiting
    // member (or admin) asks admin to consider offering the vacated stake to an outside,
    // non-group-member investor rather than only internal claim/distribute. Deliberately a
    // separate request step, not automatic -- "it shall request admin."
    public function requestRelisting(string $groupId, string $exitId)
    {
        $user = Auth::user();
        $isAdmin = (bool) $user->is_admin;
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->first();
        if (!$member && !$isAdmin) abort(403);

        $exit = DB::table('group_member_exits')->where('id', $exitId)->where('group_id', $groupId)->first();
        if (!$exit || $exit->status !== 'open_for_claim') abort(422, 'This exit is not currently open -- nothing to relist.');
        if (!$isAdmin && (!$member || $member->id !== $exit->exiting_member_id)) {
            abort(403, 'Only the exiting member (or admin) may request an outside-buyer relisting.');
        }
        if (in_array($exit->relisting_status, ['requested', 'approved'], true)) {
            abort(422, 'A relisting request is already in progress for this exit.');
        }

        DB::table('group_member_exits')->where('id', $exitId)->update([
            'relisting_status' => 'requested',
            'relisting_requested_by' => $member->id ?? null,
            'relisting_requested_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Admin has been asked to approve offering this stake to an outside buyer.');
    }

    // Called by AdminController::approveRelistingInterest() the moment a brand-new, OUTSIDE
    // (non-group-member) investor's interest is approved on a relisted exit's cloned property
    // listing (see Admin\AdminController::approveExitRelisting()). Mirrors claim() -- a single
    // buyer taking the FULL vacated stake -- but the buyer is a brand-new group_members row
    // (stake_pct starts at 0) since they were never in this group before; signExitRecord()'s
    // own existing update-loop (stake_pct += their portion) then lands them at exactly the
    // vacated % once every required signer has signed -- unmodified, no changes needed there.
    // Also auto-casts the new member's DB/MH/MI votes to the group's own already-resolved
    // terms, fixed, while the 14-day fixed-terms window is still open -- "the seller options/
    // choices become first select... as fixed as filled by Seller." After that window, a late
    // joiner just votes normally like any other late-joining member (item 27, unchanged).
    public function admitRelistingBuyer(string $groupId, string $exitId, string $newUserId): string
    {
        return DB::transaction(function () use ($groupId, $exitId, $newUserId) {
            $exit = DB::table('group_member_exits')->where('id', $exitId)->where('group_id', $groupId)->first();
            if (!$exit || $exit->status !== 'open_for_claim') {
                abort(422, 'This exit is no longer open -- the vacated stake has already been claimed or distributed.');
            }

            $exitingMember = DB::table('group_members')->where('id', $exit->exiting_member_id)->first();
            $remaining = $this->remainingMembers($groupId, $exitingMember->id);
            $maxMembers = config('consensus.max_group_members', 20);

            $existingLabels = DB::table('group_members')->where('group_id', $groupId)->pluck('anonymous_label');
            $nextLabel = null;
            for ($i = 1; $i <= $maxMembers; $i++) {
                if (!$existingLabels->contains("M{$i}")) { $nextLabel = "M{$i}"; break; }
            }

            $newMemberId = Str::uuid()->toString();
            DB::table('group_members')->insert([
                'id' => $newMemberId,
                'group_id' => $groupId,
                'user_id' => $newUserId,
                'stake_pct' => 0, // signExitRecord() adds the vacated % once every signer has signed
                'anonymous_label' => $nextLabel,
                'status' => 'active',
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            // vote_history.response_value is varchar(20) -- keep this short, same discipline
            // already applied elsewhere in this app (e.g. the 'maq_consent' tag shortened for
            // the same reason). '0' is accurate: the real % lands only once signExitRecord()
            // executes the transfer, logged there via its own 'stake_change' entry.
            $this->recordVoteHistory($groupId, $newMemberId, null, null, null, 'stake_initial', '0');

            if ($exit->fixed_terms_deadline_at && now()->lte(\Carbon\Carbon::parse($exit->fixed_terms_deadline_at))) {
                $resolved = DB::table('group_consensus')
                    ->where('group_id', $groupId)
                    ->where('status', 'resolved')
                    ->whereNotNull('majority_option_id')
                    ->get(['question_id', 'majority_option_id']);
                foreach ($resolved as $r) {
                    DB::table('votes')->insert([
                        'id' => Str::uuid()->toString(),
                        'group_id' => $groupId,
                        'member_id' => $newMemberId,
                        'question_id' => $r->question_id,
                        'option_id' => $r->majority_option_id,
                        'round' => 1,
                        'concern_text' => 'Auto-accepted as fixed terms -- exit relisting (outside-buyer fast-track, 14-day window).',
                        'is_current' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                $this->recordVoteHistory($groupId, $newMemberId, null, null, null, 'exit_fixed_terms', (string) $resolved->count());
            }

            $buyerBreakdown = [[
                'member_id' => $newMemberId,
                'label' => $nextLabel,
                'portion_of_vacated_stake_pct' => (float) $exit->stake_pct,
                'amount_owed_inr' => $exit->buyer_pays_inr !== null ? (float) $exit->buyer_pays_inr : null,
            ]];
            $penaltyBreakdown = $this->computePenaltyBreakdown($remaining, $exit->penalty_amount_inr ?? null);

            DB::table('group_member_exits')->where('id', $exit->id)->update([
                'status' => 'pending_signatures',
                'claimed_by_member_id' => $newMemberId,
                'claimed_at' => now(),
                'buyer_breakdown' => json_encode($buyerBreakdown),
                'penalty_breakdown' => json_encode($penaltyBreakdown),
                'updated_at' => now(),
            ]);

            $this->deactivateRelistingIfAny($exit);
            $this->generateExitPdf($groupId, $exit->id);
            $this->postPendingSignaturesNotice($groupId, $exit->id, $exitingMember, $nextLabel, $buyerBreakdown, $penaltyBreakdown, 'an outside investor took it via the admin-approved relisting');

            return $newMemberId;
        });
    }

    private function generateExitPdf(string $groupId, string $exitId): void
    {
        $exit = DB::table('group_member_exits')->where('id', $exitId)->first();
        $exitingMember = DB::table('group_members')->where('id', $exit->exiting_member_id)->first();
        $exitingUser = DB::table('users')->where('id', $exit->exiting_user_id)->first();

        $data = $this->commonAgreementDetails($groupId);
        $data['exit'] = $exit;
        $data['exitingLabel'] = $exitingMember?->anonymous_label;
        $data['exitingName'] = $exitingUser?->name ?? '-';
        $data['buyerBreakdown'] = $exit->buyer_breakdown ? json_decode($exit->buyer_breakdown, true) : [];
        $data['penaltyBreakdown'] = $exit->penalty_breakdown ? json_decode($exit->penalty_breakdown, true) : [];
        $data['signatures'] = DB::table('group_exit_signatures')->where('exit_id', $exitId)->get();

        $pdf = Pdf::loadView('pdf.exit-sale-record', $data);
        $path = "accord-documents/{$groupId}/exit-{$exitId}.pdf";
        Storage::disk('local')->put($path, $pdf->output());

        DB::table('group_member_exits')->where('id', $exitId)->update([
            'pdf_url' => $this->secureAccordUrl($groupId, "exit-{$exitId}.pdf"),
            'pdf_generated_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
