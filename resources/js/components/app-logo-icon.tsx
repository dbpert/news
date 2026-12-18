import { SVGAttributes } from 'react';

const W_PATH =
    'M2 4h18.5L33.2 54.5 43.5 10h14.2l10.2 44.5L80.5 4H98L75.2 74H57.5L49.2 36 40.8 74H23.2Z';
const CORNER_PATH = 'M78.5 0H103V26L99 29.8H94.5V8.2H72.2Z';

/** Compact Worldframe W-mark for auth / sidebar chrome */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 96 96" xmlns="http://www.w3.org/2000/svg" fill="none" aria-hidden>
            <rect width="96" height="96" rx="16" fill="#0B1220" />
            <g transform="translate(7,16) scale(0.82)">
                <path fill="#FFFFFF" d={W_PATH} />
                <path fill="#F15A24" d={CORNER_PATH} />
            </g>
        </svg>
    );
}
