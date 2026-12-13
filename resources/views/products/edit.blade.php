@extends('layouts.app')

@section('title', 'Ubah Barang — FadilaMart Inventory')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="dm-heading text-2xl font-semibold text-[#111111]">Ubah Data Barang</h1>
            <p class="text-sm text-[#71757D] mt-0.5">{{ $product->kode_sku }} &mdash; {{ $product->nama }}</p>
        </div>
        <a href="{{ route('products.show', $product) }}" class="dm-btn-light px-4 py-2 rounded-full text-xs font-semibold">&larr; Kembali</a>
    </div>

    <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data"
          class="ag-stagger dm-card rounded-[24px] p-6 space-y-6">
        @csrf
        @method('PUT')
        @include('products._form')
        <div class="flex justify-end gap-3 pt-4 border-t border-black/[0.06]">
            <a href="{{ route('products.show', $product) }}" class="dm-btn-light px-5 py-2 rounded-full text-xs font-semibold">
                Batal
            </a>
            <button type="submit" class="dm-btn-dark px-6 py-2 rounded-full text-xs font-semibold">
                Perbarui Barang
            </button>
        </div>
    </form>
</div>
@endsection
