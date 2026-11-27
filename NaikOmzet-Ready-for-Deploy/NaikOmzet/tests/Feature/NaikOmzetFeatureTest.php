<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NaikOmzetFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Pemilik Toko',
            'email' => 'admin@naikomzet.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
    }

    private function createKasir(): User
    {
        return User::create([
            'name' => 'Petugas Kasir',
            'email' => 'kasir@naikomzet.com',
            'password' => 'password',
            'role' => 'kasir',
        ]);
    }

    private function createProduct(int $stock = 10, int $minStock = 5): Product
    {
        $category = Category::create([
            'name' => 'Sembako Utama',
            'slug' => 'sembako-utama-'.uniqid(),
        ]);

        return Product::create([
            'category_id' => $category->id,
            'sku' => 'SKU-'.uniqid(),
            'name' => 'Beras Pandan Wangi 5kg',
            'unit' => 'karung',
            'cost_price' => 65000,
            'selling_price' => 75000,
            'stock' => $stock,
            'min_stock' => $minStock,
            'is_active' => true,
        ]);
    }

    public function test_landing_page_and_login_work(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/login')->assertStatus(200);

        $admin = $this->createAdmin();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_kasir_cannot_access_admin_only_pages(): void
    {
        $kasir = $this->createKasir();

        $this->actingAs($kasir)->get('/dashboard')->assertStatus(403);
        $this->actingAs($kasir)->get('/products')->assertStatus(403);
        $this->actingAs($kasir)->get('/reports')->assertStatus(403);
        $this->actingAs($kasir)->get('/pos')->assertStatus(200);
        $this->actingAs($kasir)->get('/transactions')->assertStatus(200);
    }

    public function test_admin_can_create_update_and_add_stock_product(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Bumbu Dapur', 'slug' => 'bumbu']);

        $this->actingAs($admin)->post('/products', [
            'category_id' => $category->id,
            'sku' => 'BMB-100',
            'name' => 'Garam Cap Kapal',
            'unit' => 'bks',
            'cost_price' => 2500,
            'selling_price' => 3500,
            'stock' => 20,
            'min_stock' => 5,
        ])->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'BMB-100')->firstOrFail();

        $this->actingAs($admin)->post(route('products.adjust-stock', $product), [
            'addition' => 10,
        ])->assertRedirect(route('products.index'));

        $this->assertEquals(30, $product->fresh()->stock);
    }

    public function test_pos_transaction_deducts_stock_atomically(): void
    {
        $kasir = $this->createKasir();
        $product = $this->createProduct(stock: 10);

        $this->actingAs($kasir)->post('/pos', [
            'customer_name' => 'Ibu Siti',
            'payment_method' => 'tunai',
            'paid_amount' => 200000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])->assertRedirect(route('pos.index'));

        $this->assertEquals(8, $product->fresh()->stock);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $kasir->id,
            'total_amount' => 150000,
            'paid_amount' => 200000,
            'change_amount' => 50000,
        ]);
    }

    public function test_pos_rejects_transaction_when_stock_is_insufficient(): void
    {
        $kasir = $this->createKasir();
        $product = $this->createProduct(stock: 8);

        $this->actingAs($kasir)->post('/pos', [
            'payment_method' => 'tunai',
            'paid_amount' => 1000000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 9],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertEquals(8, $product->fresh()->stock);
        $this->assertEquals(0, Transaction::count());
    }

    public function test_sold_product_is_deactivated_instead_of_deleted(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct(stock: 10);

        $this->actingAs($admin)->post('/pos', [
            'payment_method' => 'qris',
            'paid_amount' => 75000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $this->actingAs($admin)->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_active' => false,
        ]);
    }

    public function test_admin_can_view_dashboard_and_reports(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct(stock: 5, minStock: 5);

        $this->actingAs($admin)->post('/pos', [
            'payment_method' => 'tunai',
            'paid_amount' => 75000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $this->actingAs($admin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/reports')->assertStatus(200);
    }
}
