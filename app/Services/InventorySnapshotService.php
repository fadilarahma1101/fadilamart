<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;

/**
 * Menyusun ringkasan data inventaris terkini untuk dashboard dan data streaming SSE.
 */
class InventorySnapshotService
{
    /**
     * Ambil snapshot terkini inventaris beserta tanda versi perubahan.
     *
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        $totalJenisBarang = Product::query()->count();
        $totalStok = (int) Product::query()->sum('stok');
        $totalInventoryValue = (float) Product::query()
            ->selectRaw('COALESCE(SUM(harga * stok), 0) as total_nilai')
            ->value('total_nilai');

        $totalTransactions = StockTransaction::query()->count();
        $todayTransactions = StockTransaction::query()->whereDate('waktu', today())->count();
        $masukUnits = (int) StockTransaction::query()->where('tipe', StockTransaction::TIPE_MASUK)->sum('jumlah');
        $keluarUnits = (int) StockTransaction::query()->where('tipe', StockTransaction::TIPE_KELUAR)->sum('jumlah');
        $masukCount = StockTransaction::query()->where('tipe', StockTransaction::TIPE_MASUK)->count();
        $keluarCount = StockTransaction::query()->where('tipe', StockTransaction::TIPE_KELUAR)->count();

        $categories = Category::query()
            ->with(['products:id,category_id,stok,stok_minimum,harga'])
            ->orderBy('nama_kategori')
            ->get();

        $totalKategori = $categories->count();

        $categoryRings = $categories->map(function (Category $category): array {
            $totalItems = $category->products->count();
            $healthyItems = $category->products->filter(fn (Product $p) => ! $p->isLowStock())->count();
            $healthyPercent = $totalItems > 0 ? (int) round(($healthyItems / $totalItems) * 100) : 100;

            return [
                'id' => $category->id,
                'nama_kategori' => $category->nama_kategori,
                'total_items' => $totalItems,
                'healthy_items' => $healthyItems,
                'healthy_percent' => $healthyPercent,
                'total_stok' => (int) $category->products->sum('stok'),
                'low_items' => $totalItems - $healthyItems,
            ];
        })->values()->all();

        // Data arus transaksi 7 hari terakhir (nyata dari database)
        $startDate = now()->subDays(6)->startOfDay();
        $weekTransactions = StockTransaction::query()
            ->where('waktu', '>=', $startDate)
            ->get(['tipe', 'jumlah', 'waktu']);

        $dailyFlow = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dateKey = $date->format('Y-m-d');
            $dayItems = $weekTransactions->filter(
                fn (StockTransaction $trx) => $trx->waktu?->format('Y-m-d') === $dateKey
            );

            $dayMasuk = (int) $dayItems->where('tipe', StockTransaction::TIPE_MASUK)->sum('jumlah');
            $dayKeluar = (int) $dayItems->where('tipe', StockTransaction::TIPE_KELUAR)->sum('jumlah');

            $dailyFlow[] = [
                'label' => $date->translatedFormat('D'),
                'date' => $date->format('d/m'),
                'masuk' => $dayMasuk,
                'keluar' => $dayKeluar,
                'total' => $dayMasuk + $dayKeluar,
            ];
        }

        $lowStockProducts = Product::query()
            ->with('category')
            ->lowStock()
            ->orderBy('stok')
            ->get()
            ->map(fn (Product $item) => [
                'id' => $item->id,
                'kode_sku' => $item->kode_sku,
                'nama' => $item->nama,
                'kategori' => $item->category?->nama_kategori ?? '-',
                'stok' => $item->stok,
                'stok_minimum' => $item->stok_minimum,
                'satuan' => $item->satuan,
                'foto_url' => $item->foto_url,
                'show_url' => route('products.show', $item),
                'restock_url' => route('transactions.create', ['product_id' => $item->id, 'tipe' => 'masuk']),
            ])
            ->values()
            ->all();

        $recentTransactions = StockTransaction::query()
            ->with(['product', 'user'])
            ->latest('waktu')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (StockTransaction $trx) => [
                'id' => $trx->id,
                'product_nama' => $trx->product?->nama ?? '-',
                'kode_sku' => $trx->product?->kode_sku ?? '',
                'satuan' => $trx->product?->satuan ?? '',
                'foto_url' => $trx->product?->foto_url,
                'tipe' => $trx->tipe,
                'jumlah' => $trx->jumlah,
                'pelaku' => $trx->user?->nama ?? '-',
                'waktu' => $trx->waktu?->format('d/m/Y H:i') ?? '-',
            ])
            ->values()
            ->all();

        $version = $this->signature();

        return [
            'version' => $version,
            'updated_at' => now()->format('d/m/Y H:i:s'),
            'total_jenis_barang' => $totalJenisBarang,
            'total_stok' => $totalStok,
            'total_inventory_value' => $totalInventoryValue,
            'total_kategori' => $totalKategori,
            'total_transactions' => $totalTransactions,
            'today_transactions' => $todayTransactions,
            'masuk_units' => $masukUnits,
            'keluar_units' => $keluarUnits,
            'masuk_count' => $masukCount,
            'keluar_count' => $keluarCount,
            'low_stock_count' => count($lowStockProducts),
            'category_rings' => $categoryRings,
            'daily_flow' => $dailyFlow,
            'low_stock_products' => $lowStockProducts,
            'recent_transactions' => $recentTransactions,
        ];
    }

    /**
     * Hitung signature ringan untuk mendeteksi perubahan stok atau transaksi.
     */
    public function signature(): string
    {
        $productStats = Product::query()
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(stok), 0) as total_stok, MAX(updated_at) as last_updated')
            ->first();

        $latestTransactionId = (int) StockTransaction::query()->max('id');
        $categoryCount = Category::query()->count();

        return sha1(implode('|', [
            (string) ($productStats->cnt ?? 0),
            (string) ($productStats->total_stok ?? 0),
            (string) ($productStats->last_updated ?? ''),
            (string) $latestTransactionId,
            (string) $categoryCount,
        ]));
    }
}
