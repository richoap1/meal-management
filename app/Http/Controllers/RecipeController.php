<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Services\RecipeCatalog;
use RuntimeException;

class RecipeController extends Controller
{
    public function index(RecipeCatalog $gallery)
    {
        $recipes = collect($this->recipes())->map(fn (array $recipe) => [
            ...$recipe,
            'image' => $gallery->imageFor(implode(' ', array_merge([$recipe['title']], $recipe['ingredients']))),
            'image_is_illustration' => true,
        ]);
        $workbookRecipes = collect($this->workbookRecipes())->map(fn (array $recipe) => [
            ...$recipe,
            'type' => 'Main course',
            'image' => $gallery->imageFor($recipe['title']),
            'image_is_illustration' => true,
        ]);
        $newRecipes = collect($gallery->recipes())->map(fn (array $recipe) => [
            ...$recipe,
            'image_is_illustration' => true,
        ]);
        $databaseRecipes = Meal::where('is_available', true)
            ->where(function ($query) {
                $query->whereNull('seller_name')
                    ->orWhereRaw('TRIM(seller_name) = ?', ['']);
            })
            ->get()
            ->map(fn (Meal $meal) => [
            'title' => $meal->name,
            'type' => ucfirst($meal->type),
            'mode' => 'Non-diet',
            'calories' => $meal->calories,
            'carbs' => $meal->carbs,
            'image' => $meal->image_path ? asset('storage/'.$meal->image_path) : $gallery->imageFor($meal->name),
            'image_is_illustration' => ! $meal->image_path,
            'ingredients' => preg_split('/\r\n|\r|\n/', $meal->ingredients ?: '', -1, PREG_SPLIT_NO_EMPTY),
            'steps' => preg_split('/\r\n|\r|\n/', $meal->instructions ?: '', -1, PREG_SPLIT_NO_EMPTY),
            'equipment' => [],
            'source' => null,
        ]);

        return view('recipes.index', [
            'recipes' => $newRecipes->merge($recipes)->merge($workbookRecipes)->merge($databaseRecipes)->values()->all(),
        ]);
    }

    private function workbookRecipes(): array
    {
        $path = resource_path('data/workbook-recipes.json');
        if (! is_file($path)) {
            throw new RuntimeException('The bundled workbook recipe collection could not be found.');
        }

        return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    private function recipes(): array
    {
        $standardSteps = ['Siapkan dan cuci semua bahan.', 'Masak karbohidrat dan protein sampai matang.', 'Tambahkan sayuran, bumbui secukupnya, lalu sajikan.'];
        $lightSteps = ['Siapkan bahan sesuai takaran satu porsi.', 'Gunakan metode kukus atau panggang dengan sedikit minyak.', 'Sajikan hangat dan hindari saus tinggi gula.'];

        return [
            [
                'title' => 'Savory protein breakfast bowl',
                'type' => 'Breakfast',
                'mode' => 'Non-diet',
                'calories' => 550,
                'ingredients' => ['75 g beras atau kentang', '100 g protein pilihan', '100 g sayuran', 'Bawang putih dan lada secukupnya'],
                'steps' => $standardSteps,
            ],
            [
                'title' => 'Simple breakfast stir-fry',
                'type' => 'Breakfast',
                'mode' => 'Non-diet',
                'calories' => 520,
                'ingredients' => ['100 g pasta atau jagung', '100 g telur atau tahu', '100 g sayuran', '1 sdt minyak'],
                'steps' => $standardSteps,
            ],
            [
                'title' => 'Warm balanced breakfast plate',
                'type' => 'Breakfast',
                'mode' => 'Non-diet',
                'calories' => 560,
                'ingredients' => ['100 g karbohidrat', '100 g ayam atau ikan', '100 g sayuran', 'Bumbu pilihan'],
                'steps' => $standardSteps,
            ],
            [
                'title' => 'Healthy lunch rice bowl',
                'type' => 'Lunch',
                'mode' => 'Non-diet',
                'calories' => 600,
                'ingredients' => ['100 g nasi', '100 g ayam atau ikan', '100 g sayuran', 'Bawang putih, lada, dan kecap secukupnya'],
                'steps' => $standardSteps,
            ],
            [
                'title' => 'Colorful lunch plate',
                'type' => 'Lunch',
                'mode' => 'Non-diet',
                'calories' => 580,
                'ingredients' => ['100 g kentang', '100 g protein pilihan', '150 g sayuran warna-warni', 'Jeruk nipis secukupnya'],
                'steps' => $standardSteps,
            ],
            [
                'title' => 'Quick balanced lunch',
                'type' => 'Lunch',
                'mode' => 'Non-diet',
                'calories' => 620,
                'ingredients' => ['100 g pasta', '100 g protein pilihan', '100 g sayuran', '1 sdt minyak'],
                'steps' => $standardSteps,
            ],
            [
                'title' => 'Light dinner bowl',
                'type' => 'Dinner',
                'mode' => 'Non-diet',
                'calories' => 500,
                'ingredients' => ['75 g karbohidrat', '100 g protein', '150 g sayuran', 'Bumbu ringan'],
                'steps' => $standardSteps,
            ],
            [
                'title' => 'Low-calorie veggie omelette',
                'type' => 'Breakfast',
                'mode' => 'Diet',
                'calories' => 385,
                'ingredients' => ['2 butir telur', '150 g sayuran', '50 g ubi atau oat', 'Lada dan herbs'],
                'steps' => $lightSteps,
            ],
            [
                'title' => 'Light protein breakfast bowl',
                'type' => 'Breakfast',
                'mode' => 'Diet',
                'calories' => 360,
                'ingredients' => ['50 g oat', '100 g tahu atau telur', '100 g sayuran', 'Bumbu tanpa gula'],
                'steps' => $lightSteps,
            ],
            [
                'title' => 'Lean protein salad bowl',
                'type' => 'Lunch',
                'mode' => 'Diet',
                'calories' => 420,
                'ingredients' => ['100 g ayam atau ikan panggang', '200 g sayuran segar', '50 g jagung', 'Perasan jeruk nipis'],
                'steps' => $lightSteps,
            ],
            [
                'title' => 'Low-calorie power plate',
                'type' => 'Lunch',
                'mode' => 'Diet',
                'calories' => 440,
                'ingredients' => ['75 g ubi', '100 g protein tanpa lemak', '200 g sayuran', 'Lada dan herbs'],
                'steps' => $lightSteps,
            ],
            [
                'title' => 'Light protein dinner bowl',
                'type' => 'Dinner',
                'mode' => 'Diet',
                'calories' => 390,
                'ingredients' => ['50 g beras atau quinoa', '100 g ikan atau tahu', '200 g sayuran', 'Bumbu rendah garam'],
                'steps' => $lightSteps,
            ],
            [
                'title' => 'Low-carb veggie dinner',
                'type' => 'Dinner',
                'mode' => 'Diet',
                'calories' => 350,
                'ingredients' => ['100 g protein', '250 g sayuran', '50 g karbohidrat', 'Bawang putih dan lada'],
                'steps' => $lightSteps,
            ],
            [
                'title' => 'Lean one-pan supper',
                'type' => 'Dinner',
                'mode' => 'Diet',
                'calories' => 410,
                'ingredients' => ['100 g ayam atau tahu', '200 g sayuran', '50 g ubi', '1 sdt minyak'],
                'steps' => $lightSteps,
            ],
        ];
    }
}
