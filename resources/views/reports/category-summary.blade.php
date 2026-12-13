@extends('layouts.app')

@section('title', 'Laporan Per Kategori (MapReduce) — FadilaMart Inventory')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="dm-heading text-2xl font-semibold text-[#111111]">Laporan Agregasi Kategori</h1>
            <p class="text-sm text-[#71757D] mt-0.5">Simulasi pola MapReduce pada transaksi barang masuk &amp; keluar</p>
        </div>
        <a href="{{ route('reports.stock-csv') }}"
           class="dm-btn-orange inline-flex items-center justify-center px-5 py-2 rounded-full text-xs font-semibold">
            Unduh Stok CSV
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-sm">
        <div class="ag-stagger dm-card rounded-[24px] p-5">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FFF0E8] text-[#D94F14] text-[11px] font-semibold">Tahap 1 &bull; Map</span>
            <h2 class="dm-heading text-base font-semibold text-[#111111] mt-2">{{ $totalMappedPairs }} pasangan dipetakan</h2>
            <p class="text-[#71757D] mt-1.5 text-xs leading-relaxed">
                Setiap transaksi stok dipetakan menjadi pasangan kunci-nilai:
                <code class="px-1.5 py-0.5 rounded bg-[#F4F5F6] text-[#111111] font-semibold">(category_id, {masuk, keluar, nilai_keluar, 1})</code>.
            </p>
        </div>
        <div class="ag-stagger dm-card-dark rounded-[24px] p-5">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#F36827] text-white text-[11px] font-semibold">Tahap 2 &bull; Reduce</span>
            <h2 class="dm-heading text-base font-semibold text-white mt-2">{{ $summary->count() }} kategori teragregasi</h2>
            <p class="text-white/75 mt-1.5 text-xs leading-relaxed">
                Pasangan dikelompokkan berdasarkan <code class="px-1.5 py-0.5 rounded bg-white/10 text-white font-semibold">category_id</code>
                lalu direduksi menjadi total barang masuk, keluar, dan estimasi nilai keluar per kategori.
            </p>
        </div>
    </div>

    <div class="ag-stagger dm-card rounded-[24px] overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-[#FAFAFB] border-b border-black/[0.06] text-left text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">
                <tr>
                    <th class="px-5 py-3.5">Kategori</th>
                    <th class="px-4 py-3.5">Jenis Barang</th>
                    <th class="px-4 py-3.5">Stok Saat Ini</th>
                    <th class="px-4 py-3.5">Total Masuk</th>
                    <th class="px-4 py-3.5">Total Keluar</th>
                    <th class="px-4 py-3.5">Estimasi Nilai Keluar</th>
                    <th class="px-5 py-3.5">Jumlah Transaksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-black/[0.04]">
                @foreach($summary as $row)
                <tr class="hover:bg-[#FAFAFB] transition-colors">
                    <td class="px-5 py-3 font-semibold text-[#111111]">{{ $row['nama_kategori'] }}</td>
                    <td class="px-4 py-3 tabular-nums text-[#71757D]">{{ $row['jumlah_barang'] }}</td>
                    <td class="px-4 py-3 font-medium tabular-nums text-[#111111]">{{ number_format($row['stok_saat_ini'], 0, ',', '.') }}</td>
                    <td class="px-4 py-3 font-semibold text-[#D94F14] tabular-nums">+{{ number_format($row['total_masuk'], 0, ',', '.') }}</td>
                    <td class="px-4 py-3 font-semibold text-[#111111] tabular-nums">-{{ number_format($row['total_keluar'], 0, ',', '.') }}</td>
                    <td class="px-4 py-3 font-semibold text-[#111111] tabular-nums">Rp {{ number_format($row['nilai_keluar'], 0, ',', '.') }}</td>
                    <td class="px-5 py-3 tabular-nums text-[#71757D]">{{ $row['total_transaksi'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
