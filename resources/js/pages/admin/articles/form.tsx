import MostReadPicker, { type MostReadArticleOption } from '@/components/admin/most-read-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

interface CategoryOption {
    id: number;
    name: string;
}

interface ArticleFormModel {
    id: number;
    title: string;
    slug: string;
    dek: string | null;
    body: string;
    category_id: number;
    status: string;
    published_at: string | null;
    is_featured: boolean;
    is_breaking: boolean;
    hero_video_embed_url: string | null;
    seo_title: string | null;
    seo_description: string | null;
    hero_image_url?: string | null;
    hero_video_url?: string | null;
    most_read_articles?: MostReadArticleOption[];
}

interface LynceusGateStatus {
    slug: string;
    safe_slug: boolean;
    deployed: boolean;
}

interface ArticleFormProps {
    article: ArticleFormModel | null;
    categories: CategoryOption[];
    lynceus_gate?: LynceusGateStatus | null;
}

const statusOptions = [
    { value: 'draft', label: 'Draft' },
    { value: 'scheduled', label: 'Scheduled' },
    { value: 'published', label: 'Published' },
];

function toDatetimeLocalValue(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const date = new Date(iso);
    const pad = (part: number) => String(part).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export default function ArticleForm({ article, categories, lynceus_gate = null }: ArticleFormProps) {
    const isEditing = article !== null;

    const { data, setData, post, processing, errors } = useForm({
        title: article?.title ?? '',
        slug: article?.slug ?? '',
        dek: article?.dek ?? '',
        body: article?.body ?? '',
        category_id: article?.category_id ? String(article.category_id) : categories[0] ? String(categories[0].id) : '',
        status: article?.status ?? 'draft',
        published_at: toDatetimeLocalValue(article?.published_at ?? null),
        published_timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
        is_featured: article?.is_featured ?? false,
        is_breaking: article?.is_breaking ?? false,
        hero_image: null as File | null,
        hero_video: null as File | null,
        hero_video_embed_url: article?.hero_video_embed_url ?? '',
        seo_title: article?.seo_title ?? '',
        seo_description: article?.seo_description ?? '',
        remove_hero_image: false,
        remove_hero_video: false,
        most_read_ids: (article?.most_read_articles ?? []).map((item) => item.id),
        _method: isEditing ? 'put' : undefined,
    });
    const [most_read_articles, setMostReadArticles] = useState<MostReadArticleOption[]>(article?.most_read_articles ?? []);
    const gateForm = useForm({
        gate_zip: null as File | null,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        if (isEditing) {
            post(`/admin/articles/${article.id}`, { forceFormData: true });
            return;
        }

        post('/admin/articles', { forceFormData: true });
    };

    return (
        <AdminLayout title={isEditing ? 'Edit article' : 'New article'}>
            <Head title={isEditing ? `Admin — Edit: ${article.title}` : 'Admin — New article'} />

            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h1 className="text-lg font-semibold">{isEditing ? 'Edit article' : 'New article'}</h1>
                <Button size="sm" variant="outline" asChild>
                    <Link href="/admin/articles">Back to list</Link>
                </Button>
            </div>

            <form onSubmit={submit} className="space-y-4 rounded border border-neutral-300 bg-white p-4">
                <div className="grid gap-3 md:grid-cols-2">
                    <div className="grid gap-1 md:col-span-2">
                        <Label htmlFor="title">Title</Label>
                        <Input id="title" value={data.title} onChange={(e) => setData('title', e.target.value)} required />
                        <InputError message={errors.title} />
                    </div>

                    <div className="grid gap-1">
                        <Label htmlFor="slug">Slug</Label>
                        <Input id="slug" value={data.slug} onChange={(e) => setData('slug', e.target.value)} placeholder="Auto from title if empty" />
                        <InputError message={errors.slug} />
                    </div>

                    <div className="grid gap-1">
                        <Label htmlFor="category_id">Category</Label>
                        <select
                            id="category_id"
                            value={data.category_id}
                            onChange={(e) => setData('category_id', e.target.value)}
                            className="h-9 w-full rounded-md border border-neutral-300 bg-white px-2 text-sm"
                            required
                        >
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </select>
                        <InputError message={errors.category_id} />
                    </div>

                    <div className="grid gap-1 md:col-span-2">
                        <Label htmlFor="dek">Dek</Label>
                        <Input id="dek" value={data.dek} onChange={(e) => setData('dek', e.target.value)} />
                        <InputError message={errors.dek} />
                    </div>

                    <div className="grid gap-1 md:col-span-2">
                        <Label htmlFor="body">Body</Label>
                        <textarea
                            id="body"
                            value={data.body}
                            onChange={(e) => setData('body', e.target.value)}
                            required
                            rows={14}
                            className="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm font-mono"
                        />
                        <InputError message={errors.body} />
                    </div>

                    <div className="grid gap-1">
                        <Label htmlFor="status">Status</Label>
                        <select
                            id="status"
                            value={data.status}
                            onChange={(e) => {
                                const status = e.target.value;
                                if (status === 'published' && !data.published_at) {
                                    setData({
                                        ...data,
                                        status,
                                        published_at: toDatetimeLocalValue(new Date().toISOString()),
                                    });
                                    return;
                                }
                                setData('status', status);
                            }}
                            className="h-9 w-full rounded-md border border-neutral-300 bg-white px-2 text-sm"
                        >
                            {statusOptions.map((opt) => (
                                <option key={opt.value} value={opt.value}>
                                    {opt.label}
                                </option>
                            ))}
                        </select>
                        <InputError message={errors.status} />
                    </div>

                    <div className="grid gap-1">
                        <Label htmlFor="published_at">Published at</Label>
                        <Input
                            id="published_at"
                            type="datetime-local"
                            value={data.published_at}
                            onChange={(e) => setData('published_at', e.target.value)}
                        />
                        <p className="text-xs text-neutral-500">
                            Empty + Published uses the current time. A future date with Published is shown now; use Scheduled to hold it.
                        </p>
                        <InputError message={errors.published_at} />
                    </div>

                    <div className="flex flex-wrap items-center gap-4 md:col-span-2">
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox checked={data.is_featured} onCheckedChange={(v) => setData('is_featured', v === true)} />
                            Featured
                        </label>
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox checked={data.is_breaking} onCheckedChange={(v) => setData('is_breaking', v === true)} />
                            Breaking
                        </label>
                    </div>
                </div>

                <fieldset className="space-y-3 border-t border-neutral-200 pt-3">
                    <legend className="text-sm font-medium">Hero media</legend>

                    {isEditing && article.hero_image_url ? (
                        <div className="flex flex-wrap items-center gap-3">
                            <img src={article.hero_image_url} alt="" className="h-16 w-auto rounded border border-neutral-200 object-cover" />
                            <label className="flex items-center gap-2 text-sm text-neutral-700">
                                <Checkbox checked={data.remove_hero_image} onCheckedChange={(v) => setData('remove_hero_image', v === true)} />
                                Remove hero image
                            </label>
                        </div>
                    ) : null}

                    <div className="grid gap-1">
                        <Label htmlFor="hero_image">Hero image</Label>
                        <Input
                            id="hero_image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,image/avif,.jpg,.jpeg,.png,.webp,.avif"
                            onChange={(e) => setData('hero_image', e.target.files?.[0] ?? null)}
                        />
                        <p className="text-xs text-neutral-500">JPG, PNG, WebP, or AVIF · max 5 MB</p>
                        <InputError message={errors.hero_image} />
                    </div>

                    {isEditing && article.hero_video_url ? (
                        <div className="flex flex-wrap items-center gap-3">
                            <a href={article.hero_video_url} className="text-sm text-blue-700 underline" target="_blank" rel="noreferrer">
                                Current hero video
                            </a>
                            <label className="flex items-center gap-2 text-sm text-neutral-700">
                                <Checkbox checked={data.remove_hero_video} onCheckedChange={(v) => setData('remove_hero_video', v === true)} />
                                Remove hero video
                            </label>
                        </div>
                    ) : null}

                    <div className="grid gap-1">
                        <Label htmlFor="hero_video">Hero video</Label>
                        <Input
                            id="hero_video"
                            type="file"
                            accept="video/mp4,video/webm,video/quicktime"
                            onChange={(e) => setData('hero_video', e.target.files?.[0] ?? null)}
                        />
                        <InputError message={errors.hero_video} />
                    </div>

                    <div className="grid gap-1">
                        <Label htmlFor="hero_video_embed_url">Hero video embed URL</Label>
                        <Input
                            id="hero_video_embed_url"
                            type="url"
                            value={data.hero_video_embed_url}
                            onChange={(e) => setData('hero_video_embed_url', e.target.value)}
                            placeholder="YouTube or Vimeo URL"
                        />
                        <InputError message={errors.hero_video_embed_url} />
                    </div>
                </fieldset>

                <fieldset className="space-y-3 border-t border-neutral-200 pt-3">
                    <legend className="text-sm font-medium">SEO</legend>
                    <div className="grid gap-1">
                        <Label htmlFor="seo_title">SEO title</Label>
                        <Input id="seo_title" value={data.seo_title} onChange={(e) => setData('seo_title', e.target.value)} />
                        <InputError message={errors.seo_title} />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="seo_description">SEO description</Label>
                        <textarea
                            id="seo_description"
                            value={data.seo_description}
                            onChange={(e) => setData('seo_description', e.target.value)}
                            rows={3}
                            className="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm"
                        />
                        <InputError message={errors.seo_description} />
                    </div>
                </fieldset>

                {isEditing ? (
                    <MostReadPicker
                        articleId={article.id}
                        selected={most_read_articles}
                        error={errors.most_read_ids}
                        onChange={(articles) => {
                            setMostReadArticles(articles);
                            setData(
                                'most_read_ids',
                                articles.map((item) => item.id),
                            );
                        }}
                    />
                ) : null}

                <div className="flex items-center gap-2 border-t border-neutral-200 pt-3">
                    <Button type="submit" disabled={processing}>
                        {isEditing ? 'Save changes' : 'Create article'}
                    </Button>
                </div>
            </form>

            {isEditing && lynceus_gate ? (
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        gateForm.post(`/admin/articles/${article.id}/lynceus-gate`, { forceFormData: true });
                    }}
                    className="mt-4 space-y-3 rounded border border-neutral-300 bg-white p-4"
                >
                    <h2 className="text-sm font-medium">Lynceus campaign zip</h2>
                    <p className="text-xs text-neutral-500">
                        Unpacks into <code>lynceus-gate/{lynceus_gate.slug}/</code>. Save the article first if you changed the slug.
                    </p>
                    <p className="text-sm text-neutral-700">
                        {lynceus_gate.deployed ? 'Gate is deployed for this slug.' : 'Gate is not deployed for this slug.'}
                    </p>
                    {!lynceus_gate.safe_slug ? (
                        <p className="text-sm text-red-700">This slug cannot be used as a gate folder. Use lowercase letters, numbers, and hyphens.</p>
                    ) : (
                        <>
                            <div className="grid gap-1">
                                <Label htmlFor="gate_zip">Campaign zip</Label>
                                <Input
                                    id="gate_zip"
                                    type="file"
                                    accept=".zip,application/zip"
                                    onChange={(e) => gateForm.setData('gate_zip', e.target.files?.[0] ?? null)}
                                />
                                <InputError message={gateForm.errors.gate_zip} />
                            </div>
                            <Button type="submit" disabled={gateForm.processing || gateForm.data.gate_zip === null}>
                                Upload and unpack
                            </Button>
                        </>
                    )}
                </form>
            ) : null}
        </AdminLayout>
    );
}