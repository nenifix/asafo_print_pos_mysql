<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderCalculator;
use App\Services\TelegramBotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        return Order::with(['client', 'subaccount', 'refunds'])
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()->paginate(50);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, OrderCalculator $calculator, TelegramBotService $telegram)
    {
        $data = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'subaccount_id' => ['nullable', 'exists:subaccounts,id'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['sometimes', 'in:pending,processing,completed'],
            'payment_status' => ['sometimes', 'in:unpaid,pending,credit,paid,failed,refunded'],
            'payment_method' => ['nullable', 'string', 'max:50'], 'notes' => ['nullable', 'string'],
            'calculation_data' => ['required', 'array'], 'files' => ['sometimes', 'nullable', 'array'],
        ]);
        $calculation = $calculator->calculate($data['calculation_data']);
        $subtotal = (float) $calculation['totals']['grand'];
        if ($subtotal <= 0) {
            return response()->json(['message' => 'Add at least one priced item before submitting the sale.'], 422);
        }
        $discount = min((float) ($data['discount_amount'] ?? 0), $subtotal);
        $order = Order::create([
            ...$data, 'calculation_data' => $calculation, 'subtotal' => $subtotal,
            'discount_amount' => $discount, 'total_amount' => round($subtotal - $discount, 2),
        ]);
        $telegram->queueSale($order);

        return response()->json($order->load('client'), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        return $order->load(['client', 'subaccount', 'refunds']);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order)
    {
        $order->update($this->validated($request, true));

        return $order->fresh()->load('client');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        $order->delete();

        return response()->noContent();
    }

    public function refund(Request $request, Order $order)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['nullable', 'string'],
            'method' => ['nullable', 'string', 'max:50'],
        ]);
        $refundable = (float) $order->total_amount - (float) $order->refunds()->sum('amount');
        if ((float) $data['amount'] > $refundable) {
            return response()->json(['message' => 'Refund exceeds the remaining refundable balance.'], 422);
        }

        DB::transaction(function () use ($order, $data, $request) {
            $order->refunds()->create([
                ...$data,
                'refunded_by' => $request->user()->username,
            ]);
            $order->update(['payment_status' => 'refunded']);
        });

        return $order->fresh()->load(['client', 'subaccount', 'refunds']);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $sometimes = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'client_id' => ['sometimes', 'nullable', 'exists:clients,id'],
            'subaccount_id' => ['sometimes', 'nullable', 'exists:subaccounts,id'],
            'subtotal' => [$sometimes, 'numeric', 'min:0'], 'discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'total_amount' => [$sometimes, 'numeric', 'min:0'], 'coupon_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'in:pending,processing,completed'],
            'payment_status' => ['sometimes', 'in:unpaid,pending,credit,paid,failed,refunded'],
            'payment_method' => ['sometimes', 'nullable', 'string', 'max:50'], 'notes' => ['sometimes', 'nullable', 'string'],
            'calculation_data' => ['sometimes', 'nullable', 'array'], 'files' => ['sometimes', 'nullable', 'array'],
        ]);
    }
}
