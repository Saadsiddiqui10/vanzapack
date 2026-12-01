<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Titles, meta descriptions and intro copy for catalogue pages.
 * Anything written in the admin (long enough to be useful) always wins over the generated text.
 */
class Seo
{
    private const LOCATION = 'Dubai, UAE';

    /** "Kraft Paper Cups Supplier in Dubai, UAE" (the layout prefixes "VanzaPack | "). */
    public static function catalogTitle(string $name): string
    {
        return "{$name} Supplier in ".self::LOCATION;
    }

    public static function categoryMeta(Category $category): string
    {
        if (self::usable($category->meta_description)) {
            return $category->meta_description;
        }

        return self::fit("Buy {$category->name} wholesale from VanzaPack, a food packaging supplier in Jebel Ali, Dubai, with fast UAE delivery. Ask for a price on WhatsApp.");
    }

    public static function productMeta(Product $product): string
    {
        if (self::usable($product->meta_description)) {
            return $product->meta_description;
        }

        $summary = trim(strip_tags((string) $product->short_description));
        $summary = $summary !== '' ? rtrim($summary, '.').'. ' : '';

        return self::fit("{$product->name} in bulk from VanzaPack, Dubai. {$summary}Wholesale supply for restaurants and cafés across the UAE. Ask for a price on WhatsApp.");
    }

    public static function pageMeta(Page $page): string
    {
        if (self::usable($page->meta_description, 70)) {
            return $page->meta_description;
        }

        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $page->content)));

        return $text !== '' ? self::fit($text) : self::fit("{$page->title} — VanzaPack, food packaging and disposables supplier in Dubai, UAE.");
    }

    /**
     * 150–250 word introduction for a category page (HTML paragraphs).
     * Uses the category's own description when it is substantial.
     */
    public static function categoryIntro(Category $category): string
    {
        $own = trim(strip_tags((string) $category->description));
        if (str_word_count($own) >= 120) {
            return (string) $category->description;
        }

        $name = e($category->name);
        $family = self::family($category);
        $count = Catalog::count($category);

        $opening = "<p>VanzaPack supplies <strong>{$name}</strong> in bulk to restaurants, cafés, bakeries, caterers, hotels and retailers across Dubai and the UAE."
            .($count > 1 ? " Choose from {$count} options in this range to find the size and pack that suits your business." : ' Choose the pack that suits your business.')
            .'</p>';

        $closing = '<p>Orders ship from Jebel Ali, Dubai, with fast delivery to Dubai, Abu Dhabi, Sharjah and the other Emirates. '
            .'We work with outlets of every size, from single cafés to multi-branch restaurant groups and caterers, and can help you choose the right products, quantities and pack sizes for your menu. '
            ."Prices depend on quantity, so tap <em>Ask for price</em> on any product to get a wholesale quote for {$name} on WhatsApp, usually the same working day.</p>";

        return $opening.'<p>'.self::FAMILIES[$family].'</p>'.$closing;
    }

    /** Short product-family paragraph for product pages (adds useful context to short descriptions). */
    public static function productContext(Product $product): string
    {
        $family = $product->category ? self::family($product->category) : 'default';
        $sentences = preg_split('/(?<=\.)\s+/', self::FAMILIES[$family]);

        return implode(' ', array_slice($sentences, 0, 3));
    }

    // ── helpers ──────────────────────────────────────────────────────

    private static function usable(?string $text, int $min = 120): bool
    {
        $text = trim((string) $text);

        // Ignore the old one-line templates ("Buy X online in bulk from VanzaPack.", "VanzaPack — Contact").
        return mb_strlen($text) >= $min && ! Str::startsWith($text, ['Buy ', 'VanzaPack —']);
    }

    /** Trim to <= 160 characters on a word boundary. */
    private static function fit(string $text): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if (mb_strlen($text) <= 160) {
            return $text;
        }
        $cut = mb_substr($text, 0, 157);

        return rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')), ' ,.;:—-').'…';
    }

    /** Pick a product family from the category name and its parents. */
    private static function family(Category $category): string
    {
        $names = [];
        for ($c = $category, $depth = 0; $c && $depth < 5; $c = $c->parent, $depth++) {
            $names[] = mb_strtolower($c->name);
        }
        $haystack = implode(' | ', $names);

        foreach ([
            'combo' => ['combo'],
            'dispenser' => ['dispenser'],
            'bio' => ['bio-degradable', 'compostable', 'bagasse', 'palm leaf', 'cornstarch', 'cpla', 'kraft paper straw'],
            'aluminium' => ['aluminium', 'foil'],
            'wooden' => ['wooden'],
            'baking' => ['baking', 'cake', 'muffin', 'cupcake', 'piping', 'doilies', 'decoration'],
            'hygiene' => ['hygiene', 'glove', 'mask', 'face shield', 'protective', 'nurse cap', 'chef hat', 'shoe cover', 'biohazard', 'toilet seat', 'cleaning'],
            // plastic before tissue: "Plastic Rolls" must not match tissue's "roll"
            'plastic' => ['plastic', 'pet ', 'pet-', 'deli', 'microwav', 'juice', 'portion', 'sushi', 'black base', 'red & black', 'cling film', 'crystal', 'garbage', 'dustbin', 'zipper', 'carry bag', 'prayer mat'],
            'tissue' => ['tissue', 'napkin', 'roll', 'kitchen'],
            'paper' => ['paper', 'kraft', 'cup', 'lid', 'bag', 'box', 'bowl', 'tray', 'popcorn', 'pizza'],
        ] as $family => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    return $family;
                }
            }
        }

        return 'default';
    }

    private const FAMILIES = [
        'paper' => 'Our paper packaging is made for busy food-service operations: food-safe, grease-resistant and sturdy enough for hot, cold and saucy dishes. Choose from kraft and white finishes, single and double wall cups, matching lids, bowls, boxes, trays and bags that keep food presentable from the counter to the customer\'s door. Paper packaging is a practical alternative to plastic for takeaway and delivery, and our bulk cartons keep the cost per piece low for high-volume outlets.',
        'plastic' => 'Our plastic containers, cups, cutlery and bags are chosen for clarity, strength and leak resistance, so food arrives looking as good as it left the kitchen. Many lines are microwave-safe or come with tight-fitting lids, which makes them ideal for meal prep, delivery, salads, sauces and desserts. Everything is supplied in hygienic sealed packs and bulk cartons, with consistent sizes so lids and bases match every time you reorder.',
        'tissue' => 'Our tissue and hygiene paper range covers everything from dining tables to washrooms and kitchens: soft facial tissues, absorbent napkins, kitchen rolls, maxi rolls, C-fold and V-fold towels, toilet rolls and wet tissues. Products come in 1-ply and 2-ply grades and in sizes that fit standard dispensers, so outlets, offices, clinics and hotels can keep every area stocked without overspending.',
        'hygiene' => 'Our hygiene and protection supplies help food businesses, clinics and cleaning teams meet UAE health and safety expectations every day. The range includes disposable gloves, face masks and shields, hair nets and nurse caps, chef hats, shoe covers and waste bags, supplied in dispenser boxes and bulk cartons. Choose powder-free and food-safe options for food preparation and keep spare stock on hand for inspections and busy periods.',
        'baking' => 'Our baking and decoration supplies are made for bakeries, patisseries and home-delivery dessert brands: cake boxes and boards, muffin and cupcake cases, baking paper, piping bags and nozzles, cake dowels and decorative doilies. They are food-safe, sized for standard cakes and trays, and help your creations travel safely while looking their best when the box is opened.',
        'bio' => 'Our eco-friendly range is made from renewable and compostable materials such as bagasse (sugarcane fibre), palm leaf, cornstarch, CPLA and kraft paper. These products are strong, heat-resistant and suitable for hot and oily food, so you can reduce single-use plastic without compromising on performance. They are a good fit for brands that want sustainable packaging for dine-in, takeaway, events and catering.',
        'aluminium' => 'Our aluminium products are made for cooking, baking, storing and reheating: foil containers with lids, platters, catering rolls and pop-up foil sheets. Aluminium handles high oven temperatures, keeps food hot during delivery and is fully recyclable, which makes it a favourite for biryani, grills, bakery items and large catering orders.',
        'wooden' => 'Our wooden products, including forks, spoons, knives, cutlery sets, stirrers, chopsticks and skewers, are a natural, plastic-free choice for takeaway, cafés and events. They are smooth-finished, sturdy and available loose or individually wrapped for hygiene, so they suit everything from coffee counters to catering buffets and grills.',
        'dispenser' => 'Our dispensers help keep washrooms, kitchens and service counters tidy and hygienic. The range includes tissue, soap, cup, glove, nurse cap and foil or wrap dispensers in wall-mounted and counter-top designs. They are durable, easy to refill and designed to reduce waste by dispensing one item at a time.',
        'combo' => 'Our combo packs bundle the everyday essentials a food business needs into one convenient order, so new outlets and busy kitchens can stock up quickly at a better per-unit price. Combos cover cafés, restaurants, cleaning and hygiene needs, and we can adjust the contents to suit your menu and volumes.',
        'default' => 'VanzaPack stocks food packaging, disposables and hygiene supplies for every part of a food business, from takeaway and delivery to dine-in, catering and cleaning. Products are chosen for quality, food safety and value, and are supplied in bulk cartons so outlets of every size can buy at wholesale prices.',
    ];
}
