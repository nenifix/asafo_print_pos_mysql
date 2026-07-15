<?php

namespace App\Services;

use App\Models\DeveloperAction;
use App\Models\Material;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DeveloperCommandService
{
    public function __construct(private OpenRouterService $ai) {}

    public function supports(string $text): bool
    {
        return (bool) preg_match('/\b(change|set|update)\b.*\bprice\b|\bprice\b.*\b(to|=)\b/i', $text);
    }

    public function execute(string $text, ?int $telegramMessageId = null): string
    {
        if ($telegramMessageId && ($existing = DeveloperAction::where('telegram_message_id', $telegramMessageId)->first())) {
            return "ALREADY APPLIED\n".data_get($existing->after_state, 'name', 'Item').': GHS '.number_format((float) data_get($existing->after_state, 'price', 0), 2);
        }
        $catalog = [
            'materials' => Material::where('is_active', true)->get(['id', 'name', 'category', 'price'])->toArray(),
            'products' => Product::where('is_active', true)->get(['id', 'name', 'price'])->toArray(),
        ];
        $system = <<<'PROMPT'
You translate an authorized Asafo POS Developer request into exactly one JSON object. Never return markdown.
Allowed schema: {"action":"update_price","target_type":"material|product","target_id":123,"new_price":12.50}
Select only an exact catalog item clearly named by the request. If uncertain return {"action":"none"}.
PROMPT;
        try {
            $reply = $this->ai->chat("Catalog:\n".json_encode($catalog, JSON_UNESCAPED_SLASHES)."\n\nDeveloper request:\n{$text}", $system);
            $action = $this->decodeJson($reply);
        } catch (\Throwable) {
            $action = ['action' => 'none'];
        }
        if (($action['action'] ?? null) !== 'update_price') {
            $action = $this->exactPriceAction($text, $catalog);
        }
        if (($action['action'] ?? null) !== 'update_price') {
            throw new RuntimeException('No safe, supported price change was identified. Name one exact item and the new price.');
        }

        $targetType = (string) ($action['target_type'] ?? '');
        $target = match ($targetType) {
            'material' => Material::find($action['target_id'] ?? 0),
            'product' => Product::find($action['target_id'] ?? 0),
            default => null,
        };
        $price = filter_var($action['new_price'] ?? null, FILTER_VALIDATE_FLOAT);
        if (! $target || $price === false || $price < 0 || $price > 1000000) {
            throw new RuntimeException('The requested target or price failed validation.');
        }
        if (! str_contains($this->normalize($text), $this->normalize((string) $target->name))) {
            throw new RuntimeException('The item selected by AI was not explicitly named in your command, so nothing was changed.');
        }

        $oldPrice = (float) $target->price;
        DB::transaction(function () use ($target, $price, $targetType, $text, $telegramMessageId, $oldPrice) {
            $target->update(['price' => round((float) $price, 2)]);
            DeveloperAction::create([
                'telegram_message_id' => $telegramMessageId,
                'action' => 'update_price',
                'target_type' => $targetType,
                'target_id' => $target->id,
                'before_state' => ['name' => $target->name, 'price' => $oldPrice],
                'after_state' => ['name' => $target->name, 'price' => round((float) $price, 2)],
                'requested_text' => $text,
            ]);
        });

        return "BACKEND PRICE UPDATED\n{$target->name}: GHS ".number_format($oldPrice, 2).' → GHS '.number_format((float) $price, 2)."\nThis action was recorded in the Developer audit log.";
    }

    private function exactPriceAction(string $text, array $catalog): array
    {
        if (! preg_match('/\b(?:to|=)\s*(?:ghs\s*)?([0-9][0-9,]*(?:\.[0-9]{1,2})?)(?:\s*ghs)?\b/i', $text, $priceMatch)) {
            return ['action' => 'none'];
        }

        $normalizedText = $this->normalize($text);
        $matches = [];
        foreach (['materials' => 'material', 'products' => 'product'] as $group => $type) {
            foreach ($catalog[$group] as $item) {
                $normalizedName = $this->normalize((string) $item['name']);
                if ($normalizedName !== '' && str_contains($normalizedText, $normalizedName)) {
                    $matches[] = ['type' => $type, 'item' => $item, 'length' => strlen($normalizedName)];
                }
            }
        }

        if ($matches === []) {
            return ['action' => 'none'];
        }
        usort($matches, fn (array $a, array $b) => $b['length'] <=> $a['length']);
        if (isset($matches[1]) && $matches[0]['length'] === $matches[1]['length']) {
            return ['action' => 'none'];
        }

        return [
            'action' => 'update_price',
            'target_type' => $matches[0]['type'],
            'target_id' => $matches[0]['item']['id'],
            'new_price' => (float) str_replace(',', '', $priceMatch[1]),
        ];
    }

    private function decodeJson(string $reply): array
    {
        $start = strpos($reply, '{');
        $end = strrpos($reply, '}');
        if ($start === false || $end === false || $end < $start) {
            throw new RuntimeException('OpenRouter did not return a valid action.');
        }
        $decoded = json_decode(substr($reply, $start, $end - $start + 1), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('OpenRouter returned an invalid action format.');
        }

        return $decoded;
    }

    private function normalize(string $value): string
    {
        return preg_replace('/[^a-z0-9]+/', '', mb_strtolower($value));
    }
}
