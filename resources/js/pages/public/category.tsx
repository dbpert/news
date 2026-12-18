import { Link } from '@inertiajs/react';

import ArticleCard from '@/components/article-card';
import PublicPagination from '@/components/public-pagination';
import PublicLayout from '@/layouts/public-layout';
import { type ArticleSummary, type Paginated } from '@/types';

interface CategoryRef {
    id: number;
    name: string;
    slug: string;
    description?: string | null;
}

interface CategoryPageProps {
    category: CategoryRef;
    articles: Paginated<ArticleSummary>;
}

export default function CategoryPage({ category, articles }: CategoryPageProps) {
    return (
        <PublicLayout title={category.name} description={category.description ?? undefined}>
            <header className="mb-8 border-b border-[var(--wf-border-subtle)] pb-6">
                <p className="wf-meta mb-2 text-xs uppercase tracking-wider">
                    <Link href="/" className="wf-link">
                        Home
                    </Link>
                </p>
                <h1 className="wf-headline text-4xl">{category.name}</h1>
                {category.description && <p className="mt-3 max-w-2xl text-[var(--wf-meta)]">{category.description}</p>}
            </header>

            <ul className="divide-y divide-[var(--wf-border-subtle)]">
                {(articles.data ?? []).map((article) => (
                    <li key={article.id} className="py-6 first:pt-0">
                        <ArticleCard article={article} />
                    </li>
                ))}
            </ul>

            {(articles.data ?? []).length === 0 && (
                <p className="wf-meta py-12 text-center">No articles in this section yet.</p>
            )}

            <PublicPagination paginator={articles} />
        </PublicLayout>
    );
}