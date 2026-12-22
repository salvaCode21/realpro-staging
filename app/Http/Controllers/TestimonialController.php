<?php

namespace App\Http\Controllers;

use App\Services\DashboardConsensusTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * 22 Dec 2026 -- member side of testimonials. A member writes a review (photo, star rating,
 * heading, text) from the dashboard; it is saved to landing_testimonials as `pending` and stays
 * off the front page until an admin approves it (Admin\TestimonialController). Editing an
 * approved testimonial sends it back for approval. The name shown is always the account name,
 * so nobody can post under someone else's name.
 */
class TestimonialController extends Controller
{
    public const PHOTO_DIR = 'testimonials';

    public function index()
    {
        $user = Auth::user();
        $mine = DB::table('landing_testimonials')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($t) => [
                'id'          => $t->id,
                'photo_url'   => $t->reviewer_photo_url,
                'location'    => $t->reviewer_location,
                'rating'      => (int) $t->rating,
                'heading'     => $t->heading,
                'body_text'   => $t->body_text,
                'status'      => $t->status,
                'live'        => $t->status === 'approved' && $t->is_active,
                'admin_note'  => $t->admin_note,
                'created_at'  => self::iso($t->created_at),
                'reviewed_at' => self::iso($t->reviewed_at),
            ]);

        return Inertia::render('DashboardTestimonial', [
            'testimonials' => $mine,
            'defaults'     => ['name' => $user->name, 'location' => $user->city],
            'tracker'      => (new DashboardConsensusTracker())->tabsFor($user),
        ]);
    }

    private function rules(): array
    {
        return [
            'rating'    => 'required|integer|min:1|max:5',
            'heading'   => 'required|string|max:150',
            'body_text' => 'required|string|min:20|max:2000',
            'location'  => 'nullable|string|max:100',
            'photo'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'remove_photo' => 'nullable|boolean',
        ];
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate($this->rules(), [], ['body_text' => 'review']);

        if (DB::table('landing_testimonials')->where('user_id', $user->id)->where('status', 'pending')->exists()) {
            return back()->withErrors(['heading' => 'You already have a testimonial waiting for approval. Edit that one instead.']);
        }

        DB::table('landing_testimonials')->insert([
            'id'                 => (string) Str::uuid(),
            'user_id'            => $user->id,
            'reviewer_name'      => Str::limit($user->name ?: 'Member', 100, ''),
            'reviewer_location'  => $data['location'] ?? null,
            'reviewer_photo_url' => $request->hasFile('photo') ? $this->savePhoto($request) : null,
            'rating'             => $data['rating'],
            'heading'            => $data['heading'],
            'body_text'          => $data['body_text'],
            'sequence'           => 0,
            'is_active'          => false,
            'status'             => 'pending',
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        return back()->with('status', 'Thank you! Your testimonial has been sent to our team for approval.');
    }

    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        $t = DB::table('landing_testimonials')->where('id', $id)->where('user_id', $user->id)->first();
        if (!$t) abort(404);

        $data = $request->validate($this->rules(), [], ['body_text' => 'review']);

        $photo = $t->reviewer_photo_url;
        if ($request->hasFile('photo')) {
            $this->deletePhoto($photo);
            $photo = $this->savePhoto($request);
        } elseif ($request->boolean('remove_photo')) {
            $this->deletePhoto($photo);
            $photo = null;
        }

        DB::table('landing_testimonials')->where('id', $id)->update([
            'reviewer_name'      => Str::limit($user->name ?: 'Member', 100, ''),
            'reviewer_location'  => $data['location'] ?? null,
            'reviewer_photo_url' => $photo,
            'rating'             => $data['rating'],
            'heading'            => $data['heading'],
            'body_text'          => $data['body_text'],
            'is_active'          => false,
            'status'             => 'pending',
            'admin_note'         => null,
            'updated_at'         => now(),
        ]);

        $msg = $t->status === 'approved'
            ? 'Changes saved. Your testimonial is hidden from the website until our team approves the new version.'
            : 'Changes saved and sent for approval.';
        return back()->with('status', $msg);
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $t = DB::table('landing_testimonials')->where('id', $id)->where('user_id', $user->id)->first();
        if (!$t) abort(404);
        $this->deletePhoto($t->reviewer_photo_url);
        DB::table('landing_testimonials')->where('id', $id)->delete();
        return back()->with('status', 'Testimonial deleted.');
    }

    // Send times with their UTC offset so the browser shows them in the viewer's local time.
    public static function iso($ts): ?string
    {
        return $ts ? \Carbon\Carbon::parse($ts)->toIso8601String() : null;
    }

    private function savePhoto(Request $request): string
    {
        $path = $request->file('photo')->store(self::PHOTO_DIR, 'public');
        return '/storage/' . $path;
    }

    // Only removes files this feature uploaded (under /storage/testimonials/), never a link an
    // admin typed in by hand.
    public static function deletePhoto(?string $url): void
    {
        $prefix = '/storage/' . self::PHOTO_DIR . '/';
        if ($url && str_starts_with($url, $prefix)) {
            Storage::disk('public')->delete(substr($url, strlen('/storage/')));
        }
    }
}
