# Trade-in widget

A self-contained `<trade-in-calculator>` web component. Vendors need one script tag and nothing else.

```html
<trade-in-calculator
    api-base="https://YOUR_DOMAIN/api/v1/vendor/public"
    client-id="YOUR_EMBED_KEY"
></trade-in-calculator>
<script src="https://YOUR_DOMAIN/vendor/trade-in-widget.js" defer></script>
```

## Attributes

All attributes can be changed at any time. Each is also a camelCase property (`primary-color` → `primaryColor`).

| Attribute | Default | What it does |
| --- | --- | --- |
| `api-base`, `client-id` | – | Required connection settings |
| `language` | `en` | `en` or `ar` (right-to-left). `lang` also works |
| `theme` | light | `dark`, or `auto` to follow the visitor's system setting |
| `primary-color` | `#2563eb` | Brand colour. Button text turns black or white automatically to stay readable |
| `background-color`, `text-color` | per theme | Borders and secondary text are derived from these |
| `radius` | `14px` | Corner radius |
| `max-width` | `480px` | Card width |
| `font-family` | IBM Plex Sans Arabic | Use `inherit` for the page's font. When present at load, Google Fonts is not requested |
| `messages` | – | JSON text overrides, see below |
| `currency` | EGP / جنيه | Text shown after amounts |
| `locale` | per language | Number format, for example `de-DE` |
| `hide-progress` | off | Hides the progress bar |
| `hide-breakdown` | off | Hides the device value and parts adjustment under the offer |
| `product-id`, `variant-id` | – | Preselects a device, for example on a product page |
| `exclude-brands` | `oppo` | Comma-separated brands to hide. Set to an empty string to show all |
| `customer` | – | JSON prefill: `{"name":"","email":"","phoneNumber":""}` |
| `phone-pattern` | Egyptian mobile | Regular expression the whole phone number must match, after spaces and dashes are removed |
| `auto-advance` | off | Tapping an answer moves to the next question. Keyboard users still press Next |

## Text

Keys are listed in [`src/i18n.js`](src/i18n.js). Pass one set for all languages, or one per language:

```js
calculator.messages = {
    en: {
        'accept-offer': 'Get my voucher',
        questions: { power: { question: 'Does it turn on?', options: { yes: 'Yes' } } },
    },
    ar: { 'accept-offer': 'احصل على القسيمة' },
};
```

Overrides change only what customers read. Submitted values stay the same.

## CSS

Variables, set on the element:

```css
trade-in-calculator {
    --ti-primary: #0f766e;
    --ti-on-primary: white; /* overrides the automatic button text colour */
    --ti-shadow: none;
    --ti-padding: 2rem;
}
```

Also available: `--ti-bg`, `--ti-text`, `--ti-muted`, `--ti-border`, `--ti-surface`, `--ti-danger`, `--ti-radius`,
`--ti-max-width`, `--ti-font`. A matching attribute wins over a variable set in a stylesheet.

For anything else, use `::part()`:

```css
trade-in-calculator::part(button-primary) { text-transform: uppercase; }
```

Parts: `card`, `progress`, `progress-bar`, `eyebrow`, `title`, `subtitle`, `label`, `input`, `search`, `model-list`,
`model`, `selected-model`, `option`, `option-selected`, `price`, `breakdown`, `actions`, `button`, `button-primary`,
`button-secondary`, `button-back`, `error`, `field-error`.

## Slots

```html
<trade-in-calculator ...>
    <img slot="header" src="/logo.svg" alt="My Store" />
    <small slot="contact-note">We never share your details.</small>
</trade-in-calculator>
```

| Slot | Where |
| --- | --- |
| `header`, `footer` | Top and bottom of the card, on every step |
| `contact-note` | Under the contact fields |
| `offer-note` | Under the price |
| `accepted`, `declined`, `not-eligible` | Replaces the text of that screen |

## Events and methods

Events bubble and carry their data in `event.detail`.

| Event | Detail |
| --- | --- |
| `trade-in:ready` | `{ products }` – number of models offered |
| `trade-in:step-change` | `{ step, previousStep, questionKey }` |
| `trade-in:quote` | `{ result }` |
| `trade-in:accepted` (also `onaccepted`) | `{ result, payload }` – `payload` includes contact details |
| `trade-in:rejected` (also `onrejected`) | `{ result }` |
| `trade-in:error` | `{ scope, status, code }` |

After accepting or declining, the widget shows a confirmation. To show your own instead, call `event.preventDefault()`
on the accepted or rejected event and the offer stays on screen.

`calculator.restart()` clears the answers and returns to device selection.

## Development

```
npm install
npm run dev     # harness with a mock API, no backend needed
npm test
npm run build   # writes ../public/vendor/trade-in-widget.js, which is committed
```
