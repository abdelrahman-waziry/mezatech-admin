import { html, nothing } from 'lit';
import { backButton, heading } from './shared.js';

function button(label, kind, onClick) {
    return html`
        <button type="button" class="ti-btn is-${kind}" part="button button-${kind}" @click=${onClick}>${label}</button>
    `;
}

function breakdown({ state, t, money, hideBreakdown }) {
    const { variantPrice, partsTotal } = state.result;
    if (hideBreakdown || variantPrice == null || partsTotal == null) return nothing;

    return html`
        <dl class="ti-breakdown" part="breakdown">
            <div><dt>${t('device-value')}</dt><dd><bdi>${money(variantPrice)}</bdi></dd></div>
            <div><dt>${t('parts-adjustment')}</dt><dd><bdi>${money(partsTotal)}</bdi></dd></div>
        </dl>
    `;
}

function decidedStep(ctx) {
    const { state, dispatch, t, money } = ctx;
    const accepted = state.decision === 'accepted';

    return html`
        <div class="ti-step ti-result">
            <slot name=${accepted ? 'accepted' : 'declined'}>
                ${heading(
                    null,
                    t(accepted ? 'accepted-title' : 'declined-title'),
                    t(accepted ? 'accepted-subtitle' : 'declined-subtitle', { price: money(state.result.finalPrice) })
                )}
            </slot>
            <div class="ti-actions" part="actions">
                ${accepted
                    ? nothing
                    : button(t('view-offer'), 'primary', () => dispatch({ type: 'DECIDE', decision: null }))}
                ${button(t('start-over'), 'secondary', () => dispatch({ type: 'RESTART' }))}
            </div>
        </div>
    `;
}

export function resultSummaryStep(ctx) {
    const { state, dispatch, t, money, decide } = ctx;
    if (state.decision) return decidedStep(ctx);

    return html`
        <div class="ti-step ti-result">
            ${heading(t('offer'), t('valuation'))}
            <div class="ti-result-value" part="price"><bdi>${money(state.result.finalPrice)}</bdi></div>
            ${breakdown(ctx)}
            <slot name="offer-note"></slot>
            <div class="ti-actions" part="actions">
                ${button(t('decline'), 'secondary', () => decide('rejected'))}
                ${button(t('accept-offer'), 'primary', () => decide('accepted'))}
            </div>
            <button type="button" class="ti-link ti-edit" @click=${() => dispatch({ type: 'BACK' })}>
                ${t('edit-answers')}
            </button>
        </div>
    `;
}

export function notEligibleStep(ctx) {
    const { dispatch, t } = ctx;

    return html`
        <div class="ti-step ti-result">
            <slot name="not-eligible">
                ${heading(t('result'), t('not-eligible'), t('not-eligible-subtitle'))}
            </slot>
            <div class="ti-actions" part="actions">
                ${backButton(ctx)} ${button(t('start-over'), 'primary', () => dispatch({ type: 'RESTART' }))}
            </div>
        </div>
    `;
}
