<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['promotion_id', 'client_id', 'phone', 'destination', 'channel', 'message', 'status', 'error'])]
class SmsLog extends Model
{
    public function promotion()
    {
        return $this->belongsTo(SmsPromotion::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
