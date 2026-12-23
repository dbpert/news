import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useEffect, useState } from 'react';

export interface MostReadArticleOption {
    id: number;
    title: string;
    slug: string;
    status: string;
}

interface MostReadPickerProps {
    articleId: number;
    selected: MostReadArticleOption[];
    error?: string;
    onChange: (articles: MostReadArticleOption[]) => void;
}

export default function MostReadPicker({ articleId, selected, error, onChange }: MostReadPickerProps) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<MostReadArticleOption[]>([]);
    const [highlighted_id, setHighlightedId] = useState<number | null>(null);
    const [searching, setSearching] = useState(false);
    const [search_error, setSearchError] = useState<string | null>(null);

    useEffect(() => {
        const term = query.trim();
        if (term.length < 2) {
            setResults([]);
            setHighlightedId(null);
            setSearching(false);
            setSearchError(null);
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setSearching(true);
            setSearchError(null);

            const params = new URLSearchParams({
                q: term,
                exclude_id: String(articleId),
            });

            fetch(`/admin/articles/search?${params.toString()}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: controller.signal,
            })
                .then(async (response) => {
                    if (!response.ok) {
                        throw new Error('Search failed');
                    }
                    return response.json() as Promise<{ articles: MostReadArticleOption[] }>;
                })
                .then((payload) => {
                    const selected_ids = new Set(selected.map((article) => article.id));
                    const next_results = payload.articles.filter((article) => !selected_ids.has(article.id));
                    setResults(next_results);
                    setHighlightedId(next_results[0]?.id ?? null);
                })
                .catch((caught: unknown) => {
                    if (caught instanceof DOMException && caught.name === 'AbortError') {
                        return;
                    }
                    setResults([]);
                    setHighlightedId(null);
                    setSearchError('Could not search articles. Try again.');
                })
                .finally(() => setSearching(false));
        }, 250);

        return () => {
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [articleId, query, selected]);

    const addHighlighted = () => {
        const match = results.find((article) => article.id === highlighted_id) ?? results[0];
        if (!match) {
            return;
        }
        onChange([...selected, match]);
        setQuery('');
        setResults([]);
        setHighlightedId(null);
    };

    return (
        <fieldset className="space-y-3 border-t border-neutral-200 pt-3">
            <legend className="text-sm font-medium">Most read</legend>
            <p className="text-xs text-neutral-500">
                The article rail shows 2 stories. If more than 2 are added, each has an equal chance.
            </p>

            <div className="grid gap-2 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
                <div className="grid gap-1">
                    <Label htmlFor="most_read_search">Search by title</Label>
                    <Input
                        id="most_read_search"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                addHighlighted();
                            }
                        }}
                        placeholder="Start typing a headline"
                        autoComplete="off"
                    />
                </div>
                <Button type="button" variant="outline" onClick={addHighlighted} disabled={!results.length}>
                    Add
                </Button>
            </div>

            {searching ? <p className="text-xs text-neutral-500">Searching…</p> : null}
            {search_error ? <p className="text-xs text-red-700">{search_error}</p> : null}
            {error ? <p className="text-xs text-red-700">{error}</p> : null}

            {results.length > 0 ? (
                <ul className="divide-y divide-neutral-200 rounded border border-neutral-200">
                    {results.map((article) => (
                        <li key={article.id}>
                            <button
                                type="button"
                                className={`block w-full px-3 py-2 text-left text-sm ${
                                    highlighted_id === article.id ? 'bg-neutral-100' : 'bg-white hover:bg-neutral-50'
                                }`}
                                onClick={() => setHighlightedId(article.id)}
                            >
                                <span className="font-medium">{article.title}</span>
                                <span className="ml-2 text-xs text-neutral-500">{article.status}</span>
                            </button>
                        </li>
                    ))}
                </ul>
            ) : null}

            {selected.length > 0 ? (
                <ul className="space-y-2">
                    {selected.map((article) => (
                        <li
                            key={article.id}
                            className="flex items-center justify-between gap-3 rounded border border-neutral-200 px-3 py-2 text-sm"
                        >
                            <span>
                                {article.title}
                                {article.status !== 'published' ? (
                                    <span className="ml-2 text-xs text-neutral-500">{article.status}</span>
                                ) : null}
                            </span>
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                onClick={() => onChange(selected.filter((item) => item.id !== article.id))}
                            >
                                Remove
                            </Button>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="text-xs text-neutral-500">No stories added. The rail falls back to the current most-read list.</p>
            )}
        </fieldset>
    );
}
