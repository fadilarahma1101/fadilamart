<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_staf_can_record_stock_in_and_stock_out(): void
    {
        $staf = User::factory()->create(['role' => User::ROLE_STAF]);
        $category = Category::query()->create(['nama_kategori' => 'Bahan Pokok']);
        $product = Product::query()->create([
            'kode_sku' => 'FM-601',
            'nama' => 'Beras 5 kg',
            'category_id' => $category->id,
            'harga' => 74000,
            'satuan' => 'karung',
            'stok' => 10,
            'stok_minimum' => 5,
        ]);

        $this->actingAs($staf)->post('/transactions', [
            'product_id' => $product->id,
            'tipe' => StockTransaction::TIPE_MASUK,
            'jumlah' => 8,
            'catatan' => 'Restok pagi',
        ])->assertRedirect('/transactions');

        $this->assertSame(18, $product->fresh()->stok);

        $this->actingAs($staf)->post('/transactions', [
            'product_id' => $product->id,
            'tipe' => StockTransaction::TIPE_KELUAR,
            'jumlah' => 14,
            'catatan' => 'Penjualan grosir',
        ])->assertRedirect('/transactions');

        $product->refresh();
        $this->assertSame(4, $product->stok);
        $this->assertTrue($product->isLowStock());

        $this->assertDatabaseCount('stock_transactions', 2);
        $this->assertDatabaseHas('stock_transactions', [
            'product_id' => $product->id,
            'user_id' => $staf->id,
            'tipe' => 'keluar',
            'jumlah' => 14,
        ]);

        $this->actingAs($staf)->get('/dashboard')->assertOk()->assertSee('Beras 5 kg');
        $this->actingAs($staf)->get('/transactions')->assertOk()->assertSee('Penjualan grosir');
    }

    public function test_stock_out_exceeding_available_stock_is_rejected(): void
    {
        $staf = User::factory()->create(['role' => User::ROLE_STAF]);
        $category = Category::query()->create(['nama_kategori' => 'Minuman']);
        $product = Product::query()->create([
            'kode_sku' => 'FM-602',
            'nama' => 'Air Mineral',
            'category_id' => $category->id,
            'harga' => 4000,
            'satuan' => 'botol',
            'stok' => 5,
            'stok_minimum' => 2,
        ]);

        $response = $this->actingAs($staf)->post('/transactions', [
            'product_id' => $product->id,
            'tipe' => StockTransaction::TIPE_KELUAR,
            'jumlah' => 9,
            'catatan' => 'Melebihi stok',
        ]);

        $response->assertSessionHasErrors('jumlah');
        $this->assertSame(5, $product->fresh()->stok);
        $this->assertDatabaseCount('stock_transactions', 0);
    }
}
