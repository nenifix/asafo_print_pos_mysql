<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Services\IntegrationSettings;
use Illuminate\Console\Command;

class ConfigureDeveloperIntegrations extends Command
{
    protected $signature = 'asafo:configure-integrations';

    protected $description = 'Import server-only Developer integration defaults into encrypted application settings';

    public function handle(IntegrationSettings $secure): int
    {
        $setting = AppSetting::firstOrCreate([], ['provider_configs' => []]);
        $config = $setting->provider_configs ?? [];

        data_set($config, 'telegram.enabled', true);
        data_set($config, 'telegram.owner_id', config('services.telegram.owner_id'));
        data_set($config, 'telegram.bot_token', $secure->encrypted(config('services.telegram.bot_token')));
        data_set($config, 'ai.enabled', true);
        data_set($config, 'ai.model', config('services.openrouter.model'));
        data_set($config, 'ai.api_key', $secure->encrypted(config('services.openrouter.key')));
        data_set($config, 'mcp.enabled', true);
        data_set($config, 'mcp.endpoint', 'internal://laravel-pos');
        data_set($config, 'lm_studio.enabled', true);
        data_set($config, 'lm_studio.endpoint', config('services.lm_studio.endpoint'));
        data_set($config, 'lm_studio.model', data_get($config, 'lm_studio.model', config('services.lm_studio.model')));
        data_set($config, 'ollama.enabled', true);
        data_set($config, 'ollama.endpoint', data_get($config, 'ollama.endpoint', config('services.ollama.endpoint')));
        data_set($config, 'ollama.model', data_get($config, 'ollama.model', config('services.ollama.model')));
        data_set($config, 'llama_cpp.enabled', true);
        data_set($config, 'llama_cpp.endpoint', data_get($config, 'llama_cpp.endpoint', config('services.llama_cpp.endpoint')));
        data_set($config, 'llama_cpp.model', data_get($config, 'llama_cpp.model', config('services.llama_cpp.model')));
        $setting->update(['provider_configs' => $config]);

        $this->info('Developer AI and Telegram settings imported and encrypted.');

        return self::SUCCESS;
    }
}
