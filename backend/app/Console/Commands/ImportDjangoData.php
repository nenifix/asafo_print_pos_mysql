<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PDO;

class ImportDjangoData extends Command
{
    protected $signature = 'asafo:import-django {database : Path to the old database.sqlite} {--fresh : Rebuild and seed the target database first}';

    protected $description = 'Import Asafo POS business data from the legacy Django SQLite database';

    public function handle(): int
    {
        $path = realpath($this->argument('database'));
        if (! $path || ! is_file($path)) {
            $this->error('The legacy SQLite database was not found.');

            return self::FAILURE;
        }
        if ($this->option('fresh')) {
            if (! $this->confirm('This will erase the configured target database. Continue?')) {
                return self::FAILURE;
            }
            Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
            $this->line(Artisan::output());
        }

        $legacy = new PDO('sqlite:'.$path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $hasTable = fn (string $table) => (bool) $legacy->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name=".$legacy->quote($table))->fetchColumn();
        $rows = fn (string $table) => $hasTable($table) ? $legacy->query("SELECT * FROM {$table}")->fetchAll() : [];
        $v = fn (array $row, string $key, mixed $default = null) => array_key_exists($key, $row) ? $row[$key] : $default;

        DB::transaction(function () use ($rows, $v) {
            foreach ($rows('core_client') as $r) {
                DB::table('clients')->updateOrInsert(['id' => $r['id']], [
                    'name' => $r['name'], 'email' => $r['email'], 'phone' => $v($r, 'phone', ''),
                    'location' => $v($r, 'location', ''), 'website' => $v($r, 'website', ''), 'notes' => $v($r, 'notes'),
                    'created_at' => $v($r, 'created_at', now()), 'updated_at' => $v($r, 'updated_at', now()),
                ]);
            }
            foreach ($rows('core_subaccount') as $r) {
                DB::table('subaccounts')->updateOrInsert(['id' => $r['id']], [
                    'client_id' => $r['client_id'], 'name' => $r['name'], 'email' => $v($r, 'email', ''), 'phone' => $v($r, 'phone', ''),
                    'role' => $v($r, 'role', ''), 'is_rewarded' => $v($r, 'is_rewarded', 0), 'created_at' => $v($r, 'created_at', now()), 'updated_at' => now(),
                ]);
            }
            foreach ($rows('core_product') as $r) {
                DB::table('products')->updateOrInsert(['name' => $r['name']], [
                    'price' => $r['price'], 'stock_quantity' => $r['stock_quantity'], 'unit' => $r['unit'], 'sku' => $v($r, 'sku', ''),
                    'notes' => $v($r, 'notes'), 'is_active' => $v($r, 'is_active', 1), 'created_at' => $v($r, 'created_at', now()), 'updated_at' => $v($r, 'updated_at', now()),
                ]);
            }
            foreach ($rows('core_material') as $r) {
                DB::table('materials')->updateOrInsert(['category' => $r['category'], 'name' => $r['name']], [
                    'price' => $r['price'], 'unit' => $r['unit'], 'is_active' => $v($r, 'is_active', 1),
                    'created_at' => $v($r, 'created_at', now()), 'updated_at' => $v($r, 'updated_at', now()),
                ]);
            }
            foreach ($rows('core_order') as $r) {
                DB::table('orders')->updateOrInsert(['id' => $r['id']], [
                    'serial' => $v($r, 'serial') ?: now()->format('Ymd-His-v').'-'.Str::lower(Str::random(4)),
                    'client_id' => $v($r, 'client_id'), 'subaccount_id' => $v($r, 'subaccount_id'),
                    'subtotal' => $v($r, 'subtotal', 0), 'discount_amount' => $v($r, 'discount_amount', 0), 'total_amount' => $v($r, 'total_amount', 0),
                    'coupon_code' => $v($r, 'coupon_code'), 'status' => $v($r, 'status', 'pending'), 'payment_status' => $v($r, 'payment_status', 'unpaid'),
                    'payment_transaction_id' => $v($r, 'payment_transaction_id', ''), 'payment_method' => $v($r, 'payment_method', ''), 'notes' => $v($r, 'notes'),
                    'calculation_data' => $v($r, 'calculation_data'), 'files' => $v($r, 'files', '[]'),
                    'created_at' => $v($r, 'created_at', now()), 'updated_at' => $v($r, 'updated_at', now()),
                ]);
            }
            foreach ($rows('core_refund') as $r) {
                DB::table('refunds')->updateOrInsert(['id' => $r['id']], [
                    'order_id' => $r['order_id'], 'amount' => $r['amount'], 'reason' => $v($r, 'reason'), 'method' => $v($r, 'method', ''),
                    'refunded_by' => $v($r, 'refunded_by', ''), 'created_at' => $v($r, 'created_at', now()), 'updated_at' => now(),
                ]);
            }
            foreach ($rows('core_smspromotion') as $r) {
                DB::table('sms_promotions')->updateOrInsert(['id' => $r['id']], [
                    'title' => $r['title'], 'message' => $r['message'], 'target_filter' => $v($r, 'target_filter', 'all'),
                    'sent_count' => $v($r, 'sent_count', 0), 'failed_count' => $v($r, 'failed_count', 0),
                    'is_sent' => $v($r, 'is_sent', 0), 'sent_at' => $v($r, 'sent_at'),
                    'created_at' => $v($r, 'created_at', now()), 'updated_at' => now(),
                ]);
            }
            foreach ($rows('core_smslog') as $r) {
                DB::table('sms_logs')->updateOrInsert(['id' => $r['id']], [
                    'promotion_id' => $v($r, 'promotion_id'), 'client_id' => $v($r, 'client_id'),
                    'phone' => $r['phone'], 'message' => $r['message'], 'status' => $v($r, 'status', 'pending'),
                    'error' => $v($r, 'error'), 'created_at' => $v($r, 'created_at', now()), 'updated_at' => now(),
                ]);
            }
            foreach ($rows('core_telegrammessage') as $r) {
                DB::table('telegram_messages')->updateOrInsert(['id' => $r['id']], [
                    'telegram_message_id' => $v($r, 'telegram_message_id'), 'chat_id' => $r['chat_id'],
                    'from_user' => $v($r, 'from_user', ''), 'text' => $v($r, 'text'),
                    'is_read' => $v($r, 'is_read', 0), 'is_replied' => $v($r, 'is_replied', 0),
                    'reply_text' => $v($r, 'reply_text'), 'created_at' => $v($r, 'created_at', now()), 'updated_at' => now(),
                ]);
            }
            foreach ($rows('core_user') as $r) {
                $existing = DB::table('users')->where('username', $r['username'])->first();
                $values = [
                    'display_name' => $v($r, 'display_name', ''), 'email' => null,
                    'role' => $v($r, 'role', 'staff'), 'is_active' => $v($r, 'is_active', 1),
                    'created_at' => $v($r, 'created_at', now()), 'updated_at' => $v($r, 'updated_at', now()),
                ];
                if (! $existing) {
                    $password = Str::password(16);
                    $values['password'] = Hash::make($password);
                    $this->warn("Temporary password for {$r['username']}: {$password}");
                }
                DB::table('users')->updateOrInsert(['username' => $r['username']], $values);
            }
            $settings = $rows('ai_settings');
            if ($settings) {
                DB::table('app_settings')->updateOrInsert(['id' => 1], ['provider_configs' => $v($settings[0], 'provider_configs', '{}'), 'created_at' => now(), 'updated_at' => now()]);
            }
        });

        $this->info('Legacy Asafo POS data imported successfully. Change every temporary password after sign-in.');

        return self::SUCCESS;
    }
}
