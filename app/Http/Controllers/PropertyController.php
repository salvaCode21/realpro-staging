<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PropertyController extends Controller
{
    // Filters added 19 Oct 2026 for the landing page's "Buy a Property"/"Buy and Invest"/
    // Income-Growth-Services boxes, which need to route somewhere real and already-filtered
    // rather than the plain unfiltered list (owner's own link-mapping table, CLAUDE.md item 36).
    // Extended 22 Oct 2026 into the real "sorting properties table" the owner's own screenshot
    // showed (location/property-type/price sidebar filters, a Sort By dropdown, grid/list
    // toggle) -- this is what "View all properties" on the Featured Properties section links
    // to, matching the owner's own reference screenshot rather than the plain unfiltered list
    // this page used to be.
    public function browse(Request $request)
    {
        $query = DB::table('properties')
            ->where('admin_status', 'approved')
            ->where('is_active', true);

        $filter = $request->query('filter');
        $filterLabel = null;

        if ($filter === 'on_lease') {
            // "Properties With Supplementing Income" -- already generating rent.
            $query->where('property_status', 'on_lease');
            $filterLabel = 'Properties With Supplementing Income (On Lease)';
        } elseif ($filter === 'near_possession') {
            // "Properties With Growth Potential" -- possession due within the next year,
            // not yet possessed.
            $query->whereNotNull('possession_date')
                ->where('possession_date', '>=', now())
                ->where('possession_date', '<=', now()->addYear());
            $filterLabel = 'Properties With Growth Potential (Possession Within 1 Year)';
        } elseif ($filter === 'voting_started') {
            // "Featured Properties" -- a real group already exists and has moved past the
            // forming/active stages, i.e. voting/consensus is genuinely underway.
            $propertyIds = DB::table('groups')
                ->whereNotIn('status', ['forming', 'active'])
                ->whereNotNull('property_id')
                ->pluck('property_id');
            $query->whereIn('id', $propertyIds);
            $filterLabel = 'Featured Properties — Voting Underway';
        }

        // Real filter-bar filters matching the owner's own reference screenshot (23 Oct 2026
        // correction) -- Location is a fixed, curated list of this platform's real target
        // markets (not a live distinct-city query, per the owner's own explicit spec), and
        // Property Type's "Others" bucket also folds in the real 'industrial' column value so
        // no listing silently disappears from every checkbox just because it isn't one of the
        // 3 named categories.
        $cities = array_filter((array) $request->query('cities', []));
        if ($cities) $query->whereIn('city', $cities);

        $types = array_filter((array) $request->query('types', []));
        if ($types) {
            $dbTypes = [];
            foreach ($types as $t) {
                if ($t === 'others') { $dbTypes[] = 'others'; $dbTypes[] = 'industrial'; }
                else $dbTypes[] = $t;
            }
            $query->whereIn('property_type', array_unique($dbTypes));
        }

        $priceMin = $request->query('price_min');
        $priceMax = $request->query('price_max');
        if ($priceMin !== null && $priceMin !== '') $query->where('expected_price_lacs', '>=', (float) $priceMin);
        if ($priceMax !== null && $priceMax !== '') $query->where('expected_price_lacs', '<=', (float) $priceMax);

        // "More" dropdown -- added 23 Oct 2026 per the owner's own spec: On Lease / Completion
        // Stage / Completion in 1 Year / Completion > 1 Year. Single-select, independent of the
        // landing page's own `filter` param above (different mechanism, same underlying columns).
        $more = $request->query('more');
        if ($more === 'on_lease') {
            $query->where('property_status', 'on_lease');
        } elseif ($more === 'completion_stage') {
            $query->where('property_status', 'under_construction');
        } elseif ($more === 'completion_lt_1y') {
            $query->whereNotNull('possession_date')
                ->where('possession_date', '>=', now())
                ->where('possession_date', '<=', now()->addYear());
        } elseif ($more === 'completion_gt_1y') {
            $query->whereNotNull('possession_date')->where('possession_date', '>', now()->addYear());
        }

        $properties = $query->orderByDesc('created_at')->get()->map(fn($p) => $this->cardData($p));

        $sort = $request->query('sort');
        if ($sort === 'bid_desc') {
            // Highest participated % first -- the owner's own stated order for this view.
            $properties = $properties->sortByDesc('total_bid_pct')->values();
        } elseif ($sort === 'price') {
            $properties = $properties->sortBy('expected_price_lacs')->values();
        } elseif ($sort === 'rent') {
            $properties = $properties->sortByDesc(fn($p) => $p['lease_rent_per_month'] ?? 0)->values();
        } elseif ($sort === 'lease_period') {
            // "Lease Period Remaining" -- time left until the lease's own end date, soonest-
            // expiring first (a real, meaningful order for a buyer evaluating an already-leased
            // property, unlike an arbitrary id/created_at order).
            $properties = $properties->sortBy(fn($p) => $p['lease_to_date'] ?? '9999-12-31')->values();
        } elseif ($sort === 'leased') {
            // "Leased Property" -- currently-on-lease listings first.
            $properties = $properties->sortByDesc(fn($p) => $p['currently_on_lease'] ? 1 : 0)->values();
        }

        return Inertia::render('Properties/Browse', [
            'properties'  => $properties,
            'filterLabel' => $filterLabel,
            // Fixed, curated list per the owner's own spec (23 Oct 2026) -- these are this
            // platform's real target markets, not a derived distinct-city query, so a city
            // outside this list simply isn't offered as a quick filter (it still shows up
            // under "All Location").
            'allCities'   => ['New Delhi', 'Gurgaon', 'Noida', 'Mumbai'],
            'appliedFilters' => [
                'cities' => array_values($cities), 'types' => array_values($types),
                'price_min' => $priceMin, 'price_max' => $priceMax, 'sort' => $sort, 'more' => $more,
            ],
        ]);
    }

    // Rebuilt 17 Oct 2026 for the full 7-tab Property Detail Page (design mockup at
    // https://claude.ai/artifact/R2VSpNb6Jagc4AkFd67EkA, 5 review rounds -- see CLAUDE.md).
    // Feeds the real header (photo/title/price/info-grid), Summary, Financials, Analysis, Buy
    // Process, Neighbourhood, Loans and Similar Listings tabs from live data.
    public function show($id)
    {
        $property = DB::table('properties')->where('id', $id)->first();
        if (!$property) abort(404);

        $detail = $this->cardData($property, detail: true);
        $detail['buy_process'] = $this->buyProcessStats($property);
        $detail['financials'] = $this->financials($property);
        $detail['neighbourhood'] = DB::table('property_neighbourhood_entries')
            ->where('property_id', $id)->orderBy('category')->orderBy('rank')->get();
        $detail['media'] = DB::table('property_media')
            ->where('property_id', $id)->orderBy('sequence')->get();
        $detail['similar'] = $this->similarListings($property);

        $user = Auth::user();
        $detail['existing_interest'] = $user ? DB::table('property_interests')
            ->where('property_id', $id)
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->first() : null;
        $detail['my_visit_requests'] = $user ? DB::table('property_visit_requests')
            ->where('property_id', $id)
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get() : [];

        return Inertia::render('Properties/Show', [
            'property' => $detail,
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

    // "Plan a Visit" -- built 17 Oct 2026, owner confirmed yes. Member-facing: request a slot,
    // land in the admin/coordinator queue (AdminController::visitRequests()) to confirm or
    // counter-propose. No notification-center subsystem exists in this app (checked by grep)
    // so confirmation is just this row's own status, read back by the member's own page.
    public function requestVisit(Request $request, $id)
    {
        $user = Auth::user();
        $property = DB::table('properties')->where('id', $id)->first();
        if (!$property) abort(404);

        $request->validate([
            'visitor_name'       => 'required|string|max:100',
            'visitor_phone'      => 'required|string|max:15',
            'requested_date'     => 'required|date|after_or_equal:today',
            'requested_time_slot'=> 'required|string|max:30',
            'note'               => 'nullable|string|max:500',
        ]);

        DB::table('property_visit_requests')->insert([
            'id'                   => Str::uuid()->toString(),
            'property_id'          => $id,
            'user_id'              => $user->id,
            'visitor_name'         => $request->visitor_name,
            'visitor_phone'        => $request->visitor_phone,
            'requested_date'       => $request->requested_date,
            'requested_time_slot'  => $request->requested_time_slot,
            'note'                 => $request->note,
            'status'               => 'pending',
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        return back()->with('status', 'Visit request submitted — the team will confirm your slot shortly.');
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
            // 3-stage legal document system, 18 Oct 2026 -- the new human-readable reference
            // code shown on the property page and on every generated legal document.
            'reference_code'  => $p->reference_code,
            'city'            => $p->city,
            'property_type'   => $p->property_type,
            'property_sub_type' => $p->property_sub_type,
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
            // REAL -- owner's 17 Oct 2026 rating model: an admin-entered data point on the
            // property row itself, not a crowd-sourced review table.
            'admin_rating'    => $p->admin_rating !== null ? (float) $p->admin_rating : null,
            'status_label'    => $this->formatStatusLabel($p),
            // Added 22 Oct 2026 for the real sorting properties page (Sort By: Leased
            // Property/Lease Period Remaining/Rent) -- short, real columns, belong in the base
            // set same as gross_yield_pct above.
            'lease_rent_per_month' => $p->lease_rent_per_month,
            'lease_to_date'   => $p->lease_to_date,
            'currently_on_lease' => (bool) $p->currently_on_lease,
        ];

        if ($detail) {
            $data = array_merge($data, [
                'bhk_type'           => $p->bhk_type,
                'property_use'       => $p->property_use,
                'year_built'         => $p->year_built,
                'property_status'    => $p->property_status,
                'possession_date'    => $p->possession_date,
                'monthly_fixed_overheads' => $p->monthly_fixed_overheads,
                'property_condition' => $p->property_condition,
                'property_description' => $p->property_description,
                'description_superiority' => $p->description_superiority,
                'distance_from_main_road_km' => $p->distance_from_main_road_km,
                'on_road'            => $p->on_road,
                'vastu_amenable'     => $p->vastu_amenable,
                'total_chips'        => $p->total_chips,
                'single_chip_value'  => $p->single_chip_value,
                'min_buyers'         => $p->min_buyers,
                'max_buyers'         => $p->max_buyers,
                // array_values() re-indexes after array_filter() -- without it, a gapped PHP
                // array (e.g. keys 0,2,4) json_encodes as an object, not an array, and the
                // Vue template's v-for silently renders nothing. Real bug caught by live
                // screenshot verification (18 Oct 2026): CCTV/Gym/etc. were all seeded true but
                // showed "None listed" until this fix.
                'amenities' => array_values(array_filter([
                    $p->cctv ? 'CCTV' : null,
                    $p->water_supply_24hr ? '24x7 Water' : null,
                    $p->gymnasium ? 'Gym' : null,
                    $p->swimming_pool ? 'Pool' : null,
                    $p->reserved_parking ? 'Reserved Parking' : null,
                    $p->atm_nearby ? 'ATM' : null,
                    $p->wheelchair_friendly ? 'Wheelchair Friendly' : null,
                    $p->waste_disposal ? 'Waste Disposal 24hr' : null,
                ])),
                // Analysis + Loans tabs -- real loan/RERA columns
                'property_on_loan'   => (bool) $p->property_on_loan,
                'qualifies_for_loan' => (bool) $p->qualifies_for_loan,
                'loan_amount_lacs'   => $p->loan_amount_lacs,
                'rera_number'        => $p->rera_number,
                // Analysis tab -- real lease/tenant columns
                'currently_on_lease' => (bool) $p->currently_on_lease,
                'tenant_name'        => $p->tenant_name,
                'lease_from_date'    => $p->lease_from_date,
                'lease_to_date'      => $p->lease_to_date,
                'security_deposit'   => $p->security_deposit,
                'lease_renewal_provision' => (bool) $p->lease_renewal_provision,
                'lease_total_years'  => $p->lease_total_years,
                'lock_in_period_months' => $p->lock_in_period_months,
                // Buy Process tab's two admin-editable guide blocks (migration 2026_10_17_000001)
                'buying_guide_copy'  => $p->buying_guide_copy ?: $this->defaultBuyingGuideCopy(),
            ]);
        }

        return $data;
    }

    // "U/Cons · Ready by DD.M.YY" wording from the reference screenshots (CLAUDE.md Round 2
    // note) -- property_status/possession_date are real columns, the format string is new.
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

    private function defaultBuyingGuideCopy(): string
    {
        // Admin-editable first draft (migration 2026_10_17_000001's buying_guide_copy column)
        // -- owner (17 Oct 2026): "they be there, your call" on content. Generic, honest
        // process copy, not Lorem ipsum, replaceable per-listing by admin at any time.
        return "Buying into this property works the same way as every listing on the platform: "
            . "express your interest with the stake percentage you want, join or form a group "
            . "with other interested members, and move through the structured consensus process "
            . "together before the group finalizes the purchase. Admin reviews every step, and "
            . "your stake is only confirmed once the group's consensus and stake allocation are "
            . "both complete.";
    }

    // Buy Process tab -- the pre-group-formation stake-gathering stage (owner confirmed 17 Oct
    // 2026, NOT the post-formation KR1-BATNA-MAQ consensus engine). Every figure here is a real
    // query against property_interests/groups/group_members; where the reference screenshot's
    // wording has no clean real equivalent, that's called out explicitly rather than invented.
    private function buyProcessStats($p): array
    {
        $groupIds = DB::table('groups')->where('property_id', $p->id)->pluck('id');

        $pendingInterests = DB::table('property_interests')
            ->where('property_id', $p->id)->where('status', 'pending')->get();
        $pendingPct = round((float) $pendingInterests->sum('requested_stake_pct'), 2);
        $pendingCount = $pendingInterests->count();

        $approvedCount = DB::table('property_interests')
            ->where('property_id', $p->id)->where('status', 'approved')->count();

        $activeMembers = $groupIds->isEmpty() ? collect() : DB::table('group_members')
            ->whereIn('group_id', $groupIds)->where('status', 'active')->get();
        $approvedPct = round((float) $activeMembers->sum('stake_pct'), 2);

        $reserveMembers = $groupIds->isEmpty() ? collect() : DB::table('group_members')
            ->whereIn('group_id', $groupIds)->where('status', 'reserve_list')->get();
        $reservePct = round((float) $reserveMembers->sum('stake_pct'), 2);

        $totalMembers = $groupIds->isEmpty() ? 0 : DB::table('group_members')
            ->whereIn('group_id', $groupIds)
            ->whereIn('status', ['active', 'reserve_list', 'waiting_list'])
            ->count();

        return [
            // REAL -- % Sold Out = confirmed stake already allocated to active group members.
            'sold_out_pct'       => $approvedPct,
            'sold_out_members'   => $activeMembers->count(),
            // REAL -- "Proposals Received" = stake sum of pending (not yet admin-approved)
            // interest expressions. This is the real equivalent of the reference's label.
            'proposals_pct'      => $pendingPct,
            'proposals_count'    => $pendingCount,
            // REAL -- Reserve List = stake held by group_members parked on reserve_list.
            'reserve_pct'        => $reservePct,
            'reserve_members'    => $reserveMembers->count(),
            'total_members'      => $totalMembers,
            // REAL -- total share interest committed = pending + approved, same figure
            // cardData() already calls total_bid_pct.
            'total_committed_pct'=> round($pendingPct + $approvedPct, 2),
            'buy_confirmed_count'=> $approvedCount,
            // NEW -- no real equivalent found for "X% under process for matching protocols for
            // varied conditions" (the reference's own wording is vague/promotional). Flagged
            // rather than invented; not rendered as a hard number.
        ];
    }

    // Financials tab calculator -- owner (17 Oct 2026): "keep it. Your call" on the exact math.
    // Standard, internally-consistent mortgage/cashflow model, documented here so it's a known,
    // adjustable formula, not an opaque one. Fractional-ownership correction made while
    // building this (not caught until live-testing the first pass against real seeded numbers
    // -- see CLAUDE.md): this platform sells a % stake outright, not a personal mortgage, so
    // every investor-facing figure (sliders, Total Return, Cum. Net Cashflow, the Year-1/3/5/10
    // table) must be the investor's CHIP FRACTION of the whole-property economics below, not
    // the whole property's own cashflow next to a single chip's tiny price -- the first pass
    // showed a ₹1L chip next to a -₹1,20,144/yr WHOLE-PROPERTY cashflow, which is meaningless.
    //   - Whole-property price = expected_price_lacs (lacs -> INR, x100000)
    //   - Whole-property down payment = price * down_payment_pct/100; loan principal = price - down payment
    //   - Whole-property monthly loan payment = standard amortization formula, fixed 20-year
    //     term (platform-wide assumption, not yet admin-configurable per listing)
    //   - Whole-property monthly rent = lease_rent_per_month if currently on lease, else
    //     price * gross_yield_pct/100/12 as a rent-potential estimate
    //   - Whole-property net cashflow = rent - monthly_fixed_overheads - loan payment
    //   - Investor's chip fraction = single_chip_value / price (falls back to down_payment_pct
    //     if no chip value is set yet)
    //   - Every investor-facing rupee figure below = whole-property figure * chip fraction
    //   - Appreciation projection = whole-property price * (1 + annual_appreciation_pct/100)^years,
    //     simple compounding, no cashflow reinvestment assumed; investor's gain = fraction * (appreciated - price)
    private function financials($p): array
    {
        $priceInr = (float) ($p->expected_price_lacs ?? 0) * 100000;
        $downPaymentPct = (float) ($p->down_payment_pct ?? 20);
        $interestRatePct = (float) ($p->loan_interest_rate_pct ?? 8.5);
        $closingCostsPct = (float) ($p->closing_costs_pct ?? 2);
        $appreciationPct = (float) ($p->annual_appreciation_pct ?? 5);

        $downPayment = round($priceInr * $downPaymentPct / 100);
        $loanPrincipal = max($priceInr - $downPayment, 0);
        $closingCosts = round($priceInr * $closingCostsPct / 100);

        // Standard amortization payment formula, 20-year fixed term.
        $monthlyRate = $interestRatePct / 100 / 12;
        $termMonths = 20 * 12;
        $monthlyLoanPayment = $loanPrincipal > 0 && $monthlyRate > 0
            ? round($loanPrincipal * $monthlyRate / (1 - (1 + $monthlyRate) ** -$termMonths))
            : 0;

        $monthlyRent = $p->currently_on_lease && $p->lease_rent_per_month
            ? (float) $p->lease_rent_per_month
            : round($priceInr * (float) ($p->gross_yield_pct ?? 0) / 100 / 12);

        $monthlyOverheads = (float) ($p->monthly_fixed_overheads ?? 0);
        $wholeMonthlyNetCashflow = round($monthlyRent - $monthlyOverheads - $monthlyLoanPayment);
        $wholeAnnualNetCashflow = $wholeMonthlyNetCashflow * 12;

        $immediateInvestment = (float) ($p->single_chip_value ?? 0) ?: $downPayment;
        $chipFraction = $priceInr > 0 ? $immediateInvestment / $priceInr : 0;
        $immediateInvestmentPct = $priceInr > 0 ? round($chipFraction * 100, 1) : null;

        $investorMonthlyCashflow = round($wholeMonthlyNetCashflow * $chipFraction);
        $investorAnnualCashflow = round($wholeAnnualNetCashflow * $chipFraction);

        $projection = [];
        foreach ([1, 3, 5, 10] as $year) {
            $appreciatedWhole = $priceInr * (1 + $appreciationPct / 100) ** $year;
            $projection[$year] = [
                'annual'  => $investorAnnualCashflow,
                'monthly' => $investorMonthlyCashflow,
                'appreciation_gain' => round(($appreciatedWhole - $priceInr) * $chipFraction),
            ];
        }

        return [
            'gross_yield_pct'        => $p->gross_yield_pct,
            'immediate_investment'   => $immediateInvestment,
            'immediate_investment_pct' => $immediateInvestmentPct,
            'single_chip_value'      => $p->single_chip_value,
            'property_price_inr'     => round($priceInr),
            'valuator_report_price_lacs' => $p->valuator_report_price_lacs,
            'valuator_report_url'    => $p->valuator_report_url,
            'historical_high_price_lacs' => $p->historical_high_price_lacs,
            'historical_high_date'   => $p->historical_high_date,
            'historical_low_price_lacs' => $p->historical_low_price_lacs,
            'historical_low_date'    => $p->historical_low_date,
            // Investor-prorated slider values (chip fraction of the whole-property figures)
            'purchase_price_investor'=> round($priceInr * $chipFraction),
            'down_payment_investor'  => round($downPayment * $chipFraction),
            'closing_costs_investor' => round($closingCosts * $chipFraction),
            'loan_interest_rate_pct' => $interestRatePct,
            'annual_appreciation_pct'=> $appreciationPct,
            'monthly_net_cashflow'   => $investorMonthlyCashflow,
            'annual_net_cashflow'    => $investorAnnualCashflow,
            'cum_net_cashflow_20yr'  => $investorAnnualCashflow * 20,
            'projection'             => $projection,
        ];
    }

    // Similar Listings tab -- small query (same city + type, excluding this one), real data,
    // no schema change. Returns up to 9 so the Vue page can page 3-at-a-time client-side
    // (Previous/Next) without extra round-trips for this modest a result set.
    private function similarListings($p)
    {
        return DB::table('properties')
            ->where('admin_status', 'approved')
            ->where('is_active', true)
            ->where('id', '!=', $p->id)
            ->where('city', $p->city)
            ->where('property_type', $p->property_type)
            ->orderByDesc('created_at')
            ->limit(9)
            ->get()
            ->map(fn($row) => $this->cardData($row));
    }
}
