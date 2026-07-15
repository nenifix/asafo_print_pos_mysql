<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['report_key', 'channel', 'recipient', 'status', 'attempts', 'last_error', 'last_attempt_at', 'sent_at'])]
class ScheduledReportDelivery extends Model
{
    protected function casts(): array
    {
        return ['last_attempt_at' => 'datetime', 'sent_at' => 'datetime'];
    }
}
