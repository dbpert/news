<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdCreative;
use App\Support\AdMedia;
use App\Support\AdSlots;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdCreativeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/ads/index', [
            'ads' => AdCreative::query()->latest()->get(),
            'slots' => AdSlots::labels(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/ads/form', [
            'ad' => null,
            'slots' => AdSlots::labels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        AdCreative::query()->create($this->validated($request));

        return redirect()
            ->route('admin.ads.index')
            ->with('success', 'Ad creative created.');
    }

    public function edit(AdCreative $ad): Response
    {
        return Inertia::render('admin/ads/form', [
            'ad' => $ad,
            'slots' => AdSlots::labels(),
        ]);
    }

    public function update(Request $request, AdCreative $ad): RedirectResponse
    {
        $ad->update($this->validated($request, $ad));

        return redirect()
            ->route('admin.ads.index')
            ->with('success', 'Ad creative updated.');
    }

    public function destroy(AdCreative $ad): RedirectResponse
    {
        if ($ad->image_path) {
            Storage::disk('public')->delete($ad->image_path);
        }

        $ad->delete();

        return redirect()
            ->route('admin.ads.index')
            ->with('success', 'Ad creative deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?AdCreative $ad = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slot_key' => ['required', Rule::in(AdSlots::keys())],
            'click_url' => ['nullable', 'url', 'max:500'],
            'html_payload' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'weight' => ['nullable', 'integer', 'min:1', 'max:100'],
            'image' => ['nullable', 'file', 'mimes:'.implode(',', AdMedia::extensions()), 'max:'.AdMedia::MAX_KILOBYTES],
            'remove_image' => ['boolean'],
        ]);

        $payload = [
            'name' => $data['name'],
            'slot_key' => $data['slot_key'],
            'click_url' => $data['click_url'] ?? null,
            'html_payload' => $data['html_payload'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'weight' => $data['weight'] ?? 1,
        ];

        if ($request->boolean('remove_image') && $ad?->image_path) {
            Storage::disk('public')->delete($ad->image_path);
            $payload['image_path'] = null;
        }

        if ($request->hasFile('image')) {
            if ($ad?->image_path) {
                Storage::disk('public')->delete($ad->image_path);
            }
            $payload['image_path'] = $request->file('image')->store('ads', 'public');
            // Image creatives should not keep seed/demo HTML placeholders.
            if (! filled($data['html_payload'] ?? null)) {
                $payload['html_payload'] = null;
            }
        }

        return $payload;
    }
}
