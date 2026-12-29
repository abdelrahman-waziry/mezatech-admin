# Data Hub: plan for approval

Written 29 December 2026. Nothing here is built yet. Each stage needs your OK before it starts.

## 1. What it is

A second panel at `/hub`, inside the same app. It shares the database, logins and server with the admin.

- **Data Hub:** collect, check and approve data. Part prices, used device prices, sources, and cosmetic grading.
- **Admin:** run the business. Catalogue, live prices, trade-in requests, vendors.

**Main rule: a collected price never changes a live price by itself.** Collect, suggest, approve, publish. The live price only changes at the last step.

## 2. What the current prices mean

| Live price | What it does today |
|---|---|
| Part `price` | Taken off the customer's quote when that part is broken, or was repaired before |
| Part `price1`, `price2`, `price3` | Smaller amounts taken off for wear, such as light scratches or a weak battery |
| Variant `buying_price` | The starting offer for a phone in perfect condition |
| Product `minimum_buying_price`, `waste_price` | The lowest offers |

So a part price is a **deduction**, not what you pay a supplier. What the market gives us is a **cost**. The hub keeps both, and turns one into the other with a rule you set.

Found in the local database:

- 67 products (39 Apple, 28 Samsung), 221 variants, 1,645 parts. Last price change: 11 October 2026.
- 39 parts have a price of zero.
- 34 parts have no type, so the trade-in widget's questions never take them off a quote.
- Features are not linked to products. The hub therefore matches devices by variant, not by features.

## 3. How a price moves

1. **Collect.** Someone enters a price, uploads a file, or a scheduled job reads a source. Every price is saved with its source and date and is never overwritten.
2. **Match.** The hub links it to the right part or device. If it is not sure, a person chooses once and the hub remembers.
3. **Suggest.** From recent prices it works out a market price (the middle value), then applies your rule to get the live price.
4. **Approve.** A person accepts, changes or rejects it, seeing the old price, the new price and the prices behind it.
5. **Publish.** The live price changes, and who approved it is recorded. One click puts the old price back.

If the live price was changed in the admin, or by an Excel import, after a suggestion was made, the hub asks for a fresh look instead of overwriting it.

## 4. Screens

| Screen | What you do there |
|---|---|
| **Home** | See what is waiting: approvals, unmatched prices, failed syncs, old prices |
| **Add prices** | Enter prices during a shop visit, on a phone. Choose the shop once, then add part after part. Optional receipt photo |
| **Upload prices** | Upload an Excel file. See what will be added before it is saved |
| **Unmatched** | Link unclear prices to the right part or device |
| **Approvals** | Review suggestions, one by one or many together. Large jumps cannot be approved in bulk |
| **Price history** | One part or device over time, with every source |
| **Sources** | Shops, suppliers and websites: how often to sync, whether the terms were checked, on or off |
| **Sync runs** | What each sync found, and why one failed |
| **Pricing rules** | How a market price becomes a live price |
| **Cosmetic grading** | Photos, Review and Batches, moved from the admin unchanged |

## 5. Tables

All new. Existing tables are not changed.

| Table | Holds |
|---|---|
| `price_sources` | Name, type (shop, supplier, feed, website, own trade-ins), currency, schedule, on or off, who checked the terms and when |
| `market_items` | The thing being priced. A part: product, part type, quality (original, high copy, copy). A device: variant, condition |
| `price_observations` | One price seen once: item, source, amount, currency, kind (paid, quoted, asking), date, link, who entered it, receipt photo, and whether it was left out and why |
| `source_matches` | "This title on this source is that item", so each match is made once |
| `price_sync_runs` | Start, end, result, counts and error for each sync |
| `pricing_rules` | Per part type or brand: the calculation, the oldest price to use, the fewest prices needed, the biggest change allowed |
| `price_suggestions` | Old price, new price, the prices behind it, status, who decided, when it was published |

Notes:

- The same price from the same source is not counted twice.
- A part is matched by the part itself, not by its type number. The type labels in the code do not match the part names in the catalogue (type 24 is labelled "Wireless charging", but most of those parts are WiFi antennas).
- Prices are kept as decimals with a currency. Everything is EGP at first.
- `price1` to `price3` are not changed at first. Later they can follow the main price as a percentage, if you want.

## 6. How the suggested price is worked out

Starting point, to be agreed with the business team:

- **Part:** market cost + labour or risk amount = deduction.
- **Device:** middle asking price, minus the usual gap between asking and selling, minus your margin = buying price.
- Use prices from the last 30 days for parts and 14 days for devices.
- With fewer than 3 prices there is no suggestion, unless a supplier gave a direct quote.
- Prices far from the rest are left out and shown as left out.
- A change above 15% always needs one person to look at it on its own.

Prices are never published automatically in this plan. That can be decided later, once the suggestions have proved right.

## 7. Online sources

For each source, in this order: an official feed or API, then a file or agreement with the supplier, then reading public pages if the terms allow it.

- A source cannot be switched on until someone records that its terms were checked.
- Slow, polite requests. No getting around logins, blocks or "are you a robot" checks. If a site blocks us, we stop.
- No seller names, phone numbers or photos are saved. Only the price, title, condition, date and link.
- If a site changes and a sync finds far fewer prices than usual, it is marked as failed and suggests nothing.
- Syncs run in their own queue, so they never slow down the rest. The live setup already has a scheduler.

## 8. Who can do what

| Role | Collect | Match | Approve and publish | Sources and rules |
|---|---|---|---|---|
| super_admin | yes | yes | yes | yes |
| editor | yes | yes | yes | no |
| price_collector (new) | yes | no | no | no |
| analyst, viewer | no | no | no | no |

Today the `viewer` and `analyst` roles are automatically given view access to new screens. Supplier costs are sensitive, so the hub's screens need an exception, like cosmetic grading has.

Also, anyone with a login can open the admin panel today. Stage 1 adds a check per panel, so a price collector can open the hub but not the admin.

## 9. Stages

| Stage | You get | Done when |
|---|---|---|
| **1. The panel** | `/hub` with Cosmetic Grading moved in, permissions, old links redirected | Grading works as before, analyst and viewer cannot open the hub, and a price collector cannot open the admin |
| **2. Offline part prices** | Sources, Add prices, Upload prices, Price history | Someone can enter 20 prices on a phone, and no live price changes |
| **3. Approve and publish** | Rules, suggestions, Approvals, publish and put back | A published price changes a test quote by the expected amount, and undo restores it |
| **4. First online source for parts** | Matching, scheduled sync, Sync runs, failure warnings | It runs for a week and the matches are checked by hand |
| **5. Used device prices** | Your own trade-ins first, then one marketplace | Suggestions are compared with real buying prices before any is published |
| **6. More sources** | One at a time | Same checks as stage 4 or 5 |

Every stage comes with tests. No test contacts a real website.

## 10. Not included

- Changing how trade-in quotes are calculated
- Repair prices and accessories. Their import empties the tables and refills them, so they need their own plan
- Automatic publishing
- Automatic photo grading that changes a price

## 11. Before stage 1

- Commit the grading and catalogue work. Stage 1 moves those screens, so it should start from committed code.
- Decide what to do about the missing feature links. It does not block the hub.

## 12. Questions for you

Each has a suggested answer, so "yes to all" works.

| # | Question | Suggested answer |
|---|---|---|
| 1 | How does a part's cost become a deduction? | Cost plus a fixed amount per part type, set by the business team |
| 2 | Which part quality sets the price? | Original for screens, batteries and cameras. High copy for the rest |
| 3 | Who approves prices? | super_admin and editor |
| 4 | Which change always needs a closer look? | Above 15% |
| 5 | How often should online prices sync? | Parts weekly, devices daily |
| 6 | Which sources come first? | You name 2 or 3 shops and one online supplier |
| 7 | Should receipts be photographed? | Optional, stored privately |
| 8 | Is English enough for the collector's phone screen? | Yes at first, Arabic later |

Questions 1 and 2 are needed before stage 3, and question 6 before stage 4. Stages 1 and 2 can start without them.
