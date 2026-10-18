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
            'company_name' => $request->company_name,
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
            'company_name' => $request->company_name,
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
}
