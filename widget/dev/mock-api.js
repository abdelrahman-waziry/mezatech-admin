// In-browser stand-in for /api/v1/vendor/public so the widget can be developed without the backend.
// questionnaire.json is a copy of config/questionnaires.php.
import questionnaire from './questionnaire.json';

const MODELS = {
    Apple: ['iPhone 12', 'iPhone 13', 'iPhone 13 Pro', 'iPhone 14', 'iPhone 15 Pro Max'],
    Samsung: ['Galaxy S22', 'Galaxy S23 Ultra', 'Galaxy A54'],
    Oppo: ['Reno 8'],
};
const products = Object.entries(MODELS)
    .flatMap(([brand, names]) => names.map((name) => ({ name, brand: { name: brand } })))
    .map((product, index) => ({ id: index + 1, ...product }));

const PART_NAMES = { 0: 'Power', 1: 'Repaired before', 2: 'Battery', 3: 'Screen', 4: 'Back glass', 12: 'Back camera' };

function respond(path, options) {
    const variants = path.match(/^\/products\/(\d+)\/variants$/);
    if (path === '/products') return products;
    if (variants) return ['128GB', '256GB', '512GB'].map((name, i) => ({ id: variants[1] * 10 + i, name }));
    if (path === '/questionnaires/trade-in') return questionnaire;
    if (path.startsWith('/parts')) {
        const productId = Number(new URLSearchParams(path.split('?')[1]).get('productId'));
        return Object.entries(PART_NAMES).map(([type, name]) => ({
            id: productId * 100 + Number(type), name, type: Number(type), product_id: productId,
        }));
    }
    if (path === '/calculate') {
        const { partsWithValuesMap } = JSON.parse(options.body);
        const deductions = Object.values(partsWithValuesMap).filter((value) => value === 0).length * 1250.5;
        return { variantPrice: 18500, partsTotal: -deductions, finalPrice: 18500 - deductions };
    }

    return null;
}

/** mock.failNext = '/calculate' makes the next matching request fail with a 500. */
export const mock = { base: 'https://mock.test', delay: 300, failNext: null, requests: [] };

export function installMockApi() {
    const realFetch = window.fetch;
    window.fetch = async (url, options = {}) => {
        if (!String(url).startsWith(mock.base)) return realFetch(url, options);

        const path = String(url).slice(mock.base.length);
        mock.requests.push({ path, body: options.body ?? null });
        await new Promise((resolve) => setTimeout(resolve, mock.delay));

        if (mock.failNext && path.includes(mock.failNext)) {
            mock.failNext = null;
            return Response.json({ message: 'Mock failure' }, { status: 500 });
        }

        return Response.json({ data: respond(path, options) });
    };
}
