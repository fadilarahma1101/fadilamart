@extends('layouts.app')

@section('title', 'Catat Transaksi Stok — FadilaMart Inventory')

@section('content')
<div class="max-w-xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="dm-heading text-2xl font-semibold text-[#111111]">Catat Transaksi Stok</h1>
            <p class="text-sm text-[#71757D] mt-0.5">Penambahan (barang masuk) atau pengurangan (barang keluar) stok</p>
        </div>
        <a href="{{ route('transactions.index') }}" class="dm-btn-light px-4 py-2 rounded-full text-xs font-semibold">&larr; Riwayat</a>
    </div>

    <form method="POST" action="{{ route('transactions.store') }}" class="ag-stagger dm-card rounded-[24px] p-6 space-y-4">
        @csrf
        <div>
            <label for="product_id" class="block text-xs font-semibold text-[#111111] mb-1.5">Pilih Barang</label>
            <select id="product_id" name="product_id" required class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm">
                <option value="">-- Pilih barang --</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}" @selected((int) old('product_id', $selectedProductId) === $product->id)>
                        {{ $product->kode_sku }} &mdash; {{ $product->nama }} (Stok: {{ $product->stok }} {{ $product->satuan }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="tipe" class="block text-xs font-semibold text-[#111111] mb-1.5">Jenis Transaksi</label>
                <select id="tipe" name="tipe" required class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm">
                    <option value="masuk" @selected(old('tipe', $selectedTipe) === 'masuk')>Barang Masuk (+)</option>
                    <option value="keluar" @selected(old('tipe', $selectedTipe) === 'keluar')>Barang Keluar (-)</option>
                </select>
            </div>

            <div>
                <label for="jumlah" class="block text-xs font-semibold text-[#111111] mb-1.5">Jumlah</label>
                <input id="jumlah" type="number" name="jumlah" min="1" value="{{ old('jumlah', 1) }}" required
                       class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm tabular-nums">
            </div>
        </div>

        <div>
            <label for="waktu" class="block text-xs font-semibold text-[#111111] mb-1.5">Tanggal &amp; Waktu (opsional)</label>
            <input id="waktu" type="datetime-local" name="waktu" value="{{ old('waktu') }}"
                   class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm">
        </div>

        <div>
            <label for="catatan" class="block text-xs font-semibold text-[#111111] mb-1.5">Catatan</label>
            <textarea id="catatan" name="catatan" rows="3" placeholder="Contoh: Restok dari supplier atau penjualan harian"
                      class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm">{{ old('catatan') }}</textarea>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-black/[0.06]">
            <a href="{{ route('transactions.index') }}" class="dm-btn-light px-5 py-2 rounded-full text-xs font-semibold">
                Batal
            </a>
            <button type="submit" class="dm-btn-orange px-6 py-2 rounded-full text-xs font-semibold">
                Simpan Transaksi
            </button>
        </div>
    </form>
</div>
@endsection
