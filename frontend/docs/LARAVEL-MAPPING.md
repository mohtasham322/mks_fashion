# Frontend → Laravel mapping (next phase)

The prototype is split so the interface can be kept and the data layer swapped:

| Prototype layer | Laravel equivalent |
|---|---|
| `*.html` pages, `assets/js/ui/layout.js` partials | Blade views: `layouts/app`, `layouts/admin`, `partials/header`, `partials/footer`, components (`<x-product-card>`, `<x-status-badge>`, `<x-empty-state>`, `<x-spec-table>`) |
| `assets/css/*.css` | `resources/css/app.css`, `resources/css/admin.css` via Vite (unchanged) |
| `assets/js/data/*` | Migrations + seeders (`DemoSeeder`) |
| `assets/js/core/pricing-engine.js`, `print-pricing.js` | `App\Services\PricingService`, `App\Services\PrintPricingService` — **server recalculates every price**; the JS copy stays for live estimates |
| `assets/js/core/validation.js` | Form Requests (same rules: required, email, phone, min/max, after:today, mimes, max size) |
| `assets/js/services/api.js` | Controllers / JSON endpoints listed below; replace each method body with `fetch()` |
| `assets/js/data/statuses.js` | PHP enums: `OrderStatus` (production), `PaymentStatus`, `ArtworkStatus`, `QuoteStatus`, `OrderType` |

---

## 1. Customer routes

| Screen | Route | Controller@method |
|---|---|---|
| Home | `GET /` | `HomeController@index` |
| Shop | `GET /shop` | `ShopController@index` |
| Category | `GET /c/{category:slug}` | `CategoryController@show` |
| Product | `GET /p/{product:slug}` | `ProductController@show` |
| Builder — path chooser | `GET /customize` | `CustomizeController@index` |
| Builder — printed garments | `GET /customize/garment?product=` | `CustomizeController@garment` |
| Builder — prints only by quantity | `GET /customize/transfers` | `CustomizeController@transfers` |
| Builder — printing by the metre | `GET /customize/meter` | `CustomizeController@meter` |
| Bulk order / quote | `GET /bulk-order`, `POST /quotes` | `QuoteRequestController@create/store` |
| Cart | `GET /cart` | `CartController@show` |
| Checkout | `GET /checkout`, `POST /checkout` | `CheckoutController@show/store` |
| Order confirmation | `GET /checkout/complete/{order}` | `CheckoutController@complete` |
| Account | `GET /account`, `/account/orders/{order}`, `/account/quotes/{quote}`, `/account/designs`, `/account/artwork`, `/account/profile` | `Account\*Controller` (`auth` middleware) |
| Content | `/about`, `/services`, `/faq`, `/contact`, `/policies/{page:slug}` | `PageController`, `ContactController@store` |

## 2. Customer JSON API (what `api.js` calls today)

| `api.js` method | Endpoint |
|---|---|
| `catalog.products(query)` | `GET /api/products?q=&category=&type=&availability[]=&colors[]=&sizes[]=&min=&max=&sort=&page=` |
| `catalog.product(slug)` / `related` / `suggest` | `GET /api/products/{slug}`, `/api/products/{slug}/related`, `/api/search/suggest?q=` |
| `pricing.rules()` | `GET /api/pricing-rules` (public subset incl. `printOnly`) |
| `cart.get/add/addMany/update/remove` | `GET /api/cart`, `POST /api/cart/items`, `POST /api/cart/items/batch`, `PATCH|DELETE /api/cart/items/{id}` |
| `cart.applyCoupon/removeCoupon` | `POST|DELETE /api/cart/coupon` |
| `designs.*` | `GET|POST|PUT|DELETE /api/designs` |
| `orders.create` | `POST /api/checkout` |
| `orders.list/get/reorder` | `GET /api/orders`, `GET /api/orders/{id}`, `POST /api/orders/{id}/reorder` |
| `artwork.setStatus` (customer approve / request changes) | `PATCH /api/artwork/{id}/status` |
| `artwork.upload` | `POST /api/orders/{order}/artwork` (multipart; store on private disk, signed URLs) |
| `quotes.create/list/get/respond` | `POST /api/quotes`, `GET /api/quotes`, `GET /api/quotes/{id}`, `POST /api/quotes/{id}/accept|decline` |
| `quotes.addToCart` | `POST /api/quotes/{id}/cart` (accepted quote → fixed-price cart line) |
| `messages.create` | `POST /api/contact` |

## 3. Admin routes (`/admin`, `auth` + role policies)

| Screen | Route | Controller |
|---|---|---|
| Dashboard | `GET /admin` | `Admin\DashboardController` |
| Orders / detail | `/admin/orders`, `/admin/orders/{order}` | `Admin\OrderController` (+ `PATCH status`, `PATCH payment`, `POST notes`) |
| **Production jobs** | `/admin/production` | `Admin\ProductionJobController@index` (read model over `order_items`) |
| Quotes / detail | `/admin/quotes`, `/admin/quotes/{quote}` | `Admin\QuoteController` (+ `PUT draft`, `PATCH status`, `POST convert`) |
| Artwork & proofs | `/admin/artwork` | `Admin\ArtworkController` (+ `POST proofs`, `PATCH status`) |
| Customers | `/admin/customers`, `/{customer}` | `Admin\CustomerController` |
| Products / editor | `/admin/products`, `/create`, `/{product}/edit` | `Admin\ProductController` (+ duplicate, archive) |
| Categories | `/admin/categories` | `Admin\CategoryController` |
| Inventory | `/admin/inventory` | `Admin\InventoryController` (`PATCH` stock) |
| Pricing rules | `/admin/pricing` | `Admin\PricingRuleController` |
| **Print services** | `/admin/print-services` | `Admin\PrintServiceController` (materials, size bands, roll widths, meter prices, limits, arrangement) |
| Discounts | `/admin/discounts` | `Admin\DiscountController` |
| Homepage content | `/admin/content/home` | `Admin\HomeContentController` |
| Settings & staff | `/admin/settings`, `/admin/staff` | `Admin\SettingController`, `Admin\StaffController` |

## 4. Tables

| Table | Key columns | Prototype source |
|---|---|---|
| `users` / `customers` | name, email, phone, company, address, city, postcode, marketing_opt_in, notes, tags (json) | `sample-records.js → customers` |
| `staff_roles`, `role_user`, `permissions` | owner / manager / production / support | `data.roles`, `data.permissions` |
| `categories` | slug, name, purchase_type, summary, intro, icon, sort, status | `catalog.js → categories` |
| `products` | slug, name, category_id, purchase_type (standard/custom), pricing_model (garment/variant/area/**print-qty/print-meter**), base_price, tier_set, limits (json), status, featured | `catalog.js → products` |
| `product_customizations` | product_id, mode (garment/sheet/dimensions/fixed/shield/**transfers/meter**), mockup, allowed_areas, allowed_methods | `product.customization` |
| `colors`, `product_colors`, `product_sizes`, `product_options`, `product_option_values` (price_delta) | | `colors`, `product.options` |
| `inventory_levels` | product_id, variant_key (color\|size or option), qty — **garment/ready-made only** | `product.inventory` |
| `pricing_tiers` | tier_set (apparel/dtf/meter/banners/shields), min (pcs or **linear m**, decimal), discount_pct, label | `pricing.tierSets` |
| `print_methods`, `print_method_area_prices` | method, area, price, setup_fee_per_area, min_qty | `pricing.printMethods` |
| `size_surcharges`, `banner_materials`, `banner_finishings` | | `pricing.*` |
| **`print_materials`** | code, label, kind (transfer/sticker), **is_adhesive**, for_pieces, for_meter, piece_multiplier, note, active | `pricing.printOnly.materials` |
| **`print_size_bands`** | label, max_w_cm, max_h_cm, price_per_piece | `printOnly.transfers.sizeBands` |
| **`roll_widths`** | label, width_cm, active | `printOnly.meter.rollWidths` |
| **`meter_prices`** | material_id, roll_width_id, price_per_linear_m | `printOnly.meter.pricePerMeter` |
| **`print_settings`** (or `settings` keys) | dimension_unit, min_qty_per_design, qty_step, max_instant_qty, min_length_m, length_step_m, allow_decimal, max_instant_length_m, arrangement_enabled/label/flat_fee/per_design_fee, paths enabled | `printOnly.*` |
| `carts`, `cart_items` | **order_type**, **unit** (pcs/m/job), qty `decimal(10,2)`, config (json), breakdown (json), unit_price, line_total, requires_quote, **layout_review**, quote_id, batch_id | cart lines in `api.js` |
| `saved_designs` | customer_id, product_id, name, state (json) | `designs` |
| `orders` | number, customer_id, **status (production)**, **payment_status**, payment_method, shipping_method, contact/shipping (json), totals, coupon_code, quote_id | `orders` |
| `order_items` | order_id, product_id, name, **order_type**, **unit**, qty decimal, **config (json)**, **breakdown (json)**, unit_price, line_total, requires_artwork_approval, quote_items (json), batch_id | `order.items` |
| `artwork_files` | order_item_id, area, **kind (design/gang-sheet)**, **design_name, reference, width, height, dim_unit, qty**, file_path, preview_path, **status (approval)**, customer_notes | `artwork` |
| `artwork_proofs`, `artwork_events` | proof file, note, by, status history | `artwork.proofs`, `.history` |
| `order_events`, `order_notes` | production history, internal notes | `order.history`, `.internalNotes` |
| `quotes`, `quote_items`, `quote_lines` | status, deadline, **layout_review**, instructions; items keep order_type/unit/config; draft lines: label, qty (decimal), **unit_label (pcs / linear m / job)**, unit_price | `quotes` |
| `discounts` | code, type, value, min_subtotal, active, expires_at, usage_count, usage_limit | `discounts` |
| `home_content`, `faqs`, `testimonials`, `pages` | | `content` |

## 5. Data models carried end-to-end (keep these shapes in JSON columns)

```jsonc
// Transfers / print stickers — one design per line (unit: pcs)
{ "material": "dtf-film", "design": { "name": "Club crest", "ref": "PO-778", "width": 10, "height": 12, "unit": "cm" }, "qty": 100 }

// Printing by the metre (unit: m = linear metres at the roll width)
{ "material": "dtf-film", "rollWidth": "rw58", "length": 2.5, "artworkMode": "gang" | "individual",
  "designs": [{ "name": "Badge", "width": 6, "height": 6, "unit": "cm", "repeat": 120 }], "arrangement": true }

// Printed garment
{ "color": "black", "options": { "fabric": "regular" }, "sizes": { "M": 6, "L": 6 }, "areas": ["front","back"], "method": "dtf" }
```
Every line also stores `breakdown` (size band / price per metre, tier, discount, fees) so the price shown to the
customer can be audited, and artwork records store the print spec (design name, size, unit, quantity, gang sheet).

## 6. Business rules to enforce on the server
- Recalculate all prices from DB rules (`PrintPricingService`) — never accept client totals.
- Lengths: `≥ min_length`, multiple of `length_step`, integer if decimals disabled; quantities `≥ min_qty_per_design`, multiple of `qty_step`.
- Layout review: individual designs, arrangement requests, designs larger than the largest band, runs above the instant limits → `requires_quote = true`; such lines cannot be checked out until a quote is **accepted** (then added as one fixed-price “quoted job” line).
- Never derive fit / required length from uploaded files; staff confirm length on the quote.
- Production, payment and artwork approval are separate columns and transitions; artwork approval must not move production or payment.
- Stock decrements only for ready-made (standard) lines; print-only and quoted lines never touch garment stock.
- Artwork: validate mime/size, store privately, generate previews; prototypes keep previews in `localStorage` only.
- Admin sign-in, roles and permissions per `staff_roles` (the prototype screen is visual only).
