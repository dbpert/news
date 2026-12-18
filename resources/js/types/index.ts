import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User | null;
}

export interface NavCategory {
    id: number;
    name: string;
    slug: string;
}

export interface AdCreativePayload {
    id: number;
    name: string;
    slot_key: string;
    image_url: string | null;
    media_kind?: 'image' | 'video';
    html_payload: string | null;
    click_url: string | null;
}

export type AdSlotMap = Record<string, AdCreativePayload | null>;

export interface FlashMessages {
    success: string | null;
    error: string | null;
}

export interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface PaginatorMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

export interface Paginated<T> {
    data: T[];
    links: PaginatorLink[];
    meta?: PaginatorMeta;
}

export interface ArticleCategoryRef {
    id: number;
    name: string;
    slug: string;
}

export interface ArticleAuthorRef {
    id: number;
    name: string;
}

export interface ArticleSummary {
    id: number;
    title: string;
    slug: string;
    dek: string | null;
    published_at: string | null;
    hero_image_url?: string | null;
    views_count?: number;
    is_breaking?: boolean;
    origin?: 'editorial' | 'rss';
    source_url?: string | null;
    source_name?: string | null;
    category?: ArticleCategoryRef | null;
    author?: ArticleAuthorRef | null;
}

export interface ArticleMediaItem {
    id: number;
    type: string;
    url: string | null;
    embed_url: string | null;
    caption: string | null;
    sort_order: number;
}

export interface ArticleDetail extends ArticleSummary {
    body: string;
    hero_video_url?: string | null;
    hero_video_embed_url?: string | null;
    seo_title?: string | null;
    seo_description?: string | null;
    media?: ArticleMediaItem[];
}

export interface CategorySection {
    id: number;
    name: string;
    slug: string;
    articles: ArticleSummary[];
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    nav_categories: NavCategory[];
    ads: AdSlotMap;
    flash: FlashMessages;
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    role?: string;
    can_access_admin?: boolean;
    is_admin?: boolean;
    [key: string]: unknown;
}
