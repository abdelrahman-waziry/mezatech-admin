import { css } from 'lit';

export const widgetStyles = css`
    :host {
        display: block;
        width: 100%;
        box-sizing: border-box;
        font-family: var(--ti-font, 'IBM Plex Sans Arabic', sans-serif);
        --ti-primary: #2563eb;
        --ti-bg: #ffffff;
        --ti-text: #111827;
        --ti-danger: #b91c1c;
        --ti-radius: 14px;
        --ti-padding: 1.5rem;
        --ti-max-width: 480px;
        --ti-shadow: 0 8px 24px rgba(17, 24, 39, 0.08);
        /* derived, so a custom background and text colour stay consistent */
        --ti-muted: color-mix(in srgb, var(--ti-text) 65%, var(--ti-bg));
        --ti-border: color-mix(in srgb, var(--ti-text) 14%, var(--ti-bg));
        --ti-surface: color-mix(in srgb, var(--ti-primary) 8%, var(--ti-bg));
        /* the brand colour, pulled towards the text colour so it stays legible as text */
        --_ti-accent-text: color-mix(in srgb, var(--ti-primary) 60%, var(--ti-text));
    }

    :host([hidden]) {
        display: none;
    }

    :host([theme='dark']) {
        color-scheme: dark;
        --ti-bg: #111827;
        --ti-text: #f9fafb;
        --ti-danger: #fca5a5;
        --ti-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
    }

    @media (prefers-color-scheme: dark) {
        :host([theme='auto']) {
            color-scheme: dark;
            --ti-bg: #111827;
            --ti-text: #f9fafb;
            --ti-danger: #fca5a5;
            --ti-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
        }
    }

    *,
    *::before,
    *::after {
        box-sizing: border-box;
    }

    .ti-card {
        font-family: inherit;
        background: var(--ti-bg);
        color: var(--ti-text);
        border-radius: var(--ti-radius);
        border: 1px solid var(--ti-border);
        padding: var(--ti-padding);
        max-width: var(--ti-max-width);
        margin: 0 auto;
        box-shadow: var(--ti-shadow);
        line-height: 1.5;
    }

    ::slotted([slot='header']) {
        display: block;
        margin-bottom: 1.25rem;
    }

    .ti-step {
        animation: ti-fade-in 0.2s ease;
    }

    p {
        margin: 0;
    }

    .ti-sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
    }

    :is(button, .ti-option input):focus-visible {
        outline: 2px solid var(--_ti-accent-text);
        outline-offset: 2px;
    }

    /* letter-spacing breaks the joins between Arabic letters */
    .ti-card[dir='rtl'] * {
        letter-spacing: normal;
    }

    .ti-card[dir='rtl'] .ti-arrow {
        display: inline-block;
        transform: scaleX(-1);
    }

    .ti-card button,
    .ti-card input,
    .ti-card select,
    .ti-card textarea {
        font-family: inherit;
    }

    @keyframes ti-fade-in {
        from {
            opacity: 0;
            transform: translateY(4px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .ti-eyebrow {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--ti-muted);
        margin-bottom: 0.75rem;
    }

    .ti-title {
        font-size: 1.25rem;
        font-weight: 700;
        margin: 0 0 0.25rem;
        letter-spacing: -0.01em;
        text-wrap: balance;
    }

    .ti-title:focus {
        outline: none;
    }

    .ti-subtitle {
        color: var(--ti-muted);
        font-size: 0.9rem;
        margin: 0 0 1.25rem;
    }

    .ti-progress {
        height: 5px;
        border-radius: 999px;
        background: var(--ti-border);
        margin-bottom: 1.25rem;
        overflow: hidden;
    }

    .ti-progress-bar {
        height: 100%;
        border-radius: inherit;
        background: var(--ti-primary);
        transition: width 0.3s ease;
    }

    .ti-field {
        margin-bottom: 1.1rem;
    }

    .ti-label {
        display: block;
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 0.4rem;
    }

    .ti-input {
        width: 100%;
        min-height: 2.75rem;
        padding: 0.7rem 0.85rem;
        border-radius: max(0px, calc(var(--ti-radius) - 6px));
        border: 1.5px solid var(--ti-border);
        /* below 16px iOS zooms the page when the field is focused */
        font-size: 1rem;
        background: var(--ti-bg);
        color: var(--ti-text);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ti-input::placeholder {
        color: var(--ti-muted);
        opacity: 1;
    }

    .ti-card[dir='rtl'] .ti-input {
        text-align: right;
    }

    .ti-input:focus-visible {
        outline: none;
        border-color: var(--_ti-accent-text);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--ti-primary) 25%, transparent);
    }

    .ti-input[aria-invalid='true'] {
        border-color: var(--ti-danger);
    }

    .ti-field-error {
        color: var(--ti-danger);
        font-size: 0.85rem;
        margin-top: 0.35rem;
    }

    .ti-models {
        max-height: 17rem;
        overflow-y: auto;
        border: 1.5px solid var(--ti-border);
        border-radius: max(0px, calc(var(--ti-radius) - 6px));
    }

    .ti-models:empty,
    .ti-empty:empty {
        display: none;
    }

    .ti-search {
        margin-bottom: 0.6rem;
    }

    .ti-brand {
        position: sticky;
        top: 0;
        padding: 0.4rem 0.85rem;
        background: var(--ti-bg);
        color: var(--ti-muted);
        font-size: 0.8rem;
        font-weight: 600;
    }

    .ti-model {
        display: block;
        width: 100%;
        min-height: 2.75rem;
        padding: 0.55rem 0.85rem;
        border: none;
        background: transparent;
        color: var(--ti-text);
        font-size: 0.95rem;
        text-align: start;
        cursor: pointer;
    }

    .ti-model:hover {
        background: var(--ti-surface);
    }

    .ti-model:focus-visible {
        outline-offset: -2px;
    }

    .ti-selected {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        min-height: 2.75rem;
        padding: 0.55rem 0.85rem;
        border: 1.5px solid var(--ti-primary);
        border-radius: max(0px, calc(var(--ti-radius) - 6px));
        background: var(--ti-surface);
        overflow-wrap: anywhere;
    }

    .ti-variants {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, 8.5rem), 1fr));
        gap: 0.6rem;
    }

    .ti-variants .ti-option {
        margin-bottom: 0;
    }

    .ti-empty {
        color: var(--ti-muted);
        font-size: 0.9rem;
        padding: 0.5rem 0;
    }

    .ti-options {
        margin-top: 1rem;
    }

    .ti-link {
        flex-shrink: 0;
        padding: 0.35rem 0;
        border: none;
        background: none;
        color: inherit;
        font-size: 0.9rem;
        font-weight: 600;
        text-decoration: underline;
        text-underline-offset: 3px;
        cursor: pointer;
    }

    .ti-edit {
        margin-top: 0.9rem;
        color: var(--ti-muted);
    }

    .ti-skeleton-row {
        height: 2.75rem;
        margin-bottom: 0.6rem;
        border-radius: max(0px, calc(var(--ti-radius) - 6px));
        background: var(--ti-border);
        animation: ti-pulse 1.2s ease-in-out infinite alternate;
    }

    @keyframes ti-pulse {
        to {
            opacity: 0.45;
        }
    }

    .ti-option {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        min-height: 2.75rem;
        padding: 0.75rem 0.9rem;
        border-radius: max(0px, calc(var(--ti-radius) - 4px));
        border: 1.5px solid var(--ti-border);
        margin-bottom: 0.6rem;
        cursor: pointer;
        font-size: 0.92rem;
        transition: border-color 0.15s ease, background 0.15s ease, transform 0.1s ease;
    }

    .ti-option:hover {
        border-color: color-mix(in srgb, var(--ti-primary) 45%, var(--ti-border));
    }

    .ti-option:active {
        transform: scale(0.99);
    }

    .ti-option.is-active {
        border-color: var(--ti-primary);
        background: var(--ti-surface);
        font-weight: 600;
    }

    .ti-option input {
        margin: 0;
        accent-color: var(--ti-primary);
        width: 1.05rem;
        height: 1.05rem;
        flex-shrink: 0;
    }

    .ti-followups {
        margin-top: 1.1rem;
    }

    .ti-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-top: 1.5rem;
    }

    .ti-btn {
        min-height: 2.75rem;
        padding: 0.7rem 1.2rem;
        border-radius: max(0px, calc(var(--ti-radius) - 4px));
        border: none;
        font-size: 0.92rem;
        font-weight: 600;
        cursor: pointer;
        transition: filter 0.15s ease, transform 0.1s ease, background 0.15s ease;
    }

    .ti-btn:active {
        transform: scale(0.98);
    }

    .ti-btn.is-primary {
        background: var(--ti-primary);
        color: var(--ti-on-primary, var(--_ti-on-primary, #fff));
        flex: 1;
    }

    .ti-btn.is-primary:hover:not(:disabled) {
        filter: brightness(0.92);
    }

    .ti-btn.is-secondary {
        background: transparent;
        color: var(--ti-text);
        border: 1.5px solid var(--ti-border);
    }

    .ti-btn.is-secondary:hover:not(:disabled) {
        background: var(--ti-surface);
        color: var(--ti-text);
    }

    .ti-btn.is-ghost {
        background: transparent;
        color: var(--ti-muted);
        padding: 0.7rem 0.5rem;
    }

    .ti-btn.is-ghost:hover:not(:disabled) {
        color: var(--ti-text);
    }

    .ti-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .ti-error {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        color: var(--ti-danger);
        background: color-mix(in srgb, var(--ti-danger) 8%, var(--ti-bg));
        border: 1px solid color-mix(in srgb, var(--ti-danger) 30%, var(--ti-bg));
        border-radius: max(0px, calc(var(--ti-radius) - 6px));
        padding: 0.6rem 0.8rem;
        font-size: 0.85rem;
        margin-bottom: 0.9rem;
    }

    .ti-result {
        text-align: center;
    }

    .ti-result-value {
        font-size: 2.25rem;
        font-weight: 800;
        color: var(--_ti-accent-text);
        margin: 0.4rem 0 1rem;
        overflow-wrap: anywhere;
        letter-spacing: -0.02em;
    }

    .ti-result .ti-eyebrow {
        justify-content: center;
    }

    .ti-breakdown {
        margin: 0 0 1.25rem;
        font-size: 0.9rem;
    }

    .ti-breakdown div {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.55rem 0;
        border-top: 1px solid var(--ti-border);
    }

    .ti-breakdown dt {
        color: var(--ti-muted);
    }

    .ti-breakdown dd {
        margin: 0;
        font-weight: 600;
    }

    .ti-spinner {
        width: 1.1rem;
        height: 1.1rem;
        border: 2px solid color-mix(in srgb, currentColor 35%, transparent);
        border-top-color: currentColor;
        border-radius: 50%;
        display: inline-block;
        vertical-align: -2px;
        margin-inline-end: 0.4rem;
        animation: ti-spin 0.7s linear infinite;
    }

    @keyframes ti-spin {
        to {
            transform: rotate(360deg);
        }
    }

    @media (max-width: 480px) {
        .ti-card {
            padding: min(var(--ti-padding), 1.15rem);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        *,
        *::before,
        *::after {
            animation: none !important;
            transition: none !important;
        }
    }
`;
