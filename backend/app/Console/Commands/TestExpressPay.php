<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\ExpressPayService;
use App\Services\IntegrationSettings;
use Illuminate\Console\Command;
use Throwable;

class TestExpressPay extends Command
{
    protected $signature = 'asafo:test-expresspay';

    protected $description = 'Create and remove a GHS 1 sandbox checkout to verify ExpressPay credentials';

    public function handle(ExpressPayService $expressPay, IntegrationSettings $settings): int
    {
        if ($settings->value('expresspay.environment') !== 'sandbox') {
            $this->error('Connection testing is blocked outside the sandbox environment.');

            return self::FAILURE;
        }

        $order = Order::create([
            'subtotal' => 1,
            'total_amount' => 1,
            'payment_status' => 'unpaid',
            'notes' => 'Temporary ExpressPay sandbox connection test',
        ]);

        try {
            $session = $expressPay->initiate($order);
            if (! str_starts_with($session['checkout_url'], 'https://sandbox.expresspaygh.com/')) {
                throw new \RuntimeException('ExpressPay returned an unexpected checkout URL.');
            }
            $this->info('ExpressPay sandbox checkout initialized successfully.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            $order->delete();
        }
    }
}
