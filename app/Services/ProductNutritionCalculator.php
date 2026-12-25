<?php

namespace App\Services;

use InvalidArgumentException;

class ProductNutritionCalculator
{
    public const NUTRIENTS = [
        'kcal', 'protein', 'fat', 'carbs',
        'fiber_g', 'sugars_g', 'sodium_mg',
        'calcium_mg', 'iron_mg', 'potassium_mg', 'magnesium_mg',
        'phosphorus_mg', 'zinc_mg', 'vitamin_c_mg', 'vitamin_a_ug',
        'vitamin_d_ug', 'vitamin_e_mg', 'vitamin_b12_ug', 'folate_ug',
        'vitamin_b1_mg', 'vitamin_b2_mg', 'niacin_mg', 'vitamin_b6_mg',
        'saturated_fat_g', 'trans_fat_g', 'cholesterol_mg',
        'selenium_ug', 'vitamin_k_ug', 'water_g',
    ];

    /**
     * Tiap bahan: ['product_id' => 1, 'grams' => 150, 'profile' => $product->nutrition_profile].
     * grams = berat bagian yang dapat dimakan, sesuai keadaan pada referensi.
     * Nilai total null jika satu atau lebih bahan tidak memiliki nilai nutrien.
     */
    public function totals(array $ingredients): array
    {
        $sum = array_fill_keys(self::NUTRIENTS, 0.0);
        $missing = array_fill_keys(self::NUTRIENTS, 0);
        $count = 0;
        $estimated = false;

        foreach ($ingredients as $ingredient) {
            $grams = $ingredient['grams'] ?? null;
            if (! is_numeric($grams) || ! is_finite((float) $grams) || (float) $grams < 0) {
                throw new InvalidArgumentException('Berat bahan harus berupa gram yang valid.');
            }
            $grams = (float) $grams;
            if ($grams === 0.0) {
                continue;
            }

            $count++;
            $p = $ingredient['profile'] ?? null;
            if (is_string($p)) {
                $p = json_decode($p, true);
            }
            $valid = is_array($p)
                && ! empty($p['source'])
                && ($p['status'] ?? null) !== 'needs_label'
                && is_numeric($p['basis_g'] ?? 100)
                && (float) ($p['basis_g'] ?? 100) === 100.0;

            if ($valid && ($p['status'] ?? null) !== 'verified_label') {
                $estimated = true;
            }

            foreach (self::NUTRIENTS as $key) {
                $v = $valid ? ($p[$key] ?? null) : null;
                if (! is_numeric($v) || ! is_finite((float) $v) || (float) $v < 0) {
                    $missing[$key]++;
                    continue;
                }
                $sum[$key] += (float) $v * ($grams / 100);
            }
        }

        $totals = [];
        foreach (self::NUTRIENTS as $key) {
            $sum[$key] = round($sum[$key], 3);
            $totals[$key] = $count > 0 && $missing[$key] === 0 ? $sum[$key] : null;
        }

        return [
            'totals' => $totals,
            'known_subtotals' => $sum,
            'missing_ingredient_counts' => $missing,
            'ingredient_count' => $count,
            'complete_macros' => $totals['kcal'] !== null && $totals['carbs'] !== null
                && $totals['protein'] !== null && $totals['fat'] !== null,
            'contains_estimates' => $estimated,
        ];
    }
}
