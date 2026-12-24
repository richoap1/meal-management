<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class NutritionGoalService
{
    public function calculate(array $data): array
    {
        $goal = $data['nutrition_goal'] ?? 'maintenance';

        $weight = (float) $data['weight'];
        $height = (float) $data['height'];
        $age = (float) $data['age'];
        $sex = $data['sex'];
        $sport = $data['sport'];

        $bmi = $weight / (($height / 100) ** 2);

        $eligible =
            $age >= 20 &&
            $age <= 64 &&
            $bmi >= 18.5 &&
            $bmi < 35 &&
            !empty($data['nutrition_confirmed']);

        if (!$eligible) {
            if ($goal !== 'maintenance') {
                throw ValidationException::withMessages([
                    'nutrition_goal' =>
                        'Program perubahan berat badan otomatis tidak tersedia untuk profil ini. Konsultasikan kebutuhan Anda dengan ahli gizi.',
                ]);
            }

            return [
                'goal' => 'maintenance',
                'mode' => 'balanced',
                'bmr' => null,
                'maintenance_calories' => null,
                'calories' => null,
                'carbs' => null,
                'protein' => null,
                'fat' => null,
                'activity_factor' => null,
                'message' =>
                    'Menu seimbang tanpa target perubahan berat badan otomatis.',
            ];
        }

        if (
            $goal === 'diet' &&
            $bmi < 25
        ) {
            throw ValidationException::withMessages([
                'nutrition_goal' =>
                    'Target penurunan berat otomatis memerlukan penilaian ahli gizi untuk profil ini.',
            ]);
        }

        if (
            $goal === 'bulking' &&
            $bmi >= 30
        ) {
            throw ValidationException::withMessages([
                'nutrition_goal' =>
                    'Program kenaikan berat badan memerlukan penilaian ahli gizi untuk profil ini.',
            ]);
        }

        if (
            $goal !== 'maintenance' &&
            empty($data['goal_reviewed'])
        ) {
            throw ValidationException::withMessages([
                'goal_reviewed' =>
                    'Pastikan tujuan perubahan berat badan telah dikonsultasikan dengan ahli gizi.',
            ]);
        }

        // Mifflin-St Jeor
        $bmr = (10 * $weight)
            + (6.25 * $height)
            - (5 * $age)
            + ($sex === 'male' ? 5 : -161);

        // Estimasi aktivitas harian
        $activityFactor = match (
            $data['activity_level'] ?? 'moderate'
        ) {
            'sedentary' => 1.2,
            'light' => 1.375,
            'moderate' => 1.55,
            'active' => 1.725,
            default => 1.55,
        };

        $maintenance = (int) round(
            $bmr * $activityFactor
        );

        // Batas konservatif khusus prototipe aplikasi.
        // Bukan batas kebutuhan kalori universal.
        if ($maintenance < 1500 || $maintenance > 4000) {
            throw ValidationException::withMessages([
                'nutrition_goal' =>
                    'Kebutuhan energi berada di luar cakupan estimasi otomatis. Gunakan penilaian ahli gizi.',
            ]);
        }

        $adjustment = match ($goal) {
            'diet' => -min(200, $maintenance * 0.08),
            'bulking' => min(250, $maintenance * 0.08),
            default => 0,
        };

        $dailyCalories = (int) round(
            $maintenance + $adjustment
        );

        if (
            $goal === 'diet' &&
            $dailyCalories < max(1800, $bmr)
        ) {
            throw ValidationException::withMessages([
                'nutrition_goal' =>
                    'Target defisit tidak dapat dihitung secara otomatis untuk profil ini.',
            ]);
        }

        // Distribusi makronutrien berdasarkan olahraga.
        [$carbRatio, $proteinRatio] = match ($sport) {
            'binaraga' => [0.50, 0.25],
            'cycling' => [0.60, 0.15],
            'runner' => [0.55, 0.20],
            default => [0.50, 0.20],
        };

        $fatRatio = 1 - $carbRatio - $proteinRatio;

        return [
            'goal' => $goal,

            'mode' => match ($goal) {
                'diet' => 'weight_management',
                'bulking' => 'balanced_weight_support',
                default => 'balanced',
            },

            'bmr' => (int) round($bmr),

            'maintenance_calories' => $maintenance,

            'calories' => $dailyCalories,

            'carbs' => (int) round(
                ($dailyCalories * $carbRatio) / 4
            ),

            'protein' => (int) round(
                ($dailyCalories * $proteinRatio) / 4
            ),

            'fat' => (int) round(
                ($dailyCalories * $fatRatio) / 9
            ),

            'activity_factor' => $activityFactor,

            'message' =>
                'Target merupakan estimasi awal, bukan rekomendasi medis individual.',
        ];
    }
}