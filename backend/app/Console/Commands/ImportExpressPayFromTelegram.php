<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\TelegramMessage;
use App\Services\IntegrationSettings;
use Illuminate\Console\Command;

class ImportExpressPayFromTelegram extends Command
{
    protected $signature = 'asafo:import-expresspay-from-telegram {--callback= : Callback base URL for this installation}';

    protected $description = 'Import the latest Telegram ExpressPay credentials into encrypted Developer settings';

    public function handle(IntegrationSettings $secure): int
    {
        $message = TelegramMessage::where('text', 'like', '%expresspaygh.com%')->latest()->first();
        if (! $message) {
            $this->error('No ExpressPay Telegram submission was found.');

            return self::FAILURE;
        }

        preg_match('/Merchant\s*ID\s*[-:=]\s*([^\s]+)/iu', (string) $message->text, $merchant);
        preg_match('/API\s*Key\s*[-:=]\s*([^\s]+)/iu', (string) $message->text, $apiKey);
        if (! filled($merchant[1] ?? null) || ! filled($apiKey[1] ?? null)) {
            $this->error('The Telegram submission did not contain both required credentials.');

            return self::FAILURE;
        }

        $setting = AppSetting::firstOrCreate([], ['provider_configs' => []]);
        $config = $setting->provider_configs ?? [];
        data_set($config, 'expresspay.enabled', true);
        data_set($config, 'expresspay.environment', 'sandbox');
        data_set($config, 'expresspay.merchant_id', trim($merchant[1]));
        data_set($config, 'expresspay.api_key', $secure->encrypted(trim($apiKey[1])));
        data_set($config, 'expresspay.callback_base_url', $this->option('callback') ?: data_get($config, 'expresspay.callback_base_url', config('app.url')));
        $setting->update(['provider_configs' => $config]);

        $this->info('ExpressPay sandbox credentials imported and encrypted.');

        return self::SUCCESS;
    }
}
