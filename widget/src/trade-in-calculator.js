import { LitElement, html, nothing } from 'lit';
import { keyed } from 'lit/directives/keyed.js';
import { widgetStyles } from './styles.js';
import { ApiClient } from './api-client.js';
import { STEPS, createInitialState, flowProgress, reducer } from './state-machine.js';
import { buildCalculatePayload } from './payload-builder.js';
import { CUSTOMER_FIELDS, compilePhonePattern, invalidCustomerFields, normalizePhone } from './customer.js';
import {
    STYLE_ATTRIBUTES,
    createMoneyFormatter,
    filterProducts,
    jsonAttribute,
    jsonChanged,
    readableTextColor,
    resolveColor,
} from './options.js';
import { deviceSelectStep } from './steps/device-select.js';
import { questionnaireStep } from './steps/questionnaire-step.js';
import { partsSelectStep } from './steps/parts-select.js';
import { contactStep } from './steps/contact-form.js';
import { resultSummaryStep, notEligibleStep } from './steps/result-summary.js';
import { createTranslator, isRtl, normalizeLanguage, translateQuestionnaireStep } from './i18n.js';

const AUTO_ADVANCE_DELAY = 250;

const STEP_VIEWS = {
    [STEPS.DEVICE_SELECT]: deviceSelectStep,
    [STEPS.QUESTIONNAIRE]: questionnaireStep,
    [STEPS.PARTS_SELECT]: partsSelectStep,
    [STEPS.CONTACT]: contactStep,
    [STEPS.RESULT]: resultSummaryStep,
    [STEPS.NOT_ELIGIBLE]: notEligibleStep,
};

const ERROR_KEYS = {
    missing_client_id: 'error-missing-client',
    invalid_client_id: 'error-invalid-client',
    suspended_vendor: 'error-suspended-client',
    origin_not_allowed: 'error-origin',
};

function errorKey(error) {
    if (error?.status === 429) return 'error-rate-limit';
    if (error?.status === 422) return 'error-quote';

    return ERROR_KEYS[error?.code] ?? 'generic-error';
}

/** Identifies what is on screen, so a change means the customer moved to another view. */
function viewKey(state) {
    return [state.step, state.step === STEPS.QUESTIONNAIRE ? state.questionnaireStepIndex : '', state.decision ?? ''].join(':');
}

/** Every attribute, CSS variable, part, slot, event and method is documented in widget/README.md. */
export class TradeInCalculator extends LitElement {
    static styles = widgetStyles;

    static properties = {
        apiBase: { attribute: 'api-base', type: String },
        clientId: { attribute: 'client-id', type: String },
        language: { type: String },
        lang: { type: String },

        // look
        theme: { type: String, reflect: true },
        primaryColor: { attribute: 'primary-color', type: String },
        backgroundColor: { attribute: 'background-color', type: String },
        textColor: { attribute: 'text-color', type: String },
        radius: { type: String },
        maxWidth: { attribute: 'max-width', type: String },
        fontFamily: { attribute: 'font-family', type: String },

        // content
        messages: { converter: jsonAttribute, hasChanged: jsonChanged },
        currency: { type: String },
        locale: { type: String },
        hideProgress: { attribute: 'hide-progress', type: Boolean },
        hideBreakdown: { attribute: 'hide-breakdown', type: Boolean },

        // behaviour
        productId: { attribute: 'product-id', type: String },
        variantId: { attribute: 'variant-id', type: String },
        excludeBrands: { attribute: 'exclude-brands', type: String },
        customer: { converter: jsonAttribute, hasChanged: jsonChanged },
        phonePattern: { attribute: 'phone-pattern', type: String },
        autoAdvance: { attribute: 'auto-advance', type: Boolean },
    };

    constructor() {
        super();
        this.apiBase = '';
        this.clientId = '';
        this.excludeBrands = 'oppo';
        this._state = createInitialState();
        this._run = 0; // bumped on restart or reconfiguration so late responses are dropped
        this._pointerUsed = false;
    }

    connectedCallback() {
        super.connectedCallback();
        if (!this.fontFamily) this._ensureFontLoaded();
    }

    disconnectedCallback() {
        super.disconnectedCallback();
        clearTimeout(this._advanceTimer);
    }

    /** Clears the answers and returns to device selection. */
    restart() {
        this.dispatch({ type: 'RESTART' });
    }

    _ensureFontLoaded() {
        const fontId = 'trade-in-widget-ibm-plex-sans-arabic';
        if (document.getElementById(fontId)) return;

        const preconnect = document.createElement('link');
        preconnect.rel = 'preconnect';
        preconnect.href = 'https://fonts.googleapis.com';
        document.head.appendChild(preconnect);

        const fontLink = document.createElement('link');
        fontLink.id = fontId;
        fontLink.rel = 'stylesheet';
        fontLink.href = 'https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap';
        document.head.appendChild(fontLink);
    }

    dispatch = (action) => {
        const previous = this._state;
        this._state = reducer(previous, action);
        this.requestUpdate();

        if (action.type === 'SELECT_PRODUCT' && action.productId != null) {
            this._loadVariants();
        }

        if (action.type === 'GO_TO_QUESTIONNAIRE' && !this._state.partsLoaded) {
            this._loadParts();
        }

        if (action.type === 'RESTART') {
            this._run++;
            if (this._state.pending.catalog) this._loadCatalog(); // its response was just dropped
            else this._applyPreselection();
        }

        this._announceStep(previous);
    };

    _announceStep(previous) {
        const state = this._state;
        if (viewKey(previous) === viewKey(state)) return;

        clearTimeout(this._advanceTimer);
        this._focusHeading = true;

        const moved = previous.step !== state.step || previous.questionnaireStepIndex !== state.questionnaireStepIndex;
        if (moved) {
            this._emit('trade-in:step-change', {
                step: state.step,
                previousStep: previous.step,
                questionKey:
                    state.step === STEPS.QUESTIONNAIRE
                        ? (state.questionnaire?.steps[state.questionnaireStepIndex]?.key ?? null)
                        : null,
            });
        }
    }

    /** Runs one API request with its own pending and error state. Resolves to true on success. */
    async _request(scope, load, productId) {
        const run = this._run;
        const isCurrent = () => run === this._run;

        this.dispatch({ type: 'PENDING', scope, value: true, productId });
        try {
            const actions = await load();
            if (!isCurrent()) return false;

            this.dispatch({ type: 'PENDING', scope, value: false, productId });
            actions.forEach(this.dispatch);
            return true;
        } catch (error) {
            if (!isCurrent()) return false;

            this.dispatch({ type: 'PENDING', scope, value: false, productId });
            this.dispatch({ type: 'ERROR', scope, key: errorKey(error), productId });
            this._emit('trade-in:error', { scope, status: error?.status ?? null, code: error?.code ?? null });
            return false;
        }
    }

    async _loadCatalog() {
        const loaded = await this._request('catalog', async () => {
            const [products, questionnaire] = await Promise.all([this._api.getProducts(), this._api.getQuestionnaire()]);
            return [
                { type: 'PRODUCTS_LOADED', products },
                { type: 'QUESTIONNAIRE_LOADED', questionnaire },
            ];
        });
        if (!loaded) return;

        this._applyPreselection();
        this._emit('trade-in:ready', { products: this._products.length });
    }

    async _loadVariants() {
        const productId = this._state.selectedProductId;
        const loaded = await this._request(
            'variants',
            async () => [{ type: 'VARIANTS_LOADED', productId, variants: await this._api.getVariants(productId) }],
            productId
        );

        const wanted = String(productId) === String(this.productId) && this.variantId;
        if (loaded && wanted && this._state.variants.some((variant) => String(variant.id) === String(wanted))) {
            this.dispatch({ type: 'SELECT_VARIANT', variantId: wanted });
        }
    }

    _loadParts() {
        const productId = this._state.selectedProductId;

        return this._request(
            'parts',
            async () => [{ type: 'PARTS_LOADED', productId, parts: await this._api.getParts(productId) }],
            productId
        );
    }

    _retry = (scope) => {
        if (scope === 'catalog') this._loadCatalog();
        if (scope === 'variants') this._loadVariants();
        if (scope === 'parts') this._loadParts();
    };

    _applyPreselection() {
        const isOffered = this._products.some((product) => String(product.id) === String(this.productId));

        if (this.productId && isOffered && this._state.step === STEPS.DEVICE_SELECT && !this._state.selectedProductId) {
            this.dispatch({ type: 'SELECT_PRODUCT', productId: this.productId });
        }
    }

    _submit = async () => {
        if (this._state.pending.quote) return;

        const pattern = compilePhonePattern(this.phonePattern);
        const invalid = invalidCustomerFields(this._state.customer, pattern);
        if (invalid.length) {
            this.dispatch({ type: 'TOUCH', fields: CUSTOMER_FIELDS });
            await this.updateComplete;
            this.renderRoot.querySelector('[aria-invalid="true"]')?.focus();
            return;
        }

        this.dispatch({
            type: 'UPDATE_CUSTOMER',
            customer: { phoneNumber: normalizePhone(this._state.customer.phoneNumber, pattern) },
        });

        const run = this._run;
        const loaded = await this._request('quote', async () => {
            // Pricing depends on the parts list, so never quote without it.
            if (!this._state.partsLoaded) {
                const { selectedProductId: productId } = this._state;
                const parts = await this._api.getParts(productId);
                if (run !== this._run) return [];
                this.dispatch({ type: 'PARTS_LOADED', productId, parts });
            }

            return [{ type: 'RESULT_LOADED', result: await this._api.calculate(buildCalculatePayload(this._state)) }];
        });

        if (loaded) this._emit('trade-in:quote', { result: this._state.result });
    };

    _decide = (decision) => {
        const { result } = this._state;
        const detail = decision === 'accepted' ? { result, payload: buildCalculatePayload(this._state) } : { result };

        // Calling preventDefault() on the event keeps the offer on screen for pages that show their own confirmation.
        if (this._emit(`trade-in:${decision}`, detail, true)) {
            this.dispatch({ type: 'DECIDE', decision });
        }
    };

    /** Returns false when a listener cancelled the event. */
    _emit(name, detail, cancelable = false) {
        const legacyName = { 'trade-in:accepted': 'onaccepted', 'trade-in:rejected': 'onrejected' }[name];

        return [name, legacyName]
            .filter(Boolean)
            .map((type) => this.dispatchEvent(new CustomEvent(type, { detail, bubbles: true, composed: true, cancelable })))
            .every(Boolean);
    }

    // Radios fire the same change event for taps and arrow keys. Only taps may auto-advance,
    // otherwise keyboard users could never move past the first option.
    _advance = {
        pointerDown: () => {
            this._pointerUsed = true;
        },
        answered: () => {
            const tapped = this._pointerUsed;
            this._pointerUsed = false;
            clearTimeout(this._advanceTimer);
            if (!this.autoAdvance || !tapped) return;

            this._advanceTimer = setTimeout(() => this.dispatch({ type: 'QUESTIONNAIRE_NEXT' }), AUTO_ADVANCE_DELAY);
        },
    };

    get _products() {
        return filterProducts(this._state.products, this.excludeBrands);
    }

    willUpdate(changed) {
        for (const [property, cssProperty] of Object.entries(STYLE_ATTRIBUTES)) {
            if (!changed.has(property)) continue;

            if (this[property]) this.style.setProperty(cssProperty, this[property]);
            else if (changed.get(property)) this.style.removeProperty(cssProperty);
        }

        this.style.setProperty('--_ti-on-primary', this._onPrimaryColor());

        if (changed.has('customer') && this.customer) {
            const known = CUSTOMER_FIELDS.filter((field) => this.customer[field] != null);
            this._state = reducer(this._state, {
                type: 'UPDATE_CUSTOMER',
                customer: Object.fromEntries(known.map((field) => [field, String(this.customer[field])])),
            });
        }
    }

    updated(changed) {
        if (changed.has('apiBase') || changed.has('clientId')) {
            this._run++;
            this._api = new ApiClient(this.apiBase ?? '', this.clientId ?? '');
            this._loadCatalog();
        } else if (changed.has('productId')) {
            this._applyPreselection();
        }

        if (this._focusHeading) {
            this._focusHeading = false;
            this._moveToHeading();
        }
    }

    /** Lets screen readers announce the new step, and brings it into view if the page scrolled past it. */
    _moveToHeading() {
        this.renderRoot.querySelector('.ti-title')?.focus({ preventScroll: true });

        const card = this.renderRoot.querySelector('.ti-card');
        if (card && card.getBoundingClientRect().top < 0) card.scrollIntoView({ block: 'start' });
    }

    _onPrimaryColor() {
        const rgb = resolveColor(getComputedStyle(this).getPropertyValue('--ti-primary').trim());
        return rgb ? readableTextColor(rgb) : '#ffffff';
    }

    render() {
        const state = this._state;
        const language = normalizeLanguage(this.language || this.lang);
        const t = createTranslator(language, this.messages);
        const progress = Math.round(flowProgress(state) * 100);

        const view = STEP_VIEWS[state.step]({
            state,
            dispatch: this.dispatch,
            t,
            translateStep: (step) => translateQuestionnaireStep(step, language, this.messages),
            money: createMoneyFormatter(
                this.locale || (language === 'ar' ? 'ar-EG-u-nu-latn' : 'en'),
                this.currency ?? t('currency')
            ),
            products: this._products,
            hideBreakdown: this.hideBreakdown,
            phonePattern: compilePhonePattern(this.phonePattern),
            autoAdvance: this._advance,
            retry: this._retry,
            submit: this._submit,
            decide: this._decide,
        });

        // Bound as .style (a property) because a style attribute is blocked by a strict style-src policy.
        return html`
            <div
                class="ti-card"
                part="card"
                lang=${language}
                dir=${isRtl(language) ? 'rtl' : 'ltr'}
                @keydown=${() => {
                    this._pointerUsed = false;
                }}
            >
                <slot name="header"></slot>
                ${this.hideProgress
                    ? nothing
                    : html`
                          <div
                              class="ti-progress"
                              part="progress"
                              role="progressbar"
                              aria-label=${t('progress')}
                              aria-valuemin="0"
                              aria-valuemax="100"
                              aria-valuenow=${progress}
                          >
                              <div class="ti-progress-bar" part="progress-bar" .style=${`width:${Math.max(progress, 4)}%`}></div>
                          </div>
                      `}
                ${keyed(viewKey(state), view)}
                <slot name="footer"></slot>
            </div>
        `;
    }
}

if (!customElements.get('trade-in-calculator')) {
    customElements.define('trade-in-calculator', TradeInCalculator);
}
