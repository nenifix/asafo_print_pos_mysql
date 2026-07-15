<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ExpressPayService
{
    public function __construct(private IntegrationSettings $settings) {}

    public function initiate(Order $order): array
    {
        if (! $this->settings->enabled('expresspay')) {
            throw new RuntimeException('ExpressPay is disabled in Developer settings.');
        }
        if (in_array($order->payment_status, ['paid', 'refunded'], true)) {
            throw new RuntimeException('This sale cannot start a new online payment.');
        }

        $transaction = PaymentTransaction::create([
            'order_id' => $order->id,
            'provider' => 'expresspay',
            'status' => 'initiated',
            'amount' => $order->total_amount,
            'currency' => 'GHS',
        ]);
        [$firstName, $lastName] = $this->customerName($order);
        $email = $order->client?->email ?: "walkin-{$order->serial}@example.com";
        $response = $this->client()->asForm()->post($this->apiBase().'/api/submit.php', [
            'merchant-id' => $this->merchantId(),
            'api-key' => $this->apiKey(),
            'firstname' => $firstName,
            'lastname' => $lastName,
            'email' => $email,
            'phonenumber' => $order->client?->phone ?: '',
            'username' => $email,
            'currency' => 'GHS',
            'amount' => number_format((float) $order->total_amount, 2, '.', ''),
            'order-id' => $order->serial,
            'order-desc' => "Asafo Print POS sale {$order->serial}",
            'redirect-url' => $this->callbackBase().'/payments/expresspay/return',
            'post-url' => $this->callbackBase().'/api/payments/expresspay/postback',
        ]);
        $payload = $response->json();
        if ($response->failed() || ! is_array($payload) || (int) data_get($payload, 'status') !== 1 || ! filled(data_get($payload, 'token'))) {
            $transaction->update(['status' => 'failed', 'provider_response' => is_array($payload) ? $this->auditPayload($payload) : ['http_status' => $response->status()]]);
            throw new RuntimeException('ExpressPay initialization failed: '.(data_get($payload, 'message') ?: 'HTTP '.$response->status()));
        }

        $token = (string) data_get($payload, 'token');
        $transaction->update(['provider_token' => $token, 'status' => 'pending', 'provider_response' => $this->auditPayload($payload)]);
        $order->update(['payment_status' => 'pending', 'payment_method' => 'expresspay']);

        return [
            'checkout_url' => $this->apiBase().'/payment?token='.rawurlencode($token),
            'status' => 'pending',
            'order_id' => $order->id,
        ];
    }

    public function verify(Order $order, ?string $callbackToken = null): array
    {
        $transaction = $order->paymentTransactions()->where('provider', 'expresspay')->latest()->firstOrFail();
        $token = (string) $transaction->provider_token;
        if ($callbackToken !== null && ! hash_equals($token, $callbackToken)) {
            throw new RuntimeException('The payment callback token does not match this sale.');
        }

        $response = $this->client()->asForm()->post($this->apiBase().'/api/query.php', [
            'merchant-id' => $this->merchantId(),
            'api-key' => $this->apiKey(),
            'token' => $token,
        ]);
        $payload = $response->json();
        if ($response->failed() || ! is_array($payload)) {
            throw new RuntimeException('ExpressPay verification could not be completed.');
        }

        $result = (int) data_get($payload, 'result', 3);
        $status = match ($result) {
            1 => 'paid',
            2, 3 => 'failed',
            default => 'pending',
        };
        if ($result === 1) {
            $providerOrderId = (string) data_get($payload, 'order-id', '');
            $currency = strtoupper((string) data_get($payload, 'currency', ''));
            $amount = (float) data_get($payload, 'amount', -1);
            if (! hash_equals($order->serial, $providerOrderId) || $currency !== 'GHS' || abs($amount - (float) $order->total_amount) > 0.009) {
                $status = 'failed';
                $payload['verification-error'] = 'Order, currency or amount mismatch.';
            }
        }

        $providerTransactionId = (string) (data_get($payload, 'transaction-id') ?: data_get($payload, 'transaction_id', ''));
        $transaction->update([
            'status' => $status,
            'provider_transaction_id' => $providerTransactionId,
            'provider_response' => $this->auditPayload($payload),
            'verified_at' => now(),
        ]);
        $order->update([
            'payment_status' => $status,
            'payment_method' => 'expresspay',
            'payment_transaction_id' => $status === 'paid' ? $providerTransactionId : $order->payment_transaction_id,
        ]);

        return ['status' => $status, 'message' => (string) data_get($payload, 'result-text', ucfirst($status)), 'order_id' => $order->id];
    }

    private function customerName(Order $order): array
    {
        $parts = preg_split('/\s+/', trim($order->client?->name ?: 'Walk in'));

        return [$parts[0] ?: 'Walk', implode(' ', array_slice($parts, 1)) ?: 'Customer'];
    }

    private function apiBase(): string
    {
        return $this->settings->value('expresspay.environment', 'sandbox') === 'live'
            ? 'https://expresspaygh.com'
            : 'https://sandbox.expresspaygh.com';
    }

    private function callbackBase(): string
    {
        return rtrim((string) $this->settings->value('expresspay.callback_base_url', config('app.url')), '/');
    }

    private function merchantId(): string
    {
        $value = (string) $this->settings->value('expresspay.merchant_id');
        if ($value === '') {
            throw new RuntimeException('ExpressPay Merchant ID is not configured.');
        }

        return $value;
    }

    private function apiKey(): string
    {
        $value = (string) $this->settings->secret('expresspay.api_key');
        if ($value === '') {
            throw new RuntimeException('ExpressPay API key is not configured.');
        }

        return $value;
    }

    private function client(): PendingRequest
    {
        return Http::acceptJson()->withOptions(['verify' => base_path('../.tools/php/cacert.pem')])
            ->connectTimeout(10)->timeout(45)->retry(1, 500, throw: false);
    }

    private function auditPayload(array $payload): array
    {
        foreach (['token', 'api-key', 'card', 'cctoken'] as $sensitive) {
            if (array_key_exists($sensitive, $payload)) {
                $payload[$sensitive] = '[REDACTED]';
            }
        }

        return $payload;
    }
}
