<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Dompdf\Dompdf;

class ReceiptController extends Controller
{
    public function pdf(Order $order)
    {
        $order->load(['client', 'refunds']);
        $pdf = new Dompdf;
        $pdf->loadHtml(view('receipts.pdf', compact('order'))->render());
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="asafo-receipt-'.$order->serial.'.pdf"',
        ]);
    }
}
