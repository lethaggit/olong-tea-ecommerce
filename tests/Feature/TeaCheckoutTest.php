<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TeaCheckoutTest extends TestCase
{
    use DatabaseTransactions;

    private function product(array $attributes = []): Product
    {
        $key = strtolower((string) Str::ulid());

        return Product::create([
            'category_id' => ProductCategory::firstOrFail()->id,
            'sku' => 'TEST-'.substr($key, 0, 24),
            'name' => 'Trà kiểm thử '.$key,
            'slug' => 'tra-kiem-thu-'.$key,
            'description' => 'Mô tả trà dùng kiểm tra giao dịch.',
            'weight_grams' => 100,
            'price' => 120000,
            'stock_quantity' => 10,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    private function contact(): array
    {
        return [
            'recipient_name' => 'Khách kiểm thử',
            'recipient_phone' => '0990000010',
            'shipping_address' => 'Địa chỉ kiểm thử giao dịch',
        ];
    }

    private function quote(Product $product, int $quantity = 2): array
    {
        return ['id' => (int) $product->id, 'quantity' => $quantity, 'unit_price' => $product->price];
    }

    public function test_catalog_and_detail_only_show_active_products(): void
    {
        $active = $this->product();
        $inactive = $this->product(['is_active' => false]);
        $this->get(route('home', ['q' => $active->name]))->assertOk()->assertSee($active->name);
        $this->get(route('products.show', $active->slug))->assertOk();
        $this->get(route('products.show', $inactive->slug))->assertNotFound();
    }

    public function test_insufficient_stock_rolls_back_header_items_customer_and_previous_stock(): void
    {
        $first = $this->product();
        $second = $this->product(['stock_quantity' => 0]);
        $code = 'OL-'.Str::ulid();
        try {
            app(OrderService::class)->place($code, [$this->quote($first), $this->quote($second)], $this->contact());
            $this->fail('Expected insufficient stock to reject the order.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cart', $exception->errors());
        }
        $this->assertSame(10, $first->fresh()->stock_quantity);
        $this->assertFalse(Order::where('order_code', $code)->exists());
        $this->assertFalse(Customer::where('phone', '0990000010')->exists());
        $this->assertFalse($first->orderItems()->exists());
    }

    public function test_a_price_change_requires_a_new_confirmation(): void
    {
        $product = $this->product();
        $quote = [$this->quote($product)];
        $product->update(['price' => 150000]);
        try {
            app(OrderService::class)->place('OL-'.Str::ulid(), $quote, $this->contact());
            $this->fail('Expected the changed price to reject checkout.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cart', $exception->errors());
        }
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertFalse($product->orderItems()->exists());
    }

    public function test_retrying_an_order_deducts_stock_once_and_keeps_its_original_price(): void
    {
        $product = $this->product();
        $code = 'OL-'.Str::ulid();
        $orders = app(OrderService::class);
        $order = $orders->place($code, [$this->quote($product)], $this->contact());
        $product->update(['price' => 150000]);
        $retry = $orders->place($code, [$this->quote($product)], $this->contact());
        $this->assertEquals($order->id, $retry->id);
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(240000, $order->fresh()->total);
    }

    public function test_cancelling_a_pending_order_restores_stock_once(): void
    {
        $product = $this->product();
        $orders = app(OrderService::class);
        $order = $orders->place('OL-'.Str::ulid(), [$this->quote($product)], $this->contact());
        $orders->transition($order, 'CANCELLED');
        $orders->transition($order, 'CANCELLED');
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertSame('CANCELLED', $order->fresh()->status);
        $this->assertNull($order->fresh()->completed_at);
        $this->expectException(ValidationException::class);
        $orders->transition($order, 'SHIPPING');
    }

    public function test_completing_an_order_records_the_completion_time(): void
    {
        $product = $this->product();
        $orders = app(OrderService::class);
        $order = $orders->place('OL-'.Str::ulid(), [$this->quote($product)], $this->contact());
        $orders->transition($order, 'CONFIRMED');
        $orders->transition($order, 'SHIPPING');
        $orders->transition($order, 'COMPLETED');
        $this->assertNotNull($order->fresh()->completed_at);
        $this->assertSame('UTC', $order->fresh()->ordered_at->timezoneName);
        $this->assertSame(now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i'), $order->fresh()->ordered_at->timezone('Asia/Ho_Chi_Minh')->format('Y-m-d H:i'));
        $this->assertSame(8, $product->fresh()->stock_quantity);
    }

    public function test_checkout_uses_the_server_quote_and_does_not_create_duplicate_orders(): void
    {
        $product = $this->product();
        $code = 'OL-'.Str::ulid();
        $payload = [...$this->contact(), 'order_code' => $code, 'unit_price' => 1];
        $this->withSession([
            'cart' => [$product->id => 2],
            'checkout' => ['quote' => ['code' => $code, 'items' => [$this->quote($product)]]],
        ])->post(route('checkout.store'), $payload)->assertRedirect(route('checkout.success', $code));
        $this->post(route('checkout.store'), $payload)->assertRedirect(route('checkout.success', $code));
        $this->assertSame(1, Order::where('order_code', $code)->count());
        $order = Order::where('order_code', $code)->firstOrFail();
        $this->assertSame(240000, $order->total);
        $this->get(route('checkout.success', $code))->assertOk()->assertSee($code);
        $this->withSession(['checkout' => []])->get(route('checkout.success', $code))->assertNotFound();
    }

    public function test_guests_cannot_access_product_or_order_administration(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
    }

    public function test_admin_deleting_a_product_in_an_order_preserves_order_history(): void
    {
        $product = $this->product();
        $order = app(OrderService::class)->place('OL-'.Str::ulid(), [$this->quote($product)], $this->contact());
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))->assertRedirect();
        $this->assertFalse($product->fresh()->is_active);
        $this->assertSame(240000, $order->fresh()->total);
    }

    public function test_admin_stock_update_detects_a_concurrent_purchase(): void
    {
        $product = $this->product();
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $form = $product->only(['category_id', 'sku', 'name', 'slug', 'description', 'weight_grams', 'price', 'stock_quantity', 'is_active']);
        app(OrderService::class)->place('OL-'.Str::ulid(), [$this->quote($product)], $this->contact());
        $this->actingAs($admin)->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), [...$form, 'original_stock' => 10])
            ->assertSessionHasErrors('stock_quantity');
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->get(route('admin.products.edit', $product))
            ->assertSee('name="original_stock" value="10"', false);
    }

    public function test_admin_can_create_edit_and_delete_an_unused_product(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $slug = 'tra-admin-test-'.strtolower(Str::random(10));
        $data = [
            'category_id' => ProductCategory::firstOrFail()->id,
            'sku' => 'ADMIN-'.Str::random(10),
            'name' => 'Trà kiểm thử quản trị',
            'slug' => $slug,
            'description' => str_repeat('Trà thơm dịu. ', 60),
            'weight_grams' => 100,
            'price' => 110000,
            'stock_quantity' => 3,
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('tea.png', 20, 20),
        ];
        $this->actingAs($admin)->get(route('admin.products.create'))->assertOk();
        $this->post(route('admin.products.store'), $data)->assertRedirect(route('admin.products.index'));
        $product = Product::where('slug', $slug)->firstOrFail();
        $imagePath = Str::after($product->image_path, 'storage/');
        Storage::disk('public')->assertExists($imagePath);
        unset($data['image']);
        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee($data['name']);
        $this->put(route('admin.products.update', $product), [...$data, 'price' => 125000, 'original_stock' => 3])
            ->assertRedirect(route('admin.products.index'));
        $this->assertSame(125000, $product->fresh()->price);
        $this->delete(route('admin.products.destroy', $product))->assertRedirect();
        $this->assertFalse(Product::whereKey($product->id)->exists());
        Storage::disk('public')->delete($imagePath);
    }
}
