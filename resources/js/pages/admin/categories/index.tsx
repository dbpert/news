import AdminIconButton from '@/components/admin/admin-icon-button';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Trash2, X } from 'lucide-react';
import { type FormEventHandler, type ReactNode, useState } from 'react';

interface CategoryRow {
    id: number;
    name: string;
    slug: string;
    sort_order: number;
    is_nav: boolean;
}

interface CategoriesIndexProps {
    categories: CategoryRow[];
}

function FieldGroup({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
    return (
        <div className="grid gap-0.5">
            <Label className="text-xs">{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

function CategoryEditForm({ category, onCancel }: { category: CategoryRow; onCancel: () => void }) {
    const { data, setData, put, processing, errors } = useForm({
        name: category.name,
        slug: category.slug,
        sort_order: category.sort_order,
        is_nav: category.is_nav,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put(`/admin/categories/${category.id}`, { preserveScroll: true, onSuccess: () => onCancel() });
    };

    return (
        <form onSubmit={submit} className="mt-2 grid gap-2 rounded border border-neutral-200 bg-neutral-50 p-2 md:grid-cols-6 md:items-end">
            <FieldGroup label="Name" error={errors.name}>
                <Input className="h-8 text-sm" value={data.name} onChange={(e) => setData('name', e.target.value)} required />
            </FieldGroup>
            <FieldGroup label="Slug" error={errors.slug}>
                <Input className="h-8 text-sm" value={data.slug} onChange={(e) => setData('slug', e.target.value)} />
            </FieldGroup>
            <FieldGroup label="Sort" error={errors.sort_order}>
                <Input
                    type="number"
                    min={0}
                    className="h-8 text-sm"
                    value={data.sort_order}
                    onChange={(e) => setData('sort_order', Number(e.target.value))}
                />
            </FieldGroup>
            <div className="flex items-center gap-2 pb-1">
                <Checkbox id={`edit-nav-${category.id}`} checked={data.is_nav} onCheckedChange={(v) => setData('is_nav', v === true)} />
                <Label htmlFor={`edit-nav-${category.id}`} className="text-xs">
                    In nav
                </Label>
            </div>
            <div className="flex gap-1 md:col-span-2 md:justify-end">
                <Button type="button" size="sm" variant="ghost" className="h-8" onClick={onCancel}>
                    Cancel
                </Button>
                <Button type="submit" size="sm" className="h-8" disabled={processing}>
                    Save
                </Button>
            </div>
        </form>
    );
}

export default function CategoriesIndex({ categories }: CategoriesIndexProps) {
    const [editingId, setEditingId] = useState<number | null>(null);

    const createForm = useForm({
        name: '',
        slug: '',
        sort_order: 0,
        is_nav: true,
    });

    const createSubmit: FormEventHandler = (e) => {
        e.preventDefault();
        createForm.post('/admin/categories', {
            preserveScroll: true,
            onSuccess: () => createForm.reset(),
        });
    };

    const destroyCategory = (category: CategoryRow) => {
        if (!window.confirm(`Delete category “${category.name}”?`)) {
            return;
        }

        router.delete(`/admin/categories/${category.id}`, { preserveScroll: true });
    };

    return (
        <AdminLayout title="Categories">
            <Head title="Admin — Categories" />

            <div className="mb-3">
                <h1 className="text-lg font-semibold">Categories</h1>
                <p className="text-sm text-neutral-600">Sections for navigation and article classification.</p>
            </div>

            <form onSubmit={createSubmit} className="mb-4 grid gap-2 rounded border border-neutral-300 bg-white p-3 md:grid-cols-6 md:items-end">
                <div className="md:col-span-6 text-xs font-medium uppercase tracking-wide text-neutral-500">New category</div>
                <div className="grid gap-0.5">
                    <Label className="text-xs">Name</Label>
                    <Input
                        className="h-8 text-sm"
                        value={createForm.data.name}
                        onChange={(e) => createForm.setData('name', e.target.value)}
                        required
                    />
                    <InputError message={createForm.errors.name} />
                </div>
                <div className="grid gap-0.5">
                    <Label className="text-xs">Slug</Label>
                    <Input
                        className="h-8 text-sm"
                        value={createForm.data.slug}
                        onChange={(e) => createForm.setData('slug', e.target.value)}
                    />
                    <InputError message={createForm.errors.slug} />
                </div>
                <div className="grid gap-0.5">
                    <Label className="text-xs">Sort</Label>
                    <Input
                        type="number"
                        min={0}
                        className="h-8 text-sm"
                        value={createForm.data.sort_order}
                        onChange={(e) => createForm.setData('sort_order', Number(e.target.value))}
                    />
                </div>
                <div className="flex items-center gap-2 pb-1">
                    <Checkbox
                        id="create-is-nav"
                        checked={createForm.data.is_nav}
                        onCheckedChange={(v) => createForm.setData('is_nav', v === true)}
                    />
                    <Label htmlFor="create-is-nav" className="text-xs">
                        In nav
                    </Label>
                </div>
                <div className="md:col-span-2 md:flex md:justify-end">
                    <Button type="submit" size="sm" className="h-8" disabled={createForm.processing}>
                        Add category
                    </Button>
                </div>
            </form>

            <div className="space-y-2">
                {categories.map((category) => (
                    <div key={category.id} className="rounded border border-neutral-300 bg-white px-3 py-2">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="min-w-0">
                                <p className="font-medium">{category.name}</p>
                                <p className="text-xs text-neutral-600">
                                    /{category.slug} · sort {category.sort_order} · {category.is_nav ? 'in nav' : 'hidden from nav'}
                                </p>
                            </div>
                            <div className="flex gap-1">
                                <AdminIconButton
                                    label={editingId === category.id ? `Close ${category.name}` : `Edit ${category.name}`}
                                    icon={editingId === category.id ? X : Pencil}
                                    onClick={() => setEditingId(editingId === category.id ? null : category.id)}
                                />
                                <AdminIconButton
                                    label={`Delete ${category.name}`}
                                    icon={Trash2}
                                    tone="danger"
                                    onClick={() => destroyCategory(category)}
                                />
                            </div>
                        </div>
                        {editingId === category.id ? (
                            <CategoryEditForm category={category} onCancel={() => setEditingId(null)} />
                        ) : null}
                    </div>
                ))}
                {categories.length === 0 ? <p className="text-sm text-neutral-500">No categories yet.</p> : null}
            </div>
        </AdminLayout>
    );
}