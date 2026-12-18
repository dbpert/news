import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import WorldframeLogo from '@/components/worldframe-logo';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { type ReactNode } from 'react';

interface AdminLayoutProps {
    children: ReactNode;
    title?: string;
}

interface NavLink {
    label: string;
    href: string;
    adminOnly?: boolean;
}

const navLinks: NavLink[] = [
    { label: 'Dashboard', href: '/admin' },
    { label: 'Articles', href: '/admin/articles' },
    { label: 'Categories', href: '/admin/categories' },
    { label: 'Ads', href: '/admin/ads', adminOnly: true },
    { label: 'Subscribers', href: '/admin/subscribers', adminOnly: true },
    { label: 'Users', href: '/admin/users', adminOnly: true },
    { label: 'RSS', href: '/admin/rss', adminOnly: true },
];

function isNavActive(currentPath: string, href: string): boolean {
    if (href === '/admin') {
        return currentPath === '/admin';
    }

    return currentPath === href || currentPath.startsWith(`${href}/`);
}

export default function AdminLayout({ children, title }: AdminLayoutProps) {
    const { auth, flash } = usePage<SharedData>().props;
    const user = auth.user;
    const currentPath = usePage().url.split('?')[0];
    const visibleNav = navLinks.filter((item) => !item.adminOnly || user?.is_admin);

    return (
        <div className="min-h-screen bg-neutral-100 text-neutral-900">
            <header className="border-b border-neutral-300 bg-white">
                <div className="flex h-11 items-center justify-between gap-4 px-4">
                    <div className="flex min-w-0 items-center gap-3">
                        <Link href="/admin" className="inline-flex shrink-0 items-center gap-2 no-underline" aria-label="Worldframe admin">
                            <WorldframeLogo variant="light" size="sm" />
                            <span className="text-xs font-semibold uppercase tracking-wider text-neutral-500">Admin</span>
                        </Link>
                        {title ? (
                            <>
                                <span className="text-neutral-400" aria-hidden>
                                    /
                                </span>
                                <span className="truncate text-sm text-neutral-600">{title}</span>
                            </>
                        ) : null}
                    </div>
                    <div className="flex shrink-0 items-center gap-2 text-sm">
                        <Link href="/" className="text-neutral-600 no-underline hover:text-neutral-900">
                            Site
                        </Link>
                        <span className="text-neutral-300">|</span>
                        <span className="max-w-[12rem] truncate text-neutral-700">{user?.name}</span>
                        <Button variant="outline" size="sm" className="h-7 px-2 text-xs" asChild>
                            <Link href="/logout" method="post" as="button">
                                Log out
                            </Link>
                        </Button>
                    </div>
                </div>
            </header>

            <div className="mx-auto flex w-full max-w-7xl gap-0">
                <aside className="w-44 shrink-0 border-r border-neutral-300 bg-white py-3">
                    <nav className="flex flex-col gap-0.5 px-2">
                        {visibleNav.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                className={cn(
                                    'rounded px-2 py-1.5 text-sm no-underline',
                                    isNavActive(currentPath, item.href)
                                        ? 'bg-neutral-900 font-medium text-white'
                                        : 'text-neutral-700 hover:bg-neutral-100',
                                )}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                </aside>

                <main className="min-w-0 flex-1 p-4">
                    {flash.success ? (
                        <Alert className="mb-3 border-green-200 bg-green-50 py-2 text-green-900">
                            <AlertDescription className="text-sm">{flash.success}</AlertDescription>
                        </Alert>
                    ) : null}
                    {flash.error ? (
                        <Alert variant="destructive" className="mb-3 py-2">
                            <AlertDescription className="text-sm">{flash.error}</AlertDescription>
                        </Alert>
                    ) : null}
                    {children}
                </main>
            </div>
        </div>
    );
}