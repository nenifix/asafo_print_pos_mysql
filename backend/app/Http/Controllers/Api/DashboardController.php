<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Order;
use App\Models\Product;

class DashboardController extends Controller
{
    public function __invoke(\Illuminate\Http\Request $request)
    {
        $base = [
            'orders' => Order::count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'recent_orders' => Order::with('client')->latest()->limit(8)->get(),
        ];
        if (in_array($request->user()->role, ['admin', 'developer'], true)) {
            $base += ['clients' => Client::count(), 'credit_orders' => Order::where('payment_status', 'credit')->count(), 'revenue' => (float) Order::where('payment_status', 'paid')->sum('total_amount'), 'low_stock' => Product::where('is_active', true)->where('stock_quantity', '<=', 5)->count()];
        }
        return response()->json($base);
    }
}
