# Laptop trade-in: plan for approval

Written 30 December 2026, from the business team's "Laptop Trade-In Valuation Workflow" PDF. Stages 1 to 3 are built, using the suggested answers in section 8. Stage 3 still has to be tried on a draft theme. Stage 4 is not started.

## 1. What the business wants

The customer answers 12 steps: brand and model, working or not, CPU, RAM, storage, screen, battery, body, keyboard/touchpad/ports, GPU, charger, camera and microphone.

- **Working laptop:** base value + one signed amount per answer = estimate.
- **Not working:** the brand's fixed price only, with no add-ons.
- **Swelling, overheating or unsafe:** no price, a technician decides.
- **Unknown answer, severe damage or no price set:** no automatic price, a person reviews it.
- A missing price is never treated as zero, and one fault is never deducted twice.
- Every line of the calculation is kept.

All amounts in the PDF are demo values. Real ones are still needed.

## 2. Why the phone flow cannot simply be reused

| | Phones today | Laptops |
|---|---|---|
| Starting price | One price per variant, such as "128 GB" | Base value per model, plus CPU, RAM, storage and GPU |
| Deductions | From the model's own parts list | From shared price tables |
| Not working | `waste_price` per model | One price per brand |
| No price set | Counted as 0 | Must stop and go to review |
| Result | Always a number | Final, provisional, or no price |

Making every laptop configuration a variant would mean thousands of rows. So laptops get **their own price tables and calculator**. They share the trade-in requests list, statuses and customer emails. The phone calculation is not changed.

The local seed catalogue has no laptops, and its brands do not include Dell, HP, Lenovo, ASUS, Acer or Microsoft.

## 3. How a quote is decided

Checked in this order. The server does it, never the browser.

1. Unsafe battery: **safety review**, no price.
2. Not working: the brand's price. If blank, **manual review**.
3. Any needed price missing, or an answer of Not Sure: **manual review**, no price.
4. Severe or unknown fault: **manual review**.
5. Add up the lines. Faults with the same `repair_key` count once.
6. Everything has a price, but a detail was typed by hand: **provisional** estimate.
7. Otherwise: **final estimate**, subject to inspection.

A laptop locked to an account, a BIOS password or a company goes to manual review, working or not.

The safety check is fixed in the code, so nobody can switch it off by editing a price.

"Good" answers also need a row, with the amount 0. This is how the system tells "costs nothing" from "nobody set a price".

## 4. Data

**New tables**

| Table | Holds |
|---|---|
| `laptop_models` | Brand, model name, base value (may be blank), its own Not Working price (optional), active or not |
| `laptop_price_rules` | Component, lookup key, label, brand (blank for every brand), signed amount (may be blank), needs a person or not, `repair_key`, active or not |
| `trade_in_photos` | Request, what it shows, private file path |

**Changes to `trade_in_requests`**

- Add `device_type` (existing rows become `phone`), `laptop_model_id`, `quote_state`, `laptop_answers` and `price_lines`.
- `price_lines` is a copy, so later price changes never alter an old quote.
- As built, it also keeps the laptop's name, the calculated price, why it needs review, when the price expires, who set a price and why, and a hash of the customer's token.
- `variant_id` and `trade_in_quote` must allow blank. Code that reads them needs care: the API now turns a blank quote into 0, which would show "EGP 0" instead of "under review".
- `quote_state` is separate from `status`. Status stays pending, accepted, rejected, confirmed, closed.

## 5. Screens

**Admin**

- Laptop models and Laptop prices, with Excel import and export like products. The template lists every key, so blanks are easy to see.
- A "missing prices" view, because each gap sends customers to manual review.
- Trade-in requests: device type and quote state filters, answers, price lines and photos. A reviewer can set the price and the reason. Today the quote is read-only.
- The admin report and CSV need a laptop version. The current one is written for phone questions.

**Customer (Shopify)**

- A choice of Phone or Laptop, then a separate laptop section. The phone page is one 1,650-line file with nine fixed steps, so adding 12 more to it is risky.
- Questions and options come from the server, so a new RAM size needs no theme change.
- English and Arabic, with the "how to check" help from the PDF.
- Three result screens: final, provisional, and "our team will contact you".

**API**

- Public, rate-limited endpoints for options, estimate, photo upload and submit.
- The server recalculates the price on submit and ignores any price sent by the browser.
- The customer accepts or rejects with a one-time token for their own request. The laptop page must not log in as an admin user, as the phone page does.

## 6. Gaps found in the PDF

| Problem | Suggested fix |
|---|---|
| The battery safety question is at step 7, but a non-working laptop leaves at step 2. A swollen, dead laptop would get an automatic price | Ask about swelling and overheating at step 2, for everyone |
| "Verification **or** Manual Review" is written without saying which | No price available: manual review. Price available but typed detail: provisional |
| An unlisted model goes to "Verification", but it has no base value to estimate from | Manual review |
| Apple GPU has no stated price, so every MacBook would go to review | Add an Apple GPU row, set to 0 if the CPU price already covers it |
| "Severe" is not defined for screen or body | See question 3 |
| Body condition allows one answer, but a laptop can have dents and a broken hinge | Allow several faults, each with its area |
| Two answers can share a `repair_key` with different amounts | Use the larger deduction |
| No lowest price. Deductions could go below zero, or below the Not Working price | See question 2 |
| CPU list lacks Intel Core Ultra, Celeron, Pentium, Snapdragon and newer Apple chips | Keep the list in the price table |
| Nothing about account or BIOS locks, or repair history, which phones ask about | See question 5 |

## 7. Stages

| Stage | You get | Done when |
|---|---|---|
| **1. Prices and calculator** | Tables, admin screens, Excel import, the calculator | The PDF's Latitude 7420 example gives exactly 7,800, and every review route is tested |
| **2. Requests and review** | API, laptop requests in the admin, manual pricing, emails | A laptop request can go from submit to confirmed, and phone tests still pass |
| **3. Customer page** | Laptop section in English and Arabic, photo upload | The full journey works on a phone and a computer, on a draft theme |
| **4. Launch** | Real prices loaded, a few brands first | The business team has checked about 20 real laptops against their own prices |

Stage 1 can start with demo values. Stage 4 cannot start without real ones.

**The public API**, for the stage 3 page. All under `/api/v1/laptop-trade-in`, no login:

| Call | Does |
|---|---|
| `GET options` | Brands, models and answers, without prices |
| `POST estimate` | Prices `answers` and saves nothing |
| `POST requests` | Saves `customer`, `answers`, `details` and `photos[display][]` / `photos[body][]` (3 of each, 5 MB each, sent as a form), and returns the price and a `token`. The token is shown once, so the page must keep it |
| `POST requests/{id}/decision` | `token` and `decision` (accepted or rejected). Refused when already answered, not priced or expired |

A customer whose laptop is priced later by a person gets the offer by email and answers by reply or phone, unless the page is still open. Stage 3 can add a link to the email.

**The shop page** is `shopify/laptop-trade-in-section.liquid`, a section of its own. The phone section is not changed.

1. Put the stages below live first, because the page needs the API.
2. On a **duplicate of the live theme**, add the file under Sections, then add "Laptop Trade In" directly above "Trade In Section" on the trade-in page. It shows a Phone / Laptop choice by itself.
3. Try it on a real phone and a computer, in English and Arabic, then publish. Adding `?device=laptop` to the page address opens Laptop directly.

A damaged screen needs a photo. Photos are stored privately in `storage/app/trade-in-photos` without location data, so that folder must survive a new release. They are deleted after 90 days without a change to the request, by the daily scheduler (`trade-in:prune-photos`).

Arabic answers come from **Answer in Arabic** in Laptop Prices. A new answer without one is shown in English.

**Putting stages 1 to 3 live**, after the usual migration:

1. `php artisan db:seed --class=LaptopPricingSeeder --force` adds the brands, the blank price list and the Arabic answers. It never changes existing prices. Then run `php artisan db:seed --class=LaptopModelSeeder --force` once, for a starter list of 40 models with blank prices.
2. `php artisan shield:generate --resource=LaptopModelResource,LaptopPriceRuleResource --panel=admin --option=permissions` opens the screens to super admins.
3. Give the editor, analyst and viewer roles access under Roles, or run `ShieldSeeder`, which also resets the default access of every other screen.

**Not included:** the vendor widget, photo grading by AI, and automatic laptop prices from the Data Hub.

## 8. Questions for the business team

Each has a suggested answer, so "yes to all" works.

| # | Question | Suggested answer |
|---|---|---|
| 1 | Is one Not Working price per brand right? A 2017 MacBook Air and a new MacBook Pro would get the same | Brand price, with an optional price per model |
| 2 | What is the lowest price for a working laptop? | The Not Working price. If it is blank, a total of zero or less goes to review |
| 3 | Which damage always needs a person? | Screen: lines or flickering, cracked, not working. Body: cracks or broken parts, hinge damage |
| 4 | Is a cracked screen deducted the same on every laptop? | Shared price, with an optional price per brand |
| 5 | Do we ask about account locks, BIOS passwords and company-managed laptops? | Yes. Any lock goes to manual review |
| 6 | What exactly does the base value include? | The model without CPU, RAM, storage or GPU, as in the PDF |
| 7 | Does the customer see every price line? | Yes for a final estimate, as in the PDF. For a provisional one, only the total |
| 8 | Can a customer accept a provisional estimate? | Yes, marked "to be confirmed at inspection" |
| 9 | Are photos required for damage? | Required for a damaged screen, optional for the body |
| 10 | How long is an estimate valid, and how long are photos kept? | 7 days, and 90 days after the request is closed |
| 11 | Who reviews manual requests, and how fast? | You name the people. Reply within one working day |
| 12 | Which brands and models come first? | Dell, HP, Lenovo and Apple, about 10 models each |

Questions 1, 2, 4 and 6 shape the price tables, so they are needed before stage 1. The rest can wait for stage 2 or 3.

**Also needed from them:** the real price tables for base value, Not Working, CPU, RAM, storage, GPU, display, body, battery, keyboard/touchpad/ports, charger, camera and microphone.
