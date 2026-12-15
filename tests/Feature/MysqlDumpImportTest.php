<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\MysqlDumpImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MysqlDumpImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_does_not_insert_rows_from_fadilamart_sql(): void
    {
        $this->artisan('fadilamart:import-sql', ['--dry-run' => true])
            ->assertExitCode(0);

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Category::query()->count());
        $this->assertSame(0, Product::query()->count());
        $this->assertSame(0, StockTransaction::query()->count());
    }

    public function test_import_preserves_data_converts_boolean_and_is_idempotent(): void
    {
        $this->artisan('fadilamart:import-sql')
            ->assertExitCode(0);

        $this->assertSame(2, User::query()->count());
        $this->assertSame(5, Category::query()->count());
        $this->assertSame(50, Product::query()->count());
        $this->assertSame(1, StockTransaction::query()->count());
        $this->assertSame(0, DB::table('sessions')->count());

        $admin = User::query()->findOrFail(1);
        $this->assertSame('admin@fadilamart.test', $admin->email);
        $this->assertTrue($admin->aktif);

        $egg = Product::query()->findOrFail(26);
        $this->assertSame('Telur ayam (per butir)', $egg->nama);

        $pencil = Product::query()->findOrFail(48);
        $this->assertSame(71, $pencil->stok);

        $trx = StockTransaction::query()->findOrFail(1);
        $this->assertSame(48, $trx->product_id);
        $this->assertSame(33, $trx->jumlah);
        $this->assertSame('restok dari pak rahman', $trx->catatan);

        // Jalankan ulang kedua kali: tidak boleh menggandakan data
        $secondReport = app(MysqlDumpImporter::class)->import(base_path('fadilamart.sql'));
        $this->assertSame(0, $secondReport['tables']['users']['inserted']);
        $this->assertSame(2, $secondReport['tables']['users']['skipped']);
        $this->assertSame(0, $secondReport['tables']['products']['inserted']);
        $this->assertSame(50, $secondReport['tables']['products']['skipped']);
        $this->assertSame(50, Product::query()->count());
    }
}
