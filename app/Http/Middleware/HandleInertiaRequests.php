<?php

namespace App\Http\Middleware;

use App\Models\AdCreative;
use App\Models\Category;
use App\Support\AdSlots;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->value,
                    'can_access_admin' => $user->canAccessAdmin(),
                    'is_admin' => $user->isAdmin(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'nav_categories' => fn () => Category::query()
                ->where('is_nav', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'slug']),
            'ads' => fn () => $this->activeAdsBySlot(),
        ];
    }

    /**
     * @return array<string, array<string, mixed>|null>
     */
    private function activeAdsBySlot(): array
    {
        $ads = [];

        foreach (AdSlots::keys() as $slot) {
            $creative = AdCreative::pickForSlot($slot);

            $ads[$slot] = $creative ? [
                'id' => $creative->id,
                'name' => $creative->name,
                'slot_key' => $creative->slot_key,
                'image_url' => $creative->image_url,
                'media_kind' => $creative->media_kind,
                'html_payload' => $creative->html_payload,
                'click_url' => $creative->click_url,
            ] : null;
        }

        return $ads;
    }
}
