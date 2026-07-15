<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;

class PosMcpService
{
    /**
     * Execute the read-only MCP business-data tool used by the Developer bot.
     */
    public function query(string $question): array
    {
        $today = Order::whereDate('created_at', today());
        $month = Order::where('created_at', '>=', now()->startOfMonth());
        $normalized = mb_strtolower($question);

        $context = [
            'mcp_tool' => 'query_pos_business_data',
            'database' => 'current_laravel_pos',
            'generated_at' => now()->toIso8601String(),
            'timezone' => config('app.timezone'),
            'today' => [
                'date' => today()->toDateString(),
                'submitted_sales_count' => (clone $today)->count(),
                'submitted_sales_total' => round((float) (clone $today)->sum('total_amount'), 2),
                'paid_sales_count' => (clone $today)->where('payment_status', 'paid')->count(),
                'paid_revenue' => round((float) (clone $today)->where('payment_status', 'paid')->sum('total_amount'), 2),
                'credit_total' => round((float) (clone $today)->where('payment_status', 'credit')->sum('total_amount'), 2),
                'unpaid_total' => round((float) (clone $today)->whereIn('payment_status', ['unpaid', 'pending'])->sum('total_amount'), 2),
            ],
        ];

        if (str_contains($normalized, 'month') || str_contains($normalized, 'analytics') || str_contains($normalized, 'performance')) {
            $context['month'] = [
                'submitted_sales_count' => (clone $month)->count(),
                'submitted_sales_total' => round((float) (clone $month)->sum('total_amount'), 2),
                'paid_revenue' => round((float) (clone $month)->where('payment_status', 'paid')->sum('total_amount'), 2),
            ];
        }

        if (str_contains($normalized, 'client') || str_contains($normalized, 'customer')) {
            $context['clients'] = [
                'total' => Client::count(),
                'new_today' => Client::whereDate('created_at', today())->count(),
            ];
        }

        if (str_contains($normalized, 'latest') || str_contains($normalized, 'recent') || str_contains($normalized, 'last sale')) {
            $context['recent_sales'] = Order::with('client')->latest()->limit(10)->get()->map(fn (Order $order) => [
                'serial' => $order->serial,
                'client' => $order->client?->name ?: 'Walk-in',
                'total' => (float) $order->total_amount,
                'payment_status' => $order->payment_status,
                'submitted_at' => $order->created_at?->toIso8601String(),
            ])->all();
        }

        if (str_contains($normalized, 'material') || str_contains($normalized, 'price') || str_contains($normalized, 'product')) {
            $category = collect([
                'dtf' => ['dtf'],
                'large_format' => ['large format', 'banner', 'vinyl', 'sticker'],
                'paper' => ['paper', 'digital press', 'digital print'],
                'service' => ['service', 'design'],
            ])->first(fn (array $terms) => collect($terms)->contains(fn (string $term) => str_contains($normalized, $term)));
            $categoryName = collect([
                'dtf' => ['dtf'],
                'large_format' => ['large format', 'banner', 'vinyl', 'sticker'],
                'paper' => ['paper', 'digital press', 'digital print'],
                'service' => ['service', 'design'],
            ])->search($category, strict: true);
            preg_match('/\b(a[0-4]|\d+(?:\.\d+)?\s*[x×]\s*\d+(?:\.\d+)?)\b/i', $question, $sizeMatch);
            $size = $sizeMatch[1] ?? null;

            $materials = Material::query()->where('is_active', true)
                ->when(is_string($categoryName), fn ($query) => $query->where('category', $categoryName))
                ->when($size, fn ($query) => $query->where('name', 'like', '%'.$size.'%'))
                ->orderBy('name')->limit(20)->get(['id', 'name', 'category', 'price', 'unit']);

            $products = Product::query()->where('is_active', true)
                ->when($size, fn ($query) => $query->where('name', 'like', '%'.$size.'%'))
                ->orderBy('name')->limit(20)->get(['id', 'name', 'price', 'unit']);

            $context['catalog'] = [
                'active_materials' => Material::where('is_active', true)->count(),
                'active_products' => Product::where('is_active', true)->count(),
                'query_category' => $categoryName ?: null,
                'query_size_or_name' => $size,
                'matches' => $materials->map(fn (Material $material) => [
                    'type' => 'material',
                    'name' => $material->name,
                    'category' => $material->category,
                    'price_ghs' => (float) $material->price,
                    'unit' => $material->unit,
                    'backend_record_id' => $material->id,
                ])->concat($products->map(fn (Product $product) => [
                    'type' => 'retail_product',
                    'name' => $product->name,
                    'price_ghs' => (float) $product->price,
                    'unit' => $product->unit,
                    'backend_record_id' => $product->id,
                ]))->values()->all(),
            ];
        }

        return $context;
    }
}
