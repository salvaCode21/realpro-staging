<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

// Built 15 Oct 2026 per the owner's spec (CLAUDE.md Still Open #15, "Group-added questions"):
// any group member or admin may float a question; the group votes it in stake-weighted, at the
// group's own pinned MAQ threshold (reusing the same pinned value, per the owner's "unless told
// otherwise"); crossing threshold only marks it approved -- admin still manually populates the
// real db_questions/options rows (see AdminController::populateProposal()). Not self-service
// end-to-end, by design.
class QuestionProposalController extends Controller
{
    private function memberOrAbort(string $groupId)
    {
        $user = Auth::user();
        $member = DB::table('group_members')
            ->where('group_id', $groupId)->where('user_id', $user->id)->where('status', 'active')
            ->first();
        if (!$member && !$user->is_admin) abort(403);
        return $member;
    }

    public function index(string $groupId)
    {
        $this->memberOrAbort($groupId);
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', Auth::id())->first();

        $proposals = DB::table('question_proposals')
            ->join('users', 'users.id', '=', 'question_proposals.proposed_by')
            ->where('question_proposals.group_id', $groupId)
            ->orderByDesc('question_proposals.created_at')
            ->select('question_proposals.*', 'users.name as proposed_by_name')
            ->get()
            ->map(function ($p) use ($groupId, $member) {
                $activeMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
                $totalStake = $activeMembers->sum('stake_pct') ?: 1;
                $votes = DB::table('question_proposal_votes')->where('proposal_id', $p->id)->get()->keyBy('member_id');
                $yesStake = $activeMembers->filter(fn($m) => ($votes[$m->id]->vote ?? null) === 'yes')->sum('stake_pct');

                return [
                    'id' => $p->id,
                    'title' => $p->title,
                    'question_text' => $p->question_text,
                    'proposed_by_name' => $p->proposed_by_name,
                    'status' => $p->status,
                    'yes_pct' => round(($yesStake / $totalStake) * 100, 2),
                    'my_vote' => $member ? ($votes[$member->id]->vote ?? null) : null,
                ];
            });

        $group = DB::table('groups')->where('id', $groupId)->first();

        return Inertia::render('Groups/QuestionProposals', [
            'groupId' => $groupId,
            'groupName' => $group->name,
            'threshold' => (float) ($group->pinned_maq_threshold_pct ?? config('consensus.maq_threshold_pct', 75)),
            'proposals' => $proposals,
            'isMember' => (bool) $member,
        ]);
    }

    public function store(Request $request, string $groupId)
    {
        $this->memberOrAbort($groupId);
        $request->validate([
            'title' => 'required|string|max:100',
            'question_text' => 'required|string|max:2000',
        ]);

        DB::table('question_proposals')->insert([
            'id' => Str::uuid()->toString(),
            'group_id' => $groupId,
            'proposed_by' => Auth::id(),
            'title' => $request->title,
            'question_text' => $request->question_text,
            'status' => 'voting',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Question proposal floated.');
    }

    public function vote(Request $request, string $groupId, string $proposalId)
    {
        $member = $this->memberOrAbort($groupId);
        if (!$member) abort(403, 'Only active group members may vote on proposals.');

        $request->validate(['vote' => 'required|in:yes,no']);

        $proposal = DB::table('question_proposals')->where('id', $proposalId)->where('group_id', $groupId)->first();
        if (!$proposal) abort(404);
        if ($proposal->status !== 'voting') abort(422, 'This proposal is no longer open for voting.');

        DB::table('question_proposal_votes')->updateOrInsert(
            ['proposal_id' => $proposalId, 'member_id' => $member->id],
            ['id' => Str::uuid()->toString(), 'vote' => $request->vote, 'updated_at' => now(), 'created_at' => now()]
        );

        $this->evaluateProposal($groupId, $proposalId);

        return back()->with('status', 'Vote recorded.');
    }

    private function evaluateProposal(string $groupId, string $proposalId): void
    {
        $group = DB::table('groups')->where('id', $groupId)->first();
        $threshold = (float) ($group->pinned_maq_threshold_pct ?? config('consensus.maq_threshold_pct', 75));

        $activeMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        $totalStake = $activeMembers->sum('stake_pct') ?: 1;

        $votes = DB::table('question_proposal_votes')->where('proposal_id', $proposalId)->get()->keyBy('member_id');
        $yesStake = $activeMembers->filter(fn($m) => ($votes[$m->id]->vote ?? null) === 'yes')->sum('stake_pct');

        if (($yesStake / $totalStake) * 100 >= $threshold) {
            DB::table('question_proposals')->where('id', $proposalId)->update(['status' => 'approved', 'updated_at' => now()]);
        }
    }
}
