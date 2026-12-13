<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Manajemen kategori barang FadilaMart (khusus Admin).
 */
class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('nama_kategori')
            ->get();

        return view('categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:255', 'unique:categories,nama_kategori'],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.unique' => 'Kategori sudah ada.',
        ]);

        Category::query()->create($validated);

        return redirect()
            ->route('categories.index')
            ->with('status', "Kategori \"{$validated['nama_kategori']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'nama_kategori')->ignore($category->id),
            ],
        ]);

        $category->update($validated);

        return redirect()
            ->route('categories.index')
            ->with('status', 'Nama kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->withErrors([
                'category' => "Kategori \"{$category->nama_kategori}\" tidak dapat dihapus karena masih memiliki barang.",
            ]);
        }

        $nama = $category->nama_kategori;
        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('status', "Kategori \"{$nama}\" berhasil dihapus.");
    }
}
