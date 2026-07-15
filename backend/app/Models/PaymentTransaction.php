<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['order_id', 'provider', 'provider_token', 'provider_transaction_id', 'status', 'amount', 'currency', 'provider_response', 'verified_at'])]
#[Hidden(['provider_token', 'provider_response'])]
class PaymentTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'provider_token' => 'encrypted',
            'amount' => 'decimal:2',
            'provider_response' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
