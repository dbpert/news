<?php

namespace App\Http\Controllers;

use App\Models\AdCreative;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class AdTrackingController extends Controller
{
    public function impression(AdCreative $ad): Response
    {
        if ($ad->is_active) {
            $ad->increment('impressions_count');
        }

        return response()->noContent();
    }

    public function click(AdCreative $ad): RedirectResponse
    {
        $destination = $ad->click_url;

        if (! $ad->is_active || ! filled($destination)) {
            return redirect()->to('/');
        }

        $ad->increment('clicks_count');

        return redirect()->away($destination);
    }
}
