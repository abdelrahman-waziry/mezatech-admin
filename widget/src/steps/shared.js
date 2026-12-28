import { html, nothing } from 'lit';

export function errorBanner({ state, t, retry }, scopes) {
    const { error } = state;
    if (!error || !scopes.includes(error.scope)) return nothing;

    return html`
        <div class="ti-error" part="error" role="alert">
            <span>${t(error.key)}</span>
            ${error.scope === 'quote'
                ? nothing
                : html`<button type="button" class="ti-link" @click=${() => retry(error.scope)}>${t('try-again')}</button>`}
        </div>
    `;
}

export function heading(eyebrow, title, subtitle, aside = nothing) {
    return html`
        ${eyebrow ? html`<p class="ti-eyebrow" part="eyebrow"><span>${eyebrow}</span>${aside}</p>` : nothing}
        <h2 class="ti-title" part="title" tabindex="-1">${title}</h2>
        ${subtitle ? html`<p class="ti-subtitle" part="subtitle">${subtitle}</p>` : nothing}
    `;
}

export function backButton({ state, dispatch, t }) {
    return html`
        <button
            type="button"
            class="ti-btn is-ghost"
            part="button button-back"
            ?disabled=${state.pending.quote}
            @click=${() => dispatch({ type: 'BACK' })}
        >
            <span class="ti-arrow" aria-hidden="true">←</span> ${t('back')}
        </button>
    `;
}

export function primaryButton(label, { disabled = false, busy = false } = {}) {
    return html`
        <button type="submit" class="ti-btn is-primary" part="button button-primary" ?disabled=${disabled || busy}>
            ${busy ? html`<span class="ti-spinner" aria-hidden="true"></span>` : nothing}${label}
        </button>
    `;
}

/** Wraps a step in a form so Enter always triggers its primary action. */
export function stepForm(onSubmit, content) {
    return html`
        <form
            class="ti-step"
            novalidate
            @submit=${(event) => {
                event.preventDefault();
                onSubmit();
            }}
        >
            ${content}
        </form>
    `;
}

export function skeleton({ t }, rows) {
    return html`
        <div role="status" class="ti-skeleton">
            <span class="ti-sr-only">${t('loading')}</span>
            ${Array.from({ length: rows }, () => html`<div class="ti-skeleton-row"></div>`)}
        </div>
    `;
}

/** A radio or checkbox drawn as a full-width card. */
export function optionCard({ type, name, label, checked, onChange, onPointerDown }) {
    return html`
        <label
            class="ti-option ${checked ? 'is-active' : ''}"
            part="option ${checked ? 'option-selected' : ''}"
            @pointerdown=${onPointerDown ?? nothing}
        >
            <input type=${type} name=${name} .checked=${checked} @change=${(event) => onChange(event.target.checked)} />
            <span>${label}</span>
        </label>
    `;
}
