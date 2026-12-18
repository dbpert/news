import AdminIconButton from '@/components/admin/admin-icon-button';
import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';
import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';

interface AdRow {
    id: number;
    name: string;
    slot_key: string;
    is_active: boolean;
    weight: number;
    impressions_count: number;
    clicks_count: number;
    ctr: number;
    click_url: string | null;
    image_url?: string | null;
}

interface AdsIndexProps {
    ads: AdRow[];
    slots: Record<string, string>;
}

function formatCtr(ctr: number): string {
    return `${Number(ctr ?? 0).toFixed(2)}%`;
}

function destroyAd(ad: AdRow) {
    if (!window.confirm(`Delete ad “${ad.name}”?`)) {
        return;
    }

    router.delete(`/admin/ads/${ad.id}`);
}

export default function AdsIndex({ ads, slots }: AdsIndexProps) {
    return (
        <AdminLayout title="Ads">
            <Head title="Admin — Ads" />

            <div className="mb-3 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-lg font-semibold">Ad creatives</h1>
                    <p className="text-sm text-neutral-600">
                        Manage slot assignments, rotation weights, and basic delivery metrics.
                    </p>
                </div>
                <Button size="sm" asChild>
                    <Link href="/admin/ads/create">New ad</Link>
                </Button>
            </div>

            <div className="overflow-x-auto rounded border border-neutral-300 bg-white">
                <table className="w-full min-w-[720px] border-collapse text-sm">
                    <thead>
                        <tr className="border-b border-neutral-200 bg-neutral-50 text-left text-xs uppercase tracking-wide text-neutral-600">
                            <th className="px-3 py-2 font-medium">Name</th>
                            <th className="px-3 py-2 font-medium">Slot</th>
                            <th className="px-3 py-2 font-medium">Active</th>
                            <th className="px-3 py-2 font-medium">Weight</th>
                            <th className="px-3 py-2 font-medium text-right">Impressions</th>
                            <th className="px-3 py-2 font-medium text-right">Clicks</th>
                            <th className="px-3 py-2 font-medium text-right">CTR</th>
                            <th className="px-3 py-2 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {ads.length === 0 ? (
                            <tr>
                                <td colSpan={8} className="px-3 py-6 text-center text-neutral-500">
                                    No ad creatives yet.
                                </td>
                            </tr>
                        ) : (
                            ads.map((ad) => (
                                <tr key={ad.id} className="border-b border-neutral-100 last:border-0">
                                    <td className="px-3 py-2 font-medium">{ad.name}</td>
                                    <td className="px-3 py-2 text-neutral-700">
                                        {slots[ad.slot_key] ?? ad.slot_key}
                                        <span className="block text-xs text-neutral-500">{ad.slot_key}</span>
                                    </td>
                                    <td className="px-3 py-2">
                                        <span
                                            className={`inline-block rounded px-1.5 py-0.5 text-xs font-medium ${
                                                ad.is_active ? 'bg-green-100 text-green-800' : 'bg-neutral-200 text-neutral-600'
                                            }`}
                                        >
                                            {ad.is_active ? 'Yes' : 'No'}
                                        </span>
                                    </td>
                                    <td className="px-3 py-2 tabular-nums text-neutral-700">{ad.weight}</td>
                                    <td className="px-3 py-2 text-right tabular-nums text-neutral-700">
                                        {ad.impressions_count ?? 0}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums text-neutral-700">
                                        {ad.clicks_count ?? 0}
                                    </td>
                                    <td className="px-3 py-2 text-right tabular-nums text-neutral-700">
                                        {formatCtr(ad.ctr)}
                                    </td>
                                    <td className="px-3 py-2 text-right">
                                        <div className="flex justify-end gap-1">
                                            <AdminIconButton
                                                label={`Edit ${ad.name}`}
                                                icon={Pencil}
                                                href={`/admin/ads/${ad.id}/edit`}
                                            />
                                            <AdminIconButton
                                                label={`Delete ${ad.name}`}
                                                icon={Trash2}
                                                tone="danger"
                                                onClick={() => destroyAd(ad)}
                                            />
                                        </div>
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
        </AdminLayout>
    );
}
