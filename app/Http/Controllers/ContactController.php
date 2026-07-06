<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Public contact form on the marketing site. Submissions are stored for
 * follow-up and logged on receipt.
 */
class ContactController extends Controller
{
    public function show(): View
    {
        return view('pages.contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['required', 'email', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:64'],
            'service' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $contact = ContactMessage::create($data);

        Log::info('Contact form submission', [
            'id'      => $contact->id,
            'email'   => $contact->email,
            'company' => $contact->company,
            'service' => $contact->service,
        ]);

        return redirect()
            ->route('contact')
            ->with('status', 'Thanks for reaching out — we’ll get back to you within one business day.');
    }
}
