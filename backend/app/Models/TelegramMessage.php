<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['telegram_message_id', 'chat_id', 'from_user', 'text', 'is_read', 'is_replied', 'reply_text'])]
class TelegramMessage extends Model
{
    protected function casts(): array
    {
        return ['is_read' => 'boolean', 'is_replied' => 'boolean'];
    }
}
