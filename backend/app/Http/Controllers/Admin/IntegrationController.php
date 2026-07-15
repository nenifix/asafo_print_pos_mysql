<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\IntegrationSettings;
use App\Services\OpenRouterService;
use App\Services\TelegramBotService;
use Illuminate\Http\Request;
use Throwable;

class IntegrationController extends Controller
{
    public function edit(IntegrationSettings $settings)
    {
        $config = $settings->all();

        return view('admin.integrations', [
            'config' => $config,
            'aiModel' => $settings->value('ai.model', config('services.openrouter.model')),
            'lmStudio' => [
                'enabled' => $settings->enabled('lm_studio'),
                'endpoint' => $settings->value('lm_studio.endpoint', config('services.lm_studio.endpoint')),
                'model' => $settings->value('lm_studio.model', config('services.lm_studio.model')),
            ],
            'ollama' => [
                'enabled' => $settings->enabled('ollama'),
                'endpoint' => $settings->value('ollama.endpoint', config('services.ollama.endpoint')),
                'model' => $settings->value('ollama.model', config('services.ollama.model')),
            ],
            'llamaCpp' => [
                'enabled' => $settings->enabled('llama_cpp'),
                'endpoint' => $settings->value('llama_cpp.endpoint', config('services.llama_cpp.endpoint')),
                'model' => $settings->value('llama_cpp.model', config('services.llama_cpp.model')),
            ],
            'secretStatus' => [
                'ai' => filled($settings->secret('ai.api_key', config('services.openrouter.key'))),
                'telegram' => filled($settings->secret('telegram.bot_token', config('services.telegram.bot_token'))),
                'lm_studio' => filled($settings->secret('lm_studio.api_key', config('services.lm_studio.key'))),
                'ollama' => filled($settings->secret('ollama.api_key', config('services.ollama.key'))),
                'llama_cpp' => filled($settings->secret('llama_cpp.api_key', config('services.llama_cpp.key'))),
                'expresspay' => filled($settings->secret('expresspay.api_key')),
            ],
        ]);
    }

    public function update(Request $request, IntegrationSettings $settings)
    {
        $data = $request->validate([
            'mcp_endpoint' => ['nullable', 'string', 'max:500'], 'api_key' => ['nullable', 'string', 'max:1000'],
            'telegram_bot_token' => ['nullable', 'string', 'max:500'], 'telegram_user_id' => ['nullable', 'string', 'max:100'],
            'ai_model' => ['required', 'string', 'max:255'], 'ai_api_key' => ['nullable', 'string', 'max:1000'],
            'lm_studio_endpoint' => ['required', 'url', 'max:500'], 'lm_studio_model' => ['nullable', 'string', 'max:255'],
            'lm_studio_api_key' => ['nullable', 'string', 'max:1000'],
            'ollama_endpoint' => ['required', 'url', 'max:500'], 'ollama_model' => ['nullable', 'string', 'max:255'],
            'ollama_api_key' => ['nullable', 'string', 'max:1000'],
            'llama_cpp_endpoint' => ['required', 'url', 'max:500'], 'llama_cpp_model' => ['nullable', 'string', 'max:255'],
            'llama_cpp_api_key' => ['nullable', 'string', 'max:1000'],
            'expresspay_merchant_id' => ['nullable', 'string', 'max:256'], 'expresspay_api_key' => ['nullable', 'string', 'max:1000'],
            'expresspay_environment' => ['required', 'in:sandbox,live'], 'expresspay_callback_base_url' => ['required', 'url', 'max:500'],
            'sms_provider' => ['nullable', 'string', 'max:100'],
            'sms_api_key' => ['nullable', 'string', 'max:1000'], 'a2a_endpoint' => ['nullable', 'string', 'max:500'], 'a2a_key' => ['nullable', 'string', 'max:1000'],
        ]);
        $existing = $settings->all();
        $secret = function (string $input, string $path) use ($data, $existing, $settings) {
            return filled($data[$input] ?? null) ? $settings->encrypted($data[$input]) : data_get($existing, $path);
        };
        $setting = AppSetting::firstOrCreate([], ['provider_configs' => []]);
        $setting->update(['provider_configs' => [
            'mcp' => ['enabled' => $request->boolean('mcp_enabled'), 'endpoint' => $data['mcp_endpoint'] ?? ''],
            'cli' => ['enabled' => $request->boolean('cli_enabled')],
            'api' => ['enabled' => $request->boolean('api_enabled'), 'key' => $secret('api_key', 'api.key')],
            'telegram' => ['enabled' => $request->boolean('telegram_enabled'), 'bot_token' => $secret('telegram_bot_token', 'telegram.bot_token'), 'owner_id' => $data['telegram_user_id'] ?? config('services.telegram.owner_id')],
            'ai' => ['enabled' => true, 'model' => $data['ai_model'], 'api_key' => $secret('ai_api_key', 'ai.api_key')],
            'lm_studio' => ['enabled' => $request->boolean('lm_studio_enabled'), 'endpoint' => rtrim($data['lm_studio_endpoint'], '/'), 'model' => $data['lm_studio_model'] ?? '', 'api_key' => $secret('lm_studio_api_key', 'lm_studio.api_key')],
            'ollama' => ['enabled' => $request->boolean('ollama_enabled'), 'endpoint' => rtrim($data['ollama_endpoint'], '/'), 'model' => $data['ollama_model'] ?? '', 'api_key' => $secret('ollama_api_key', 'ollama.api_key')],
            'llama_cpp' => ['enabled' => $request->boolean('llama_cpp_enabled'), 'endpoint' => rtrim($data['llama_cpp_endpoint'], '/'), 'model' => $data['llama_cpp_model'] ?? '', 'api_key' => $secret('llama_cpp_api_key', 'llama_cpp.api_key')],
            'expresspay' => [
                'enabled' => $request->boolean('expresspay_enabled'),
                'environment' => $data['expresspay_environment'],
                'merchant_id' => $data['expresspay_merchant_id'] ?? '',
                'api_key' => $secret('expresspay_api_key', 'expresspay.api_key'),
                'callback_base_url' => rtrim($data['expresspay_callback_base_url'], '/'),
            ],
            'sms' => ['enabled' => $request->boolean('sms_enabled'), 'provider' => $data['sms_provider'] ?? '', 'api_key' => $secret('sms_api_key', 'sms.api_key')],
            'a2a' => ['enabled' => $request->boolean('a2a_enabled'), 'endpoint' => $data['a2a_endpoint'] ?? '', 'key' => $secret('a2a_key', 'a2a.key')],
        ]]);

        return back()->with('status', 'Developer integration settings saved.');
    }

    public function testAi(OpenRouterService $ai)
    {
        try {
            $result = $ai->test();

            return back()->with('status', "AI connected using {$result['model']}. Reply: {$result['reply']}");
        } catch (Throwable $exception) {
            return back()->withErrors(['integration' => $exception->getMessage()]);
        }
    }

    public function testTelegram(TelegramBotService $telegram)
    {
        try {
            $result = $telegram->test();

            return back()->with('status', "Telegram connected to @{$result['username']}. A test message was sent.");
        } catch (Throwable $exception) {
            return back()->withErrors(['integration' => $exception->getMessage()]);
        }
    }

    public function testLmStudio(OpenRouterService $ai)
    {
        try {
            $result = $ai->testLmStudio();

            return back()->with('status', "LM Studio connected using {$result['model']}. Reply: {$result['reply']}");
        } catch (Throwable $exception) {
            return back()->withErrors(['integration' => $exception->getMessage()]);
        }
    }

    public function testOllama(OpenRouterService $ai)
    {
        try {
            $result = $ai->testOllama();

            return back()->with('status', "Ollama connected using {$result['model']}. Reply: {$result['reply']}");
        } catch (Throwable $exception) {
            return back()->withErrors(['integration' => $exception->getMessage()]);
        }
    }

    public function testLlamaCpp(OpenRouterService $ai)
    {
        try {
            $result = $ai->testLlamaCpp();

            return back()->with('status', "llama.cpp connected using {$result['model']}. Reply: {$result['reply']}");
        } catch (Throwable $exception) {
            return back()->withErrors(['integration' => $exception->getMessage()]);
        }
    }
}
