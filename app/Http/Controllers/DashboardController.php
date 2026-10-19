<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $groups = DB::table('groups')
            ->join('group_members', 'groups.id', '=', 'group_members.group_id')
            ->where('group_members.user_id', $user->id)
            ->where('group_members.status', 'active')
            ->select(
                'groups.id',
                'groups.name',
                'groups.status',
                'groups.property_cost',
                'group_members.stake_pct',
                'group_members.anonymous_label'
            )
            ->get();

        $mlPrediction = DB::table('ml_predictions')
            ->where('is_synthetic', true)
            ->orderBy('created_at', 'desc')
            ->first();

        // Found 19 Oct 2026 during live production testing: an admin logging in landed on
        // this exact same member-facing dashboard with no indication they were an admin and
        // no link anywhere to the real admin panel (/admin/...) -- confirmed by checking
        // AppLayout.vue/Dashboard.vue, neither referenced is_admin at all. The only way in was
        // knowing the raw admin URL by heart. Surfaces a real entry point + live pending-action
        // counts instead, so admin never has to guess which /admin/... address does what.
        $adminPanel = null;
        if ($user->is_admin) {
            $adminPanel = [
                'pending_interests'      => DB::table('property_interests')->where('status', 'pending')->count(),
                'groups_needing_permit'  => DB::table('groups')->where('status', 'forming')->where('creation_permitted', false)->count(),
                'pending_listings'       => DB::table('properties')->where('submission_stage', 3)->where('admin_status', 'pending')->count(),
                'pending_visit_requests' => DB::table('property_visit_requests')->where('status', 'pending')->count(),
            ];
        }

        return Inertia::render('Dashboard', [
            'groups'       => $groups,
            'mlPrediction' => $mlPrediction,
            'xp'           => $user->consensus_score ?? 0,
            'adminPanel'   => $adminPanel,
        ]);
    }
}
