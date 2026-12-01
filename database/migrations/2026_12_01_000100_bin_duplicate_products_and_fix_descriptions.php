<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * 1) Every product had been listed twice: a generated copy with a placeholder image and an
 *    imported copy with the real photo. For each product name, keep ONE copy (active, with a
 *    real photo, newest) and move the others to the Bin (soft delete — restorable in
 *    Admin → Products → Bin). Old URLs of binned copies 301-redirect to the kept product.
 *    A list of everything moved is saved to storage/app/private/duplicate-products-binned.json.
 * 2) Fix generated descriptions that were wrong ("bagasse" plates called a "takeaway bag",
 *    soap dispensers described as tissue dispensers).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->binDuplicates();
        $this->fixBagasseDescriptions();
        $this->fixSoapDispenserDescriptions();
    }

    public function down(): void
    {
        // Restore binned products from Admin → Products → Bin if needed.
    }

    private function binDuplicates(): void
    {
        $names = DB::table('products')->whereNull('deleted_at')
            ->select('name')->groupBy('name')->havingRaw('COUNT(*) > 1')->pluck('name');

        $hasPhoto = fn (Product $p) => $p->images->contains(
            fn ($img) => ! str_starts_with((string) $img->path, 'catalog/')
        );

        $log = [];
        foreach ($names as $name) {
            $copies = Product::where('name', $name)->with('images')->get();
            if (! $copies->contains($hasPhoto)) {
                continue; // no copy has a real photo — leave this group for a human to decide
            }

            $keep = $copies->sortByDesc(fn (Product $p) => [
                $p->status->value === 'active' ? 1 : 0,
                $hasPhoto($p) ? 1 : 0,
                $p->id,
            ])->first();

            foreach ($copies as $copy) {
                if ($copy->id === $keep->id) {
                    continue;
                }
                $log[] = [
                    'binned_id' => $copy->id, 'binned_slug' => $copy->slug, 'binned_sku' => $copy->sku,
                    'kept_id' => $keep->id, 'kept_slug' => $keep->slug, 'kept_sku' => $keep->sku,
                    'name' => $name,
                ];
                $copy->delete(); // soft delete → Bin
            }
        }

        if ($log) {
            // private disk (storage/app/private) — the default disk on this site is the public one
            Storage::disk('local')->put('duplicate-products-binned.json', json_encode([
                'run_at' => now()->toDateTimeString(),
                'count' => count($log),
                'products' => $log,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }
    }

    private function fixBagasseDescriptions(): void
    {
        $wrong = 'Strong takeaway bag for food service and retail.';

        Product::withTrashed()->where('name', 'like', '%bagasse%')
            ->where(fn ($q) => $q->where('short_description', 'like', '%takeaway bag%')
                ->orWhere('description', 'like', '%takeaway bag%')
                ->orWhere('meta_description', 'like', '%takeaway bag%'))
            ->get()
            ->each(function (Product $p) use ($wrong) {
                $n = mb_strtolower($p->name);
                $type = match (true) {
                    str_contains($n, 'plate') => 'plates',
                    str_contains($n, 'bowl') => 'bowls',
                    str_contains($n, 'tray') => 'trays',
                    str_contains($n, 'container') => 'containers',
                    default => 'tableware',
                };
                $right = "Compostable bagasse (sugarcane fibre) {$type}: sturdy, grease-resistant and suitable for hot food.";

                $p->short_description = $right;
                $p->description = str_replace($wrong, $right, (string) $p->description);
                if (str_contains((string) $p->meta_description, 'takeaway bag')) {
                    $p->meta_description = null; // the generated meta description is used instead
                }
                $p->saveQuietly();
            });
    }

    private function fixSoapDispenserDescriptions(): void
    {
        $from = ['dispensers for tissue and hygiene paper', 'tissue and hygiene paper dispensers'];
        $to = 'dispensers for liquid soap and hand-wash';

        Product::withTrashed()->where('name', 'like', '%soap dispenser%')->get()
            ->each(function (Product $p) use ($from, $to) {
                foreach (['short_description', 'description', 'meta_description'] as $field) {
                    $p->{$field} = $p->{$field} === null ? null : str_ireplace($from, $to, $p->{$field});
                }
                if ($p->isDirty()) {
                    $p->saveQuietly();
                }
            });
    }
};
