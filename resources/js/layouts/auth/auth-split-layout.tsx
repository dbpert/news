import WorldframeLogo from '@/components/worldframe-logo';
import { Link } from '@inertiajs/react';

interface AuthLayoutProps {
    children: React.ReactNode;
    title?: string;
    description?: string;
}

export default function AuthSplitLayout({ children, title, description }: AuthLayoutProps) {
    return (
        <div className="wf-public wf-auth relative grid min-h-svh lg:grid-cols-2">
            <aside className="relative hidden flex-col justify-between bg-[var(--wf-ink)] p-10 text-white lg:flex">
                <Link href="/" className="relative z-10 inline-flex" aria-label="Worldframe home">
                    <WorldframeLogo variant="dark" size="md" />
                </Link>
                <div className="relative z-10 max-w-md space-y-3">
                    <p className="text-xs font-semibold uppercase tracking-[0.18em] text-[var(--wf-accent)]">Worldframe</p>
                    <p
                        className="text-3xl font-semibold leading-tight text-white"
                        style={{ fontFamily: "'Source Serif 4', ui-serif, Georgia, serif" }}
                    >
                        Global news. Real perspective.
                    </p>
                    <p className="text-sm text-white/70">Sign in to manage your reader account and newsletter preferences.</p>
                </div>
                <p className="relative z-10 text-sm text-white/50">© {new Date().getFullYear()} Worldframe</p>
            </aside>

            <div className="flex flex-col">
                <header className="border-b border-[var(--wf-border-subtle)] bg-[var(--wf-surface)] lg:hidden">
                    <div className="flex items-center justify-between gap-4 px-4 py-4">
                        <Link href="/" className="inline-flex shrink-0" aria-label="Worldframe home">
                            <WorldframeLogo variant="light" size="sm" />
                        </Link>
                        <Link href="/" className="wf-link text-sm font-medium">
                            ← Back
                        </Link>
                    </div>
                </header>

                <main className="flex flex-1 flex-col items-center justify-center px-4 py-10">
                    <div className="w-full max-w-md border border-[var(--wf-border-subtle)] bg-[var(--wf-surface)] px-6 py-8 sm:px-8 lg:border-0 lg:bg-transparent lg:px-0 lg:py-0">
                        <div className="mb-8 space-y-2 text-center sm:text-left">
                            <p className="wf-meta text-xs font-semibold uppercase tracking-[0.16em]">Account</p>
                            <h1 className="wf-headline text-2xl sm:text-3xl">{title}</h1>
                            {description && <p className="wf-meta text-sm leading-relaxed">{description}</p>}
                        </div>
                        {children}
                    </div>
                </main>
            </div>
        </div>
    );
}
