<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PropertyInterestController extends Controller
{
    public function store(Request $request, string $propertyId)
    {
        $user = Auth::user();

        $property = DB::table('properties')->where('id', $propertyId)->first();
        if (!$property) abort(404);

        $request->validate([
            'requested_stake_pct' => 'required|numeric|min:0.01|max:100',
        ]);

        // One pending/approved interest per user per property -- resubmitting
        // updates the existing request rather than stacking duplicates.
        $existing = DB::table('property_interests')
            ->where('property_id', $propertyId)
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->first();

        // 28 Nov 2026 -- CRITICAL, owner's own production report: "interest submitted. does
        // not allow to edit." Confirmed real: this method's own comment above always claimed
        // resubmitting updates the existing request, but the actual code just rejected any
        // resubmission outright with a validation error -- no edit path ever existed. An
        // ALREADY-APPROVED interest (the member is already seated in a real group) still
        // correctly cannot be changed here; only a still-pending one can.
        if ($existing && $existing->status === 'approved') {
            return back()->withErrors([
                'requested_stake_pct' => 'You are already a member of this property\'s group.',
            ]);
        }

        DB::transaction(function () use ($propertyId, $user, $request, $existing) {
            if ($existing) {
                DB::table('property_interests')->where('id', $existing->id)->update([
                    'requested_stake_pct' => $request->requested_stake_pct,
                    'updated_at'          => now(),
                ]);
                return;
            }

            DB::table('property_interests')->insert([
                'id'                  => Str::uuid()->toString(),
                'property_id'         => $propertyId,
                'user_id'             => $user->id,
                'requested_stake_pct' => $request->requested_stake_pct,
                'status'              => 'pending',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);

            DB::table('properties')->where('id', $propertyId)->increment('interest_count');
        });

        // Fixed 15 Oct 2026 -- redirecting to properties.show unconditionally was fine for
        // Properties/Show.vue's own self-submit, but would have yanked Discover.vue's swipe
        // flow away to a different page mid-session once it started calling this same action.
        // back() correctly returns to whichever screen actually submitted.
        return back()->with('status', $existing ? 'Interest updated — still awaiting admin approval.' : 'Interest submitted — awaiting admin approval.');
    }
}
