import { Head, Link, router, usePage } from '@inertiajs/react';
import { FormEventHandler, PropsWithChildren, useState } from 'react';

import AdSlot from '@/components/ad-slot';
import NewsletterForm from '@/components/newsletter-form';
import { Input } from '@/components/ui/input';
import WorldframeLogo from '@/components/worldframe-logo';
import { type SharedData } from '@/types';

interface PublicLayoutProps extends PropsWithChildren {
    title?: string;
    description?: string;
}

export default function PublicLayout({ children, title, description }: PublicLayoutProps) {
    const { auth, nav_categories, flash } = usePage<SharedData>().props;
    const user = auth.user;
    const [searchQuery, setSearchQuery] = useState('');

    const handleSearch: FormEventHandler = (e) => {
        e.preventDefault();
        const q = searchQuery.trim();
        if (q) {
            router.get('/search', { q });
        }
    };

    const handleLogout = () => {
        router.post('/logout');
    };

    return (
        <div className="wf-public">
            <Head title={title ?? 'Worldframe'}>
                {description && <meta name="description" content={description} />}
            </Head>

            <a href="#wf-main" className="wf-skip-link">
                Skip to content
            </a>

            <AdSlot name="header_banner" className="border-b border-[var(--wf-border-subtle)] bg-[var(--wf-surface)] px-4 py-2" />

            <header className="border-b border-[var(--wf-border-subtle)] bg-[var(--wf-surface)]">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4">
                    <Link href="/" className="inline-flex shrink-0" aria-label="Worldframe home">
                        <WorldframeLogo variant="light" size="md" />
                    </Link>

                    <form onSubmit={handleSearch} className="order-3 w-full sm:order-2 sm:w-auto sm:min-w-[14rem] sm:flex-1 sm:max-w-xs md:max-w-sm" role="search">
                        <label htmlFor="site-search" className="sr-only">
                            Search
                        </label>
                        <Input
                            id="site-search"
                            type="search"
                            name="q"
                            placeholder="Search Worldframe"
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            className="border-[var(--wf-border)] bg-[var(--wf-ground)] text-sm"
                        />
                    </form>

                    <nav className="order-2 flex items-center gap-3 text-sm sm:order-3" aria-label="Account">
                        {user ? (
                            <>
                                <span className="wf-meta hidden sm:inline">{user.name}</span>
                                {user.can_access_admin && (
                                    <Link href="/admin" className="wf-link font-medium">
                                        Admin
                                    </Link>
                                )}
                                <button type="button" onClick={handleLogout} className="wf-link cursor-pointer border-0 bg-transparent p-0 font-medium">
                                    Logout
                                </button>
                            </>
                        ) : (
                            <>
                                <Link href="/login" className="wf-link font-medium">
                                    Login
                                </Link>
                                <Link href="/register" className="wf-link font-medium">
                                    Register
                                </Link>
                            </>
                        )}
                    </nav>
                </div>

                <nav className="border-t border-[var(--wf-border-subtle)]" aria-label="Sections">
                    <ul className="mx-auto flex max-w-6xl flex-wrap gap-x-5 gap-y-2 px-4 py-2 text-sm font-medium">
                        {(nav_categories ?? []).map((category) => (
                            <li key={category.id}>
                                <Link href={`/section/${category.slug}`} className="text-[var(--wf-ink)] no-underline hover:text-[var(--wf-accent)]">
                                    {category.name}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </nav>
            </header>

            {(flash?.success || flash?.error) && (
                <div
                    className={`border-b px-4 py-2 text-center text-sm ${
                        flash.error ? 'border-red-200 bg-red-50 text-red-900' : 'border-[var(--wf-border-subtle)] bg-[var(--wf-surface)] text-[var(--wf-ink)]'
                    }`}
                    role="status"
                >
                    {flash.error ?? flash.success}
                </div>
            )}

            <div className="border-b border-[var(--wf-border-subtle)] bg-[var(--wf-ink)] text-[var(--wf-ground)]">
                <div className="mx-auto flex max-w-6xl flex-col gap-3 px-4 py-4 md:flex-row md:items-center md:justify-between">
                    <div className="min-w-0 flex-1">
                        <p className="text-sm font-semibold tracking-wide">The Worldframe Brief</p>
                        <p className="text-sm opacity-90">Morning analysis on politics, markets, and climate — free in your inbox.</p>
                    </div>
                    <NewsletterForm variant="inline" className="w-full md:max-w-md" />
                </div>
            </div>

            <main id="wf-main" className="mx-auto max-w-6xl px-4 py-8">
                {children}
            </main>

            <AdSlot name="footer_banner" className="border-t border-[var(--wf-border-subtle)] bg-[var(--wf-surface)] px-4 py-3" />

            <footer className="border-t border-[var(--wf-border-subtle)] bg-[var(--wf-surface)]">
                <div className="mx-auto grid max-w-6xl gap-8 px-4 py-10 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <WorldframeLogo variant="light" size="sm" />
                        <p className="wf-meta mt-3 text-sm leading-relaxed">Independent world news for readers who want context, not noise.</p>
                    </div>
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-[var(--wf-meta)]">Company</p>
                        <ul className="mt-3 space-y-2 text-sm">
                            <li>
                                <Link href="/about" className="wf-link">
                                    About
                                </Link>
                            </li>
                            <li>
                                <Link href="/contact" className="wf-link">
                                    Contact
                                </Link>
                            </li>
                            <li>
                                <Link href="/privacy" className="wf-link">
                                    Privacy
                                </Link>
                            </li>
                            <li>
                                <Link href="/terms" className="wf-link">
                                    Terms
                                </Link>
                            </li>
                        </ul>
                    </div>
                    <div className="md:col-span-2 lg:col-span-1">
                        <p className="text-xs font-semibold uppercase tracking-wider text-[var(--wf-meta)]">Sections</p>
                        <ul className="mt-3 columns-2 gap-4 text-sm">
                            {(nav_categories ?? []).map((category) => (
                                <li key={category.id} className="mb-2 break-inside-avoid">
                                    <Link href={`/section/${category.slug}`} className="wf-link">
                                        {category.name}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>
                <p className="wf-meta border-t border-[var(--wf-border-subtle)] py-4 text-center text-xs">
                    © {new Date().getFullYear()} Worldframe. All rights reserved.
                </p>
            </footer>

            <div className="wf-mobile-sticky-ad">
                <AdSlot name="mobile_sticky" />
            </div>
        </div>
    );
}