<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['client_id', 'subaccount_id', 'subtotal', 'discount_amount', 'total_amount', 'coupon_code', 'status', 'payment_status', 'payment_transaction_id', 'payment_method', 'notes', 'calculation_data', 'files'])]
class Order extends Model
{
    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->serial ??= now()->format('Ymd-His-u');
        });
    }

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2', 'calculation_data' => 'array', 'files' => 'array',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function subaccount()
    {
        return $this->belongsTo(Subaccount::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function paymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::class);
    }
}
