export function toEmbedUrl(url: string): string {
    const trimmed = url.trim();
    if (!trimmed) {
        return trimmed;
    }

    try {
        const parsed = new URL(trimmed);
        const host = parsed.hostname.replace(/^www\./, '');

        if (host === 'youtube.com' || host === 'm.youtube.com') {
            const video_id = parsed.searchParams.get('v');
            if (video_id) {
                return `https://www.youtube.com/embed/${video_id}`;
            }
            const parts = parsed.pathname.split('/').filter(Boolean);
            if (parts[0] === 'embed' && parts[1]) {
                return `https://www.youtube.com/embed/${parts[1]}`;
            }
        }

        if (host === 'youtu.be') {
            const id = parsed.pathname.replace(/^\//, '');
            if (id) {
                return `https://www.youtube.com/embed/${id}`;
            }
        }

        if (host === 'vimeo.com') {
            const id = parsed.pathname.replace(/^\//, '').split('/')[0];
            if (id) {
                return `https://player.vimeo.com/video/${id}`;
            }
        }

        if (host === 'player.vimeo.com') {
            return trimmed;
        }
    } catch {
        return trimmed;
    }

    return trimmed;
}

export function isEmbeddableVideoUrl(url: string): boolean {
    return /youtube\.com|youtu\.be|vimeo\.com|player\.vimeo\.com/.test(url);
}