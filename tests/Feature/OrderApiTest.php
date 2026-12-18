<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_status_updates_are_persisted_and_returned_by_the_api(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($buyer);

        $created = $this->postJson('/api/orders', [
            'code' => 'PN123456',
            'items' => ['1' => 2],
            'total' => 10000,
        ])->assertCreated()
            ->assertJsonPath('data.status', Order::STATUS_WAITING_PAYMENT)
            ->assertJsonPath('data.payment_status', Order::PAYMENT_STATUSES[0]);

        $orderId = $created->json('data.id');

        Sanctum::actingAs($admin);
        $this->patchJson("/api/orders/{$orderId}", [
            'status' => 'Sedang disiapkan',
            'payment_status' => 'Pembayaran diterima',
        ])->assertOk()
            ->assertJsonPath('data.status', 'Sedang disiapkan')
            ->assertJsonPath('data.payment_status', 'Pembayaran diterima');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'status' => 'Sedang disiapkan',
            'payment_status' => 'Pembayaran diterima',
        ]);

        Sanctum::actingAs($buyer);
        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonPath('data.0.id', $orderId)
            ->assertJsonPath('data.0.status', 'Sedang disiapkan')
            ->assertJsonPath('data.0.payment_status', 'Pembayaran diterima');
    }

    public function test_unknown_order_status_is_rejected_without_changing_saved_status(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $order = Order::create([
            'code' => 'PN654321',
            'items' => ['1' => 1],
            'total' => 5000,
            'status' => Order::STATUS_WAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUSES[0],
        ]);

        $this->patchJson("/api/orders/{$order->id}", [
            'status' => 'status yang tidak terdaftar',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_WAITING_PAYMENT,
        ]);
    }
}
