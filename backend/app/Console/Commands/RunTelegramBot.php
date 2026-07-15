<?php

namespace App\Console\Commands;

use App\Services\TelegramBotService;
use Illuminate\Console\Command;
use Throwable;

class RunTelegramBot extends Command
{
    protected $signature = 'asafo:telegram-bot {--once : Process one polling cycle and exit}';

    protected $description = 'Run the locked Asafo Developer Telegram bot and sale notification worker';

    public function handle(TelegramBotService $telegram): int
    {
        $lock = fopen(storage_path('framework/asafo-telegram-bot.lock'), 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            $this->warn('Another Asafo Telegram bot worker is already running.');

            return self::SUCCESS;
        }

        do {
            try {
                $processed = $telegram->pollOnce();
                if ($processed === 0) {
                    sleep(2);
                }
            } catch (Throwable $exception) {
                report($exception);
                $this->error($exception->getMessage());
                if ($this->option('once')) {
                    return self::FAILURE;
                }
                sleep(5);
            }
        } while (! $this->option('once'));

        flock($lock, LOCK_UN);
        fclose($lock);

        return self::SUCCESS;
    }
}
