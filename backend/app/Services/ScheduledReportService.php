<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ScheduledReportDelivery;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class ScheduledReportService
{
    public function __construct(private TelegramBotService $telegram) {}

    public function runDue(?Carbon $at = null): array
    {
        $now = ($at ?: now())->copy()->setTimezone(config('reports.timezone'));
        $results = [];
        if ($now->hour === 23) {
            $results[] = $this->sendDaily($now->copy()->startOfDay(), '23h');
        }
        if ($now->hour === 6) {
            $results[] = $this->sendDaily($now->copy()->subDay()->startOfDay(), '06h');
            if ($now->day === 1) {
                $results[] = $this->sendMonthly($now->copy()->subMonthNoOverflow()->startOfMonth());
            }
        }

        return $results;
    }

    public function sendDaily(Carbon $date, string $slot = 'manual'): array
    {
        $start = $date->copy()->startOfDay();
        $end = $date->copy()->endOfDay();
        $orders = Order::with('client')->whereBetween('created_at', [$start, $end])->get();
        $title = 'Asafo POS Daily Sales Report - '.$date->format('d M Y');
        $message = $this->formatReport('DAILY SALES REPORT', $date->format('d M Y'), $orders);

        return $this->deliver('daily:'.$date->toDateString().':'.$slot, $title, $message);
    }

    public function sendMonthly(Carbon $month): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $orders = Order::with('client')->whereBetween('created_at', [$start, $end])->get();
        $title = 'Asafo POS Monthly Sales Report - '.$month->format('F Y');
        $message = $this->formatReport('FULL MONTHLY REPORT', $month->format('F Y'), $orders);

        return $this->deliver('monthly:'.$month->format('Y-m'), $title, $message);
    }

    private function formatReport(string $heading, string $period, $orders): string
    {
        $paid = $orders->where('payment_status', 'paid');
        $credit = $orders->where('payment_status', 'credit');
        $unpaid = $orders->whereIn('payment_status', ['unpaid', 'pending']);
        $sections = ['digital' => 0, 'large_format' => 0, 'products' => 0, 'dtf' => 0, 'services' => 0];
        foreach ($orders as $order) {
            foreach (array_keys($sections) as $key) {
                $sections[$key] += (float) data_get($order->calculation_data, "totals.$key", 0);
            }
        }
        $topClients = $orders->groupBy(fn (Order $order) => $order->client?->name ?: 'Walk-in')
            ->map(fn ($clientOrders, $name) => ['name' => $name, 'total' => $clientOrders->sum('total_amount')])
            ->sortByDesc('total')->take(5)->values();

        $lines = [
            $heading,
            'Period: '.$period,
            'Generated: '.now()->setTimezone(config('reports.timezone'))->format('d M Y g:i A T'),
            '',
            'Submitted sales: '.$orders->count(),
            'Submitted total: GHS '.number_format((float) $orders->sum('total_amount'), 2),
            'Discounts: GHS '.number_format((float) $orders->sum('discount_amount'), 2),
            'Paid sales: '.$paid->count(),
            'Paid revenue: GHS '.number_format((float) $paid->sum('total_amount'), 2),
            'Credit: '.$credit->count().' / GHS '.number_format((float) $credit->sum('total_amount'), 2),
            'Unpaid or pending: '.$unpaid->count().' / GHS '.number_format((float) $unpaid->sum('total_amount'), 2),
            '',
            'BUSINESS SECTIONS',
            'Digital Press: GHS '.number_format($sections['digital'], 2),
            'Large Format: GHS '.number_format($sections['large_format'], 2),
            'Retail Items: GHS '.number_format($sections['products'], 2),
            'DTF Printing: GHS '.number_format($sections['dtf'], 2),
            'Optional Services: GHS '.number_format($sections['services'], 2),
        ];
        if ($topClients->isNotEmpty()) {
            $lines[] = '';
            $lines[] = 'TOP CLIENTS';
            foreach ($topClients as $client) {
                $lines[] = $client['name'].': GHS '.number_format((float) $client['total'], 2);
            }
        }

        return implode("\n", $lines);
    }

    private function deliver(string $reportKey, string $subject, string $message): array
    {
        return [
            'telegram' => $this->attempt($reportKey, 'telegram', 'Developer Telegram', fn () => $this->telegram->sendMessage($message)),
            'email' => $this->attempt($reportKey, 'email', config('reports.developer_email'), function () use ($subject, $message) {
                if (config('mail.default') === 'log') {
                    throw new RuntimeException('Email delivery is waiting for Developer SMTP configuration.');
                }
                Mail::raw($message, fn ($mail) => $mail->to(config('reports.developer_email'))->subject($subject));
            }),
        ];
    }

    private function attempt(string $reportKey, string $channel, string $recipient, callable $send): string
    {
        $delivery = ScheduledReportDelivery::firstOrCreate(
            ['report_key' => $reportKey, 'channel' => $channel],
            ['recipient' => $recipient],
        );
        if ($delivery->status === 'sent') {
            return 'already_sent';
        }
        if ($delivery->last_attempt_at?->gt(now()->subMinutes(10))) {
            return 'waiting_to_retry';
        }

        try {
            $delivery->update(['last_attempt_at' => now(), 'attempts' => $delivery->attempts + 1]);
            $send();
            $delivery->update(['status' => 'sent', 'sent_at' => now(), 'last_error' => null]);

            return 'sent';
        } catch (Throwable $exception) {
            $delivery->update(['status' => 'failed', 'last_error' => mb_substr($exception->getMessage(), 0, 2000)]);

            return 'failed: '.$exception->getMessage();
        }
    }
}
