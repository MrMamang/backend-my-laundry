<?php

namespace Tests\Feature;

use App\Jobs\SendOrderStatusPushNotification;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MyLaundryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_normalize_phone_and_receive_sanctum_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Ariel Ardianyah',
            'phone_number' => '0812-3456-7890',
            'password' => 'rahasia123',
            'expo_push_token' => 'ExponentPushToken[abc123]',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.phone_number', '6281234567890')
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/orders')->assertStatus(401);
    }

    public function test_customer_can_create_order_with_gps_and_cannot_access_admin_endpoints(): void
    {
        $customer = User::create([
            'name' => 'Budi Santoso',
            'phone_number' => '628111222333',
            'password' => 'rahasia123',
            'role' => 'customer',
            'expo_push_token' => 'ExponentPushToken[cust1]',
        ]);

        $service = Service::create([
            'service_name' => 'Cuci Komplit Express',
            'unit' => 'kg',
            'price_per_unit' => 8000,
            'estimated_hours' => 12,
        ]);

        $token = $customer->createToken('mobile-app')->plainTextToken;

        $createRes = $this->withToken($token)->postJson('/api/orders', [
            'service_id' => $service->id,
            'weight_or_qty' => 3.5,
            'is_delivery' => true,
            'pickup_latitude' => -6.200000,
            'pickup_longitude' => 106.816666,
            'address_notes' => 'Gerbang biru',
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.total_price', 28000)
            ->assertJsonPath('data.status', 'queued');

        $orderId = $createRes->json('data.id');
        $this->assertMatchesRegularExpression('/^ML-\d{8}-\d{3}$/', $createRes->json('data.order_code'));

        // Customer must get 403 Forbidden on Admin-only endpoints
        $this->withToken($token)->patchJson("/api/orders/{$orderId}/status", [
            'status' => 'processing',
        ])->assertStatus(403);

        $this->withToken($token)->postJson('/api/services', [
            'service_name' => 'Sepatu',
            'unit' => 'pcs',
            'price_per_unit' => 25000,
            'estimated_hours' => 24,
        ])->assertStatus(403);
    }

    public function test_admin_can_update_order_status_write_audit_log_and_dispatch_async_push_job(): void
    {
        Queue::fake();

        $admin = User::create([
            'name' => 'Admin Sigmas',
            'phone_number' => '628999888777',
            'password' => 'adminpass',
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Siti Aminah',
            'phone_number' => '628555666777',
            'password' => 'custpass',
            'role' => 'customer',
            'expo_push_token' => 'ExponentPushToken[siti]',
        ]);

        $service = Service::create([
            'service_name' => 'Cuci Kering',
            'unit' => 'kg',
            'price_per_unit' => 6000,
            'estimated_hours' => 24,
        ]);

        $order = Order::create([
            'order_code' => 'ML-20261205-001',
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'weight_or_qty' => 2,
            'total_price' => 12000,
            'status' => 'queued',
            'is_delivery' => false,
        ]);

        $adminToken = $admin->createToken('admin-app')->plainTextToken;

        $res = $this->withToken($adminToken)->patchJson("/api/orders/{$order->id}/status", [
            'status' => 'processing',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('data.status', 'processing');

        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'status' => 'processing',
            'changed_by' => $admin->id,
        ]);

        Queue::assertPushed(SendOrderStatusPushNotification::class, function ($job) use ($order) {
            return $job->orderId === $order->id
                && $job->status === 'processing'
                && $job->expoPushToken === 'ExponentPushToken[siti]';
        });
    }

    public function test_validation_422_and_logout_revokes_token_and_clears_push_token(): void
    {
        $customer = User::create([
            'name' => 'Rudi',
            'phone_number' => '628123123123',
            'password' => 'rahasia123',
            'role' => 'customer',
            'expo_push_token' => 'ExponentPushToken[rudi]',
        ]);

        $token = $customer->createToken('mobile-app')->plainTextToken;

        // Invalid payload returns 422
        $this->withToken($token)->postJson('/api/orders', [
            'service_id' => 9999,
            'weight_or_qty' => -2,
        ])->assertStatus(422);

        // Logout revokes token & clears push token
        $this->withToken($token)->postJson('/api/auth/logout')->assertStatus(200);
        $this->assertNull($customer->fresh()->expo_push_token);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
