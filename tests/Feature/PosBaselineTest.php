<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CashRegister;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PosBaselineTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_protected_pages(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/pos')->assertRedirect('/login');
    }

    public function test_user_can_login_and_session_is_authenticated(): void
    {
        $user = User::factory()->create([
            'role' => 'cashier',
            'password' => Hash::make('secret-password'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('pos.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_cashier_cannot_access_administrative_product_management(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);

        $this->actingAs($cashier)
            ->get('/products')
            ->assertForbidden();
    }

    public function test_cashier_can_open_a_cash_register(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);

        $response = $this->actingAs($cashier)->post('/cash-registers/open', [
            'opening_amount' => 100,
        ]);

        $response->assertRedirect(route('pos.index'));
        $this->assertDatabaseHas('cash_registers', [
            'user_id' => $cashier->id,
            'opening_amount' => 100,
            'status' => 'open',
        ]);
    }

    public function test_cashier_is_sent_to_open_cash_register_before_using_pos(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);

        $this->actingAs($cashier)
            ->get('/pos')
            ->assertRedirect(route('cash_registers.create'));
    }

    public function test_user_can_add_a_product_to_a_table_order(): void
    {
        $waiter = User::factory()->create(['role' => 'waiter']);
        $area = Area::create(['name' => 'Salon']);
        $table = Table::create([
            'area_id' => $area->id,
            'name' => 'Mesa 1',
            'status' => 'available',
        ]);
        $category = Category::create(['name' => 'Bebidas', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cafe',
            'price' => 8,
            'stock' => 10,
            'is_active' => true,
            'is_saleable' => true,
        ]);

        $response = $this->actingAs($waiter)->post(route('pos.add', $table), [
            'product_id' => $product->id,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('orders', [
            'table_id' => $table->id,
            'user_id' => $waiter->id,
            'status' => 'pending',
            'total' => 8,
        ]);
        $this->assertDatabaseHas('order_details', [
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 8,
        ]);
    }

    public function test_cashier_can_checkout_a_ticket_and_decrement_stock(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $cashRegister = CashRegister::create([
            'user_id' => $cashier->id,
            'opening_time' => now(),
            'opening_amount' => 100,
            'status' => 'open',
        ]);
        $area = Area::create(['name' => 'Salon']);
        $table = Table::create([
            'area_id' => $area->id,
            'name' => 'Mesa 1',
            'status' => 'occupied',
        ]);
        $category = Category::create(['name' => 'Comidas', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Menu',
            'price' => 25,
            'stock' => 5,
            'is_active' => true,
            'is_saleable' => true,
        ]);
        $order = Order::create([
            'table_id' => $table->id,
            'user_id' => $cashier->id,
            'status' => 'pending',
            'total' => 25,
        ]);
        OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 25,
            'status' => 'served',
        ]);

        $response = $this->actingAs($cashier)->post(route('pos.checkout', $order), [
            'payment_method' => 'cash',
            'received_amount' => 25,
            'document_type' => 'Ticket',
        ]);

        $response->assertRedirect(route('pos.index'));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'completed',
            'payment_method' => 'cash',
            'cash_register_id' => $cashRegister->id,
            'sunat_status' => 'NOT_APPLICABLE',
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 4,
        ]);
    }

    public function test_cashier_cannot_use_pos_without_an_open_cash_register(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $area = Area::create(['name' => 'Salon']);
        $table = Table::create(['area_id' => $area->id, 'name' => 'Mesa 1', 'status' => 'available']);
        $category = Category::create(['name' => 'Bebidas', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cafe',
            'price' => 8,
            'stock' => 10,
            'is_active' => true,
            'is_saleable' => true,
        ]);

        $this->actingAs($cashier)
            ->post(route('pos.add', $table), ['product_id' => $product->id])
            ->assertRedirect(route('cash_registers.create'));
    }

    public function test_cash_payment_below_order_total_is_rejected(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        CashRegister::create([
            'user_id' => $cashier->id,
            'opening_time' => now(),
            'opening_amount' => 100,
            'status' => 'open',
        ]);
        $area = Area::create(['name' => 'Salon']);
        $table = Table::create(['area_id' => $area->id, 'name' => 'Mesa 1', 'status' => 'occupied']);
        $category = Category::create(['name' => 'Comidas', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Menu',
            'price' => 25,
            'stock' => 5,
            'is_active' => true,
            'is_saleable' => true,
        ]);
        $order = Order::create([
            'table_id' => $table->id,
            'user_id' => $cashier->id,
            'status' => 'pending',
            'total' => 25,
        ]);
        OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 25,
            'status' => 'served',
        ]);

        $this->actingAs($cashier)
            ->post(route('pos.checkout', $order), [
                'payment_method' => 'cash',
                'received_amount' => 20,
                'document_type' => 'Ticket',
            ])
            ->assertSessionHasErrors('received_amount');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 5]);
    }

    public function test_checkout_is_rolled_back_when_stock_is_insufficient(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        CashRegister::create([
            'user_id' => $cashier->id,
            'opening_time' => now(),
            'opening_amount' => 100,
            'status' => 'open',
        ]);
        $area = Area::create(['name' => 'Salon']);
        $table = Table::create(['area_id' => $area->id, 'name' => 'Mesa 1', 'status' => 'occupied']);
        $category = Category::create(['name' => 'Comidas', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Menu',
            'price' => 25,
            'stock' => 0,
            'is_active' => true,
            'is_saleable' => true,
        ]);
        $order = Order::create([
            'table_id' => $table->id,
            'user_id' => $cashier->id,
            'status' => 'pending',
            'total' => 25,
        ]);
        OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 25,
            'status' => 'served',
        ]);

        $this->actingAs($cashier)
            ->post(route('pos.checkout', $order), [
                'payment_method' => 'cash',
                'received_amount' => 25,
                'document_type' => 'Ticket',
            ])
            ->assertSessionHasErrors('order');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 0]);
    }

    public function test_waiter_cannot_modify_another_users_order_detail(): void
    {
        $owner = User::factory()->create(['role' => 'waiter']);
        $attacker = User::factory()->create(['role' => 'waiter']);
        $area = Area::create(['name' => 'Salon']);
        $table = Table::create(['area_id' => $area->id, 'name' => 'Mesa 1', 'status' => 'occupied']);
        $category = Category::create(['name' => 'Bebidas', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cafe',
            'price' => 8,
            'stock' => 10,
            'is_active' => true,
            'is_saleable' => true,
        ]);
        $order = Order::create([
            'table_id' => $table->id,
            'user_id' => $owner->id,
            'status' => 'pending',
            'total' => 8,
        ]);
        $detail = OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 8,
            'status' => 'pending',
        ]);

        $this->actingAs($attacker)
            ->post(route('pos.update', $detail), ['quantity' => 5])
            ->assertForbidden();

        $this->assertDatabaseHas('order_details', ['id' => $detail->id, 'quantity' => 1]);
    }

    public function test_inactive_product_cannot_be_added_to_an_order(): void
    {
        $waiter = User::factory()->create(['role' => 'waiter']);
        $area = Area::create(['name' => 'Salon']);
        $table = Table::create(['area_id' => $area->id, 'name' => 'Mesa 1', 'status' => 'available']);
        $category = Category::create(['name' => 'Bebidas', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Producto oculto',
            'price' => 8,
            'stock' => 10,
            'is_active' => false,
            'is_saleable' => false,
        ]);

        $this->actingAs($waiter)
            ->post(route('pos.add', $table), ['product_id' => $product->id])
            ->assertNotFound();

        $this->assertDatabaseMissing('orders', ['table_id' => $table->id]);
    }
}
