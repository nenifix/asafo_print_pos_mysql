<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Client;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\BirthdayService;
use App\Services\IntegrationSettings;
use App\Services\OpenRouterService;
use App\Services\ScheduledReportService;
use App\Services\TelegramBotService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PosApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_login_and_read_seeded_inventory(): void
    {
        $this->seed(DatabaseSeeder::class);

        $login = $this->postJson('/api/login', ['username' => 'neni', 'password' => 'neni188'])
            ->assertOk()
            ->assertJsonPath('user.role', 'developer');

        $token = $login->json('token');
        $this->withToken($token)->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(14);
        $this->withToken($token)->getJson('/api/materials')
            ->assertOk()
            ->assertJsonCount(20, 'paper')
            ->assertJsonCount(12, 'finish')
            ->assertJsonCount(15, 'foil')
            ->assertJsonCount(15, 'foil_extra')
            ->assertJsonCount(18, 'large_format');
        $this->withToken($token)->getJson('/api/materials')->assertJsonCount(3, 'dtf')->assertJsonCount(3, 'service');
    }

    public function test_operator_can_create_a_pos_order(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->postJson('/api/login', ['username' => 'neni', 'password' => 'neni188'])->json('token');
        $paper = Material::where('category', 'paper')->where('name', 'A4 Bond Paper')->firstOrFail();

        $this->withToken($token)->postJson('/api/orders', [
            'client_id' => null,
            'discount_amount' => 1,
            'status' => 'pending',
            'payment_status' => 'paid',
            'calculation_data' => ['digital_items' => [['paper_id' => $paper->id, 'quantity' => 5]]],
            'files' => [],
        ])->assertCreated()->assertJsonPath('subtotal', '10.00')->assertJsonPath('total_amount', '9.00');

        $this->assertDatabaseHas('orders', ['client_id' => null, 'payment_status' => 'paid', 'total_amount' => 9]);
        $order = Order::latest('id')->firstOrFail();
        $this->assertDatabaseHas('telegram_notifications', ['order_id' => $order->id]);
    }

    public function test_large_format_matches_legacy_inches_and_feet_calculation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->postJson('/api/login', ['username' => 'neni', 'password' => 'neni188'])->json('token');
        $material = Material::where('category', 'large_format')->where('name', 'Flexy Banner')->firstOrFail();

        foreach ([['unit' => 'in', 'width' => 24, 'height' => 36], ['unit' => 'ft', 'width' => 2, 'height' => 3]] as $dimensions) {
            $this->withToken($token)->postJson('/api/orders', [
                'calculation_data' => ['large_format_items' => [[...$dimensions, 'material_id' => $material->id, 'quantity' => 2, 'eyelet' => true]]],
            ])->assertCreated()->assertJsonPath('subtotal', '50.00');
        }
    }

    public function test_one_sale_combines_every_business_section_using_backend_prices(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->postJson('/api/login', ['username' => 'neni', 'password' => 'neni188'])->json('token');
        $paper = Material::where(['category' => 'paper', 'name' => 'A4 Bond Paper'])->firstOrFail();
        $large = Material::where(['category' => 'large_format', 'name' => 'Flexy Banner'])->firstOrFail();
        $dtf = Material::where(['category' => 'dtf', 'name' => 'A4'])->firstOrFail();
        $service = Material::where(['category' => 'service', 'name' => 'Design'])->firstOrFail();
        $service->update(['price' => 10]);
        $product = Product::firstOrFail();

        $this->withToken($token)->postJson('/api/orders', ['calculation_data' => [
            'digital_items' => [['paper_id' => $paper->id, 'quantity' => 2]],
            'large_format_items' => [['material_id' => $large->id, 'width' => 12, 'height' => 12, 'unit' => 'in', 'quantity' => 1]],
            'products' => [['product_id' => $product->id, 'quantity' => 1, 'price' => 0.01]],
            'dtf_items' => [['material_id' => $dtf->id, 'quantity' => 2, 'rate' => 0.01]],
            'services' => [['material_id' => $service->id, 'quantity' => 1, 'price' => 0.01]],
        ]])->assertCreated()->assertJsonPath('subtotal', '46.80');
    }

    public function test_operator_can_issue_a_partial_refund(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->postJson('/api/login', ['username' => 'neni', 'password' => 'neni188'])->json('token');
        $order = Order::create(['subtotal' => 100, 'total_amount' => 100, 'payment_status' => 'paid']);

        $this->withToken($token)->postJson("/api/orders/{$order->id}/refunds", [
            'amount' => 25,
            'reason' => 'Print quality issue',
            'method' => 'cash',
        ])->assertOk()->assertJsonPath('payment_status', 'refunded');

        $this->assertDatabaseHas('refunds', ['order_id' => $order->id, 'amount' => 25, 'refunded_by' => 'neni']);
    }

    public function test_operator_can_download_a_pdf_receipt(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->postJson('/api/login', ['username' => 'neni', 'password' => 'neni188'])->json('token');
        $order = Order::create([
            'subtotal' => 10, 'total_amount' => 10, 'payment_status' => 'paid',
            'calculation_data' => ['services' => [['name' => 'Design', 'line_total' => 10]]],
        ]);

        $response = $this->withToken($token)->get("/api/orders/{$order->id}/receipt.pdf")
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_admin_can_create_update_and_delete_a_material_price(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('username', 'neni')->firstOrFail());
        $this->post('/admin/materials', [
            'name' => 'Test Stock', 'category' => 'paper', 'price' => 4.25,
            'unit' => 'per sheet', 'is_active' => 1,
        ])->assertRedirect(route('admin.materials.index'));
        $material = Material::where('name', 'Test Stock')->firstOrFail();

        $this->put("/admin/materials/{$material->id}", [
            'name' => 'Test Stock', 'category' => 'paper', 'price' => 5.50,
            'unit' => 'per sheet', 'is_active' => 1,
        ])->assertRedirect(route('admin.materials.index'));
        $this->assertDatabaseHas('materials', ['id' => $material->id, 'price' => 5.50]);

        $this->delete("/admin/materials/{$material->id}")->assertRedirect(route('admin.materials.index'));
        $this->assertDatabaseMissing('materials', ['id' => $material->id]);
    }

    public function test_admin_and_staff_cannot_change_or_delete_submitted_sales(): void
    {
        foreach (['admin', 'staff'] as $role) {
            $user = User::create(['username' => $role, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
            $token = $user->createToken('test')->plainTextToken;
            $order = Order::create(['subtotal' => 20, 'total_amount' => 20]);
            $this->withToken($token)->patchJson("/api/orders/{$order->id}", ['status' => 'completed'])->assertForbidden();
            $this->withToken($token)->deleteJson("/api/orders/{$order->id}")->assertForbidden();
        }
    }

    public function test_staff_can_search_create_phone_client_and_submit_sale(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::create(['username' => 'seller', 'password' => 'password123', 'role' => 'staff', 'is_active' => true]);
        $token = $staff->createToken('pos')->plainTextToken;
        $clientId = $this->withToken($token)->postJson('/api/clients', ['name' => 'Phone Customer', 'phone' => '0244000000'])
            ->assertCreated()->json('id');
        $this->withToken($token)->getJson('/api/clients?search=0244')->assertOk()->assertJsonPath('data.0.id', $clientId);
        $paper = Material::where(['category' => 'paper', 'name' => 'A4 Bond Paper'])->firstOrFail();
        $this->withToken($token)->postJson('/api/orders', ['client_id' => $clientId, 'calculation_data' => ['digital_items' => [['paper_id' => $paper->id, 'quantity' => 1]]]])
            ->assertCreated()->assertJsonPath('client.id', $clientId);
    }

    public function test_admin_cannot_open_developer_integration_settings(): void
    {
        $admin = User::create(['username' => 'manager', 'password' => 'password123', 'role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->get('/admin/integrations')->assertForbidden();
    }

    public function test_developer_integration_secrets_are_encrypted_and_never_rendered(): void
    {
        $developer = User::create(['username' => 'dev', 'password' => 'password123', 'role' => 'developer', 'is_active' => true]);
        $this->actingAs($developer)->put('/admin/integrations', [
            'ai_model' => 'test/model',
            'ai_api_key' => 'private-ai-key',
            'telegram_bot_token' => 'private-bot-token',
            'telegram_user_id' => '12345',
            'telegram_enabled' => 1,
            'lm_studio_endpoint' => 'http://127.0.0.1:1234/v1',
            'lm_studio_enabled' => 1,
            'ollama_endpoint' => 'http://127.0.0.1:11434/v1',
            'ollama_enabled' => 1,
            'llama_cpp_endpoint' => 'http://127.0.0.1:8080/v1',
            'llama_cpp_enabled' => 1,
            'expresspay_environment' => 'sandbox',
            'expresspay_callback_base_url' => 'https://pos.example.test',
        ])->assertRedirect();

        $stored = AppSetting::firstOrFail()->provider_configs;
        $this->assertStringNotContainsString('private-ai-key', json_encode($stored));
        $this->assertSame('private-ai-key', app(IntegrationSettings::class)->secret('ai.api_key'));
        $this->get('/admin/integrations')->assertOk()->assertDontSee('private-ai-key')->assertDontSee('private-bot-token');
    }

    public function test_plain_telegram_question_uses_live_mcp_sales_data_before_ai_answers(): void
    {
        Order::create(['subtotal' => 42.50, 'total_amount' => 42.50, 'payment_status' => 'paid']);
        Order::create(['subtotal' => 10, 'total_amount' => 10, 'payment_status' => 'unpaid']);
        Http::fake([
            'openrouter.ai/*' => Http::response([
                'choices' => [['message' => ['content' => 'Today has 2 submitted sales totaling GHS 52.50; paid revenue is GHS 42.50.']]],
            ]),
        ]);

        $reply = app(TelegramBotService::class)->answerDeveloperMessage('What is the total sales for the day?');

        $this->assertStringContainsString('GHS 52.50', $reply);
        Http::assertSent(function ($request) {
            $prompt = (string) data_get($request->data(), 'messages.1.content');

            return str_contains($prompt, 'query_pos_business_data')
                && str_contains($prompt, '"submitted_sales_count": 2')
                && str_contains($prompt, '"submitted_sales_total": 52.5')
                && str_contains($prompt, '"paid_revenue": 42.5');
        });
    }

    public function test_mcp_price_question_returns_exact_a3_dtf_backend_price(): void
    {
        Material::create(['name' => 'A3', 'category' => 'dtf', 'price' => 10, 'unit' => 'each', 'is_active' => true]);
        Http::fake([
            'openrouter.ai/*' => Http::response([
                'choices' => [['message' => ['content' => 'The A3 DTF price is GHS 10.00 each.']]],
            ]),
        ]);

        $reply = app(TelegramBotService::class)->answerDeveloperMessage('What is the price for A3 DTF?');

        $this->assertSame('A3: GHS 10.00', $reply);
        Http::assertNothingSent();
    }

    public function test_design_fee_price_question_returns_only_the_requested_price(): void
    {
        Material::create(['name' => 'Design', 'category' => 'service', 'price' => 188, 'unit' => 'each', 'is_active' => true]);
        Material::create(['name' => 'Sample Design Service', 'category' => 'service', 'price' => 999, 'unit' => 'each', 'is_active' => true]);
        Http::fake();

        $reply = app(TelegramBotService::class)->answerDeveloperMessage('What is the Design fee price?');

        $this->assertSame('Design: GHS 188.00', $reply);
        Http::assertNothingSent();
    }

    public function test_ai_uses_openrouter_first_then_enabled_fallbacks_in_order(): void
    {
        AppSetting::create(['provider_configs' => [
            'ai' => ['model' => 'primary/model'],
            'lm_studio' => ['enabled' => true, 'endpoint' => 'http://127.0.0.1:1234/v1', 'model' => 'lm-model'],
            'ollama' => ['enabled' => true, 'endpoint' => 'http://127.0.0.1:11434/v1', 'model' => 'ollama-model'],
            'llama_cpp' => ['enabled' => true, 'endpoint' => 'http://127.0.0.1:8080/v1', 'model' => 'llama-model'],
        ]]);
        Http::fake([
            'openrouter.ai/*' => Http::response(['error' => ['message' => 'offline']], 503),
            'http://127.0.0.1:1234/*' => Http::response(['error' => ['message' => 'offline']], 503),
            'http://127.0.0.1:11434/*' => Http::response(['choices' => [['message' => ['content' => 'Ollama fallback reply']]]]),
            '*' => Http::response(['error' => ['message' => 'should not be reached']], 500),
        ]);

        $this->assertSame('Ollama fallback reply', app(OpenRouterService::class)->chat('hello'));
        $urls = Http::recorded()->map(fn (array $entry) => $entry[0]->url())->values()->all();
        $providers = collect($urls)->map(function (string $url) {
            $parts = parse_url($url);

            return ($parts['host'] ?? '').(isset($parts['port']) ? ':'.$parts['port'] : '');
        })->unique()->values()->all();
        $this->assertSame(['openrouter.ai', '127.0.0.1:1234', '127.0.0.1:11434'], $providers);
    }

    public function test_expresspay_checkout_and_verified_query_mark_sale_paid(): void
    {
        $developer = User::create(['username' => 'paydev', 'password' => 'password123', 'role' => 'developer', 'is_active' => true]);
        $token = $developer->createToken('payment-test')->plainTextToken;
        AppSetting::create(['provider_configs' => [
            'expresspay' => [
                'enabled' => true,
                'environment' => 'sandbox',
                'merchant_id' => 'test-merchant',
                'api_key' => app(IntegrationSettings::class)->encrypted('test-api-key'),
                'callback_base_url' => 'https://pos.example.test',
            ],
        ]]);
        $order = Order::create(['subtotal' => 25, 'total_amount' => 25, 'payment_status' => 'unpaid']);
        Http::fake([
            'sandbox.expresspaygh.com/api/submit.php' => Http::response([
                'status' => 1,
                'order-id' => $order->serial,
                'token' => 'sandbox-payment-token',
                'message' => 'Success',
            ]),
        ]);

        $this->withToken($token)->postJson("/api/orders/{$order->id}/payments/expresspay")
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('checkout_url', 'https://sandbox.expresspaygh.com/payment?token=sandbox-payment-token');
        $this->assertNotSame('sandbox-payment-token', DB::table('payment_transactions')->value('provider_token'));
        $audit = json_decode((string) DB::table('payment_transactions')->value('provider_response'), true);
        $this->assertSame('[REDACTED]', $audit['token']);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'pending', 'payment_method' => 'expresspay']);

        Http::fake([
            'sandbox.expresspaygh.com/api/query.php' => Http::response([
                'result' => 1,
                'result-text' => 'Approved',
                'order-id' => $order->serial,
                'token' => 'sandbox-payment-token',
                'transaction-id' => 'sandbox-transaction-1',
                'currency' => 'GHS',
                'amount' => 25,
            ]),
        ]);
        $this->withToken($token)->postJson("/api/orders/{$order->id}/payments/expresspay/verify")
            ->assertOk()->assertJsonPath('status', 'paid');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'paid',
            'payment_transaction_id' => 'sandbox-transaction-1',
        ]);
    }

    public function test_authorized_telegram_price_command_uses_ai_and_is_applied_once_with_audit(): void
    {
        $design = Material::create(['name' => 'Design', 'category' => 'service', 'price' => 10, 'unit' => 'each', 'is_active' => true]);
        Http::fake([
            'openrouter.ai/*' => Http::response([
                'choices' => [['message' => ['content' => json_encode([
                    'action' => 'update_price',
                    'target_type' => 'material',
                    'target_id' => $design->id,
                    'new_price' => 188,
                ])]]],
            ]),
        ]);

        $reply = app(TelegramBotService::class)->answerDeveloperMessage('change price for design to 188 ghs', 777);
        $this->assertStringContainsString('BACKEND PRICE UPDATED', $reply);
        $this->assertDatabaseHas('materials', ['id' => $design->id, 'price' => 188]);
        $this->assertDatabaseHas('developer_actions', [
            'telegram_message_id' => 777,
            'action' => 'update_price',
            'target_type' => 'material',
            'target_id' => $design->id,
        ]);

        $second = app(TelegramBotService::class)->answerDeveloperMessage('change price for design to 999 ghs', 777);
        $this->assertStringContainsString('ALREADY APPLIED', $second);
        $this->assertSame('188.00', $design->fresh()->price);
    }

    public function test_exact_telegram_price_command_still_runs_when_ai_returns_no_action(): void
    {
        $design = Material::create(['name' => 'Design', 'category' => 'service', 'price' => 10, 'unit' => 'each', 'is_active' => true]);
        Http::fake([
            'openrouter.ai/*' => Http::response([
                'choices' => [['message' => ['content' => '{"action":"none"}']]],
            ]),
        ]);

        $reply = app(TelegramBotService::class)->answerDeveloperMessage('change price for design to 188 ghs', 778);

        $this->assertStringContainsString('BACKEND PRICE UPDATED', $reply);
        $this->assertSame('188.00', $design->fresh()->price);
        $this->assertDatabaseHas('developer_actions', ['telegram_message_id' => 778, 'target_id' => $design->id]);
        Http::assertSentCount(1);
    }

    public function test_staff_can_submit_one_sale_from_each_independent_section(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::where('username', 'asafo_staff')->firstOrFail();
        $token = $staff->createToken('section-test')->plainTextToken;
        $paper = Material::where('category', 'paper')->firstOrFail();
        $large = Material::where('category', 'large_format')->firstOrFail();
        $dtf = Material::where('category', 'dtf')->firstOrFail();
        $service = Material::where('category', 'service')->firstOrFail();
        $service->update(['price' => 12]);
        $product = Product::firstOrFail();
        $sales = [
            ['digital_items' => [['paper_id' => $paper->id, 'quantity' => 1]]],
            ['large_format_items' => [['material_id' => $large->id, 'width' => 12, 'height' => 12, 'unit' => 'in', 'quantity' => 1]]],
            ['products' => [['product_id' => $product->id, 'quantity' => 1]]],
            ['dtf_items' => [['material_id' => $dtf->id, 'quantity' => 1]]],
            ['services' => [['material_id' => $service->id, 'quantity' => 1]]],
        ];
        foreach ($sales as $calculation) {
            $this->withToken($token)->postJson('/api/orders', ['client_id' => null, 'calculation_data' => $calculation])->assertCreated();
        }
        $this->assertSame(5, Order::count());
        $this->assertMatchesRegularExpression('/^\d{8}-\d{6}-\d{6}$/', Order::firstOrFail()->serial);
    }

    public function test_client_profile_can_be_created_with_name_only(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = User::where('username', 'asafo_staff')->firstOrFail()->createToken('client-test')->plainTextToken;
        $this->withToken($token)->postJson('/api/clients', ['name' => 'Name Only Client'])->assertCreated()->assertJsonPath('name', 'Name Only Client');
    }

    public function test_only_one_admin_account_is_allowed(): void
    {
        $this->seed(DatabaseSeeder::class);
        $developer = User::where('username', 'neni')->firstOrFail();
        $this->actingAs($developer)->post('/admin/users', ['username' => 'second_admin', 'display_name' => 'Second Admin', 'role' => 'admin', 'password' => 'password123', 'is_active' => 1])
            ->assertSessionHasErrors('role');
        $this->assertSame(1, User::where('role', 'admin')->count());
    }

    public function test_backend_birthday_reminders_include_today_and_next_seven_days(): void
    {
        Carbon::setTestNow('2026-07-15 10:00:00');
        Client::create(['name' => 'Birthday Today', 'date_of_birth' => '1990-07-15']);
        Client::create(['name' => 'Birthday Soon', 'date_of_birth' => '1985-07-20']);
        Client::create(['name' => 'Birthday Later', 'date_of_birth' => '1980-08-20']);

        $birthdays = app(BirthdayService::class)->upcoming(7);

        $this->assertSame(['Birthday Today', 'Birthday Soon'], $birthdays->pluck('name')->all());
        $this->assertSame([0.0, 5.0], $birthdays->pluck('days_until_birthday')->all());
        Carbon::setTestNow();
    }

    public function test_six_am_report_sends_previous_day_to_telegram_and_email_only_once(): void
    {
        Carbon::setTestNow('2026-07-16 06:05:00');
        Order::forceCreate([
            'subtotal' => 50,
            'total_amount' => 50,
            'payment_status' => 'paid',
            'created_at' => '2026-07-15 12:00:00',
            'updated_at' => '2026-07-15 12:00:00',
        ]);
        config(['mail.default' => 'array']);
        Mail::fake();
        $telegram = \Mockery::mock(TelegramBotService::class);
        $telegram->shouldReceive('sendMessage')->once()->with(\Mockery::on(fn (string $message) => str_contains($message, 'DAILY SALES REPORT') && str_contains($message, 'GHS 50.00')));
        app()->instance(TelegramBotService::class, $telegram);

        $reports = app(ScheduledReportService::class);
        $reports->runDue();
        $reports->runDue();

        $this->assertDatabaseHas('scheduled_report_deliveries', ['report_key' => 'daily:2026-07-15:06h', 'channel' => 'telegram', 'status' => 'sent']);
        $this->assertDatabaseHas('scheduled_report_deliveries', ['report_key' => 'daily:2026-07-15:06h', 'channel' => 'email', 'recipient' => 'info@nenifix.com', 'status' => 'sent']);
        $this->assertDatabaseHas('scheduled_report_deliveries', ['report_key' => 'daily:2026-07-15:06h', 'channel' => 'email', 'attempts' => 1]);
        Carbon::setTestNow();
    }
}
