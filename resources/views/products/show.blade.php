@extends('layouts.app')

@section('title', $product->nama.' — FadilaMart Inventory')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <a href="{{ route('products.index') }}" class="text-xs font-medium text-[#71757D] hover:text-[#111111]">&larr; Daftar Barang</a>
            <h1 class="dm-heading text-2xl font-semibold text-[#111111] mt-1">{{ $product->nama }}</h1>
            <p class="text-sm text-[#71757D] font-mono mt-0.5">{{ $product->kode_sku }} &bull; {{ $product->category->nama_kategori }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('transactions.create', ['product_id' => $product->id, 'tipe' => 'masuk']) }}"
               class="dm-btn-orange px-4 py-2 rounded-full text-xs font-semibold">
                + Barang Masuk
            </a>
            <a href="{{ route('transactions.create', ['product_id' => $product->id, 'tipe' => 'keluar']) }}"
               class="dm-btn-dark px-4 py-2 rounded-full text-xs font-semibold">
                - Barang Keluar
            </a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('products.edit', $product) }}"
                   class="dm-btn-light px-4 py-2 rounded-full text-xs font-semibold">
                    Ubah
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="ag-stagger dm-card rounded-[24px] p-5 flex flex-col items-center justify-center">
            @if($product->foto_url)
                <img src="{{ $product->foto_url }}" alt="{{ $product->nama }}" class="w-full max-h-64 object-contain rounded-2xl bg-[#FAFAFB] p-2">
            @else
                <div class="w-full h-48 rounded-2xl bg-[#FAFAFB] border border-black/[0.05] flex flex-col items-center justify-center gap-2 text-xs font-medium text-[#71757D]">
                    <svg class="w-7 h-7 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    Belum ada foto barang
                </div>
            @endif
        </div>

        <div class="ag-stagger md:col-span-2 dm-card rounded-[24px] p-6 grid grid-cols-2 gap-5 text-sm">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">Harga Satuan</p>
                <p class="dm-heading text-2xl font-semibold text-[#111111] tabular-nums mt-1">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">Kategori</p>
                <p class="text-base font-semibold text-[#111111] mt-1">{{ $product->category->nama_kategori }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">Stok Tersedia</p>
                <p class="dm-heading text-2xl font-semibold tabular-nums mt-1 {{ $product->isLowStock() ? 'text-[#D94F14]' : 'text-[#111111]' }}">
                    {{ $product->stok }} {{ $product->satuan }}
                </p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">Batas Stok Minimum</p>
                <p class="text-base font-semibold text-[#111111] tabular-nums mt-1">{{ $product->stok_minimum }} {{ $product->satuan }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">Status</p>
                <p class="mt-1.5">
                    @if($product->isLowStock())
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FFF0E8] text-[#D94F14]">Stok Menipis</span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#F2F3F5] text-[#111111]">Stok Aman</span>
                    @endif
                </p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">Terakhir Diperbarui</p>
                <p class="text-[#111111] font-medium tabular-nums mt-1">{{ $product->updated_at?->format('d/m/Y H:i') }}</p>
            </div>
        </div>
    </div>

    <div class="ag-stagger dm-card rounded-[24px] p-6">
        <h2 class="dm-heading text-base font-semibold text-[#111111] mb-4">Riwayat Transaksi Barang Ini</h2>
        @if($transactions->isEmpty())
            <p class="text-sm text-[#71757D]">Belum ada transaksi tercatat untuk barang ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="border-b border-black/[0.06] text-left text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">
                        <tr>
                            <th class="py-2.5 pr-4">Waktu</th>
                            <th class="py-2.5 pr-4">Tipe</th>
                            <th class="py-2.5 pr-4">Jumlah</th>
                            <th class="py-2.5 pr-4">Pelaku</th>
                            <th class="py-2.5">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/[0.04]">
                        @foreach($transactions as $trx)
                        <tr class="hover:bg-[#FAFAFB] transition-colors">
                            <td class="py-3 pr-4 text-[#71757D] whitespace-nowrap tabular-nums">{{ $trx->waktu->format('d/m/Y H:i') }}</td>
                            <td class="py-3 pr-4">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $trx->tipe === 'masuk' ? 'bg-[#FFF0E8] text-[#D94F14]' : 'bg-[#111111] text-white' }}">
                                    {{ ucfirst($trx->tipe) }}
                                </span>
                            </td>
                            <td class="py-3 pr-4 font-semibold text-[#111111] tabular-nums">{{ $trx->jumlah }} {{ $product->satuan }}</td>
                            <td class="py-3 pr-4 text-[#111111]">{{ $trx->user->nama }}</td>
                            <td class="py-3 text-[#71757D]">{{ $trx->catatan ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
