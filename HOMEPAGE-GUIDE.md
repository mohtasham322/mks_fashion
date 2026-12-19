# Homepage guide (admin)

Everything below is done in the admin panel. No code changes are needed.

## Do these first

### 1. Put "Shop" on the main button
**Marketing → Homepage content → Hero**

| Field | Suggested value |
|---|---|
| Primary button | `Shop now` |
| Primary link | `/shop` |
| Secondary button | `Design your own` |
| Secondary link | `/customize` |

Keep button text to 2–3 words, because the two buttons sit side by side on phones.
Click **Publish changes** at the top when you finish.

### 2. Choose your 8 best products
**Marketing → Homepage content → Featured products**

- These are the first products a visitor sees. Use the arrows to set the order.
- On phones the first 2–4 matter most, so put your best sellers with the best photos there.
- If you pick fewer than 8, products with **Featured product** ticked (Products → edit → General) fill the remaining places.

### 3. Add real photos
**Catalogue → Products → edit → Images**

- Upload square photos on a plain, light background. The first photo is the one shown on the homepage.
- Only **Ready to buy** products show your photos on cards. **Custom print** products always show the drawn mockup, because it previews the print. For a more attractive first row, feature mostly Ready to buy products that have photos.

### 4. Add real customer reviews
The review section stays hidden until there is at least one real review.

- **Catalogue → Reviews:** publish reviews that buyers wrote, or add ones you received from real customers. The homepage shows the newest reviews with 4 or 5 stars.
- **Marketing → Homepage content → Testimonials:** real testimonials appear before product reviews. Remove the three "Sample Customer" entries. Customers no longer see them, but they are not needed.

## Where each homepage section comes from

| Section | Where to change it |
|---|---|
| Top announcement bar | Homepage content → Announcement bar. It always stays on one line, so keep the message under about 30 characters (e.g. `Single & bulk orders welcome`, link text `Start designing`); longer text is cut off with "…" on phones. Visitors can close it with ✕ and it stays closed on their device. Changing the message, link text or link shows it to everyone again. |
| Hero text, buttons, first photo | Homepage content → Hero. The intro text shows on tablets and computers, not on phones. |
| Category circles | Catalogue → Categories: name, order and visibility. A category appears once it has an active product. The picture is the first product photo in that category, otherwise the category's "Hero mockup". |
| Popular right now | Homepage content → Featured products |
| On sale | Products → edit → Pricing → **Discounted price**. The row appears when at least 2 products are discounted and at least one of them is not already in "Popular right now". |
| New arrivals | Automatic: your newest products. It shows only when there is no "On sale" row. |
| Ready to wear | Automatic: products with the purchase path "Ready to buy" |
| Cash on delivery (icon strip) | Settings & staff → Payments |
| Help on WhatsApp (icon strip) | Settings & staff → WhatsApp number. Without a number it links to the Contact page. |
| What customers say | Catalogue → Reviews, and Homepage content → Testimonials |
| "Save up to …%" on the bulk card | Pricing rules → Quantity tiers |
| Common questions | Homepage content → FAQs → tick **Show on homepage**. The first 4 are shown. |

## Good to know

- The sale, new and ready rows leave out out-of-stock products.
- A product row is hidden when it would have fewer than 2 products.
- For the hero image, choose any photo except `folded-brand-tees.jpg`. That one is listed in the admin but is not part of the homepage slideshow.
- "Print your own design", the section titles and the bulk and prints-only cards are fixed in code.

## Moved off the homepage

- **Print quality** photos are now on the Services page.
- The **quantity discount table** is now on the Bulk Orders page, below the form.
