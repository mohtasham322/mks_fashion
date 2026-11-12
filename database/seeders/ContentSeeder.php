<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Page;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

/**
 * FAQs, testimonials and policy page templates (sample-records.js → content, pages/policy.js).
 * Bracketed text is a placeholder for the MKS team.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            ['Ordering', true, 'Can I order a single custom T-shirt?', 'Yes. Most custom apparel can be ordered from 1 piece. Some methods, such as screen printing, have a minimum quantity, and each product page shows its own minimums.'],
            ['Ordering', true, 'How does bulk pricing work?', 'Prices per piece drop automatically as the total quantity of a line reaches each tier. You can mix sizes in one line. Very large orders are priced by quote.'],
            ['Artwork', true, 'What artwork files should I send?', 'High-resolution PNG with a transparent background works best for DTF. We also accept JPG, SVG, PDF, AI and PSD. The team checks every file and sends a proof before printing.'],
            ['Artwork', true, 'Will I see a proof before you print?', 'Yes. Custom orders go through artwork review. You can approve the proof or request changes from your account.'],
            ['Printing', false, 'What is DTF printing?', 'Direct-to-film printing transfers your design from a printed film onto fabric with heat. It gives vibrant colour and fine detail on light and dark garments.'],
            ['Printing', false, 'Can you print on any colour of fabric?', 'DTF works on light and dark colours and on most common fabrics. If you have an unusual material, send a message and the team will confirm.'],
            ['Delivery', false, 'How long will my order take?', 'Timeframes depend on quantity, method and artwork approval. The team confirms a timeframe after reviewing your order. (Placeholder — MKS team to add standard timeframes.)'],
            ['Payments', false, 'Which payment methods do you accept?', 'Cash on delivery and bank transfer. For bank transfers, use your order number as the payment reference — the team confirms payment before dispatch.'],
            ['Delivery', false, 'Can I collect my order?', 'Yes — choose “Collect from studio” at checkout and we will message you when your order is ready. (Placeholder — MKS team to add pickup details.)'],
            ['Ordering', false, 'Can I reorder a previous design?', 'Yes — open the order in your account and use Reorder to add the same items to your cart.'],
        ];
        foreach ($faqs as $sort => [$category, $home, $q, $a]) {
            Faq::create(['category' => $category, 'show_on_home' => $home, 'question' => $q, 'answer' => $a, 'sort' => $sort]);
        }

        $testimonials = [
            ['Sample Customer A', 'Event organiser', 'Placeholder testimonial — replace with a real customer quote. Example: clear proof before printing and the colours came out bright on dark shirts.'],
            ['Sample Customer B', 'School coordinator', 'Placeholder testimonial — replace with a real customer quote. Example: ordering shirts in mixed sizes for the whole class was simple.'],
            ['Sample Customer C', 'Small business owner', 'Placeholder testimonial — replace with a real customer quote. Example: our staff polos look professional and reordering was quick.'],
        ];
        foreach ($testimonials as $sort => [$name, $role, $body]) {
            Testimonial::create(['name' => $name, 'role' => $role, 'body' => $body, 'rating' => 5, 'sort' => $sort]);
        }

        foreach ($this->pages() as $sort => [$slug, $title, $subtitle, $body]) {
            Page::create(['slug' => $slug, 'title' => $title, 'subtitle' => $subtitle, 'body' => $body, 'sort' => $sort]);
        }
    }

    private static function ph(string $text): string
    {
        return '<span class="ph" title="Placeholder for the MKS team">['.$text.']</span>';
    }

    /** @return list<array{string, string, string, string}> */
    private function pages(): array
    {
        $ph = fn (string $t) => self::ph($t);

        return [
            ['shipping', 'Delivery policy', 'How orders are dispatched and delivered.',
                '<h2>Delivery options</h2><p>At checkout you can choose standard delivery, express delivery (where available) or collection from the studio.</p>'
                .'<h2>Timeframes</h2><p>Production and delivery times depend on the product, quantity, printing method and artwork approval. The MKS team confirms a timeframe for every order after review. '.$ph('Add standard production and delivery timeframes').'</p>'
                .'<h2>Delivery areas</h2><p>'.$ph('List cities/regions served and any areas with extra charges').'</p>'
                .'<h2>Tracking and updates</h2><p>You can follow your order status in <a href="/account">My account</a>. '.$ph('Describe tracking numbers / courier updates').'</p>'
                .'<h2>Collection from the studio</h2><p>'.$ph('Pickup address, hours and what to bring').'</p>'],
            ['returns', 'Returns & reprints', 'What happens if something isn’t right.',
                '<h2>Custom-printed items</h2><p>Custom items are made to your specification and approved by you as a proof before printing, so they generally can’t be returned for a change of mind. '.$ph('Confirm policy').'</p>'
                .'<h2>Printing faults</h2><p>If an item arrives with a printing or production fault, contact us within '.$ph('X days').' with photos and your order number and we will arrange a reprint or refund. '.$ph('Confirm remedy').'</p>'
                .'<h2>Ready-to-wear items</h2><p>'.$ph('Return window, condition requirements, size exchanges').'</p>'
                .'<h2>How to contact us</h2><p>Use the <a href="/contact">contact form</a> and choose “Existing order”.</p>'],
            ['artwork', 'Artwork guidelines', 'Get the best possible print from your files.',
                '<h2>Recommended files</h2><ul><li><strong>PNG with a transparent background</strong> — best for DTF printing.</li><li><strong>Vector files</strong> (SVG, PDF, AI) for logos and text.</li><li>JPG and PSD are accepted; the team will check them.</li></ul>'
                .'<h2>Resolution</h2><p>Supply artwork at the size you want it printed, ideally '.$ph('300 DPI — confirm').'. Low-resolution images may look blurry; the team will let you know before printing.</p>'
                .'<h2>Colours</h2><p>Screen and print colours can differ slightly. If an exact colour matters (e.g. a brand colour), mention it in your notes.</p>'
                .'<h2>Print sizes by location</h2><ul><li>Front / back: up to about A3</li><li>Left chest: up to about 4 × 4 in</li><li>Sleeve: up to about 3 × 3 in</li></ul><p class="small muted">Approximate — confirm maximum print sizes per garment.</p>'
                .'<h2>Proofs</h2><p>Every custom order includes a proof. Approve it in your account, or request changes. Printing starts only after approval.</p>'
                .'<h2>Copyright</h2><p>Only upload artwork you own or have permission to use. We may decline jobs that infringe trademarks or copyright.</p>'],
            ['privacy', 'Privacy policy', 'Template — requires review before publishing.',
                '<h2>What we collect</h2><p>Contact details, delivery address, order details and any artwork files you send. '.$ph('Confirm').'</p>'
                .'<h2>How we use it</h2><p>To process orders and quotes, send proofs and updates, and — if you agree — occasional offers.</p>'
                .'<h2>Artwork files</h2><p>'.$ph('How long files are kept and who can access them').'</p>'
                .'<h2>Cookies</h2><p>'.$ph('Describe live-site cookies / analytics').'</p>'
                .'<h2>Your rights</h2><p>'.$ph('Access, correction and deletion requests; contact details').'</p>'],
            ['terms', 'Terms of service', 'Template — requires review before publishing.',
                '<h2>Quotes and prices</h2><p>Prices shown online are indicative. The final price is confirmed on your order or quote. '.$ph('Quote validity, taxes').'</p>'
                .'<h2>Orders and approval</h2><p>Custom orders are produced after you approve the artwork proof.</p>'
                .'<h2>Payment</h2><p>We accept cash on delivery and bank transfer. '.$ph('Deposits for bulk orders').'</p>'
                .'<h2>Cancellations</h2><p>'.$ph('When orders can be cancelled and any charges').'</p>'
                .'<h2>Liability</h2><p>'.$ph('To be written with legal advice').'</p>'],
        ];
    }
}
