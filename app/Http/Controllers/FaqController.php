<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

// Public FAQ system -- built 22 Oct 2026 from the owner's own FAQ_Content.xlsx + written spec
// (see CLAUDE.md). Structure: 6 main fields, each with its own question listing (home questions
// by their own sequence, plus any questions cross-tagged to this field appended at the end);
// a question's content is one or more paragraphs shown one "page" at a time with a
// "...more..." tab, and a "...back to {field}..." tab after the last page. The special main
// field "What is Unique" is also reachable directly from the top-nav "WHAT IS UNIQUE" bar item,
// which the owner's own spec says connects straight to that field's listing, bypassing the
// /faq hub.
class FaqController extends Controller
{
    // Canonical main-field name <-> its public URL slug. Kept as the single source of truth
    // here rather than duplicated in the frontend, since the DB stores the canonical name.
    public const FIELDS = [
        'general' => 'General',
        'property-related' => 'Property Related',
        'finance' => 'Finance',
        'legal' => 'Legal',
        'what-is-unique' => 'What is Unique',
        'miscellaneous' => 'Miscellaneous',
    ];

    public function index()
    {
        $counts = DB::table('faq_questions')
            ->where('is_active', true)
            ->selectRaw('main_field, count(*) as c')
            ->groupBy('main_field')
            ->pluck('c', 'main_field');

        $fields = [];
        foreach (self::FIELDS as $slug => $name) {
            $fields[] = ['slug' => $slug, 'name' => $name, 'count' => (int) ($counts[$name] ?? 0)];
        }

        return Inertia::render('Faq/Index', ['fields' => $fields]);
    }

    // Why-invest card slug <-> display label, for the "back to Why Invest WeGrowTogetherr
    // ({card})" tabs added 23 Oct 2026 (owner's items 4/5) -- shown only when a page is reached
    // via one of Landing.vue's 4 why-invest "Learn More" deep links (?wi=<slug>), never on
    // normal FAQ browsing.
    public const WI_LABELS = [
        'small-to-big' => 'Small to Big',
        'diversification' => 'Diversification',
        'technological-advantage' => 'Technological Advantage',
        'better-exit-strategies' => 'Better Exit Strategies',
    ];

    public function field(\Illuminate\Http\Request $request, string $fieldSlug)
    {
        $fieldName = self::FIELDS[$fieldSlug] ?? null;
        if (!$fieldName) abort(404);

        $wi = $request->query('wi');
        $wiLabel = self::WI_LABELS[$wi] ?? null;

        // The tag that pulls OTHER-field questions into this field's own listing. For every
        // field except "What is Unique" this is just the field's own name. "What is Unique"
        // has no row anywhere tagged literally "What is Unique" -- the source file always uses
        // "Why WeGrowTogetherr" as this field's tag-synonym (also its own home col-B value
        // before normalization), so that's what the append-match uses for this one field. This
        // is also exactly the page the owner's spec says the top-nav "WHAT IS UNIQUE" bar item
        // should land on -- same route, no separate page needed.
        $appendTag = $fieldName === 'What is Unique' ? 'Why WeGrowTogetherr' : $fieldName;

        // Home questions, in their own sequence (null sequence = sort to the end, per the
        // source file's own "leave blank to add at the end" rule).
        $home = DB::table('faq_questions')
            ->where('main_field', $fieldName)
            ->where('is_active', true)
            ->orderByRaw('home_sequence IS NULL, home_sequence asc')
            ->get();

        // Cross-tagged questions that live under a DIFFERENT home field -- appended after the
        // home list, per the owner's own rule that these populate "after questions of that
        // main field already as per Column B... listed in serial".
        $appended = DB::table('faq_questions')
            ->where('main_field', '!=', $fieldName)
            ->where('is_active', true)
            ->whereNotNull('secondary_tags')
            ->get()
            ->filter(fn($q) => in_array($appendTag, json_decode($q->secondary_tags, true) ?? []))
            ->values();

        $toRow = fn($q) => ['id' => $q->id, 'question' => $q->question];

        return Inertia::render('Faq/Field', [
            'fieldSlug' => $fieldSlug,
            'fieldName' => $fieldName,
            'homeQuestions' => $home->map($toRow)->values(),
            'appendedQuestions' => $appended->map($toRow)->values(),
            'wi' => $wi,
            'wiLabel' => $wiLabel,
        ]);
    }

    public function show(\Illuminate\Http\Request $request, string $fieldSlug, string $questionId)
    {
        $fieldName = self::FIELDS[$fieldSlug] ?? null;
        if (!$fieldName) abort(404);

        $page = max(1, (int) $request->query('page', 1));
        $wi = $request->query('wi');
        $wiLabel = self::WI_LABELS[$wi] ?? null;

        $question = DB::table('faq_questions')->where('id', $questionId)->where('is_active', true)->first();
        if (!$question) abort(404);

        $blocks = DB::table('faq_answer_blocks')
            ->where('faq_question_id', $questionId)
            ->orderBy('position')
            ->get();
        $total = $blocks->count();
        $page = max(1, min($page, max(1, $total)));
        $current = $blocks->firstWhere('position', $page);

        // Owner's own landing-page link table, taken completely literally (22 Oct 2026,
        // "Step 3 to 5 to 6 as literally written, do it"): the why-invest "Technological
        // Advantage" card's deep-link into this exact question does NOT follow the normal
        // sequential "...more..." chain -- it specifically jumps Step 3 -> Step 5 -> Step 6,
        // then ends in a "back to home" tab at Step 6 (not the question's real last page,
        // Step 8, and not a "back to field" tab). Scoped to this one question's id only --
        // every other FAQ question keeps the normal sequential pagination.
        $isSevenSteps = str_starts_with(trim($question->question), 'How Does WeGrowTogetherr Work: Seven Steps To Co-Invest');
        $nextPage = $page + 1;
        $isLast = $page >= $total;
        $backTarget = 'field';
        if ($isSevenSteps) {
            if ($page === 3) { $nextPage = 5; $isLast = false; }
            elseif ($page === 5) { $nextPage = 6; $isLast = false; }
            elseif ($page === 6) { $isLast = true; $backTarget = 'home'; }
        }

        return Inertia::render('Faq/Question', [
            'fieldSlug' => $fieldSlug,
            'fieldName' => $fieldName,
            'questionId' => $question->id,
            'question' => $question->question,
            'page' => $page,
            'nextPage' => $nextPage,
            'totalPages' => $total,
            'body' => $current->body ?? '',
            'isLast' => $isLast,
            'backTarget' => $backTarget,
            'wi' => $wi,
            'wiLabel' => $wiLabel,
        ]);
    }
}
