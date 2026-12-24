<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Referensi gizi per 100 g bahan mentah/kering yang dapat dimakan.
 * Sumber: TKPI 2017 dan USDA FoodData Central (kode pada setiap profil).
 * Estimasi komposisi generik, BUKAN angka label merek atau hasil lab.
 * Harga, gambar, ketersediaan, resep dan data admin tidak diubah.
 */
class ProductNutritionSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasColumn('store_products', 'nutrition_profile')) {
            throw new RuntimeException('Jalankan migration nutrition_profile terlebih dahulu.');
        }

        $aliases = [
            'super_indo' => ['Super Indo Delta Plaza', 'Superindo Pahlawan (Pusat)', 'Super Indo Pahlawan (Pusat)'],
            'hokky' => ['Hokky Graha Famili', 'Hokky Supermarket Graha Family (Barat)', 'Hokky Supermarket Graha Famili'],
            'transmart' => ['Transmart Rungkut Surabaya', 'Transmart rungkut (Timur)', 'Transmart Rungkut'],
            'papaya' => ['Papaya Fresh Gallery Margorejo', 'Papaya Fresh Market Margorejo (Selatan)', 'Papaya Fresh Market Margorejo'],
        ];

        $data = json_decode(<<<'JSON'
{
  "super_indo": {
    "SI-0021": ["Wortel", "kg", {"kcal": 36, "carbs": 7.9, "protein": 1, "fat": 0.6, "package_g": 800, "source": "TKPI 2017 Kemenkes DR166 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0022": ["Kentang", "kg", {"kcal": 62, "carbs": 13.5, "protein": 2.1, "fat": 0.2, "package_g": 850, "source": "TKPI 2017 Kemenkes BR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0023": ["Tomat", "kg", {"kcal": 18, "carbs": 3.89, "protein": 0.88, "fat": 0.2, "package_g": 900, "source": "USDA FoodData Central 170457; BDD estimasi konservatif 90% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0029": ["Kol Putih", "kg", {"kcal": 25, "carbs": 5.8, "protein": 1.28, "fat": 0.1, "package_g": 800, "source": "USDA FoodData Central 169975; BDD estimasi konservatif 80% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0030": ["Brokoli", "kg", {"kcal": 34, "carbs": 6.64, "protein": 2.82, "fat": 0.37, "package_g": 750, "source": "USDA SR NDB 11090; BDD estimasi konservatif 75% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0031": ["Kembang Kol", "kg", {"kcal": 25, "carbs": 4.97, "protein": 1.92, "fat": 0.28, "package_g": 750, "source": "USDA FoodData Central 169986; BDD estimasi konservatif 75% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0032": ["Timun", "kg", {"kcal": 8, "carbs": 1.4, "protein": 0.2, "fat": 0.2, "package_g": 550, "source": "TKPI 2017 Kemenkes DR109 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0033": ["Terong Ungu", "kg", {"kcal": 25, "carbs": 5.88, "protein": 0.98, "fat": 0.18, "package_g": 850, "source": "USDA FoodData Central 169228; BDD estimasi konservatif 85% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0034": ["Buncis", "kg", {"kcal": 34, "carbs": 7.2, "protein": 2.4, "fat": 0.3, "package_g": 900, "source": "TKPI 2017 Kemenkes DR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0036": ["Jamur Enoki", "pack 100 g", {"kcal": 37, "carbs": 7.81, "protein": 2.66, "fat": 0.29, "package_g": 85, "source": "USDA FoodData Central 169382; BDD estimasi konservatif 85% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0041": ["Dada ayam fillet", "300 g", {"kcal": 120, "carbs": 0, "protein": 22.5, "fat": 2.62, "package_g": 300, "source": "USDA FoodData Central 171077; referensi fillet tanpa kulit | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0042": ["Paha ayam tanpa tulang", "300 g", {"kcal": 149, "carbs": 0, "protein": 18.6, "fat": 7.92, "package_g": 300, "source": "USDA FoodData Central 2646171; referensi fillet tanpa kulit | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0054": ["Ikan salmon fillet", "300 g", {"kcal": 208, "carbs": 0, "protein": 20.42, "fat": 13.42, "package_g": 300, "source": "USDA FoodData Central 175167; referensi salmon Atlantic budidaya | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0058": ["Telur ayam negeri", "10 butir", {"kcal": 154, "carbs": 0.7, "protein": 12.4, "fat": 10.8, "package_g": 400, "source": "TKPI 2017 Kemenkes HR002; stok estimasi 40 g edible/butir, cek timbangan | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0059": ["Telur omega", "10 butir", {"kcal": 154, "carbs": 0.7, "protein": 12.4, "fat": 10.8, "package_g": 400, "source": "TKPI 2017 Kemenkes HR002; stok estimasi 40 g edible/butir, cek timbangan | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0060": ["Telur cage-free", "10 butir", {"kcal": 154, "carbs": 0.7, "protein": 12.4, "fat": 10.8, "package_g": 400, "source": "TKPI 2017 Kemenkes HR002; stok estimasi 40 g edible/butir, cek timbangan | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0061": ["Beras Ramos", "5 kg (pcs/pack)", {"kcal": 357, "carbs": 77.1, "protein": 8.4, "fat": 1.7, "package_g": 5000, "source": "TKPI 2017 Kemenkes AR001 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0062": ["Beras premium", "5 kg (pcs/pack)", {"kcal": 357, "carbs": 77.1, "protein": 8.4, "fat": 1.7, "package_g": 5000, "source": "TKPI 2017 Kemenkes AR001 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0063": ["Beras pandan wangi", "5 kg (pcs/pack)", {"kcal": 357, "carbs": 77.1, "protein": 8.4, "fat": 1.7, "package_g": 5000, "source": "TKPI 2017 Kemenkes AR001 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0064": ["Minyak goreng", "1 L (pcs/pack)", {"kcal": 870, "carbs": 0, "protein": 1, "fat": 98, "package_g": 900, "source": "TKPI 2017 Kemenkes minyak goreng; massa estimasi 0,9 g/ml | per 100 g mentah/kering bagian dapat dimakan, estimasi umum", "ingredient_kind": "oil"}],
    "SI-0065": ["Minyak goreng pouch", "2 L (pcs/pack)", {"kcal": 870, "carbs": 0, "protein": 1, "fat": 98, "package_g": 1800, "source": "TKPI 2017 Kemenkes minyak goreng; massa estimasi 0,9 g/ml | per 100 g mentah/kering bagian dapat dimakan, estimasi umum", "ingredient_kind": "oil"}],
    "SI-0066": ["Minyak goreng", "2 L (pcs/pack)", {"kcal": 870, "carbs": 0, "protein": 1, "fat": 98, "package_g": 1800, "source": "TKPI 2017 Kemenkes minyak goreng; massa estimasi 0,9 g/ml | per 100 g mentah/kering bagian dapat dimakan, estimasi umum", "ingredient_kind": "oil"}],
    "SI-0067": ["Minyak goreng", "2 L (pcs/pack)", {"kcal": 870, "carbs": 0, "protein": 1, "fat": 98, "package_g": 1800, "source": "TKPI 2017 Kemenkes minyak goreng; massa estimasi 0,9 g/ml | per 100 g mentah/kering bagian dapat dimakan, estimasi umum", "ingredient_kind": "oil"}],
    "SI-0086": ["Spaghetti", "225 g (pcs/pack)", {"kcal": 371, "carbs": 74.67, "protein": 13.04, "fat": 1.51, "package_g": 225, "source": "USDA SR, spaghetti dry, NDB 20120; pasta gandum kering referensi | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0087": ["Makaroni", "225 g (pcs/pack)", {"kcal": 371, "carbs": 74.67, "protein": 13.04, "fat": 1.51, "package_g": 225, "source": "USDA SR, spaghetti dry, NDB 20120; pasta gandum kering referensi | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0089": ["Oatmeal", "200 g (pcs/pack)", {"kcal": 379, "carbs": 67.7, "protein": 13.2, "fat": 6.52, "package_g": 200, "source": "USDA FoodData Central 173904; oat kering tawar | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "SI-0111": ["Telur ayam", "10 butir", {"kcal": 154, "carbs": 0.7, "protein": 12.4, "fat": 10.8, "package_g": 400, "source": "TKPI 2017 Kemenkes HR002; stok estimasi 40 g edible/butir, cek timbangan | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-001": ["Beras putih kemasan kecil", "1 kg", {"kcal": 357, "carbs": 77.1, "protein": 8.4, "fat": 1.7, "package_g": 1000, "source": "TKPI 2017 Kemenkes AR001 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-002": ["Ubi jalar kuning", "500 g", {"kcal": 86, "carbs": 20.12, "protein": 1.57, "fat": 0.05, "package_g": 425, "source": "USDA FoodData Central 168482; BDD estimasi konservatif 85% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-003": ["Kentang granola", "500 g", {"kcal": 62, "carbs": 13.5, "protein": 2.1, "fat": 0.2, "package_g": 425, "source": "TKPI 2017 Kemenkes BR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-004": ["Tempe kedelai segar", "400 g", {"kcal": 201, "carbs": 13.5, "protein": 20.8, "fat": 8.8, "package_g": 400, "source": "TKPI 2017 Kemenkes CP077 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-005": ["Tahu putih", "400 g", {"kcal": 80, "carbs": 0.8, "protein": 10.9, "fat": 4.7, "package_g": 400, "source": "TKPI 2017 Kemenkes CP061 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-006": ["Telur ayam curah", "6 butir", {"kcal": 154, "carbs": 0.7, "protein": 12.4, "fat": 10.8, "package_g": 240, "source": "TKPI 2017 Kemenkes HR002; stok estimasi 40 g edible/butir, cek timbangan | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-008": ["Dada ayam tanpa kulit", "450 g", {"kcal": 120, "carbs": 0, "protein": 22.5, "fat": 2.62, "package_g": 450, "source": "USDA FoodData Central 171077; referensi fillet tanpa kulit | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-009": ["Brokoli potong", "300 g", {"kcal": 34, "carbs": 6.64, "protein": 2.82, "fat": 0.37, "package_g": 225, "source": "USDA SR NDB 11090; BDD estimasi konservatif 75% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-010": ["Buncis muda", "300 g", {"kcal": 34, "carbs": 7.2, "protein": 2.4, "fat": 0.3, "package_g": 270, "source": "TKPI 2017 Kemenkes DR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-011": ["Wortel kemasan", "500 g", {"kcal": 36, "carbs": 7.9, "protein": 1, "fat": 0.6, "package_g": 400, "source": "TKPI 2017 Kemenkes DR166 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-012": ["Sawi putih", "500 g", {"kcal": 16, "carbs": 3.23, "protein": 1.2, "fat": 0.2, "package_g": 400, "source": "USDA FoodData Central 169979; BDD estimasi konservatif 80% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-SI-013": ["Bayam hijau kemasan", "300 g", {"kcal": 16, "carbs": 2.9, "protein": 0.9, "fat": 0.4, "package_g": 213, "source": "TKPI 2017 Kemenkes DR008 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}]
  },
  "hokky": {
    "DGSF-007": ["Dada Ayam Fillet", "500g (Pack)", {"kcal": 120, "carbs": 0, "protein": 22.5, "fat": 2.62, "package_g": 500, "source": "USDA FoodData Central 171077; referensi fillet tanpa kulit | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "DGSF-012": ["Cumi-cumi Kupas", "500g (Pack)", {"kcal": 92, "carbs": 3.08, "protein": 15.6, "fat": 1.38, "package_g": 500, "source": "USDA FoodData Central 174223; cumi kupas | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "DGSF-013": ["Ikan Salmon Fillet", "200g (Pack)", {"kcal": 208, "carbs": 0, "protein": 20.42, "fat": 13.42, "package_g": 200, "source": "USDA FoodData Central 175167; referensi salmon Atlantic budidaya | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHSY-009": ["Brokoli Hijau", "500g (Pack)", {"kcal": 34, "carbs": 6.64, "protein": 2.82, "fat": 0.37, "package_g": 375, "source": "USDA SR NDB 11090; BDD estimasi konservatif 75% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHSY-010": ["Kembang Kol", "500g (Pack)", {"kcal": 25, "carbs": 4.97, "protein": 1.92, "fat": 0.28, "package_g": 375, "source": "USDA FoodData Central 169986; BDD estimasi konservatif 75% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHSY-011": ["Wortel Brastagi", "500g (Pack)", {"kcal": 36, "carbs": 7.9, "protein": 1, "fat": 0.6, "package_g": 400, "source": "TKPI 2017 Kemenkes DR166 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHSY-012": ["Kentang Dieng", "1kg (Pack)", {"kcal": 62, "carbs": 13.5, "protein": 2.1, "fat": 0.2, "package_g": 850, "source": "TKPI 2017 Kemenkes BR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHSY-015": ["Tomat Merah", "500g (Pack)", {"kcal": 18, "carbs": 3.89, "protein": 0.88, "fat": 0.2, "package_g": 450, "source": "USDA FoodData Central 170457; BDD estimasi konservatif 90% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHSY-017": ["Jamur Enoki", "100g (Pack)", {"kcal": 37, "carbs": 7.81, "protein": 2.66, "fat": 0.29, "package_g": 85, "source": "USDA FoodData Central 169382; BDD estimasi konservatif 85% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHNM-001": ["Beras Setra Ramos", "5kg (Karung)", {"kcal": 357, "carbs": 77.1, "protein": 8.4, "fat": 1.7, "package_g": 5000, "source": "TKPI 2017 Kemenkes AR001 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHNM-002": ["Beras Merah Organik", "2kg (Pack)", {"kcal": 352, "carbs": 76.2, "protein": 7.3, "fat": 0.9, "package_g": 2000, "source": "TKPI 2017 Kemenkes AR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHNM-003": ["Beras Basmati", "1kg (Pack)", {"kcal": 357, "carbs": 77.1, "protein": 8.4, "fat": 1.7, "package_g": 1000, "source": "TKPI 2017 Kemenkes AR001 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHNM-004": ["Beras Ketan Putih", "500g (Pack)", {"kcal": 361, "carbs": 78.4, "protein": 7.4, "fat": 0.8, "package_g": 500, "source": "TKPI 2017 Kemenkes AR008 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHNM-005": ["Minyak Goreng Sawit", "2L (Pouch)", {"kcal": 884, "carbs": 0, "protein": 0, "fat": 100, "package_g": 1800, "source": "USDA FoodData Central 171015; massa estimasi 0,9 g/ml | per 100 g mentah/kering bagian dapat dimakan, estimasi umum", "ingredient_kind": "oil"}],
    "BHNM-015": ["Spaghetti No.5", "450g (Pack)", {"kcal": 371, "carbs": 74.67, "protein": 13.04, "fat": 1.51, "package_g": 450, "source": "USDA SR, spaghetti dry, NDB 20120; pasta gandum kering referensi | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BHNM-016": ["Macaroni", "400g (Pack)", {"kcal": 371, "carbs": 74.67, "protein": 13.04, "fat": 1.51, "package_g": 400, "source": "USDA SR, spaghetti dry, NDB 20120; pasta gandum kering referensi | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "BUMB-008": ["Minyak Wijen", "115ml (Botol)", {"kcal": 884, "carbs": 0, "protein": 0, "fat": 100, "package_g": 103, "source": "USDA FoodData Central 2710190; massa estimasi 0,9 g/ml | per 100 g mentah/kering bagian dapat dimakan, estimasi umum", "ingredient_kind": "oil"}],
    "VN-HK-001": ["Beras pulen kemasan kecil", "1 kg", {"kcal": 357, "carbs": 77.1, "protein": 8.4, "fat": 1.7, "package_g": 1000, "source": "TKPI 2017 Kemenkes AR001 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-002": ["Ubi ungu", "500 g", {"kcal": 86, "carbs": 20.12, "protein": 1.57, "fat": 0.05, "package_g": 425, "source": "USDA FoodData Central 168482; BDD estimasi konservatif 85% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-003": ["Kentang baby", "500 g", {"kcal": 62, "carbs": 13.5, "protein": 2.1, "fat": 0.2, "package_g": 425, "source": "TKPI 2017 Kemenkes BR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-004": ["Jagung pipil segar", "400 g", {"kcal": 86, "carbs": 18.7, "protein": 3.27, "fat": 1.35, "package_g": 400, "source": "USDA FoodData Central 169998; biji pipil | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-005": ["Rolled oats", "500 g", {"kcal": 379, "carbs": 67.7, "protein": 13.2, "fat": 6.52, "package_g": 500, "source": "USDA FoodData Central 173904; oat kering tawar | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-006": ["Tempe daun", "350 g", {"kcal": 201, "carbs": 13.5, "protein": 20.8, "fat": 8.8, "package_g": 350, "source": "TKPI 2017 Kemenkes CP077 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-008": ["Telur ayam omega", "6 butir", {"kcal": 154, "carbs": 0.7, "protein": 12.4, "fat": 10.8, "package_g": 240, "source": "TKPI 2017 Kemenkes HR002; stok estimasi 40 g edible/butir, cek timbangan | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-010": ["Dada ayam fillet kemasan kecil", "300 g", {"kcal": 120, "carbs": 0, "protein": 22.5, "fat": 2.62, "package_g": 300, "source": "USDA FoodData Central 171077; referensi fillet tanpa kulit | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-011": ["Buncis baby", "250 g", {"kcal": 34, "carbs": 7.2, "protein": 2.4, "fat": 0.3, "package_g": 225, "source": "TKPI 2017 Kemenkes DR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-012": ["Pakcoy hijau", "300 g", {"kcal": 13, "carbs": 2.18, "protein": 1.5, "fat": 0.2, "package_g": 240, "source": "USDA FoodData Central 170390; BDD estimasi konservatif 80% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-013": ["Bayam Jepang", "250 g", {"kcal": 23, "carbs": 3.63, "protein": 2.86, "fat": 0.39, "package_g": 200, "source": "USDA FoodData Central 168462; BDD estimasi konservatif 80% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-014": ["Kacang kapri", "250 g", {"kcal": 45, "carbs": 9, "protein": 3.3, "fat": 0.2, "package_g": 200, "source": "TKPI 2017 Kemenkes DR102 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-HK-015": ["Labu siam", "500 g", {"kcal": 30, "carbs": 6.7, "protein": 0.6, "fat": 0.1, "package_g": 415, "source": "TKPI 2017 Kemenkes DR123 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}]
  },
  "transmart": {
    "VN-TM-001": ["Beras rojolele", "1 kg", {"kcal": 357, "carbs": 77.1, "protein": 8.4, "fat": 1.7, "package_g": 1000, "source": "TKPI 2017 Kemenkes AR001 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-002": ["Beras pandan wangi", "2 kg", {"kcal": 357, "carbs": 77.1, "protein": 8.4, "fat": 1.7, "package_g": 2000, "source": "TKPI 2017 Kemenkes AR001 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-003": ["Beras merah", "1 kg", {"kcal": 352, "carbs": 76.2, "protein": 7.3, "fat": 0.9, "package_g": 1000, "source": "TKPI 2017 Kemenkes AR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-004": ["Beras pulen ekonomis", "5 kg", {"kcal": 357, "carbs": 77.1, "protein": 8.4, "fat": 1.7, "package_g": 5000, "source": "TKPI 2017 Kemenkes AR001 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-005": ["Spaghetti kering", "500 g", {"kcal": 371, "carbs": 74.67, "protein": 13.04, "fat": 1.51, "package_g": 500, "source": "USDA SR, spaghetti dry, NDB 20120; pasta gandum kering referensi | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-006": ["Makaroni elbow", "250 g", {"kcal": 371, "carbs": 74.67, "protein": 13.04, "fat": 1.51, "package_g": 250, "source": "USDA SR, spaghetti dry, NDB 20120; pasta gandum kering referensi | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-009": ["Kentang lokal", "500 g", {"kcal": 62, "carbs": 13.5, "protein": 2.1, "fat": 0.2, "package_g": 425, "source": "TKPI 2017 Kemenkes BR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-010": ["Ubi jalar oranye", "500 g", {"kcal": 86, "carbs": 20.12, "protein": 1.57, "fat": 0.05, "package_g": 425, "source": "USDA FoodData Central 168482; BDD estimasi konservatif 85% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-012": ["Oatmeal tawar", "250 g", {"kcal": 379, "carbs": 67.7, "protein": 13.2, "fat": 6.52, "package_g": 250, "source": "USDA FoodData Central 173904; oat kering tawar | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-014": ["Dada ayam fillet", "400 g", {"kcal": 120, "carbs": 0, "protein": 22.5, "fat": 2.62, "package_g": 400, "source": "USDA FoodData Central 171077; referensi fillet tanpa kulit | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-015": ["Paha ayam fillet", "400 g", {"kcal": 149, "carbs": 0, "protein": 18.6, "fat": 7.92, "package_g": 400, "source": "USDA FoodData Central 2646171; referensi fillet tanpa kulit | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-024": ["Cumi bersih", "250 g", {"kcal": 92, "carbs": 3.08, "protein": 15.6, "fat": 1.38, "package_g": 250, "source": "USDA FoodData Central 174223; cumi kupas | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-025": ["Telur ayam negeri", "6 butir", {"kcal": 154, "carbs": 0.7, "protein": 12.4, "fat": 10.8, "package_g": 240, "source": "TKPI 2017 Kemenkes HR002; stok estimasi 40 g edible/butir, cek timbangan | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-026": ["Telur ayam negeri", "10 butir", {"kcal": 154, "carbs": 0.7, "protein": 12.4, "fat": 10.8, "package_g": 400, "source": "TKPI 2017 Kemenkes HR002; stok estimasi 40 g edible/butir, cek timbangan | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-027": ["Tempe kedelai", "450 g", {"kcal": 201, "carbs": 13.5, "protein": 20.8, "fat": 8.8, "package_g": 450, "source": "TKPI 2017 Kemenkes CP077 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-028": ["Tahu putih", "500 g", {"kcal": 80, "carbs": 0.8, "protein": 10.9, "fat": 4.7, "package_g": 500, "source": "TKPI 2017 Kemenkes CP061 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-029": ["Bayam hijau", "300 g", {"kcal": 16, "carbs": 2.9, "protein": 0.9, "fat": 0.4, "package_g": 213, "source": "TKPI 2017 Kemenkes DR008 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-030": ["Kangkung", "300 g", {"kcal": 28, "carbs": 3.9, "protein": 3.4, "fat": 0.7, "package_g": 180, "source": "TKPI 2017 Kemenkes DR100 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-031": ["Pakcoy", "300 g", {"kcal": 13, "carbs": 2.18, "protein": 1.5, "fat": 0.2, "package_g": 240, "source": "USDA FoodData Central 170390; BDD estimasi konservatif 80% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-032": ["Brokoli hijau", "300 g", {"kcal": 34, "carbs": 6.64, "protein": 2.82, "fat": 0.37, "package_g": 225, "source": "USDA SR NDB 11090; BDD estimasi konservatif 75% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-033": ["Wortel lokal", "500 g", {"kcal": 36, "carbs": 7.9, "protein": 1, "fat": 0.6, "package_g": 400, "source": "TKPI 2017 Kemenkes DR166 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-034": ["Buncis", "300 g", {"kcal": 34, "carbs": 7.2, "protein": 2.4, "fat": 0.3, "package_g": 270, "source": "TKPI 2017 Kemenkes DR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-035": ["Kol putih", "500 g", {"kcal": 25, "carbs": 5.8, "protein": 1.28, "fat": 0.1, "package_g": 400, "source": "USDA FoodData Central 169975; BDD estimasi konservatif 80% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-036": ["Sawi putih", "500 g", {"kcal": 16, "carbs": 3.23, "protein": 1.2, "fat": 0.2, "package_g": 400, "source": "USDA FoodData Central 169979; BDD estimasi konservatif 80% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-037": ["Kembang kol", "300 g", {"kcal": 25, "carbs": 4.97, "protein": 1.92, "fat": 0.28, "package_g": 225, "source": "USDA FoodData Central 169986; BDD estimasi konservatif 75% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-038": ["Timun", "500 g", {"kcal": 8, "carbs": 1.4, "protein": 0.2, "fat": 0.2, "package_g": 275, "source": "TKPI 2017 Kemenkes DR109 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-039": ["Terong ungu", "500 g", {"kcal": 25, "carbs": 5.88, "protein": 0.98, "fat": 0.18, "package_g": 425, "source": "USDA FoodData Central 169228; BDD estimasi konservatif 85% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-040": ["Jamur tiram", "250 g", {"kcal": 30, "carbs": 5.5, "protein": 1.9, "fat": 0.1, "package_g": 250, "source": "TKPI 2017 Kemenkes DR090 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-041": ["Labu siam", "500 g", {"kcal": 30, "carbs": 6.7, "protein": 0.6, "fat": 0.1, "package_g": 415, "source": "TKPI 2017 Kemenkes DR123 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-TM-049": ["Minyak goreng sawit", "1 L", {"kcal": 884, "carbs": 0, "protein": 0, "fat": 100, "package_g": 900, "source": "USDA FoodData Central 171015; massa estimasi 0,9 g/ml | per 100 g mentah/kering bagian dapat dimakan, estimasi umum", "ingredient_kind": "oil"}]
  },
  "papaya": {
    "VN-PP-001": ["Beras Japonica", "1 kg", {"kcal": 358, "carbs": 79.2, "protein": 6.5, "fat": 0.52, "package_g": 1000, "source": "USDA FoodData Central 168931 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-002": ["Beras sushi", "2 kg", {"kcal": 358, "carbs": 79.2, "protein": 6.5, "fat": 0.52, "package_g": 2000, "source": "USDA FoodData Central 168931 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-003": ["Beras putih pulen", "1 kg", {"kcal": 357, "carbs": 77.1, "protein": 8.4, "fat": 1.7, "package_g": 1000, "source": "TKPI 2017 Kemenkes AR001 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-004": ["Beras merah", "1 kg", {"kcal": 352, "carbs": 76.2, "protein": 7.3, "fat": 0.9, "package_g": 1000, "source": "TKPI 2017 Kemenkes AR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-008": ["Spaghetti durum", "250 g", {"kcal": 371, "carbs": 74.67, "protein": 13.04, "fat": 1.51, "package_g": 250, "source": "USDA SR, spaghetti dry, NDB 20120; pasta gandum kering referensi | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-009": ["Kentang baby", "500 g", {"kcal": 62, "carbs": 13.5, "protein": 2.1, "fat": 0.2, "package_g": 425, "source": "TKPI 2017 Kemenkes BR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-010": ["Ubi Jepang", "500 g", {"kcal": 86, "carbs": 20.12, "protein": 1.57, "fat": 0.05, "package_g": 425, "source": "USDA FoodData Central 168482; BDD estimasi konservatif 85% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-012": ["Rolled oats tawar", "400 g", {"kcal": 379, "carbs": 67.7, "protein": 13.2, "fat": 6.52, "package_g": 400, "source": "USDA FoodData Central 173904; oat kering tawar | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-014": ["Dada ayam fillet", "350 g", {"kcal": 120, "carbs": 0, "protein": 22.5, "fat": 2.62, "package_g": 350, "source": "USDA FoodData Central 171077; referensi fillet tanpa kulit | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-015": ["Paha ayam tanpa tulang", "350 g", {"kcal": 149, "carbs": 0, "protein": 18.6, "fat": 7.92, "package_g": 350, "source": "USDA FoodData Central 2646171; referensi fillet tanpa kulit | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-018": ["Salmon fillet", "200 g", {"kcal": 208, "carbs": 0, "protein": 20.42, "fat": 13.42, "package_g": 200, "source": "USDA FoodData Central 175167; referensi salmon Atlantic budidaya | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-023": ["Cumi potong", "250 g", {"kcal": 92, "carbs": 3.08, "protein": 15.6, "fat": 1.38, "package_g": 250, "source": "USDA FoodData Central 174223; cumi kupas | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-024": ["Telur ayam omega", "6 butir", {"kcal": 154, "carbs": 0.7, "protein": 12.4, "fat": 10.8, "package_g": 240, "source": "TKPI 2017 Kemenkes HR002; stok estimasi 40 g edible/butir, cek timbangan | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-025": ["Telur ayam negeri", "6 butir", {"kcal": 154, "carbs": 0.7, "protein": 12.4, "fat": 10.8, "package_g": 240, "source": "TKPI 2017 Kemenkes HR002; stok estimasi 40 g edible/butir, cek timbangan | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-028": ["Tempe segar", "350 g", {"kcal": 201, "carbs": 13.5, "protein": 20.8, "fat": 8.8, "package_g": 350, "source": "TKPI 2017 Kemenkes CP077 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-030": ["Pakcoy mini", "250 g", {"kcal": 13, "carbs": 2.18, "protein": 1.5, "fat": 0.2, "package_g": 200, "source": "USDA FoodData Central 170390; BDD estimasi konservatif 80% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-031": ["Bayam Jepang", "250 g", {"kcal": 23, "carbs": 3.63, "protein": 2.86, "fat": 0.39, "package_g": 200, "source": "USDA FoodData Central 168462; BDD estimasi konservatif 80% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-032": ["Brokoli", "300 g", {"kcal": 34, "carbs": 6.64, "protein": 2.82, "fat": 0.37, "package_g": 225, "source": "USDA SR NDB 11090; BDD estimasi konservatif 75% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-033": ["Wortel baby", "300 g", {"kcal": 36, "carbs": 7.9, "protein": 1, "fat": 0.6, "package_g": 240, "source": "TKPI 2017 Kemenkes DR166 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-034": ["Buncis Kenya", "250 g", {"kcal": 34, "carbs": 7.2, "protein": 2.4, "fat": 0.3, "package_g": 225, "source": "TKPI 2017 Kemenkes DR013 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-035": ["Kembang kol", "300 g", {"kcal": 25, "carbs": 4.97, "protein": 1.92, "fat": 0.28, "package_g": 225, "source": "USDA FoodData Central 169986; BDD estimasi konservatif 75% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-036": ["Kol napa", "500 g", {"kcal": 16, "carbs": 3.23, "protein": 1.2, "fat": 0.2, "package_g": 400, "source": "USDA FoodData Central 169979; BDD estimasi konservatif 80% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-037": ["Timun Jepang", "300 g", {"kcal": 8, "carbs": 1.4, "protein": 0.2, "fat": 0.2, "package_g": 165, "source": "TKPI 2017 Kemenkes DR109 | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-038": ["Jamur shiitake", "150 g", {"kcal": 34, "carbs": 6.79, "protein": 2.24, "fat": 0.49, "package_g": 127, "source": "USDA FoodData Central 169242; BDD estimasi konservatif 85% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-040": ["Jamur enoki", "200 g", {"kcal": 37, "carbs": 7.81, "protein": 2.66, "fat": 0.29, "package_g": 170, "source": "USDA FoodData Central 169382; BDD estimasi konservatif 85% | per 100 g mentah/kering bagian dapat dimakan, estimasi umum"}],
    "VN-PP-053": ["Minyak wijen", "150 ml", {"kcal": 884, "carbs": 0, "protein": 0, "fat": 100, "package_g": 135, "source": "USDA FoodData Central 2710190; massa estimasi 0,9 g/ml | per 100 g mentah/kering bagian dapat dimakan, estimasi umum", "ingredient_kind": "oil"}]
  }
}
JSON, true, flags: JSON_THROW_ON_ERROR);

        $total = 0;
        DB::transaction(function () use ($aliases, $data, &$total): void {
            foreach ($aliases as $key => $names) {
                $stores = Store::whereIn('name', $names)->get();
                if ($stores->count() !== 1) {
                    $this->command?->warn("Toko {$key} tidak ditemukan atau ambigu. Sesuaikan aliases.");
                    continue;
                }

                $store = $stores->first();
                $updated = 0;
                $skipped = 0;
                foreach ($data[$key] as $sku => [$name, $package, $profile]) {
                    $products = $store->products()->where('reference_sku', $sku)->get();
                    if ($products->count() !== 1) {
                        $skipped++;
                        continue;
                    }
                    $product = $products->first();
                    // Jangan tempel profil dari SKU lama jika produk/kemasan sudah diganti.
                    if (mb_strtolower(trim($product->product_name)) !== mb_strtolower(trim($name))
                        || mb_strtolower(trim((string) $product->package)) !== mb_strtolower(trim($package))) {
                        $skipped++;
                        continue;
                    }

                    $existing = $product->nutrition_profile;
                    if (is_string($existing)) {
                        $existing = json_decode($existing, true);
                    }
                    // Pertahankan semua profil manual yang sudah diberi sumber atau nilai nonnol.
                    if (is_array($existing) && (
                        !empty($existing['source'])
                        || (float) ($existing['kcal'] ?? 0) > 0
                        || (float) ($existing['carbs'] ?? 0) > 0
                        || (float) ($existing['protein'] ?? 0) > 0
                        || (float) ($existing['fat'] ?? 0) > 0
                    )) {
                        $skipped++;
                        continue;
                    }

                    // Query builder menyimpan JSON tanpa bergantung pada mass-assignment/cast.
                    DB::table('store_products')->where('id', $product->id)->update([
                        'nutrition_profile' => json_encode($profile, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    ]);
                    $updated++;
                }
                $total += $updated;
                $this->command?->info("{$store->name}: {$updated} profil diisi; {$skipped} dipertahankan/tidak cocok.");
            }
        });
        $this->command?->info("Total: {$total} profil gizi berhasil ditambahkan.");
    }
}
