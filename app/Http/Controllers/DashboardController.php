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

        return Inertia::render('Dashboard', [
            'groups'       => $groups,
            'mlPrediction' => $mlPrediction,
            'xp'           => $user->consensus_score ?? 0,
        ]);
    }
}
