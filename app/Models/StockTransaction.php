<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan transaksi barang masuk atau keluar.
 */
class StockTransaction extends Model
{
    use HasFactory;

    public const TIPE_MASUK = 'masuk';
    public const TIPE_KELUAR = 'keluar';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'user_id',
        'tipe',
        'jumlah',
        'catatan',
        'waktu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'waktu' => 'datetime',
        ];
    }

    /**
     * Barang yang terlibat dalam transaksi.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Pengguna yang mencatat transaksi.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
