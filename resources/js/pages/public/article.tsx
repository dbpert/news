import { Link } from '@inertiajs/react';
import { Fragment } from 'react';

import AdSlot from '@/components/ad-slot';
import ArticleCard from '@/components/article-card';
import PublicLayout from '@/layouts/public-layout';
import { isEmbeddableVideoUrl, toEmbedUrl } from '@/lib/embed';
import { type ArticleDetail, type ArticleSummary } from '@/types';

interface ArticlePageProps {
    article: ArticleDetail;
    related: ArticleSummary[];
    most_read: ArticleSummary[];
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
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        timeZoneName: 'short',
    }).format(date);
}

function ArticleHero({ article }: { article: ArticleDetail }) {
    const embed_url = article.hero_video_embed_url?.trim();
    if (embed_url && isEmbeddableVideoUrl(embed_url)) {
        return (
            <div className="mb-8 aspect-video w-full overflow-hidden bg-[var(--wf-ink)]">
                <iframe
                    src={toEmbedUrl(embed_url)}
                    title={article.title}
                    className="h-full w-full border-0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowFullScreen
                />
            </div>
        );
    }

    if (article.hero_video_url) {
        return (
            <div className="mb-8">
                <video src={article.hero_video_url} controls className="w-full bg-[var(--wf-ink)]" playsInline>
                    <track kind="captions" />
                </video>
            </div>
        );
    }

    if (article.hero_image_url) {
        return (
            <div className="mb-8">
                <img src={article.hero_image_url} alt="" className="w-full object-cover" />
            </div>
        );
    }

    return null;
}

function bodySegments(html: string): { before: string; after: string } {
    const marker = '</p>';
    const index = html.indexOf(marker);
    if (index === -1) {
        const midpoint = Math.floor(html.length / 2);
        return { before: html.slice(0, midpoint), after: html.slice(midpoint) };
    }

    const parts = html.split(/(?<=<\/p>)/i);
    if (parts.length <= 1) {
        return { before: html, after: '' };
    }

    const split_at = Math.max(1, Math.floor(parts.length / 2));
    return {
        before: parts.slice(0, split_at).join(''),
        after: parts.slice(split_at).join(''),
    };
}

function ArticleBody({ body }: { body: string }) {
    const { before, after } = bodySegments(body);

    return (
        <div className="wf-prose">
            {before && <div dangerouslySetInnerHTML={{ __html: before }} />}
            <AdSlot name="article_mid" className="my-8" />
            {after && <div dangerouslySetInnerHTML={{ __html: after }} />}
        </div>
    );
}

export default function ArticlePage({ article, related, most_read }: ArticlePageProps) {
    const category = article.category;
    const author = article.author;
    const page_title = article.seo_title ?? article.title;
    const description = article.seo_description ?? article.dek ?? undefined;

    return (
        <PublicLayout title={page_title} description={description}>
            <div className="grid gap-10 lg:grid-cols-[minmax(0,1fr)_260px]">
                <article>
                    {category && (
                        <p className="wf-meta mb-3">
                            <Link href={`/section/${category.slug}`} className="wf-link text-xs font-semibold uppercase tracking-wider">
                                {category.name}
                            </Link>
                        </p>
                    )}

                    <h1 className="wf-headline text-4xl md:text-5xl">{article.title}</h1>

                    {article.dek && <p className="mt-4 text-xl leading-relaxed text-[var(--wf-meta)]">{article.dek}</p>}

                    <p className="wf-meta mt-4 border-b border-[var(--wf-border-subtle)] pb-6">
                        {author && <span className="text-[var(--wf-ink)]">By {author.name}</span>}
                        {author && article.published_at && <span className="mx-2">·</span>}
                        <time dateTime={article.published_at ?? undefined}>{formatPublishedAt(article.published_at)}</time>
                    </p>

                    {article.origin === 'rss' && article.source_url ? (
                        <aside className="mb-6 rounded border border-[var(--wf-border-subtle)] bg-[var(--wf-surface)] px-4 py-3 text-sm leading-relaxed text-[var(--wf-meta)]">
                            <p>
                                <span className="font-semibold text-[var(--wf-ink)]">Source:</span>{' '}
                                {article.source_name ? `${article.source_name} — ` : null}
                                <a href={article.source_url} className="wf-link" rel="noopener noreferrer" target="_blank">
                                    Original article
                                </a>
                            </p>
                            <p className="mt-1 text-xs">
                                Rights in this material belong to the copyright holder. Worldframe republishes via a
                                public feed with attribution and a link to the original.
                            </p>
                        </aside>
                    ) : null}

                    <ArticleHero article={article} />

                    <ArticleBody body={article.body} />

                    {article.media && article.media.length > 0 && (
                        <aside className="mt-10 space-y-6 border-t border-[var(--wf-border-subtle)] pt-8">
                            {article.media.map((item) => (
                                <Fragment key={item.id}>
                                    {item.embed_url && isEmbeddableVideoUrl(item.embed_url) ? (
                                        <div className="aspect-video overflow-hidden bg-[var(--wf-ink)]">
                                            <iframe
                                                src={toEmbedUrl(item.embed_url)}
                                                title={item.caption ?? 'Media embed'}
                                                className="h-full w-full border-0"
                                                allowFullScreen
                                            />
                                        </div>
                                    ) : item.url ? (
                                        <figure>
                                            <img src={item.url} alt={item.caption ?? ''} className="w-full" />
                                            {item.caption && (
                                                <figcaption className="wf-meta mt-2 text-sm italic">{item.caption}</figcaption>
                                            )}
                                        </figure>
                                    ) : null}
                                </Fragment>
                            ))}
                        </aside>
                    )}
                </article>

                <aside className="space-y-8 lg:sticky lg:top-4 lg:self-start">
                    <AdSlot name="article_rail" />
                    {most_read.length > 0 && (
                        <section aria-labelledby="most-read-heading">
                            <h2 id="most-read-heading" className="wf-headline border-b border-[var(--wf-border-subtle)] pb-2 text-lg">
                                Most read
                            </h2>
                            <ol className="mt-4 space-y-4">
                                {most_read.map((item, index) => (
                                    <li key={item.id} className="flex gap-3 border-b border-[var(--wf-border-subtle)] pb-4 last:border-0">
                                        <span className="wf-meta text-2xl font-light tabular-nums">{index + 1}</span>
                                        <ArticleCard article={item} size="compact" showDek={false} className="min-w-0 flex-1" />
                                    </li>
                                ))}
                            </ol>
                        </section>
                    )}
                    {related.length > 0 && (
                        <section aria-labelledby="related-heading">
                            <h2 id="related-heading" className="wf-headline border-b border-[var(--wf-border-subtle)] pb-2 text-lg">
                                Related
                            </h2>
                            <ul className="mt-4 space-y-5">
                                {related.map((item) => (
                                    <li key={item.id} className="border-b border-[var(--wf-border-subtle)] pb-4 last:border-0">
                                        <ArticleCard article={item} size="compact" showDek={false} />
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </aside>
            </div>
        </PublicLayout>
    );
}