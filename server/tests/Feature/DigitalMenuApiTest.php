<?php

use App\Models\DiningTable;
use App\Models\MenuItem;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->seed(MenuSeeder::class);
});

it('serves seeded categories and 39 menu items on public menu', function () {
    $response = $this->getJson('/api/menu');

    $response->assertOk()
        ->assertJsonPath('cafe.cbe_account', '1000104430744')
        ->assertJsonCount(4, 'categories');

    expect(MenuItem::count())->toBe(39);
});

it('resolves a table by qr token and places a customer order', function () {
    $table = DiningTable::first();
    $item = MenuItem::first();

    $this->getJson("/api/tables/resolve/{$table->qr_token}")
        ->assertOk()
        ->assertJsonPath('id', $table->id);

    $orderRes = $this->postJson('/api/orders', [
        'dining_table_id' => $table->id,
        'customer_name' => 'Dawit',
        'payment_method' => 'telebirr',
        'items' => [
            ['menu_item_id' => $item->id, 'quantity' => 2],
        ],
    ]);

    $orderRes->assertCreated()
        ->assertJsonPath('order.table_label', $table->name);

    expect((float) $orderRes->json('order.total_amount'))->toBe((float) ($item->price * 2));

    $orderNumber = $orderRes->json('order.order_number');
    $this->getJson("/api/orders/{$orderNumber}")
        ->assertOk()
        ->assertJsonPath('order_number', $orderNumber);
});

it('allows admin login, phone update, password change, and CRUD operations', function () {
    Storage::fake('public');

    // Login with phone number
    $loginRes = $this->postJson('/api/auth/login', [
        'identifier' => '0911746063',
        'password' => 'password123',
    ]);
    $loginRes->assertOk();
    $token = $loginRes->json('token');

    // Update phone number
    $this->withToken($token)
        ->putJson('/api/auth/profile', [
            'name' => 'Updated Admin',
            'phone' => '0911000000',
        ])
        ->assertOk()
        ->assertJsonPath('user.phone', '0911000000');

    // Change password
    $this->withToken($token)
        ->putJson('/api/auth/password', [
            'current_password' => 'password123',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])
        ->assertOk();

    // Login with new phone & password
    $this->postJson('/api/auth/login', [
        'identifier' => '0911000000',
        'password' => 'newpass123',
    ])->assertOk();

    // Create menu item with image
    $createItemRes = $this->withToken($token)
        ->post('/api/admin/menu-items', [
            'title' => 'Special Kitfo',
            'description' => 'Fresh minced beef with mitmita',
            'price' => 550,
            'is_available' => 1,
            'image' => UploadedFile::fake()->image('kitfo.jpg'),
        ], ['Accept' => 'application/json']);

    $createItemRes->assertCreated()
        ->assertJsonPath('title', 'Special Kitfo');

    // Create table & regenerate QR
    $tableRes = $this->withToken($token)
        ->postJson('/api/admin/tables', [
            'name' => 'Table 99',
            'table_number' => 'T99',
            'capacity' => 6,
        ]);
    $tableRes->assertCreated();
    $tableId = $tableRes->json('id');
    $oldQr = $tableRes->json('qr_token');

    $regenRes = $this->withToken($token)
        ->postJson("/api/admin/tables/{$tableId}/regenerate-qr");
    $regenRes->assertOk();
    expect($regenRes->json('qr_token'))->not->toBe($oldQr);

    // Category CRUD
    $catRes = $this->withToken($token)
        ->postJson('/api/admin/categories', [
            'name' => 'Desserts',
            'description' => 'Sweet treats',
            'sort_order' => 10,
            'is_active' => true,
        ]);
    $catRes->assertCreated()->assertJsonPath('name', 'Desserts');
    $catId = $catRes->json('id');

    $this->withToken($token)
        ->putJson("/api/admin/categories/{$catId}", [
            'name' => 'Pastries & Desserts',
            'description' => null,
            'sort_order' => 5,
            'is_active' => false,
        ])
        ->assertOk()
        ->assertJsonPath('name', 'Pastries & Desserts')
        ->assertJsonPath('is_active', false);

    $this->withToken($token)
        ->deleteJson("/api/admin/categories/{$catId}")
        ->assertOk();

    // Payment Account / Bank CRUD
    $accRes = $this->withToken($token)
        ->postJson('/api/admin/payment-accounts', [
            'provider_name' => 'Awash Bank',
            'account_type' => 'bank',
            'account_number' => '0132000123456',
            'account_holder' => 'Teji-Ha Cafe',
            'is_active' => true,
        ]);
    $accRes->assertCreated()->assertJsonPath('provider_name', 'Awash Bank');
    $accId = $accRes->json('id');

    $this->getJson('/api/menu')
        ->assertOk()
        ->assertJsonFragment(['provider_name' => 'Awash Bank']);

    $this->withToken($token)
        ->putJson("/api/admin/payment-accounts/{$accId}", [
            'provider_name' => 'Awash Bank',
            'account_type' => 'bank',
            'account_number' => '0132000999999',
            'is_active' => false,
        ])
        ->assertOk()
        ->assertJsonPath('is_active', false);

    $this->withToken($token)
        ->deleteJson("/api/admin/payment-accounts/{$accId}")
        ->assertOk();

    // Cafe Branding & Theme Color Settings
    $this->getJson('/api/settings')
        ->assertOk()
        ->assertJsonPath('cafe_name', 'Rak Cafe');

    $this->withToken($token)
        ->putJson('/api/admin/cafe-settings', [
            'cafe_name' => 'Blue Nile Cafe',
            'cafe_subtitle' => 'Specialty Coffee & Breakfast',
            'primary_color' => '#047857',
            'accent_color' => '#064e3b',
            'currency' => 'ETB',
        ])
        ->assertOk()
        ->assertJsonPath('settings.cafe_name', 'Blue Nile Cafe')
        ->assertJsonPath('settings.primary_color', '#047857');

    $this->getJson('/api/menu')
        ->assertOk()
        ->assertJsonPath('cafe.name', 'Blue Nile Cafe')
        ->assertJsonPath('cafe.primary_color', '#047857');
});

it('uploads menu item image to cloudinary and stores the link in database when configured', function () {
    config([
        'services.cloudinary.cloud_name' => 'demo-cloud',
        'services.cloudinary.api_key' => 'demo-key',
        'services.cloudinary.api_secret' => 'demo-secret',
        'services.cloudinary.folder' => 'digital-menu',
    ]);

    Http::fake([
        'https://api.cloudinary.com/v1_1/demo-cloud/image/upload' => Http::response([
            'secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v123456/digital-menu/shiro.jpg',
        ], 200),
        'https://api.cloudinary.com/v1_1/demo-cloud/image/destroy' => Http::response([
            'result' => 'ok',
        ], 200),
    ]);

    $loginRes = $this->postJson('/api/auth/login', [
        'identifier' => 'admin@tejiha.com',
        'password' => 'password123',
    ]);
    $token = $loginRes->json('token');

    $res = $this->withToken($token)
        ->post('/api/admin/menu-items', [
            'title' => 'Cloudinary Shiro',
            'description' => 'Uploaded via Cloudinary',
            'price' => 300,
            'image' => UploadedFile::fake()->image('shiro.jpg'),
        ], ['Accept' => 'application/json']);

    $res->assertCreated()
        ->assertJsonPath('image_path', 'https://res.cloudinary.com/demo-cloud/image/upload/v123456/digital-menu/shiro.jpg')
        ->assertJsonPath('image_url', 'https://res.cloudinary.com/demo-cloud/image/upload/v123456/digital-menu/shiro.jpg');

    $itemId = $res->json('id');
    $this->withToken($token)
        ->deleteJson("/api/admin/menu-items/{$itemId}")
        ->assertOk();

    Http::assertSent(fn ($request) => str_contains($request->url(), '/image/upload'));
    Http::assertSent(fn ($request) => str_contains($request->url(), '/image/destroy'));
});
