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
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->first();
        // Admin oversight bypass -- see GroupController::show()'s same 19 Oct 2026 fix.
        if (!$member && !$user->is_admin) abort(403);

        $totalMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->count();

        // Group-scoped (14 Oct 2026) — see VoteController::show() for why.
        $questions = DB::table('db_questions')
            ->where('basket', 'DB')
            ->where(function ($q) use ($groupId) {
                $q->whereNull('group_id')->orWhere('group_id', $groupId);
            })
            ->orderBy('sequence')
            ->get()
            ->map(function($q) use ($groupId, $totalMembers) {
                $options = DB::table('options')->where('question_id', $q->id)->orderBy('sequence')->get();
                $optionVotes = $options->map(function($opt) use ($groupId, $totalMembers) {
                    $count = DB::table('votes')->where('group_id', $groupId)->where('option_id', $opt->id)->where('round', 1)->where('is_current', true)->count();
                    return ['code' => $opt->code, 'display_name' => $opt->display_name, 'is_anchor' => (bool)$opt->is_anchor, 'count' => $count, 'pct' => $totalMembers > 0 ? round(($count / $totalMembers) * 100) : 0];
                })->filter(fn($o) => $o['count'] > 0 || $o['is_anchor'])->values();

                $maxCount = $optionVotes->max('count') ?? 0;
                $alignmentPct = $totalMembers > 0 ? round(($maxCount / $totalMembers) * 100) : 0;

                return ['code' => $q->code, 'label' => $q->label, 'optionVotes' => $optionVotes, 'alignmentPct' => $alignmentPct, 'resolved' => $alignmentPct >= $q->consensus_threshold];
            });

        $totalDeviance = 0;
        foreach ($questions as $q) { $totalDeviance += (100 - $q['alignmentPct']); }
        $deviance = count($questions) > 0 ? round(($totalDeviance / count($questions)) * 0.9) : 0;

        return Inertia::render('PolisReveal', [
            'groupId'      => $groupId,
            'deviance'     => $deviance,
            'totalMembers' => $totalMembers,
            'questions'    => $questions,
            'sharedValues' => $this->getSharedValues($groupId, $totalMembers),
        ]);
    }

    public function markSeen(Request $request, $groupId)
    {
        DB::table('groups')->where('id', $groupId)->update(['status' => 'polis_shown', 'updated_at' => now()]);
        return redirect()->route('position.map', $groupId);
    }

    public function showPositionMap($groupId)
    {
        $user = Auth::user();
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->first();
        // Admin oversight bypass -- see GroupController::show()'s same 19 Oct 2026 fix.
        if (!$member && !$user->is_admin) abort(403);

        // Generate positions from votes
        // 26 Nov 2026 -- was hardcoded to codes 'DB1'/'DB2' specifically. Post-24-Nov-
        // restoration, DB1 is "Financial Commitment" and DB2 is "Ownership Structure" --
        // different concepts than whatever this was originally plotting (the axis labels
        // below, "Exit Period Preference"/"Decision Threshold", match neither the old nor
        // the new DB1/DB2 content -- this screen's axis labeling was already disconnected
        // from its own plotted questions before the restoration, confirmed by reading both).
        // Fixed on two fronts: (1) query is now group-scoped + dynamic by sequence, same
        // pattern as show() just above, instead of a hardcoded, now-meaningless code list;
        // (2) axis labels are now built from whichever 2 questions are actually plotted,
        // never a disconnected placeholder string.
        $members = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        $questions = DB::table('db_questions')
            ->where('basket', 'DB')
            ->where(function ($q) use ($groupId) {
                $q->whereNull('group_id')->orWhere('group_id', $groupId);
            })
            ->orderBy('sequence')->limit(2)->get();

        $dots = [];
        $colors = ['#00f5d4', '#00f5d4', '#00f5d4', '#f59e0b', '#7c3aed'];
        $colorIdx = 0;

        foreach ($members as $m) {
            $votes = DB::table('votes')
                ->where('group_id', $groupId)
                ->where('member_id', $m->id)
                ->where('round', 1)
                ->where('is_current', true)
                ->get()
                ->keyBy('question_id');

            $xScore = 50; $yScore = 50;

            if ($questions->count() >= 2) {
                $q1vote = $votes[$questions[0]->id] ?? null;
                $q2vote = $votes[$questions[1]->id] ?? null;

                if ($q1vote) {
                    $opt = DB::table('options')->where('id', $q1vote->option_id)->first();
                    $xScore = $opt ? min(90, max(10, 50 + ($opt->deviance_score * 12))) : 50;
                }
                if ($q2vote) {
                    $opt = DB::table('options')->where('id', $q2vote->option_id)->first();
                    $yScore = $opt ? min(90, max(10, 50 + ($opt->deviance_score * 12))) : 50;
                }
            }

            // Add small random jitter so dots don't overlap
            $xScore += rand(-5, 5);
            $yScore += rand(-5, 5);

            $color = $colors[min($colorIdx, count($colors) - 1)];
            $colorIdx++;

            $dots[] = [
                'label'   => $m->anonymous_label,
                'x'       => $xScore,
                'y'       => 100 - $yScore,
                'color'   => $color,
                'cluster' => $color === '#00f5d4',
                'is_you'  => $m->user_id === $user->id,
            ];
        }

        $axisLabel = function ($question) {
            if (!$question) return ['label' => '', 'high' => '', 'low' => ''];
            $options = DB::table('options')->where('question_id', $question->id)->orderBy('deviance_score')->get();
            return [
                'label' => $question->label,
                'high'  => $options->last()->display_name ?? '',
                'low'   => $options->first()->display_name ?? '',
            ];
        };
        $xAxis = $axisLabel($questions[0] ?? null);
        $yAxis = $axisLabel($questions[1] ?? null);

        return Inertia::render('PositionMap', [
            'groupId'         => $groupId,
            'memberPositions' => $dots,
            'xLabel'          => $xAxis['label'],
            'yLabel'          => $yAxis['label'],
            'xHighLabel'      => $xAxis['high'],
            'xLowLabel'       => $xAxis['low'],
            'yHighLabel'      => $yAxis['high'],
            'yLowLabel'       => $yAxis['low'],
        ]);
    }

    public function markPositionMapSeen(Request $request, $groupId)
    {
        DB::table('groups')->where('id', $groupId)->update(['status' => 'doodle_shown', 'updated_at' => now()]);
        return redirect()->route('window.show', $groupId);
    }

    private function getSharedValues($groupId, $totalMembers)
    {
        $votedOptionIds = DB::table('votes')->where('group_id', $groupId)->where('round', 1)->where('is_current', true)->pluck('option_id');
        return DB::table('option_value_map')
            ->join('option_values', 'option_value_map.value_id', '=', 'option_values.id')
            ->whereIn('option_value_map.option_id', $votedOptionIds)
            ->select('option_values.code', 'option_values.name', DB::raw('count(*) as count'))
            ->groupBy('option_values.code', 'option_values.name')
            ->orderByDesc('count')
            ->limit(8)
            ->get()
            ->map(function($v) use ($totalMembers) {
                return ['code' => $v->code, 'name' => $v->name, 'count' => $v->count, 'strength' => $v->count >= $totalMembers ? 'high' : ($v->count >= ceil($totalMembers / 2) ? 'medium' : 'low')];
            });
    }
}
