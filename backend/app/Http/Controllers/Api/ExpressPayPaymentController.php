<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ExpressPayService;
use Illuminate\Http\Request;
use Throwable;

class ExpressPayPaymentController extends Controller
{
    public function initiate(Order $order, ExpressPayService $expressPay)
    {
        return response()->json($expressPay->initiate($order));
    }

    public function verify(Order $order, ExpressPayService $expressPay)
    {
        return response()->json($expressPay->verify($order));
    }

    public function postback(Request $request, ExpressPayService $expressPay)
    {
        try {
            $order = Order::where('serial', (string) $request->input('order-id'))->firstOrFail();
            $result = $expressPay->verify($order, (string) $request->input('token'));

            return response()->json(['received' => true, 'status' => $result['status']]);
        } catch (Throwable) {
            // ExpressPay requires an immediate HTTP 200 response. A failed or
            // forged callback never marks an order paid because verify() queries
            // ExpressPay directly and validates order, currency and amount.
            return response()->json(['received' => true, 'status' => 'not_verified']);
        }
    }

    public function callback(Request $request, ExpressPayService $expressPay)
    {
        $order = Order::where('serial', (string) $request->input('order-id'))->firstOrFail();
        try {
            $result = $expressPay->verify($order, (string) $request->input('token'));
            $status = $result['status'];
        } catch (Throwable) {
            $status = 'verification_error';
        }

        return redirect()->away(rtrim(config('app.frontend_url'), '/')."/orders/{$order->id}?payment={$status}");
    }
}
