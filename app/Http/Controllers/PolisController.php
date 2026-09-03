<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PolisController extends Controller
{
    public function show($groupId)
    {
        $user = Auth::user();

        $member = DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $user->id)
            ->first();
        if (!$member) abort(403);

        $group = DB::table('groups')->where('id', $groupId)->first();
        $totalMembers = DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('status', 'active')
            ->count();

        // Get questions with vote distributions
        $questions = DB::table('db_questions')
            ->whereIn('code', ['DB1', 'DB2', 'DB3'])
            ->orderBy('sequence')
            ->get()
            ->map(function($q) use ($groupId, $totalMembers) {

                $options = DB::table('options')
                    ->where('question_id', $q->id)
                    ->orderBy('sequence')
                    ->get();

                $optionVotes = $options->map(function($opt) use ($groupId, $totalMembers) {
                    $count = DB::table('votes')
                        ->where('group_id', $groupId)
                        ->where('option_id', $opt->id)
                        ->where('round', 1)
                        ->where('is_current', true)
                        ->count();

                    return [
                        'code'         => $opt->code,
                        'display_name' => $opt->display_name,
                        'is_anchor'    => (bool)$opt->is_anchor,
                        'count'        => $count,
                        'pct'          => $totalMembers > 0 ? round(($count / $totalMembers) * 100) : 0,
                    ];
                })->filter(fn($o) => $o['count'] > 0 || $o['is_anchor'])->values();

                // Calculate alignment
                $maxCount = $optionVotes->max('count') ?? 0;
                $alignmentPct = $totalMembers > 0 ? round(($maxCount / $totalMembers) * 100) : 0;
                $resolved = $alignmentPct >= $q->consensus_threshold;

                return [
                    'code'          => $q->code,
                    'label'         => $q->label,
                    'optionVotes'   => $optionVotes,
                    'alignmentPct'  => $alignmentPct,
                    'resolved'      => $resolved,
                ];
            });

        // Calculate deviance score
        $totalDeviance = 0;
        $questionCount = 0;
        foreach ($questions as $q) {
            $totalDeviance += (100 - $q['alignmentPct']);
            $questionCount++;
        }
        $deviance = $questionCount > 0 ? round(($totalDeviance / $questionCount) * 0.9) : 0;

        // Get shared values
        $sharedValues = $this->getSharedValues($groupId, $totalMembers);

        return Inertia::render('PolisReveal', [
            'groupId'      => $groupId,
            'deviance'     => $deviance,
            'totalMembers' => $totalMembers,
            'questions'    => $questions,
            'sharedValues' => $sharedValues,
        ]);
    }

    public function markSeen(Request $request, $groupId)
    {
        DB::table('groups')->where('id', $groupId)->update([
            'status'     => 'polis_shown',
            'updated_at' => now(),
        ]);

        return redirect()->route('position.map', $groupId);
    }

    private function getSharedValues($groupId, $totalMembers)
    {
        // Get all voted options for this group
        $votedOptionIds = DB::table('votes')
            ->where('group_id', $groupId)
            ->where('round', 1)
            ->where('is_current', true)
            ->pluck('option_id');

        // Get values mapped to these options
        $valueCounts = DB::table('option_value_map')
            ->join('option_values', 'option_value_map.value_id', '=', 'option_values.id')
            ->whereIn('option_value_map.option_id', $votedOptionIds)
            ->select('option_values.code', 'option_values.name', DB::raw('count(*) as count'))
            ->groupBy('option_values.code', 'option_values.name')
            ->orderByDesc('count')
            ->limit(8)
            ->get()
            ->map(function($v) use ($totalMembers) {
                $strength = $v->count >= $totalMembers ? 'high' : ($v->count >= ceil($totalMembers / 2) ? 'medium' : 'low');
                return [
                    'code'     => $v->code,
                    'name'     => $v->name,
                    'count'    => $v->count,
                    'strength' => $strength,
                ];
            });

        return $valueCounts;
    }
}
