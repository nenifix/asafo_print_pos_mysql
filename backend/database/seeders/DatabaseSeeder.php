<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Material;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(['username' => 'neni'], [
            'display_name' => 'Asafo Administrator',
            'email' => null,
            'password' => 'neni188',
            'role' => 'developer',
            'is_active' => true,
        ]);
        User::firstOrCreate(['username' => 'asafo_admin'], ['display_name' => 'Asafo Administrator', 'email' => null, 'password' => 'AsafoAdmin@2026', 'role' => 'admin', 'is_active' => true]);
        User::firstOrCreate(['username' => 'asafo_staff'], ['display_name' => 'Asafo Sales Staff', 'email' => null, 'password' => 'AsafoStaff@2026', 'role' => 'staff', 'is_active' => true]);

        $catalog = json_decode(
            file_get_contents(database_path('seed-data/default-catalog.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        foreach ($catalog['products'] as $product) {
            Product::firstOrCreate(['name' => $product['name']], [
                'price' => $product['price'],
                'stock_quantity' => $product['stock_quantity'],
                'unit' => 'each',
                'is_active' => $product['is_active'],
            ]);
        }

        foreach ($catalog['materials'] as $material) {
            Material::firstOrCreate(
                ['category' => $material['category'], 'name' => $material['name']],
                ['price' => $material['price'], 'unit' => $material['unit'], 'is_active' => $material['is_active']],
            );
        }

        AppSetting::firstOrCreate([], ['provider_configs' => []]);
    }
}
