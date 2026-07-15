<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Order;
use App\Models\TelegramMessage;
use App\Models\TelegramNotification;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class TelegramBotService
{
    public function __construct(
        private IntegrationSettings $settings,
        private OpenRouterService $ai,
        private AnalyticsService $analytics,
        private PosMcpService $mcp,
        private DeveloperCommandService $developerCommands,
    ) {}

    public function isConfigured(): bool
    {
        return filled($this->token()) && filled($this->ownerId());
    }

    public function queueSale(Order $order): void
    {
        $order->loadMissing('client');
        $client = $order->client?->name ?: 'Walk-in customer';
        $message = "NEW ASAFO POS SALE\n"
            ."Serial: {$order->serial}\n"
            ."Client: {$client}\n"
            .'Subtotal: GHS '.number_format((float) $order->subtotal, 2)."\n"
            .'Discount: GHS '.number_format((float) $order->discount_amount, 2)."\n"
            .'Total: GHS '.number_format((float) $order->total_amount, 2)."\n"
            .'Payment: '.strtoupper((string) $order->payment_status)."\n"
            .'Submitted: '.$order->created_at?->format('Y-m-d H:i:s');

        TelegramNotification::create(['order_id' => $order->id, 'message' => $message]);
    }

    public function flushNotifications(int $limit = 10): int
    {
        if (! $this->enabled()) {
            return 0;
        }

        $sent = 0;
        TelegramNotification::whereNull('sent_at')->where('attempts', '<', 10)->oldest()->limit($limit)->get()
            ->each(function (TelegramNotification $notification) use (&$sent) {
                try {
                    $this->sendMessage($notification->message);
                    $notification->update(['sent_at' => now(), 'last_error' => null, 'attempts' => $notification->attempts + 1]);
                    $sent++;
                } catch (Throwable $exception) {
                    $notification->update(['attempts' => $notification->attempts + 1, 'last_error' => mb_substr($exception->getMessage(), 0, 1000)]);
                }
            });

        return $sent;
    }

    public function pollOnce(): int
    {
        if (! $this->enabled()) {
            return 0;
        }

        $this->flushNotifications();
        $offset = (int) Cache::get('telegram_update_offset', 0);
        $response = $this->request('GET', 'getUpdates', ['query' => ['offset' => $offset, 'timeout' => 20, 'allowed_updates' => json_encode(['message'])]]);
        $this->ensureOk($response->status(), $response->json());
        $updates = $response->json('result', []);

        foreach ($updates as $update) {
            Cache::forever('telegram_update_offset', ((int) ($update['update_id'] ?? 0)) + 1);
            $message = $update['message'] ?? null;
            if (! is_array($message) || ! isset($message['chat']['id'])) {
                continue;
            }

            $chatId = (string) $message['chat']['id'];
            $text = trim((string) ($message['text'] ?? ''));
            TelegramMessage::updateOrCreate(
                ['telegram_message_id' => $message['message_id'] ?? null],
                ['chat_id' => $chatId, 'from_user' => (string) data_get($message, 'from.username', ''), 'text' => $text, 'is_read' => true],
            );

            if (! hash_equals($this->ownerId(), $chatId)) {
                continue;
            }

            $reply = $this->answerDeveloperMessage($text, isset($message['message_id']) ? (int) $message['message_id'] : null);
            $this->sendMessage($reply, $chatId);
            TelegramMessage::where('telegram_message_id', $message['message_id'] ?? null)->update(['is_replied' => true, 'reply_text' => $reply]);
        }

        return count($updates);
    }

    public function test(): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Telegram token and Developer user ID are not configured.');
        }

        $response = $this->request('GET', 'getMe');
        $this->ensureOk($response->status(), $response->json());
        $this->sendMessage('Asafo Print POS backend is connected. Sale alerts and Developer commands are online.');

        return ['username' => (string) $response->json('result.username')];
    }

    public function sendMessage(string $message, ?string $chatId = null): void
    {
        $response = $this->request('POST', 'sendMessage', ['json' => [
            'chat_id' => $chatId ?: $this->ownerId(),
            'text' => mb_substr($message, 0, 4000),
            'disable_web_page_preview' => true,
        ]]);
        $this->ensureOk($response->status(), $response->json());
    }

    private function handleCommand(string $text, ?int $telegramMessageId = null): string
    {
        [$command, $argument] = array_pad(preg_split('/\s+/', $text, 2), 2, '');
        $command = strtolower(explode('@', $command)[0]);

        return match ($command) {
            '/start', '/help' => "ASAFO DEVELOPER BOT\n/help - commands\n/today - today's sales\n/sales [1-10] - latest sales\n/sale SERIAL - sale details\n/analytics - business summary\n/clients - client count\n/health - API, MCP, CLI and A2A status\n/ask QUESTION - ask the configured AI\n/change REQUEST - approved instant backend action\nExample: change price for Design to 188 GHS\n/bug DESCRIPTION - AI bug diagnosis\n/maintenance clear-cache - safe cache repair",
            '/today' => $this->todaySummary(),
            '/sales' => $this->latestSales($argument),
            '/sale' => $this->saleDetails($argument),
            '/analytics' => $this->analyticsSummary(),
            '/clients' => 'Clients: '.Client::count(),
            '/health', '/api', '/mcp', '/cli', '/a2a' => $this->healthSummary(),
            '/ask' => $this->askAi($argument, false),
            '/change' => $this->developerCommands->execute($argument, $telegramMessageId),
            '/bug' => $this->askAi($argument, true),
            '/maintenance' => $this->maintenance($argument),
            default => str_starts_with($command, '/')
                ? 'Unknown command. Send /help.'
                : ($this->developerCommands->supports($text)
                    ? $this->developerCommands->execute($text, $telegramMessageId)
                    : $this->askAi($text, false)),
        };
    }

    public function answerDeveloperMessage(string $text, ?int $telegramMessageId = null): string
    {
        try {
            return $this->handleCommand(trim($text), $telegramMessageId);
        } catch (Throwable $exception) {
            return 'I could not answer from the live POS data: '.$exception->getMessage();
        }
    }

    private function todaySummary(): string
    {
        $orders = Order::whereDate('created_at', today());

        return "TODAY\nSales: {$orders->count()}\nRevenue: GHS ".number_format((float) $orders->sum('total_amount'), 2);
    }

    private function latestSales(string $argument): string
    {
        $limit = max(1, min(10, (int) ($argument ?: 5)));
        $rows = Order::with('client')->latest()->limit($limit)->get()->map(
            fn (Order $order) => $order->serial.' | '.($order->client?->name ?: 'Walk-in').' | GHS '.number_format((float) $order->total_amount, 2),
        );

        return "LATEST SALES\n".($rows->isEmpty() ? 'No sales found.' : $rows->implode("\n"));
    }

    private function saleDetails(string $serial): string
    {
        $order = Order::with('client')->where('serial', trim($serial))->first();
        if (! $order) {
            return 'Sale not found. Use /sale followed by the full serial.';
        }

        return "SALE {$order->serial}\nClient: ".($order->client?->name ?: 'Walk-in')."\nTotal: GHS ".number_format((float) $order->total_amount, 2)."\nStatus: {$order->status}\nPayment: {$order->payment_status}\nDate: {$order->created_at}";
    }

    private function analyticsSummary(): string
    {
        $data = $this->analytics->snapshot();

        return "BUSINESS ANALYTICS\nToday sales: ".data_get($data, 'today_orders', 0)
            .' | Paid revenue GHS '.number_format((float) data_get($data, 'today_revenue', 0), 2)
            ."\nAll sales: ".Order::count().' | GHS '.number_format((float) Order::sum('total_amount'), 2)
            ."\nClients: ".Client::count();
    }

    private function healthSummary(): string
    {
        $status = fn (string $name, bool $default = false) => strtoupper($name).': '.($this->settings->enabled($name, $default) ? 'ENABLED' : 'DISABLED');

        return "ASAFO INTEGRATIONS\nAPI: ONLINE\n"
            .$status('mcp')."\n".$status('cli')."\n".$status('a2a')."\n"
            .'TELEGRAM: ONLINE'."\nMCP DATA QUERY: ONLINE\nAI MODEL: ".$this->ai->model()
            ."\nFALLBACK 1 LM STUDIO: ".($this->settings->enabled('lm_studio') ? 'ENABLED' : 'DISABLED')
            ."\nFALLBACK 2 OLLAMA: ".($this->settings->enabled('ollama') ? 'ENABLED' : 'DISABLED')
            ."\nFALLBACK 3 LLAMA.CPP: ".($this->settings->enabled('llama_cpp') ? 'ENABLED' : 'DISABLED');
    }

    private function askAi(string $question, bool $bug): string
    {
        if ($question === '') {
            return $bug ? 'Usage: /bug describe the problem' : 'Usage: /ask your question';
        }
        $context = $this->mcp->query($question);
        $matches = collect(data_get($context, 'catalog.matches', []));
        if (! $bug && str_contains(mb_strtolower($question), 'price')) {
            $normalizedQuestion = preg_replace('/[^a-z0-9]+/', '', mb_strtolower($question));
            $exactMatches = $matches->filter(function (array $item) use ($normalizedQuestion) {
                $normalizedName = preg_replace('/[^a-z0-9]+/', '', mb_strtolower((string) ($item['name'] ?? '')));

                return $normalizedName !== '' && str_contains($normalizedQuestion, $normalizedName);
            });
            if ($exactMatches->isNotEmpty()) {
                return $exactMatches->map(
                    fn (array $item) => ($item['name'] ?? 'Item').': GHS '.number_format((float) ($item['price_ghs'] ?? 0), 2),
                )->implode("\n");
            }
        }
        $system = $bug
            ? 'You diagnose Asafo Print POS bugs. Give a safe, concise diagnosis and proposed fix. Never provide or request secrets. You cannot directly edit files; say that local Developer approval is required before code changes.'
            : 'You are the private Asafo Print POS business assistant. A read-only MCP tool already queried the current POS database. Answer strictly from the MCP result. State the date and distinguish submitted sales total from paid revenue when relevant. Never reveal credentials or invent records.';

        $reply = $this->ai->chat("MCP tool result:\n".json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n\nDeveloper request:\n{$question}", $system);
        if ($matches->isNotEmpty()) {
            $verified = $matches->take(10)->map(fn (array $item) => ($item['name'] ?? 'Item').' '.strtoupper((string) ($item['category'] ?? $item['type'] ?? '')).': GHS '.number_format((float) ($item['price_ghs'] ?? 0), 2).' '.($item['unit'] ?? ''));

            return "VERIFIED BACKEND PRICE\n".$verified->implode("\n")."\n\n".$reply;
        }

        return $reply;
    }

    private function maintenance(string $argument): string
    {
        if (trim(strtolower($argument)) !== 'clear-cache') {
            return 'Allowed maintenance command: /maintenance clear-cache';
        }
        Cache::flush();

        return 'Application cache cleared safely. The POS database and sales were not changed.';
    }

    private function enabled(): bool
    {
        return $this->settings->enabled('telegram', $this->isConfigured()) && $this->isConfigured();
    }

    private function token(): string
    {
        return (string) $this->settings->secret('telegram.bot_token', config('services.telegram.bot_token'));
    }

    private function ownerId(): string
    {
        return (string) $this->settings->value('telegram.owner_id', config('services.telegram.owner_id'));
    }

    private function client(): PendingRequest
    {
        if (! filled($this->token())) {
            throw new RuntimeException('Telegram bot token is not configured.');
        }

        return Http::baseUrl('https://api.telegram.org/bot'.$this->token().'/')
            ->withOptions(['verify' => base_path('../.tools/php/cacert.pem')])
            ->acceptJson()->connectTimeout(10)->timeout(30)->retry(2, 500, throw: false);
    }

    private function request(string $method, string $endpoint, array $options = [])
    {
        try {
            return $this->client()->send($method, $endpoint, $options);
        } catch (Throwable) {
            // Telegram embeds the bot token in its URL, so never bubble up the raw
            // transport exception where the URL could be rendered or logged.
            throw new RuntimeException('Telegram connection failed securely. Check the internet connection and certificate bundle.');
        }
    }

    private function ensureOk(int $status, mixed $payload): void
    {
        if ($status >= 400 || ! data_get($payload, 'ok', false)) {
            throw new RuntimeException('Telegram request failed: '.$status.' '.data_get($payload, 'description', 'Unknown error'));
        }
    }
}
