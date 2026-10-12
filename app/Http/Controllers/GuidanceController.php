<?php

namespace App\Http\Controllers;

use App\Services\GuidanceEngine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

// Pre-choice guidance -- distinct from KR Texts (post-choice, personalised, consensus-
// driven, built via FireGoalEngine/kr_texts). This is what a voter sees BEFORE picking
// an option, and again on revisit, per the project owner's own description: "when he
// hovers over that question before he chooses his response... this guidance even will
// crop up in later stages of review... but with latest voted/opted position."
class GuidanceController extends Controller
{
    public function show(string $groupId, string $questionCode)
    {
        $user = Auth::user();
        $member = DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $user->id)
            ->first();
        if (!$member) abort(403);

        $question = DB::table('db_questions')->where('code', $questionCode)->first();
        if (!$question) abort(404);

        $options = DB::table('options')
            ->where('question_id', $question->id)
            ->orderBy('sequence')
            ->get();

        $engine = new GuidanceEngine();
        $byOption = [];
        foreach ($options as $o) {
            $byOption[] = [
                'code'         => $o->code,
                'display_name' => $o->display_name,
                'is_anchor'    => (bool) $o->is_anchor,
                'domains'      => $engine->getGuidanceForOption($questionCode, $o->code, $member->id, $groupId),
            ];
        }

        return Inertia::render('Groups/Guidance', [
            'groupId'      => $groupId,
            'questionCode' => $questionCode,
            'questionLabel'=> $question->label,
            'questionText' => $question->question_text,
            'options'      => $byOption,
        ]);
    }
}
