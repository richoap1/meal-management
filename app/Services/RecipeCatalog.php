<?php

namespace App\Services;

class RecipeCatalog
{
    public function recipes(): array
    {
        $data = json_decode(
            file_get_contents(resource_path('data/velnutri-recipes.json')),
            true, flags: JSON_THROW_ON_ERROR
        );

        return array_map(function (array $recipe): array {
            $recipe['image'] = $this->photo($recipe['photo_key']);
            return $recipe;
        }, $data['recipes']);
    }

    public function photo(string $key): string
    {
        $path = "images/recipes/{$key}.webp";
        if (! is_file(public_path($path))) {
            return asset('images/velnutri-mark.svg');
        }
        return asset($path);
    }

    // Illustration by dominant ingredient, not a photograph of the exact generated dish.
    public function imageFor(string $description): string
    {
        $name = mb_strtolower($description);

        $key = match (true) {
            preg_match('/oat|bubur havermut/u', $name) === 1 => 'oat-banana',
            preg_match('/spaghetti|spageti|pasta|makaroni|macaroni/u', $name) === 1 => 'pasta-beef',
            str_contains($name, 'udang') => 'shrimp-rice',
            str_contains($name, 'salmon') => 'salmon-rice',
            preg_match('/ikan|dori|saba|lele|nila|tuna|kembung|bandeng|tenggiri|tongkol/u', $name) === 1 => 'fish-rice',
            str_contains($name, 'tempe') => 'tempe-rice',
            str_contains($name, 'tahu') || str_contains($name, 'tofu') || str_contains($name, 'edamame') => 'tofu-sweet-potato',
            str_contains($name, 'nasi goreng') => 'egg-fried-rice',
            str_contains($name, 'telur') || str_contains($name, 'omelette') => 'omelette-potato',
            preg_match('/sapi|beef|sirloin|wagyu|tenderloin/u', $name) === 1 => 'beef-rice',
            preg_match('/sup|soup|soto/u', $name) === 1 => 'chicken-soup',
            default => 'chicken-rice',
        };

        return $this->photo($key);
    }

    // Optional method variation for the existing generated plan. Only use the
    // original selected ingredients; no surprise substitutions or purchases.
    public function stoveRecipe(string $type, array $ingredients): array
    {
        $byCategory = array_column($ingredients, 'name', 'category');
        $carb = $byCategory['Karbohidrat'] ?? 'karbohidrat';
        $protein = $byCategory['Protein'] ?? 'protein';
        $veg = $byCategory['Sayuran'] ?? 'sayuran';
        $prepare = "Siapkan {$carb}, {$protein}, dan {$veg} sesuai takaran bahan. Cuci sayuran di bawah air mengalir; pisahkan alat yang menyentuh protein mentah.";
        $carbStep = "Masak {$carb} sesuai petunjuk kemasan atau hingga matang. Apabila sudah matang, hangatkan bila diperlukan.";
        $proteinStep = "Masak {$protein} sampai matang merata; ikuti petunjuk keamanan dan pemasakan pada label.";

        // Variations keep the cooking methods compatible with a stove and pan.
        return match ($type) {
            'Breakfast' => [
                $prepare,
                $carbStep,
                $proteinStep,
                "Masak {$veg} dalam wajan dengan sedikit air hingga matang. Tata seluruh bahan dalam mangkuk sarapan.",
            ],
            'Lunch' => [
                $prepare,
                $carbStep,
                $proteinStep,
                "Masak {$veg} dalam wajan dengan sedikit air hingga matang. Campurkan dengan {$protein}, lalu sajikan bersama {$carb}.",
            ],
            default => [
                $prepare,
                $carbStep,
                $proteinStep,
                "Masak {$veg} terpisah hingga matang, kemudian sajikan {$protein}, {$veg}, dan {$carb} sebagai satu hidangan hangat.",
            ],
        };
    }
}
