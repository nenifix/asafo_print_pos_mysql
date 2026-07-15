<?php

namespace App\Console\Commands;

use App\Models\TelegramMessage;
use Illuminate\Console\Command;

class InspectTelegramIntegration extends Command
{
    protected $signature = 'asafo:inspect-telegram-integration {--all : Include all recent Telegram messages}';

    protected $description = 'Display recent gateway submissions with credentials redacted';

    public function handle(): int
    {
        TelegramMessage::latest()->limit(30)->get()->each(function (TelegramMessage $message) {
            $text = (string) $message->text;
            if (! $this->option('all') && ! preg_match('/payment|gateway|expresspay|paystack|flutterwave|merchant|checkout/i', $text)) {
                return;
            }
            $text = preg_replace('/(?i)(api[_ ]?key|secret|token|password|merchant[_ ]?(?:id|key)|client[_ ]?id|public[_ ]?key)\s*[:=]\s*\S+/', '$1: [REDACTED]', $text);
            $text = preg_replace('/\b[A-Za-z0-9_-]{28,}\b/', '[REDACTED]', $text);
            $this->line("Message {$message->id} ({$message->created_at}):\n{$text}\n");
        });

        return self::SUCCESS;
    }
}
