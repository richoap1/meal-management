<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StoreCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = json_decode(
            file_get_contents(database_path('seeders/data/store-products-independent.json')),
            true, flags: JSON_THROW_ON_ERROR
        );

        // Recognize both the corrected store names and their previous names.
        $aliases = [
            'super_indo' => ['Super Indo Delta Plaza', 'Superindo Pahlawan (Pusat)', 'Super Indo Pahlawan (Pusat)'],
            'hokky' => ['Hokky Graha Famili', 'Hokky Supermarket Graha Family (Barat)', 'Hokky Supermarket Graha Famili'],
            'transmart' => ['Transmart Rungkut Surabaya', 'Transmart rungkut (Timur)', 'Transmart Rungkut'],
            'papaya' => ['Papaya Fresh Gallery Margorejo', 'Papaya Fresh Market Margorejo (Selatan)', 'Papaya Fresh Market Margorejo'],
        ];

        $legacyPath = database_path('seeders/data/store-products.json');
        $legacy = is_file($legacyPath)
            ? json_decode(file_get_contents($legacyPath), true, flags: JSON_THROW_ON_ERROR)
            : [];
        $legacySkus = collect($legacy)->flatten(1)->pluck('sku')->filter()->unique()->values()->all();

        DB::transaction(function () use ($catalog, $aliases, $legacySkus): void {
            foreach ($aliases as $key => $names) {
                $matches = Store::whereIn('name', $names)->get();
                if ($matches->count() > 1) {
                    throw new RuntimeException("Lebih dari satu toko cocok untuk {$key}. Rapikan nama toko sebelum impor.");
                }
                $store = $matches->first();
                if (! $store) {
                    throw new RuntimeException("Toko {$key} belum ditemukan. Sesuaikan nama pada aliases di StoreCatalogSeeder.");
                }
                if (empty($catalog[$key])) {
                    throw new RuntimeException("Katalog {$key} kosong.");
                }

                $nativeSkus = array_column($catalog[$key], 'sku');

                // Disable former cross-store copies only; do not delete records
                // or change unrelated products added by the administrator.
                if ($legacySkus !== []) {
                    $store->products()
                        ->whereIn('reference_sku', $legacySkus)
                        ->whereIn('reference_source', ['Super Indo', 'Hokky', 'Superindo'])
                        ->whereNotIn('reference_sku', $nativeSkus)
                        ->update(['is_available' => false]);
                }

                foreach ($catalog[$key] as $row) {
                    $attributes = [
                        'product_name' => $row['product_name'],
                        'brand' => $row['brand'],
                        'package' => $row['package'],
                        'subcategory' => $row['subcategory'],
                        'catalog_category' => $row['catalog_category'],
                        'reference_source' => 'Estimasi VELNUTRI',
                        'price' => $row['price'],
                        'category' => $row['category'],
                    ];
                    $product = $store->products()->firstOrNew(['reference_sku' => $row['sku']]);

                    // On the first import correct seed data; on later runs preserve
                    // administrator edits to price, availability, name and images.
                    if (! $product->exists || $product->reference_source !== 'Estimasi VELNUTRI') {
                        $product->fill($attributes + ['is_available' => true]);
                        $store->products()->save($product);
                    }
                }

                $this->command?->info("{$store->name}: ".count($catalog[$key]).' entri katalog independen.');
            }
        });
    }
}
