import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

interface RoleOption {
    value: string;
    label: string;
}

interface UserFormModel {
    id: number;
    name: string;
    email: string;
    role: string;
}

interface UserFormProps {
    user: UserFormModel | null;
    roles: RoleOption[];
}

export default function UserForm({ user, roles }: UserFormProps) {
    const isEditing = user !== null;
    const { data, setData, post, put, processing, errors } = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
        password: '',
        password_confirmation: '',
        role: user?.role ?? 'reader',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (isEditing) {
            put(`/admin/users/${user.id}`);
            return;
        }
        post('/admin/users');
    };

    return (
        <AdminLayout title={isEditing ? 'Edit user' : 'New user'}>
            <Head title={isEditing ? `Admin — Edit: ${user.name}` : 'Admin — New user'} />

            <div className="mb-3 flex flex-wrap items-end justify-between gap-3">
                <h1 className="text-lg font-semibold">{isEditing ? 'Edit user' : 'New user'}</h1>
                <Button size="sm" variant="outline" asChild>
                    <Link href="/admin/users">Back</Link>
                </Button>
            </div>

            <form onSubmit={submit} className="max-w-lg space-y-4 rounded border border-neutral-300 bg-white p-4">
                <div className="grid gap-1">
                    <Label htmlFor="name">Name</Label>
                    <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                    <InputError message={errors.name} />
                </div>

                <div className="grid gap-1">
                    <Label htmlFor="email">Email</Label>
                    <Input
                        id="email"
                        type="email"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        required
                    />
                    <InputError message={errors.email} />
                </div>

                <div className="grid gap-1">
                    <Label htmlFor="role">Role</Label>
                    <select
                        id="role"
                        value={data.role}
                        onChange={(e) => setData('role', e.target.value)}
                        className="h-10 rounded-md border border-neutral-300 bg-neutral-50 px-3 text-sm text-neutral-900"
                        required
                    >
                        {roles.map((opt) => (
                            <option key={opt.value} value={opt.value}>
                                {opt.label}
                            </option>
                        ))}
                    </select>
                    <InputError message={errors.role} />
                </div>

                <div className="grid gap-1">
                    <Label htmlFor="password">{isEditing ? 'New password (optional)' : 'Password'}</Label>
                    <Input
                        id="password"
                        type="password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        autoComplete="new-password"
                        required={!isEditing}
                    />
                    <InputError message={errors.password} />
                </div>

                <div className="grid gap-1">
                    <Label htmlFor="password_confirmation">Confirm password</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                        autoComplete="new-password"
                        required={!isEditing || data.password.length > 0}
                    />
                </div>

                <div className="flex justify-end gap-2 pt-2">
                    <Button type="submit" size="sm" disabled={processing}>
                        {isEditing ? 'Save changes' : 'Create user'}
                    </Button>
                </div>
            </form>
        </AdminLayout>
    );
}
