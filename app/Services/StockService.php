<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Layanan pencatatan barang masuk dan keluar secara atomik.
 */
class StockService
{
    /**
     * Catat transaksi barang masuk atau keluar dan perbarui stok barang.
     *
     * @throws ValidationException
     */
    public function record(
        Product $product,
        User $user,
        string $tipe,
        int $jumlah,
        ?string $catatan = null,
        ?CarbonInterface $waktu = null
    ): StockTransaction {
        if (! in_array($tipe, [StockTransaction::TIPE_MASUK, StockTransaction::TIPE_KELUAR], true)) {
            throw new InvalidArgumentException('Tipe transaksi tidak valid.');
        }

        if ($jumlah <= 0) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah barang harus lebih dari 0.',
            ]);
        }

        return DB::transaction(function () use ($product, $user, $tipe, $jumlah, $catatan, $waktu) {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($tipe === StockTransaction::TIPE_KELUAR && $lockedProduct->stok < $jumlah) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok tidak mencukupi. Stok {$lockedProduct->nama} saat ini hanya {$lockedProduct->stok} {$lockedProduct->satuan}.",
                ]);
            }

            $newStock = $tipe === StockTransaction::TIPE_MASUK
                ? $lockedProduct->stok + $jumlah
                : $lockedProduct->stok - $jumlah;

            $lockedProduct->update(['stok' => $newStock]);

            return StockTransaction::query()->create([
                'product_id' => $lockedProduct->id,
                'user_id' => $user->id,
                'tipe' => $tipe,
                'jumlah' => $jumlah,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
                'waktu' => $waktu ?? now(),
            ]);
        });
    }
}
