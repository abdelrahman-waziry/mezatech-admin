import { html, nothing } from 'lit';
import { searchProducts } from '../options.js';
import { errorBanner, heading, optionCard, primaryButton, skeleton, stepForm } from './shared.js';

const SEARCH_THRESHOLD = 6;

function productLabel(product) {
    return product.brand?.name ? `${product.brand.name} ${product.name}` : product.name;
}

function groupByBrand(products) {
    const groups = new Map();
    for (const product of products) {
        const brand = product.brand?.name ?? '';
        groups.set(brand, [...(groups.get(brand) ?? []), product]);
    }

    return [...groups];
}

function modelPicker(ctx) {
    const { state, dispatch, t, products } = ctx;
    const matches = searchProducts(products, state.search);
    const select = (product) => dispatch({ type: 'SELECT_PRODUCT', productId: product.id });

    if (state.pending.catalog) return skeleton(ctx, 4);
    if (!products.length) {
        return state.error ? nothing : html`<p class="ti-empty">${t('no-devices')}</p>`;
    }

    return html`
        ${products.length > SEARCH_THRESHOLD
            ? html`
                  <input
                      class="ti-input ti-search"
                      part="input search"
                      type="search"
                      autocomplete="off"
                      placeholder=${t('search-model')}
                      aria-label=${t('search-model')}
                      .value=${state.search}
                      @input=${(e) => dispatch({ type: 'SEARCH', value: e.target.value })}
                      @keydown=${(e) => {
                          if (e.key !== 'Enter' || e.isComposing) return;
                          e.preventDefault();
                          if (matches.length === 1) select(matches[0]);
                      }}
                  />
              `
            : nothing}
        <p class="ti-empty" role="status">${matches.length ? nothing : t('no-models')}</p>
        <div class="ti-models" part="model-list">
            ${groupByBrand(matches).map(
                ([brand, items]) => html`
                    <div role="group" aria-label=${brand || nothing}>
                        ${brand ? html`<p class="ti-brand" aria-hidden="true">${brand}</p>` : nothing}
                        ${items.map(
                            (product) => html`
                                <button type="button" class="ti-model" part="model" @click=${() => select(product)}>
                                    ${product.name}
                                </button>
                            `
                        )}
                    </div>
                `
            )}
        </div>
    `;
}

function variantPicker(ctx) {
    const { state, dispatch, t } = ctx;

    if (state.pending.variants) return skeleton(ctx, 1);
    if (!state.variants.length) {
        return state.error ? nothing : html`<p class="ti-empty">${t('no-variants')}</p>`;
    }

    return html`
        <div class="ti-variants" role="radiogroup" aria-labelledby="ti-variant-label">
            ${state.variants.map((variant) =>
                optionCard({
                    type: 'radio',
                    name: 'variant',
                    label: variant.name,
                    checked: String(variant.id) === String(state.selectedVariantId),
                    onChange: () => dispatch({ type: 'SELECT_VARIANT', variantId: variant.id }),
                })
            )}
        </div>
    `;
}

export function deviceSelectStep(ctx) {
    const { state, dispatch, t, products } = ctx;
    const selected = products.find((product) => String(product.id) === String(state.selectedProductId));

    return stepForm(
        () => dispatch({ type: 'GO_TO_QUESTIONNAIRE' }),
        html`
            ${heading(t('trade-in'), t('select-device'), t('choose-device'))}
            ${errorBanner(ctx, ['catalog', 'variants'])}

            <div class="ti-field">
                <p class="ti-label">${t('model')}</p>
                ${selected
                    ? html`
                          <div class="ti-selected" part="selected-model">
                              <strong>${productLabel(selected)}</strong>
                              <button
                                  type="button"
                                  class="ti-link"
                                  @click=${() => dispatch({ type: 'SELECT_PRODUCT', productId: null })}
                              >
                                  ${t('change')}
                              </button>
                          </div>
                      `
                    : modelPicker(ctx)}
            </div>

            ${selected
                ? html`
                      <div class="ti-field">
                          <p class="ti-label" id="ti-variant-label">${t('variant')}</p>
                          ${variantPicker(ctx)}
                      </div>
                  `
                : nothing}

            <div class="ti-actions" part="actions">
                ${primaryButton(t('continue'), {
                    disabled: !selected || !state.selectedVariantId || !state.questionnaire,
                })}
            </div>
        `
    );
}
