<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * 25 Dec 2026 -- KR Texts table editor (replaces the old one-card-per-text list in
 * AdminController::krTexts). One row per question, its options, and the KR response for
 * each GOAL code, all editable in place.
 *
 * What an edit changes, and what it never changes:
 *  - KR response wording: the next message the GOAL engine prepares. Messages already
 *    prepared or sent keep their saved copy (goal_assignments.kr_text_final) -- nothing
 *    here touches goal_assignments.
 *  - Question / option wording: read live by the voting pages, so every group sees it
 *    on their next page load. Votes point at ids, not wording, so no vote changes.
 *  - Anchor option: read live by ConsensusEngineService (options.is_anchor), so it applies
 *    at the next recalculation, including groups mid-vote. Super Admin only.
 *  - Consensus bar: new groups only -- each group already pinned its own copy in
 *    group_question_thresholds at formation. Super Admin only.
 *
 * Every save writes a full snapshot to kr_content_versions (restorable) and an
 * admin_audit_logs entry. Nothing is ever deleted -- only switched inactive.
 */
class KrTextController extends Controller
{
    /** Placeholders the engine fills in (FireGoalEngine / ConsensusTimelineService). */
    public const PLACEHOLDERS = [
        'VOTER_NAME' => 'Member name', 'STAKE_PCT' => 'Member share %', 'STAKE_INR' => 'Member share ₹',
        'PROPERTY_COST' => 'Property cost', 'ANCHOR_OPTION' => 'Anchor option name', 'VOTER_OPTION' => 'Member\'s option name',
        'GROUP_VOTES' => 'Group vote summary', 'GAP_PCT' => 'Gap to anchor %', 'CONSENSUS_PCT' => 'Anchor support %',
        'UPSIDE_INR' => 'Upside ₹', 'COMBINED_STAKE_PCT' => 'Majority share %',
    ];

    /** Sample member values for the live preview. */
    public const SAMPLE = [
        'VOTER_NAME' => 'Asha', 'STAKE_PCT' => '25%', 'STAKE_INR' => '₹21,25,000', 'PROPERTY_COST' => '₹85,00,000',
        'ANCHOR_OPTION' => '[anchor option]', 'VOTER_OPTION' => '[member option]',
        'GROUP_VOTES' => 'M1(40%)→(i)★ | M2(25%)→(ii) | M3(35%)→(i)★', 'GAP_PCT' => '25%', 'CONSENSUS_PCT' => '75%',
        'UPSIDE_INR' => '₹25,50,000', 'COMBINED_STAKE_PCT' => '75%',
    ];

    /** Engine priority order D>E>F>G>C>B>A, plus V (valuation). Labels from the GOAL engine spec. */
    public const GOALS = [
        'A' => 'Move to Anchor', 'B' => 'Advise Inefficiency', 'C' => 'Convergence Needed', 'D' => 'Self-Ownership Query',
        'E' => 'Reinforce At Anchor', 'F' => 'Negative Movement', 'G' => 'Near-Anchor', 'V' => 'Valuation SDCR',
    ];

    public function index(Request $request)
    {
        $questions = DB::table('db_questions as q')->leftJoin('groups as g', 'g.id', '=', 'q.group_id')
            ->orderByRaw("case q.basket when 'DB' then 1 when 'MH' then 2 when 'MI' then 3 when 'VAL' then 4 else 5 end")
            ->orderBy('q.sequence')->orderBy('q.code')
            ->get(['q.id', 'q.code', 'q.label', 'q.question_text', 'q.basket', 'q.sequence', 'q.is_active', 'q.anchor_option_code',
                'q.consensus_threshold', 'q.group_id', 'g.name as group_name', 'q.updated_at']);

        $options = DB::table('options')->orderBy('sequence')->get(['id', 'question_id', 'code', 'display_name', 'description', 'is_anchor', 'sequence', 'updated_at'])->groupBy('question_id');
        $optionVotes = DB::table('votes')->where('is_current', true)->selectRaw('option_id, count(*) n')->groupBy('option_id')->pluck('n', 'option_id');
        $voting = DB::table('group_consensus')->where('status', '!=', 'resolved')->selectRaw('question_id, count(distinct group_id) n')->groupBy('question_id')->pluck('n', 'question_id');

        // Latest version row per entity -> "last edited" (who and when).
        $latest = DB::table('kr_content_versions as v')
            ->whereRaw('v.version = (select max(v2.version) from kr_content_versions v2 where v2.entity_type = v.entity_type and v2.entity_id = v.entity_id)')
            ->leftJoin('users as u', 'u.id', '=', 'v.edited_by')
            ->get(['v.entity_type', 'v.entity_id', 'v.version', 'v.created_at', 'v.edited_by', 'u.name as editor'])
            ->keyBy(fn ($r) => $r->entity_type . ':' . $r->entity_id);

        $stats = $this->textStats();

        $texts = DB::table('kr_texts')->orderBy('goal_code')->get()->map(function ($k) use ($latest, $stats) {
            $l = $latest['kr_text:' . $k->id] ?? null;
            $s = $stats[$k->id] ?? null;
            return [
                'id' => $k->id, 'goal_code' => $k->goal_code, 'question_id' => $k->question_id, 'option_code' => $k->option_code,
                'title' => $k->title, 'template_text' => $k->template_text, 'version' => (int) $k->version, 'is_active' => (bool) $k->is_active,
                'admin_notes' => $k->admin_notes,
                'sent' => (int) ($s->sent ?? 0), 'moved' => (int) ($s->moved ?? 0), 'sent_all' => (int) ($s->sent_all ?? 0),
                'rate' => ($s && $s->sent > 0) ? round($s->moved / $s->sent * 100) : null,
                'edited_at' => $l?->edited_by ? $l->created_at : null, 'edited_by' => $l?->editor,
            ];
        })->values();

        $qRows = $questions->map(function ($q) use ($options, $optionVotes, $voting, $latest) {
            $l = $latest['question:' . $q->id] ?? null;
            $opts = ($options[$q->id] ?? collect())->map(fn ($o) => [
                'id' => $o->id, 'code' => $o->code, 'display_name' => $o->display_name, 'description' => $o->description,
                'is_anchor' => (bool) $o->is_anchor, 'votes' => (int) ($optionVotes[$o->id] ?? 0), 'updated_at' => (string) $o->updated_at,
                'version' => (int) (($latest['option:' . $o->id] ?? null)?->version ?? 1),
            ])->values();
            return [
                'id' => $q->id, 'code' => $q->code, 'label' => $q->label, 'question_text' => $q->question_text, 'basket' => $q->basket,
                'is_active' => (bool) $q->is_active, 'anchor_option_code' => $q->anchor_option_code,
                'threshold' => (float) $q->consensus_threshold, 'group_name' => $q->group_name,
                'voting_groups' => (int) ($voting[$q->id] ?? 0), 'options' => $opts,
                'version' => (int) ($l?->version ?? 1), 'updated_at' => (string) $q->updated_at,
                'edited_at' => $l?->edited_by ? $l->created_at : null, 'edited_by' => $l?->editor,
            ];
        })->values();

        return Inertia::render('Admin/KrTexts', [
            'questions' => $qRows,
            'texts' => $texts,
            'goals' => self::GOALS,
            'placeholders' => self::PLACEHOLDERS,
            'sample' => self::SAMPLE,
            'canRules' => (bool) AdminAccess::forUser($request->user())['super'],
        ]);
    }

    /**
     * Sent / moved per KR text, counted for the CURRENT version only (assignments prepared
     * since that version was saved), so a rewrite starts with a clean move rate. sent_all
     * is the all-time count across every version.
     */
    private function textStats()
    {
        return collect(DB::select("
            select k.id,
                   count(ga.id) filter (where ga.created_at >= coalesce(v.created_at, '1970-01-01')) as sent,
                   count(ga.id) filter (where ga.created_at >= coalesce(v.created_at, '1970-01-01') and ga.voter_moved_after) as moved,
                   count(ga.id) as sent_all
            from kr_texts k
            left join kr_content_versions v on v.entity_type = 'kr_text' and v.entity_id = k.id and v.version = k.version
            left join goal_assignments ga on ga.kr_text_id = k.id
            group by k.id, v.created_at"))->keyBy('id');
    }

    /** Create a missing response, or save a new version of an existing one. */
    public function saveText(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|uuid',
            'question_id' => 'required_without:id|nullable|uuid',
            'goal_code' => 'required_without:id|nullable|string|in:' . implode(',', array_keys(self::GOALS)),
            'option_code' => 'nullable|string|max:5',
            'title' => 'required|string|max:100',
            'template_text' => 'required|string|max:5000',
            'note' => 'nullable|string|max:300',
            'base_version' => 'nullable|integer',
            'force' => 'boolean',
        ], ['template_text.required' => 'The message cannot be empty.']);

        if ($bad = $this->badPlaceholders($data['template_text'])) {
            return response()->json(['message' => 'Unknown placeholder: ' . implode(', ', $bad) . '. Use the buttons to insert a placeholder.', 'errors' => ['template_text' => ['Unknown placeholder: ' . implode(', ', $bad)]]], 422);
        }

        $user = $request->user();

        if (empty($data['id'])) {
            $q = DB::table('db_questions')->where('id', $data['question_id'])->first();
            abort_unless($q, 404);
            $opt = ($data['option_code'] ?? null) ?: null;
            if ($opt && !DB::table('options')->where('question_id', $q->id)->where('code', $opt)->exists()) {
                return response()->json(['message' => "Option ($opt) does not exist on {$q->code}."], 422);
            }
            $dupe = DB::table('kr_texts')->where('question_id', $q->id)->where('goal_code', $data['goal_code'])
                ->when($opt, fn ($w) => $w->where('option_code', $opt), fn ($w) => $w->whereNull('option_code'))->first();
            if ($dupe) {
                return response()->json(['message' => "A GOAL-{$data['goal_code']} response already exists for {$q->code}" . ($opt ? " option ($opt)" : '') . '. Edit that one instead.', 'existing_id' => $dupe->id], 409);
            }
            $id = Str::uuid()->toString();
            DB::transaction(function () use ($id, $q, $data, $opt, $user) {
                DB::table('kr_texts')->insert([
                    'id' => $id, 'goal_code' => $data['goal_code'], 'question_id' => $q->id, 'option_code' => $opt,
                    'title' => $data['title'], 'template_text' => $data['template_text'], 'version' => 1, 'is_active' => true,
                    'send_count' => 0, 'move_count' => 0, 'updated_by' => $user->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $this->snapshot('kr_text', $id, 1, ['title' => $data['title'], 'template_text' => $data['template_text'], 'is_active' => true], $data['note'] ?? 'Created', $user->id);
            });
            AdminAccess::log($user->id, 'kr.text.create', 'kr_text', $id, ['question' => $q->code, 'goal' => $data['goal_code'], 'option' => $opt], $request);
            return response()->json(['ok' => true, 'message' => "Added GOAL-{$data['goal_code']} response for {$q->code}.", 'text' => $this->textRow($id)]);
        }

        $k = DB::table('kr_texts')->where('id', $data['id'])->first();
        abort_unless($k, 404);

        // Someone else saved in the meantime -> show both, let the admin choose.
        if (isset($data['base_version']) && (int) $data['base_version'] !== (int) $k->version && empty($data['force'])) {
            return response()->json(['message' => 'Another admin saved this response while you were editing.', 'conflict' => $this->textRow($k->id)], 409);
        }
        if ($k->title === $data['title'] && $k->template_text === $data['template_text']) {
            return response()->json(['ok' => true, 'message' => 'No changes to save.', 'text' => $this->textRow($k->id)]);
        }

        $v = (int) $k->version + 1;
        DB::transaction(function () use ($k, $data, $v, $user) {
            DB::table('kr_texts')->where('id', $k->id)->update(['title' => $data['title'], 'template_text' => $data['template_text'], 'version' => $v, 'updated_by' => $user->id, 'updated_at' => now()]);
            $this->snapshot('kr_text', $k->id, $v, ['title' => $data['title'], 'template_text' => $data['template_text'], 'is_active' => (bool) $k->is_active], $data['note'] ?? null, $user->id);
        });
        $code = DB::table('db_questions')->where('id', $k->question_id)->value('code');
        AdminAccess::log($user->id, 'kr.text.update', 'kr_text', $k->id, ['summary' => "Edited GOAL-{$k->goal_code} response for {$code} (version {$v})", 'note' => $data['note'] ?? null], $request);
        return response()->json(['ok' => true, 'message' => "Saved, version {$v}.", 'text' => $this->textRow($k->id)]);
    }

    public function toggleText(Request $request, string $id)
    {
        $k = DB::table('kr_texts')->where('id', $id)->first();
        abort_unless($k, 404);
        $active = !$k->is_active;
        $v = (int) $k->version + 1;
        DB::transaction(function () use ($k, $active, $v, $request) {
            DB::table('kr_texts')->where('id', $k->id)->update(['is_active' => $active, 'version' => $v, 'updated_by' => $request->user()->id, 'updated_at' => now()]);
            $this->snapshot('kr_text', $k->id, $v, ['title' => $k->title, 'template_text' => $k->template_text, 'is_active' => $active], $active ? 'Switched active' : 'Switched inactive', $request->user()->id);
        });
        AdminAccess::log($request->user()->id, $active ? 'kr.text.activate' : 'kr.text.deactivate', 'kr_text', $k->id, ['goal' => $k->goal_code], $request);
        return response()->json(['ok' => true, 'message' => $active ? 'Response is active again.' : 'Response switched off. The engine will skip it.', 'text' => $this->textRow($k->id)]);
    }

    /** Question wording (content admins) + anchor / bar (Super Admin only). */
    public function saveQuestion(Request $request, string $id)
    {
        $q = DB::table('db_questions')->where('id', $id)->first();
        abort_unless($q, 404);
        $data = $request->validate([
            'label' => 'required|string|max:100',
            'question_text' => 'required|string|max:2000',
            'anchor_option_code' => 'nullable|string|max:5',
            'threshold' => 'nullable|numeric|min:50|max:100',
            'note' => 'nullable|string|max:300',
            'base_updated_at' => 'nullable|string',
            'force' => 'boolean',
        ]);
        $super = (bool) AdminAccess::forUser($request->user())['super'];
        $anchor = $data['anchor_option_code'] ?? $q->anchor_option_code;
        $threshold = isset($data['threshold']) ? round((float) $data['threshold'], 2) : (float) $q->consensus_threshold;
        $rulesChanged = $anchor !== $q->anchor_option_code || abs($threshold - (float) $q->consensus_threshold) > 0.001;

        if ($rulesChanged && !$super) {
            return response()->json(['message' => 'Only a Super Admin can change the anchor option or the consensus bar.'], 403);
        }
        if ($rulesChanged && !DB::table('options')->where('question_id', $q->id)->where('code', $anchor)->exists()) {
            return response()->json(['message' => "Option ($anchor) does not exist on {$q->code}."], 422);
        }
        if (!empty($data['base_updated_at']) && $data['base_updated_at'] !== (string) $q->updated_at && empty($data['force'])) {
            return response()->json(['message' => 'Another admin saved this question while you were editing.', 'conflict' => ['label' => $q->label, 'question_text' => $q->question_text]], 409);
        }
        if (!$rulesChanged && $q->label === $data['label'] && $q->question_text === $data['question_text']) {
            return response()->json(['ok' => true, 'message' => 'No changes to save.']);
        }

        $v = $this->nextVersion('question', $q->id);
        DB::transaction(function () use ($q, $data, $anchor, $threshold, $v, $request) {
            DB::table('db_questions')->where('id', $q->id)->update([
                'label' => $data['label'], 'question_text' => $data['question_text'],
                'anchor_option_code' => $anchor, 'consensus_threshold' => $threshold, 'updated_at' => now(),
            ]);
            if ($anchor !== $q->anchor_option_code) {
                // Keep both anchor markers in step -- the engine reads options.is_anchor.
                DB::table('options')->where('question_id', $q->id)->update(['is_anchor' => false]);
                // updated_at left alone: an anchor change is not a wording edit, so it must not
                // trip the option's "someone else edited" check.
                DB::table('options')->where('question_id', $q->id)->where('code', $anchor)->update(['is_anchor' => true]);
            }
            $this->snapshot('question', $q->id, $v, ['label' => $data['label'], 'question_text' => $data['question_text'], 'anchor_option_code' => $anchor,
                'consensus_threshold' => $threshold, 'is_active' => (bool) $q->is_active], $data['note'] ?? null, $request->user()->id);
        });
        AdminAccess::log($request->user()->id, 'kr.question.update', 'question', $q->id, array_filter([
            'summary' => "Edited {$q->code} (version {$v})",
            'anchor' => $anchor !== $q->anchor_option_code ? "{$q->anchor_option_code} -> {$anchor}" : null,
            'threshold' => abs($threshold - (float) $q->consensus_threshold) > 0.001 ? "{$q->consensus_threshold} -> {$threshold}" : null,
            'note' => $data['note'] ?? null,
        ]), $request);
        return response()->json(['ok' => true, 'message' => "Saved {$q->code}, version {$v}."]);
    }

    public function toggleQuestion(Request $request, string $id)
    {
        $q = DB::table('db_questions')->where('id', $id)->first();
        abort_unless($q, 404);
        $active = !$q->is_active;
        $v = $this->nextVersion('question', $q->id);
        DB::transaction(function () use ($q, $active, $v, $request) {
            DB::table('db_questions')->where('id', $q->id)->update(['is_active' => $active, 'updated_at' => now()]);
            $this->snapshot('question', $q->id, $v, ['label' => $q->label, 'question_text' => $q->question_text, 'anchor_option_code' => $q->anchor_option_code,
                'consensus_threshold' => (float) $q->consensus_threshold, 'is_active' => $active], $active ? 'Switched active' : 'Switched inactive', $request->user()->id);
        });
        AdminAccess::log($request->user()->id, $active ? 'kr.question.activate' : 'kr.question.deactivate', 'question', $q->id, ['code' => $q->code], $request);
        return response()->json(['ok' => true, 'message' => $active ? "{$q->code} is active again." : "{$q->code} switched off. New groups will not get it."]);
    }

    public function saveOption(Request $request, string $id)
    {
        $o = DB::table('options')->where('id', $id)->first();
        abort_unless($o, 404);
        $data = $request->validate([
            'display_name' => 'required|string|max:100',
            'description' => 'required|string|max:2000',
            'note' => 'nullable|string|max:300',
            'base_updated_at' => 'nullable|string',
            'force' => 'boolean',
        ]);
        if (!empty($data['base_updated_at']) && $data['base_updated_at'] !== (string) $o->updated_at && empty($data['force'])) {
            return response()->json(['message' => 'Another admin saved this option while you were editing.', 'conflict' => ['display_name' => $o->display_name, 'description' => $o->description]], 409);
        }
        if ($o->display_name === $data['display_name'] && $o->description === $data['description']) {
            return response()->json(['ok' => true, 'message' => 'No changes to save.']);
        }
        $v = $this->nextVersion('option', $o->id);
        DB::transaction(function () use ($o, $data, $v, $request) {
            DB::table('options')->where('id', $o->id)->update(['display_name' => $data['display_name'], 'description' => $data['description'], 'updated_at' => now()]);
            $this->snapshot('option', $o->id, $v, ['display_name' => $data['display_name'], 'description' => $data['description']], $data['note'] ?? null, $request->user()->id);
        });
        $code = DB::table('db_questions')->where('id', $o->question_id)->value('code');
        AdminAccess::log($request->user()->id, 'kr.option.update', 'option', $o->id, ['summary' => "Edited {$code} option ({$o->code}) (version {$v})"], $request);
        return response()->json(['ok' => true, 'message' => "Saved option ({$o->code}), version {$v}."]);
    }

    public function history(string $type, string $id)
    {
        abort_unless(in_array($type, ['kr_text', 'question', 'option'], true), 404);
        $rows = DB::table('kr_content_versions as v')->leftJoin('users as u', 'u.id', '=', 'v.edited_by')
            ->where('v.entity_type', $type)->where('v.entity_id', $id)->orderByDesc('v.version')
            ->get(['v.id', 'v.version', 'v.data', 'v.note', 'v.created_at', 'u.name as editor'])
            ->map(fn ($r) => ['id' => $r->id, 'version' => (int) $r->version, 'data' => json_decode($r->data, true), 'note' => $r->note,
                'created_at' => $r->created_at, 'editor' => $r->editor]);
        return response()->json(['versions' => $rows]);
    }

    /** Bring an old version back as a NEW version (history is never rewritten). */
    public function restore(Request $request, string $versionId)
    {
        $ver = DB::table('kr_content_versions')->where('id', $versionId)->first();
        abort_unless($ver, 404);
        $d = json_decode($ver->data, true);
        $note = "Restored from version {$ver->version}";

        if ($ver->entity_type === 'kr_text') {
            $k = DB::table('kr_texts')->where('id', $ver->entity_id)->first();
            abort_unless($k, 404);
            $v = (int) $k->version + 1;
            DB::transaction(function () use ($k, $d, $v, $note, $request) {
                DB::table('kr_texts')->where('id', $k->id)->update(['title' => $d['title'], 'template_text' => $d['template_text'], 'is_active' => $d['is_active'] ?? true, 'version' => $v, 'updated_by' => $request->user()->id, 'updated_at' => now()]);
                $this->snapshot('kr_text', $k->id, $v, ['title' => $d['title'], 'template_text' => $d['template_text'], 'is_active' => $d['is_active'] ?? true], $note, $request->user()->id);
            });
            AdminAccess::log($request->user()->id, 'kr.text.restore', 'kr_text', $k->id, ['from' => $ver->version, 'to' => $v], $request);
            return response()->json(['ok' => true, 'message' => "$note, saved as version $v.", 'text' => $this->textRow($k->id)]);
        }

        if ($ver->entity_type === 'question') {
            $q = DB::table('db_questions')->where('id', $ver->entity_id)->first();
            abort_unless($q, 404);
            $request->merge(['label' => $d['label'], 'question_text' => $d['question_text'], 'anchor_option_code' => $d['anchor_option_code'] ?? null,
                'threshold' => $d['consensus_threshold'] ?? null, 'note' => $note, 'force' => true]);
            return $this->saveQuestion($request, $q->id);
        }

        $request->merge(['display_name' => $d['display_name'], 'description' => $d['description'], 'note' => $note, 'force' => true]);
        return $this->saveOption($request, $ver->entity_id);
    }

    // ---------------------------------------------------------------- helpers

    private function badPlaceholders(string $text): array
    {
        preg_match_all('/\[([^\[\]\n]{1,40})\]/', $text, $m);
        return collect($m[1])->filter(fn ($p) => preg_match('/^[A-Z_ ]+$/', $p) && !isset(self::PLACEHOLDERS[$p]))
            ->map(fn ($p) => "[$p]")->unique()->values()->all();
    }

    private function nextVersion(string $type, string $id): int
    {
        return (int) DB::table('kr_content_versions')->where('entity_type', $type)->where('entity_id', $id)->max('version') + 1;
    }

    private function snapshot(string $type, string $id, int $version, array $data, ?string $note, ?string $by): void
    {
        DB::table('kr_content_versions')->insert([
            'id' => Str::uuid()->toString(), 'entity_type' => $type, 'entity_id' => $id, 'version' => $version,
            'data' => json_encode($data), 'note' => $note ?: null, 'edited_by' => $by, 'created_at' => now(),
        ]);
    }

    private function textRow(string $id): array
    {
        $k = DB::table('kr_texts')->where('id', $id)->first();
        $s = $this->textStats()[$id] ?? null;
        $editor = $k->updated_by ? DB::table('users')->where('id', $k->updated_by)->value('name') : null;
        return [
            'id' => $k->id, 'goal_code' => $k->goal_code, 'question_id' => $k->question_id, 'option_code' => $k->option_code,
            'title' => $k->title, 'template_text' => $k->template_text, 'version' => (int) $k->version, 'is_active' => (bool) $k->is_active,
            'admin_notes' => $k->admin_notes,
            'sent' => (int) ($s->sent ?? 0), 'moved' => (int) ($s->moved ?? 0), 'sent_all' => (int) ($s->sent_all ?? 0),
            'rate' => ($s && $s->sent > 0) ? round($s->moved / $s->sent * 100) : null,
            'edited_at' => $k->updated_by ? (string) $k->updated_at : null, 'edited_by' => $editor,
        ];
    }
}
