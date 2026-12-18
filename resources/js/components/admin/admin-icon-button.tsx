import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { type LucideIcon } from 'lucide-react';
import { type ButtonHTMLAttributes, type ReactNode } from 'react';

const toneClass = {
    default:
        'border-neutral-300 bg-neutral-100 text-neutral-800 hover:bg-neutral-200 hover:text-neutral-950',
    danger: 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100 hover:text-red-900',
    ghost: 'border-transparent bg-transparent text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900',
} as const;

export type AdminIconTone = keyof typeof toneClass;

type SharedProps = {
    label: string;
    icon: LucideIcon;
    tone?: AdminIconTone;
    className?: string;
};

type AsButton = SharedProps &
    Omit<ButtonHTMLAttributes<HTMLButtonElement>, 'children' | 'className' | 'color'> & {
        href?: never;
    };

type AsLink = SharedProps & {
    href: string;
    method?: 'get' | 'post' | 'put' | 'patch' | 'delete';
    as?: 'button';
    /** Use a plain anchor (CSV export / file download) instead of Inertia Link */
    external?: boolean;
};

export type AdminIconButtonProps = AsButton | AsLink;

/**
 * Compact square icon action for admin tables/toolbars.
 * Use for Edit / Delete / Export and similar row actions going forward.
 */
export default function AdminIconButton(props: AdminIconButtonProps) {
    const { label, icon: Icon, tone = 'default', className } = props;
    const classes = cn(
        'inline-flex size-8 shrink-0 items-center justify-center rounded border p-0 shadow-none',
        toneClass[tone],
        className,
    );

    if (props.href) {
        if (props.external) {
            return (
                <Button type="button" size="icon" variant="outline" className={classes} asChild>
                    <a href={props.href} aria-label={label} title={label}>
                        <Icon className="size-4" strokeWidth={1.75} aria-hidden />
                    </a>
                </Button>
            );
        }

        return (
            <Button type="button" size="icon" variant="outline" className={classes} asChild>
                <Link href={props.href} method={props.method} as={props.as} aria-label={label} title={label}>
                    <Icon className="size-4" strokeWidth={1.75} aria-hidden />
                </Link>
            </Button>
        );
    }

    const buttonProps = props as AsButton;

    return (
        <Button
            type={buttonProps.type ?? 'button'}
            size="icon"
            variant="outline"
            className={classes}
            aria-label={label}
            title={label}
            disabled={buttonProps.disabled}
            onClick={buttonProps.onClick}
        >
            <Icon className="size-4" strokeWidth={1.75} aria-hidden />
        </Button>
    );
}

type AdminToolbarButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
    children: ReactNode;
    href?: string;
    tone?: AdminIconTone;
    className?: string;
};

/** Text toolbar control (Export, Filter…) — same light chrome as icon actions. */
export function AdminToolbarButton({
    children,
    href,
    tone = 'default',
    className,
    type = 'button',
    ...props
}: AdminToolbarButtonProps) {
    const classes = cn('h-8 rounded border px-3 text-xs font-medium shadow-none', toneClass[tone], className);

    if (href) {
        return (
            <Button type="button" size="sm" variant="outline" className={classes} asChild>
                <a href={href}>{children}</a>
            </Button>
        );
    }

    return (
        <Button type={type} size="sm" variant="outline" className={classes} {...props}>
            {children}
        </Button>
    );
}
