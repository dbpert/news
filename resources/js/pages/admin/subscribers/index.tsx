import AdminIconButton, { AdminToolbarButton } from '@/components/admin/admin-icon-button';
import PublicPagination from '@/components/public-pagination';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import { paginatorData } from '@/lib/pagination';
import { type Paginated } from '@/types';
import { Head, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { FormEvent, useState } from 'react';

interface SubscriberRow {
    id: number;
    email: string;
    source: string | null;
    confirmed_at: string | null;
    unsubscribed_at: string | null;
    created_at: string;
}

interface SubscribersIndexProps {
    subscribers: Paginated<SubscriberRow>;
    filters: {
        active_only: boolean;
    };
}

function formatDateTime(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Date(value).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

export default function SubscribersIndex({ subscribers, filters }: SubscribersIndexProps) {
    const rows = paginatorData(subscribers);
    const [activeOnly, setActiveOnly] = useState(filters.active_only ?? false);

    const applyFilter = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            '/admin/subscribers',
            { active_only: activeOnly ? 1 : undefined },
            { preserveState: true, replace: true },
        );
    };

    const exportHref =
        activeOnly ? '/admin/subscribers/export?active_only=1' : '/admin/subscribers/export';

    return (
        <AdminLayout title="Subscribers">
            <Head title="Admin — Subscribers" />

            <div className="mb-3 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-lg font-semibold">Newsletter subscribers</h1>
                    <p className="text-sm text-neutral-600">Export and review subscription activity.</p>
                </div>
                <AdminIconButton label="Export CSV" icon={Download} href={exportHref} external />
            </div>

            <form onSubmit={applyFilter} className="mb-3 flex flex-wrap items-center gap-3 rounded border border-neutral-300 bg-white p-3">
                <label className="flex items-center gap-2 text-sm">
                    <Checkbox checked={activeOnly} onCheckedChange={(v) => setActiveOnly(v === true)} id="active-only" />
                    <Label htmlFor="active-only" className="font-normal">
                        Active only (not unsubscribed)
                    </Label>
                </label>
                <AdminToolbarButton type="submit">Apply</AdminToolbarButton>
            </form>

            <div className="overflow-x-auto rounded border border-neutral-300 bg-white">
                <table className="w-full min-w-[720px] border-collapse text-sm">
                    <thead>
                        <tr className="border-b border-neutral-200 bg-neutral-50 text-left text-xs uppercase tracking-wide text-neutral-600">
                            <th className="px-3 py-2 font-medium">Email</th>
                            <th className="px-3 py-2 font-medium">Source</th>
                            <th className="px-3 py-2 font-medium">Confirmed</th>
                            <th className="px-3 py-2 font-medium">Unsubscribed</th>
                            <th className="px-3 py-2 font-medium">Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.length === 0 ? (
                            <tr>
                                <td colSpan={5} className="px-3 py-6 text-center text-neutral-500">
                                    No subscribers found.
                                </td>
                            </tr>
                        ) : (
                            rows.map((subscriber) => (
                                <tr key={subscriber.id} className="border-b border-neutral-100 last:border-0">
                                    <td className="px-3 py-2 font-medium">{subscriber.email}</td>
                                    <td className="px-3 py-2 text-neutral-700">{subscriber.source ?? '—'}</td>
                                    <td className="px-3 py-2 text-neutral-700">{formatDateTime(subscriber.confirmed_at)}</td>
                                    <td className="px-3 py-2 text-neutral-700">{formatDateTime(subscriber.unsubscribed_at)}</td>
                                    <td className="px-3 py-2 text-neutral-700">{formatDateTime(subscriber.created_at)}</td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            <PublicPagination paginator={subscribers} />
        </AdminLayout>
    );
}