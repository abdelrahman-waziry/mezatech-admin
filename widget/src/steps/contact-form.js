import { html, nothing } from 'lit';
import { invalidCustomerFields } from '../customer.js';
import { backButton, errorBanner, heading, primaryButton, stepForm } from './shared.js';

const FIELDS = [
    { field: 'name', id: 'ti-name', label: 'full-name', error: 'error-name', type: 'text', autocomplete: 'name' },
    { field: 'email', id: 'ti-email', label: 'email', error: 'error-email', type: 'email', autocomplete: 'email' },
    { field: 'phoneNumber', id: 'ti-phone', label: 'phone-number', error: 'error-phone', type: 'tel', autocomplete: 'tel' },
];

export function contactFormValid(customer, phonePattern = null) {
    return invalidCustomerFields(customer, phonePattern).length === 0;
}

export function contactStep(ctx) {
    const { state, dispatch, t, submit, phonePattern } = ctx;
    const invalid = invalidCustomerFields(state.customer, phonePattern);
    const busy = state.pending.quote;

    return stepForm(
        submit,
        html`
            ${heading(t('almost-done'), t('details'), t('contact-subtitle'))}
            ${errorBanner(ctx, ['parts', 'quote'])}
            ${FIELDS.map(({ field, id, label, error, type, autocomplete }) => {
                const showError = state.touched[field] && invalid.includes(field);

                return html`
                    <div class="ti-field">
                        <label class="ti-label" part="label" for=${id}>${t(label)}</label>
                        <input
                            id=${id}
                            class="ti-input"
                            part="input"
                            type=${type}
                            name=${autocomplete}
                            autocomplete=${autocomplete}
                            dir=${field === 'name' ? 'auto' : 'ltr'}
                            required
                            ?readonly=${busy}
                            aria-invalid=${showError ? 'true' : 'false'}
                            aria-describedby=${showError ? `${id}-error` : nothing}
                            .value=${state.customer[field] ?? ''}
                            @input=${(e) => dispatch({ type: 'UPDATE_CUSTOMER', customer: { [field]: e.target.value } })}
                            @change=${() => dispatch({ type: 'TOUCH', fields: [field] })}
                        />
                        ${showError
                            ? html`<p class="ti-field-error" part="field-error" id="${id}-error">${t(error)}</p>`
                            : nothing}
                    </div>
                `;
            })}

            <slot name="contact-note"></slot>

            <div class="ti-actions" part="actions">
                ${backButton(ctx)} ${primaryButton(busy ? t('calculating') : t('get-quote'), { busy })}
            </div>
        `
    );
}
