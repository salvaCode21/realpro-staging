<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\ConsensusTimelineService;

// 25 Nov 2026 -- the member-early-request half of the owner-agreed deadline chain: "any member
// of group requesting for BATNA trigger... may think of BATNA tab for group" -- same rule
// applied to KR2. Any single active member's request is enough; triggers the exact same code
// the scheduled deadline jobs use (ConsensusTimelineService), so there is only ever one real
// definition of "what triggering KR2/BATNA does."
class ConsensusTimelineController extends Controller
{
    private function activeMemberOrAbort(string $groupId)
    {
        $user = Auth::user();
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->where('status', 'active')->first();
        if (!$member) abort(403);
        return $member;
    }

    public function requestKr2(string $groupId)
    {
        $this->activeMemberOrAbort($groupId);
        $group = DB::table('groups')->where('id', $groupId)->first();
        if (!$group || $group->status !== 'kr2_pending') {
            return back()->withErrors(['kr2' => 'KR2 is not currently pending for this group.']);
        }
        (new ConsensusTimelineService())->triggerKr2($groupId, 'kr2_early_request');
        return back()->with('status', 'KR2 requested — the group has been notified.');
    }

    public function requestBatna(string $groupId)
    {
        $this->activeMemberOrAbort($groupId);
        $group = DB::table('groups')->where('id', $groupId)->first();
        if (!$group || $group->status !== 'batna_pending') {
            return back()->withErrors(['batna' => 'BATNA is not currently pending for this group.']);
        }
        (new ConsensusTimelineService())->triggerBatna($groupId, 'batna_early_request');
        return back()->with('status', 'BATNA requested — the group has been notified.');
    }
}
