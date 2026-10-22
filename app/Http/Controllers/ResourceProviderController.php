<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

// Resource Providers -- built 16 Oct 2026 from the "Edit_to_Post_on_Claude_June26" reference
// material (pre-rebrand "RealPra" screens). One generic controller shared across legal/broker/
// finance (identical field set in the reference for all three) -- only the Finance Agent role
// has a real nav entry point for now, per the owner's "one by one" sequencing; legal/broker
// reuse this same code once their own entry points are added, no new migration needed.
class ResourceProviderController extends Controller
{
    private function requireOwnProvider(string $type)
    {
        $provider = DB::table('resource_providers')
            ->where('user_id', Auth::id())->where('provider_type', $type)->first();
        if (!$provider) abort(404, 'Not registered as a provider of this type.');
        return $provider;
    }

    public function registerShow($type)
    {
        $existing = DB::table('resource_providers')
            ->where('user_id', Auth::id())->where('provider_type', $type)->first();
        if ($existing) {
            return redirect()->route('resource.provider.profile', $type);
        }
        return Inertia::render('ResourceProviders/Register', ['type' => $type]);
    }

    public function registerStore(Request $request, $type)
    {
        $request->validate([
            'company_name' => 'nullable|string|max:150',
            'contact_name' => 'nullable|string|max:100',
            'sub_type' => 'nullable|string|max:50',
            'field_of_service' => 'nullable|string|max:150',
            'email' => 'nullable|email|max:150',
            'alt_email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:20',
            'alt_phone' => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'website' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'logo' => 'nullable|image|max:2048',
            'services' => 'nullable|array',
            'areas_served' => 'nullable|array',
            'bio' => 'nullable|string',
            'social_links' => 'nullable|array',
        ]);

        $logoUrl = null;
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store("resource-providers/{$type}", 'public');
            $logoUrl = Storage::disk('public')->url($path);
        }

        DB::table('resource_providers')->insert([
            'id' => Str::uuid()->toString(),
            'user_id' => Auth::id(),
            'provider_type' => $type,
            'sub_type' => $request->sub_type,
            'company_name' => $request->company_name,
            'contact_name' => $request->contact_name,
            'field_of_service' => $request->field_of_service,
            'email' => $request->email,
            'alt_email' => $request->alt_email,
            'phone' => $request->phone,
            'alt_phone' => $request->alt_phone,
            'whatsapp' => $request->whatsapp,
            'website' => $request->website,
            'address' => $request->address,
            'logo_url' => $logoUrl,
            'services' => json_encode($request->input('services', [])),
            'areas_served' => json_encode($request->input('areas_served', [])),
            'bio' => $request->bio,
            'social_links' => json_encode($request->input('social_links', [])),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('resource.provider.profile', $type)
            ->with('status', 'Registration submitted -- pending admin approval.');
    }

    public function profileShow($type)
    {
        $provider = $this->requireOwnProvider($type);
        return Inertia::render('ResourceProviders/Profile', ['type' => $type, 'provider' => $provider]);
    }

    public function profileUpdate(Request $request, $type)
    {
        $provider = $this->requireOwnProvider($type);
        $request->validate([
            'company_name' => 'nullable|string|max:150',
            'contact_name' => 'nullable|string|max:100',
            'sub_type' => 'nullable|string|max:50',
            'field_of_service' => 'nullable|string|max:150',
            'email' => 'nullable|email|max:150',
            'alt_email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:20',
            'alt_phone' => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'website' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'logo' => 'nullable|image|max:2048',
            'services' => 'nullable|array',
            'areas_served' => 'nullable|array',
            'bio' => 'nullable|string',
            'social_links' => 'nullable|array',
        ]);

        $logoUrl = $provider->logo_url;
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store("resource-providers/{$type}", 'public');
            $logoUrl = Storage::disk('public')->url($path);
        }

        DB::table('resource_providers')->where('id', $provider->id)->update([
            'sub_type' => $request->sub_type,
            'company_name' => $request->company_name,
            'contact_name' => $request->contact_name,
            'field_of_service' => $request->field_of_service,
            'email' => $request->email,
            'alt_email' => $request->alt_email,
            'phone' => $request->phone,
            'alt_phone' => $request->alt_phone,
            'whatsapp' => $request->whatsapp,
            'website' => $request->website,
            'address' => $request->address,
            'logo_url' => $logoUrl,
            'services' => json_encode($request->input('services', [])),
            'areas_served' => json_encode($request->input('areas_served', [])),
            'bio' => $request->bio,
            'social_links' => json_encode($request->input('social_links', [])),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Profile updated.');
    }

    public function settingsShow($type)
    {
        $this->requireOwnProvider($type);
        return Inertia::render('ResourceProviders/Settings', ['type' => $type]);
    }

    public function deleteAccount($type)
    {
        $provider = $this->requireOwnProvider($type);
        // Removes this provider registration only -- the underlying platform user account
        // (and any other provider_type rows for them) is untouched, matching the reference
        // material's own scope ("DELETE MY ACCOUNT" sits on the provider settings page, not
        // the general platform account settings).
        DB::table('resource_providers')->where('id', $provider->id)->delete();
        return redirect()->route('dashboard')->with('status', 'Provider registration removed.');
    }

    public function directory(Request $request, $type)
    {
        $providers = DB::table('resource_providers')
            ->where('provider_type', $type)
            ->where('status', 'approved')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('ResourceProviders/Directory', ['type' => $type, 'providers' => $providers]);
    }

    public function show($type, $id)
    {
        $provider = DB::table('resource_providers')
            ->where('id', $id)->where('provider_type', $type)->where('status', 'approved')->first();
        if (!$provider) abort(404);

        return Inertia::render('ResourceProviders/Show', ['type' => $type, 'provider' => $provider]);
    }

    // Book Consultation / Appointment Form -- FIX 20 Oct 2026: owner corrected these from
    // in-page modals to real, distinct pages, each with a clear "← back" link, matching the
    // navigation pattern already used everywhere else in this app (directory/show, etc.) --
    // not a floating overlay on top of another screen.
    public function queryShow($type, $id)
    {
        $provider = DB::table('resource_providers')
            ->where('id', $id)->where('provider_type', $type)->where('status', 'approved')->first();
        if (!$provider) abort(404);

        return Inertia::render('ResourceProviders/Query', ['type' => $type, 'provider' => $provider]);
    }

    public function appointmentShow($type, $id)
    {
        $provider = DB::table('resource_providers')
            ->where('id', $id)->where('provider_type', $type)->where('status', 'approved')->first();
        if (!$provider) abort(404);

        return Inertia::render('ResourceProviders/Appointment', ['type' => $type, 'provider' => $provider]);
    }

    // "Query / Consultation" -- the Book Consultation modal from the reference screenshots.
    // Deliberately scoped to a direct provider-contact capture, NOT the broader staff-routed
    // query/ticket system described separately in CLAUDE.md (that one needs real
    // Legal/Property/Finance staff accounts/roles that don't exist in this app yet) -- this
    // just stores the submission and gives the same instant static acknowledgment that spec
    // calls for, so a real "Thanks, your query has been received" moment exists now rather
    // than waiting on the larger system.
    public function storeQuery(Request $request, $type, $id)
    {
        $provider = DB::table('resource_providers')
            ->where('id', $id)->where('provider_type', $type)->where('status', 'approved')->first();
        if (!$provider) abort(404);

        $request->validate([
            'full_name'  => 'required|string|max:100',
            'email'      => 'required|email|max:150',
            'mobile'     => 'nullable|string|max:20',
            'service'    => 'nullable|string|max:150',
            'query_text' => 'required|string',
        ]);

        DB::table('resource_provider_queries')->insert([
            'id'          => Str::uuid()->toString(),
            'provider_id' => $provider->id,
            'user_id'     => Auth::id(),
            'full_name'   => $request->full_name,
            'email'       => $request->email,
            'mobile'      => $request->mobile,
            'service'     => $request->service,
            'query_text'  => $request->query_text,
            'status'      => 'pending',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        return back()->with('status', 'Thanks, your query has been received.');
    }

    // "Fix an appointment" -- the Appointment Form modal from the reference screenshots.
    public function storeAppointment(Request $request, $type, $id)
    {
        $provider = DB::table('resource_providers')
            ->where('id', $id)->where('provider_type', $type)->where('status', 'approved')->first();
        if (!$provider) abort(404);

        $request->validate([
            'full_name'           => 'required|string|max:100',
            'email'               => 'required|email|max:150',
            'requested_date'      => 'required|date|after_or_equal:today',
            'requested_time'      => 'required|string|max:30',
            'meeting_place_type'  => 'required|in:property_project,other_place,agent_office',
            'meeting_place_detail'=> 'nullable|string|max:255',
            'google_location_url' => 'nullable|string|max:500',
            'query_text'          => 'nullable|string',
        ]);

        DB::table('resource_provider_appointments')->insert([
            'id'                   => Str::uuid()->toString(),
            'provider_id'          => $provider->id,
            'user_id'              => Auth::id(),
            'full_name'            => $request->full_name,
            'email'                => $request->email,
            'requested_date'       => $request->requested_date,
            'requested_time'       => $request->requested_time,
            'meeting_place_type'   => $request->meeting_place_type,
            'meeting_place_detail' => $request->meeting_place_detail,
            'google_location_url'  => $request->google_location_url,
            'query_text'           => $request->query_text,
            'status'               => 'pending',
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        return back()->with('status', 'Appointment request submitted -- the provider will confirm shortly.');
    }
}
