<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductPhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mengelola CRUD data barang beserta unggah foto barang.
 */
class ProductController extends Controller
{
    public function __construct(private readonly ProductPhotoStorage $photoStorage)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category_id');
        $onlyLowStock = $request->boolean('low_stock');

        $products = Product::query()
            ->with('category')
            ->when($search !== '', function ($query) use ($search) {
                $keyword = '%'.mb_strtolower($search).'%';
                $query->where(function ($sub) use ($keyword) {
                    $sub->whereRaw('LOWER(nama) LIKE ?', [$keyword])
                        ->orWhereRaw('LOWER(kode_sku) LIKE ?', [$keyword]);
                });
            })
            ->when($categoryId > 0, fn ($query) => $query->where('category_id', $categoryId))
            ->when($onlyLowStock, fn ($query) => $query->lowStock())
            ->orderBy('kode_sku')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()->orderBy('nama_kategori')->get();

        return view('products.index', compact('products', 'categories', 'search', 'categoryId', 'onlyLowStock'));
    }

    public function show(Product $product): View
    {
        Gate::authorize('view', $product);

        $product->load('category');
        $transactions = $product->stockTransactions()
            ->with('user')
            ->latest('waktu')
            ->latest('id')
            ->limit(15)
            ->get();

        return view('products.show', compact('product', 'transactions'));
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        $categories = Category::query()->orderBy('nama_kategori')->get();

        return view('products.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $validated = $this->validateProduct($request);

        if ($request->hasFile('foto')) {
            $validated['foto_url'] = $this->photoStorage->store($request->file('foto'));
        }

        unset($validated['foto'], $validated['hapus_foto']);
        $product = Product::query()->create($validated);

        return redirect()
            ->route('products.show', $product)
            ->with('status', "Barang \"{$product->nama}\" berhasil ditambahkan.");
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        $categories = Category::query()->orderBy('nama_kategori')->get();

        return view('products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $validated = $this->validateProduct($request, $product);

        if ($request->hasFile('foto')) {
            $validated['foto_url'] = $this->photoStorage->store(
                $request->file('foto'),
                $product->foto_url
            );
        } elseif ($request->boolean('hapus_foto') && $product->foto_url) {
            $this->photoStorage->delete($product->foto_url);
            $validated['foto_url'] = null;
        }

        unset($validated['foto'], $validated['hapus_foto']);
        $product->update($validated);

        return redirect()
            ->route('products.show', $product)
            ->with('status', "Data barang \"{$product->nama}\" berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $nama = $product->nama;
        $fotoUrl = $product->foto_url;

        $product->delete();
        $this->photoStorage->delete($fotoUrl);

        return redirect()
            ->route('products.index')
            ->with('status', "Barang \"{$nama}\" berhasil dihapus.");
    }

    /**
     * Validasi input form tambah dan ubah barang.
     *
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'kode_sku' => [
                'required',
                'string',
                'max:32',
                Rule::unique('products', 'kode_sku')->ignore($product?->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'harga' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'satuan' => ['required', 'string', 'max:32'],
            'stok' => ['required', 'integer', 'min:0', 'max:1000000'],
            'stok_minimum' => ['required', 'integer', 'min:0', 'max:1000000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
        ], [
            'kode_sku.required' => 'Kode SKU wajib diisi.',
            'kode_sku.unique' => 'Kode SKU sudah digunakan barang lain.',
            'nama.required' => 'Nama barang wajib diisi.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'harga.required' => 'Harga wajib diisi.',
            'satuan.required' => 'Satuan wajib diisi.',
            'stok.required' => 'Stok wajib diisi.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'foto.image' => 'File harus berupa gambar (JPG, PNG, atau WebP).',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);
    }
}
