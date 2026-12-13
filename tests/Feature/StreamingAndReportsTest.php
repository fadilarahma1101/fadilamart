<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StreamingAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_snapshot_and_sse_stream_reflect_stock_changes(): void
    {
        $staf = User::factory()->create(['role' => User::ROLE_STAF]);
        $category = Category::query()->create(['nama_kategori' => 'Minuman']);
        $product = Product::query()->create([
            'kode_sku' => 'FM-701',
            'nama' => 'Air Streaming',
            'category_id' => $category->id,
            'harga' => 4000,
            'satuan' => 'botol',
            'stok' => 10,
            'stok_minimum' => 5,
        ]);

        $initial = $this->actingAs($staf)->getJson('/dashboard/snapshot')->assertOk()->json();
        $this->assertSame(10, $initial['total_stok']);
        $this->assertSame(0, $initial['low_stock_count']);

        app(StockService::class)->record(
            product: $product,
            user: $staf,
            tipe: StockTransaction::TIPE_KELUAR,
            jumlah: 6,
            catatan: 'Uji streaming'
        );

        $updated = $this->actingAs($staf)->getJson('/dashboard/snapshot')->assertOk()->json();
        $this->assertSame(4, $updated['total_stok']);
        $this->assertSame(1, $updated['low_stock_count']);
        $this->assertNotSame($initial['version'], $updated['version']);

        $streamResponse = $this->actingAs($staf)->get('/dashboard/stream?duration=1');
        $streamResponse->assertOk();
        $this->assertStringStartsWith('text/event-stream', (string) $streamResponse->headers->get('Content-Type'));
        $this->assertSame('no', $streamResponse->headers->get('X-Accel-Buffering'));

        $payload = $streamResponse->streamedContent();
        $this->assertStringContainsString('event: inventory-updated', $payload);
        $this->assertStringContainsString('Air Streaming', $payload);
    }

    public function test_admin_can_access_mapreduce_report_and_csv_export_while_staf_is_forbidden(): void
    {
        $admin = User::factory()->admin()->create();
        $staf = User::factory()->create(['role' => User::ROLE_STAF]);

        $catMinuman = Category::query()->create(['nama_kategori' => 'Minuman']);
        $catSnack = Category::query()->create(['nama_kategori' => 'Snack']);

        $p1 = Product::query()->create([
            'kode_sku' => 'FM-702',
            'nama' => 'Teh Kemasan',
            'category_id' => $catMinuman->id,
            'harga' => 5000,
            'satuan' => 'kotak',
            'stok' => 20,
            'stok_minimum' => 5,
        ]);

        $p2 = Product::query()->create([
            'kode_sku' => 'FM-703',
            'nama' => 'Keripik',
            'category_id' => $catSnack->id,
            'harga' => 10000,
            'satuan' => 'bungkus',
            'stok' => 15,
            'stok_minimum' => 5,
        ]);

        $stockService = app(StockService::class);
        $stockService->record($p1, $staf, StockTransaction::TIPE_MASUK, 10);
        $stockService->record($p1, $staf, StockTransaction::TIPE_KELUAR, 4);
        $stockService->record($p2, $staf, StockTransaction::TIPE_KELUAR, 3);

        // Staf ditolak melihat laporan lengkap (PRD Bagian 5)
        $this->actingAs($staf)->get('/reports/category-summary')->assertForbidden();
        $this->actingAs($staf)->get('/reports/stock-export')->assertForbidden();

        // Admin melihat laporan MapReduce dan CSV
        $reportResponse = $this->actingAs($admin)->get('/reports/category-summary');
        $reportResponse->assertOk()
            ->assertSee('Minuman')
            ->assertSee('Snack')
            ->assertSee('20.000'); // 4 * 5000 = Rp 20.000

        $csvResponse = $this->actingAs($admin)->get('/reports/stock-export');
        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('Kode SKU', $csv);
        $this->assertStringContainsString('FM-702', $csv);
        $this->assertStringContainsString('Teh Kemasan', $csv);
    }
}
