<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminUmkmController extends Controller
{
    private function meals(): Builder
    {
        return Meal::query()
            ->whereNotNull('seller_name')
            ->whereRaw("TRIM(seller_name) <> ?", ['']);
    }

    private function ensureCorrectType(Meal $meal): void
    {
        // Jangan sampai ID milik jenis menu lain dapat diedit/dihapus.
        abort_unless($this->meals()->whereKey($meal->getKey())->exists(), 404);
    }

    public function index()
    {
        return view('admin.umkm.index', [
            'meals' => $this->meals()->latest()->get(),
        ]);
    }

    public function create()
    {
        return view('admin.umkm.form', [
            'meal' => new Meal,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['image_path'] = $request->file('image')?->store('umkm', 'public');
        Meal::create($data);

        return redirect()->route('admin.umkm.index')
            ->with('success', 'Menu UMKM berhasil ditambahkan.');
    }

    public function edit(Meal $umkm)
    {
        $this->ensureCorrectType($umkm);

        return view('admin.umkm.form', ['meal' => $umkm]);
    }

    public function update(Request $request, Meal $umkm)
    {
        $this->ensureCorrectType($umkm);
        $data = $this->validated($request, $umkm);
        $oldImage = $umkm->image_path;

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('umkm', 'public');
        }

        $umkm->update($data);

        if ($request->hasFile('image') && $oldImage !== $umkm->image_path) {
            $this->deleteUnusedImage($oldImage);
        }

        return redirect()->route('admin.umkm.index')
            ->with('success', 'Menu UMKM berhasil diperbarui.');
    }

    public function destroy(Meal $umkm)
    {
        $this->ensureCorrectType($umkm);
        $oldImage = $umkm->image_path;
        $umkm->delete();
        $this->deleteUnusedImage($oldImage);

        return redirect()->route('admin.umkm.index')
            ->with('success', 'Menu UMKM berhasil dihapus.');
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
            'seller_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'ingredients' => ['required', 'string', 'max:5000'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'calories' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'carbs' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'type' => ['required', 'in:breakfast,lunch,dinner'],
            'sport_segments' => ['required', 'array', 'min:1'],
            'sport_segments.*' => ['required', 'in:binaraga,cycling,runner,normal'],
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

        $data['seller_name'] = trim($data['seller_name']);
        $data['sport_segments'] = array_values(array_unique($data['sport_segments']));
        $data['price'] = (float) $data['price'];

        return $data;
    }
}
