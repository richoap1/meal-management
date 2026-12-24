<?php

namespace App\Services;

/**
 * Perhitungan estimasi gizi dari gram bahan yang dibeli.
 * Tidak menetapkan target kesehatan: target harus sudah lolos NutritionGoalService.
 */
class MealNutritionMatcher
{
    public function validProfile(?array $p): bool
    {
        if (!$p || !is_string($p['source'] ?? null) || trim($p['source']) === '') {
            return false;
        }
        foreach (['kcal', 'carbs', 'protein', 'fat', 'package_g'] as $key) {
            if (!isset($p[$key]) || !is_numeric($p[$key]) || !is_finite((float) $p[$key])
                || (float) $p[$key] < 0) {
                return false;
            }
        }

        return $p['kcal'] > 0 && $p['kcal'] <= 1000 && $p['package_g'] > 0
            && $p['carbs'] <= 100 && $p['protein'] <= 100 && $p['fat'] <= 100
            && $p['carbs'] + $p['protein'] + $p['fat'] <= 105;
    }

    public function fit(array $items, array $target, array $remainingGrams): ?array
    {
        $goal = [];
        foreach (['calories', 'carbs', 'protein', 'fat'] as $key) {
            if (!isset($target[$key]) || !is_numeric($target[$key])
                || !is_finite((float) $target[$key]) || $target[$key] <= 0) {
                return null;
            }
            $goal[$key] = (float) $target[$key] / 3;
        }

        $profiles = [];
        $stock = [];
        foreach (['Karbohidrat', 'Protein', 'Sayuran'] as $category) {
            $item = $items[$category] ?? [];
            $p = $item['nutrition_profile'] ?? null;
            if (!$this->validProfile($p)) {
                return null;
            }
            $profiles[$category] = $p;
            $stock[$category] = max(0, (int) floor($remainingGrams[$item['product_id']] ?? 0));
        }

        // Lemak opsional hanya dihitung bila minyak memang masuk daftar belanja.
        $oil = $items['Lemak'] ?? null;
        $oilProfile = $oil['nutrition_profile'] ?? null;
        $oilStock = $this->validProfile($oilProfile)
            && ($oilProfile['ingredient_kind'] ?? null) === 'oil'
            && (float) $oilProfile['fat'] >= 90
            ? max(0, (int) floor($remainingGrams[$oil['product_id']] ?? 0))
            : 0;
        $maxOil = min(20, $oilStock);
        if ($oil && str_contains(mb_strtolower($oil['name'] ?? ''), 'wijen')) {
            $maxOil = min(8, $maxOil);
        }

        $c = $profiles['Karbohidrat'];
        $p = $profiles['Protein'];
        $v = $profiles['Sayuran'];
        if ((float) $c['carbs'] <= 0) {
            return null;
        }
        // Beras/pasta ditimbang kering, umbi ditimbang mentah.
        $maxCarb = min($stock['Karbohidrat'], (float) $c['carbs'] >= 45 ? 150 : 300);
        $maxProtein = min($stock['Protein'], 250);
        $maxVeg = min($stock['Sayuran'], 200);

        if ($maxCarb < 30 || $maxProtein < 60 || $maxVeg < 75) {
            return null;
        }

        $pWeights = array_unique(array_merge(range(60, $maxProtein, 10), [$maxProtein]));
        $vWeights = array_values(array_unique(array_filter([75, 100, 125, 150, 175, 200, $maxVeg],
            fn ($g) => $g <= $maxVeg)));
        $best = null;
        $bestScore = INF;

        foreach ($vWeights as $vg) {
            foreach ($pWeights as $pg) {
                $fixedCarb = ($p['carbs'] * $pg + $v['carbs'] * $vg) / 100;
                // Coba beberapa kandidat gram, bukan hanya tepat pada target karbohidrat.
                $carbWeights = [];
                foreach ([0.85, 0.92, 1.0, 1.06, 1.12, 1.15] as $factor) {
                    $g = (int) round(($goal['carbs'] * $factor - $fixedCarb) * 100 / $c['carbs']);
                    $carbWeights[] = min($maxCarb, max(30, $g));
                }
                foreach (array_unique($carbWeights) as $cg) {
                    $grams = ['Karbohidrat' => $cg, 'Protein' => $pg, 'Sayuran' => $vg];
                    $sum = $this->sum($profiles, $grams);
                    if (!$this->within($sum['carbs'], $goal['carbs'], .15)
                        || !$this->within($sum['protein'], $goal['protein'], .25)) {
                        continue;
                    }

                    $oilWeights = [0];
                    if ($maxOil > 0) {
                        $fatPerGram = $oilProfile['fat'] / 100;
                        $kcalPerGram = $oilProfile['kcal'] / 100;
                        $oilWeights[] = min($maxOil, max(0, (int) ceil(($goal['calories'] - $sum['calories']) / $kcalPerGram)));
                        $oilWeights[] = min($maxOil, max(0, (int) round(($goal['fat'] - $sum['fat']) / $fatPerGram)));
                        $oilWeights[] = $maxOil;
                    }

                    foreach (array_unique($oilWeights) as $og) {
                        $result = $sum;
                        $used = $grams;
                        if ($og > 0) {
                            foreach (['calories' => 'kcal', 'carbs' => 'carbs', 'protein' => 'protein', 'fat' => 'fat'] as $key => $field) {
                                $result[$key] += $oilProfile[$field] * $og / 100;
                            }
                            $used['Lemak'] = $og;
                        }

                        // Jangan menyatakan plan memenuhi kebutuhan bila energinya di bawah target.
                        if ($result['calories'] < $goal['calories']
                            || $result['calories'] > $goal['calories'] * 1.06
                            || !$this->within($result['carbs'], $goal['carbs'], .15)
                            || !$this->within($result['protein'], $goal['protein'], .25)
                            || !$this->within($result['fat'], $goal['fat'], .25)) {
                            continue;
                        }

                        $score = 0.0;
                        foreach ($goal as $key => $value) {
                            $score += abs($result[$key] - $value) / $value;
                        }
                        if ($score < $bestScore) {
                            $bestScore = $score;
                            $best = [
                                'grams' => $used,
                                'calories' => (int) round($result['calories']),
                                // Kalender lama menerima integer untuk karbohidrat.
                                'carbs' => (int) round($result['carbs']),
                                'protein' => round($result['protein'], 1),
                                'fat' => round($result['fat'], 1),
                            ];
                        }
                    }
                }
            }
        }
        return $best;
    }

    private function sum(array $profiles, array $grams): array
    {
        $result = ['calories' => 0.0, 'carbs' => 0.0, 'protein' => 0.0, 'fat' => 0.0];
        foreach ($grams as $category => $g) {
            $p = $profiles[$category];
            foreach (['calories' => 'kcal', 'carbs' => 'carbs', 'protein' => 'protein', 'fat' => 'fat'] as $key => $field) {
                $result[$key] += $p[$field] * $g / 100;
            }
        }
        return $result;
    }

    private function within(float $actual, float $target, float $tolerance): bool
    {
        return $actual >= $target * (1 - $tolerance)
            && $actual <= $target * (1 + $tolerance);
    }
}
