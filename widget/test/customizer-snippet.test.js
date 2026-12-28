import test from 'node:test';
import assert from 'node:assert/strict';
import { buildSnippet, logoUrl, widgetAttributes } from '../../public/js/widget-customizer.js';

const config = { apiBase: 'https://m.test/api', clientId: 'pk_1', scriptUrl: 'https://m.test/w.js', companyName: 'A "B" <C>' };
const settings = (values = {}, rest = {}) => ({ language: 'en', values, messages: {}, ...rest });

test('default settings produce a minimal snippet', () => {
    assert.equal(
        buildSnippet(settings(), config),
        '<trade-in-calculator\n    api-base="https://m.test/api"\n    client-id="pk_1"\n    language="en"\n></trade-in-calculator>\n\n<script src="https://m.test/w.js" defer></script>'
    );
});

test('only changed settings become attributes', () => {
    assert.deepEqual(
        widgetAttributes(settings({ theme: 'dark', radius: '14px', 'primary-color': '#ff0000', 'auto-advance': true, 'hide-progress': false })),
        { language: 'en', theme: 'dark', 'primary-color': '#ff0000', 'auto-advance': true }
    );
});

test('background and text colours cannot be customised', () => {
    assert.deepEqual(widgetAttributes(settings({ 'background-color': '#000000', 'text-color': '#ffffff' })), { language: 'en' });
});

test('clearing the hidden brands shows every brand', () => {
    assert.equal(widgetAttributes(settings({ 'exclude-brands': '' }))['exclude-brands'], '');
});

test('custom text is escaped so it cannot break out of the tag', () => {
    const snippet = buildSnippet(settings({}, { messages: { 'accept-offer': '"><script>', 'get-quote': ' ' } }), config);
    assert.ok(snippet.includes('messages="{&quot;accept-offer&quot;:&quot;\\&quot;&gt;&lt;script&gt;&quot;}"'));
});

test('a logo is added only for web addresses, with an escaped name', () => {
    assert.equal(logoUrl('javascript:alert(1)'), null);
    assert.equal(logoUrl('logo.svg'), null);
    assert.ok(buildSnippet(settings({}, { logo: 'https://s.test/l.svg' }), config).includes(
        '<img slot="header" src="https://s.test/l.svg" alt="A &quot;B&quot; &lt;C&gt;" style="max-height: 40px">'
    ));
});

test('event sample code is optional', () => {
    assert.ok(buildSnippet(settings({}, { events: true }), config).includes("addEventListener('onaccepted'"));
});
