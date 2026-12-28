// Vendor dashboard: turns the customiser form into a live widget preview and an embed snippet.

/** What the widget does when an attribute is absent. Matching values are left out of the snippet. */
export const DEFAULTS = {
    theme: '',
    radius: '14px',
    'max-width': '480px',
    'font-family': '',
    currency: '',
    'exclude-brands': 'oppo',
};

const FLAGS = ['auto-advance', 'hide-progress', 'hide-breakdown'];
const COLORS = ['primary-color', 'background-color', 'text-color'];

const escapeAttribute = (value) =>
    String(value).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

/** Only web addresses are allowed, so a pasted javascript: or malformed value never reaches the page. */
export function logoUrl(value) {
    try {
        const url = new URL(String(value ?? '').trim());
        return ['http:', 'https:'].includes(url.protocol) ? url.href : null;
    } catch {
        return null;
    }
}

/** Widget attributes for the chosen settings, as { name: value }. `true` marks a bare attribute. */
export function widgetAttributes({ language, values, messages }) {
    const attributes = { language: language || 'en' };

    for (const [name, fallback] of Object.entries(DEFAULTS)) {
        const value = String(values[name] ?? fallback).trim();
        if (value !== fallback) attributes[name] = value;
    }
    for (const name of COLORS) {
        if (values[name]) attributes[name] = values[name];
    }
    for (const name of FLAGS) {
        if (values[name]) attributes[name] = true;
    }

    const texts = Object.entries(messages ?? {}).filter(([, text]) => text?.trim());
    if (texts.length) attributes.messages = JSON.stringify(Object.fromEntries(texts.map(([k, v]) => [k, v.trim()])));

    return attributes;
}

export function buildSnippet(settings, { apiBase, clientId, scriptUrl, companyName }) {
    const attributes = { 'api-base': apiBase, 'client-id': clientId, ...widgetAttributes(settings) };
    const lines = Object.entries(attributes).map(([name, value]) =>
        value === true ? `    ${name}` : `    ${name}="${escapeAttribute(value)}"`
    );

    const logo = logoUrl(settings.logo);
    const content = logo
        ? `\n    <img slot="header" src="${escapeAttribute(logo)}" alt="${escapeAttribute(companyName)}" style="max-height: 40px">\n`
        : '';

    let snippet = `<trade-in-calculator\n${lines.join('\n')}\n>${content}</trade-in-calculator>\n\n`;
    snippet += `<script src="${escapeAttribute(scriptUrl)}" defer></script>`;

    if (settings.events) {
        snippet += `
<script>
    const calculator = document.querySelector('trade-in-calculator');

    calculator.addEventListener('onaccepted', (event) => {
        console.log('Trade-in accepted', event.detail);
    });

    calculator.addEventListener('onrejected', (event) => {
        console.log('Trade-in rejected', event.detail);
    });
</script>`;
    }

    return snippet;
}

function init(root) {
    const form = root.querySelector('form');
    const widget = root.querySelector('trade-in-calculator');
    const snippet = root.querySelector('#embed-snippet code');
    const frame = root.querySelector('[data-preview-frame]');
    const config = JSON.parse(root.dataset.widgetCustomizer);
    const storageKey = `widget-customizer:${config.vendorId}`;
    const colorInputs = [...form.querySelectorAll('input[type="color"]')];
    const managed = [...Object.keys(DEFAULTS), ...FLAGS, ...COLORS, 'messages'];

    // A colour input always has a value, so "chosen" is tracked separately from what it displays.
    const setColor = (input, value) => {
        input.value = value || input.defaultValue;
        input.dataset.chosen = value ? '1' : '';
        form.querySelector(`[data-reset-color="${input.name}"]`).hidden = !value;
    };

    function readSettings() {
        const values = {};
        const messages = {};

        for (const field of form.elements) {
            if (!field.name) continue;
            if (field.dataset.message !== undefined) messages[field.name] = field.value;
            else if (field.type === 'checkbox') values[field.name] = field.checked;
            else if (field.type === 'color') values[field.name] = field.dataset.chosen ? field.value : '';
            else if (field.type === 'range') values[field.name] = `${field.value}px`;
            else values[field.name] = field.value;
        }

        return { language: values.language, logo: values.logo, events: values.events, values, messages };
    }

    function restore() {
        let saved = null;
        try {
            saved = JSON.parse(localStorage.getItem(storageKey));
        } catch {
            // storage blocked or corrupted: start from the defaults
        }
        if (!saved?.values) return;

        for (const field of form.elements) {
            const value = field.dataset.message !== undefined ? saved.messages?.[field.name] : saved.values[field.name];
            if (!field.name || value === undefined) continue;
            if (field.type === 'checkbox') field.checked = Boolean(value);
            else if (field.type === 'color') setColor(field, value);
            else if (field.type === 'range') field.value = parseInt(value, 10);
            else field.value = value;
        }
    }

    function updatePreview(settings) {
        const attributes = widgetAttributes(settings);
        // Removing this one would not bring back the widget's built-in default, so always set it.
        attributes['exclude-brands'] ??= DEFAULTS['exclude-brands'];

        for (const name of ['language', ...managed]) {
            const value = attributes[name];
            if (value === undefined) widget.removeAttribute(name);
            else if (widget.getAttribute(name) !== (value === true ? '' : value)) {
                widget.setAttribute(name, value === true ? '' : value);
            }
        }

        const url = logoUrl(settings.logo);
        let image = widget.querySelector('img[slot="header"]');
        if (!url) {
            image?.remove();
        } else if (image?.src !== url) {
            image ??= widget.appendChild(Object.assign(document.createElement('img'), { slot: 'header' }));
            image.alt = config.companyName;
            image.style.maxHeight = '40px';
            image.src = url;
        }
        form.elements.logo.setCustomValidity(settings.logo.trim() && !url ? 'Enter a full address starting with https://' : '');
        root.querySelector('[data-logo-error]').hidden = form.elements.logo.validity.valid;
    }

    function update() {
        const settings = readSettings();

        updatePreview(settings);
        snippet.textContent = buildSnippet(settings, config);
        form.querySelectorAll('[data-value-of]').forEach((output) => {
            output.textContent = `${form.elements[output.dataset.valueOf].value}px`;
        });
        try {
            localStorage.setItem(storageKey, JSON.stringify(settings));
        } catch {
            // the snippet still works without a saved draft
        }
    }

    form.addEventListener('submit', (event) => event.preventDefault());
    form.addEventListener('input', ({ target }) => {
        if (target.type === 'color') setColor(target, target.value);
        update();
    });
    form.addEventListener('click', ({ target }) => {
        const name = target.dataset?.resetColor;
        if (!name) return;
        setColor(form.elements[name], '');
        update();
    });

    root.querySelector('[data-reset-all]').addEventListener('click', () => {
        form.reset();
        colorInputs.forEach((input) => setColor(input, ''));
        update();
    });
    root.querySelector('[data-restart]').addEventListener('click', () => widget.restart());
    root.querySelectorAll('[data-preview-width]').forEach((button, _, buttons) => {
        button.addEventListener('click', () => {
            frame.style.maxWidth = button.dataset.previewWidth;
            buttons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        });
    });

    restore();
    update();
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-widget-customizer]').forEach(init);
}
