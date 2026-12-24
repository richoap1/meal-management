<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $stores = [
            'Superindo Pahlawan (Pusat)' => [
                'name' => 'Super Indo Delta Plaza',
                'address' => 'Plaza Surabaya, Jl. Pemuda No.31-34, Embong Kaliasin, Genteng, Surabaya, Jawa Timur 60271',
                'latitude' => -7.264848,
                'longitude' => 112.748505,
            ],

            'Hokky Supermarket Graha Family (Barat)' => [
                'name' => 'Hokky Graha Famili',
                'address' => 'Pradahkalikendal, Dukuhpakis, Surabaya, Jawa Timur 60226',
                'latitude' => -7.293256,
                'longitude' => 112.677527,
            ],

            'Transmart rungkut (Timur)' => [
                'name' => 'Transmart Rungkut Surabaya',
                'address' => 'Jl. Raya Kalirungkut No.25, Kali Rungkut, Rungkut, Surabaya, Jawa Timur 60293',
                'latitude' => -7.320730,
                'longitude' => 112.770720,
            ],

            'Papaya Fresh Market Margorejo (Selatan)' => [
                'name' => 'Papaya Fresh Gallery Margorejo',
                'address' => 'Jl. Margorejo Indah Blok A No.146, Margorejo, Wonocolo, Surabaya, Jawa Timur 60238',
                'latitude' => -7.318565,
                'longitude' => 112.740518,
            ],
        ];

        foreach ($stores as $oldName => $data) {
            DB::table('stores')
                ->where('name', $oldName)
                ->update($data + [
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Informasi lokasi lama tidak dikembalikan.
    }
};