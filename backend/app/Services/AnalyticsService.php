<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Order;

class AnalyticsService
{
    public function snapshot(): array
    {
        $today = today();
        $monthStart = now()->startOfMonth();
        $paid = Order::where('payment_status', 'paid');
        $totalRevenue = (float) (clone $paid)->sum('total_amount');
        $orderCount = Order::count();
        $series = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = today()->subDays($daysAgo);
            return [
                'date' => $date->toDateString(), 'label' => $date->format('D'),
                'orders' => Order::whereDate('created_at', $date)->count(),
                'revenue' => (float) Order::whereDate('created_at', $date)->where('payment_status', 'paid')->sum('total_amount'),
            ];
        })->values();

        $sections = ['digital' => 0, 'large_format' => 0, 'products' => 0, 'dtf' => 0, 'services' => 0];
        Order::where('payment_status', 'paid')->get(['calculation_data'])->each(function (Order $order) use (&$sections) {
            foreach ($sections as $key => $value) {
                $sections[$key] += (float) data_get($order->calculation_data, "totals.$key", 0);
            }
        });
        foreach ($sections as $key => $value) $sections[$key] = round($value, 2);

        return [
            'generated_at' => now()->toIso8601String(),
            'today_revenue' => (float) Order::whereDate('created_at', $today)->where('payment_status', 'paid')->sum('total_amount'),
            'month_revenue' => (float) Order::where('created_at', '>=', $monthStart)->where('payment_status', 'paid')->sum('total_amount'),
            'total_revenue' => $totalRevenue,
            'today_orders' => Order::whereDate('created_at', $today)->count(),
            'month_orders' => Order::where('created_at', '>=', $monthStart)->count(),
            'total_orders' => $orderCount,
            'average_sale' => $orderCount ? round((float) Order::avg('total_amount'), 2) : 0,
            'clients' => Client::count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'credit_outstanding' => (float) Order::where('payment_status', 'credit')->sum('total_amount'),
            'seven_day_revenue' => round((float) $series->sum('revenue'), 2),
            'series' => $series,
            'sections' => $sections,
            'recent_orders' => Order::with('client')->latest()->limit(8)->get(),
        ];
    }
}
