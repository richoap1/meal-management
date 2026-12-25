<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ProductNutritionDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['id', 'reference_sku', 'product_name', 'package', 'nutrition_profile'] as $column) {
            if (! Schema::hasColumn('store_products', $column)) {
                throw new RuntimeException("Kolom store_products.{$column} belum ada. Jalankan migration dahulu.");
            }
        }

        $path = database_path('seeders/data/product-nutrition-reference.json');

        if (! is_file($path)) {
            throw new RuntimeException("File referensi gizi tidak ditemukan: {$path}");
        }

        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        if (! isset($data['products'], $data['profiles'], $data['nutrient_keys'], $data['version'])) {
            throw new RuntimeException('Struktur data referensi gizi tidak valid.');
        }

        $empty = array_fill_keys($data['nutrient_keys'], null);
        $counts = ['estimated' => 0, 'needs_label' => 0, 'preserved' => 0, 'unchanged' => 0, 'unmatched' => 0];
        $normalize = static fn ($value) => mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $value)));

        DB::table('store_products')->select('id')->chunkById(200, function ($ids) use ($data, $empty, $normalize, &$counts) {
            DB::transaction(function () use ($ids, $data, $empty, $normalize, &$counts) {
                $products = DB::table('store_products')
                    ->whereIn('id', $ids->pluck('id')->all())
                    ->lockForUpdate()
                    ->get(['id', 'reference_sku', 'product_name', 'package', 'nutrition_profile']);

                foreach ($products as $product) {
                    $entry = $data['products'][(string) $product->reference_sku] ?? null;
                    $matched = is_array($entry)
                        && $normalize($product->product_name) === $normalize($entry['name'])
                        && $normalize($product->package) === $normalize($entry['package']);

                    $raw = $product->nutrition_profile;
                    if (is_string($raw)) {
                        $existing = json_decode($raw, true);
                        if (json_last_error() !== JSON_ERROR_NONE || ($existing !== null && ! is_array($existing))) {
                            $counts['preserved']++;
                            continue;
                        }
                    } else {
                        $existing = $raw;
                    }

                    // Hanya perbarui data kosong, placeholder dari seeder ini,
                    // atau profil lama yang tepat sama dengan referensi otomatis lama.
                    $legacy = $matched ? ($entry['legacy_profile'] ?? null) : null;
                    $isLegacy = is_array($existing) && is_array($legacy) && $existing == $legacy;
                    $hasValue = false;
                    if (is_array($existing)) {
                        foreach ($data['nutrient_keys'] as $key) {
                            if (isset($existing[$key]) && is_numeric($existing[$key])) {
                                $hasValue = true;
                                break;
                            }
                        }
                    }
                    $emptyLegacy = is_array($existing)
                        && empty($existing['source'])
                        && empty($existing['status'])
                        && empty(array_diff(array_keys($existing), array_merge($data['nutrient_keys'], ['package_g', 'basis_g', 'source', 'status'])))
                        && ! array_filter(array_intersect_key($existing, $empty), static fn ($v) => $v !== null && (! is_numeric($v) || (float) $v !== 0.0));
                    $ownPlaceholder = is_array($existing)
                        && ($existing['status'] ?? null) === 'needs_label'
                        && ($existing['dataset_version'] ?? null) === $data['version']
                        && empty($existing['source']) && ! $hasValue;

                    if (! empty($existing) && ! $isLegacy && ! $ownPlaceholder && ! $emptyLegacy) {
                        $counts['preserved']++;
                        continue;
                    }

                    $profileId = $matched ? ($entry['profile_id'] ?? null) : null;

                    if ($profileId !== null) {
                        if (! isset($data['profiles'][$profileId])) {
                            throw new RuntimeException("Profil referensi {$profileId} tidak ditemukan.");
                        }

                        $profile = array_replace($empty, $data['profiles'][$profileId], [
                            'package_g' => $entry['package_g'],
                            'package_mass_note' => $entry['package_mass_note'],
                            'dataset_version' => $data['version'],
                        ]);

                        $status = 'estimated';
                    } else {
                        // Tidak ada padanan yang cukup andal: null, bukan 0.
                        if ($isLegacy) {
                            $counts['preserved']++;
                            continue;
                        }
                        $profile = array_replace($empty, [
                            'status' => 'needs_label',
                            'basis_g' => 100,
                            'package_g' => null,
                            'source' => null,
                            'reference_food' => null,
                            'reason' => $matched
                                ? 'Perlu label gizi atau komposisi resep produk yang sebenarnya.'
                                : 'SKU/nama/kemasan belum memiliki padanan katalog yang terverifikasi.',
                            'dataset_version' => $data['version'],
                        ]);

                        if (! $matched) {
                            $counts['unmatched']++;
                        }
                        $status = 'needs_label';
                    }

                    if (is_array($existing) && $existing == $profile) {
                        $counts['unchanged']++;
                        continue;
                    }

                    DB::table('store_products')->where('id', $product->id)->update([
                        'nutrition_profile' => json_encode($profile, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    ]);

                    $counts[$status]++;
                }
            });
        });

        $this->command?->info("Referensi gizi diisi: {$counts['estimated']}");
        $this->command?->info("Perlu label gizi: {$counts['needs_label']}");
        $this->command?->info("Profil lama/manual dipertahankan: {$counts['preserved']}");
        $this->command?->info("Tidak berubah: {$counts['unchanged']}");
        $this->command?->info("SKU/nama/kemasan tidak cocok: {$counts['unmatched']}");

        if (array_sum(array_intersect_key($counts, array_flip(['estimated', 'needs_label', 'preserved', 'unchanged']))) === 0) {
            $this->command?->warn('Tabel produk kosong. Masukkan katalog dahulu, lalu jalankan seeder ini kembali.');
        }
    }
}
