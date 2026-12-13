<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pengujian penerimaan menyeluruh berdasarkan Bagian 13 PRD FadilaMart.
 */
class PrdAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_is_available_for_azure_probe(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_end_to_end_prd_acceptance_scenarios(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        // 1. Akses aplikasi awal mengarah ke login
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('FadilaMart Inventory');

        // 2. Login tidak valid ditolak; login Staf dan Admin berhasil
        $this->post('/login', [
            'email' => 'admin@fadilamart.test',
            'password' => 'SalahTotal',
        ])->assertSessionHasErrors('email');

        $staf = User::query()->where('email', 'staf@fadilamart.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@fadilamart.test')->firstOrFail();

        // 3. Staf dapat mencari dari 50 barang, mencatat masuk/keluar, namun ditolak hapus/user/laporan
        $this->actingAs($staf)
            ->get('/products?q=Mie+instan')
            ->assertOk()
            ->assertSee('Mie instan goreng')
            ->assertSee('Mie instan kuah soto');

        $targetProduct = Product::query()->where('kode_sku', 'FM-001')->firstOrFail();

        $this->actingAs($staf)->delete("/products/{$targetProduct->id}")->assertForbidden();
        $this->actingAs($staf)->get('/users')->assertForbidden();
        $this->actingAs($staf)->get('/reports/category-summary')->assertForbidden();

        // 4. Staf mencatat barang keluar melebihi stok -> ditolak dengan pesan jelas
        $this->actingAs($staf)->post('/transactions', [
            'product_id' => $targetProduct->id,
            'tipe' => StockTransaction::TIPE_KELUAR,
            'jumlah' => 9999,
            'catatan' => 'Pengujian melebihi stok',
        ])->assertSessionHasErrors('jumlah');

        // 5. Staf mencatat barang keluar hingga stok <= stok_minimum -> peringatan muncul di dashboard & snapshot
        $jumlahKeluar = $targetProduct->stok - $targetProduct->stok_minimum;
        $this->actingAs($staf)->post('/transactions', [
            'product_id' => $targetProduct->id,
            'tipe' => StockTransaction::TIPE_KELUAR,
            'jumlah' => $jumlahKeluar,
            'catatan' => 'Penjualan hingga batas minimum',
        ])->assertRedirect('/transactions');

        $this->assertTrue($targetProduct->fresh()->isLowStock());
        $this->actingAs($staf)->get('/dashboard')->assertOk()->assertSee($targetProduct->nama);

        $snapshot = $this->actingAs($staf)->getJson('/dashboard/snapshot')->assertOk()->json();
        $lowSkus = array_column($snapshot['low_stock_products'], 'kode_sku');
        $this->assertContains('FM-001', $lowSkus);

        // 6. Admin mengunggah foto barang dan memverifikasi persistensi
        $foto = UploadedFile::fake()->image('mie-goreng.jpg', 320, 320);
        $this->actingAs($admin)->put("/products/{$targetProduct->id}", [
            'kode_sku' => $targetProduct->kode_sku,
            'nama' => $targetProduct->nama,
            'category_id' => $targetProduct->category_id,
            'harga' => $targetProduct->harga,
            'satuan' => $targetProduct->satuan,
            'stok' => $targetProduct->fresh()->stok,
            'stok_minimum' => $targetProduct->stok_minimum,
            'foto' => $foto,
        ])->assertRedirect(route('products.show', $targetProduct));

        $targetProduct->refresh();
        $this->assertNotNull($targetProduct->foto_url);
        $this->actingAs($admin)->get(route('products.show', $targetProduct))
            ->assertOk()
            ->assertSee($targetProduct->foto_url);

        // 7. Admin mengakses laporan MapReduce & ekspor CSV
        $this->actingAs($admin)->get('/reports/category-summary')
            ->assertOk()
            ->assertSee('Makanan Ringan dan Instan');

        $csv = $this->actingAs($admin)->get('/reports/stock-export')->assertOk()->streamedContent();
        $this->assertStringContainsString('FM-001', $csv);
        $this->assertStringContainsString('FM-050', $csv);
    }
}
