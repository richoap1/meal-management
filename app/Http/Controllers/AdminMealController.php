<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminMealController extends Controller
{
    private function meals(): Builder
    {
        return Meal::query()->where(function (Builder $query) {
            $query->whereNull('seller_name')
                ->orWhereRaw("TRIM(seller_name) = ?", ['']);
        });
    }

    private function ensureCorrectType(Meal $meal): void
    {
        // Jangan sampai ID milik jenis menu lain dapat diedit/dihapus.
        abort_unless($this->meals()->whereKey($meal->getKey())->exists(), 404);
    }

    public function index()
    {
        return view('admin.recipes.index', [
            'meals' => $this->meals()->latest()->get(),
        ]);
    }

    public function create()
    {
        return view('admin.recipes.form', [
            'meal' => new Meal,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['image_path'] = $request->file('image')?->store('recipes', 'public');
        Meal::create($data);

        return redirect()->route('admin.recipes.index')
            ->with('success', 'Resep berhasil ditambahkan.');
    }

    public function edit(Meal $recipe)
    {
        $this->ensureCorrectType($recipe);

        return view('admin.recipes.form', ['meal' => $recipe]);
    }

    public function update(Request $request, Meal $recipe)
    {
        $this->ensureCorrectType($recipe);
        $data = $this->validated($request, $recipe);
        $oldImage = $recipe->image_path;

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('recipes', 'public');
        }

        $recipe->update($data);

        if ($request->hasFile('image') && $oldImage !== $recipe->image_path) {
            $this->deleteUnusedImage($oldImage);
        }

        return redirect()->route('admin.recipes.index')
            ->with('success', 'Resep berhasil diperbarui.');
    }

    public function destroy(Meal $recipe)
    {
        $this->ensureCorrectType($recipe);
        $oldImage = $recipe->image_path;
        $recipe->delete();
        $this->deleteUnusedImage($oldImage);

        return redirect()->route('admin.recipes.index')
            ->with('success', 'Resep berhasil dihapus.');
    }

    private function deleteUnusedImage(?string $path): void
    {
        // Lindungi foto yang masih dirujuk oleh resep/menu lainnya.
        if ($path && ! Meal::where('image_path', $path)->exists()) {
            Storage::disk('public')->delete($path);
        }
    }

    private function validated(Request $request, ?Meal $existing = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],

            'description' => ['nullable', 'string', 'max:1000'],
            'ingredients' => ['required', 'string', 'max:5000'],
            'instructions' => ['required', 'string', 'max:5000'],
            'calories' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'carbs' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'type' => ['required', 'in:breakfast,lunch,dinner'],

            'is_available' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        unset($data['image']);
        $data['is_available'] = $request->boolean('is_available');
        // Nilai kosong bukan kalori nol; data gizi lama tetap tersimpan bila field tidak dikirim.
        $data['calories'] = array_key_exists('calories', $data)
            ? $data['calories']
            : $existing?->calories;
        $data['carbs'] = array_key_exists('carbs', $data)
            ? $data['carbs']
            : $existing?->carbs;

        // Resep biasa tidak boleh berubah menjadi menu UMKM lewat request palsu.
        $data['seller_name'] = null;
        $data['sport_segments'] = null;
        $data['price'] = $data['price'] ?? $existing?->price ?? 0;

        return $data;
    }
}
