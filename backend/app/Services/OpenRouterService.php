<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class OpenRouterService
{
    public function __construct(private IntegrationSettings $settings) {}

    public function model(): string
    {
        return (string) $this->settings->value('ai.model', config('services.openrouter.model'));
    }

    public function chat(string $prompt, string $system = 'You are the private Asafo Print POS developer assistant. Be concise and never reveal credentials.'): string
    {
        $providers = [
            'OpenRouter' => fn () => $this->chatOpenRouter($prompt, $system),
            'LM Studio' => fn () => $this->chatOpenAiCompatible('lm_studio', $prompt, $system),
            'Ollama' => fn () => $this->chatOpenAiCompatible('ollama', $prompt, $system),
            'llama.cpp' => fn () => $this->chatOpenAiCompatible('llama_cpp', $prompt, $system),
        ];
        $failures = [];

        foreach ($providers as $provider => $callback) {
            $setting = match ($provider) {
                'OpenRouter' => null,
                'LM Studio' => 'lm_studio',
                'Ollama' => 'ollama',
                default => 'llama_cpp',
            };
            if ($setting && ! $this->settings->enabled($setting)) {
                continue;
            }
            try {
                return $callback();
            } catch (Throwable $exception) {
                $failures[] = $provider.': '.$exception->getMessage();
            }
        }

        throw new RuntimeException('No AI provider could be reached. '.implode(' | ', $failures));
    }

    private function chatOpenRouter(string $prompt, string $system): string
    {
        $key = $this->settings->secret('ai.api_key', config('services.openrouter.key'));
        if (! filled($key)) {
            throw new RuntimeException('The OpenRouter API key is not configured.');
        }

        $response = $this->client($key)->post('https://openrouter.ai/api/v1/chat/completions', [
            'model' => $this->model(),
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.2,
            'max_tokens' => 700,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('OpenRouter request failed: '.$response->status().' '.($response->json('error.message') ?: 'Unknown error'));
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('The model returned an empty response.');
        }

        return trim($content);
    }

    public function test(): array
    {
        $reply = $this->chatOpenRouter('Reply with exactly: ASAFO AI ONLINE', 'Follow the instruction exactly.');

        return ['provider' => 'OpenRouter', 'model' => $this->model(), 'reply' => $reply];
    }

    public function testLmStudio(): array
    {
        return $this->testLocalProvider('lm_studio', 'LM Studio', 'ASAFO LM STUDIO ONLINE');
    }

    public function testOllama(): array
    {
        return $this->testLocalProvider('ollama', 'Ollama', 'ASAFO OLLAMA ONLINE');
    }

    public function testLlamaCpp(): array
    {
        return $this->testLocalProvider('llama_cpp', 'llama.cpp', 'ASAFO LLAMA CPP ONLINE');
    }

    private function testLocalProvider(string $provider, string $label, string $expected): array
    {
        $reply = $this->chatOpenAiCompatible($provider, "Reply with exactly: {$expected}", 'Follow the instruction exactly.');

        return ['provider' => $label, 'model' => $this->localModel($provider), 'reply' => $reply];
    }

    private function chatOpenAiCompatible(string $provider, string $prompt, string $system): string
    {
        $defaults = config("services.{$provider}");
        $endpoint = rtrim((string) $this->settings->value("{$provider}.endpoint", data_get($defaults, 'endpoint')), '/');
        if (! preg_match('#^https?://#i', $endpoint)) {
            throw new RuntimeException('Endpoint must start with http:// or https://.');
        }

        $client = Http::acceptJson()->connectTimeout(3)->timeout(90)->retry(1, 250, throw: false);
        $key = $this->settings->secret("{$provider}.api_key", data_get($defaults, 'key'));
        if (filled($key)) {
            $client = $client->withToken($key);
        }

        $response = $client->post($endpoint.'/chat/completions', [
            'model' => $this->localModel($provider, $client, $endpoint),
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.2,
            'max_tokens' => 700,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Request failed: '.$response->status().' '.($response->json('error.message') ?: 'Unknown error'));
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('Provider returned an empty response.');
        }

        return trim($content);
    }

    private function localModel(string $provider, ?PendingRequest $client = null, ?string $endpoint = null): string
    {
        $configured = trim((string) $this->settings->value("{$provider}.model", config("services.{$provider}.model")));
        if ($configured !== '') {
            return $configured;
        }

        if (! $client || ! $endpoint) {
            return 'auto-detect-loaded-model';
        }

        $response = $client->get($endpoint.'/models');
        $model = $response->json('data.0.id');
        if ($response->failed() || ! is_string($model) || $model === '') {
            throw new RuntimeException('No local model was found. Load a model or enter its identifier.');
        }

        return $model;
    }

    private function client(string $key): PendingRequest
    {
        return Http::acceptJson()
            ->withToken($key)
            ->withOptions(['verify' => base_path('../.tools/php/cacert.pem')])
            ->withHeaders([
                'HTTP-Referer' => config('app.url'),
                'X-OpenRouter-Title' => 'Asafo Print POS',
            ])
            ->connectTimeout(10)
            ->timeout(90)
            ->retry(2, 500, throw: false);
    }
}
