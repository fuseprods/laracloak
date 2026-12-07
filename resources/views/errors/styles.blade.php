<style>
    :root {
        color-scheme: dark;
        --error-canvas: #0f0f1a;
        --error-ink: #f8fafc;
        --error-muted: #c1bad2;
        --error-accent: #d6bdff;
        --error-action: #7c3aed;
        --error-action-hover: #6d28d9;
        --error-gutter: clamp(1.5rem, 7vw, 8rem);
        --error-veil: linear-gradient(90deg, rgba(15, 15, 26, .94), rgba(15, 15, 26, .48) 37%, transparent 67%);
    }

    .theme-light,
    .theme-glass {
        color-scheme: light;
        --error-canvas: #f8fafc;
        --error-ink: #0f172a;
        --error-muted: #475569;
        --error-accent: #6d28d9;
        --error-veil: linear-gradient(90deg, var(--error-canvas) 26%, color-mix(in srgb, var(--error-canvas) 96%, transparent) 43%, transparent 73%);
    }

    .theme-glass {
        --error-canvas: #f4f6fb;
    }

    *, *::before, *::after {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        background: var(--error-canvas);
        color: var(--error-ink);
        font-family: Inter, system-ui, -apple-system, sans-serif;
        line-height: 1.5;
    }

    .error-page {
        position: relative;
        isolation: isolate;
        display: grid;
        grid-template-rows: auto 1fr;
        min-height: 100vh;
        min-height: 100svh;
    }

    .error-page--parallax {
        touch-action: pan-y pinch-zoom;
    }

    .error-scene {
        position: absolute;
        z-index: -1;
        inset: 0;
        overflow: hidden;
        pointer-events: none;
    }

    .error-scene::after {
        position: absolute;
        inset: 0;
        background: var(--error-veil);
        content: '';
    }

    .error-scene-art,
    .error-parallax-backdrop img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: 70% center;
    }

    .error-scene-art {
        transform-origin: 74% 52%;
    }

    .error-parallax,
    .error-parallax-backdrop {
        position: absolute;
        inset: 0;
    }

    .error-parallax-backdrop {
        inset: -1.5rem;
    }

    .error-parallax-plane {
        position: absolute;
        transform: translate3d(
            calc(var(--parallax-x, 0px) * var(--parallax-depth)),
            calc(var(--parallax-y, 0px) * var(--parallax-depth)),
            0
        );
    }

    .error-parallax-halo {
        --parallax-depth: .62;
        top: 66%;
        left: 70%;
        width: 39%;
        height: 17%;
        translate: -50% -50%;
        background: radial-gradient(ellipse, #9e6dff4e, transparent 70%);
    }

    .error-parallax-cloak {
        --parallax-depth: 1;
        top: 45%;
        left: 70%;
        width: min(48vw, 53rem);
        height: 67%;
        translate: -50% -50%;
    }

    .error-parallax-cloak img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        opacity: .85;
        filter: saturate(.86);
        transform-origin: 52% 47%;
    }

    .error-parallax-motes {
        --parallax-depth: 1.65;
        inset: -3rem;
        background:
            radial-gradient(circle at 54% 66%, #ca9affc4 0 1.5px, transparent 3.5px),
            radial-gradient(circle at 62% 72%, #d7bcffb8 0 1px, transparent 3px),
            radial-gradient(circle at 73% 80%, #b587ffad 0 1.5px, transparent 4px),
            radial-gradient(circle at 79% 63%, #e4ceff91 0 1px, transparent 3px),
            radial-gradient(circle at 85% 72%, #d1aaff9c 0 1.5px, transparent 4px),
            radial-gradient(circle at 89% 46%, #d7bcff87 0 1px, transparent 3px);
    }

    .error-header {
        padding: clamp(1.25rem, 4vw, 2.75rem) var(--error-gutter) 0;
    }

    .error-brand {
        display: inline-flex;
        align-items: center;
        gap: .7rem;
        min-height: 2.75rem;
        border-radius: .375rem;
        color: inherit;
        font-size: 1.0625rem;
        font-weight: 700;
        text-decoration: none;
    }

    .error-brand img {
        object-fit: contain;
    }

    .error-main {
        display: grid;
        align-items: center;
        padding: 3rem var(--error-gutter) clamp(4.5rem, 10vh, 8rem);
    }

    .error-copy {
        width: min(41rem, 47vw);
    }

    .error-status {
        display: flex;
        align-items: center;
        gap: .875rem;
        margin: 0 0 1.125rem;
        color: var(--error-accent);
        font: 700 .9375rem / 1.2 ui-monospace, monospace;
        letter-spacing: .18em;
    }

    .error-status::before {
        width: 2rem;
        height: 1px;
        background: currentColor;
        content: '';
    }

    .error-copy h1 {
        max-width: 13ch;
        margin: 0;
        font-size: clamp(3rem, 5.3vw, 5.5rem);
        font-weight: 750;
        line-height: 1.04;
        letter-spacing: -.06em;
        overflow-wrap: anywhere;
        text-wrap: balance;
    }

    .error-description {
        max-width: 32ch;
        margin: 1.25rem 0 0;
        color: var(--error-muted);
        font-size: clamp(1.0625rem, 1.45vw, 1.25rem);
        line-height: 1.65;
    }

    .error-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .8rem;
        min-height: 3rem;
        margin-top: 1.75rem;
        padding: .65rem 1.125rem;
        border-radius: .625rem;
        background: var(--error-action);
        color: #fff;
        font-weight: 650;
        text-decoration: none;
    }

    .error-action:hover {
        background: var(--error-action-hover);
    }

    .error-brand:focus-visible,
    .error-action:focus-visible {
        outline: 2px solid var(--error-accent);
        outline-offset: 4px;
    }

    @media (max-width: 48rem) {
        .error-page {
            --error-scene-height: clamp(18rem, 52svh, 33rem);
        }

        .error-scene {
            bottom: auto;
            height: var(--error-scene-height);
        }

        .error-scene-art,
        .error-parallax-backdrop img {
            object-position: 86% 45%;
        }

        .error-parallax-cloak {
            top: 49%;
            left: 53%;
            width: 91%;
            height: 72%;
        }

        .error-parallax-halo {
            top: 67%;
            left: 56%;
            width: 79%;
        }

        .error-parallax-motes {
            left: -45%;
        }

        .error-scene::after {
            background: linear-gradient(180deg, rgba(15, 15, 26, .62), transparent 29%, transparent 55%, var(--error-canvas));
        }

        .error-brand {
            color: #f8fafc;
        }

        .error-brand:focus-visible {
            outline-color: #d6bdff;
        }

        .error-main {
            align-items: start;
            padding-top: calc(var(--error-scene-height) - 5.25rem);
            padding-bottom: 3rem;
        }

        .error-copy {
            width: min(100%, 33rem);
        }

        .error-copy h1 {
            max-width: 16ch;
            font-size: clamp(2.5rem, 8vw, 4.375rem);
        }
    }

    @media (prefers-reduced-motion: no-preference) {
        .error-scene-art {
            animation: cloak-reveal .8s ease-out both;
        }

        .error-parallax-cloak img {
            animation: cloak-drift 8.7s ease-in-out infinite, cloak-sway 6.1s ease-in-out infinite;
        }

        @keyframes cloak-reveal {
            from {
                opacity: .64;
                transform: scale(1.04);
            }
        }

        @keyframes cloak-drift {
            0%, 100% { translate: 0 0; }
            18% { translate: -7px -9px; }
            37% { translate: 5px -5px; }
            53% { translate: 8px 4px; }
            72% { translate: -4px -11px; }
            89% { translate: 3px 4px; }
        }

        @keyframes cloak-sway {
            0%, 100% { rotate: 0deg; }
            26% { rotate: -1.35deg; }
            64% { rotate: .95deg; }
        }
    }
</style>
