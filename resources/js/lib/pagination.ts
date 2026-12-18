import { type Paginated, type PaginatorLink } from '@/types';

export function paginationLinks<T>(paginator: Paginated<T> | T[]): PaginatorLink[] {
    if (Array.isArray(paginator)) {
        return [];
    }
    if (Array.isArray(paginator.links)) {
        return paginator.links;
    }
    return [];
}

export function paginatorData<T>(paginator: Paginated<T> | T[]): T[] {
    if (Array.isArray(paginator)) {
        return paginator;
    }
    return paginator.data ?? [];
}