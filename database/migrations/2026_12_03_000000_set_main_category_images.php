<?php

use App\Models\Category;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * Real photos for the main categories (storage/app/public/categories/<slug>.webp, 1200×800).
 * Matched by slug, falling back to the category name.
 */
return new class extends Migration
{
    private const IMAGES = [
        'paper-products' => 'Paper Products',
        'tissue-products' => 'Tissue Products',
        'plastic-products' => 'Plastic Products',
        'hygiene-protection' => 'Hygiene & Protection',
        'baking-decoration' => 'Baking & Decoration',
        'bio-degradable-products' => 'Bio-Degradable Products',
        'aluminium-products' => 'Aluminium Products',
        'wooden-products' => 'Wooden Products',
    ];

    public function up(): void
    {
        foreach (self::IMAGES as $slug => $name) {
            Category::where('slug', $slug)->orWhere(fn ($q) => $q->whereNull('parent_id')->where('name', $name))
                ->update(['image' => "categories/{$slug}.webp"]);
        }
        Cache::flush();
    }

    public function down(): void
    {
        foreach (array_keys(self::IMAGES) as $slug) {
            Category::where('image', "categories/{$slug}.webp")->get()
                ->each(fn (Category $c) => $c->update(['image' => "catalog/categories/{$c->id}.svg"]));
        }
    }
};
