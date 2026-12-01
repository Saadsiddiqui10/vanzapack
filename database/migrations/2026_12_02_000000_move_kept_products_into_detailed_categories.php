<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Follow-up to the duplicate clean-up: the products we kept (the imported copies with real
 * photos) sat in the broad imported categories, so the detailed category tree ended up empty
 * and hidden, and the home page lost its New Arrivals / Best Sellers / Featured products.
 *
 * For every binned duplicate that has a live twin with the same name, the live product takes
 * over the binned copy's detailed category and its home-page flags. Previous categories are
 * saved to storage/app/private/products-moved-to-detailed-categories.json so this can be undone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $log = [];

        Product::onlyTrashed()->orderBy('id')->each(function (Product $old) use (&$log) {
            $live = Product::where('name', $old->name)
                ->orderByRaw("status = 'active' DESC")->orderByDesc('id')
                ->first();
            if (! $live) {
                return;
            }

            $category = Category::find($old->category_id);
            if (! $category || ! $category->is_active) {
                return;
            }

            $entry = [
                'product_id' => $live->id, 'slug' => $live->slug, 'name' => $live->name,
                'from_category_id' => $live->category_id, 'to_category_id' => $category->id,
            ];

            $live->category_id = $category->id;
            foreach (['is_featured', 'is_new_arrival', 'is_best_seller'] as $flag) {
                $live->{$flag} = $live->{$flag} || $old->{$flag};
            }
            $live->published_at ??= $old->published_at ?? now();
            $live->sales_count = max((int) $live->sales_count, (int) $old->sales_count);
            $live->views = max((int) $live->views, (int) $old->views);

            if ($live->isDirty()) {
                $live->saveQuietly();
                $log[] = $entry;
            }
        });

        if ($log) {
            Storage::disk('local')->put('products-moved-to-detailed-categories.json', json_encode([
                'run_at' => now()->toDateTimeString(),
                'count' => count($log),
                'products' => $log,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }
    }

    public function down(): void
    {
        $file = 'products-moved-to-detailed-categories.json';
        if (! Storage::disk('local')->exists($file)) {
            return;
        }
        foreach (json_decode(Storage::disk('local')->get($file), true)['products'] ?? [] as $row) {
            Product::whereKey($row['product_id'])->update(['category_id' => $row['from_category_id']]);
        }
    }
};
