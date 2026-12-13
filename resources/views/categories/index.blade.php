@extends('layouts.app')

@section('title', 'Kategori Barang — FadilaMart Inventory')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="dm-heading text-2xl font-semibold text-[#111111]">Kategori Barang</h1>
        <p class="text-sm text-[#71757D] mt-0.5">Kelola pengelompokan barang FadilaMart</p>
    </div>

    <div class="ag-stagger dm-card rounded-[24px] p-5">
        <h2 class="text-xs font-semibold uppercase tracking-wider text-[#71757D] mb-3">Tambah Kategori Baru</h2>
        <form method="POST" action="{{ route('categories.store') }}" class="flex flex-col sm:flex-row gap-3">
            @csrf
            <input type="text" name="nama_kategori" placeholder="Nama kategori baru" required
                   class="dm-input flex-1 rounded-full px-4 py-2.5 text-sm">
            <button type="submit" class="dm-btn-orange px-6 py-2.5 rounded-full text-xs font-semibold">
                + Tambah Kategori
            </button>
        </form>
    </div>

    <div class="ag-stagger dm-card rounded-[24px] overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-[#FAFAFB] border-b border-black/[0.06] text-left text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">
                <tr>
                    <th class="px-5 py-3.5">Nama Kategori</th>
                    <th class="px-4 py-3.5">Jumlah Barang</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-black/[0.04]">
                @foreach($categories as $category)
                <tr class="hover:bg-[#FAFAFB] transition-colors">
                    <td class="px-5 py-3">
                        <form method="POST" action="{{ route('categories.update', $category) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PUT')
                            <input type="text" name="nama_kategori" value="{{ $category->nama_kategori }}" required
                                   class="dm-input rounded-full px-3.5 py-1.5 text-sm w-full max-w-xs">
                            <button type="submit" class="dm-btn-dark px-3.5 py-1.5 rounded-full text-xs font-semibold">Simpan</button>
                        </form>
                    </td>
                    <td class="px-4 py-3 font-medium text-[#111111] tabular-nums">{{ $category->products_count }} barang</td>
                    <td class="px-5 py-3 text-right">
                        @if($category->products_count === 0)
                            <form method="POST" action="{{ route('categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Hapus kategori {{ $category->nama_kategori }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                            </form>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#F2F3F5] text-[#71757D]">Digunakan</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
