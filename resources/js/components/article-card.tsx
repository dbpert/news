import { Link } from '@inertiajs/react';

import { type ArticleSummary } from '@/types';

interface ArticleCardProps {
    article: ArticleSummary;
    size?: 'default' | 'compact' | 'lead';
    showDek?: boolean;
    className?: string;
}

function formatPublishedAt(iso: string | null | undefined): string {
    if (!iso) {
        return '';
    }
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return '';
    }
    return new Intl.DateTimeFormat('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    }).format(date);
}

export default function ArticleCard({ article, size = 'default', showDek = true, className = '' }: ArticleCardProps) {
    const headlineClass =
        size === 'lead'
            ? 'wf-headline text-3xl md:text-4xl'
            : size === 'compact'
              ? 'wf-headline text-lg'
              : 'wf-headline text-xl';

    const imageClass =
        size === 'lead'
            ? 'aspect-[16/9] max-h-[28rem] w-full object-cover'
            : size === 'compact'
              ? 'aspect-[16/10] w-full object-cover'
              : 'aspect-[16/10] max-h-56 w-full object-cover';

    return (
        <article className={className}>
            {article.hero_image_url ? (
                <Link href={`/article/${article.slug}`} className="mb-3 block overflow-hidden bg-[var(--wf-border-subtle)]">
                    <img
                        src={article.hero_image_url}
                        alt=""
                        className={imageClass}
                        loading="lazy"
                        decoding="async"
                    />
                </Link>
            ) : null}

            {article.category && (
                <p className="wf-meta mb-1">
                    <Link href={`/section/${article.category.slug}`} className="wf-link uppercase tracking-wide">
                        {article.category.name}
                    </Link>
                </p>
            )}
            <h2 className={headlineClass}>
                <Link href={`/article/${article.slug}`} className="text-[var(--wf-ink)] no-underline hover:text-[var(--wf-accent)]">
                    {article.title}
                </Link>
            </h2>
            {showDek && article.dek && (
                <p className={`mt-2 text-[var(--wf-meta)] ${size === 'lead' ? 'text-lg leading-relaxed' : 'text-sm leading-snug'}`}>
                    {article.dek}
                </p>
            )}
            <p className="wf-meta mt-2">{formatPublishedAt(article.published_at)}</p>
        </article>
    );
}
