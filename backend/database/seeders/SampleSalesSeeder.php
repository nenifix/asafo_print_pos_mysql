<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SampleSalesSeeder extends Seeder
{
    public function run(): void
    {
        $calculator = app(OrderCalculator::class);
        $sampleService = Material::updateOrCreate(
            ['category' => 'service', 'name' => 'Sample Design Service'],
            ['price' => 25, 'unit' => 'per job', 'is_active' => true],
        );

        $paperA4 = Material::where(['category' => 'paper', 'name' => 'A4 Bond Paper'])->firstOrFail();
        $paperA3 = Material::where(['category' => 'paper', 'name' => 'A3 Bond Paper'])->firstOrFail();
        $gloss = Material::where(['category' => 'finish', 'name' => 'Gloss'])->firstOrFail();
        $gold = Material::where(['category' => 'foil', 'name' => 'Gold'])->firstOrFail();
        $flexy = Material::where(['category' => 'large_format', 'name' => 'Flexy Banner'])->firstOrFail();
        $sticker = Material::where(['category' => 'large_format', 'name' => 'Sticker SAV'])->firstOrFail();
        $dtfA4 = Material::where(['category' => 'dtf', 'name' => 'A4'])->firstOrFail();
        $tshirt = Product::where('name', 'T-Shirt')->firstOrFail();

        $samples = [
            [
                'client' => ['name' => 'SAMPLE - Adom Ventures', 'email' => 'sample.adom@asafo.test', 'phone' => '0244001001', 'location' => 'Accra'],
                'marker' => 'SAMPLE SALE 1 - DIGITAL PRESS AND SERVICE',
                'discount' => 0,
                'calculation' => [
                    'digital_items' => [['paper_id' => $paperA4->id, 'finish_id' => $gloss->id, 'foil_id' => $gold->id, 'quantity' => 10]],
                    'services' => [['material_id' => $sampleService->id, 'quantity' => 1]],
                ],
            ],
            [
                'client' => ['name' => 'SAMPLE - Coastal Events', 'email' => 'sample.coastal@asafo.test', 'phone' => '0244001002', 'location' => 'Tema'],
                'marker' => 'SAMPLE SALE 2 - LARGE FORMAT INCHES AND FEET',
                'discount' => 0,
                'calculation' => [
                    'large_format_items' => [
                        ['material_id' => $flexy->id, 'width' => 24, 'height' => 36, 'unit' => 'in', 'quantity' => 2, 'eyelet' => true],
                        ['material_id' => $sticker->id, 'width' => 3, 'height' => 5, 'unit' => 'ft', 'quantity' => 1, 'eyelet' => false],
                    ],
                ],
            ],
            [
                'client' => ['name' => 'SAMPLE - Bright Future Academy', 'email' => 'sample.brightfuture@asafo.test', 'phone' => '0244001003', 'location' => 'Kasoa'],
                'marker' => 'SAMPLE SALE 3 - COMBINED DIGITAL RETAIL DTF SERVICE',
                'discount' => 10,
                'calculation' => [
                    'digital_items' => [['paper_id' => $paperA3->id, 'quantity' => 20]],
                    'products' => [['product_id' => $tshirt->id, 'quantity' => 3]],
                    'dtf_items' => [['material_id' => $dtfA4->id, 'quantity' => 6]],
                    'services' => [['material_id' => $sampleService->id, 'quantity' => 1]],
                ],
            ],
        ];

        DB::transaction(function () use ($samples, $calculator) {
            foreach ($samples as $sample) {
                $client = Client::updateOrCreate(['email' => $sample['client']['email']], $sample['client']);
                if (Order::where('notes', $sample['marker'])->exists()) continue;
                $calculation = $calculator->calculate($sample['calculation']);
                $subtotal = (float) $calculation['totals']['grand'];
                Order::create([
                    'client_id' => $client->id, 'subtotal' => $subtotal,
                    'discount_amount' => $sample['discount'], 'total_amount' => $subtotal - $sample['discount'],
                    'status' => 'completed', 'payment_status' => 'paid', 'payment_method' => 'cash',
                    'notes' => $sample['marker'], 'calculation_data' => $calculation, 'files' => [],
                ]);
            }
        });
    }
}
