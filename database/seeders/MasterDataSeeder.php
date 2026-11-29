<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceMultiplier;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Service Categories
        $catKiloan = ServiceCategory::firstOrCreate(
            ['code' => 'KIL'],
            ['name' => 'Laundry Kiloan', 'description' => 'Layanan cuci harian dengan hitungan per kilogram (kg)']
        );

        $catSatuan = ServiceCategory::firstOrCreate(
            ['code' => 'SAT'],
            ['name' => 'Laundry Satuan', 'description' => 'Layanan khusus per item (bed cover, jas, selimut, sepatu)']
        );

        // 2. Services with production flags
        $services = [
            [
                'category_id' => $catKiloan->id,
                'name' => 'Cuci Komplit (Cuci, Kering, Setrika)',
                'unit' => 'kg',
                'base_price' => 8000,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => true,
                'is_active' => true,
            ],
            [
                'category_id' => $catKiloan->id,
                'name' => 'Cuci Kering Saja (Tanpa Setrika)',
                'unit' => 'kg',
                'base_price' => 6000,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => false,
                'is_active' => true,
            ],
            [
                'category_id' => $catKiloan->id,
                'name' => 'Setrika Saja (Sudah Bersih)',
                'unit' => 'kg',
                'base_price' => 5000,
                'butuh_cuci' => false,
                'butuh_kering' => false,
                'butuh_setrika' => true,
                'is_active' => true,
            ],
            [
                'category_id' => $catSatuan->id,
                'name' => 'Bed Cover King / Queen',
                'unit' => 'pcs',
                'base_price' => 25000,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => true,
                'is_active' => true,
            ],
            [
                'category_id' => $catSatuan->id,
                'name' => 'Jas Formal Pria / Wanita',
                'unit' => 'pcs',
                'base_price' => 30000,
                'butuh_cuci' => false,
                'butuh_kering' => false,
                'butuh_setrika' => true,
                'is_active' => true,
            ],
            [
                'category_id' => $catSatuan->id,
                'name' => 'Sepatu Sneakers / Canvas',
                'unit' => 'pasang',
                'base_price' => 35000,
                'butuh_cuci' => true,
                'butuh_kering' => true,
                'butuh_setrika' => false,
                'is_active' => true,
            ],
        ];

        foreach ($services as $svc) {
            Service::firstOrCreate(
                ['name' => $svc['name']],
                $svc
            );
        }

        // 3. Multipliers
        $multipliers = [
            [
                'name' => 'Reguler (2-3 Hari)',
                'code' => 'REG',
                'multiplier' => 1.00,
                'estimated_hours' => 48,
                'is_active' => true,
            ],
            [
                'name' => 'Ekspres (1 Hari)',
                'code' => 'EXP',
                'multiplier' => 1.50,
                'estimated_hours' => 24,
                'is_active' => true,
            ],
            [
                'name' => 'Kilat (6 Jam)',
                'code' => 'KLT',
                'multiplier' => 2.00,
                'estimated_hours' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($multipliers as $m) {
            ServiceMultiplier::firstOrCreate(
                ['code' => $m['code']],
                $m
            );
        }

        // 4. Addons
        $addons = [
            ['name' => 'Parfum Lavender Premium', 'price' => 3000, 'is_active' => true],
            ['name' => 'Anti Bakteri & Anti Jamur', 'price' => 4000, 'is_active' => true],
            ['name' => 'Kantong Pelindung Vacuum', 'price' => 5000, 'is_active' => true],
        ];

        foreach ($addons as $ad) {
            Addon::firstOrCreate(
                ['name' => $ad['name']],
                $ad
            );
        }
    }
}
