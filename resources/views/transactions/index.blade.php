@extends('layouts.app')

@section('title', 'Riwayat Transaksi Stok — FadilaMart Inventory')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="dm-heading text-2xl font-semibold text-[#111111]">Riwayat Transaksi Stok</h1>
            <p class="text-sm text-[#71757D] mt-0.5">Log seluruh barang masuk dan barang keluar beserta pelaku</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('transactions.create', ['tipe' => 'masuk']) }}"
               class="dm-btn-orange px-4 py-2 rounded-full text-xs font-semibold">
                + Barang Masuk
            </a>
            <a href="{{ route('transactions.create', ['tipe' => 'keluar']) }}"
               class="dm-btn-dark px-4 py-2 rounded-full text-xs font-semibold">
                - Barang Keluar
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('transactions.index') }}" class="ag-stagger dm-card rounded-[24px] p-4 flex flex-col md:flex-row gap-3">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau SKU barang..."
               class="dm-input flex-1 rounded-full px-4 py-2 text-sm">
        <select name="tipe" class="dm-input rounded-full px-4 py-2 text-sm">
            <option value="">Semua Tipe</option>
            <option value="masuk" @selected($tipe === 'masuk')>Barang Masuk</option>
            <option value="keluar" @selected($tipe === 'keluar')>Barang Keluar</option>
        </select>
        <select name="product_id" class="dm-input rounded-full px-4 py-2 text-sm">
            <option value="">Semua Barang</option>
            @foreach($products as $prod)
                <option value="{{ $prod->id }}" @selected($productId === $prod->id)>
                    {{ $prod->kode_sku }} &mdash; {{ $prod->nama }}
                </option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="dm-btn-dark px-5 py-2 rounded-full text-xs font-semibold">
                Filter
            </button>
            @if($search !== '' || $tipe !== '' || $productId > 0)
                <a href="{{ route('transactions.index') }}" class="dm-btn-light px-4 py-2 rounded-full text-xs font-semibold">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <div class="ag-stagger dm-card rounded-[24px] overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-[#FAFAFB] border-b border-black/[0.06] text-left text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">
                <tr>
                    <th class="px-5 py-3.5">Waktu</th>
                    <th class="px-4 py-3.5">Barang</th>
                    <th class="px-4 py-3.5">Tipe</th>
                    <th class="px-4 py-3.5">Jumlah</th>
                    <th class="px-4 py-3.5">Pelaku</th>
                    <th class="px-5 py-3.5">Catatan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-black/[0.04]">
                @forelse($transactions as $trx)
                <tr class="hover:bg-[#FAFAFB] transition-colors">
                    <td class="px-5 py-3 text-[#71757D] whitespace-nowrap tabular-nums">{{ $trx->waktu->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('products.show', $trx->product) }}" class="font-semibold text-[#111111] hover:underline">
                            {{ $trx->product->nama }}
                        </a>
                        <div class="text-xs text-[#71757D] font-mono">{{ $trx->product->kode_sku }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $trx->tipe === 'masuk' ? 'bg-[#FFF0E8] text-[#D94F14]' : 'bg-[#111111] text-white' }}">
                            {{ ucfirst($trx->tipe) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 font-semibold text-[#111111] tabular-nums">{{ $trx->jumlah }} {{ $trx->product->satuan }}</td>
                    <td class="px-4 py-3 text-[#111111]">{{ $trx->user->nama }}</td>
                    <td class="px-5 py-3 text-[#71757D]">{{ $trx->catatan ?? '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-8 text-center text-[#71757D]">Belum ada transaksi tercatat.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $transactions->links() }}
    </div>
</div>
@endsection
