<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use RuntimeException;

class RecipeAssetsSeeder extends Seeder
{
    public function run(): void
    {
        $path = resource_path('data/velnutri-recipes.json');

        if (!is_file($path)) {
            throw new RuntimeException(
                'File velnutri-recipes.json tidak ditemukan.'
            );
        }

        $data = json_decode(
            file_get_contents($path),
            true,
            flags: JSON_THROW_ON_ERROR
        );

        $directory = public_path('images/recipes');

        File::ensureDirectoryExists($directory);

        foreach ($data['photos'] as $key => $encoded) {

            if (!preg_match('/^[a-z0-9-]+$/D', $key)) {
                throw new RuntimeException(
                    'Nama file gambar resep tidak valid.'
                );
            }

            $bytes = base64_decode($encoded, true);

            if (
                $bytes === false ||
                substr($bytes, 0, 4) !== 'RIFF' ||
                substr($bytes, 8, 4) !== 'WEBP'
            ) {
                throw new RuntimeException(
                    "Data gambar {$key} tidak valid."
                );
            }

            File::put(
                "{$directory}/{$key}.webp",
                $bytes
            );
        }

        $this->command?->info(
            count($data['photos']) .
            ' foto ilustrasi resep berhasil dipasang.'
        );
    }
}