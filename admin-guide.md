# Admin Guide

Welcome to the MezaTech dashboard. This guide covers the basic workflows that admins rely on.

## Requirements
- PHP 8.2+  
- Composer dependencies installed (`composer install`)  
- Node/npm if you are building the front-end assets (`npm install && npm run build`)
- `.env` configured with API tokens (`BEST_REPAIR_API_TOKEN`, database, etc.)

## Start & Development
1. Run `php artisan serve` (or configure your local webserver) to host the dashboard.
2. Build assets when needed: `npm run build` or `npm run dev`.
3. Use `php artisan migrate` only if you are keeping the local SQLite tables synchronized — most data comes from the external API.

## Key Admin Tasks
- **Products & Variants**: Create/update in Filament under Phone Pricing. Select tags from the dropdown to reuse existing tag records. Add feature combinations when editing variants so the external API receives `variantFeatures`.
- **Excel product import**: In Products, download the Excel template and upload the completed `.xlsx` using **Import Excel**. The workbook contains instructions and existing brand IDs. Use one row per variant, repeat identical product details for the same new SKU, and enter attributes as `Storage=128GB;Color=Black`. A product without variants can use one row with variant fields empty. Adding requires create permissions for products, variants, features, and variant features. Rows without a `product_id` always add a product, so an existing SKU there, or any invalid row, rejects the entire import; no records are saved. Files are limited to 10 MB and 2,000 data rows.
- **Excel bulk edit**: In Products, tick the products to change, choose **Export for bulk edit**, edit the downloaded file, and upload it with **Import Excel**. Rows are matched by the `product_id` and `variant_id` columns, so leave those unchanged; SKUs and names can be edited. A row with a `product_id` and an empty `variant_id` adds a variant to that product. Emptied optional cells are cleared (stock becomes 0), and removing a row from the file does not delete anything. The file overwrites current values, so export a fresh one each time. Requires update permissions for products, variants, features, and variant features, plus create permissions when the file also adds rows.
- **Parts in Excel**: Both files have a **Parts** sheet with one row per part, linked by `sku` to the Products sheet. Use the IDs on the **Part types** sheet for `part_type`, and `price1`-`price3` for battery, screen and frame price tiers. Leave `part_id` empty to add a part; leave it unchanged to edit one. Products without parts cannot be quoted by the trade-in widget. Adding and editing parts need the create and update permissions for parts; without the update permission, exported files have an empty Parts sheet. Limited to 5,000 part rows.
- **Parts**: Open the Parts section, pick a product filter before saving, and use the metadata field for extra pricing information (JSON).
- **Laptop prices**: Under Laptop Pricing, choose **Download Excel**, fill in the **Models** and **Prices** sheets, and upload the file with **Import Excel**. A blank price sends the customer to manual review, so enter 0 when an answer should cost nothing. Deductions need a minus sign, such as -300. The **Missing prices** tab lists what is still blank. If any row is invalid, nothing is saved. Rows removed from the file stay unchanged; set `active` to `no` to stop using one.
- **Dashboard**: **Needs attention now** always shows the current state, and each request card opens the matching list. The results below it follow **Results for** and count requests by the day they came in. **Acceptance rate** is accepted and confirmed out of all answered requests; pending and closed ones are left out, because closed does not say how the request ended.
- **Laptop requests**: They are listed with the phone requests; use the **Device type** and **Quote type** filters. The number beside **Trade-in requests** counts laptops waiting for a price. Open one to see what needs checking, then choose **Set price**, give a reason (staff only) and email the offer. Pricing a laptop the customer already accepted sets it back to pending, so they are asked again. A laptop cannot be accepted or confirmed without a price. Photos of damage open in full when chosen, and are deleted after 90 days without a change to the request.
- **Filters**: Products, variants, and parts tables depend on the product filter in the header. Pick the right product before trying to load associated records.
- **Widgets/Charts**: The dashboard exposes charts such as “Products by Variant”. Use the dropdown in that widget to change the product and load its variants.

## Modules / Resources
- **Brands**: Manage repair brands. Only name and optional image are required; upload a clean logo so it can display in tables.
- **Conditions**: Define condition tiers with name, description, and price modifier. Higher modifiers scale repair pricing in reports.
- **Features**: Add high-level variant dimensions (e.g., color, capacity). Provide a slug for integration stability and annotate with a short description.
- **Tags**: Maintain tag list for reused keywords. Use the slug/description for quick reference when reading API responses.
- **Products**: Product forms expect brand, condition, pricing, and tags. The tag field now offers a searchable multi-select backed by the `tags` catalog.
- **Variants**: Choose the product first, then set prices, stock, and associate feature/value pairs. Each variant persists via the `variantFeatures` repeater so the API understands the combination.
- **Variant Features**: Placeholder resource managed mostly by API sync. You can inspect the table but editing usually happens via Feature/Variant forms.
- **Parts**: Link each part to a product, set numeric price/type, and optionally include structured metadata in the `info` JSON field; Filament casts it automatically.
- **Users**: Admins are handled via Filament’s standard user resource; simply assign roles/credentials as needed.

## Troubleshooting
- API calls may fail if `BEST_REPAIR_API_TOKEN` is stale. Refresh the token and restart the server.
- Clear cached Tableau/Sushi data by deleting the cached SQLite files in `storage/framework/cache` if the dashboard shows stale records.
- Check `storage/logs/laravel.log` for any HTTP errors from calls to `bestrepairegypt.com`.

## Maintenance Tips
- Reset filters or tables with `php artisan filament:reset` if live view components misbehave.
- When linking new API features, follow the `openapi.yaml` spec in the repo for parameter and response structure.
- Keep dependencies fresh with `composer update`/`npm update` and rerun `npm run build`.

## Contacts
- Backend/API: [Your primary backend contact/email]
- Filament UI: [Filament support or maintainer]

## Roles & Permissions

The dashboard implements a Role-Based Access Control (RBAC) system using Filament Shield.

### Role Definitions

| Role | Description | Access Level |
| :--- | :--- | :--- |
| **Super Admin** | Full System Access | Can view, create, update, and delete EVERYTHING. Includes User & Role management. |
| **Editor** | Business Manager | Can view, create, update, and delete all Business Resources (Products, Brands, etc.). **No access** to Users, Roles, or Permissions. |
| **Analyst** | Data Specialist | Can view all Business Resources and Analytics Data. **Read-only** access. |
| **Viewer** | Standard User | Can view all Business Resources. **Read-only** access. **No access** to Analytics. |

### Default Users (Development)

| Role | Email | Password |
| :--- | :--- | :--- |
| Super Admin | `admin@mezatech.com` | `password` |
| Editor | `editor@mezatech.com` | `password` |
| Analyst | `analyst@mezatech.com` | `password` |
| Viewer | `viewer@mezatech.com` | `password` |

