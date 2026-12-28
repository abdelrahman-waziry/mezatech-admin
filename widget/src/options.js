// Turns what a vendor writes on the element into values the widget can use.

/** Attribute converter for JSON. Bad JSON is reported and ignored so a typo never breaks the widget. */
export const jsonAttribute = {
    fromAttribute(value) {
        if (!value) return null;

        try {
            return JSON.parse(value);
        } catch {
            console.warn('[trade-in-calculator] Ignored an attribute that is not valid JSON:', value);
            return null;
        }
    },
};

/** Compares by content: frameworks often pass a new but equal object on every render. */
export function jsonChanged(value, previous) {
    return JSON.stringify(value) !== JSON.stringify(previous);
}

/** Attributes that are shortcuts for a CSS property on the element. */
export const STYLE_ATTRIBUTES = {
    primaryColor: '--ti-primary',
    backgroundColor: '--ti-bg',
    textColor: '--ti-text',
    radius: '--ti-radius',
    maxWidth: '--ti-max-width',
    fontFamily: 'font-family',
};

/** Hides products whose brand is in a comma-separated list. */
export function filterProducts(products, excludeBrands) {
    const excluded = String(excludeBrands ?? '')
        .split(',')
        .map((brand) => brand.trim().toLowerCase())
        .filter(Boolean);

    return products.filter((product) => !excluded.includes(String(product.brand?.name ?? '').trim().toLowerCase()));
}

/** Matches every typed word against brand + model, in any order. */
export function searchProducts(products, query) {
    const words = String(query ?? '').toLowerCase().split(/\s+/).filter(Boolean);
    if (!words.length) return products;

    return products.filter((product) => {
        const text = `${product.brand?.name ?? ''} ${product.name}`.toLowerCase();
        return words.every((word) => text.includes(word));
    });
}

export function createMoneyFormatter(locale, currency) {
    let format;
    const options = { minimumFractionDigits: 0, maximumFractionDigits: 2 };

    try {
        format = new Intl.NumberFormat(locale, options);
    } catch {
        format = new Intl.NumberFormat('en', options);
    }

    return (amount) => `${format.format(Number(amount))} ${currency}`.trim();
}

/** Black or white, whichever has the higher WCAG contrast on the given [r, g, b]. */
export function readableTextColor(rgb) {
    const [r, g, b] = rgb.map((channel) => {
        const c = channel / 255;
        return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });
    const luminance = 0.2126 * r + 0.7152 * g + 0.0722 * b;

    return 1.05 / (luminance + 0.05) >= (luminance + 0.05) / 0.05 ? '#ffffff' : '#111111';
}

const colorCache = new Map();

/** Resolves any CSS colour the browser understands to [r, g, b], or null. */
export function resolveColor(color) {
    if (!color || !globalThis.CSS?.supports('color', color)) return null;

    if (!colorCache.has(color)) {
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 1;
        const context = canvas.getContext('2d', { willReadFrequently: true });
        if (!context) return null;

        context.fillStyle = color;
        context.fillRect(0, 0, 1, 1);
        colorCache.set(color, [...context.getImageData(0, 0, 1, 1).data].slice(0, 3));
    }

    return colorCache.get(color);
}
