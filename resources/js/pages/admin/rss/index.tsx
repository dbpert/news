import AdminIconButton, { AdminToolbarButton } from '@/components/admin/admin-icon-button';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, RefreshCw, Trash2, X } from 'lucide-react';
import { FormEventHandler, useMemo, useState } from 'react';

interface CategoryOption {
    id: number;
    name: string;
    slug: string;
    is_nav?: boolean;
}

interface FeedRow {
    id: number;
    name: string;
    url: string;
    is_enabled: boolean;
    default_category_id: number | null;
    default_category?: { id: number; name: string } | null;
    category_ids: number[];
    categories: { id: number; name: string; slug: string }[];
    articles_count: number;
    last_fetched_at: string | null;
    last_error: string | null;
}

interface RssIndexProps {
    feeds: FeedRow[];
    categories: CategoryOption[];
}

function formatFetchedAt(value: string | null): string {
    if (!value) {
        return 'Never';
    }

    return new Date(value).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function FeedForm({
    feed,
    categories,
    onCancel,
}: {
    feed: FeedRow | null;
    categories: CategoryOption[];
    onCancel: () => void;
}) {
    const isEditing = feed !== null;
    const form = useForm({
        name: feed?.name ?? '',
        url: feed?.url ?? '',
        is_enabled: feed?.is_enabled ?? true,
        default_category_id: feed?.default_category_id ?? (null as number | null),
        category_ids: feed?.category_ids ?? ([] as number[]),
    });

    const toggleCategory = (id: number, checked: boolean) => {
        form.setData(
            'category_ids',
            checked ? [...form.data.category_ids, id] : form.data.category_ids.filter((value) => value !== id),
        );
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (isEditing) {
            form.put(`/admin/rss/${feed.id}`, { onSuccess: () => onCancel() });
            return;
        }

        form.post('/admin/rss', {
            onSuccess: () => {
                form.reset();
                onCancel();
            },
        });
    };

    return (
        <form onSubmit={submit} className="space-y-3 rounded border border-neutral-300 bg-white p-3">
            <div className="flex items-center justify-between gap-2">
                <p className="text-xs font-medium uppercase tracking-wide text-neutral-500">
                    {isEditing ? `Edit feed #${feed.id}` : 'New RSS feed'}
                </p>
                <AdminIconButton label="Close" icon={X} tone="ghost" onClick={onCancel} />
            </div>

            <div className="grid gap-3 md:grid-cols-2">
                <div className="grid gap-1">
                    <Label className="text-xs">Name</Label>
                    <Input
                        className="h-8 text-sm"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        required
                    />
                    <InputError message={form.errors.name} />
                </div>
                <div className="grid gap-1">
                    <Label className="text-xs">Feed URL</Label>
                    <Input
                        className="h-8 text-sm"
                        type="url"
                        value={form.data.url}
                        onChange={(e) => form.setData('url', e.target.value)}
                        required
                    />
                    <InputError message={form.errors.url} />
                </div>
            </div>

            <div className="grid gap-3 md:grid-cols-2">
                <div className="grid gap-1">
                    <Label className="text-xs">Default category</Label>
                    <select
                        className="h-8 rounded-md border border-neutral-300 bg-neutral-50 px-2 text-sm text-neutral-900"
                        value={form.data.default_category_id ?? ''}
                        onChange={(e) =>
                            form.setData('default_category_id', e.target.value ? Number(e.target.value) : null)
                        }
                    >
                        <option value="">None</option>
                        {categories.map((category) => (
                            <option key={category.id} value={category.id}>
                                {category.name}
                            </option>
                        ))}
                    </select>
                    <InputError message={form.errors.default_category_id} />
                </div>
                <label className="flex items-center gap-2 self-end pb-1 text-sm">
                    <Checkbox
                        checked={form.data.is_enabled}
                        onCheckedChange={(v) => form.setData('is_enabled', v === true)}
                    />
                    Enabled (included in 3-hour ingest)
                </label>
            </div>

            <div>
                <p className="mb-2 text-xs font-medium uppercase tracking-wide text-neutral-500">
                    Topics allowed for this feed
                </p>
                <div className="grid gap-2 sm:grid-cols-2 md:grid-cols-3">
                    {categories.map((category) => {
                        const checked = form.data.category_ids.includes(category.id);
                        return (
                            <label key={category.id} className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={checked}
                                    onCheckedChange={(v) => toggleCategory(category.id, v === true)}
                                />
                                <span>
                                    {category.name}
                                    <span className="ml-1 text-xs text-neutral-500">/{category.slug}</span>
                                </span>
                            </label>
                        );
                    })}
                </div>
                <InputError message={form.errors.category_ids} />
            </div>

            <div className="flex justify-end gap-2">
                <AdminToolbarButton type="button" onClick={onCancel}>
                    Cancel
                </AdminToolbarButton>
                <Button type="submit" size="sm" className="h-8" disabled={form.processing}>
                    {isEditing ? 'Save feed' : 'Add feed'}
                </Button>
            </div>
        </form>
    );
}

function AddCategoryInline({ feedId, onDone }: { feedId: number; onDone: () => void }) {
    const form = useForm({
        name: '',
        is_nav: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        form.post(`/admin/rss/${feedId}/categories`, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onDone();
            },
        });
    };

    return (
        <form
            onSubmit={submit}
            className="mt-2 flex flex-wrap items-end gap-2 rounded border border-dashed border-neutral-300 bg-neutral-50 p-2"
        >
            <div className="grid gap-1">
                <Label className="text-xs">Add category</Label>
                <Input
                    className="h-8 w-48 text-sm"
                    value={form.data.name}
                    onChange={(e) => form.setData('name', e.target.value)}
                    placeholder="New topic name"
                    required
                />
                <InputError message={form.errors.name} />
            </div>
            <label className="flex items-center gap-2 pb-1 text-xs">
                <Checkbox checked={form.data.is_nav} onCheckedChange={(v) => form.setData('is_nav', v === true)} />
                Show in nav
            </label>
            <Button type="submit" size="sm" className="h-8" disabled={form.processing}>
                Create & enable
            </Button>
        </form>
    );
}

export default function RssIndex({ feeds, categories }: RssIndexProps) {
    const [showCreate, setShowCreate] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);
    const [categoryForFeedId, setCategoryForFeedId] = useState<number | null>(null);

    const editingFeed = useMemo(() => feeds.find((feed) => feed.id === editingId) ?? null, [feeds, editingId]);

    return (
        <AdminLayout title="RSS">
            <Head title="Admin — RSS" />

            <div className="mb-3 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-lg font-semibold">RSS feeds</h1>
                    <p className="text-sm text-neutral-600">
                        Wire ingest every 3 hours. Items publish immediately with source attribution. Deduped by
                        canonical URL and same-day title.
                    </p>
                </div>
                <Button
                    size="sm"
                    type="button"
                    onClick={() => {
                        setShowCreate(true);
                        setEditingId(null);
                    }}
                >
                    Add feed
                </Button>
            </div>

            {showCreate ? (
                <div className="mb-4">
                    <FeedForm feed={null} categories={categories} onCancel={() => setShowCreate(false)} />
                </div>
            ) : null}

            <div className="space-y-3">
                {feeds.map((feed) => (
                    <div key={feed.id} className="rounded border border-neutral-300 bg-white px-3 py-2">
                        {editingId === feed.id && editingFeed ? (
                            <FeedForm feed={editingFeed} categories={categories} onCancel={() => setEditingId(null)} />
                        ) : (
                            <>
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {feed.name}
                                            <span
                                                className={`ml-2 inline-block rounded px-1.5 py-0.5 text-xs font-medium ${
                                                    feed.is_enabled
                                                        ? 'bg-green-100 text-green-800'
                                                        : 'bg-neutral-200 text-neutral-600'
                                                }`}
                                            >
                                                {feed.is_enabled ? 'Enabled' : 'Disabled'}
                                            </span>
                                        </p>
                                        <p className="truncate text-xs text-neutral-600">{feed.url}</p>
                                        <p className="mt-1 text-xs text-neutral-600">
                                            Articles: {feed.articles_count} · Last fetch:{' '}
                                            {formatFetchedAt(feed.last_fetched_at)}
                                            {feed.default_category ? ` · Default: ${feed.default_category.name}` : ''}
                                        </p>
                                        <p className="mt-1 text-xs text-neutral-600">
                                            Topics:{' '}
                                            {feed.categories.length
                                                ? feed.categories.map((c) => c.name).join(', ')
                                                : 'none selected'}
                                        </p>
                                        {feed.last_error ? (
                                            <p className="mt-1 text-xs text-red-700">Error: {feed.last_error}</p>
                                        ) : null}
                                    </div>
                                    <div className="flex gap-1">
                                        <AdminIconButton
                                            label={`Fetch ${feed.name}`}
                                            icon={RefreshCw}
                                            onClick={() => router.post(`/admin/rss/${feed.id}/fetch`)}
                                        />
                                        <AdminIconButton
                                            label={`Edit ${feed.name}`}
                                            icon={Pencil}
                                            onClick={() => {
                                                setEditingId(feed.id);
                                                setShowCreate(false);
                                            }}
                                        />
                                        <AdminIconButton
                                            label={`Delete ${feed.name}`}
                                            icon={Trash2}
                                            tone="danger"
                                            onClick={() => {
                                                if (window.confirm(`Remove feed “${feed.name}”?`)) {
                                                    router.delete(`/admin/rss/${feed.id}`);
                                                }
                                            }}
                                        />
                                    </div>
                                </div>

                                <div className="mt-2">
                                    <AdminToolbarButton
                                        type="button"
                                        onClick={() =>
                                            setCategoryForFeedId(categoryForFeedId === feed.id ? null : feed.id)
                                        }
                                    >
                                        {categoryForFeedId === feed.id ? 'Hide add category' : 'Add category'}
                                    </AdminToolbarButton>
                                    {categoryForFeedId === feed.id ? (
                                        <AddCategoryInline feedId={feed.id} onDone={() => setCategoryForFeedId(null)} />
                                    ) : null}
                                </div>
                            </>
                        )}
                    </div>
                ))}

                {feeds.length === 0 && !showCreate ? (
                    <p className="text-sm text-neutral-500">
                        No feeds yet. Add a public RSS/Atom URL to start ingesting.
                    </p>
                ) : null}
            </div>
        </AdminLayout>
    );
}
