<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_product_creation_stores_the_uploaded_image_and_returns_its_url(): void
    {
        Storage::fake('public');

        $response = $this->post('/api/products', [
            'name' => 'Timun Test',
            'category' => 'Hemat',
            'price' => 10000,
            'stock' => 5,
            'image' => UploadedFile::fake()->image('timun.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Timun Test');

        $imagePath = $response->json('data.image');
        $this->assertIsString($imagePath);
        $this->assertStringStartsWith('products/', $imagePath);
        $response->assertJsonPath('data.image_url', asset('storage/'.$imagePath));
        $response->assertJsonPath(
            'data.image_display_url',
            url('/api/products/'.$response->json('data.id').'/image')
        );

        $this->assertDatabaseHas('products', [
            'name' => 'Timun Test',
            'image' => $imagePath,
        ]);
        Storage::disk('public')->assertExists($imagePath);
    }

    public function test_product_creation_rejects_a_missing_image(): void
    {
        $response = $this->postJson('/api/products', [
            'name' => 'Timun Tanpa Foto',
            'category' => 'Hemat',
            'price' => 10000,
            'stock' => 5,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('image');
        $this->assertDatabaseMissing('products', ['name' => 'Timun Tanpa Foto']);
    }

    public function test_product_update_without_a_new_image_preserves_the_existing_image(): void
    {
        Storage::fake('public');
        $imagePath = UploadedFile::fake()->image('existing.jpg')->store('products', 'public');
        $product = Product::create([
            'name' => 'Timun',
            'category' => 'Hemat',
            'price' => 10000,
            'stock' => 5,
            'image' => $imagePath,
        ]);

        $this->putJson("/api/products/{$product->id}", [
            'name' => 'Timun Segar',
            'category' => 'Hemat',
            'price' => 12000,
            'stock' => 6,
        ])->assertOk()
            ->assertJsonPath('data.image', $imagePath)
            ->assertJsonPath('data.image_url', asset('storage/'.$imagePath));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'image' => $imagePath,
        ]);
        Storage::disk('public')->assertExists($imagePath);
    }

    public function test_product_update_replaces_the_image_and_returns_the_new_url(): void
    {
        Storage::fake('public');
        $previousImage = UploadedFile::fake()->image('previous.jpg')->store('products', 'public');
        $product = Product::create([
            'name' => 'Timun',
            'category' => 'Hemat',
            'price' => 10000,
            'stock' => 5,
            'image' => $previousImage,
        ]);

        $response = $this->post("/api/products/{$product->id}", [
            '_method' => 'PUT',
            'name' => 'Timun Baru',
            'category' => 'Hemat',
            'price' => 12000,
            'stock' => 6,
            'image' => UploadedFile::fake()->image('updated.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Timun Baru');

        $newImage = $response->json('data.image');
        $this->assertIsString($newImage);
        $this->assertNotSame($previousImage, $newImage);
        $response->assertJsonPath('data.image_url', asset('storage/'.$newImage));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'image' => $newImage,
        ]);
        Storage::disk('public')->assertExists($newImage);
        Storage::disk('public')->assertMissing($previousImage);
    }

    public function test_image_endpoint_serves_photo_with_cors_for_flutter_web(): void
    {
        Storage::fake('public');
        $imagePath = UploadedFile::fake()->image('catalog.jpg')->store('products', 'public');
        $product = Product::create([
            'name' => 'Kangkung',
            'category' => 'Hemat',
            'price' => 5000,
            'stock' => 5,
            'image' => $imagePath,
        ]);

        $this->get("/api/products/{$product->id}/image", [
            'Origin' => 'https://panenela-web.ngrok-free.app',
        ])->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_product_image_url_uses_forwarded_https_host_from_ngrok(): void
    {
        $product = Product::create([
            'name' => 'Kangkung',
            'category' => 'Hemat',
            'price' => 5000,
            'stock' => 5,
            'image' => 'products/kangkung.jpg',
        ]);

        $this->withHeaders([
            'X-Forwarded-Host' => 'disarray-chowtime-tighten.ngrok-free.dev',
            'X-Forwarded-Proto' => 'https',
        ])->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath(
                'data.0.image_display_url',
                'https://disarray-chowtime-tighten.ngrok-free.dev/api/products/'.$product->id.'/image'
            );
    }
}
