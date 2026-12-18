import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

interface AdFormModel {
    id: number;
    name: string;
    slot_key: string;
    click_url: string | null;
    html_payload: string | null;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
    weight: number;
    image_url?: string | null;
}

interface AdFormProps {
    ad: AdFormModel | null;
    slots: Record<string, string>;
}

function toDatetimeLocalValue(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const date = new Date(iso);
    const pad = (part: number) => String(part).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export default function AdForm({ ad, slots }: AdFormProps) {
    const isEditing = ad !== null;
    const slotKeys = Object.keys(slots);
    const defaultSlot = ad?.slot_key ?? slotKeys[0] ?? '';

    const { data, setData, post, processing, errors } = useForm({
        name: ad?.name ?? '',
        slot_key: defaultSlot,
        click_url: ad?.click_url ?? '',
        html_payload: ad?.html_payload ?? '',
        image: null as File | null,
        is_active: ad?.is_active ?? true,
        starts_at: toDatetimeLocalValue(ad?.starts_at ?? null),
        ends_at: toDatetimeLocalValue(ad?.ends_at ?? null),
        weight: ad?.weight ?? 1,
        _method: isEditing ? 'put' : undefined,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        if (isEditing) {
            post(`/admin/ads/${ad.id}`, { forceFormData: true });
            return;
        }

        post('/admin/ads', { forceFormData: true });
    };

    return (
        <AdminLayout title={isEditing ? 'Edit ad' : 'New ad'}>
            <Head title={isEditing ? `Admin — Edit: ${ad.name}` : 'Admin — New ad'} />

            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h1 className="text-lg font-semibold">{isEditing ? 'Edit ad creative' : 'New ad creative'}</h1>
                <Button size="sm" variant="outline" asChild>
                    <Link href="/admin/ads">Back to list</Link>
                </Button>
            </div>

            <form onSubmit={submit} className="max-w-2xl space-y-3 rounded border border-neutral-300 bg-white p-4">
                <div className="grid gap-1">
                    <Label htmlFor="name">Name</Label>
                    <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                    <InputError message={errors.name} />
                </div>

                <div className="grid gap-1">
                    <Label htmlFor="slot_key">Slot</Label>
                    <select
                        id="slot_key"
                        value={data.slot_key}
                        onChange={(e) => setData('slot_key', e.target.value)}
                        className="h-9 w-full rounded-md border border-neutral-300 bg-white px-2 text-sm"
                        required
                    >
                        {slotKeys.map((key) => (
                            <option key={key} value={key}>
                                {slots[key]} ({key})
                            </option>
                        ))}
                    </select>
                    <InputError message={errors.slot_key} />
                </div>

                <div className="grid gap-1">
                    <Label htmlFor="click_url">Click URL</Label>
                    <Input id="click_url" type="url" value={data.click_url} onChange={(e) => setData('click_url', e.target.value)} />
                    <InputError message={errors.click_url} />
                </div>

                <div className="grid gap-1">
                    <Label htmlFor="html_payload">HTML payload</Label>
                    <textarea
                        id="html_payload"
                        value={data.html_payload}
                        onChange={(e) => setData('html_payload', e.target.value)}
                        rows={6}
                        className="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 font-mono text-sm"
                    />
                    <InputError message={errors.html_payload} />
                </div>

                {isEditing && ad.image_url ? (
                    ad.image_url.match(/\.(mp4|webm)(\?|$)/i) ? (
                        <video
                            src={ad.image_url}
                            className="h-20 w-auto rounded border border-neutral-200 object-contain"
                            muted
                            playsInline
                            controls
                        />
                    ) : (
                        <img src={ad.image_url} alt="" className="h-20 w-auto rounded border border-neutral-200 object-contain" />
                    )
                ) : null}

                <div className="grid gap-1">
                    <Label htmlFor="image">Media</Label>
                    <Input
                        id="image"
                        type="file"
                        accept="image/jpeg,image/png,image/webp,image/avif,image/gif,video/mp4,video/webm,.jpg,.jpeg,.png,.webp,.avif,.gif,.mp4,.webm"
                        onChange={(e) => setData('image', e.target.files?.[0] ?? null)}
                    />
                    <p className="text-xs text-neutral-500">
                        Images: JPG, PNG, WebP, AVIF, GIF · Video: MP4, WebM · max 20 MB. Header banner ≈ 6∶1 (e.g. 1200×200).
                    </p>
                    <InputError message={errors.image} />
                </div>

                <label className="flex items-center gap-2 text-sm">
                    <Checkbox checked={data.is_active} onCheckedChange={(v) => setData('is_active', v === true)} />
                    Active
                </label>

                <div className="grid gap-3 sm:grid-cols-2">
                    <div className="grid gap-1">
                        <Label htmlFor="starts_at">Starts at</Label>
                        <Input
                            id="starts_at"
                            type="datetime-local"
                            value={data.starts_at}
                            onChange={(e) => setData('starts_at', e.target.value)}
                        />
                        <InputError message={errors.starts_at} />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="ends_at">Ends at</Label>
                        <Input
                            id="ends_at"
                            type="datetime-local"
                            value={data.ends_at}
                            onChange={(e) => setData('ends_at', e.target.value)}
                        />
                        <InputError message={errors.ends_at} />
                    </div>
                </div>

                <div className="grid gap-1">
                    <Label htmlFor="weight">Weight (1–100)</Label>
                    <Input
                        id="weight"
                        type="number"
                        min={1}
                        max={100}
                        value={data.weight}
                        onChange={(e) => setData('weight', Number(e.target.value))}
                    />
                    <InputError message={errors.weight} />
                </div>

                <div className="border-t border-neutral-200 pt-3">
                    <Button type="submit" disabled={processing}>
                        {isEditing ? 'Save changes' : 'Create ad'}
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}