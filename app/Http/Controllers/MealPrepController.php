<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Services\BodyMassIndexAssessment;
use App\Services\MealNutritionMatcher;
use App\Services\NutritionGoalService;
use App\Services\PlannerProductCategory;
use App\Services\ProductIcon;
use App\Services\RecipeCatalog;
use App\Services\StoreDistance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MealPrepController extends Controller
{
    public function index()
    {
        return view('planner');
    }

    public function getEvents()
    {
        $events = auth()->user()->scheduledMeals()->get()->map(fn ($meal) => [
            'id' => $meal->pivot->id,
            'meal_id' => $meal->id,
            'title' => $meal->name,
            'start' => $meal->pivot->scheduled_date,
            'allDay' => true,
            'extendedProps' => ['calories' => $meal->calories, 'color' => $meal->color ?? 'blue'],
        ]);

        return response()->json($events);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['meal_id' => 'required|integer', 'date' => 'required|date']);
        auth()->user()->scheduledMeals()->attach($data['meal_id'], ['scheduled_date' => $data['date']]);

        return response()->json(['status' => 'success']);
    }

    public function generatePlan(
        Request $request,
        BodyMassIndexAssessment $bmiAssessment,
        PlannerProductCategory $productCategory
    ) {
        abort_unless($request->user(), 401);

        $isSubscribed = (bool) $request->user()->is_subscribed;

        $data = $request->validate([
            'store_id' => 'required|exists:stores,id',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'budget' => 'required|numeric|min:25000|max:1000000',
            'sport' => 'required|in:binaraga,cycling,runner,normal',
            'weight' => 'required|numeric|min:20|max:300',
            'age' => 'required|numeric|min:13|max:100',
            'height' => 'required|numeric|min:100|max:230',
            'sex' => 'required|in:male,female',
            'muscle_groups' => 'exclude_unless:sport,binaraga|required|array|min:1',
            'muscle_groups.*' => 'in:Dada,Bahu,Lengan,Perut,Punggung,Glutes,Kaki',
            'equipment' => 'required|array|min:1',
            'equipment.*' => 'in:kompor,rice_cooker,oven,air_fryer,steamer,blender,knife,measuring_tools,food_storage',
            'excluded_foods' => 'nullable|string|max:1000',
            'start_date' => 'required|date',
            'end_date' => $isSubscribed ? 'required|date|after_or_equal:start_date' : 'exclude',
            'nutrition_goal' => 'required|in:diet,maintenance,bulking',
            'activity_level' => 'required|in:sedentary,light,moderate,active',
            'nutrition_confirmed' => 'required|boolean',
            'goal_reviewed' => 'required|boolean',
        ]);

        // Jarak dan status membership diperiksa di server.
        $store = Store::findOrFail($data['store_id']);

        if (!is_numeric($store->latitude)
            || !is_numeric($store->longitude)
            || abs((float) $store->latitude) > 90
            || abs((float) $store->longitude) > 180) {
            throw ValidationException::withMessages([
                'store_id' => 'Koordinat toko tidak valid.',
            ]);
        }

        $distance = StoreDistance::kilometers(
            (float) $data['latitude'],
            (float) $data['longitude'],
            (float) $store->latitude,
            (float) $store->longitude
        );

        if ($distance > StoreDistance::MAX_KM) {
            throw ValidationException::withMessages([
                'store_id' => 'Toko berada di luar radius maksimal 40 km.',
            ]);
        }

        if (!array_intersect($data['equipment'], [
            'kompor', 'rice_cooker', 'oven', 'air_fryer', 'steamer',
        ])) {
            throw ValidationException::withMessages([
                'equipment' => 'Pilih minimal satu alat masak utama.',
            ]);
        }

        $startDate = Carbon::parse($data['start_date'])->startOfDay();

        $endDate = $isSubscribed
            ? Carbon::parse($data['end_date'])->startOfDay()
            : $startDate->copy();

        $days = $isSubscribed ? $startDate->diff($endDate)->days + 1 : 1;

        if ($isSubscribed && $days > 7) {
            throw ValidationException::withMessages([
                'end_date' => 'Meal plan membership maksimal 7 hari.',
            ]);
        }

        $bmi = $bmiAssessment->assess(
            (float) $data['weight'],
            (float) $data['age'],
            (float) $data['height'],
            $data['sex'],
            $data['sport']
        );

        // Semua target berasal dari service, bukan dari nilai tetap kategori.
        try {
            $nutritionTarget = app(NutritionGoalService::class)
                ->calculate($data);
        } catch (ValidationException $e) {
            $reviewMessage = 'Program kenaikan berat badan memerlukan penilaian ahli gizi untuk profil ini.';

            $messages = collect($e->errors())
                ->flatten()
                ->unique()
                ->values()
                ->all();

            if (
                $data['nutrition_goal'] !== 'bulking' ||
                $messages !== [$reviewMessage]
            ) {
                throw $e;
            }

            $nutritionTarget = [
                'goal' => $data['nutrition_goal'],
                'mode' => 'balanced',
                'maintenance_calories' => null,
                'calories' => null,
                'carbs' => null,
                'protein' => null,
                'fat' => null,
                'activity_factor' => null,
                'status' => 'review_required',
                'message' => 'Target bulking memerlukan penilaian ahli gizi. '
                    . 'Menu berikut merupakan inspirasi masakan, '
                    . 'bukan program kenaikan berat badan personal.',
            ];
        }
        $matcher = app(MealNutritionMatcher::class);

        $maintenanceCalories = $nutritionTarget['maintenance_calories'];
        $dailyCalories = $nutritionTarget['calories'];
        $maxCarbs = $nutritionTarget['carbs'];
        $proteinTarget = $nutritionTarget['protein'];
        $fatTarget = $nutritionTarget['fat'];
        $activityFactor = $nutritionTarget['activity_factor'];

        // Mode resep mengikuti tujuan pengguna, bukan diet otomatis dari BMI.
        $bmi['nutrition_mode'] = $nutritionTarget['mode'];
        $bmi['automatic_diet'] = false;

        $excludedTerms = $this->excludedFoodTerms($data['excluded_foods'] ?? '');
        $budget = (float) $data['budget'];
        $categories = ['Karbohidrat', 'Protein', 'Sayuran'];

        $availableProducts = StoreProduct::query()
            ->where('store_id', $store->id)
            ->where('is_available', true)
            ->whereIn('category', $categories)
            ->where('price', '<=', $budget)
            ->get()
            ->reject(fn (StoreProduct $product) => $this->isExcludedFood($product, $excludedTerms));

        $itemsByCategory = collect($categories)->mapWithKeys(fn (string $category) => [
            $category => $availableProducts
                ->filter(fn (StoreProduct $product) => $product->category === $category)
                ->filter(fn (StoreProduct $product) => $category !== 'Karbohidrat'
                    || $this->canCookCarbohydrate($product, $data['equipment']))
                ->sortBy('price')
                ->values(),
        ]);

        $buyTarget = min(6, max(3, (int) floor($budget / 50000)));

        // Jika seluruh kategori memiliki profil gizi dan dapat dibeli dalam
        // anggaran, prioritaskan produk tersebut. Jika tidak, tetap tampilkan
        // pilihan belanja biasa sebagai inspirasi, tanpa menyatakan target tercapai.
        $preferNutritionData = false;
        if ($dailyCalories !== null) {
            $verifiedFirst = $itemsByCategory->map(fn ($items) => $items->first(
                fn (StoreProduct $product) =>
                    $matcher->validProfile($this->productNutritionProfile($product))
            ));
            $preferNutritionData = $verifiedFirst->every(fn ($product) => $product !== null)
                && $verifiedFirst->sum(fn ($product) => (float) ($product->price ?? 0)) <= $budget;
        }

        if ($preferNutritionData) {
            $itemsByCategory = $itemsByCategory->map(fn ($items) => $items->sort(
                function (StoreProduct $a, StoreProduct $b) use ($matcher): int {
                    $aReady = $matcher->validProfile($this->productNutritionProfile($a));
                    $bReady = $matcher->validProfile($this->productNutritionProfile($b));

                    return $aReady === $bReady
                        ? $a->price <=> $b->price
                        : ($aReady ? -1 : 1);
                }
            )->values());
        }

        // Jika tersedia, masukkan satu minyak masak yang data gizinya lengkap.
        // Ini membuat komposisi gizi lebih mungkin tercapai tanpa mengarang kalori.
        $oilProducts = collect();
        if ($preferNutritionData && array_intersect($data['equipment'], ['kompor', 'oven', 'air_fryer'])) {
            $oilProducts = StoreProduct::query()
                ->where('store_id', $store->id)
                ->where('is_available', true)
                ->where('price', '<=', $budget)
                ->get()
                ->filter(function (StoreProduct $product) use ($matcher, $excludedTerms): bool {
                    $profile = $this->productNutritionProfile($product);
                    return !$this->isExcludedFood($product, $excludedTerms)
                        && $matcher->validProfile($profile)
                        && ($profile['ingredient_kind'] ?? null) === 'oil';
                })
                ->sort(function (StoreProduct $a, StoreProduct $b): int {
                    $aSesame = str_contains(mb_strtolower($a->product_name), 'wijen');
                    $bSesame = str_contains(mb_strtolower($b->product_name), 'wijen');
                    return $aSesame === $bSesame ? $a->price <=> $b->price : $aSesame <=> $bSesame;
                })
                ->values();
        }

        // Prioritaskan beras/pasta/karbohidrat kering apabila satu paket
        // bersama protein dan sayuran termurah masih masuk anggaran.
        if ($preferNutritionData) {
            $minOther = (float) $itemsByCategory['Protein']->first()->price
                + (float) $itemsByCategory['Sayuran']->first()->price;
            $denseCarb = $itemsByCategory['Karbohidrat']->first(function (StoreProduct $product) use ($matcher, $budget, $minOther): bool {
                $profile = $this->productNutritionProfile($product);
                return $matcher->validProfile($profile) && $profile['carbs'] >= 45
                    && $profile['package_g'] >= 400
                    && (float) $product->price + $minOther <= $budget;
            });
            if ($denseCarb) {
                $itemsByCategory['Karbohidrat'] = collect([$denseCarb])
                    ->concat($itemsByCategory['Karbohidrat']->reject(fn ($p) => $p->id === $denseCarb->id))
                    ->values();
            }
        }

        // Pilih kemasan sayur yang cukup untuk beberapa resep apabila
        // tersedia dan masih menyisakan dana untuk sumber karbohidrat/protein.
        if ($preferNutritionData) {
            $minOther = (float) $itemsByCategory['Karbohidrat']->first()->price
                + (float) $itemsByCategory['Protein']->first()->price;
            $largeVeg = $itemsByCategory['Sayuran']->first(function (StoreProduct $product) use ($matcher, $budget, $minOther): bool {
                $profile = $this->productNutritionProfile($product);
                return $matcher->validProfile($profile) && $profile['package_g'] >= 225
                    && (float) $product->price + $minOther <= $budget;
            });
            if ($largeVeg) {
                $itemsByCategory['Sayuran'] = collect([$largeVeg])
                    ->concat($itemsByCategory['Sayuran']->reject(fn ($p) => $p->id === $largeVeg->id))
                    ->values();
            }
        }

        $mealPlan = [];
        $dailyShoppingLists = [];
        $dailyNutrition = [];
        $dailyPlan = [];
        $usedRecipeCombinations = [];
        $mealTypes = ['Breakfast', 'Lunch', 'Dinner'];

        $totalCost = 0.0;
        $totalCalories = 0;
        $totalCarbs = 0.0;
        $totalProtein = 0.0;
        $totalFat = 0.0;
        $allDaysMatched = $dailyCalories !== null;

        for ($day = 1; $day <= $days; $day++) {
            $planDate = $startDate->copy()->addDays($day - 1);
            $dateLabel = $planDate->format('D, d M Y');
            $dateKey = $planDate->toDateString();

            $inventory = array_fill_keys($categories, []);
            $inventory['Lemak'] = [];
            $dayTotalCost = 0.0;
            $selectedProductIds = [];
            $selectedFlourCarbohydrate = false;

            $addProduct = function (StoreProduct $product, string $category) use (
                &$inventory,
                &$dayTotalCost,
                &$selectedProductIds,
                &$selectedFlourCarbohydrate
            ): void {
                foreach ($inventory[$category] as &$existingItem) {
                    if ($existingItem['product_id'] === $product->id) {
                        $existingItem['purchased_packages']++;
                        $dayTotalCost += (float) $product->price;
                        unset($existingItem);
                        return;
                    }
                }
                unset($existingItem);

                $inventory[$category][] = [
                    'name' => $product->product_name,
                    'brand' => $product->brand,
                    'package' => $product->package ?: $this->packageLabel(
                        $category,
                        $product->product_name
                    ),
                    'price' => (float) $product->price,
                    'purchased_packages' => 1,
                    'image_url' => $product->image_path
                        ? Storage::disk('public')->url($product->image_path)
                        : null,
                    'icon' => ProductIcon::for(
                        $product->product_name,
                        $product->category,
                        $product->subcategory
                    ),
                    'product_id' => $product->id,
                    'nutrition_profile' => $this->productNutritionProfile($product),
                ];

                $dayTotalCost += (float) $product->price;
                $selectedProductIds[] = $product->id;

                if ($category === 'Karbohidrat' && $this->isFlourCarbohydrate($product)) {
                    $selectedFlourCarbohydrate = true;
                }
            };

            // Beli satu paket pada setiap kategori terlebih dahulu.
            foreach ($itemsByCategory as $category => $items) {
                $firstItem = $items->first();
                if ($firstItem && $dayTotalCost + (float) $firstItem->price <= $budget) {
                    $addProduct($firstItem, $category);
                }
            }

            // Sebelum membeli minyak atau variasi, sediakan kemasan protein
            // tambahan bila stok satu bungkus belum cukup. Ini hanya heuristik
            // belanja; matcher tetap wajib memverifikasi gram dan total gizi.
            if ($preferNutritionData && $inventory['Protein']) {
                $firstProfile = $inventory['Protein'][0]['nutrition_profile'];
                $proteinInPack = $firstProfile['protein'] * $firstProfile['package_g'] / 100;
                if ($proteinTarget !== null && $proteinInPack < $proteinTarget * 0.70) {
                    $extraProtein = $itemsByCategory['Protein']
                        ->filter(function (StoreProduct $product) use ($matcher, $dayTotalCost, $budget): bool {
                            return $matcher->validProfile($this->productNutritionProfile($product))
                                && (float) $product->price > 0
                                && $dayTotalCost + (float) $product->price <= $budget;
                        })
                        ->sortBy(function (StoreProduct $product): float {
                            $p = $this->productNutritionProfile($product);
                            $gramsProtein = $p['protein'] * $p['package_g'] / 100;
                            return $gramsProtein > 0 ? (float) $product->price / $gramsProtein : INF;
                        })->first();
                    if ($extraProtein) {
                        $addProduct($extraProtein, 'Protein');
                    }
                }
            }

            $oilProduct = $oilProducts->first();
            if ($oilProduct && $inventory['Karbohidrat'] && $inventory['Protein'] && $inventory['Sayuran']
                && $dayTotalCost + (float) $oilProduct->price <= $budget) {
                $addProduct($oilProduct, 'Lemak');
            }

            // Tambah variasi bahan selama masih dalam anggaran.
            do {
                $addedProduct = false;

                // Protein dan sayur diperlukan untuk setiap waktu makan;
                // jangan habiskan sisa anggaran pada karbohidrat tambahan dahulu.
                $extraCategories = $preferNutritionData
                    ? ['Protein', 'Sayuran', 'Karbohidrat']
                    : $categories;
                foreach ($extraCategories as $category) {
                    $items = $itemsByCategory[$category];
                    if (count($inventory[$category]) >= $buyTarget || $items->isEmpty()) {
                        continue;
                    }

                    $rotationOffset = ($day - 1) % $items->count();
                    $rotatedItems = $items->slice($rotationOffset)
                        ->concat($items->take($rotationOffset));

                    if ($preferNutritionData) {
                        // Sort stabil pada PHP 8: rotasi tetap berlaku di kelompok
                        // yang sama, dengan profil gizi lengkap diprioritaskan.
                        $rotatedItems = $rotatedItems->sortByDesc(
                            fn (StoreProduct $product) =>
                                (int) $matcher->validProfile($this->productNutritionProfile($product))
                        )->values();
                    }

                    $hasFlour = $category === 'Karbohidrat' && $selectedFlourCarbohydrate;

                    $nextItem = $rotatedItems->first(fn (StoreProduct $product) =>
                        !in_array($product->id, $selectedProductIds, true)
                        && !($hasFlour && $this->isFlourCarbohydrate($product))
                        && $dayTotalCost + (float) $product->price <= $budget
                    );

                    if ($nextItem) {
                        $addProduct($nextItem, $category);
                        $addedProduct = true;
                    }
                }
            } while ($addedProduct);

            // Porsi semua waktu makan pada hari yang sama tidak dapat
            // melebihi jumlah gram dari semua kemasan yang dibeli.
            $remainingGrams = [];
            foreach ($inventory as $items) {
                foreach ($items as $item) {
                    if ($matcher->validProfile($item['nutrition_profile'])) {
                        $remainingGrams[$item['product_id']] =
                            (float) $item['nutrition_profile']['package_g']
                            * (int) ($item['purchased_packages'] ?? 1);
                    }
                }
            }

            $missingCategories = collect($inventory)
                ->only($categories)
                ->filter(fn (array $items) => $items === [])
                ->keys();

            $dayMeals = [];
            $dayCalories = 0;
            $dayCarbs = 0.0;
            $dayProtein = 0.0;
            $dayFat = 0.0;
            $dayComplete = $dailyCalories !== null;
            $oilUsed = false;

            $shuffledInventory = [];
            foreach ($inventory as $category => $items) {
                $shuffledInventory[$category] = collect($items)->shuffle()->values()->all();
            }

            // Hindari kegagalan seluruh hari akibat pilihan sarapan yang
            // menghabiskan stok untuk makan siang/malam. Coba paling banyak
            // tiga urutan kandidat; perulangan dihentikan jika tidak ada fit.
            $bestAssignments = [];
            if ($missingCategories->isEmpty() && $dailyCalories !== null) {
                $bestCount = -1;
                for ($attempt = 0; $attempt < 3; $attempt++) {
                    $trialStock = $remainingGrams;
                    $trialUsed = $usedRecipeCombinations;
                    $trialInventory = $shuffledInventory;
                    if ($attempt > 0) {
                        foreach ($trialInventory as &$items) {
                            shuffle($items);
                        }
                        unset($items);
                    }
                    $assignments = [];
                    $matchedCount = 0;
                    foreach ($mealTypes as $type) {
                        [$choice, $fit] = $this->chooseMealCombination(
                            $trialInventory, $nutritionTarget, $trialStock, $trialUsed, $matcher
                        );
                        $assignments[$type] = [$choice, $fit];
                        if ($fit !== null) {
                            $matchedCount++;
                            foreach ($fit['grams'] as $category => $grams) {
                                $trialStock[$choice[$category]['product_id']] -= $grams;
                            }
                        } elseif ($matchedCount === 0) {
                            // Tidak ada kombinasi yang memenuhi target dengan
                            // stok utuh: urutan lain tidak akan memperbaikinya.
                            break;
                        }
                    }
                    if ($matchedCount > $bestCount) {
                        $bestCount = $matchedCount;
                        $bestAssignments = $assignments;
                        $bestUsed = $trialUsed;
                    }
                    if ($matchedCount === 0 || $matchedCount === count($mealTypes)) {
                        break;
                    }
                }
                $usedRecipeCombinations = $bestUsed;
            }

            foreach ($mealTypes as $type) {
                if ($missingCategories->isNotEmpty()) {
                    $dayMeals[$type] = 'Belum ada bahan untuk kategori '
                        .$missingCategories->implode(', ')
                        .' yang sesuai dengan pantangan dan anggaran.';
                    $dayComplete = false;
                    continue;
                }

                // Coba kombinasi lain bila pilihan pertama tidak cocok
                // dengan target. Tidak melebihi stok kemasan yang dibeli.
                if (isset($bestAssignments[$type])) {
                    [$selected, $fittedMeal] = $bestAssignments[$type];
                } else {
                    [$selected, $fittedMeal] = $this->chooseMealCombination(
                        $shuffledInventory,
                        $bestAssignments !== [] && ($bestCount ?? 0) === 0
                            ? array_replace($nutritionTarget, ['calories' => null])
                            : $nutritionTarget,
                        $remainingGrams,
                        $usedRecipeCombinations,
                        $matcher
                    );
                }

                if ($fittedMeal !== null) {
                    foreach ($fittedMeal['grams'] as $category => $grams) {
                        $id = $selected[$category]['product_id'];
                        $remainingGrams[$id] -= $grams;
                        if ($category === 'Lemak' && $grams > 0) {
                            $oilUsed = true;
                        }
                    }

                    $dayCalories += $fittedMeal['calories'];
                    $dayCarbs += $fittedMeal['carbs'];
                    $dayProtein += $fittedMeal['protein'];
                    $dayFat += $fittedMeal['fat'];
                } else {
                    $dayComplete = false;
                }

                if (!isset($fittedMeal['grams']['Lemak'])) {
                    unset($selected['Lemak']);
                }

                $referenceNutrition = $dailyCalories !== null
                    ? $this->recipeReferenceNutrition($selected, $matcher)
                    : null;

                $recipeIngredients = collect($selected)
                    ->map(fn (array $item, string $category) => [
                        'category' => $category,
                        'name' => $item['name'],
                        'quantity' => isset($fittedMeal['grams'][$category])
                            ? $fittedMeal['grams'][$category].' g'
                            : 'Takaran belum disesuaikan',
                        'package' => $item['package'],
                        'package_price' => $item['price'],
                        'icon' => $item['icon'] ?? '🛒',
                        'nutrition_per_100g' => $matcher->validProfile($item['nutrition_profile'])
                            ? $item['nutrition_profile']
                            : null,
                    ])
                    ->values()
                    ->all();

                $recipe = $this->recipeFor(
                    $type,
                    $recipeIngredients,
                    $data['equipment'],
                    $fittedMeal !== null ? $nutritionTarget['mode'] : 'balanced'
                );

                $recipe['nutrition_status'] = $fittedMeal !== null
                    ? 'estimated_match'
                    : 'inspiration_only';
                if ($fittedMeal === null) {
                    $recipe['servings'] = null;
                }

                $dayMeals[$type] = [
                    'menu' => array_values(array_column($selected, 'name')),
                    'calories' => $fittedMeal['calories'] ?? null,
                    'carbs' => $fittedMeal['carbs'] ?? null,
                    'protein' => $fittedMeal['protein'] ?? null,
                    'fat' => $fittedMeal['fat'] ?? null,
                    'image_url' => app(RecipeCatalog::class)->imageFor(
                        implode(' ', array_column($recipeIngredients, 'name'))
                    ),
                    'recipe' => $recipe,
                    'nutrition_status' => $recipe['nutrition_status'],
                    'reference_nutrition' => $referenceNutrition,
                ];
            }

            if (!$dayComplete) {
                $allDaysMatched = false;

                // Hari yang tidak lengkap bukan rencana diet/bulking harian
                // yang sudah dihitung. Jangan tampilkan total parsial atau
                // takaran otomatis yang bisa disalahartikan sebagai target utuh.
                foreach ($dayMeals as $type => &$detail) {
                    if (!is_array($detail)) {
                        continue;
                    }

                    foreach (['calories', 'carbs', 'protein', 'fat'] as $key) {
                        $detail[$key] = null;
                    }

                    $ingredients = array_values(array_filter(
                        $detail['recipe']['ingredients'],
                        fn (array $ingredient) => $ingredient['category'] !== 'Lemak'
                    ));
                    $detail['menu'] = array_column($ingredients, 'name');

                    foreach ($ingredients as &$ingredient) {
                        $ingredient['quantity'] = 'Takaran belum disesuaikan';
                    }
                    unset($ingredient);

                    $detail['recipe'] = $this->recipeFor(
                        $type,
                        $ingredients,
                        $data['equipment'],
                        'balanced'
                    );
                    $detail['recipe']['nutrition_status'] = 'inspiration_only';
                    $detail['recipe']['servings'] = null;
                    $detail['nutrition_status'] = 'inspiration_only';
                }
                unset($detail);
            } else {
                $totalCalories += $dayCalories;
                $totalCarbs += $dayCarbs;
                $totalProtein += $dayProtein;
                $totalFat += $dayFat;
            }

            // Minyak tidak ditagihkan jika tidak digunakan pada plan lengkap.
            if ((!$dayComplete || !$oilUsed) && $inventory['Lemak']) {
                $dayTotalCost -= array_sum(array_column($inventory['Lemak'], 'price'));
                $inventory['Lemak'] = [];
            }
            if (!$inventory['Lemak']) {
                unset($inventory['Lemak']);
            }

            $dailyShoppingLists[$dateLabel] = [
                'date' => $dateLabel,
                'date_key' => $dateKey,
                'budget' => $budget,
                'total_cost' => $dayTotalCost,
                'remaining_budget' => $budget - $dayTotalCost,
                'items' => $inventory,
            ];

            $totalCost += $dayTotalCost;

            $mealPlan[$dateLabel] = $dayMeals;

            $dailyNutrition[$dateLabel] = [
                'matched' => $dayComplete,
                'calories' => $dayComplete ? $dayCalories : null,
                'carbs' => $dayComplete ? round($dayCarbs, 1) : null,
                'protein' => $dayComplete ? round($dayProtein, 1) : null,
                'fat' => $dayComplete ? round($dayFat, 1) : null,
                'status' => $dayComplete ? 'estimated_match' : 'inspiration_only',
            ];

            // Satu entri lengkap untuk satu tanggal. Belanja, resep, dan
            // gizi berasal dari hasil pemilihan bahan pada iterasi yang sama.
            // Jangan gunakan daftar belanja hari pertama untuk hari lain.
            $dailyPlan[] = [
                'date' => $dateLabel,
                'date_key' => $dateKey,
                'shopping' => $dailyShoppingLists[$dateLabel],
                'meals' => $mealPlan[$dateLabel],
                'nutrition' => $dailyNutrition[$dateLabel],
            ];
        }

        $totalBudget = $budget * $days;

        $nutritionMessage = $nutritionTarget['message'];

        if ($dailyCalories !== null && !$allDaysMatched) {
            $nutritionMessage .= ' Satu atau lebih hari belum memiliki kombinasi bahan '
                .'dengan data gizi dan jumlah kemasan yang mencukupi. '
                .'Gunakan menu pada hari tersebut sebagai inspirasi saja. '
                .'Referensi 100 g setiap bahan bukan porsi makan dan tidak dijumlahkan sebagai kebutuhan harian.';
        }

        // The selected goal remains available via nutrition_goal and nutrition_target.
        // The legacy result mode describes only the generated recommendation.
        $resultNutritionMode = $allDaysMatched ? $nutritionTarget['mode'] : 'balanced';
        $bmi['nutrition_mode'] = $resultNutritionMode;

        return response()->json([
            'status' => 'success',
            'store_name' => $store->name,
            'subscription_status' => $isSubscribed ? 'Weekly Plan' : 'Daily Plan',
            'daily_budget' => $budget,
            'total_budget' => $totalBudget,
            'daily_plan' => $dailyPlan,
            'daily_shopping_lists' => $dailyShoppingLists,
            // Alias lama khusus kompatibilitas: hanya daftar hari pertama.
            'shopping_list' => $dailyPlan[0]['shopping']['items'] ?? [],
            'total_cost' => $totalCost,
            'remaining_budget' => $totalBudget - $totalCost,
            'total_calories' => $allDaysMatched ? $totalCalories : null,
            'daily_calories' => $allDaysMatched ? (int) round($totalCalories / $days) : null,
            'daily_carbs' => $allDaysMatched ? (int) round($totalCarbs / $days) : null,
            'daily_protein' => $allDaysMatched ? (int) round($totalProtein / $days) : null,
            'daily_fat' => $allDaysMatched ? (int) round($totalFat / $days) : null,
            'daily_nutrition' => $dailyNutrition,

            // max_carbs_per_day dipertahankan untuk kompatibilitas frontend;
            // nilainya target perkiraan, bukan batas konsumsi mutlak.
            'max_carbs_per_day' => $maxCarbs,
            'carb_target' => $maxCarbs,
            'recommended_calories' => $dailyCalories,
            'protein_target' => $proteinTarget,
            'fat_target' => $fatTarget,
            'activity_factor' => $activityFactor,
            'maintenance_calories' => $maintenanceCalories,
            'bmi_assessment' => $bmi,
            'nutrition_mode' => $resultNutritionMode,
            'diet_mode_enabled' => $allDaysMatched && $nutritionTarget['goal'] === 'diet',
            'nutrition_goal' => $nutritionTarget['goal'],
            'nutrition_target' => $nutritionTarget,
            'nutrition_message' => $nutritionMessage,
            'nutrition_matched' => $allDaysMatched,

            'sport' => $data['sport'],
            'muscle_groups' => $data['muscle_groups'] ?? [],
            'excluded_foods' => $excludedTerms,
            'equipment' => $data['equipment'],
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'meal_plan' => $mealPlan,
        ]);
    }

    /**
     * Coba kombinasi produk yang dibeli. Utamakan kombinasi baru yang
     * memenuhi target, tetapi izinkan pengulangan jika stoknya masih ada.
     * Tidak mengubah stok sampai kombinasi benar-benar terpilih.
     */
    private function chooseMealCombination(
        array $inventory,
        array $nutritionTarget,
        array $remainingGrams,
        array &$usedRecipeCombinations,
        MealNutritionMatcher $matcher
    ): array {
        $first = null;
        $firstUnused = null;
        $firstVerified = null;
        $firstUnusedVerified = null;
        $repeatMatch = null;
        $searchNutrition = $nutritionTarget['calories'] !== null;

        foreach ($inventory['Karbohidrat'] as $carb) {
            foreach ($inventory['Protein'] as $protein) {
                foreach ($inventory['Sayuran'] as $vegetable) {
                    $candidate = [
                        'Karbohidrat' => $carb,
                        'Protein' => $protein,
                        'Sayuran' => $vegetable,
                    ];

                    $key = implode('|', array_column($candidate, 'product_id'));
                    $verified = collect($candidate)->every(
                        fn (array $item) => $matcher->validProfile($item['nutrition_profile'])
                    );
                    $unused = !isset($usedRecipeCombinations[$key]);

                    $first ??= [$candidate, $key];

                    if ($unused && $firstUnused === null) {
                        $firstUnused = [$candidate, $key];
                    }

                    if ($verified) {
                        $firstVerified ??= [$candidate, $key];
                        if ($unused) {
                            $firstUnusedVerified ??= [$candidate, $key];
                        }
                    }

                    if (!$searchNutrition) {
                        if ($verified && $unused) {
                            $usedRecipeCombinations[$key] = true;
                            return [$candidate, null];
                        }
                        continue;
                    }

                    if (!$verified) {
                        continue;
                    }

                    // Coba terlebih dahulu tanpa minyak; bila tidak memenuhi
                    // target, matcher mencari gram minyak dari produk yang dibeli.
                    if (!empty($inventory['Lemak'])) {
                        $candidate['Lemak'] = $inventory['Lemak'][0];
                    }
                    $fit = $matcher->fit($candidate, $nutritionTarget, $remainingGrams);

                    if ($fit === null) {
                        continue;
                    }

                    if ($unused) {
                        $usedRecipeCombinations[$key] = true;
                        return [$candidate, $fit];
                    }

                    $repeatMatch ??= [$candidate, $fit, $key];
                }
            }
        }

        if ($repeatMatch !== null) {
            [$candidate, $fit, $key] = $repeatMatch;
            $usedRecipeCombinations[$key] = true;
            return [$candidate, $fit];
        }

        if ($first === null) {
            throw ValidationException::withMessages([
                'store_id' => 'Kombinasi bahan masakan belum tersedia.',
            ]);
        }

        [$candidate, $key] = $firstUnusedVerified ?? $firstVerified ?? $firstUnused ?? $first;
        $usedRecipeCombinations[$key] = true;
        return [$candidate, null];
    }

    /**
     * Referensi bahan mentah/kering, masing-masing tepat 100 g.
     * Bukan porsi diet, bukan anjuran makan, tidak masuk total harian.
     */
    private function recipeReferenceNutrition(array $selected, MealNutritionMatcher $matcher): ?array
    {
        $result = ['calories' => 0.0, 'carbs' => 0.0, 'protein' => 0.0, 'fat' => 0.0];
        foreach (['Karbohidrat', 'Protein', 'Sayuran'] as $category) {
            $profile = $selected[$category]['nutrition_profile'] ?? null;
            if (!$matcher->validProfile($profile)) {
                return null;
            }
            $result['calories'] += (float) $profile['kcal'];
            foreach (['carbs', 'protein', 'fat'] as $key) {
                $result[$key] += (float) $profile[$key];
            }
        }
        return array_map(fn ($value) => round($value, 1), $result);
    }

    private function productNutritionProfile(StoreProduct $product): ?array
    {
        $profile = $product->nutrition_profile;

        if (is_string($profile)) {
            $profile = json_decode($profile, true);
        }

        return is_array($profile) ? $profile : null;
    }

    public function umkmMenus(Request $request, BodyMassIndexAssessment $bmiAssessment)
    {
        $data = $request->validate([
            'sport' => ['required', 'in:binaraga,cycling,runner,normal'],
            'nutrition_goal' => ['nullable', 'in:diet,maintenance,bulking'],
            'excluded_foods' => ['nullable', 'string', 'max:1000'],
            'weight' => ['required_with:age,height,sex', 'numeric', 'min:20', 'max:300'],
            'age' => ['required_with:weight,height,sex', 'numeric', 'min:13', 'max:100'],
            'height' => ['required_with:weight,age,sex', 'numeric', 'min:100', 'max:230'],
            'sex' => ['required_with:weight,age,height', 'in:male,female'],
        ]);
        $excludedTerms = $this->excludedFoodTerms($data['excluded_foods'] ?? '');
        // Menu UMKM tanpa komposisi gizi/porsi yang terverifikasi hanya
        // menjadi rekomendasi umum pada mode maintenance.
        $hideUnverifiedMenus = ($data['nutrition_goal'] ?? 'maintenance') !== 'maintenance';

        if ($hideUnverifiedMenus) {
            return response()->json([
                'status' => 'success',
                'data' => [],
                'message' => 'Menu UMKM untuk diet atau bulking belum dapat dicocokkan karena data gizi dan porsi belum lengkap.',
            ]);
        }

        $menus = Meal::query()
            ->where('is_available', true)
            ->whereNotNull('seller_name')
            ->where('seller_name', '!=', '')
            ->get()
            ->filter(function (Meal $meal) use ($data, $excludedTerms): bool {
                if (! in_array($data['sport'], $meal->sport_segments ?? [], true)) {
                    return false;
                }
                if (empty($excludedTerms)) {
                    return true;
                }
                if (trim((string) $meal->ingredients) === '') {
                    return false;
                }

                return ! $this->containsExcludedTerm(implode(' ', [
                    $meal->name,
                    $meal->ingredients,
                    $meal->description ?? '',
                ]), $excludedTerms);
            })
            ->values()
            ->map(fn (Meal $meal) => [
                'id' => $meal->id,
                'name' => $meal->name,
                'seller_name' => $meal->seller_name,
                'description' => $meal->description,
                'price' => $meal->price,
                'calories' => $meal->calories,
                'carbs' => $meal->carbs,
                'type' => $meal->type,
                'image_url' => $meal->image_path ? asset('storage/'.$meal->image_path) : app(RecipeCatalog::class)->imageFor($meal->name),
                'ingredients' => preg_split('/\r\n|\r|\n/', $meal->ingredients ?: '', -1, PREG_SPLIT_NO_EMPTY),
                'instructions' => preg_split('/\r\n|\r|\n/', $meal->instructions ?: '', -1, PREG_SPLIT_NO_EMPTY),
            ]);

        return response()->json(['status' => 'success', 'data' => $menus]);
    }

    private function recipeFor(string $type, array $ingredients, array $equipment, string $nutritionMode): array
    {
        return [
            'title' => mb_substr($this->recipeTitlePrefix($nutritionMode).$this->mealName($type, $ingredients), 0, 160),
            'ingredients' => $ingredients,
            'servings' => 1,
            'steps' => $this->cookingSteps($equipment, $ingredients),
            'equipment' => $equipment,
            'nutrition_mode' => $nutritionMode,
            'image_is_illustration' => true,
        ];
    }

    private function mealName(string $type, array $ingredients): string
    {
        $ingredientsByCategory = collect($ingredients)->keyBy('category');
        $carbohydrate = mb_strtolower($ingredientsByCategory->get('Karbohidrat')['name'] ?? '');
        $protein = $ingredientsByCategory->get('Protein')['name'] ?? 'Protein';
        $vegetableName = mb_convert_case(
            $ingredientsByCategory->get('Sayuran')['name'] ?? 'Sayuran',
            MB_CASE_TITLE,
            'UTF-8',
        );
        $proteinName = mb_convert_case($protein, MB_CASE_TITLE, 'UTF-8');

        if (str_contains($carbohydrate, 'beras') || str_contains($carbohydrate, 'rice')) {
            $riceName = mb_convert_case(
                preg_replace('/^(beras|rice)\s*/i', 'Nasi ', $ingredientsByCategory->get('Karbohidrat')['name']),
                MB_CASE_TITLE,
                'UTF-8',
            );

            return match ($type) {
                'Breakfast' => 'Bowl Sarapan '.$riceName.' dengan '.$proteinName.' dan '.$vegetableName,
                'Lunch' => $riceName.' Komplet dengan '.$proteinName.' dan '.$vegetableName,
                default => 'Bowl '.$riceName.' dengan '.$proteinName.' dan '.$vegetableName,
            };
        }

        if (str_contains($carbohydrate, 'mie') || str_contains($carbohydrate, 'mi ') || str_contains($carbohydrate, 'noodle')) {
            return match ($type) {
                'Breakfast' => 'Bowl Sarapan Mie dengan '.$proteinName.' dan '.$vegetableName,
                'Lunch' => 'Mie Seimbang dengan '.$proteinName.' dan '.$vegetableName,
                default => 'Mie dengan '.$proteinName.' dan '.$vegetableName,
            };
        }

        if (str_contains($carbohydrate, 'pasta') || str_contains($carbohydrate, 'makaroni') || str_contains($carbohydrate, 'spageti')) {
            return match ($type) {
                'Breakfast' => 'Bowl Sarapan Pasta dengan '.$proteinName.' dan '.$vegetableName,
                'Lunch' => 'Pasta Seimbang dengan '.$proteinName.' dan '.$vegetableName,
                default => 'Pasta dengan '.$proteinName.' dan '.$vegetableName,
            };
        }

        return match ($type) {
            'Breakfast' => 'Bowl Sarapan Gurih dengan '.$proteinName.' dan '.$vegetableName,
            'Lunch' => 'Hidangan Seimbang dengan '.$proteinName.' dan '.$vegetableName,
            default => 'Hidangan dengan '.$proteinName.' dan '.$vegetableName,
        };
    }

    private function recipeTitlePrefix(string $nutritionMode): string
    {
        return match ($nutritionMode) {
            'weight_management' => 'Diet pengelolaan berat · ',
            'balanced_weight_management' => 'Menu seimbang remaja · ',
            'balanced_weight_support' => 'Menu dukungan berat badan · ',
            default => '',
        };
    }

    private function cookingSteps(array $equipment, array $ingredients): array
    {
        $ingredientsByCategory = collect($ingredients)->keyBy('category');
        $carbohydrate = $ingredientsByCategory->get('Karbohidrat')['name'] ?? 'karbohidrat pilihan';
        $protein = $ingredientsByCategory->get('Protein')['name'] ?? 'protein pilihan';
        $vegetable = $ingredientsByCategory->get('Sayuran')['name'] ?? 'sayuran pilihan';
        $prepStep = in_array('knife', $equipment, true)
            ? 'Cuci dan potong '.$vegetable.' menggunakan pisau dan talenan.'
            : 'Cuci bahan dan siapkan '.$vegetable.' dalam ukuran saji.';
        if (in_array('measuring_tools', $equipment, true)
            && !in_array('Takaran belum disesuaikan', array_column($ingredients, 'quantity'), true)) {
            $prepStep .= ' Takar setiap bahan sesuai porsi resep.';
        }
        $oil = $ingredientsByCategory->get('Lemak');
        $oilStep = $oil
            ? 'Gunakan '.$oil['quantity'].' '.$oil['name'].' yang tercantum; jangan menambah minyak tanpa memperbarui perhitungan gizi.'
            : 'Masak dengan air atau alat anti lengket tanpa minyak tambahan jika mengikuti estimasi gizi.';
        $prepStep .= ' '.$oilStep;
        $storageStep = in_array('food_storage', $equipment, true)
            ? ['Simpan bahan yang belum dimasak dalam wadah makanan yang tersedia.']
            : [];

        if (in_array('kompor', $equipment, true)) {
            return array_merge(
                [
                    $prepStep,
                    'Masak protein hingga matang menggunakan kompor dan wajan.',
                    'Masak '.$carbohydrate.' sesuai petunjuk kemasan, masak '.$vegetable.
                        ' sampai matang, lalu sajikan bersama '.$protein.'.',
                ],
                $storageStep,
            );
        }
        if (in_array('rice_cooker', $equipment, true)) {
            return array_merge(
                [
                    $prepStep.' Masak '.$carbohydrate.' di rice cooker.',
                    'Masak '.$protein.' hingga matang di rice cooker.',
                    'Tambahkan '.$vegetable.' dan masak hingga matang, lalu sajikan.',
                ],
                $storageStep,
            );
        }
        if (in_array('oven', $equipment, true)) {
            return array_merge(
                [
                    $prepStep.' Panaskan oven sesuai petunjuk alat.',
                    'Panggang '.$carbohydrate.', '.$protein.', dan '.$vegetable.
                        ' hingga matang merata, lalu sajikan.',
                ],
                $storageStep,
            );
        }
        if (in_array('air_fryer', $equipment, true)) {
            return array_merge(
                [
                    $prepStep.' Bumbui '.$protein.' secukupnya.',
                    'Masak '.$carbohydrate.', '.$protein.', dan '.$vegetable.
                        ' di air fryer hingga matang, lalu sajikan.',
                ],
                $storageStep,
            );
        }

        return array_merge(
            [
                $prepStep.' Atur bahan dalam wadah tahan panas.',
                'Kukus '.$carbohydrate.', '.$protein.', dan '.$vegetable.
                    ' hingga matang, lalu sajikan hangat.',
            ],
            $storageStep,
        );
    }

    private function canCookCarbohydrate(StoreProduct $product, array $equipment): bool
    {
        if (array_intersect($equipment, ['kompor', 'rice_cooker'])) {
            return true;
        }

        $productName = mb_strtolower($product->product_name);

        foreach (['kentang', 'ubi', 'jagung'] as $airFryerFriendlyIngredient) {
            if (str_contains($productName, $airFryerFriendlyIngredient)) {
                return true;
            }
        }

        return false;
    }

    private function isFlourCarbohydrate(StoreProduct $product): bool
    {
        return str_contains(mb_strtolower($product->product_name), 'tepung')
            || str_contains(mb_strtolower($product->subcategory ?? ''), 'tepung');
    }

    private function excludedFoodTerms(string $excludedFoods): array
    {
        $aliases = [
            'seafood' => ['seafood', 'ikan', 'udang', 'cumi', 'kerang', 'kepiting'],
            'makanan laut' => ['seafood', 'ikan', 'udang', 'cumi', 'kerang', 'kepiting'],
            'dairy' => ['susu', 'keju', 'yogurt', 'butter', 'dairy'],
            'susu' => ['susu', 'keju', 'yogurt', 'butter'],
            'laktosa' => ['susu', 'keju', 'yogurt', 'butter', 'laktosa'],
            'lactose' => ['susu', 'keju', 'yogurt', 'butter', 'lactose'],
            'gluten' => ['gluten', 'gandum', 'tepung', 'roti', 'pasta', 'mie'],
            'kacang' => ['kacang', 'almond', 'mete', 'kenari'],
            'nuts' => ['kacang', 'almond', 'mete', 'kenari'],
            'telur' => ['telur', 'egg'],
            'egg' => ['telur', 'egg'],
            'ayam' => ['ayam', 'chicken'],
            'chicken' => ['ayam', 'chicken'],
        ];

        return collect(preg_split('/[,;\r\n]+/', $excludedFoods) ?: [])
            ->map(fn (string $term) => mb_strtolower(trim($term)))
            ->filter()
            ->flatMap(fn (string $term) => $aliases[$term] ?? [$term])
            ->unique()
            ->values()
            ->all();
    }

    private function isExcludedFood(StoreProduct $product, array $excludedTerms): bool
    {
        $searchableText = mb_strtolower(implode(' ', array_filter([
            $product->product_name,
            $product->subcategory,
        ])));

        return $this->containsExcludedTerm($searchableText, $excludedTerms);
    }

    private function containsExcludedTerm(string $searchableText, array $excludedTerms): bool
    {
        $searchableText = mb_strtolower($searchableText);

        foreach ($excludedTerms as $term) {
            if (str_contains($searchableText, $term)) {
                return true;
            }
        }

        return false;
    }

    private function packageLabel(string $category, string $productName): string
    {
        return '1 kemasan (ukuran belum dicantumkan)';
    }
}
