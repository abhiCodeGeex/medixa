<?php

namespace App\Http\Controllers\Mavira;

use App\Http\Controllers\Controller;
use App\Mail\Mavira\ContactMessageMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Mavira Health public marketing pages and the contact form.
 */
class SiteController extends Controller
{
    public function howItWorks(): View
    {
        return view('mavira.site.how-it-works');
    }

    public function ndisProviders(): View
    {
        return view('mavira.site.ndis-providers');
    }

    public function idWristband(): View
    {
        return view('mavira.site.id-wristband');
    }

    public function pricing(): View
    {
        return view('mavira.site.pricing', ['plans' => config('mavira.plans')]);
    }

    public function about(): View
    {
        return view('mavira.site.about');
    }

    /** A made-up participant, so visitors can see what a scan opens. No real data. */
    public function example(): View
    {
        return view('mavira.site.example');
    }

    public function security(): View
    {
        return view('mavira.site.security');
    }

    public function resources(): View
    {
        return view('mavira.site.resources');
    }

    public function privacy(): View
    {
        return view('mavira.site.privacy');
    }

    public function terms(): View
    {
        return view('mavira.site.terms');
    }

    public function contact(): View
    {
        return view('mavira.site.contact');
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

        return redirect()->route('mavira.site.contact')->with('status', "Thanks — we'll be in touch.");
    }
}
