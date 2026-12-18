import { Link } from '@inertiajs/react';

import { paginatorData, paginationLinks } from '@/lib/pagination';
import { type Paginated } from '@/types';

interface PublicPaginationProps<T> {
    paginator: Paginated<T> | T[];
}

export default function PublicPagination<T>({ paginator }: PublicPaginationProps<T>) {
    const links = paginationLinks(paginator);
    const data = paginatorData(paginator);

    if (data.length === 0 || links.length <= 3) {
        return null;
    }

    return (
        <nav className="mt-10 border-t border-[var(--wf-border-subtle)] pt-6" aria-label="Pagination">
            <ul className="flex flex-wrap items-center justify-center gap-1">
                {links.map((link, index) => {
                    const label = link.label.replace('&laquo; Previous', '←').replace('Next &raquo;', '→');
                    const isDisabled = !link.url;

                    return (
                        <li key={`${link.label}-${index}`}>
                            {isDisabled ? (
                                <span
                                    className="inline-flex min-w-9 items-center justify-center px-2 py-1 text-sm text-[var(--wf-meta)]"
                                    dangerouslySetInnerHTML={{ __html: label }}
                                />
                            ) : (
                                <Link
                                    href={link.url}
                                    preserveScroll
                                    className={`inline-flex min-w-9 items-center justify-center border px-2 py-1 text-sm no-underline wf-hairline ${
                                        link.active
                                            ? 'border-[var(--wf-ink)] bg-[var(--wf-ink)] text-[var(--wf-ground)]'
                                            : 'border-transparent text-[var(--wf-ink)] hover:border-[var(--wf-border)] hover:bg-[var(--wf-surface)]'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: label }}
                                />
                            )}
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}