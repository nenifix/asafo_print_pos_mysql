<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['order_id', 'message', 'attempts', 'sent_at', 'last_error'])]
class TelegramNotification extends Model
{
    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }
}
