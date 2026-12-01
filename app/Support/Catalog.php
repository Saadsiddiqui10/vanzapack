<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;

/**
 * Category tree helpers, resolved in memory (two queries per request):
 * product counts that include sub-categories, and descendant ids.
 */
class Catalog
{
    /** @var array<int, array<int,int>>|null parent_id => child ids (active categories) */
    private static ?array $children = null;

    /** @var array<int,int>|null category_id => active products directly in it */
    private static ?array $direct = null;

    /** @var array<int,int> memoised totals */
    private static array $totals = [];

    private static function load(): void
    {
        if (self::$children !== null) {
            return;
        }

        self::$children = [];
        foreach (Category::query()->where('is_active', true)->get(['id', 'parent_id']) as $c) {
            self::$children[(int) $c->parent_id][] = (int) $c->id;
        }

        self::$direct = Product::query()->active()
            ->selectRaw('category_id, COUNT(*) as total')->groupBy('category_id')
            ->pluck('total', 'category_id')->map(fn ($n) => (int) $n)->all();
    }

    /** Active products in this category and all of its (active) sub-categories. */
    public static function count(Category|int $category): int
    {
        self::load();
        $id = $category instanceof Category ? $category->id : $category;

        return self::$totals[$id] ??= self::sum($id, []);
    }

    public static function hasProducts(Category|int $category): bool
    {
        return self::count($category) > 0;
    }

    /** This category's id plus every active descendant id. */
    public static function descendantIds(Category|int $category): array
    {
        self::load();
        $id = $category instanceof Category ? $category->id : $category;
        $ids = [$id];
        foreach (self::$children[$id] ?? [] as $child) {
            if (! in_array($child, $ids, true)) {
                $ids = array_merge($ids, self::descendantIds($child));
            }
        }

        return array_values(array_unique($ids));
    }

    /** Clear the per-request cache (after catalogue changes, in tests). */
    public static function flush(): void
    {
        self::$children = self::$direct = null;
        self::$totals = [];
    }

    private static function sum(int $id, array $seen): int
    {
        if (isset($seen[$id])) {
            return 0; // guard against a parent loop
        }
        $seen[$id] = true;

        $total = self::$direct[$id] ?? 0;
        foreach (self::$children[$id] ?? [] as $child) {
            $total += self::sum($child, $seen);
        }

        return $total;
    }
}
