@extends('layouts.app')

@section('title', 'Daftar Barang — FadilaMart Inventory')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="dm-heading text-2xl font-semibold text-[#111111]">Daftar Barang</h1>
            <p class="text-sm text-[#71757D] mt-0.5">Kelola katalog 50 jenis barang dan pantau status stok</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('transactions.create') }}"
               class="dm-btn-light px-4 py-2 rounded-full text-xs font-semibold">
                Catat Masuk/Keluar
            </a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('products.create') }}"
                   class="dm-btn-orange px-4 py-2 rounded-full text-xs font-semibold">
                    + Tambah Barang
                </a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('products.index') }}" class="ag-stagger dm-card rounded-[24px] p-4 flex flex-col md:flex-row gap-3 md:items-center">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau kode SKU..."
               class="dm-input flex-1 rounded-full px-4 py-2 text-sm">
        <select name="category_id" class="dm-input rounded-full px-4 py-2 text-sm">
            <option value="">Semua Kategori</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected($categoryId === $category->id)>
                    {{ $category->nama_kategori }}
                </option>
            @endforeach
        </select>
        <label class="inline-flex items-center gap-2 text-xs font-medium text-[#111111] px-2">
            <input type="checkbox" name="low_stock" value="1" @checked($onlyLowStock) class="rounded border-slate-300 text-[#F36827]">
            Stok menipis saja
        </label>
        <div class="flex gap-2">
            <button type="submit" class="dm-btn-dark px-5 py-2 rounded-full text-xs font-semibold">
                Filter
            </button>
            @if($search !== '' || $categoryId > 0 || $onlyLowStock)
                <a href="{{ route('products.index') }}" class="dm-btn-light px-4 py-2 rounded-full text-xs font-semibold">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <div class="ag-stagger dm-card rounded-[24px] overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-[#FAFAFB] border-b border-black/[0.06] text-left text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">
                <tr>
                    <th class="px-5 py-3.5">SKU</th>
                    <th class="px-4 py-3.5">Nama Barang</th>
                    <th class="px-4 py-3.5">Kategori</th>
                    <th class="px-4 py-3.5">Harga</th>
                    <th class="px-4 py-3.5">Stok</th>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-black/[0.04]">
                @forelse($products as $product)
                <tr class="hover:bg-[#FAFAFB] transition-colors">
                    <td class="px-5 py-3.5 font-mono text-xs text-[#71757D]">{{ $product->kode_sku }}</td>
                    <td class="px-4 py-3 font-semibold text-[#111111]">
                        <a href="{{ route('products.show', $product) }}" class="hover:underline">
                            {{ $product->nama }}
                        </a>
                    </td>
                    <td class="px-4 py-3 text-[#71757D]">{{ $product->category->nama_kategori }}</td>
                    <td class="px-4 py-3 whitespace-nowrap tabular-nums text-[#111111]">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 whitespace-nowrap font-semibold text-[#111111] tabular-nums">{{ $product->stok }} {{ $product->satuan }}</td>
                    <td class="px-4 py-3">
                        @if($product->isLowStock())
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF0E8] text-[#D94F14]">Menipis</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#F2F3F5] text-[#111111]">Aman</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-3 text-xs font-semibold">
                            <a href="{{ route('transactions.create', ['product_id' => $product->id, 'tipe' => 'masuk']) }}" class="px-3 py-1 rounded-full bg-[#FFF0E8] text-[#D94F14] hover:bg-[#F36827] hover:text-white transition">Stok</a>
                            <a href="{{ route('products.show', $product) }}" class="text-[#71757D] hover:text-[#111111]">Detail</a>
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('products.edit', $product) }}" class="text-[#111111] hover:underline">Ubah</a>
                                <form method="POST" action="{{ route('products.destroy', $product) }}" class="inline" onsubmit="return confirm('Hapus barang {{ $product->nama }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-5 py-8 text-center text-[#71757D]">Barang tidak ditemukan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $products->links() }}
    </div>
</div>
@endsection
