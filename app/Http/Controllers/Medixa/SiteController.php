<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Mail\Medixa\ContactMessageMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Medixa public marketing pages and the contact form.
 */
class SiteController extends Controller
{
    public function howItWorks(): View
    {
        return view('medixa.site.how-it-works');
    }

    public function ndisProviders(): View
    {
        return view('medixa.site.ndis-providers');
    }

    public function idWristband(): View
    {
        return view('medixa.site.id-wristband');
    }

    public function security(): View
    {
        return view('medixa.site.security');
    }

    public function resources(): View
    {
        return view('medixa.site.resources');
    }

    public function privacy(): View
    {
        return view('medixa.site.privacy');
    }

    public function terms(): View
    {
        return view('medixa.site.terms');
    }

    public function contact(): View
    {
        return view('medixa.site.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'organisation' => ['nullable', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:5000'],
            // Honeypot: hidden from people, bots fill it in.
            'website' => ['prohibited'],
        ], [
            'website.prohibited' => 'Your message could not be sent.',
        ]);

        Mail::to(config('mail.from.address'))->send(new ContactMessageMail(
            senderName: $data['name'],
            senderEmail: $data['email'],
            organisation: $data['organisation'] ?? null,
            body: $data['message'],
        ));

        return redirect()->route('medixa.site.contact')->with('status', "Thanks — we'll be in touch.");
    }
}
