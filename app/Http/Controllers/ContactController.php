<?php

namespace App\Http\Controllers;

use App\Mail\ContactEnquiryMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class ContactController extends Controller
{
    public function show()
    {
        return Inertia::render('Contact');
    }

    public function store(Request $request)
    {
        // Honeypot: real visitors never see or fill the "website" field; bots usually do.
        // Pretend success so the bot doesn't retry.
        if ($request->filled('website')) {
            return back()->with('status', 'enquiry-sent');
        }

        $data = $request->validate([
            'name'     => 'required|string|min:2|max:100',
            'phone'    => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'location' => 'required|string|min:2|max:100',
            'message'  => 'required|string|min:10|max:2000',
        ], [
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'message.min' => 'Please tell us a little more (at least 10 characters).',
        ]);

        $data = array_map('trim', $data);

        $id = DB::table('contact_enquiries')->insertGetId([
            ...$data,
            'ip'         => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            Mail::to(config('mail.enquiries_to'))->send(new ContactEnquiryMail($data + ['id' => $id]));
            DB::table('contact_enquiries')->where('id', $id)->update(['emailed_at' => now()]);
        } catch (\Throwable $e) {
            // The enquiry is already saved, so the visitor still gets a success message.
            Log::error("Contact enquiry #{$id} saved but email failed: {$e->getMessage()}");
        }

        return back()->with('status', 'enquiry-sent');
    }
}
