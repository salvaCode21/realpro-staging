<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PropertyController extends Controller
{
    public function browse()
    {
        $properties = DB::table('properties')
            ->where('admin_status', 'approved')
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($p) => $this->cardData($p));

        return Inertia::render('Properties/Browse', [
            'properties' => $properties,
        ]);
    }

    public function show($id)
    {
        $property = DB::table('properties')->where('id', $id)->first();
        if (!$property) abort(404);

        return Inertia::render('Properties/Show', [
            'property' => $this->cardData($property, detail: true),
        ]);
    }

    // Built 15 Oct 2026 -- resolves the Discover.vue/Properties duplication (CLAUDE.md Still
    // Open #15): same real data as browse(), same cardData() helper, rendered into the
    // swipe-card page instead of the plain list. Route /discover now points here instead of a
    // bare Inertia::render with no backend at all.
    public function discover()
    {
        $properties = DB::table('properties')
            ->where('admin_status', 'approved')
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($p) => $this->cardData($p));

        return Inertia::render('Discover', [
            'properties' => $properties,
        ]);
    }

    private function cardData($p, bool $detail = false): array
    {
        // Combined interest = still-pending interest expressions + already-
        // approved members' stake, summed across whatever group(s) exist for
        // this property. Can exceed 100% by design (owner, 14 Oct 2026) --
        // many people may be "in consensus" in parallel before it settles.
        $pendingPct = DB::table('property_interests')
            ->where('property_id', $p->id)
            ->where('status', 'pending')
            ->sum('requested_stake_pct');

        $groupIds = DB::table('groups')->where('property_id', $p->id)->pluck('id');

        $memberCount = $groupIds->isEmpty() ? 0 : DB::table('group_members')
            ->whereIn('group_id', $groupIds)
            ->where('status', 'active')
            ->count();

        $approvedPct = $groupIds->isEmpty() ? 0 : DB::table('group_members')
            ->whereIn('group_id', $groupIds)
            ->where('status', 'active')
            ->sum('stake_pct');

        $data = [
            'id'              => $p->id,
            'city'            => $p->city,
            'property_type'   => $p->property_type,
            'property_address'=> $p->property_address,
            'expected_price_lacs' => $p->expected_price_lacs,
            'area_sqft'       => $p->carpet_area_sqft ?? $p->built_up_area_sqft,
            'member_count'    => $memberCount,
            'total_bid_pct'   => round($pendingPct + $approvedPct, 2),
            // Added 15 Oct 2026 for Discover.vue's card display -- short enough to belong in
            // the base (non-detail) set, unlike description/amenities below.
            'gross_yield_pct' => $p->gross_yield_pct,
            'agent_name'      => $p->agent_name,
            'rera_certified'  => (bool) $p->rera_certified,
        ];

        if ($detail) {
            $data = array_merge($data, [
                'bhk_type'           => $p->bhk_type,
                'property_status'    => $p->property_status,
                'monthly_fixed_overheads' => $p->monthly_fixed_overheads,
                'property_condition' => $p->property_condition,
                'property_description' => $p->property_description,
                'amenities' => array_filter([
                    $p->cctv ? 'CCTV' : null,
                    $p->water_supply_24hr ? '24x7 Water' : null,
                    $p->gymnasium ? 'Gym' : null,
                    $p->swimming_pool ? 'Pool' : null,
                    $p->reserved_parking ? 'Reserved Parking' : null,
                ]),
            ]);
        }

        return $data;
    }
}
