<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShoppingListController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'week' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $weekStart = Carbon::parse($validated['week'] ?? now()->toDateString())
            ->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

        $entries = $request->user()
            ->mealPlanEntries()
            ->whereBetween('meal_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->orderBy('meal_date')
            ->orderBy('meal_type')
            ->get(['meal_date', 'title', 'ingredients']);

        $ingredients = [];

        foreach ($entries as $entry) {
            $source = $entry->title.' · '.$entry->meal_date->format('D, d M');

            foreach ($entry->ingredients ?? [] as $ingredient) {
                if (is_string($ingredient)) {
                    $name = trim($ingredient);
                    $quantity = '';
                } elseif (is_array($ingredient)) {
                    $name = trim((string) ($ingredient['name'] ?? ''));
                    $quantityValue = $ingredient['quantity'] ?? '';
                    $quantity = is_scalar($quantityValue) ? trim((string) $quantityValue) : '';
                } else {
                    continue;
                }

                if ($name === '') {
                    continue;
                }

                $key = Str::lower($name);
                $ingredients[$key] ??= [
                    'name' => $name,
                    'quantities' => [],
                    'meals' => [],
                ];

                if ($quantity !== '') {
                    $quantityKey = Str::lower($quantity);
                    $ingredients[$key]['quantities'][$quantityKey] ??= [
                        'label' => $quantity,
                        'count' => 0,
                    ];
                    $ingredients[$key]['quantities'][$quantityKey]['count']++;
                }

                if (! in_array($source, $ingredients[$key]['meals'], true)) {
                    $ingredients[$key]['meals'][] = $source;
                }
            }
        }

        $ingredients = collect($ingredients)
            ->map(function (array $ingredient): array {
                $ingredient['quantities'] = collect($ingredient['quantities'])
                    ->map(fn (array $quantity) => $quantity['label'].($quantity['count'] > 1 ? ' × '.$quantity['count'] : ''))
                    ->implode(', ');

                return $ingredient;
            })
            ->sortBy(fn (array $ingredient) => Str::lower($ingredient['name']))
            ->values();

        return view('shopping-list.index', [
            'entries' => $entries,
            'ingredients' => $ingredients,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
        ]);
    }
}
