import ArticleCard from '@/components/article-card';
import PublicPagination from '@/components/public-pagination';
import PublicLayout from '@/layouts/public-layout';
import { type ArticleSummary, type Paginated } from '@/types';

interface SearchPageProps {
    query: string;
    articles: Paginated<ArticleSummary>;
}

export default function SearchPage({ query, articles }: SearchPageProps) {
    const has_query = query.trim().length > 0;
    const results = articles.data ?? [];

    return (
        <PublicLayout title={has_query ? `Search: ${query}` : 'Search'}>
            <header className="mb-8 border-b border-[var(--wf-border-subtle)] pb-6">
                <h1 className="wf-headline text-3xl">Search</h1>
                {has_query ? (
                    <p className="wf-meta mt-2">
                        {results.length > 0
                            ? `Results for “${query}”`
                            : `No results for “${query}”. Try different keywords.`}
                    </p>
                ) : (
                    <p className="wf-meta mt-2">Enter a query in the search bar above.</p>
                )}
            </header>

            <ul className="divide-y divide-[var(--wf-border-subtle)]">
                {results.map((article) => (
                    <li key={article.id} className="py-6 first:pt-0">
                        <ArticleCard article={article} />
                    </li>
                ))}
            </ul>

            <PublicPagination paginator={articles} />
        </PublicLayout>
    );
}