<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

// Built 19 Oct 2026 -- the admin half of the front page's content system. Owner's own
// instruction: every piece of landing-page marketing copy is a real, editable row, each with
// "distinct space/location" so it can be changed independently -- this screen lists every block
// grouped exactly the way the real page is laid out (hero, why-invest cards, the 7-step
// carousel, etc.), plus a separate testimonials manager (a real repeating record, not flat copy).
class LandingContentController extends Controller
{
    private function requireAdmin()
    {
        $user = Auth::user();
        if (!$user || !$user->is_admin) abort(403, 'Admin access required');
        return $user;
    }

    public function index()
    {
        $this->requireAdmin();

        $blocks = DB::table('landing_content_blocks')
            ->orderBy('section')->orderBy('sequence')
            ->get(['id', 'section', 'block_key', 'label', 'value', 'is_active']);

        $sections = [];
        foreach ($blocks as $b) {
            $sections[$b->section][] = $b;
        }

        // Pending / rejected member submissions live on the Testimonials review page instead.
        $testimonials = DB::table('landing_testimonials')
            ->where('status', 'approved')
            ->orderBy('sequence')
            ->get();

        return Inertia::render('Admin/LandingContent', [
            'sections'     => $sections,
            'testimonials' => $testimonials,
        ]);
    }

    // Bulk update -- the edit screen submits every block's current value in one request
    // (same convention as a typical settings-page save, not one request per field).
    public function update(Request $request)
    {
        $this->requireAdmin();

        $request->validate([
            'blocks'           => 'required|array',
            'blocks.*.id'      => 'required|uuid',
            'blocks.*.value'   => 'nullable|string',
            'blocks.*.is_active' => 'required|boolean',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->blocks as $b) {
                DB::table('landing_content_blocks')->where('id', $b['id'])->update([
                    'value'      => $b['value'],
                    'is_active'  => $b['is_active'],
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('status', 'Front page content updated.');
    }

    public function storeTestimonial(Request $request)
    {
        $this->requireAdmin();

        $request->validate([
            'reviewer_name'      => 'required|string|max:100',
            'reviewer_location'  => 'nullable|string|max:100',
            'reviewer_photo_url' => 'nullable|string|max:500',
            'rating'             => 'required|integer|min:1|max:5',
            'heading'            => 'required|string|max:150',
            'body_text'          => 'required|string',
        ]);

        $maxSeq = (int) DB::table('landing_testimonials')->max('sequence');

        DB::table('landing_testimonials')->insert([
            'id'                 => (string) Str::uuid(),
            'reviewer_name'      => $request->reviewer_name,
            'reviewer_location'  => $request->reviewer_location,
            'reviewer_photo_url' => $request->reviewer_photo_url,
            'rating'             => $request->rating,
            'heading'            => $request->heading,
            'body_text'          => $request->body_text,
            'sequence'           => $maxSeq + 1,
            'is_active'          => true,
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        return back()->with('status', 'Testimonial added.');
    }

    public function updateTestimonial(Request $request, $id)
    {
        $this->requireAdmin();

        $request->validate([
            'reviewer_name'      => 'required|string|max:100',
            'reviewer_location'  => 'nullable|string|max:100',
            'reviewer_photo_url' => 'nullable|string|max:500',
            'rating'             => 'required|integer|min:1|max:5',
            'heading'            => 'required|string|max:150',
            'body_text'          => 'required|string',
            'is_active'          => 'required|boolean',
        ]);

        DB::table('landing_testimonials')->where('id', $id)->update([
            'reviewer_name'      => $request->reviewer_name,
            'reviewer_location'  => $request->reviewer_location,
            'reviewer_photo_url' => $request->reviewer_photo_url,
            'rating'             => $request->rating,
            'heading'            => $request->heading,
            'body_text'          => $request->body_text,
            'is_active'          => $request->boolean('is_active'),
            'updated_at'         => now(),
        ]);

        return back()->with('status', 'Testimonial updated.');
    }

    public function destroyTestimonial($id)
    {
        $this->requireAdmin();
        DB::table('landing_testimonials')->where('id', $id)->delete();
        return back()->with('status', 'Testimonial removed.');
    }
}
