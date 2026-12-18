import { Link } from '@inertiajs/react';

import AdSlot from '@/components/ad-slot';
import ArticleCard from '@/components/article-card';
import PublicLayout from '@/layouts/public-layout';
import { type ArticleSummary, type CategorySection } from '@/types';

interface HomeProps {
    lead: ArticleSummary | null;
    secondary: ArticleSummary[];
    sections: CategorySection[];
    most_read: ArticleSummary[];
    breaking: ArticleSummary[];
}

export default function Home({ lead, secondary, sections, most_read, breaking }: HomeProps) {
    return (
        <PublicLayout title="World News & Analysis">
            {breaking.length > 0 && (
                <section className="mb-8 border border-[var(--wf-border-subtle)] bg-[var(--wf-surface)]" aria-label="Breaking news">
                    <div className="flex flex-col gap-2 border-b border-[var(--wf-border-subtle)] px-4 py-2 sm:flex-row sm:items-center">
                        <span className="wf-breaking shrink-0">Breaking</span>
                        <ul className="flex flex-1 flex-col gap-1 sm:flex-row sm:flex-wrap sm:gap-x-4">
                            {breaking.map((item) => (
                                <li key={item.id} className="text-sm">
                                    <Link href={`/article/${item.slug}`} className="wf-link font-medium">
                                        {item.title}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>
            )}

            <div className="grid gap-10 lg:grid-cols-[1fr_280px]">
                <div>
                    <section className="grid gap-8 border-b border-[var(--wf-border-subtle)] pb-10 md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                        <div>
                            {lead ? (
                                <ArticleCard article={lead} size="lead" />
                            ) : (
                                <p className="wf-meta">No stories published yet.</p>
                            )}
                        </div>
                        <div className="divide-y divide-[var(--wf-border-subtle)] border-t border-[var(--wf-border-subtle)] md:border-t-0 md:pt-0">
                            {secondary.map((article) => (
                                <div key={article.id} className="py-4 first:pt-0">
                                    <ArticleCard article={article} size="compact" showDek={false} />
                                </div>
                            ))}
                        </div>
                    </section>

                    {sections.map((section) => (
                        <section key={section.id} className="border-b border-[var(--wf-border-subtle)] py-10">
                            <div className="mb-6 flex items-baseline justify-between gap-4">
                                <h2 className="wf-headline text-2xl">{section.name}</h2>
                                <Link href={`/section/${section.slug}`} className="wf-link shrink-0 text-sm font-medium">
                                    All →
                                </Link>
                            </div>
                            <ul className="grid gap-6 sm:grid-cols-2">
                                {section.articles.map((article) => (
                                    <li key={article.id} className="border-t border-[var(--wf-border-subtle)] pt-4 first:border-t-0 first:pt-0 sm:[&:nth-child(-n+2)]:border-t-0 sm:[&:nth-child(-n+2)]:pt-0">
                                        <ArticleCard article={article} size="compact" />
                                    </li>
                                ))}
                            </ul>
                        </section>
                    ))}
                </div>

                <aside className="space-y-8 lg:sticky lg:top-4 lg:self-start">
                    <AdSlot name="home_rail" />
                    <section aria-labelledby="most-read-heading">
                        <h2 id="most-read-heading" className="wf-headline border-b border-[var(--wf-border-subtle)] pb-2 text-lg">
                            Most read
                        </h2>
                        <ol className="mt-4 space-y-4">
                            {most_read.map((article, index) => (
                                <li key={article.id} className="flex gap-3 border-b border-[var(--wf-border-subtle)] pb-4 last:border-0">
                                    <span className="wf-meta text-2xl font-light tabular-nums">{index + 1}</span>
                                    <ArticleCard article={article} size="compact" showDek={false} className="min-w-0 flex-1" />
                                </li>
                            ))}
                        </ol>
                    </section>
                </aside>
            </div>
        </PublicLayout>
    );
}