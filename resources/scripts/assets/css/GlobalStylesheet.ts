import tw from 'twin.macro';
import { createGlobalStyle } from 'styled-components/macro';
// @ts-expect-error untyped font file
import font from '@fontsource-variable/ibm-plex-sans/files/ibm-plex-sans-latin-wght-normal.woff2';

export default createGlobalStyle`
    @font-face {
        font-family: 'IBM Plex Sans';
        font-style: normal;
        font-display: swap;
        font-weight: 100 700;
        src: url(${font}) format('woff2-variations');
        unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;
    }

    body {
        ${tw`font-sans bg-neutral-800 text-neutral-200`};
        letter-spacing: 0.015em;
        background: radial-gradient(ellipse at 8% 0%, #39243788, transparent 45%), radial-gradient(ellipse at 100% 35%, #35296666, transparent 50%), #0d111d;
        min-height: 100vh;
    }

    h1, h2, h3, h4, h5, h6 {
        ${tw`font-medium tracking-normal font-header`};
    }

    p {
        ${tw`text-neutral-200 leading-snug font-sans`};
    }

    form {
        ${tw`m-0`};
    }

    textarea, select, input, button, button:focus, button:focus-visible {
        ${tw`outline-none`};
    }

    input[type=number]::-webkit-outer-spin-button,
    input[type=number]::-webkit-inner-spin-button {
        -webkit-appearance: none !important;
        margin: 0;
    }

    input[type=number] {
        -moz-appearance: textfield !important;
    }

    a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible { outline: 2px solid #ffad66; outline-offset: 3px; }
    .raptor-hero { padding: 32px; margin-bottom: 28px; border: 1px solid #ffffff18; border-radius: 24px; background: linear-gradient(115deg,#322335,#1a1e35 55%,#24234b); position: relative; overflow: hidden; }
    .raptor-hero h1 { font-size: clamp(28px,4vw,42px); font-weight: 700; margin: 8px 0 12px; }
    .raptor-hero .eyebrow { color: #ffad66; font-size: 11px; letter-spacing: .22em; text-transform: uppercase; }
    .raptor-hero p { max-width: 560px; color: #b6bdd5; }
    .raptor-hero .raptor-mark { position: absolute; right: 24px; top: 12px; width: 150px; opacity: .1; pointer-events: none; }
    .raptor-server-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 18px; }
    @media(max-width:900px) { .raptor-server-grid { grid-template-columns: minmax(0,1fr); } }
    /* Scroll Bar Style */
    ::-webkit-scrollbar {
        background: none;
        width: 16px;
        height: 16px;
    }

    ::-webkit-scrollbar-thumb {
        border: solid 0 rgb(0 0 0 / 0%);
        border-right-width: 4px;
        border-left-width: 4px;
        -webkit-border-radius: 9px 4px;
        -webkit-box-shadow: inset 0 0 0 1px hsl(211, 10%, 53%), inset 0 0 0 4px hsl(209deg 18% 30%);
    }

    ::-webkit-scrollbar-track-piece {
        margin: 4px 0;
    }

    ::-webkit-scrollbar-thumb:horizontal {
        border-right-width: 0;
        border-left-width: 0;
        border-top-width: 4px;
        border-bottom-width: 4px;
        -webkit-border-radius: 4px 9px;
    }

    ::-webkit-scrollbar-corner {
        background: transparent;
    }
`;
