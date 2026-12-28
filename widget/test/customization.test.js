import test from 'node:test';
import assert from 'node:assert/strict';
import { compilePhonePattern, invalidCustomerFields, normalizePhone } from '../src/customer.js';
import { createTranslator, translateQuestionnaireStep } from '../src/i18n.js';
import { createMoneyFormatter, filterProducts, readableTextColor, searchProducts } from '../src/options.js';
import { createInitialState, flowProgress, reducer, STEPS } from '../src/state-machine.js';

const run = (state, ...actions) => actions.reduce(reducer, state);
const products = [
    { id: 1, name: 'iPhone 13 Pro', brand: { name: 'Apple' } },
    { id: 2, name: 'Reno 8', brand: { name: 'OPPO' } },
    { id: 3, name: 'Unbranded', brand: null },
];

test('phone numbers are accepted the way people type them', () => {
    assert.equal(normalizePhone('+20 101 234-5678'), '01012345678');
    assert.equal(normalizePhone('0020 1012345678'), '01012345678');
    assert.equal(normalizePhone('٠١٠١٢٣٤٥٦٧٨'), '01012345678');
});

test('a phone pattern replaces the Egyptian rule and keeps the country code', () => {
    const pattern = compilePhonePattern('\\+?\\d{9,15}');
    const customer = { name: 'A', email: 'a@b.co', phoneNumber: '+20 1012345678' };

    assert.deepEqual(invalidCustomerFields(customer, pattern), []);
    assert.equal(normalizePhone(customer.phoneNumber, pattern), '+201012345678');
    assert.deepEqual(invalidCustomerFields({ ...customer, phoneNumber: '12' }, pattern), ['phoneNumber']);
});

test('text overrides work for all languages or per language and fall back to defaults', () => {
    assert.equal(createTranslator('ar', { next: 'Go' })('next'), 'Go');
    assert.equal(createTranslator('en', { en: { next: 'Go' } })('next'), 'Go');
    assert.equal(createTranslator('ar', { en: { next: 'Go' } })('next'), 'التالي');
    assert.equal(createTranslator('en')('accepted-subtitle', { price: '$&5' }), 'You accepted an offer of $&5.');
});

test('question overrides change only the given text, never the submitted values', () => {
    const step = { key: 'power', title: 'x', question: 'x', options: [{ value: 'yes', label: 'x' }, { value: 'no', label: 'x' }] };
    const result = translateQuestionnaireStep(step, 'en', { questions: { power: { options: { yes: 'Sure' } } } });

    assert.equal(result.question, 'Is your device functional and able to turn on?');
    assert.deepEqual(result.options.map((o) => [o.value, o.label]), [['yes', 'Sure'], ['no', "No, it won't turn on"]]);
});

test('brands are excluded case-insensitively and search matches words in any order', () => {
    assert.deepEqual(filterProducts(products, 'oppo').map((p) => p.id), [1, 3]);
    assert.equal(filterProducts(products, '').length, 3);
    assert.deepEqual(searchProducts(products, 'pro apple').map((p) => p.id), [1]);
});

test('money formatting survives an invalid locale', () => {
    assert.equal(createMoneyFormatter('en', 'EGP')(12345.5), '12,345.5 EGP');
    assert.equal(createMoneyFormatter('not a locale', '$')(10), '10 $');
});

test('button text contrasts with the brand colour', () => {
    assert.equal(readableTextColor([37, 99, 235]), '#ffffff');
    assert.equal(readableTextColor([34, 255, 34]), '#111111');
});

test('an error stays visible after its request finishes, until that request is retried', () => {
    let state = run(
        createInitialState(),
        { type: 'PENDING', scope: 'catalog', value: true },
        { type: 'ERROR', scope: 'catalog', key: 'generic-error' },
        { type: 'PENDING', scope: 'catalog', value: false }
    );
    assert.equal(state.error.key, 'generic-error');

    state = reducer(state, { type: 'PENDING', scope: 'catalog', value: true });
    assert.equal(state.error, null);
});

test('responses for a previously selected product are ignored', () => {
    const state = run(
        createInitialState(),
        { type: 'SELECT_PRODUCT', productId: 1 },
        { type: 'SELECT_PRODUCT', productId: 2 },
        { type: 'VARIANTS_LOADED', productId: 1, variants: [{ id: 10 }] },
        { type: 'PARTS_LOADED', productId: 1, parts: [{ id: 5 }] }
    );

    assert.deepEqual(state.variants, []);
    assert.equal(state.partsLoaded, false);
});

test('switching product drops the parts picked for the previous one', () => {
    const state = run({ ...createInitialState(), repairedPartsBefore: [5] }, { type: 'SELECT_PRODUCT', productId: 2 });
    assert.deepEqual(state.repairedPartsBefore, []);
});

test('a device without selectable parts does not block the flow', () => {
    const state = reducer(
        { ...createInitialState(), step: STEPS.PARTS_SELECT, needsPartsSelection: true, partsLoaded: true },
        { type: 'PARTS_DONE' }
    );
    assert.equal(state.step, STEPS.CONTACT);
});

test('restart keeps the catalog and contact details but clears the answers', () => {
    const customer = { name: 'A', email: 'a@b.co', phoneNumber: '1' };
    const state = reducer(
        { ...createInitialState(), products, questionnaire: { steps: [] }, customer, answers: { power: {} }, step: STEPS.RESULT },
        { type: 'RESTART' }
    );

    assert.equal(state.step, STEPS.DEVICE_SELECT);
    assert.equal(state.products, products);
    assert.equal(state.customer, customer);
    assert.deepEqual(state.answers, {});
});

test('progress only moves forward through the flow', () => {
    const base = { ...createInitialState(), questionnaire: { steps: [{}, {}] } };
    const values = [
        { step: STEPS.DEVICE_SELECT },
        { step: STEPS.QUESTIONNAIRE, questionnaireStepIndex: 0 },
        { step: STEPS.PARTS_SELECT, questionnaireStepIndex: 1 },
        { step: STEPS.QUESTIONNAIRE, questionnaireStepIndex: 1 },
        { step: STEPS.CONTACT },
        { step: STEPS.RESULT },
    ].map((step) => flowProgress({ ...base, ...step }));

    assert.deepEqual(values, [...values].sort((a, b) => a - b));
    assert.equal(new Set(values).size, values.length);
    assert.equal(values.at(-1), 1);
});
