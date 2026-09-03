<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class GroupController extends Controller
{
    public function show($id)
    {
        $user = Auth::user();

        $group = DB::table('groups')->where('id', $id)->first();
        if (!$group) abort(404);

        $member = DB::table('group_members')
            ->where('group_id', $id)
            ->where('user_id', $user->id)
            ->first();
        if (!$member) abort(403);

        $members = DB::table('group_members')
            ->where('group_id', $id)
            ->get()
            ->map(function($m) use ($user, $id) {
                // Check if member has voted in KR1
                $voted = DB::table('votes')
                    ->where('group_id', $id)
                    ->where('member_id', $m->id)
                    ->where('round', 1)
                    ->exists();

                return [
                    'id'          => $m->id,
                    'label'       => $m->anonymous_label,
                    'stake_pct'   => $m->stake_pct,
                    'status'      => $m->status,
                    'is_you'      => $m->user_id === $user->id,
                    'vote_status' => $voted ? 'voted' : 'pending',
                ];
            });

        $propertyLink = DB::table('property_links')
            ->where('group_id', $id)
            ->where('is_selected', true)
            ->first();

        return Inertia::render('GroupHome', [
            'group' => [
                'id'            => $group->id,
                'name'          => $group->name,
                'status'        => $group->status,
                'property_cost' => $group->property_cost,
                'members'       => $members,
                'property_link' => $propertyLink,
            ],
        ]);
    }
}
