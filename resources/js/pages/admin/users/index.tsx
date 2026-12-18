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

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string;
    created_at: string;
}

interface RoleOption {
    value: string;
    label: string;
}

interface UsersIndexProps {
    users: Paginated<UserRow>;
    filters: {
        q: string;
        role: string;
    };
    roles: RoleOption[];
}

function formatDate(value: string): string {
    return new Date(value).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function destroyUser(user: UserRow) {
    if (!window.confirm(`Delete user “${user.name}” (${user.email})?`)) {
        return;
    }

    router.delete(`/admin/users/${user.id}`);
}

export default function UsersIndex({ users, filters, roles }: UsersIndexProps) {
    const rows = paginatorData(users);
    const [q, setQ] = useState(filters.q ?? '');
    const [role, setRole] = useState(filters.role ?? '');

    const applyFilters = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            '/admin/users',
            { q: q || undefined, role: role || undefined },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminLayout title="Users">
            <Head title="Admin — Users" />

            <div className="mb-3 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-lg font-semibold">Users</h1>
                    <p className="text-sm text-neutral-600">Manage accounts and roles (admin, editor, reader).</p>
                </div>
                <Button size="sm" asChild>
                    <Link href="/admin/users/create">New user</Link>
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
                        placeholder="Name or email…"
                        className="h-8 w-56 text-sm"
                    />
                </div>
                <div className="grid gap-1">
                    <Label htmlFor="filter-role" className="text-xs">
                        Role
                    </Label>
                    <select
                        id="filter-role"
                        value={role}
                        onChange={(e) => setRole(e.target.value)}
                        className="h-8 rounded-md border border-neutral-300 bg-neutral-50 px-2 text-sm text-neutral-900"
                    >
                        <option value="">All roles</option>
                        {roles.map((opt) => (
                            <option key={opt.value} value={opt.value}>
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
                            <th className="px-3 py-2 font-medium">Name</th>
                            <th className="px-3 py-2 font-medium">Email</th>
                            <th className="px-3 py-2 font-medium">Role</th>
                            <th className="px-3 py-2 font-medium">Created</th>
                            <th className="px-3 py-2 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.length === 0 ? (
                            <tr>
                                <td colSpan={5} className="px-3 py-6 text-center text-neutral-500">
                                    No users match your filters.
                                </td>
                            </tr>
                        ) : (
                            rows.map((user) => (
                                <tr key={user.id} className="border-b border-neutral-100 last:border-0">
                                    <td className="px-3 py-2 font-medium">{user.name}</td>
                                    <td className="px-3 py-2 text-neutral-700">{user.email}</td>
                                    <td className="px-3 py-2 capitalize text-neutral-700">{user.role}</td>
                                    <td className="px-3 py-2 text-neutral-700">{formatDate(user.created_at)}</td>
                                    <td className="px-3 py-2 text-right">
                                        <div className="flex justify-end gap-1">
                                            <AdminIconButton
                                                label={`Edit ${user.name}`}
                                                icon={Pencil}
                                                href={`/admin/users/${user.id}/edit`}
                                            />
                                            <AdminIconButton
                                                label={`Delete ${user.name}`}
                                                icon={Trash2}
                                                tone="danger"
                                                onClick={() => destroyUser(user)}
                                            />
                                        </div>
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            <PublicPagination paginator={users} />
        </AdminLayout>
    );
}
