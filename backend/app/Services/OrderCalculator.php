<?php

namespace App\Services;

use App\Models\Material;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class OrderCalculator
{
    public function calculate(array $input): array
    {
        $result = ['digital_items' => [], 'large_format_items' => [], 'products' => [], 'services' => [], 'dtf_items' => []];
        $totals = ['digital' => 0.0, 'large_format' => 0.0, 'products' => 0.0, 'services' => 0.0, 'dtf' => 0.0];

        foreach ($input['digital_items'] ?? [] as $index => $line) {
            $quantity = $this->positiveInt($line['quantity'] ?? 0, "calculation_data.digital_items.$index.quantity");
            $parts = [];
            foreach (['paper' => 'paper_id', 'finish' => 'finish_id', 'foil' => 'foil_id', 'foil_extra' => 'foil_extra_id'] as $category => $key) {
                if (! empty($line[$key])) {
                    $material = $this->material((int) $line[$key], $category, "calculation_data.digital_items.$index.$key");
                    $parts[$category] = $this->materialData($material);
                }
            }
            if (! isset($parts['paper'])) {
                throw ValidationException::withMessages(["calculation_data.digital_items.$index.paper_id" => 'A paper material is required.']);
            }
            $unitPrice = array_sum(array_map(fn ($part) => $part['price'], $parts));
            $lineTotal = $this->money($unitPrice * $quantity);
            $result['digital_items'][] = ['quantity' => $quantity, 'parts' => $parts, 'unit_price' => $this->money($unitPrice), 'line_total' => $lineTotal];
            $totals['digital'] += $lineTotal;
        }

        foreach ($input['large_format_items'] ?? [] as $index => $line) {
            $material = $this->material((int) ($line['material_id'] ?? 0), 'large_format', "calculation_data.large_format_items.$index.material_id");
            $width = $this->positiveNumber($line['width'] ?? 0, "calculation_data.large_format_items.$index.width");
            $height = $this->positiveNumber($line['height'] ?? 0, "calculation_data.large_format_items.$index.height");
            $quantity = $this->positiveInt($line['quantity'] ?? 0, "calculation_data.large_format_items.$index.quantity");
            $unit = strtolower((string) ($line['unit'] ?? 'in'));
            if (! in_array($unit, ['in', 'ft'], true)) {
                throw ValidationException::withMessages(["calculation_data.large_format_items.$index.unit" => 'Unit must be inches or feet.']);
            }
            $squareFeetEach = $unit === 'in' ? ($width / 12) * ($height / 12) : $width * $height;
            $eyelet = (bool) ($line['eyelet'] ?? false);
            $lineTotal = $this->money(($squareFeetEach * (float) $material->price * $quantity) + ($eyelet ? $quantity : 0));
            $result['large_format_items'][] = [
                'material' => $this->materialData($material), 'width' => $width, 'height' => $height,
                'unit' => $unit, 'quantity' => $quantity, 'eyelet' => $eyelet,
                'square_feet_each' => $this->money($squareFeetEach), 'line_total' => $lineTotal,
            ];
            $totals['large_format'] += $lineTotal;
        }

        foreach ($input['products'] ?? [] as $index => $line) {
            $product = Product::whereKey((int) ($line['product_id'] ?? 0))->where('is_active', true)->first();
            if (! $product) {
                throw ValidationException::withMessages(["calculation_data.products.$index.product_id" => 'The selected product is invalid or inactive.']);
            }
            $quantity = $this->positiveInt($line['quantity'] ?? 0, "calculation_data.products.$index.quantity");
            $lineTotal = $this->money((float) $product->price * $quantity);
            $result['products'][] = ['product_id' => $product->id, 'name' => $product->name, 'price' => (float) $product->price, 'quantity' => $quantity, 'line_total' => $lineTotal];
            $totals['products'] += $lineTotal;
        }

        foreach ($input['services'] ?? [] as $index => $line) {
            $service = $this->material((int) ($line['material_id'] ?? 0), 'service', "calculation_data.services.$index.material_id");
            $quantity = $this->positiveInt($line['quantity'] ?? 1, "calculation_data.services.$index.quantity");
            $lineTotal = $this->money((float) $service->price * $quantity);
            $result['services'][] = ['material_id' => $service->id, 'name' => $service->name, 'price' => (float) $service->price, 'quantity' => $quantity, 'line_total' => $lineTotal];
            $totals['services'] += $lineTotal;
        }

        foreach ($input['dtf_items'] ?? [] as $index => $line) {
            $dtf = $this->material((int) ($line['material_id'] ?? 0), 'dtf', "calculation_data.dtf_items.$index.material_id");
            $quantity = $this->positiveInt($line['quantity'] ?? 0, "calculation_data.dtf_items.$index.quantity");
            $lineTotal = $this->money((float) $dtf->price * $quantity);
            $result['dtf_items'][] = ['material_id' => $dtf->id, 'size' => $dtf->name, 'rate' => (float) $dtf->price, 'quantity' => $quantity, 'line_total' => $lineTotal];
            $totals['dtf'] += $lineTotal;
        }

        foreach ($totals as $key => $value) {
            $totals[$key] = $this->money($value);
        }
        $result['totals'] = [...$totals, 'grand' => $this->money(array_sum($totals))];

        return $result;
    }

    private function material(int $id, string $category, string $field): Material
    {
        $material = Material::whereKey($id)->where('category', $category)->where('is_active', true)->first();
        if (! $material) {
            throw ValidationException::withMessages([$field => 'The selected material is invalid or inactive.']);
        }
        return $material;
    }

    private function materialData(Material $material): array
    {
        return ['id' => $material->id, 'name' => $material->name, 'category' => $material->category, 'price' => (float) $material->price, 'unit' => $material->unit];
    }

    private function positiveInt(mixed $value, string $field): int
    {
        $value = filter_var($value, FILTER_VALIDATE_INT);
        if ($value === false || $value < 1) throw ValidationException::withMessages([$field => 'Quantity must be at least 1.']);
        return $value;
    }

    private function positiveNumber(mixed $value, string $field): float
    {
        $value = filter_var($value, FILTER_VALIDATE_FLOAT);
        if ($value === false || $value <= 0) throw ValidationException::withMessages([$field => 'Value must be greater than 0.']);
        return (float) $value;
    }

    private function nonNegativeNumber(mixed $value, string $field): float
    {
        $value = filter_var($value, FILTER_VALIDATE_FLOAT);
        if ($value === false || $value < 0) throw ValidationException::withMessages([$field => 'Value must be 0 or greater.']);
        return (float) $value;
    }

    private function money(float $value): float
    {
        return round($value, 2);
    }
}
