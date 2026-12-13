<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'kasir@fadilamart.test',
            'password' => Hash::make('Rahasia123'),
            'role' => User::ROLE_STAF,
            'aktif' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'kasir@fadilamart.test',
            'password' => 'Rahasia123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email' => 'nonaktif@fadilamart.test',
            'password' => Hash::make('Rahasia123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'nonaktif@fadilamart.test',
            'password' => 'Rahasia123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_invalid_password_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'user@fadilamart.test',
            'password' => Hash::make('PasswordBenar'),
        ]);

        $response = $this->post('/login', [
            'email' => 'user@fadilamart.test',
            'password' => 'PasswordSalah',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_staf_can_view_dashboard_and_products_but_cannot_delete_or_manage_users(): void
    {
        $staf = User::factory()->create(['role' => User::ROLE_STAF, 'aktif' => true]);
        $category = Category::query()->create(['nama_kategori' => 'Minuman']);
        $product = Product::query()->create([
            'kode_sku' => 'FM-999',
            'nama' => 'Teh Botol Uji',
            'category_id' => $category->id,
            'harga' => 5000,
            'satuan' => 'botol',
            'stok' => 10,
            'stok_minimum' => 3,
        ]);

        $this->actingAs($staf)->get('/dashboard')->assertOk();
        $this->actingAs($staf)->get('/products')->assertOk()->assertSee('Teh Botol Uji');
        $this->actingAs($staf)->delete("/products/{$product->id}")->assertForbidden();
        $this->actingAs($staf)->get('/users')->assertForbidden();
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_admin_can_delete_product_and_manage_users(): void
    {
        $admin = User::factory()->admin()->create(['aktif' => true]);
        $staf = User::factory()->create(['role' => User::ROLE_STAF, 'aktif' => true]);
        $category = Category::query()->create(['nama_kategori' => 'Minuman']);
        $product = Product::query()->create([
            'kode_sku' => 'FM-998',
            'nama' => 'Air Uji',
            'category_id' => $category->id,
            'harga' => 4000,
            'satuan' => 'botol',
            'stok' => 10,
            'stok_minimum' => 3,
        ]);

        $this->actingAs($admin)->get('/users')->assertOk();
        $this->actingAs($admin)->patch("/users/{$staf->id}/toggle-active")->assertRedirect('/users');
        $this->assertFalse($staf->fresh()->aktif);

        $this->actingAs($admin)->delete("/products/{$product->id}")->assertRedirect('/products');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
