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
        ]);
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
