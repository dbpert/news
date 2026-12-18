import { usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

import { type AdCreativePayload, type SharedData } from '@/types';

interface AdSlotProps {
    name: string;
    className?: string;
}

const SLOT_MEDIA_CLASS: Record<string, string> = {
    // Intrinsic size, capped by container; height follows the media.
    header_banner: 'h-auto w-auto max-w-full object-contain',
    article_mid: 'h-auto w-auto max-w-full object-contain',
    footer_banner: 'aspect-[6/1] w-full object-cover',
    home_rail: 'aspect-square w-full object-cover',
    article_rail: 'aspect-square w-full object-cover',
    mobile_sticky: 'aspect-[6/1] max-h-20 w-full object-cover',
};

const INTRINSIC_WIDTH_SLOTS = new Set(['header_banner', 'article_mid']);

function mediaClassForSlot(slot_key: string): string {
    return SLOT_MEDIA_CLASS[slot_key] ?? 'aspect-[16/9] w-full object-cover';
}

function isIntrinsicWidthSlot(slot_key: string): boolean {
    return INTRINSIC_WIDTH_SLOTS.has(slot_key);
}

function readXsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

function trackImpression(adId: number): void {
    const token = readXsrfToken();

    void fetch(`/ads/${adId}/impression`, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-XSRF-TOKEN': token } : {}),
        },
        credentials: 'same-origin',
        keepalive: true,
    }).catch(() => {
        // Metrics must never break rendering.
    });
}

function CreativeMedia({ creative, slotKey }: { creative: AdCreativePayload; slotKey: string }) {
    const className = mediaClassForSlot(slotKey);
    const isVideo = creative.media_kind === 'video';

    if (isVideo) {
        return (
            <video
                className={className}
                src={creative.image_url ?? undefined}
                autoPlay
                muted
                loop
                playsInline
                aria-label={creative.name}
            />
        );
    }

    return <img src={creative.image_url ?? undefined} alt={creative.name} className={className} />;
}

function AdCreativeView({ creative, slotKey }: { creative: AdCreativePayload; slotKey: string }) {
    const tracked_ref = useRef(false);

    useEffect(() => {
        if (tracked_ref.current) {
            return;
        }
        tracked_ref.current = true;
        trackImpression(creative.id);
    }, [creative.id]);

    const clickHref = creative.click_url ? `/ads/${creative.id}/click` : undefined;
    const intrinsic = isIntrinsicWidthSlot(slotKey);

    // Prefer uploaded creative media over leftover HTML placeholders from seed/demo ads.
    const content = creative.image_url ? (
        <a
            href={clickHref ?? '#'}
            target="_blank"
            rel="noopener noreferrer sponsored"
            className={
                intrinsic
                    ? 'mx-auto block w-fit max-w-full overflow-hidden'
                    : 'block overflow-hidden bg-[var(--wf-border-subtle)]'
            }
        >
            <CreativeMedia creative={creative} slotKey={slotKey} />
        </a>
    ) : creative.html_payload != null && creative.html_payload !== '' ? (
        <div
            className="wf-ad-html [&_img]:mx-auto [&_img]:max-w-full [&_video]:mx-auto [&_video]:max-w-full"
            dangerouslySetInnerHTML={{ __html: creative.html_payload }}
        />
    ) : null;

    if (!content) {
        return null;
    }

    return (
        <aside className={`wf-ad my-4 ${intrinsic ? 'text-center' : ''}`} aria-label="Advertisement">
            <p className={`wf-ad-label mb-1 ${intrinsic ? 'text-center' : ''}`}>Advertisement</p>
            {content}
        </aside>
    );
}

export default function AdSlot({ name, className = '' }: AdSlotProps) {
    const { ads } = usePage<SharedData>().props;
    const creative = ads?.[name] ?? null;

    if (!creative) {
        return null;
    }

    return (
        <div className={className}>
            <AdCreativeView creative={creative} slotKey={name} />
        </div>
    );
}
