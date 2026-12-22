<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\TestimonialController as MemberTestimonials;
use App\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * 22 Dec 2026 -- admin review queue for testimonials members submit from their dashboard.
 * Approve puts it on the front page; reject keeps it off with an optional note the member sees.
 * Permission: manage_content (route names admin.testimonials*).
 */
class TestimonialController extends Controller
{
    public function index(Request $request)
    {
        $filter = in_array($request->query('status'), ['pending', 'approved', 'rejected', 'all']) ? $request->query('status') : 'pending';

        $counts = DB::table('landing_testimonials')->whereNotNull('user_id')
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $q = DB::table('landing_testimonials')
            ->leftJoin('users', 'users.id', '=', 'landing_testimonials.user_id')
            ->leftJoin('users as rv', 'rv.id', '=', 'landing_testimonials.reviewed_by')
            ->whereNotNull('landing_testimonials.user_id');
        if ($filter !== 'all') $q->where('landing_testimonials.status', $filter);

        $rows = $q->orderByRaw("case landing_testimonials.status when 'pending' then 0 else 1 end")
            ->orderByDesc('landing_testimonials.updated_at')
            ->get([
                'landing_testimonials.*', 'users.phone as user_phone', 'users.email as user_email',
                'rv.name as reviewer_admin_name',
            ])
            ->map(fn ($t) => [
                'id' => $t->id, 'name' => $t->reviewer_name, 'location' => $t->reviewer_location,
                'photo_url' => $t->reviewer_photo_url, 'rating' => (int) $t->rating,
                'heading' => $t->heading, 'body_text' => $t->body_text, 'status' => $t->status,
                'live' => $t->status === 'approved' && $t->is_active, 'admin_note' => $t->admin_note,
                'contact' => $t->user_email ?: $t->user_phone,
                'submitted_at' => MemberTestimonials::iso($t->updated_at), 'reviewed_at' => MemberTestimonials::iso($t->reviewed_at),
                'reviewed_by' => $t->reviewer_admin_name,
            ]);

        return Inertia::render('Admin/Testimonials', [
            'testimonials' => $rows,
            'filter'       => $filter,
            'counts'       => [
                'pending'  => (int) ($counts['pending'] ?? 0),
                'approved' => (int) ($counts['approved'] ?? 0),
                'rejected' => (int) ($counts['rejected'] ?? 0),
            ],
        ]);
    }

    public function approve(Request $request, string $id)
    {
        $t = DB::table('landing_testimonials')->where('id', $id)->whereNotNull('user_id')->first();
        if (!$t) abort(404);

        DB::table('landing_testimonials')->where('id', $id)->update([
            'status' => 'approved', 'is_active' => true, 'admin_note' => null,
            // New approvals go to the end of the front-page order; re-approvals keep their spot.
            'sequence' => $t->sequence > 0 ? $t->sequence : ((int) DB::table('landing_testimonials')->max('sequence')) + 1,
            'reviewed_by' => Auth::id(), 'reviewed_at' => now(), 'updated_at' => now(),
        ]);
        AdminAccess::log(Auth::id(), 'testimonial.approve', 'testimonial', $id, ['name' => $t->reviewer_name], $request);

        return back()->with('status', "Approved. {$t->reviewer_name}'s testimonial is now on the website.");
    }

    public function reject(Request $request, string $id)
    {
        $data = $request->validate(['admin_note' => 'nullable|string|max:300']);
        $t = DB::table('landing_testimonials')->where('id', $id)->whereNotNull('user_id')->first();
        if (!$t) abort(404);

        DB::table('landing_testimonials')->where('id', $id)->update([
            'status' => 'rejected', 'is_active' => false, 'admin_note' => $data['admin_note'] ?? null,
            'reviewed_by' => Auth::id(), 'reviewed_at' => now(), 'updated_at' => now(),
        ]);
        AdminAccess::log(Auth::id(), 'testimonial.reject', 'testimonial', $id, ['name' => $t->reviewer_name], $request);

        return back()->with('status', 'Rejected. It will not appear on the website.');
    }

    public function destroy(Request $request, string $id)
    {
        $t = DB::table('landing_testimonials')->where('id', $id)->whereNotNull('user_id')->first();
        if (!$t) abort(404);
        MemberTestimonials::deletePhoto($t->reviewer_photo_url);
        DB::table('landing_testimonials')->where('id', $id)->delete();
        AdminAccess::log(Auth::id(), 'testimonial.delete', 'testimonial', $id, ['name' => $t->reviewer_name], $request);

        return back()->with('status', 'Testimonial deleted.');
    }
}
