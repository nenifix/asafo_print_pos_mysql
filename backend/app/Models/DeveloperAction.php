<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['telegram_message_id', 'action', 'target_type', 'target_id', 'before_state', 'after_state', 'requested_text', 'status'])]
class DeveloperAction extends Model
{
    protected function casts(): array
    {
        return ['before_state' => 'array', 'after_state' => 'array'];
    }
}
