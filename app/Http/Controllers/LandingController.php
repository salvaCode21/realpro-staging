<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

// Public front page at "/" -- built 19 Oct 2026 from the owner's own uploaded logo/hero photo
// and the old "RealPra" reference front page (full scroll, 5 screenshots). Property cards below
// are real data (reused the same approved+active query PropertyController::browse() uses); the
// marketing copy sections (Why Invest/Seven Steps/How We're Different) are first-draft text
// only for this review round -- the owner's own instruction ("what text you show in UI are to
// editable at admin end") means this copy moves into a real admin-editable table next, once the
// layout itself is signed off. Not done yet -- see CLAUDE.md.
class LandingController extends Controller
{
    public function index()
    {
        // Built 19 Oct 2026 -- owner's own instruction: every piece of marketing copy on this
        // page is a real, admin-editable row (landing_content_blocks), not hardcoded Vue text.
        // Grouped section -> block_key -> value so the page's script can address e.g.
        // content.hero.headline_main directly.
        $content = [];
        foreach (DB::table('landing_content_blocks')->where('is_active', true)->orderBy('sequence')->get() as $row) {
            $content[$row->section][$row->block_key] = $row->value;
        }

        $testimonials = DB::table('landing_testimonials')
            ->where('is_active', true)
            ->where('status', 'approved') // member submissions show only after admin approval
            ->orderBy('sequence')
            ->get(['id', 'reviewer_name', 'reviewer_location', 'reviewer_photo_url', 'rating', 'heading', 'body_text']);

        $properties = DB::table('properties')
            ->where('admin_status', 'approved')
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
            ->map(fn($p) => [
                'id'              => $p->id,
                'reference_code'  => $p->reference_code,
                'city'            => $p->city,
                'property_type'   => $p->property_type,
                'property_sub_type' => $p->property_sub_type,
                'expected_price_lacs' => $p->expected_price_lacs,
                'admin_rating'    => $p->admin_rating !== null ? (float) $p->admin_rating : null,
                'status_label'    => $this->formatStatusLabel($p),
            ]);

        $cities = DB::table('properties')
            ->where('admin_status', 'approved')
            ->where('is_active', true)
            ->whereNotNull('city')
            ->distinct()
            ->orderBy('city')
            ->limit(8)
            ->pluck('city');

        return Inertia::render('Landing', [
            'properties'   => $properties,
            'cities'       => $cities,
            'content'      => $content,
            'testimonials' => $testimonials,
            // 22 Oct 2026, owner's own landing-page link table: "Technological Advantage"'s
            // Learn More deep-links to a specific step inside the real "Seven Steps To
            // Co-Invest" FAQ question, and "Better Exit Strategies"'s to the real exit-
            // strategies question -- both looked up by their real (seeded) ids here rather
            // than hardcoded in Vue, since faq_questions.id is a generated UUID that would
            // otherwise differ across environments/reseeds.
            'faqLinks' => $this->faqDeepLinks(),
            'featuredVerticals' => $this->featuredVerticals(),
        ]);
    }

    private function faqDeepLinks(): array
    {
        $sevenSteps = DB::table('faq_questions')
            ->where('question', 'How Does WeGrowTogetherr Work: Seven Steps To Co-Invest ')
            ->orWhere('question', 'How Does WeGrowTogetherr Work: Seven Steps To Co-Invest')
            ->first();
        $exitStrategies = DB::table('faq_questions')
            ->where('question', 'What are are the Exit Startegies ?')
            ->first();

        return [
            'technology' => $sevenSteps ? "/faq/general/{$sevenSteps->id}?page=3" : '/faq/general',
            'guarantee'  => $exitStrategies ? "/faq/general/{$exitStrategies->id}" : '/faq/general',
        ];
    }

    // "Featured Properties" restructured 22 Oct 2026 into the owner's own 4-vertical layout
    // (Commercial / Residential / New / Hot Properties), one representative property per
    // column. Reuses the same "voting underway" + stake-weighted logic PropertyController's
    // own `voting_started`/`bid_desc` filter already uses -- duplicated rather than shared,
    // same deliberate decoupling this controller's own file header already documents.
    private function featuredVerticals(): array
    {
        $votingPropertyIds = DB::table('groups')
            ->whereNotIn('status', ['forming', 'active'])
            ->whereNotNull('property_id')
            ->pluck('property_id');

        $withBid = function ($query) {
            return $query->get()->map(function ($p) {
                $pendingPct = DB::table('property_interests')->where('property_id', $p->id)->where('status', 'pending')->sum('requested_stake_pct');
                $groupIds = DB::table('groups')->where('property_id', $p->id)->pluck('id');
                $approvedPct = $groupIds->isEmpty() ? 0 : DB::table('group_members')->whereIn('group_id', $groupIds)->where('status', 'active')->sum('stake_pct');
                return (object) ['property' => $p, 'total_bid_pct' => round($pendingPct + $approvedPct, 2)];
            })->sortByDesc('total_bid_pct')->first();
        };

        $base = fn() => DB::table('properties')->where('admin_status', 'approved')->where('is_active', true);

        $commercial = $withBid($base()->whereIn('id', $votingPropertyIds)->where('property_type', 'commercial'));
        $residential = $withBid($base()->whereIn('id', $votingPropertyIds)->where('property_type', 'residential'));
        $hot = $withBid($base()->whereIn('id', $votingPropertyIds));
        $new = $base()->orderByDesc('created_at')->first();

        $toCard = function ($p) {
            if (!$p) return null;
            return [
                'id' => $p->id, 'city' => $p->city, 'property_type' => $p->property_type,
                'expected_price_lacs' => $p->expected_price_lacs,
                'admin_rating' => $p->admin_rating !== null ? (float) $p->admin_rating : null,
                'status_label' => $this->formatStatusLabel($p),
            ];
        };

        return [
            'commercial' => $toCard($commercial?->property),
            'residential' => $toCard($residential?->property),
            'new' => $toCard($new),
            'hot' => $toCard($hot?->property),
        ];
    }

    // About Us -- built 22 Oct 2026 from the owner's own landing-page link table: two founder
    // blocks (oval photo placeholder, no real photo supplied yet) + a "Want to Connect" contact
    // block, all admin-editable via the same landing_content_blocks row shape as every other
    // section on this page.
    public function aboutUs()
    {
        $content = [];
        foreach (DB::table('landing_content_blocks')->where('section', 'about_us')->where('is_active', true)->orderBy('sequence')->get() as $row) {
            $content[$row->block_key] = $row->value;
        }

        return Inertia::render('AboutUs', ['content' => $content]);
    }

    // "Create Your Growth Story" product chooser -- 25 Oct 2026, replaces the old separate
    // Invest/Sell/Lease top-row tabs. Same admin-editable landing_content_blocks convention as
    // every other section on this page; see the migration for the full seeded copy.
    public function growthStory()
    {
        $content = [];
        foreach (DB::table('landing_content_blocks')->where('section', 'growth_story')->where('is_active', true)->orderBy('sequence')->get() as $row) {
            $content[$row->block_key] = $row->value;
        }

        return Inertia::render('GrowthStory', ['content' => $content]);
    }

    // Same formatting PropertyController::formatStatusLabel() uses -- duplicated here (not
    // shared) since this controller intentionally stays decoupled from the auth-gated
    // PropertyController, and the format is a 2-line match, not worth a shared trait for.
    private function formatStatusLabel($p): string
    {
        $date = $p->possession_date ? date('j.n.y', strtotime($p->possession_date)) : null;
        return match ($p->property_status) {
            'under_construction' => $date ? "U/Cons · Ready by {$date}" : 'Under Construction',
            'possession_taken'   => 'Possession Taken',
            'on_lease'           => 'On Lease',
            'self_use'           => 'Self Use',
            'waiting_for_lease'  => 'Waiting for Lease',
            'launching_soon'     => 'Launching Soon',
            'launching'          => 'Launching',
            default              => $p->property_status ?? '—',
        };
    }
}
