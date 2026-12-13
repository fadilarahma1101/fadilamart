<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan inventaris lengkap: Ekspor CSV (FR-13) dan agregasi MapReduce per kategori (FR-14).
 */
class ReportController extends Controller
{
    public function stockCsv(): StreamedResponse
    {
        $filename = 'fadilamart-stok-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar terbaca rapi di Microsoft Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode SKU',
                'Nama Barang',
                'Kategori',
                'Harga (Rp)',
                'Satuan',
                'Stok',
                'Stok Minimum',
                'Status',
            ]);

            Product::query()
                ->with('category')
                ->orderBy('kode_sku')
                ->chunk(100, function ($products) use ($handle) {
                    foreach ($products as $product) {
                        fputcsv($handle, [
                            $this->sanitizeCsvCell($product->kode_sku),
                            $this->sanitizeCsvCell($product->nama),
                            $this->sanitizeCsvCell($product->category?->nama_kategori ?? '-'),
                            (string) $product->harga,
                            $this->sanitizeCsvCell($product->satuan),
                            (string) $product->stok,
                            (string) $product->stok_minimum,
                            $product->isLowStock() ? 'Menipis' : 'Aman',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function categorySummary(): View
    {
        $categories = Category::query()
            ->withCount('products')
            ->withSum('products', 'stok')
            ->orderBy('nama_kategori')
            ->get()
            ->keyBy('id');

        // Tahap MAP: Petakan setiap transaksi menjadi pasangan (category_id, metrik transaksi).
        $mapped = StockTransaction::query()
            ->with('product:id,category_id,harga')
            ->get()
            ->map(function (StockTransaction $trx): array {
                $categoryId = $trx->product?->category_id;
                $isMasuk = $trx->tipe === StockTransaction::TIPE_MASUK;
                $isKeluar = $trx->tipe === StockTransaction::TIPE_KELUAR;
                $harga = (float) ($trx->product?->harga ?? 0);

                return [
                    'category_id' => $categoryId,
                    'masuk' => $isMasuk ? $trx->jumlah : 0,
                    'keluar' => $isKeluar ? $trx->jumlah : 0,
                    'nilai_keluar' => $isKeluar ? ($trx->jumlah * $harga) : 0.0,
                    'transaksi' => 1,
                ];
            })
            ->filter(fn (array $pair) => $pair['category_id'] !== null);

        // Tahap SHUFFLE & REDUCE: Kelompokkan per category_id lalu reduksi totalnya.
        $reducedByCategory = $mapped
            ->groupBy('category_id')
            ->map(function ($group) {
                return $group->reduce(function (array $carry, array $item): array {
                    return [
                        'masuk' => $carry['masuk'] + $item['masuk'],
                        'keluar' => $carry['keluar'] + $item['keluar'],
                        'nilai_keluar' => $carry['nilai_keluar'] + $item['nilai_keluar'],
                        'transaksi' => $carry['transaksi'] + $item['transaksi'],
                    ];
                }, ['masuk' => 0, 'keluar' => 0, 'nilai_keluar' => 0.0, 'transaksi' => 0]);
            });

        $summary = $categories->map(function (Category $category) use ($reducedByCategory): array {
            $agg = $reducedByCategory->get($category->id, [
                'masuk' => 0,
                'keluar' => 0,
                'nilai_keluar' => 0.0,
                'transaksi' => 0,
            ]);

            return [
                'nama_kategori' => $category->nama_kategori,
                'jumlah_barang' => (int) $category->products_count,
                'stok_saat_ini' => (int) ($category->products_sum_stok ?? 0),
                'total_masuk' => $agg['masuk'],
                'total_keluar' => $agg['keluar'],
                'nilai_keluar' => $agg['nilai_keluar'],
                'total_transaksi' => $agg['transaksi'],
            ];
        })->sortByDesc('total_keluar')->values();

        return view('reports.category-summary', [
            'summary' => $summary,
            'totalMappedPairs' => $mapped->count(),
        ]);
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
