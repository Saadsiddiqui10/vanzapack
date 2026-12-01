<?php

namespace App\Http\Controllers;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductQuery;
use App\Support\Catalog;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function __construct(private readonly ProductQuery $productQuery) {}

    public function index(Request $request)
    {
        return $this->render($request, [
            'title' => 'Shop All Products',
            'seoTitle' => 'Food Packaging & Disposables Supplier in Dubai, UAE',
            'description' => 'Browse the full VanzaPack catalogue of food packaging, disposables, tissue and hygiene supplies. Wholesale prices and fast delivery across Dubai and the UAE.',
        ]);
    }

    public function offers(Request $request)
    {
        $request->merge(['on_sale' => true]);

        return $this->render($request, [
            'title' => 'Special Offers',
            'seoTitle' => 'Packaging Deals & Bulk Offers in Dubai, UAE',
            'description' => 'Current deals on food packaging, disposables and hygiene supplies from VanzaPack, Dubai. Bulk cartons and fast delivery across the UAE.',
        ]);
    }

    public function newArrivals(Request $request)
    {
        return $this->render($request, [
            'title' => 'New Arrivals',
            'seoTitle' => 'New Food Packaging & Disposables in Dubai, UAE',
            'description' => 'The latest additions to the VanzaPack range of food packaging, disposables and hygiene supplies, available wholesale across Dubai and the UAE.',
            'base' => Product::query()->newArrivals(),
        ]);
    }

    public function bestSellers(Request $request)
    {
        return $this->render($request, [
            'title' => 'Best Sellers',
            'seoTitle' => 'Best-Selling Food Packaging in Dubai, UAE',
            'description' => 'Our most-ordered food packaging, disposables and hygiene supplies, trusted by restaurants and cafés across Dubai and the UAE.',
            'base' => Product::query()->bestSellers(),
        ]);
    }

    public function category(Request $request, Category $category)
    {
        abort_unless($category->is_active, 404);

        // Empty category (e.g. its products moved elsewhere): send visitors and search engines
        // to the nearest parent that still has products, instead of an empty page.
        if (! Catalog::hasProducts($category)) {
            for ($parent = $category->parent; $parent; $parent = $parent->parent) {
                if ($parent->is_active && Catalog::hasProducts($parent)) {
                    return redirect()->route('category.show', $parent->slug, 301);
                }
            }

            return redirect()->route('shop.index', [], 301);
        }

        $ids = Catalog::descendantIds($category);

        return $this->render($request, [
            'title' => $category->name,
            'seoTitle' => Seo::catalogTitle($category->name),
            'description' => Seo::categoryMeta($category),
            'intro' => Seo::categoryIntro($category),
            'category' => $category,
            'categoryIds' => $ids,
            'base' => Product::query()->whereIn('category_id', $ids),
        ]);
    }

    /** Brands are not used — old brand URLs go to the shop. */
    public function brands()
    {
        return redirect()->route('shop.index', [], 301);
    }

    public function brand()
    {
        return redirect()->route('shop.index', [], 301);
    }

    private function render(Request $request, array $context)
    {
        $base = $context['base'] ?? null;
        $products = $this->productQuery->paginate($request, $base instanceof Builder ? $base : null);

        // Sidebar: counts include sub-categories; empty categories are hidden.
        $filterCategories = Category::active()->roots()
            ->with(['children' => fn ($q) => $q->active()->orderBy('position')])
            ->orderBy('position')->get()
            ->filter(fn (Category $c) => Catalog::hasProducts($c))
            ->each(function (Category $c) {
                $c->setRelation('children', $c->children
                    ->filter(fn (Category $child) => Catalog::hasProducts($child))
                    ->each(fn (Category $child) => $child->products_count = Catalog::count($child))
                    ->values());
            })
            ->values();

        return view('storefront.shop', [
            'products' => $products,
            'pageTitle' => $context['title'],
            'seoTitle' => $context['seoTitle'] ?? $context['title'],
            'pageDescription' => $context['description'] ?? null,
            'intro' => $context['intro'] ?? null,
            'activeCategory' => $context['category'] ?? null,
            'activeBrand' => null,
            'filterCategories' => $filterCategories,
            'filterAttributes' => $this->usedAttributes($context['categoryIds'] ?? null),
            'sorts' => ProductQuery::visibleSorts(),
            'priceBounds' => [
                'min' => (int) floor((float) Product::active()->min('price')),
                'max' => (int) ceil((float) Product::active()->max('price')),
            ],
        ]);
    }

    /** Only filters (and values) that the products being listed actually use — no "Cup Size" on tissues. */
    private function usedAttributes(?array $categoryIds)
    {
        $used = fn ($q) => $q->whereHas('variants.product', fn ($p) => $p->active()
            ->when($categoryIds, fn ($p) => $p->whereIn('category_id', $categoryIds)));

        return Attribute::where('is_variation', true)
            ->whereHas('values', $used)
            ->with(['values' => $used])
            ->orderBy('position')
            ->get();
    }
}
