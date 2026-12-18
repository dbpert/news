<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends Controller
{
    public function index(Request $request): Response
    {
        $subscribers = NewsletterSubscriber::query()
            ->when($request->boolean('active_only'), fn ($q) => $q->whereNull('unsubscribed_at'))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('admin/subscribers/index', [
            'subscribers' => $subscribers,
            'filters' => [
                'active_only' => $request->boolean('active_only'),
            ],
        ]);
    }

    public function export(): StreamedResponse
    {
        $filename = 'worldframe-subscribers-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['email', 'source', 'confirmed_at', 'unsubscribed_at', 'created_at']);

            NewsletterSubscriber::query()
                ->orderBy('id')
                ->chunk(200, function ($chunk) use ($handle) {
                    foreach ($chunk as $subscriber) {
                        fputcsv($handle, [
                            $subscriber->email,
                            $subscriber->source,
                            optional($subscriber->confirmed_at)?->toDateTimeString(),
                            optional($subscriber->unsubscribed_at)?->toDateTimeString(),
                            optional($subscriber->created_at)?->toDateTimeString(),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
