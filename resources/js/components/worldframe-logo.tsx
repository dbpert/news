import { HTMLAttributes, SVGAttributes } from 'react';

type WorldframeLogoProps = HTMLAttributes<HTMLSpanElement> & {
    /** `light` = for paper/white surfaces; `dark` = for navy bars */
    variant?: 'light' | 'dark';
    size?: 'sm' | 'md' | 'lg';
};

const SIZE_CLASS = {
    sm: 'h-9',
    md: 'h-12',
    lg: 'h-[4.5rem]',
} as const;

const W_PATH =
    'M2 4h18.5L33.2 54.5 43.5 10h14.2l10.2 44.5L80.5 4H98L75.2 74H57.5L49.2 36 40.8 74H23.2Z';

/** Frame-corner ⌝ — top bar + right stem with angled tips (from brand art) */
const CORNER_PATH = 'M78.5 0H103V26L99 29.8H94.5V8.2H72.2Z';

/**
 * Official Worldframe masthead — crisp inline SVG (W + wordmark + tagline).
 */
export default function WorldframeLogo({
    variant = 'light',
    size = 'md',
    className = '',
    ...props
}: WorldframeLogoProps) {
    const ink = variant === 'dark' ? '#FFFFFF' : '#0B1220';
    const meta = variant === 'dark' ? '#E2E8F0' : '#64748B';
    const rule = variant === 'dark' ? '#6B7280' : '#C5CDD8';

    return (
        <span className={`inline-flex items-center ${className}`} {...props}>
            <svg
                viewBox="0 0 720 120"
                className={`${SIZE_CLASS[size]} w-auto`}
                xmlns="http://www.w3.org/2000/svg"
                role="img"
                aria-label="Worldframe — Global news. Real perspective."
            >
                <title>Worldframe</title>
                <g transform="translate(8,16)">
                    <path fill={ink} d={W_PATH} />
                    <path fill="#F15A24" d={CORNER_PATH} />
                </g>
                <line
                    x1="124"
                    y1="24"
                    x2="124"
                    y2="96"
                    stroke={rule}
                    strokeWidth="1.5"
                    strokeLinecap="round"
                />
                <g
                    fontFamily="'Source Sans 3', 'Segoe UI', system-ui, sans-serif"
                    fontWeight="700"
                    transform="translate(142,0) scale(1.25,1)"
                >
                    <text x="0" y="58" fontSize="56" letterSpacing="0.75">
                        <tspan fill={ink}>World</tspan>
                        <tspan fill="#F15A24">frame</tspan>
                    </text>
                    <text
                        x="0"
                        y="90"
                        fill={meta}
                        fontSize="14.5"
                        fontWeight="600"
                        letterSpacing="5.1"
                    >
                        GLOBAL NEWS. REAL PERSPECTIVE.
                    </text>
                </g>
            </svg>
        </span>
    );
}

type WorldframeMarkProps = SVGAttributes<SVGElement> & {
    className?: string;
};

export function WorldframeMark({ className = '', ...props }: WorldframeMarkProps) {
    return (
        <svg
            viewBox="0 0 96 96"
            className={className}
            xmlns="http://www.w3.org/2000/svg"
            role="img"
            aria-label="Worldframe"
            {...props}
        >
            <rect width="96" height="96" rx="16" fill="#0B1220" />
            <g transform="translate(7,16) scale(0.82)">
                <path fill="#FFFFFF" d={W_PATH} />
                <path fill="#F15A24" d={CORNER_PATH} />
            </g>
        </svg>
    );
}
