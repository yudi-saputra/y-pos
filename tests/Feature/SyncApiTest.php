<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantOption;
use App\Models\Receivable;
use App\Models\StockMovement;
use App\Models\SyncLog;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SyncApiTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Skincare', 'icon' => 'heart']);
        $this->product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Serum Vitamin C',
            'price' => 125000,
            'cost_price' => 75000,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 10,
            'min_stock' => 2,
            'is_active' => true,
        ]);
    }

    public function test_sync_endpoints_require_authentication(): void
    {
        $this->postJson('/api/v1/sync/push', ['operations' => []])->assertUnauthorized();
        $this->getJson('/api/v1/sync/pull')->assertUnauthorized();
    }

    public function test_push_stores_transaction_with_items(): void
    {
        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-123',
            'operations' => [[
                'uuid' => 'op-111',
                'entity' => 'transaction',
                'entity_uuid' => 'tx-aaa',
                'action' => 'create',
                'payload' => [
                    'invoice_no' => 'INV-DEV123-20261228-0001',
                    'kasir_id' => $user->id,
                    'subtotal' => 125000,
                    'total' => 125000,
                    'payment_method' => 'tunai',
                    'paid_amount' => 150000,
                    'change_amount' => 25000,
                    'status' => 'lunas',
                    'items' => [[
                        'uuid' => 'ti-1',
                        'product_uuid' => $this->product->uuid,
                        'product_name' => 'Serum Vitamin C',
                        'price' => 125000,
                        'cost_price' => 75000,
                        'qty' => 1,
                        'subtotal' => 125000,
                    ]],
                ],
            ]],
        ]);

        $response->assertOk()->assertJsonPath('data.results.0.status', 'applied');

        $transaction = Transaction::where('uuid', 'tx-aaa')->firstOrFail();
        $this->assertSame('INV-DEV123-20261228-0001', $transaction->invoice_no);
        $this->assertSame('125000.00', $transaction->total);
        $this->assertNotNull($transaction->synced_at);
        $this->assertSame(1, $transaction->items()->count());
        $this->assertSame($this->product->id, $transaction->items()->first()->product_id);
    }

    public function test_push_stores_item_notes_and_pull_returns_them(): void
    {
        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-123',
            'operations' => [[
                'uuid' => 'op-notes',
                'entity' => 'transaction',
                'entity_uuid' => 'tx-notes',
                'action' => 'create',
                'payload' => [
                    'invoice_no' => 'INV-NOTES-1',
                    'kasir_id' => $user->id,
                    'subtotal' => 125000,
                    'total' => 125000,
                    'payment_method' => 'tunai',
                    'status' => 'lunas',
                    'items' => [[
                        'uuid' => 'ti-notes',
                        'product_uuid' => $this->product->uuid,
                        'product_name' => 'Serum',
                        'variant_label' => 'Ukuran: 30ml',
                        'notes' => 'Tanpa kemasan',
                        'price' => 125000,
                        'qty' => 1,
                        'subtotal' => 125000,
                    ]],
                ],
            ]],
        ])->assertOk()->assertJsonPath('data.results.0.status', 'applied');

        $item = TransactionItem::where('uuid', 'ti-notes')->firstOrFail();
        $this->assertSame('Tanpa kemasan', $item->notes);

        $pulled = $this->getJson('/api/v1/sync/pull')->assertOk();
        $this->assertSame('Tanpa kemasan', $pulled->json('data.transactions.0.items.0.notes'));
    }

    public function test_push_is_idempotent_for_duplicate_operations(): void
    {
        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        $payload = [
            'device_id' => 'dev-123',
            'operations' => [[
                'uuid' => 'op-111',
                'entity' => 'transaction',
                'entity_uuid' => 'tx-aaa',
                'action' => 'create',
                'payload' => [
                    'invoice_no' => 'INV-1',
                    'kasir_id' => $user->id,
                    'subtotal' => 125000,
                    'total' => 125000,
                    'payment_method' => 'tunai',
                    'items' => [[
                        'uuid' => 'ti-1',
                        'product_uuid' => $this->product->uuid,
                        'product_name' => 'Serum',
                        'price' => 125000,
                        'qty' => 1,
                        'subtotal' => 125000,
                    ]],
                ],
            ]],
        ];

        $this->postJson('/api/v1/sync/push', $payload)->assertOk();
        $this->postJson('/api/v1/sync/push', $payload)->assertOk();

        $this->assertSame(1, Transaction::count());
        $this->assertSame(1, SyncLog::count());
    }

    public function test_push_is_idempotent_by_transaction_uuid_even_with_new_operation_uuid(): void
    {
        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        $make = fn (string $opUuid) => $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-123',
            'operations' => [[
                'uuid' => $opUuid,
                'entity' => 'transaction',
                'entity_uuid' => 'tx-same',
                'action' => 'create',
                'payload' => [
                    'invoice_no' => 'INV-2',
                    'kasir_id' => $user->id,
                    'subtotal' => 125000,
                    'total' => 125000,
                    'payment_method' => 'tunai',
                    'items' => [[
                        'uuid' => 'ti-1',
                        'product_uuid' => $this->product->uuid,
                        'product_name' => 'Serum',
                        'price' => 125000,
                        'qty' => 1,
                        'subtotal' => 125000,
                    ]],
                ],
            ]],
        ]);

        $make('op-1')->assertOk();
        $make('op-2')->assertOk()->assertJsonPath('data.results.0.status', 'applied');

        $this->assertSame(1, Transaction::count());
    }

    public function test_kasbon_transaction_creates_receivable(): void
    {
        $user = User::factory()->owner()->create();
        $customer = Customer::create(['name' => 'Budi', 'phone' => '0812', 'type' => 'reguler']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-123',
            'operations' => [[
                'uuid' => 'op-kasbon',
                'entity' => 'transaction',
                'entity_uuid' => 'tx-kasbon',
                'action' => 'create',
                'payload' => [
                    'invoice_no' => 'INV-KASBON-1',
                    'kasir_id' => $user->id,
                    'customer_uuid' => $customer->uuid,
                    'subtotal' => 125000,
                    'total' => 125000,
                    'payment_method' => 'kasbon',
                    'status' => 'kasbon',
                    'items' => [[
                        'uuid' => 'ti-k',
                        'product_uuid' => $this->product->uuid,
                        'product_name' => 'Serum',
                        'price' => 125000,
                        'qty' => 1,
                        'subtotal' => 125000,
                    ]],
                ],
            ]],
        ])->assertOk();

        $receivable = Receivable::firstOrFail();

        $this->assertSame('125000.00', $receivable->total_amount);
        $this->assertSame('125000.00', $receivable->remaining);
        $this->assertSame('belum_lunas', $receivable->status);
        $this->assertSame('Budi', $receivable->customer_name);
    }

    public function test_kasir_cannot_push_master_data(): void
    {
        $kasir = User::factory()->kasir()->create();
        Sanctum::actingAs($kasir);

        $response = $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-kasir',
            'operations' => [[
                'uuid' => 'op-owner-only',
                'entity' => 'product',
                'entity_uuid' => 'prod-x',
                'action' => 'create',
                'payload' => ['uuid' => 'prod-x', 'name' => 'Hack', 'price' => 1, 'category_id' => $this->category->id],
            ]],
        ]);

        $response->assertOk()->assertJsonPath('data.results.0.status', 'failed');
        $this->assertSame(1, Product::count());
    }

    public function test_owner_can_push_master_data_upsert(): void
    {
        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner);

        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-owner',
            'operations' => [[
                'uuid' => 'op-cat',
                'entity' => 'category',
                'entity_uuid' => 'cat-new',
                'action' => 'create',
                'payload' => ['uuid' => 'cat-new', 'name' => 'Fashion', 'icon' => 'star', 'priority' => 1, 'is_visible' => true],
            ]],
        ])->assertOk();

        $this->assertDatabaseHas('categories', ['uuid' => 'cat-new', 'name' => 'Fashion']);

        // Upsert last-write-wins.
        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-owner',
            'operations' => [[
                'uuid' => 'op-cat-2',
                'entity' => 'category',
                'entity_uuid' => 'cat-new',
                'action' => 'update',
                'payload' => ['uuid' => 'cat-new', 'name' => 'Fashion & Style', 'icon' => 'star', 'priority' => 2, 'is_visible' => false],
            ]],
        ])->assertOk();

        $category = Category::where('uuid', 'cat-new')->firstOrFail();
        $this->assertSame('Fashion & Style', $category->name);
        $this->assertFalse($category->is_visible);
        $this->assertSame(2, Category::count());
    }

    public function test_push_reduces_product_stock_and_records_sale_movement(): void
    {
        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-1',
            'operations' => [[
                'uuid' => 'op-stock-1',
                'entity' => 'transaction',
                'entity_uuid' => 'tx-stock-1',
                'action' => 'create',
                'payload' => [
                    'invoice_no' => 'INV-STOCK-1',
                    'kasir_id' => $user->id,
                    'subtotal' => 375000,
                    'total' => 375000,
                    'payment_method' => 'tunai',
                    'paid_amount' => 375000,
                    'status' => 'lunas',
                    'items' => [[
                        'uuid' => 'ti-stock-1',
                        'product_uuid' => $this->product->uuid,
                        'product_name' => 'Serum Vitamin C',
                        'price' => 125000,
                        'qty' => 3,
                        'subtotal' => 375000,
                    ]],
                ],
            ]],
        ])->assertOk()->assertJsonPath('data.results.0.status', 'applied');

        $this->assertSame(7, $this->product->fresh()->stock);

        $movement = StockMovement::firstOrFail();
        $this->assertSame('sale', $movement->type);
        $this->assertSame(-3, $movement->qty);
        $this->assertSame(7, $movement->stock_after);
        $this->assertSame('transaction', $movement->reference_type);
        $this->assertNotNull($movement->reference_id);
        $this->assertSame($user->id, $movement->created_by);
    }

    public function test_push_does_not_reduce_stock_twice_when_retried(): void
    {
        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        $payload = [
            'device_id' => 'dev-1',
            'operations' => [[
                'uuid' => 'op-stock-1',
                'entity' => 'transaction',
                'entity_uuid' => 'tx-stock-1',
                'action' => 'create',
                'payload' => [
                    'invoice_no' => 'INV-STOCK-1',
                    'kasir_id' => $user->id,
                    'subtotal' => 250000,
                    'total' => 250000,
                    'payment_method' => 'tunai',
                    'items' => [[
                        'uuid' => 'ti-stock-1',
                        'product_uuid' => $this->product->uuid,
                        'product_name' => 'Serum Vitamin C',
                        'price' => 125000,
                        'qty' => 2,
                        'subtotal' => 250000,
                    ]],
                ],
            ]],
        ];

        $this->postJson('/api/v1/sync/push', $payload)->assertOk();
        $this->postJson('/api/v1/sync/push', $payload)->assertOk();

        $this->assertSame(8, $this->product->fresh()->stock);
        $this->assertSame(1, StockMovement::count());
    }

    public function test_push_does_not_reduce_stock_for_unlimited_stock_product(): void
    {
        $unlimited = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Jasa Packing',
            'price' => 5000,
            'unit' => 'pcs',
            'manage_stock' => false,
            'stock' => 0,
            'min_stock' => 0,
            'is_active' => true,
        ]);

        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-1',
            'operations' => [[
                'uuid' => 'op-unlimited',
                'entity' => 'transaction',
                'entity_uuid' => 'tx-unlimited',
                'action' => 'create',
                'payload' => [
                    'invoice_no' => 'INV-UNLIMITED',
                    'kasir_id' => $user->id,
                    'subtotal' => 5000,
                    'total' => 5000,
                    'payment_method' => 'tunai',
                    'items' => [[
                        'uuid' => 'ti-unlimited',
                        'product_uuid' => $unlimited->uuid,
                        'product_name' => 'Jasa Packing',
                        'price' => 5000,
                        'qty' => 1,
                        'subtotal' => 5000,
                    ]],
                ],
            ]],
        ])->assertOk();

        $this->assertSame(0, $unlimited->fresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_push_reduces_variant_option_stock_instead_of_product_stock(): void
    {
        $variant = ProductVariant::create([
            'product_id' => $this->product->id,
            'name' => 'Ukuran',
            'is_required' => true,
            'allow_multiple' => false,
            'price_mode' => 'replace',
        ]);
        $option = ProductVariantOption::create([
            'variant_id' => $variant->id,
            'label' => '37',
            'price' => 125000,
            'stock' => 4,
            'is_active' => true,
        ]);

        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-1',
            'operations' => [[
                'uuid' => 'op-option',
                'entity' => 'transaction',
                'entity_uuid' => 'tx-option',
                'action' => 'create',
                'payload' => [
                    'invoice_no' => 'INV-OPTION',
                    'kasir_id' => $user->id,
                    'subtotal' => 125000,
                    'total' => 125000,
                    'payment_method' => 'tunai',
                    'items' => [[
                        'uuid' => 'ti-option',
                        'product_uuid' => $this->product->uuid,
                        'variant_option_uuids' => [$option->uuid],
                        'product_name' => 'Serum Vitamin C',
                        'variant_label' => '37',
                        'price' => 125000,
                        'qty' => 2,
                        'subtotal' => 250000,
                    ]],
                ],
            ]],
        ])->assertOk()->assertJsonPath('data.results.0.status', 'applied');

        $this->assertSame(2, $option->fresh()->stock);
        $this->assertSame(10, $this->product->fresh()->stock); // stok produk induk tidak disentuh

        $movement = StockMovement::firstOrFail();
        $this->assertSame('sale', $movement->type);
        $this->assertSame(-2, $movement->qty);
        $this->assertSame($option->id, $movement->variant_option_id);
    }

    public function test_push_does_not_touch_parent_stock_for_product_with_variants(): void
    {
        ProductVariant::create([
            'product_id' => $this->product->id,
            'name' => 'Ukuran',
            'is_required' => true,
            'allow_multiple' => false,
            'price_mode' => 'replace',
        ]);

        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        // Item tanpa opsi pada produk bervarian → stok ada di opsi, produk induk tidak diubah.
        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-1',
            'operations' => [[
                'uuid' => 'op-variant-parent',
                'entity' => 'transaction',
                'entity_uuid' => 'tx-variant-parent',
                'action' => 'create',
                'payload' => [
                    'invoice_no' => 'INV-VARIANT-PARENT',
                    'kasir_id' => $user->id,
                    'subtotal' => 125000,
                    'total' => 125000,
                    'payment_method' => 'tunai',
                    'items' => [[
                        'uuid' => 'ti-variant-parent',
                        'product_uuid' => $this->product->uuid,
                        'product_name' => 'Serum Vitamin C',
                        'price' => 125000,
                        'qty' => 1,
                        'subtotal' => 125000,
                    ]],
                ],
            ]],
        ])->assertOk();

        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_push_counts_duplicate_option_keys_once(): void
    {
        $variant = ProductVariant::create([
            'product_id' => $this->product->id,
            'name' => 'Warna',
            'is_required' => true,
            'allow_multiple' => true,
            'price_mode' => 'add',
        ]);
        $option = ProductVariantOption::create([
            'variant_id' => $variant->id,
            'label' => 'Merah',
            'price' => 5000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-1',
            'operations' => [[
                'uuid' => 'op-dup-option',
                'entity' => 'transaction',
                'entity_uuid' => 'tx-dup-option',
                'action' => 'create',
                'payload' => [
                    'invoice_no' => 'INV-DUP-OPTION',
                    'kasir_id' => $user->id,
                    'subtotal' => 130000,
                    'total' => 130000,
                    'payment_method' => 'tunai',
                    'items' => [[
                        'uuid' => 'ti-dup-option',
                        'product_uuid' => $this->product->uuid,
                        // UUID sama dikirim dua kali → harus dipotong sekali saja.
                        'variant_option_uuids' => [$option->uuid, $option->uuid],
                        'product_name' => 'Serum Vitamin C',
                        'price' => 130000,
                        'qty' => 1,
                        'subtotal' => 130000,
                    ]],
                ],
            ]],
        ])->assertOk();

        $this->assertSame(4, $option->fresh()->stock);
        $this->assertSame(1, StockMovement::count());
    }

    public function test_push_rejects_unknown_entity(): void
    {
        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner);

        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev',
            'operations' => [[
                'uuid' => 'op-x',
                'entity' => 'bogus',
                'entity_uuid' => 'x',
            ]],
        ])->assertOk()->assertJsonPath('data.results.0.status', 'failed');
    }

    public function test_push_requires_operations_array(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create());

        $this->postJson('/api/v1/sync/push', [])->assertStatus(422);
    }

    public function test_push_stores_held_cart_and_can_delete_it(): void
    {
        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-1',
            'operations' => [[
                'uuid' => 'op-hc-1',
                'entity' => 'held_cart',
                'entity_uuid' => 'hc-1',
                'action' => 'create',
                'payload' => [
                    'label' => 'Pelanggan A',
                    'items' => [['product_uuid' => $this->product->uuid, 'qty' => 2, 'price' => 125000]],
                    'subtotal' => 250000,
                    'total' => 250000,
                ],
            ]],
        ])->assertOk()->assertJsonPath('data.results.0.status', 'applied');

        $this->assertDatabaseHas('held_carts', ['uuid' => 'hc-1', 'label' => 'Pelanggan A']);

        $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-1',
            'operations' => [[
                'uuid' => 'op-hc-2',
                'entity' => 'held_cart',
                'entity_uuid' => 'hc-1',
                'action' => 'delete',
            ]],
        ])->assertOk();

        $this->assertSoftDeleted('held_carts', ['uuid' => 'hc-1']);
    }

    public function test_pull_returns_all_master_data(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create());

        $response = $this->getJson('/api/v1/sync/pull');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'server_time', 'categories', 'products', 'product_variants',
                    'variant_options', 'discounts', 'customers', 'transactions',
                ],
            ]);

        $this->assertSame('Skincare', $response->json('data.categories.0.name'));
        $this->assertSame('Serum Vitamin C', $response->json('data.products.0.name'));
    }

    public function test_pull_since_only_returns_changed_rows(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create());

        $since = now()->subHour()->toIso8601String();

        $response = $this->getJson('/api/v1/sync/pull?since='.urlencode($since));

        $response->assertOk();
        $this->assertCount(1, $response->json('data.categories'));
    }

    public function test_session_authenticated_browser_can_pull_without_bearer_token(): void
    {
        // PWA memanggil API dengan cookie sesi (statefulApi), bukan bearer token.
        $this->actingAs(User::factory()->owner()->create());

        $this->getJson('/api/v1/sync/pull')
            ->assertOk()
            ->assertJsonStructure(['data' => ['server_time', 'categories', 'products']]);
    }

    public function test_session_authenticated_browser_can_push_without_bearer_token(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->postJson('/api/v1/sync/push', [
                'device_id' => 'dev-browser',
                'operations' => [[
                    'uuid' => 'op-session',
                    'entity' => 'customer',
                    'entity_uuid' => 'cust-session',
                    'action' => 'create',
                    'payload' => ['uuid' => 'cust-session', 'name' => 'Pelanggan Offline', 'phone' => '0812', 'type' => 'reguler'],
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('data.results.0.status', 'applied');

        $this->assertDatabaseHas('customers', ['uuid' => 'cust-session', 'name' => 'Pelanggan Offline']);
    }

    public function test_pull_includes_receivables(): void
    {
        $owner = User::factory()->owner()->create();
        $customer = Customer::create(['name' => 'Budi', 'phone' => '0812', 'type' => 'reguler']);
        $transaction = Transaction::create([
            'uuid' => 'tx-r',
            'invoice_no' => 'INV-R',
            'device_id' => 'dev-1',
            'kasir_id' => $owner->id,
            'subtotal' => 125000,
            'total' => 125000,
            'payment_method' => 'kasbon',
            'status' => 'kasbon',
        ]);
        Receivable::create([
            'transaction_id' => $transaction->id,
            'customer_id' => $customer->id,
            'customer_name' => 'Budi',
            'total_amount' => 125000,
            'paid_amount' => 0,
            'remaining' => 125000,
            'status' => 'belum_lunas',
        ]);

        Sanctum::actingAs($owner);

        $response = $this->getJson('/api/v1/sync/pull')->assertOk();

        $this->assertCount(1, $response->json('data.receivables'));
        $this->assertSame('Budi', $response->json('data.receivables.0.customer_name'));
        $this->assertSame('belum_lunas', $response->json('data.receivables.0.status'));
        $this->assertSame(125000, (int) $response->json('data.receivables.0.remaining'));
    }

    public function test_pull_for_kasir_only_returns_own_transactions(): void
    {
        $owner = User::factory()->owner()->create();
        $kasirA = User::factory()->kasir()->create();
        $kasirB = User::factory()->kasir()->create();

        foreach ([[$kasirA, 'tx-a'], [$kasirB, 'tx-b']] as [$kasir, $uuid]) {
            Transaction::create([
                'uuid' => $uuid,
                'invoice_no' => 'INV-'.$uuid,
                'device_id' => 'dev-1',
                'kasir_id' => $kasir->id,
                'subtotal' => 1000,
                'total' => 1000,
                'payment_method' => 'tunai',
                'paid_amount' => 1000,
                'status' => 'lunas',
            ]);
        }

        Sanctum::actingAs($kasirA);

        $response = $this->getJson('/api/v1/sync/pull');

        $response->assertOk();
        $uuids = collect($response->json('data.transactions'))->pluck('uuid')->all();
        $this->assertSame(['tx-a'], $uuids);

        Sanctum::actingAs($owner);
        $all = collect($this->getJson('/api/v1/sync/pull')->json('data.transactions'))->pluck('uuid')->all();
        $this->assertCount(2, $all);
    }

    public function test_kasir_can_only_create_customers_from_checkout(): void
    {
        $kasir = User::factory()->kasir()->create();
        $uuid = '0f8fad5b-d9cb-469f-a165-70867728950e';
        $push = fn (string $action, string $name) => $this->actingAs($kasir)->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-kasir',
            'operations' => [[
                'uuid' => 'op-'.$action.'-'.$name, 'entity' => 'customer', 'action' => $action, 'entity_uuid' => $uuid,
                'payload' => ['uuid' => $uuid, 'name' => $name, 'phone' => '0812', 'type' => 'vip'],
            ]],
        ])->assertOk();

        $push('create', 'Rina')->assertJsonPath('data.results.0.status', 'applied');
        // Kirim ulang & upaya mengubah tidak boleh menimpa data yang sudah ada.
        $push('create', 'Diganti')->assertJsonPath('data.results.0.status', 'applied');
        $this->assertNotSame('applied', $push('upsert', 'Diubah')->json('data.results.0.status'));

        $this->assertDatabaseHas('customers', ['uuid' => $uuid, 'name' => 'Rina', 'type' => 'reguler']);
        $this->assertDatabaseCount('customers', 1);
    }
}
