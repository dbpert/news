<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $subscriber = NewsletterSubscriber::query()->firstOrNew([
            'email' => strtolower($validated['email']),
        ]);

        $subscriber->source = $subscriber->exists ? $subscriber->source : 'site';
        $subscriber->confirmed_at = $subscriber->confirmed_at ?? now();
        $subscriber->unsubscribed_at = null;
        $subscriber->save();

        return back()->with('success', 'You are subscribed to the Worldframe newsletter.');
    }
}
