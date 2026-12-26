<?php

namespace App\Http\Controllers;

use App\Services\SmsOtpSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

// Seller Listing Pipeline v2 -- built 15 Oct 2026 from the owner's full seller-data spec
// (Seller_data_23May26.xlsx + SELL_Full_Page_Stages_1_2_3_14June26.xlsx). Three real stages,
// each one a separate POST that advances properties.submission_stage, finishing with the
// property sitting at admin_status='pending' for the admin review/approve step that finally
// uses the admin_status/approved_by/approved_at gate already in the schema since 6 Sept 2026
// but never wired to any writer until now.
class SellerPropertyController extends Controller
{
    // Follow-up (b), revised 16 Oct 2026 -- switched from Inertia-bundled multipart (files
    // riding along inside the big Stage 3 submit) to a dedicated AJAX endpoint, after
    // discussing the tradeoff directly: immediate per-file feedback (a seller sees a bad file
    // the moment they pick it, not after filling the whole form), and the same request shape a
    // future real API would need. Stored to the local public disk since no cloud storage
    // exists anywhere else in this app. Limits match the spec's own commonfloor reference
    // (images <=2MB).
    // 26 Dec 2026 -- public static so the admin media manager stores files the same way
    // (same limits, same allowed types, same seller-uploads/{id}/media path).
    public static function storeUploadedFile($file, string $subdir, string $kind, string $propertyId): string
    {
        $limitsKb = ['image' => 2048, 'video' => 51200, 'document' => 10240];
        $allowedExt = [
            'image' => ['jpg', 'jpeg', 'png', 'webp'],
            'video' => ['mp4', 'mov', 'avi', 'webm'],
            'document' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'],
        ];
        $maxKb = $limitsKb[$kind] ?? 10240;

        if ($file->getSize() > $maxKb * 1024) {
            abort(422, ucfirst($kind) . " file too large (max {$maxKb}KB).");
        }
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, $allowedExt[$kind] ?? [], true)) {
            abort(422, "Invalid file type for {$kind}: .{$ext}");
        }

        // Still Open #32(a), 23 Oct 2026 -- "documents" (ownership papers, title deeds etc.)
        // are sensitive even after a listing is approved and goes public; "media" (photos/
        // video) are deliberately meant to be public once approved (shown on the real
        // browse/discover pages), so only "documents" moves to the private disk here.
        $disk = $subdir === 'documents' ? 'local' : 'public';
        $path = $file->store("seller-uploads/{$propertyId}/{$subdir}", $disk);

        if ($disk === 'local') {
            return route('sell.documents.file', [
                'propertyId' => $propertyId,
                'path' => Str::after($path, "seller-uploads/{$propertyId}/documents/"),
            ]);
        }
        return Storage::disk('public')->url($path);
    }

    // Still Open #32(a) fix -- the only way to reach a seller's uploaded ownership/legal
    // documents now; re-checks admin-or-owner on every single request, not just once at
    // upload time. Admin needs this for the listing-review screen (PropertyListingDetail.vue);
    // the seller needs it for their own re-view -- nobody else.
    public function downloadDocument(string $propertyId, string $path)
    {
        $property = DB::table('properties')->where('id', $propertyId)->first();
        if (!$property) abort(404);
        $user = Auth::user();
        if (!$user->is_admin && $property->seller_user_id !== $user->id) abort(403);

        if (str_contains($path, '..')) abort(404);
        $diskPath = "seller-uploads/{$propertyId}/documents/{$path}";
        if (!Storage::disk('local')->exists($diskPath)) abort(404);

        return Storage::disk('local')->response($diskPath);
    }

    // The dedicated upload endpoint itself -- called immediately when a seller picks a file in
    // Stage 3, before the rest of the form is filled in or submitted. Returns a plain JSON
    // {url} (relies on the caller sending Accept: application/json so Laravel's own exception
    // handler renders abort(422, ...) as JSON rather than an HTML error page -- no custom
    // exception handling needed here).
    public function uploadFile(Request $request, $propertyId)
    {
        $this->requireOwned($propertyId);
        $request->validate([
            'file' => 'required|file',
            'kind' => 'required|in:image,video,document',
            'subdir' => 'required|in:documents,media',
        ]);

        $url = $this->storeUploadedFile($request->file('file'), $request->subdir, $request->kind, $propertyId);

        return response()->json(['url' => $url]);
    }

    private function requireOwned($propertyId)
    {
        $property = DB::table('properties')->where('id', $propertyId)->first();
        if (!$property) abort(404);
        if ($property->seller_user_id !== Auth::id()) abort(403);
        return $property;
    }

    // ---- My Sell (Phase 1 / Phase 2 / Live Properties tabs) ----
    public function mySell()
    {
        $userId = Auth::id();
        $rows = DB::table('properties')->where('seller_user_id', $userId)->orderByDesc('created_at')->get();

        return Inertia::render('Sell/MySell', [
            'phase1' => $rows->where('submission_stage', 1)->values(),
            'phase2' => $rows->where('submission_stage', 2)->values(),
            'live'   => $rows->where('submission_stage', 3)->values(),
        ]);
    }

    // ---- Stage 1 — Basic Details ----
    // Made public 23 Oct 2026 (owner's items 8/10) -- $intent selects the Sell vs Lease
    // heading/copy; the real behavioral differences (Step 2's price-basis options, Step 3's
    // Payment Plan section) live on the property row itself (`listing_intent`) once it exists.
    // Divest -- 28 Oct 2026. Same field list as stage2Store()'s own $request->only([...]) plus
    // Stage 3's 2 description fields, reused here rather than re-enumerated, so the "what
    // Stage 2/3 actually collects" list only has to be kept in one place. amenity booleans are
    // copied via get_object_vars since they're already flat columns on both rows.
    private function copyStage23FieldsForDivest(string $newPropertyId, object $source): void
    {
        $fields = [
            'city', 'landmark', 'property_address', 'on_road', 'distance_from_main_road_km',
            'distance_from_highway_km', 'google_maps_url',
            'is_first_owner', 'chain_of_ownership_docs', 'ownership_changes_count',
            'current_owner_purchase_date', 'last_registered_sale_value_lacs', 'last_registered_sale_date',
            'registry_possible', 'registry_blocker_reason',
            'signing_of_sale_agreement', 'signing_of_registry_office',
            'has_dispute_or_court_case', 'dispute_case_details',
            'property_on_loan', 'loan_amount_lacs', 'loan_from', 'qualifies_for_loan', 'loan_ineligible_reason',
            'rera_certified', 'rera_number', 'rera_not_certified_reason',
            'year_built', 'property_condition', 'expected_price_lacs', 'minimum_price_lacs',
            'area_circle_rate_lacs', 'price_basis', 'price_negotiable',
            'plot_size_sqyard', 'carpet_area_sqft', 'built_up_area_sqft', 'saleable_area_sqft',
            'total_floors_in_building', 'floor_no', 'bedrooms', 'open_sides', 'facing_direction',
            'has_stilt', 'has_basement', 'vastu_amenable', 'furnish_status',
            'floor_allowed_construction', 'road_width', 'visitor_parking', 'other_possible_usage',
            'category_specific_data', 'description_superiority', 'property_description',
            'cctv', 'water_supply_24hr', 'atm_nearby', 'wheelchair_friendly', 'gymnasium', 'piped_gas',
            'kids_play_area', 'swimming_pool', 'conference_hall', 'park_garden', 'waste_disposal',
            'lift', 'service_lift', 'security', 'entertainment_room', 'cafeteria', 'food_court',
            'health_club', 'central_cooling', 'fitness_centre', 'lounge', 'zen_park', 'wifi',
            'elec_backup', 'amc_available', 'food_service', 'ac_available', 'cleaning_service', 'wet_pantry',
        ];

        $sourceArr = (array) $source;
        $update = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $sourceArr)) $update[$f] = $sourceArr[$f];
        }
        $update['updated_at'] = now();

        DB::table('properties')->where('id', $newPropertyId)->update($update);
    }

    public function stage1Show(string $intent = 'sale')
    {
        $props = ['listingIntent' => $intent];

        // 28 Oct 2026 -- Divest's own "Is the Property acquired on WeGrowTogetherr?" lookup:
        // the real, server-controlled list of properties the current user can divest (an
        // active member of the group that owns it) -- a dropdown of real data, not a free-text
        // guess, same "scroll form to select" convention asked for elsewhere. Empty for a
        // guest or a member of no groups; Stage1.vue falls back to manual entry either way.
        if ($intent === 'divest' && Auth::check()) {
            $props['eligibleProperties'] = DB::table('group_members')
                ->join('groups', 'groups.id', '=', 'group_members.group_id')
                ->join('properties', 'properties.id', '=', 'groups.property_id')
                ->where('group_members.user_id', Auth::id())
                ->where('group_members.status', 'active')
                ->whereNotNull('groups.property_id')
                ->select('properties.*')
                ->get();
        }

        return Inertia::render('Sell/Stage1', $props);
    }

    public function stage1Store(Request $request, SmsOtpSender $sms)
    {
        $request->validate([
            'listing_intent'      => 'nullable|in:sale,lease,part_sale,divest,exit_share',
            // Restructure Your Asset -- 25 Oct 2026: "how much of the property ownership do
            // you wish to sell?" required only for the part-sale intent.
            'restructure_sell_pct' => 'required_if:listing_intent,part_sale|nullable|numeric|min:1|max:99',
            // Divest -- 28 Oct 2026: which real, already-owned property this listing was
            // auto-filled from, re-verified against the user's own eligible list below rather
            // than trusted from the client.
            'source_property_id'  => 'nullable|uuid',
            'seller_name'        => 'required|string|max:150',
            'seller_email'       => 'required|email',
            'seller_email_2'     => 'nullable|email',
            'seller_phone'       => 'required|string|max:20',
            'seller_mobile_2'    => 'nullable|string|max:20',
            'seller_type'        => 'required|in:owner,agent,builder,other',
            'seller_role_other'  => 'nullable|string|max:150',
            'project_name'       => 'nullable|string|max:150',
            'builder_name'       => 'nullable|string|max:150',
            'locality'           => 'nullable|string|max:150',
            'property_type'      => 'required|in:residential,commercial,industrial,others',
            'property_categories'=> 'nullable|array',
            'ownership_papers_available' => 'required|in:yes,no',
            'papers_unavailable_explanation' => 'nullable|string',
            'title_document_type'=> 'nullable|string|max:100',
            'property_status'    => 'required|in:under_construction,possession_taken,on_lease,self_use,waiting_for_lease,launching_soon,launching',
            'possession_timeline'=> 'nullable|string|max:50',
            'listed_elsewhere'   => 'nullable|boolean',
            'multi_listing_sites'=> 'nullable|array',
            'listing_open_days'  => 'nullable|integer',
            'exclusivity_commitment' => 'nullable|boolean',
            'sell_channel_preference' => 'nullable|string|max:50',
        ]);

        $id = Str::uuid()->toString();
        $isGuest = !Auth::check();

        // Divest -- 28 Oct 2026: re-verify the claimed source property is actually one this
        // user can divest (an active member of the group that owns it), never trusted blindly
        // from the client -- the same discipline as every other server-side re-check in this
        // app (e.g. admitSeller()'s own gate).
        $sourceProperty = null;
        if ($request->listing_intent === 'divest' && $request->source_property_id && !$isGuest) {
            $sourceProperty = DB::table('group_members')
                ->join('groups', 'groups.id', '=', 'group_members.group_id')
                ->join('properties', 'properties.id', '=', 'groups.property_id')
                ->where('group_members.user_id', Auth::id())
                ->where('group_members.status', 'active')
                ->where('properties.id', $request->source_property_id)
                ->select('properties.*')
                ->first();
        }

        // 3-stage legal document system, 18 Oct 2026 -- owner confirmed (directly, "yes") a new
        // human-readable property reference code is wanted, since "property number reference on
        // our website" is one of the common agreement details the legal documents must show.
        // Real Postgres sequence, not a max()+1 scan, to avoid a race between two sellers
        // submitting Stage 1 at the same moment.
        $seq = DB::selectOne("SELECT nextval('properties_reference_seq') as n")->n;
        $referenceCode = 'WGT-' . now()->year . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);

        DB::table('properties')->insert([
            'id'           => $id,
            'reference_code' => $referenceCode,
            'listing_intent' => $request->listing_intent ?? 'sale',
            'source_property_id' => $sourceProperty->id ?? null,
            'restructure_sell_pct' => $request->restructure_sell_pct,
            'seller_user_id' => $isGuest ? null : Auth::id(),
            'is_guest_lead' => $isGuest,
            'seller_name'  => $request->seller_name,
            'seller_email' => $request->seller_email,
            'seller_email_2' => $request->seller_email_2,
            'seller_phone' => $request->seller_phone,
            'seller_mobile_2' => $request->seller_mobile_2,
            'seller_type'  => $request->seller_type,
            'seller_role_other' => $request->seller_role_other,
            'project_name' => $request->project_name,
            'builder_name' => $request->builder_name,
            'locality'     => $request->locality,
            'property_type'=> $request->property_type,
            'property_categories' => json_encode($request->property_categories ?? []),
            'ownership_papers_available' => $request->ownership_papers_available,
            'papers_unavailable_explanation' => $request->papers_unavailable_explanation,
            'title_document_type' => $request->title_document_type,
            'property_status' => $request->property_status,
            'possession_timeline' => $request->possession_timeline,
            'listed_elsewhere' => $request->boolean('listed_elsewhere'),
            'multi_listing_sites' => json_encode($request->multi_listing_sites ?? []),
            'listing_open_days' => $request->listing_open_days,
            'exclusivity_commitment' => $request->boolean('exclusivity_commitment'),
            'sell_channel_preference' => $request->sell_channel_preference,
            'admin_status' => 'pending',
            'submission_stage' => 1,
            'stage1_submitted_at' => now(),
            'is_active'    => false,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Divest -- 28 Oct 2026, owner's own spec: "the boxes shall auto fill for all Steps 1
        // to 3 when user reaches the Step pages" -- copies the real Stage 2/3 field set
        // straight from the matched source property into this new divest listing, so Stage
        // 2/3's own pre-fill-from-$property pattern (already how those pages work for every
        // other intent) shows the real data without the lead re-typing any of it.
        if ($sourceProperty) {
            $this->copyStage23FieldsForDivest($id, $sourceProperty);
        }

        // Owner's items 8/10: a guest who fills Stage 1 but doesn't log in must still have their
        // real contact details captured (the row above already has seller_name/email/phone) --
        // "the site tracker picks the mail/mobile... and marketing team chases for joining."
        // Held in session so OtpController::verify() can claim this exact row the moment they
        // do log in, from any entry point, not just by clicking back into this same flow.
        if ($isGuest) {
            session(['pending_guest_property_id' => $id]);
            return redirect()->route('sell.guest.continue', $id);
        }

        // Spec: "AT END OF STEP 1 SENT OTP FOR GENUINITY OF SELLER POSTING THE PROPERTY" --
        // reuses the same users.otp/otp_expires_at columns the login flow already has, since
        // the seller is already an authenticated user here (not re-logging in, just
        // re-verifying before the listing can proceed to Stage 2).
        $otp = $sms->generateCode(Auth::user()->phone);
        DB::table('users')->where('id', Auth::id())->update([
            'otp' => $otp, 'otp_expires_at' => now()->addMinutes(10), 'updated_at' => now(),
        ]);
        $sms->send(Auth::user()->phone, $otp);

        return redirect()->route('sell.verify-otp', $id)->with('status', 'Basic details saved. Verify your mobile to continue.');
    }

    // The "log in page popped" gate for a guest who just submitted Stage 1 (owner's items
    // 8/10, answered directly: a fresh page is fine, not a true non-navigating modal). Offers
    // "log in to continue" (their already-saved data waits for them, claimed the moment they
    // log in -- see OtpController::verify()) or "back to home" -- either way nothing is lost.
    public function guestContinueShow($propertyId)
    {
        $property = DB::table('properties')->where('id', $propertyId)->whereNull('seller_user_id')->first();
        if (!$property) abort(404);

        return Inertia::render('Sell/GuestContinue', [
            'propertyId'    => $propertyId,
            'sellerName'    => $property->seller_name,
            'listingIntent' => $property->listing_intent,
        ]);
    }

    public function verifyOtpShow($propertyId)
    {
        $property = $this->requireOwned($propertyId);
        return Inertia::render('Sell/VerifyOtp', ['propertyId' => $propertyId]);
    }

    public function verifyOtpStore(Request $request, $propertyId)
    {
        $this->requireOwned($propertyId);
        $request->validate(['otp' => 'required|digits:6']);

        $user = DB::table('users')->where('id', Auth::id())
            ->where('otp', $request->otp)->where('otp_expires_at', '>', now())->first();

        if (!$user) {
            return back()->withErrors(['otp' => 'Invalid or expired OTP. Please try again.']);
        }

        DB::table('users')->where('id', Auth::id())->update(['otp' => null, 'otp_expires_at' => null, 'updated_at' => now()]);
        DB::table('properties')->where('id', $propertyId)->update(['mobile_verified_at' => now(), 'updated_at' => now()]);

        return redirect()->route('sell.stage2', $propertyId)->with('status', 'Mobile verified.');
    }

    // ---- Stage 2 — Location, Status Detail, Ownership, Loan, RERA, Price, Size, Amenities ----
    public function stage2Show($propertyId)
    {
        $property = $this->requireOwned($propertyId);
        if (!$property->mobile_verified_at) abort(403, 'Verify your mobile before continuing.');

        return Inertia::render('Sell/Stage2', ['property' => $property]);
    }

    public function stage2Store(Request $request, $propertyId)
    {
        $this->requireOwned($propertyId);

        $request->validate([
            'city' => 'required|string|max:100',
            'property_address' => 'required|string',
            'landmark' => 'nullable|string|max:150',
            'on_road' => 'nullable|boolean',
            'distance_from_main_road_km' => 'nullable|numeric',
            'distance_from_highway_km' => 'nullable|numeric',
            'is_first_owner' => 'nullable|boolean',
            'ownership_changes_count' => 'nullable|integer',
            'chain_of_ownership_docs' => 'nullable|boolean',
            'current_owner_purchase_date' => 'nullable|date',
            'last_registered_sale_value_lacs' => 'nullable|numeric',
            'last_registered_sale_date' => 'nullable|date',
            'registry_possible' => 'nullable|boolean',
            'registry_blocker_reason' => 'nullable|string|max:150',
            'signing_of_sale_agreement' => 'nullable|string|max:50',
            'signing_of_registry_office' => 'nullable|string',
            'has_dispute_or_court_case' => 'nullable|boolean',
            'dispute_case_details' => 'nullable|string',
            'google_maps_url' => 'nullable|string|max:500',
            'property_on_loan' => 'nullable|boolean',
            'loan_amount_lacs' => 'nullable|numeric',
            'loan_from' => 'nullable|string|max:100',
            'qualifies_for_loan' => 'nullable|boolean',
            'loan_ineligible_reason' => 'nullable|string|max:150',
            'rera_certified' => 'nullable|boolean',
            'rera_number' => 'nullable|string|max:100',
            'rera_not_certified_reason' => 'nullable|string|max:150',
            'year_built' => 'nullable|integer',
            'property_condition' => 'nullable|integer|min:1|max:5',
            'expected_price_lacs' => 'required|numeric',
            'minimum_price_lacs' => 'nullable|numeric',
            'area_circle_rate_lacs' => 'nullable|numeric',
            'price_basis' => 'nullable|string|max:100',
            'price_negotiable' => 'nullable|boolean',
            // Lease sub-section -- shown when property_status is 'on_lease' (Stage 1's own
            // choice); columns already existed but were never collected by this form before.
            'lease_rent_per_month' => 'nullable|numeric',
            'min_lease_potential_price_lacs' => 'nullable|numeric',
            'max_lease_potential_price_lacs' => 'nullable|numeric',
            'security_deposit' => 'nullable|numeric',
            'lease_total_years' => 'nullable|numeric',
            'tenant_name' => 'nullable|string|max:150',
            'tenant_use' => 'nullable|string|max:150',
            'lease_from_date' => 'nullable|date',
            'lease_to_date' => 'nullable|date',
            'lease_renewal_provision' => 'nullable|boolean',
            'rent_increase_on_renewal_pct' => 'nullable|numeric',
            'lease_escalation_terms' => 'nullable|string|max:100',
            'lease_special_notes' => 'nullable|string',
            // Construction sub-section -- shown when property_status is 'under_construction';
            // same "columns existed, form never collected them" gap as the lease fields above.
            'construction_start_date' => 'nullable|date',
            'construction_period_text' => 'nullable|string|max:100',
            'construction_phase' => 'nullable|integer|min:1|max:5',
            'expected_completion_date' => 'nullable|date',
            'construction_progress_pct' => 'nullable|string|max:20',
            'delay_possible' => 'nullable|boolean',
            'plot_size_sqyard' => 'nullable|numeric',
            'carpet_area_sqft' => 'nullable|numeric',
            'built_up_area_sqft' => 'nullable|numeric',
            'saleable_area_sqft' => 'nullable|numeric',
            'total_floors_in_building' => 'nullable|integer',
            'floor_no' => 'nullable|integer',
            'bedrooms' => 'nullable|integer',
            'has_stilt' => 'nullable|boolean',
            'has_basement' => 'nullable|boolean',
            'open_sides' => 'nullable|integer|min:0|max:4',
            'facing_direction' => 'nullable|string|max:5',
            'vastu_amenable' => 'nullable|boolean',
            'furnish_status' => 'nullable|string|max:50',
            'floor_allowed_construction' => 'nullable|string|max:50',
            'road_width' => 'nullable|string|max:30',
            'visitor_parking' => 'nullable|string|max:50',
            'other_possible_usage' => 'nullable|string|max:100',
            'category_specific_data' => 'nullable|array',
            'contact_preference' => 'nullable|array',
            // amenities (flat booleans)
            'amenities' => 'nullable|array',
            'custom_amenities' => 'nullable|array',
        ]);

        $amenities = $request->input('amenities', []);
        $amenityCols = [
            'cctv','water_supply_24hr','atm_nearby','wheelchair_friendly','gymnasium','piped_gas',
            'kids_play_area','swimming_pool','conference_hall','park_garden','waste_disposal',
            'lift','service_lift','security','entertainment_room','cafeteria','food_court',
            'health_club','central_cooling','fitness_centre','lounge','zen_park','wifi',
            'elec_backup','amc_available','food_service','ac_available','cleaning_service','wet_pantry',
        ];
        $amenityUpdate = [];
        foreach ($amenityCols as $col) {
            $amenityUpdate[$col] = in_array($col, $amenities, true);
        }

        $update = array_merge($request->only([
            'city', 'property_address', 'landmark', 'on_road', 'distance_from_main_road_km',
            'distance_from_highway_km', 'is_first_owner', 'ownership_changes_count',
            'chain_of_ownership_docs', 'current_owner_purchase_date', 'last_registered_sale_value_lacs',
            'last_registered_sale_date', 'registry_possible', 'registry_blocker_reason',
            'signing_of_sale_agreement', 'signing_of_registry_office',
            'has_dispute_or_court_case', 'dispute_case_details', 'google_maps_url',
            'property_on_loan', 'loan_amount_lacs', 'loan_from', 'qualifies_for_loan',
            'loan_ineligible_reason', 'rera_certified', 'rera_number', 'rera_not_certified_reason',
            'year_built', 'property_condition', 'expected_price_lacs', 'minimum_price_lacs',
            'area_circle_rate_lacs', 'price_basis', 'price_negotiable',
            'lease_rent_per_month', 'min_lease_potential_price_lacs', 'max_lease_potential_price_lacs',
            'security_deposit', 'lease_total_years', 'tenant_name', 'tenant_use',
            'lease_from_date', 'lease_to_date', 'lease_renewal_provision',
            'rent_increase_on_renewal_pct', 'lease_escalation_terms', 'lease_special_notes',
            'construction_start_date', 'construction_period_text', 'construction_phase',
            'expected_completion_date', 'construction_progress_pct', 'delay_possible',
            'plot_size_sqyard', 'carpet_area_sqft', 'built_up_area_sqft', 'saleable_area_sqft',
            'total_floors_in_building', 'floor_no', 'bedrooms', 'has_stilt', 'has_basement',
            'open_sides', 'facing_direction', 'vastu_amenable', 'furnish_status',
            'floor_allowed_construction', 'road_width', 'visitor_parking', 'other_possible_usage',
        ]), $amenityUpdate, [
            'category_specific_data' => json_encode($request->input('category_specific_data', [])),
            'contact_preference' => json_encode($request->input('contact_preference', [])),
            'custom_amenities' => json_encode($request->input('custom_amenities', [])),
            'submission_stage' => 2,
            'stage2_submitted_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('properties')->where('id', $propertyId)->update($update);

        // 28 Oct 2026, owner's spec: a "Save" button that persists silently and stays on the
        // same page, distinct from "Continue" which advances to the next stage.
        if ($request->boolean('save_only')) {
            return redirect()->route('sell.stage2', $propertyId)->with('status', 'Saved.');
        }

        return redirect()->route('sell.stage3', $propertyId)->with('status', 'Property details saved.');
    }

    // ---- Stage 3 — Description, Documents, Media, Neighbourhood, Ownership Chain, Payment Plan ----
    public function stage3Show($propertyId)
    {
        $property = $this->requireOwned($propertyId);

        return Inertia::render('Sell/Stage3', [
            'property' => $property,
            'neighbourhood' => DB::table('property_neighbourhood_entries')->where('property_id', $propertyId)->get(),
            'ownershipChain' => DB::table('property_ownership_chain')->where('property_id', $propertyId)->orderBy('owner_sequence')->get(),
            'documents' => DB::table('property_documents')->where('property_id', $propertyId)->get(),
            'media' => DB::table('property_media')->where('property_id', $propertyId)->orderBy('sequence')->get(),
            'paymentPlan' => DB::table('property_payment_plan_stages')->where('property_id', $propertyId)->orderBy('sequence')->get(),
        ]);
    }

    public function stage3Store(Request $request, $propertyId)
    {
        $this->requireOwned($propertyId);

        $request->validate([
            'description_superiority' => 'nullable|string',
            'property_description' => 'nullable|string',
            'alternate_options_interest' => 'nullable|string|max:100',
            'neighbourhood' => 'nullable|array',
            'ownership_chain' => 'nullable|array',
            'documents' => 'nullable|array',
            'media' => 'nullable|array',
            'payment_plan' => 'nullable|array',
        ]);

        // 28 Oct 2026, owner's spec: a "Save" button that persists silently and stays on this
        // same page, distinct from the real final "Submit" -- so a save-only request must NOT
        // mark the listing as finally submitted (admin's own approval gate checks
        // submission_stage === 3, and the owner's own escalation-query sweep below is meant to
        // run once, at genuine completion, not on every partial save).
        $saveOnly = $request->boolean('save_only');

        DB::transaction(function () use ($request, $propertyId, $saveOnly) {
            $propUpdate = [
                'description_superiority' => $request->description_superiority,
                'property_description' => $request->property_description,
                'alternate_options_interest' => $request->alternate_options_interest,
                'updated_at' => now(),
            ];
            if (!$saveOnly) {
                $propUpdate['submission_stage'] = 3;
                $propUpdate['stage3_submitted_at'] = now();
            }
            DB::table('properties')->where('id', $propertyId)->update($propUpdate);

            DB::table('property_neighbourhood_entries')->where('property_id', $propertyId)->delete();
            foreach ($request->input('neighbourhood', []) as $n) {
                if (empty($n['name'])) continue;
                DB::table('property_neighbourhood_entries')->insert([
                    'id' => Str::uuid()->toString(), 'property_id' => $propertyId,
                    'category' => $n['category'], 'rank' => $n['rank'] ?? 1, 'name' => $n['name'],
                    'distance_km' => $n['distance_km'] ?? null, 'time_minutes' => $n['time_minutes'] ?? null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            DB::table('property_ownership_chain')->where('property_id', $propertyId)->delete();
            foreach ($request->input('ownership_chain', []) as $o) {
                if (empty($o['owner_name'])) continue;
                DB::table('property_ownership_chain')->insert([
                    'id' => Str::uuid()->toString(), 'property_id' => $propertyId,
                    'owner_sequence' => $o['owner_sequence'], 'owner_name' => $o['owner_name'],
                    'purchase_cost' => $o['purchase_cost'] ?? null, 'purchase_date' => $o['purchase_date'] ?? null,
                    'document_type' => $o['document_type'] ?? null, 'document_url' => $o['document_url'] ?? null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            // Files are no longer bundled into this submission -- they're uploaded ahead of
            // time via the dedicated AJAX endpoint (uploadFile()), which returns a URL that's
            // already sitting in $d['file_url']/$m['url'] by the time this request arrives.
            DB::table('property_documents')->where('property_id', $propertyId)->delete();
            foreach ($request->input('documents', []) as $i => $d) {
                $fileUrl = $d['file_url'] ?? null;
                if (empty($fileUrl) || empty($d['doc_type'])) continue;
                DB::table('property_documents')->insert([
                    'id' => Str::uuid()->toString(), 'property_id' => $propertyId,
                    'doc_type' => $d['doc_type'], 'file_url' => $fileUrl,
                    'uploaded_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            DB::table('property_media')->where('property_id', $propertyId)->delete();
            foreach ($request->input('media', []) as $i => $m) {
                $url = $m['url'] ?? null;
                if (empty($url) || empty($m['media_type'])) continue;
                DB::table('property_media')->insert([
                    'id' => Str::uuid()->toString(), 'property_id' => $propertyId,
                    'media_type' => $m['media_type'], 'url' => $url, 'sequence' => $i + 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            DB::table('property_payment_plan_stages')->where('property_id', $propertyId)->delete();
            foreach ($request->input('payment_plan', []) as $i => $p) {
                if (empty($p['stage_name'])) continue;
                DB::table('property_payment_plan_stages')->insert([
                    'id' => Str::uuid()->toString(), 'property_id' => $propertyId,
                    'stage_name' => $p['stage_name'], 'due_days_after_booking' => $p['due_days_after_booking'] ?? null,
                    'percent_of_price' => $p['percent_of_price'], 'sequence' => $i + 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            if (!$saveOnly) {
                $this->autoRaiseEscalationQueries($propertyId);
            }
        });

        if ($saveOnly) {
            return redirect()->route('sell.stage3', $propertyId)->with('status', 'Saved.');
        }

        // 28 Oct 2026, owner's spec: a real "Submitted Successfully" confirmation, landing on
        // My Home (Dashboard) -- which already carries the Website Home/My Home/Invest nav
        // row (item 29) -- rather than the My Sell listing page.
        return redirect()->route('dashboard')->with('status', 'Submitted Successfully');
    }

    // Follow-up (c), 16 Oct 2026 -- the spec's own stated escalation: a field that's optional
    // through Stage II becomes required by Stage III; if the seller still leaves it blank,
    // submission is NOT blocked ("if seller still doesn't fill, admin insists or fills it
    // himself") -- instead a system-raised admin query appears in the review queue. Seeded
    // with the clearest cases the spec calls out explicitly (RERA certification status,
    // price basis, registry possibility, the title-establishment explanation when papers
    // aren't available, loan eligibility when not already on loan) -- not a literal field-by-
    // field mapping of the entire spec's stage-mandatory legend, which spans admin-UI
    // rendering hints as much as strict validation rules.
    private function autoRaiseEscalationQueries(string $propertyId): void
    {
        $p = DB::table('properties')->where('id', $propertyId)->first();
        if (!$p) return;

        $checks = [
            'rera_certified' => is_null($p->rera_certified),
            'price_basis' => empty($p->price_basis),
            'registry_possible' => is_null($p->registry_possible),
        ];
        if ($p->ownership_papers_available === 'no') {
            $checks['papers_unavailable_explanation'] = empty($p->papers_unavailable_explanation);
        }
        if ($p->property_on_loan === false && is_null($p->qualifies_for_loan)) {
            $checks['qualifies_for_loan'] = true;
        }

        foreach ($checks as $field => $isBlank) {
            if (!$isBlank) continue;

            $already = DB::table('property_admin_queries')
                ->where('property_id', $propertyId)->where('field_key', $field)
                ->where('auto_raised', true)->exists();
            if ($already) continue;

            DB::table('property_admin_queries')->insert([
                'id' => Str::uuid()->toString(), 'property_id' => $propertyId,
                'stage' => 3, 'field_key' => $field,
                'admin_query' => "Seller left \"{$field}\" blank through Stage 3 — chase up or fill in directly.",
                'status' => 'open', 'raised_by' => null, 'auto_raised' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    // ---- Seller reply to an admin query (any stage, any time before approval) ----
    public function replyQuery(Request $request, $queryId)
    {
        $request->validate(['seller_reply' => 'required|string']);
        $query = DB::table('property_admin_queries')->where('id', $queryId)->first();
        if (!$query) abort(404);
        $this->requireOwned($query->property_id);

        DB::table('property_admin_queries')->where('id', $queryId)->update([
            'seller_reply' => $request->seller_reply, 'status' => 'replied', 'updated_at' => now(),
        ]);

        return back()->with('status', 'Reply sent.');
    }
}
