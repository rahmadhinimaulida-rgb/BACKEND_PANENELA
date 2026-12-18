<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_hashed_buyer_and_rejects_duplicate_identity(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Pembeli Panenela',
            'username' => 'pembeli_baru',
            'email' => 'pembeli@example.com',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'role' => 'admin',
        ])->assertCreated()
            ->assertJsonPath('data.user.username', 'pembeli_baru')
            ->assertJsonPath('data.user.role', 'pembeli');

        $user = User::where('username', 'pembeli_baru')->firstOrFail();
        $this->assertTrue(Hash::check('Rahasia123', $user->password));
        $this->assertDatabaseHas('users', [
            'username' => 'pembeli_baru',
            'role' => 'pembeli',
        ]);

        $this->postJson('/api/auth/register', [
            'name' => 'Pembeli Duplikat',
            'username' => 'pembeli_baru',
            'email' => 'pembeli@example.com',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['username', 'email']);
    }

    public function test_login_checks_credentials_and_the_selected_role(): void
    {
        $user = User::factory()->create([
            'username' => 'pembeli_login',
            'password' => Hash::make('Rahasia123'),
            'role' => 'pembeli',
        ]);

        $this->postJson('/api/auth/login', [
            'username' => $user->username,
            'password' => 'salah',
            'expected_role' => 'pembeli',
        ])->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'username' => $user->username,
            'password' => 'Rahasia123',
            'expected_role' => 'admin',
        ])->assertForbidden()
            ->assertJsonPath('message', 'Akun ini tidak memiliki hak akses untuk pilihan tersebut.');

        $this->postJson('/api/auth/login', [
            'username' => $user->username,
            'password' => 'Rahasia123',
            'expected_role' => 'pembeli',
        ])->assertOk()
            ->assertJsonPath('data.user.role', 'pembeli')
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_auth_api_accepts_ngrok_frontend_cors_preflight(): void
    {
        $this->withHeaders([
            'Origin' => 'https://panenela-web.ngrok-free.app',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'content-type',
        ])->options('/api/auth/login')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertHeader('Access-Control-Allow-Methods', 'POST')
            ->assertHeader('Access-Control-Allow-Headers', 'content-type');
    }

    public function test_buyer_cannot_access_admin_api_and_logout_revokes_the_token(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $token = $buyer->createToken('test')->plainTextToken;
        $order = Order::create([
            'code' => 'PNROLE01',
            'items' => ['1' => 1],
            'total' => 5000,
            'status' => Order::STATUS_WAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUSES[0],
        ]);

        $this->withToken($token)->postJson('/api/products', [
            'name' => 'Tidak boleh',
        ])->assertForbidden();
        $this->withToken($token)->patchJson("/api/orders/{$order->id}", [
            'status' => 'Selesai',
        ])->assertForbidden();

        $adminToken = User::factory()->create(['role' => 'admin'])
            ->createToken('test')->plainTextToken;
        Auth::forgetGuards();
        $this->withToken($adminToken)->postJson('/api/orders', [
            'code' => 'PNROLE02',
            'items' => ['1' => 1],
            'total' => 5000,
        ])->assertForbidden();

        Auth::forgetGuards();
        $this->withToken($token)->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil.');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => explode('|', $token, 2)[0],
        ]);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_admin_seeder_can_be_run_repeatedly_without_duplicates(): void
    {
        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();
        $admin->forceFill(['password' => Hash::make('PasswordBaru123')])->save();
        $this->seed(AdminSeeder::class);
        $admin->refresh();

        $this->assertSame('admin@panenela.com', $admin->email);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('PasswordBaru123', $admin->password));
        $this->assertDatabaseCount('users', 1);
    }
}
