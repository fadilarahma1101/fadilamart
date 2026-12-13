<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mengelola pencatatan barang masuk/keluar dan riwayat transaksi stok.
 */
class StockTransactionController extends Controller
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function index(Request $request): View
    {
        $tipe = (string) $request->query('tipe', '');
        $search = trim((string) $request->query('q', ''));
        $productId = $request->integer('product_id');

        $transactions = StockTransaction::query()
            ->with(['product.category', 'user'])
            ->when(
                in_array($tipe, [StockTransaction::TIPE_MASUK, StockTransaction::TIPE_KELUAR], true),
                fn ($query) => $query->where('tipe', $tipe)
            )
            ->when($productId > 0, fn ($query) => $query->where('product_id', $productId))
            ->when($search !== '', function ($query) use ($search) {
                $keyword = '%'.mb_strtolower($search).'%';
                $query->whereHas('product', function ($sub) use ($keyword) {
                    $sub->whereRaw('LOWER(nama) LIKE ?', [$keyword])
                        ->orWhereRaw('LOWER(kode_sku) LIKE ?', [$keyword]);
                });
            })
            ->latest('waktu')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $products = Product::query()->orderBy('nama')->get(['id', 'kode_sku', 'nama']);

        return view('transactions.index', compact('transactions', 'products', 'tipe', 'search', 'productId'));
    }

    public function create(Request $request): View
    {
        $products = Product::query()->with('category')->orderBy('nama')->get();
        $selectedProductId = $request->integer('product_id');
        $selectedTipe = in_array(
            $request->query('tipe'),
            [StockTransaction::TIPE_MASUK, StockTransaction::TIPE_KELUAR],
            true
        )
            ? (string) $request->query('tipe')
            : StockTransaction::TIPE_MASUK;

        return view('transactions.create', compact('products', 'selectedProductId', 'selectedTipe'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'tipe' => ['required', Rule::in([StockTransaction::TIPE_MASUK, StockTransaction::TIPE_KELUAR])],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
            'waktu' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'product_id.required' => 'Pilih barang terlebih dahulu.',
            'product_id.exists' => 'Barang yang dipilih tidak ditemukan.',
            'tipe.required' => 'Pilih jenis transaksi.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah minimal 1.',
        ]);

        $product = Product::query()->findOrFail($validated['product_id']);
        $waktu = ! empty($validated['waktu']) ? Carbon::parse($validated['waktu']) : null;

        $this->stockService->record(
            product: $product,
            user: $request->user(),
            tipe: $validated['tipe'],
            jumlah: (int) $validated['jumlah'],
            catatan: $validated['catatan'] ?? null,
            waktu: $waktu,
        );

        $product->refresh();
        $label = $validated['tipe'] === StockTransaction::TIPE_MASUK ? 'Barang masuk' : 'Barang keluar';
        $message = "{$label} untuk \"{$product->nama}\" berhasil dicatat. Stok saat ini: {$product->stok} {$product->satuan}.";

        if ($product->isLowStock()) {
            $message .= ' Peringatan: stok mencapai batas minimum!';
        }

        return redirect()
            ->route('transactions.index')
            ->with('status', $message);
    }
}
