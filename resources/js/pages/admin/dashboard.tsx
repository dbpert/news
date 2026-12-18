import AdminLayout from '@/layouts/admin-layout';
import { Head } from '@inertiajs/react';

interface DashboardStats {
    articles: number;
    published: number;
    categories: number;
    ads: number;
    subscribers: number;
}

interface DashboardProps {
    stats: DashboardStats;
}

const statCards: { key: keyof DashboardStats; label: string }[] = [
    { key: 'articles', label: 'Articles (total)' },
    { key: 'published', label: 'Published' },
    { key: 'categories', label: 'Categories' },
    { key: 'ads', label: 'Active ads' },
    { key: 'subscribers', label: 'Active subscribers' },
];

export default function AdminDashboard({ stats }: DashboardProps) {
    return (
        <AdminLayout title="Dashboard">
            <Head title="Admin — Dashboard" />

            <div className="mb-3">
                <h1 className="text-lg font-semibold">Dashboard</h1>
                <p className="text-sm text-neutral-600">Overview of editorial and audience metrics.</p>
            </div>

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                {statCards.map(({ key, label }) => (
                    <div key={key} className="rounded border border-neutral-300 bg-white px-3 py-2.5">
                        <p className="text-xs font-medium uppercase tracking-wide text-neutral-500">{label}</p>
                        <p className="mt-1 text-2xl font-semibold tabular-nums">{stats[key]}</p>
                    </div>
                ))}
            </div>
        </AdminLayout>
    );
}