<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Mengisi 5 kategori dan 50 jenis barang awal sesuai Bagian 9 PRD FadilaMart.
 */
class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Makanan Ringan dan Instan' => [
                ['FM-001', 'Mie instan goreng', 3500, 'bungkus', 85, 20],
                ['FM-002', 'Mie instan kuah soto', 3500, 'bungkus', 70, 20],
                ['FM-003', 'Keripik kentang', 12000, 'bungkus', 32, 10],
                ['FM-004', 'Keripik singkong', 8500, 'bungkus', 28, 10],
                ['FM-005', 'Biskuit cokelat', 11000, 'bungkus', 24, 10],
                ['FM-006', 'Wafer krim', 9500, 'bungkus', 30, 10],
                ['FM-007', 'Roti tawar', 16000, 'bungkus', 6, 8],
                ['FM-008', 'Cokelat batangan', 14500, 'pcs', 22, 8],
                ['FM-009', 'Permen mint', 6000, 'bungkus', 40, 10],
                ['FM-010', 'Kacang atom', 7500, 'bungkus', 35, 10],
            ],
            'Minuman' => [
                ['FM-011', 'Air mineral 600 ml', 4000, 'botol', 120, 30],
                ['FM-012', 'Teh botol', 5000, 'botol', 60, 15],
                ['FM-013', 'Kopi sachet', 2500, 'sachet', 95, 25],
                ['FM-014', 'Susu UHT cokelat', 6500, 'kotak', 45, 12],
                ['FM-015', 'Susu UHT putih', 6500, 'kotak', 42, 12],
                ['FM-016', 'Minuman isotonik', 7500, 'botol', 30, 10],
                ['FM-017', 'Jus jeruk kemasan', 8000, 'kotak', 18, 10],
                ['FM-018', 'Teh celup', 9000, 'kotak', 25, 8],
                ['FM-019', 'Minuman soda', 7000, 'kaleng', 28, 10],
                ['FM-020', 'Sirup rasa jeruk', 22000, 'botol', 7, 8],
            ],
            'Bahan Pokok dan Dapur' => [
                ['FM-021', 'Beras 5 kg', 74000, 'karung', 18, 5],
                ['FM-022', 'Gula pasir 1 kg', 17500, 'bungkus', 34, 10],
                ['FM-023', 'Minyak goreng 1 liter', 18500, 'pouch', 30, 10],
                ['FM-024', 'Tepung terigu 1 kg', 13500, 'bungkus', 26, 8],
                ['FM-025', 'Garam dapur', 4500, 'bungkus', 40, 10],
                ['FM-026', 'Telur ayam (per butir)', 2200, 'butir', 25, 30],
                ['FM-027', 'Kecap manis', 15000, 'botol', 22, 8],
                ['FM-028', 'Saus sambal', 13000, 'botol', 24, 8],
                ['FM-029', 'Kaldu bubuk', 5500, 'renceng', 38, 10],
                ['FM-030', 'Bumbu penyedap', 5000, 'bungkus', 36, 10],
            ],
            'Kebersihan dan Perawatan Diri' => [
                ['FM-031', 'Sabun mandi batang', 5500, 'pcs', 44, 12],
                ['FM-032', 'Sampo sachet', 12000, 'renceng', 30, 10],
                ['FM-033', 'Pasta gigi', 14000, 'tube', 25, 8],
                ['FM-034', 'Sikat gigi', 9000, 'pcs', 20, 8],
                ['FM-035', 'Deterjen bubuk', 21000, 'bungkus', 24, 8],
                ['FM-036', 'Sabun cuci piring', 13500, 'pouch', 28, 8],
                ['FM-037', 'Pembersih lantai', 16500, 'pouch', 19, 6],
                ['FM-038', 'Tisu wajah', 12500, 'pack', 32, 10],
                ['FM-039', 'Pembalut wanita', 18000, 'pack', 22, 8],
                ['FM-040', 'Hand sanitizer', 15000, 'botol', 14, 6],
            ],
            'Perlengkapan Rumah dan Alat Tulis' => [
                ['FM-041', 'Baterai AA', 16000, 'pack', 20, 6],
                ['FM-042', 'Lampu LED 9 watt', 28000, 'pcs', 4, 5],
                ['FM-043', 'Korek api', 4000, 'pcs', 48, 12],
                ['FM-044', 'Lilin', 10000, 'pack', 18, 6],
                ['FM-045', 'Kantong plastik', 9500, 'pack', 35, 10],
                ['FM-046', 'Pulpen', 3500, 'pcs', 55, 15],
                ['FM-047', 'Buku tulis', 6000, 'pcs', 42, 12],
                ['FM-048', 'Pensil 2B', 4000, 'pcs', 38, 12],
                ['FM-049', 'Penghapus', 2500, 'pcs', 40, 10],
                ['FM-050', 'Lakban bening', 12000, 'roll', 16, 5],
            ],
        ];

        foreach ($catalog as $categoryName => $items) {
            $category = Category::query()->updateOrCreate(
                ['nama_kategori' => $categoryName]
            );

            foreach ($items as [$sku, $name, $price, $unit, $stock, $minStock]) {
                Product::query()->updateOrCreate(
                    ['kode_sku' => $sku],
                    [
                        'nama' => $name,
                        'category_id' => $category->id,
                        'harga' => $price,
                        'satuan' => $unit,
                        'stok' => $stock,
                        'stok_minimum' => $minStock,
                    ]
                );
            }
        }
    }
}
