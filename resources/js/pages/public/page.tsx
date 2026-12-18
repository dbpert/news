import PublicLayout from '@/layouts/public-layout';

interface PageSection {
    heading: string;
    body: string;
}

interface StaticPageProps {
    title: string;
    body?: string;
    updated_at?: string;
    sections?: PageSection[];
}

export default function StaticPage({ title, body, updated_at, sections }: StaticPageProps) {
    return (
        <PublicLayout title={title} description={`${title} — Worldframe`}>
            <article className="mx-auto max-w-2xl">
                <p className="wf-meta mb-2 text-xs font-semibold uppercase tracking-[0.18em]">Legal</p>
                <h1 className="wf-headline mb-2 text-4xl">{title}</h1>
                {updated_at && <p className="wf-meta mb-8 text-sm">Last updated: {updated_at}</p>}

                {sections && sections.length > 0 ? (
                    <div className="space-y-8">
                        {sections.map((section) => (
                            <section key={section.heading}>
                                <h2 className="wf-headline mb-2 text-xl">{section.heading}</h2>
                                <p className="wf-prose whitespace-pre-line text-base leading-relaxed">{section.body}</p>
                            </section>
                        ))}
                    </div>
                ) : (
                    <div className="wf-prose whitespace-pre-line text-base leading-relaxed">{body}</div>
                )}
            </article>
        </PublicLayout>
    );
}
