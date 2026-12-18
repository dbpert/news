import AdminIconButton, { AdminToolbarButton } from '@/components/admin/admin-icon-button';
import PublicPagination from '@/components/public-pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import { paginatorData } from '@/lib/pagination';
import { type Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { FormEvent, useState } from 'react';

interface ArticleRow {
    id: number;
    title: string;
    status: string;
    published_at: string | null;
    category?: { id: number; name: string } | null;
}

interface ArticlesIndexProps {
    articles: Paginated<ArticleRow>;
    filters: {
        q: string;
        status: string;
    };
}

const statusOptions = [
    { value: '', label: 'All statuses' },
    { value: 'draft', label: 'Draft' },
    { value: 'scheduled', label: 'Scheduled' },
    { value: 'published', label: 'Published' },
];

function formatDateTime(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Date(value).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function destroyArticle(id: number, title: string) {
    if (!window.confirm(`Delete “${title}”? This cannot be undone.`)) {
        return;
    }

    router.delete(`/admin/articles/${id}`);
}

export default function ArticlesIndex({ articles, filters }: ArticlesIndexProps) {
    const rows = paginatorData(articles);
    const [q, setQ] = useState(filters.q ?? '');
    const [status, setStatus] = useState(filters.status ?? '');

    const applyFilters = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            '/admin/articles',
            { q: q || undefined, status: status || undefined },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminLayout title="Articles">
            <Head title="Admin — Articles" />

            <div className="mb-3 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-lg font-semibold">Articles</h1>
                    <p className="text-sm text-neutral-600">Manage stories, publication schedule, and hero media.</p>
                </div>
                <Button size="sm" asChild>
                    <Link href="/admin/articles/create">New article</Link>
                </Button>
            </div>

            <form onSubmit={applyFilters} className="mb-3 flex flex-wrap items-end gap-3 rounded border border-neutral-300 bg-white p-3">
                <div className="grid gap-1">
                    <Label htmlFor="filter-q" className="text-xs">
                        Search
                    </Label>
                    <Input
                        id="filter-q"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        placeholder="Title or slug…"
                        className="h-8 w-56 text-sm"
                    />
                </div>
                <div className="grid gap-1">
                    <Label htmlFor="filter-status" className="text-xs">
                        Status
                    </Label>
                    <select
                        id="filter-status"
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="h-8 rounded-md border border-neutral-300 bg-neutral-50 px-2 text-sm text-neutral-900"
                    >
                        {statusOptions.map((opt) => (
                            <option key={opt.value || 'all'} value={opt.value}>
                                {opt.label}
                            </option>
                        ))}
                    </select>
                </div>
                <AdminToolbarButton type="submit">Filter</AdminToolbarButton>
            </form>

            <div className="overflow-x-auto rounded border border-neutral-300 bg-white">
                <table className="w-full min-w-[640px] border-collapse text-sm">
                    <thead>
                        <tr className="border-b border-neutral-200 bg-neutral-50 text-left text-xs uppercase tracking-wide text-neutral-600">
                            <th className="px-3 py-2 font-medium">Title</th>
                            <th className="px-3 py-2 font-medium">Category</th>
                            <th className="px-3 py-2 font-medium">Status</th>
                            <th className="px-3 py-2 font-medium">Published</th>
                            <th className="px-3 py-2 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.length === 0 ? (
                            <tr>
                                <td colSpan={5} className="px-3 py-6 text-center text-neutral-500">
                                    No articles match your filters.
                                </td>
                            </tr>
                        ) : (
                            rows.map((article) => (
                                <tr key={article.id} className="border-b border-neutral-100 last:border-0">
                                    <td className="max-w-xs px-3 py-2 font-medium">{article.title}</td>
                                    <td className="px-3 py-2 text-neutral-700">{article.category?.name ?? '—'}</td>
                                    <td className="px-3 py-2 capitalize text-neutral-700">{article.status}</td>
                                    <td className="px-3 py-2 text-neutral-700">{formatDateTime(article.published_at)}</td>
                                    <td className="px-3 py-2 text-right">
                                        <div className="flex justify-end gap-1">
                                            <AdminIconButton
                                                label={`Edit ${article.title}`}
                                                icon={Pencil}
                                                href={`/admin/articles/${article.id}/edit`}
                                            />
                                            <AdminIconButton
                                                label={`Delete ${article.title}`}
                                                icon={Trash2}
                                                tone="danger"
                                                onClick={() => destroyArticle(article.id, article.title)}
                                            />
                                        </div>
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            <PublicPagination paginator={articles} />
        </AdminLayout>
    );
}