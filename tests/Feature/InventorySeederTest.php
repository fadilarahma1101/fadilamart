<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_5_categories_50_products_and_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Category::query()->count());
        $this->assertSame(50, Product::query()->count());

        $categories = Category::query()->withCount('products')->get();
        foreach ($categories as $category) {
            $this->assertSame(10, $category->products_count, "Kategori {$category->nama_kategori} harus berisi 10 barang.");
        }

        $this->assertDatabaseHas('users', [
            'email' => 'admin@fadilamart.test',
            'role' => User::ROLE_ADMIN,
            'aktif' => true,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'staf@fadilamart.test',
            'role' => User::ROLE_STAF,
            'aktif' => true,
        ]);
    }
}
