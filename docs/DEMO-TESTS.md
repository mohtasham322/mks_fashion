# Demo interactions to test

Start from a clean state: footer → **Reset demo data**. Admin: `/admin/` → sign in with anything.
All prices are placeholders. Nothing is uploaded, emailed or charged.

---

## A. Print-only journeys (no garment)

### 1. Order 100 transfers of one design — no shirts
1. Header **Start designing** → choose **Order prints only — DTF transfers / print stickers**
   (or go to `customize.html?path=transfers`).
2. Note there is **no garment, colour or size** anywhere on this path.
3. Click **Add to cart** straight away → validation lists what's missing (artwork, name, size).
4. Upload any PNG/JPG → preview + filename appear; name the design, add a reference (e.g. `PO-778`).
5. Width **10**, height **12** (cm), quantity **100** → the design card shows size band, unit price,
   quantity discount (Bulk 18%), subtotal and the next tier.
6. **Add to cart** → cart shows *Print only — transfers / stickers*, `100 pcs`, price per piece, artwork reference
   with size, and **Specifications & price breakdown**.

### 2. Several designs with different sizes and quantities
1. On the same path, **Add another design** twice.
2. Give each its own artwork, size and quantity (e.g. 8×8 × 250, 28×38 × 60, 5×14 × 40).
   Each card prices separately (different size bands / tiers); the summary lists every design.
3. Button reads **Add to cart (3 designs)** → the cart has **3 separate lines** (different specs never merge).
4. Try a design bigger than the largest band (e.g. 60×60) → **Layout review required**, routed to a quote.
5. Switch material to **UV DTF print sticker (self-adhesive)** → only this configured material is described as adhesive.

### 3. Order 2.5 linear metres at a configured roll width
1. `customize.html?path=meter` (**Printing by the metre**).
2. Read the **linear metre** diagram (length at the roll width — not square metres).
3. Choose the **58 cm** roll, keep **Prepared gang sheet**, upload a file.
4. Type `2.55` → increment error; `0.3` → minimum-length error; then `2.5` → price per linear m × 2.5.
5. The roll preview is labelled **Illustrative — not a production file**.
6. **Add to cart** → line shows `2.5 linear m`, roll width, gang-sheet reference (58 × 250 cm).

### 4. Individual artwork → layout review → sample quote
1. Same page → **Individual designs**. A **Layout review required** notice explains that MKS arranges the designs
   and confirms the length; the total shows **Quote** (no fit or length is calculated from your files).
2. Add 2 designs with size and copies; the arrangement service (+ charge) is pre-selected.
3. **Request layout review & quote** → contact form → reference number (e.g. `Q-2035`).
4. Admin → **Quote requests** → open it (badge *Layout review*) → **Prefill from online pricing** creates a
   `linear m` line + arrangement fee → change the metres to the confirmed length (e.g. `1.6`) → **Save draft** →
   **Send quote to customer**.
5. Customer → **My account → Quotes** → open → **Accept quote** → **Add quoted job to cart** → checkout.
   *(A ready-made sample is also available: quote `Q-2029` in the demo account.)*

### 5. Mixed order: printed shirts + print-only transfers
1. Add a printed tee from `customize.html?path=garment` (sizes + front artwork).
2. Add transfers (journey 1) and optionally metres (journey 3).
3. **Cart** → each line shows its own unit (pcs / linear m / quoted job) and specs; quote items sit in
   **Needs a quote or layout review** and can't be checked out until accepted.
4. **Checkout** → place the demo order (no payment). The confirmation says no payment was processed.
5. **My account → order** → three separate statuses: **Production**, **Artwork approval**, **Payment**.
6. Admin → **Production jobs** → summary keeps **Garments to print**, **Transfers / stickers (pcs)** and
   **Printing length (linear m)** apart; each job shows its exact specification and artwork files.
7. Admin → **Inventory**: garment stock didn't change because of the print-only lines.

### Proofs on print artwork
- Demo account → order **MKS-1042** (2.5 m gang sheet) → **Approve proof** or **Request changes**.
  Production and payment statuses don't change — they're independent.
- Admin → **Artwork & proofs** → open any print artwork → shows design name, size, quantity / gang sheet;
  upload a proof, **Send proof**, **Approve** or **Request revision**.

### Admin configuration for print services
Admin → **Print services**: toggle ordering units (pieces / linear metres), cm or inches, materials
(adhesive flag, pieces/metres availability), size bands & per-piece prices, roll widths, price per linear metre
per material × roll, minimum length, increment, decimals, quote limits, piece/length tiers, arrangement charges.
Live calculators update as you type. **Save** → the storefront builder uses the new values.

---

## B. Core storefront

| # | Try this | Expect |
|---|---|---|
| 1 | Home hero | Image slider: next photo slides in from the right every 5 s; dots + pause |
| 2 | Header search (or press `/`) → "hoodie" | Live suggestions, arrow keys, Enter opens |
| 3 | Shop → filters (category, type, availability, colour, size, price), sort, chips, Load more | Results + URL update; empty state when nothing matches |
| 4 | Product “Never Give Up” → Add to cart without size | Inline error; pick size; stock line; bulk table highlights tier |
| 5 | Garment builder: change colour, sizes per size, locations, method (screen < 24 pcs → error), upload art, size/position sliders, Save design | Live preview + indicative price, tier hints |
| 6 | Cart: change qty / colour / size, Edit sizes, remove → Undo, coupon `WELCOME10` / `BULK500` / `NOPE` | Recalculated totals, coupon messages |
| 7 | Checkout: submit empty → validation summary; walk 4 steps; card payment disabled | Order confirmation, “no payment processed” |
| 8 | Account: approve a proof, request changes, reorder a delivered order, accept/decline quote, profile edit, sign out/in | |
| 9 | Bulk order form: submit empty → errors; add items, files, deadline → confirmation | Quote appears in account + admin |
| 10 | Contact form, FAQ search/filter, policy pages, `/missing-page` (404 on Apache) | |

## C. Admin

| # | Screen | Try |
|---|---|---|
| 1 | Dashboard | KPIs, 14-day chart (hover bars), open production work by type, queues, low stock |
| 2 | Orders | Filter by production status / payment / type (*print-only*) / dates; change production status inline |
| 3 | Order detail | Separate Production / Artwork approval / Payment panels, production summary, per-line print specification, internal notes, history, print job sheet |
| 4 | Production jobs | Filter by work type and status; change status; specs + artwork per job |
| 5 | Quotes | Draft quote with units (pcs / linear m / job), prefill, send, approve/reject, convert to order |
| 6 | Artwork & proofs | Queue by status, review modal, proof upload, approve / request revision |
| 7 | Products / editor | Edit price, variants, stock matrix, images, builder mode (incl. print-only modes) → storefront updates |
| 8 | Pricing rules | Print-method × location prices, tiers (incl. DTF & metre tiers), banner pricing, live calculator |
| 9 | Print services | See section A |
| 10 | Discounts, Homepage content, Settings & staff | Create a coupon and use it; edit hero text; add contact details; change roles; Reset demo data |
