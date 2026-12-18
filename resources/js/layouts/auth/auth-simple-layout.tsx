import WorldframeLogo from '@/components/worldframe-logo';
import { Link } from '@inertiajs/react';

interface AuthLayoutProps {
    children: React.ReactNode;
    name?: string;
    title?: string;
    description?: string;
}

export default function AuthSimpleLayout({ children, title, description }: AuthLayoutProps) {
    return (
        <div className="wf-public wf-auth flex min-h-svh flex-col">
            <header className="border-b border-[var(--wf-border-subtle)] bg-[var(--wf-surface)]">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4">
                    <Link href="/" className="inline-flex shrink-0" aria-label="Worldframe home">
                        <WorldframeLogo variant="light" size="sm" />
                    </Link>
                    <Link href="/" className="wf-link text-sm font-medium">
                        ← Back to Worldframe
                    </Link>
                </div>
            </header>

            <main className="flex flex-1 flex-col items-center justify-center px-4 py-10 md:py-14">
                <div className="w-full max-w-md border border-[var(--wf-border-subtle)] bg-[var(--wf-surface)] px-6 py-8 sm:px-8">
                    <div className="mb-8 space-y-2 text-center sm:text-left">
                        <p className="wf-meta text-xs font-semibold uppercase tracking-[0.16em]">Account</p>
                        <h1 className="wf-headline text-2xl sm:text-3xl">{title}</h1>
                        {description && <p className="wf-meta text-sm leading-relaxed">{description}</p>}
                    </div>
                    {children}
                </div>
            </main>

            <footer className="border-t border-[var(--wf-border-subtle)] bg-[var(--wf-surface)]">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4 text-sm">
                    <p className="wf-meta">© {new Date().getFullYear()} Worldframe</p>
                    <nav className="flex gap-4" aria-label="Legal">
                        <Link href="/privacy" className="wf-link">
                            Privacy
                        </Link>
                        <Link href="/terms" className="wf-link">
                            Terms
                        </Link>
                    </nav>
                </div>
            </footer>
        </div>
    );
}
