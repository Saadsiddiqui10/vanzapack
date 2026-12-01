<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Replace the demo "lorem ipsum" text on the FAQ and policy pages with real content,
 * and give every static page a proper SEO title + meta description.
 * A page is only rewritten if it still contains the demo Latin text, so edits made
 * in Admin → Pages are never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->pages() as $slug => [$metaTitle, $metaDescription, $content]) {
            $page = DB::table('pages')->where('slug', $slug)->first();
            if (! $page) {
                continue;
            }

            $values = ['updated_at' => now()];
            if ($this->isDemoText((string) $page->content)) {
                $values['content'] = $content;
            }
            if (! $page->meta_description || str_starts_with($page->meta_description, 'VanzaPack —') || mb_strlen($page->meta_description) < 70) {
                $values['meta_description'] = $metaDescription;
            }
            if (! $page->meta_title || str_contains($page->meta_title, '| VanzaPack')) {
                $values['meta_title'] = $metaTitle;
            }

            DB::table('pages')->where('id', $page->id)->update($values);
        }

        // About Us: keep the existing text, add more detail if it is still the short original.
        $about = DB::table('pages')->where('slug', 'about-us')->first();
        if ($about && str_word_count(strip_tags((string) $about->content)) < 150) {
            DB::table('pages')->where('id', $about->id)->update([
                'content' => $about->content.$this->aboutExtra(),
                'meta_title' => 'About Us – Food Packaging Supplier in Dubai, UAE',
                'meta_description' => 'VanzaPack is a Dubai-based supplier of food packaging, disposables, tissue and hygiene products for restaurants, cafés, bakeries and caterers across the UAE.',
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Content changes are not reverted.
    }

    /** The seeded pages use Faker Latin ("Assumenda eum nisi…", "Quis nostrum quia…"). */
    private function isDemoText(string $html): bool
    {
        $text = mb_strtolower(strip_tags($html));
        $hits = preg_match_all('/\b(lorem|ipsum|dolor|voluptat\w*|consectetur|assumenda|quia|eius|exercitationem|nesciunt|molestiae|repellendus|accusamus|aut|qui|necessitatibus)\b/', $text);

        return $hits >= 6;
    }

    private function pages(): array
    {
        $contactLine = '<p>Questions? Email <a href="mailto:info@vanzapack.com">info@vanzapack.com</a>, <a href="mailto:sales@vanzapack.com">sales@vanzapack.com</a> or <a href="mailto:support@vanzapack.com">support@vanzapack.com</a>, use the <a href="/contact">contact form</a>, or chat with us on WhatsApp using the button on any page.</p>';

        return [
            'faqs' => [
                'FAQs – Ordering Food Packaging in Dubai, UAE',
                'Answers to common questions about ordering food packaging and disposables from VanzaPack: prices, minimum orders, delivery across the UAE, payment and returns.',
                <<<HTML
<p>Answers to the questions we hear most often about ordering, prices, delivery and returns. If your question is not covered here, our team is happy to help.</p>
<h2>How do I get a price?</h2>
<p>Our prices depend on the product and the quantity you need, so we quote on request. Tap <strong>Ask for price</strong> on any product and a WhatsApp message with the product details opens. Send it and our sales team will reply with a quote, usually the same working day.</p>
<h2>Is there a minimum order?</h2>
<p>Most products are supplied in packs and cartons. We serve everyone from single cafés to restaurant groups and caterers. Tell us what you need and we will suggest the most cost-effective pack size.</p>
<h2>Where do you deliver?</h2>
<p>We deliver across the UAE from our location in Jebel Ali, Dubai, including Dubai, Abu Dhabi, Sharjah, Ajman, Ras Al Khaimah, Fujairah and Umm Al Quwain. Delivery times and charges are confirmed with your quote; see our <a href="/page/shipping-delivery">Shipping &amp; Delivery</a> page.</p>
<h2>How can I pay?</h2>
<p>We accept cash on delivery and bank transfer. For regular business customers, other arrangements can be discussed with our sales team.</p>
<h2>Do your prices include VAT?</h2>
<p>Quotes show whether UAE VAT (5%) is included, and a tax invoice is provided with every order.</p>
<h2>Are your products food-safe?</h2>
<p>Our food packaging is intended for direct food contact. If you need specific certificates or specifications for a product, ask our team and we will share what is available.</p>
<h2>Can I get custom-printed packaging?</h2>
<p>Yes. Many cups, bags and boxes can be printed with your logo. Minimum quantities and lead times depend on the product; contact us with your requirements for a quote.</p>
<h2>Can I return products?</h2>
<p>Unopened cartons in their original condition can be returned within 7 days of delivery. See our <a href="/page/return-policy">Return Policy</a> for details.</p>
<h2>Can I see a sample first?</h2>
<p>For larger orders we can often provide samples. Ask our sales team when you request your quote.</p>
{$contactLine}
HTML,
            ],
            'shipping-delivery' => [
                'Shipping & Delivery – Food Packaging Across the UAE',
                'VanzaPack delivers food packaging and disposables from Jebel Ali, Dubai to all seven Emirates. Delivery times, charges and how orders are dispatched.',
                <<<HTML
<p>We deliver food packaging, disposables and hygiene supplies from our location in Jebel Ali, Dubai to businesses across all seven Emirates.</p>
<h2>Delivery areas</h2>
<p>We deliver to Dubai, Abu Dhabi, Sharjah, Ajman, Ras Al Khaimah, Fujairah and Umm Al Quwain. For remote locations or very large orders, our team will confirm the delivery arrangement with your quote.</p>
<h2>Delivery times</h2>
<p>In-stock items are usually delivered within 2–4 business days of order confirmation. Delivery days are Monday to Saturday, excluding public holidays. Custom-printed or special-order items have their own lead time, which we confirm before you order.</p>
<h2>Delivery charges</h2>
<p>Orders above AED 99 qualify for free standard delivery. For smaller orders, any delivery charge is confirmed with your quote before you order.</p>
<h2>Receiving your order</h2>
<p>Please check your delivery when it arrives. If any carton is damaged, missing or incorrect, note it on the delivery document and tell us within 48 hours so we can put it right.</p>
<h2>Collection</h2>
<p>If you prefer to collect your order, let us know when ordering and we will confirm a collection time.</p>
{$contactLine}
HTML,
            ],
            'return-policy' => [
                'Return Policy – Dubai, UAE',
                'VanzaPack return policy: unopened cartons in original condition can be returned within 7 days of delivery. How to request a return, refunds and exceptions.',
                <<<HTML
<p>We want you to be happy with every order. If something is not right, here is how returns work.</p>
<h2>Returns within 7 days</h2>
<p>Unopened cartons in their original, resaleable condition can be returned within 7 days of delivery. To request a return, contact us with your order number and the items you would like to return.</p>
<h2>Damaged, faulty or incorrect items</h2>
<p>If an item arrives damaged, faulty or different from what you ordered, tell us within 48 hours of delivery, with photos if possible. We will replace the item or issue a refund at no extra cost to you.</p>
<h2>Items that cannot be returned</h2>
<ul>
<li>Opened or used products, for hygiene and food-safety reasons</li>
<li>Custom-printed or specially ordered items</li>
<li>Products damaged after delivery or not stored as recommended</li>
</ul>
<h2>Refunds</h2>
<p>Once a return is received and checked, refunds are made to the original payment method, or by bank transfer for cash-on-delivery orders, within 14 days. Delivery charges are refunded only when the return is due to our error.</p>
{$contactLine}
HTML,
            ],
            'privacy-policy' => [
                'Privacy Policy – Dubai, UAE',
                'How VanzaPack collects, uses and protects your personal information when you use our website, contact us, place an order or subscribe to our newsletter.',
                <<<HTML
<p>This Privacy Policy explains how VanzaPack collects, uses and protects your personal information when you use our website and services.</p>
<h2>Information we collect</h2>
<ul>
<li><strong>Contact details</strong> you give us, such as your name, company, email address, phone number and delivery address, when you contact us, request a quote, create an account or place an order.</li>
<li><strong>Messages</strong> you send through our contact form, by email or on WhatsApp.</li>
<li><strong>Newsletter subscriptions</strong>: your email address, if you sign up.</li>
<li><strong>Technical information</strong> such as your browser type, pages visited and cookies needed for the website to work (for example, your session and wishlist).</li>
</ul>
<h2>How we use your information</h2>
<ul>
<li>To answer your enquiries and send quotes</li>
<li>To process, deliver and invoice your orders</li>
<li>To send newsletters and offers, only if you subscribed; every email has an unsubscribe option</li>
<li>To keep our website secure and improve it</li>
<li>To meet legal, tax and accounting obligations in the UAE</li>
</ul>
<h2>Sharing your information</h2>
<p>We do not sell your personal information. We share it only with service providers who help us run our business, such as delivery partners, email and hosting providers and payment services, and only as needed to provide those services, or when required by law.</p>
<h2>Security and retention</h2>
<p>We use reasonable technical and organisational measures to protect your information. We keep it only as long as needed for the purposes above or as required by law.</p>
<h2>Your choices</h2>
<p>You can ask us to access, correct or delete your personal information, or unsubscribe from marketing emails at any time, by contacting us.</p>
<h2>Changes to this policy</h2>
<p>We may update this policy from time to time. The latest version is always available on this page.</p>
{$contactLine}
HTML,
            ],
            'terms-conditions' => [
                'Terms & Conditions – Dubai, UAE',
                'The terms that apply when you use the VanzaPack website and order food packaging, disposables and hygiene supplies from us in the UAE.',
                <<<HTML
<p>By using this website or placing an order with VanzaPack, you agree to the terms below. Please read them carefully.</p>
<h2>About us</h2>
<p>VanzaPack supplies food packaging, disposables, tissue and hygiene products to businesses and customers in the United Arab Emirates, from our location in Jebel Ali, Dubai.</p>
<h2>Products and information</h2>
<p>We try to make sure product descriptions and images are accurate. Colours, prints and packaging may vary slightly from the images shown. Product specifications are available on request.</p>
<h2>Quotes and prices</h2>
<p>Prices are provided on request and depend on the product and quantity. Quotes are valid for the period stated on them. Prices are in UAE dirhams (AED) and the quote shows whether UAE VAT is included.</p>
<h2>Orders</h2>
<p>An order is confirmed when we accept it in writing (for example, by email or WhatsApp). We may decline or cancel an order, for example if an item is out of stock or a price was quoted in error; in that case any payment received is refunded.</p>
<h2>Payment</h2>
<p>We accept cash on delivery and bank transfer, unless other terms are agreed in writing. Ownership of goods passes to you once payment is received in full.</p>
<h2>Delivery</h2>
<p>Delivery times are estimates. We are not responsible for delays caused by events outside our reasonable control. See our <a href="/page/shipping-delivery">Shipping &amp; Delivery</a> page for details.</p>
<h2>Returns</h2>
<p>Returns are handled under our <a href="/page/return-policy">Return Policy</a>.</p>
<h2>Liability</h2>
<p>Products must be used for their intended purpose and in line with any instructions. To the extent permitted by law, our liability for any order is limited to the value of that order.</p>
<h2>Governing law</h2>
<p>These terms are governed by the laws of the Emirate of Dubai and the federal laws of the United Arab Emirates, and the courts of Dubai have jurisdiction over any dispute.</p>
<h2>Changes</h2>
<p>We may update these terms from time to time. The version on this page applies to orders placed after it is published.</p>
{$contactLine}
HTML,
            ],
        ];
    }

    private function aboutExtra(): string
    {
        return <<<'HTML'
<h2>What we supply</h2>
<p>Our range covers paper cups and lids, takeaway containers, paper and plastic bags, boxes and trays, bowls, cutlery, straws and stirrers, aluminium foil containers and rolls, cling film, tissue and hygiene paper, gloves, masks and protective wear, baking and decoration supplies, dispensers, and an eco-friendly line made from bagasse, palm leaf, wood and other compostable materials.</p>
<h2>Who we work with</h2>
<p>We supply restaurants, cafés, bakeries, cloud kitchens, caterers, hotels, supermarkets and offices across Dubai, Abu Dhabi, Sharjah and the rest of the UAE, from single outlets to multi-branch groups.</p>
<h2>Why businesses choose VanzaPack</h2>
<ul>
<li>A wide range of food packaging and disposables from one supplier</li>
<li>Wholesale pricing on bulk cartons, quoted quickly on WhatsApp</li>
<li>Fast delivery from Jebel Ali to all seven Emirates</li>
<li>Friendly help choosing the right products and pack sizes for your menu</li>
</ul>
<p>To get a price or discuss your requirements, tap <strong>Ask for price</strong> on any product or visit our <a href="/contact">contact page</a>.</p>
HTML;
    }
};
