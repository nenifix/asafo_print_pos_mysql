<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'message', 'target_filter', 'channel', 'campaign_type', 'voucher_code', 'created_by', 'sent_count', 'failed_count', 'is_sent', 'sent_at'])]
class SmsPromotion extends Model
{
    protected function casts(): array
    {
        return ['is_sent' => 'boolean', 'sent_at' => 'datetime'];
    }

    public function logs()
    {
        return $this->hasMany(SmsLog::class, 'promotion_id');
    }
}
