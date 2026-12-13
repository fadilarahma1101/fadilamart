@extends('layouts.app')

@section('title', 'Dashboard — FadilaMart Inventory')

@section('content')
@php
    $healthyCount = max(0, $snapshot['total_jenis_barang'] - $snapshot['low_stock_count']);
    $healthyPct = $snapshot['total_jenis_barang'] > 0
        ? (int) round(($healthyCount / $snapshot['total_jenis_barang']) * 100)
        : 100;
    $maxDayTotal = max(1, collect($snapshot['daily_flow'])->max('total') ?? 1);
    $firstCat = $snapshot['category_rings'][0] ?? null;
    $secondCat = $snapshot['category_rings'][1] ?? null;
@endphp

<div class="space-y-5">
    <div id="live-alert-banner" class="hidden rounded-2xl border border-[#F36827]/30 bg-[#FFF0E8] px-4 py-3 text-sm text-[#111111]">
        <span class="font-semibold text-[#D94F14]">Pembaruan Real-Time:</span> <span id="live-alert-message"></span>
    </div>

    <!-- Bento Grid 3 Kolom (gaya Domora: Kiri 3 | Tengah 6 | Kanan 3) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- KOLOM KIRI (3 kolom): Stok Menipis + Kartu Dark Digest -->
        <div class="lg:col-span-3 space-y-5">
            <!-- Kartu Stok Menipis (gaya Contacts) -->
            <div class="ag-stagger dm-card rounded-[24px] p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <h2 class="dm-heading text-base font-semibold text-[#111111]">Stok Menipis</h2>
                        <span id="stat-low-stock" class="px-2 py-0.5 rounded-full bg-[#111111] text-white text-[11px] font-semibold tabular-nums">
                            {{ $snapshot['low_stock_count'] }}
                        </span>
                    </div>
                    <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="text-xs font-medium text-[#71757D] hover:text-[#111111]">
                        Semua
                    </a>
                </div>

                <div id="low-stock-empty" class="{{ count($snapshot['low_stock_products']) > 0 ? 'hidden' : '' }} rounded-2xl bg-[#FAFAFB] border border-black/[0.05] p-4 text-xs text-[#71757D]">
                    Seluruh stok barang aman di atas batas minimum.
                </div>

                <div id="low-stock-table-wrap" class="{{ count($snapshot['low_stock_products']) === 0 ? 'hidden' : '' }}">
                    <div id="low-stock-tbody" class="space-y-2.5">
                        @foreach($snapshot['low_stock_products'] as $idx => $item)
                            @if($idx === 0)
                                <div class="rounded-2xl border border-[#F36827] bg-white p-3.5 space-y-3 shadow-[0_6px_18px_rgba(243,104,39,0.08)]">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <a href="{{ $item['show_url'] }}" class="block text-sm font-semibold text-[#111111] truncate hover:underline">
                                                {{ $item['nama'] }}
                                            </a>
                                            <div class="text-[11px] text-[#71757D] tabular-nums">
                                                Sisa {{ $item['stok'] }} {{ $item['satuan'] }} &bull; Min {{ $item['stok_minimum'] }}
                                            </div>
                                        </div>
                                        <a href="{{ $item['show_url'] }}" class="h-7 w-7 rounded-full bg-[#111111] text-white flex items-center justify-center shrink-0 text-xs">
                                            &#8599;
                                        </a>
                                    </div>
                                    <a href="{{ $item['restock_url'] }}"
                                       class="dm-btn-orange w-full rounded-full py-2 text-xs font-semibold flex items-center justify-center gap-1.5">
                                        + Restok Sekarang
                                    </a>
                                </div>
                            @else
                                <div class="rounded-2xl bg-[#FAFAFB] border border-black/[0.05] p-3 flex items-center justify-between gap-2 hover:bg-white transition-colors">
                                    <div class="min-w-0">
                                        <a href="{{ $item['show_url'] }}" class="block text-xs font-semibold text-[#111111] truncate hover:underline">
                                            {{ $item['nama'] }}
                                        </a>
                                        <div class="text-[11px] text-[#D94F14] font-medium tabular-nums">
                                            {{ $item['stok'] }} {{ $item['satuan'] }} (min {{ $item['stok_minimum'] }})
                                        </div>
                                    </div>
                                    <a href="{{ $item['restock_url'] }}"
                                       title="Restok {{ $item['nama'] }}"
                                       class="h-7 w-7 rounded-full bg-white border border-black/10 text-[#111111] flex items-center justify-center shrink-0 text-xs hover:bg-[#111111] hover:text-white transition">
                                        &#8599;
                                    </a>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Kartu Dark Obsidian + Warm Tangerine Glow (gaya WEEKLY DIGEST) -->
            <div class="ag-stagger dm-card-dark rounded-[24px] p-5 space-y-5">
                <div class="space-y-2">
                    <div class="text-[10px] font-semibold uppercase tracking-widest text-white/55">Ringkasan Harian</div>
                    <p class="dm-heading text-lg font-medium leading-snug text-white">
                        <span id="stat-today-trx" class="font-bold tabular-nums">{{ $snapshot['today_transactions'] }}</span> transaksi stok tercatat pada hari ini
                    </p>
                </div>

                <a href="{{ route('transactions.create', ['tipe' => 'masuk']) }}"
                   class="w-full rounded-full bg-white text-[#111111] pl-4 pr-1.5 py-1.5 flex items-center justify-between text-xs font-semibold hover:bg-[#F5F5F6] transition">
                    <span>Catat Transaksi</span>
                    <span class="h-7 w-7 rounded-full bg-[#F36827] text-white flex items-center justify-center text-xs">&#8599;</span>
                </a>
            </div>
        </div>

        <!-- KOLOM TENGAH (6 kolom): Hero Ringkasan + Chart Pergerakan Stok -->
        <div class="lg:col-span-6 space-y-5">
            <!-- Hero Card (gaya Nova Residence) -->
            <div class="ag-stagger dm-card rounded-[24px] p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span id="stream-badge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-[#FFF0E8] text-[#D94F14]">
                        <span id="stream-dot" class="h-1.5 w-1.5 rounded-full bg-[#F36827]"></span>
                        <span id="stream-text">Data Streaming Aktif</span>
                    </span>
                    <span class="text-xs text-[#71757D] tabular-nums">
                        Sinkron <span id="last-updated" class="font-medium text-[#111111]">{{ $snapshot['updated_at'] }}</span>
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-center">
                    <div class="md:col-span-7 space-y-3">
                        <h1 class="dm-heading text-3xl sm:text-[34px] font-semibold text-[#111111] leading-[1.12]">
                            FadilaMart<br>Gudang Pusat
                        </h1>
                        <p class="text-xs text-[#71757D]">
                            Halo, {{ auth()->user()->nama }} &bull; Total valuasi persediaan saat ini
                        </p>

                        <div class="flex flex-wrap items-center gap-2.5 pt-1">
                            <span id="stat-inventory-value" class="dm-heading text-2xl sm:text-[28px] font-semibold text-[#111111] tabular-nums">
                                Rp {{ number_format($snapshot['total_inventory_value'], 0, ',', '.') }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#FFF0E8] text-[#D94F14] text-[11px] font-semibold tabular-nums">
                                {{ $healthyPct }}% aman
                            </span>
                        </div>

                        <div class="flex flex-wrap gap-2 pt-1 text-xs font-medium text-[#111111]">
                            <span class="px-3 py-1.5 rounded-full bg-[#F5F6F7] border border-black/[0.05] tabular-nums">
                                <span id="stat-total-jenis" class="font-semibold">{{ $snapshot['total_jenis_barang'] }}</span> Barang
                            </span>
                            <span class="px-3 py-1.5 rounded-full bg-[#F5F6F7] border border-black/[0.05] tabular-nums">
                                <span id="stat-total-stok" class="font-semibold">{{ number_format($snapshot['total_stok'], 0, ',', '.') }}</span> Unit
                            </span>
                            <span class="px-3 py-1.5 rounded-full bg-[#F5F6F7] border border-black/[0.05] tabular-nums">
                                <span id="stat-total-kategori" class="font-semibold">{{ $snapshot['total_kategori'] }}</span> Kategori
                            </span>
                        </div>
                    </div>

                    <!-- Panel Kanan Hero: Aksi Cepat & Badge Total Transaksi -->
                    <div class="md:col-span-5 rounded-[20px] bg-[#F7F7F8] border border-black/[0.05] p-4 flex flex-col justify-between gap-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-[#71757D]">Aksi Cepat</span>
                            <div class="h-11 w-11 rounded-full bg-[#111111] text-white flex flex-col items-center justify-center leading-none">
                                <span id="stat-total-trx" class="text-xs font-bold tabular-nums">{{ $snapshot['total_transactions'] }}</span>
                                <span class="text-[9px] text-white/70">trx</span>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <a href="{{ route('transactions.create', ['tipe' => 'masuk']) }}"
                               class="dm-btn-orange w-full rounded-full py-2 px-4 text-xs font-semibold flex items-center justify-between">
                                <span>+ Barang Masuk</span>
                                <span>&rarr;</span>
                            </a>
                            <a href="{{ route('transactions.create', ['tipe' => 'keluar']) }}"
                               class="dm-btn-dark w-full rounded-full py-2 px-4 text-xs font-semibold flex items-center justify-between">
                                <span>- Barang Keluar</span>
                                <span>&rarr;</span>
                            </a>
                            <a href="{{ route('products.index') }}"
                               class="dm-btn-light w-full rounded-full py-2 px-4 text-xs font-semibold flex items-center justify-between">
                                <span>Katalog 50 Barang</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chart Bento Card (gaya Price History) -->
            <div class="ag-stagger dm-card rounded-[24px] p-6 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="text-xs font-medium text-[#71757D]">Arus Pergerakan Stok (7 Hari)</div>
                        <div class="flex items-center gap-2.5 mt-1">
                            <span class="dm-heading text-2xl font-semibold text-[#111111] tabular-nums">
                                <span id="stat-flow-total">{{ number_format($snapshot['masuk_units'] + $snapshot['keluar_units'], 0, ',', '.') }}</span> Unit
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#FFF0E8] text-[#D94F14] text-[11px] font-semibold">
                                Masuk &amp; Keluar
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 text-xs text-[#71757D]">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-1.5 w-3 rounded-full bg-[#F36827]"></span> Barang Masuk
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-1.5 w-3 rounded-full bg-[#D4D6DC]"></span> Barang Keluar
                        </span>
                    </div>
                </div>

                <!-- Grafik Batang 7 Hari Nyata -->
                <div id="daily-flow-chart" class="grid grid-cols-7 gap-3 items-end h-36 pt-6 pb-2 border-b border-black/[0.06]">
                    @foreach($snapshot['daily_flow'] as $day)
                        @php
                            $masukH = $day['masuk'] > 0 ? max(16, (int) round(($day['masuk'] / $maxDayTotal) * 100)) : 6;
                            $keluarH = $day['keluar'] > 0 ? max(16, (int) round(($day['keluar'] / $maxDayTotal) * 100)) : 6;
                        @endphp
                        <div class="flex flex-col items-center gap-2 h-full justify-end group">
                            <div class="flex items-end gap-1 h-24 w-full justify-center">
                                <div class="w-2.5 rounded-full transition-all duration-300 {{ $day['masuk'] > 0 ? 'bg-[#F36827]' : 'bg-[#E5E7EB]' }}"
                                     style="height: {{ $masukH }}%"
                                     title="Masuk {{ $day['date'] }}: {{ $day['masuk'] }}"></div>
                                <div class="w-2.5 rounded-full transition-all duration-300 {{ $day['keluar'] > 0 ? 'bg-[#111111]' : 'bg-[#ECEDEF]' }}"
                                     style="height: {{ $keluarH }}%"
                                     title="Keluar {{ $day['date'] }}: {{ $day['keluar'] }}"></div>
                            </div>
                            <span class="text-[11px] text-[#71757D] font-medium">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                <!-- 3 Metrik Bawah (gaya Average value | Planning | Price per sq ft) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
                    <div>
                        <div class="text-[11px] text-[#71757D]">Total Barang Masuk</div>
                        <div class="flex items-baseline gap-2 mt-1">
                            <span id="stat-masuk-units" class="text-lg font-semibold text-[#111111] tabular-nums">+{{ number_format($snapshot['masuk_units'], 0, ',', '.') }}</span>
                            <span class="text-[11px] text-[#71757D] tabular-nums"><span id="stat-masuk-count">{{ $snapshot['masuk_count'] }}</span>x</span>
                        </div>
                    </div>
                    <div>
                        <div class="text-[11px] text-[#71757D]">Total Barang Keluar</div>
                        <div class="flex items-baseline gap-2 mt-1">
                            <span id="stat-keluar-units" class="text-lg font-semibold text-[#111111] tabular-nums">-{{ number_format($snapshot['keluar_units'], 0, ',', '.') }}</span>
                            <span class="text-[11px] text-[#71757D] tabular-nums"><span id="stat-keluar-count">{{ $snapshot['keluar_count'] }}</span>x</span>
                        </div>
                    </div>
                    <div>
                        <div class="text-[11px] text-[#71757D]">Kesehatan Katalog</div>
                        <div class="flex items-baseline gap-2 mt-1">
                            <span class="text-lg font-semibold text-[#111111] tabular-nums">{{ $healthyPct }}%</span>
                            <span class="text-[11px] text-[#71757D]">di atas minimum</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (3 kolom): Kategori Dual-Card + Transaksi Terbaru -->
        <div class="lg:col-span-3 space-y-5">
            <!-- Kategori Dual Card (gaya Aaradhya Homes putih + hitam) -->
            <div class="ag-stagger dm-card rounded-[24px] p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="dm-heading text-base font-semibold text-[#111111]">Kategori Utama</h2>
                        <p class="text-[11px] text-[#71757D]">Ringkasan stok per kelompok</p>
                    </div>
                    <a href="{{ auth()->user()->isAdmin() ? route('categories.index') : route('products.index') }}"
                       class="h-8 w-8 rounded-full bg-[#111111] text-white flex items-center justify-center text-xs hover:bg-[#F36827] transition">
                        &#8599;
                    </a>
                </div>

                @if($firstCat)
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-2xl bg-[#FAFAFB] border border-black/[0.06] p-3.5 space-y-2">
                        <div class="text-[11px] font-medium text-[#71757D] truncate">{{ $firstCat['nama_kategori'] }}</div>
                        <div class="text-lg font-bold text-[#111111] tabular-nums">{{ number_format($firstCat['total_stok'], 0, ',', '.') }}</div>
                        <div class="text-[10px] font-medium text-[#71757D] tabular-nums">{{ $firstCat['healthy_items'] }}/{{ $firstCat['total_items'] }} aman</div>
                    </div>
                    @if($secondCat)
                    <div class="rounded-2xl bg-[#111111] text-white p-3.5 space-y-2">
                        <div class="text-[11px] font-medium text-white/65 truncate">{{ $secondCat['nama_kategori'] }}</div>
                        <div class="text-lg font-bold tabular-nums">{{ number_format($secondCat['total_stok'], 0, ',', '.') }}</div>
                        <div class="text-[10px] font-medium text-[#F36827] tabular-nums">{{ $secondCat['healthy_items'] }}/{{ $secondCat['total_items'] }} aman</div>
                    </div>
                    @endif
                </div>
                @endif

                <!-- Daftar Kesehatan Semua Kategori -->
                <div id="category-rings-list" class="space-y-2 pt-1">
                    @foreach($snapshot['category_rings'] as $cat)
                        <div class="flex items-center justify-between text-xs py-1.5 border-b border-black/[0.04] last:border-0">
                            <span class="font-medium text-[#111111] truncate pr-2">{{ $cat['nama_kategori'] }}</span>
                            <span class="text-[#71757D] tabular-nums shrink-0">{{ $cat['healthy_percent'] }}%</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Transaksi Terbaru (gaya Interior gallery/activity card) -->
            <div class="ag-stagger dm-card rounded-[24px] p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="dm-heading text-base font-semibold text-[#111111]">Transaksi Terbaru</h2>
                        <p class="text-[11px] text-[#71757D]">Pergerakan stok terkini</p>
                    </div>
                    <a href="{{ route('transactions.index') }}" class="text-xs font-medium text-[#71757D] hover:text-[#111111]">
                        Riwayat
                    </a>
                </div>

                <div id="recent-trx-empty" class="{{ count($snapshot['recent_transactions']) > 0 ? 'hidden' : '' }} rounded-2xl bg-[#FAFAFB] border border-black/[0.05] p-4 text-xs text-[#71757D]">
                    Belum ada transaksi barang masuk atau keluar.
                </div>

                <div id="recent-trx-table-wrap" class="{{ count($snapshot['recent_transactions']) === 0 ? 'hidden' : '' }}">
                    <div id="recent-trx-tbody" class="space-y-2.5">
                        @foreach($snapshot['recent_transactions'] as $trx)
                            <div class="rounded-2xl bg-[#FAFAFB] border border-black/[0.05] p-3 flex items-center justify-between gap-2.5">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-[#111111] truncate">{{ $trx['product_nama'] }}</div>
                                    <div class="text-[10px] text-[#71757D] truncate tabular-nums">{{ $trx['pelaku'] }} &bull; {{ $trx['waktu'] }}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold shrink-0 tabular-nums {{ $trx['tipe'] === 'masuk' ? 'bg-[#FFF0E8] text-[#D94F14]' : 'bg-[#111111] text-white' }}">
                                    {{ $trx['tipe'] === 'masuk' ? '+' : '-' }}{{ $trx['jumlah'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    let currentVersion = @json($snapshot['version']);
    let previousLowCount = @json($snapshot['low_stock_count']);

    const badge = document.getElementById('stream-badge');
    const dot = document.getElementById('stream-dot');
    const statusText = document.getElementById('stream-text');
    const alertBanner = document.getElementById('live-alert-banner');
    const alertMessage = document.getElementById('live-alert-message');

    function fmtId(num) {
        return Number(num || 0).toLocaleString('id-ID');
    }

    function setStreamState(connected) {
        if (connected) {
            badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-[#FFF0E8] text-[#D94F14]';
            dot.className = 'h-1.5 w-1.5 rounded-full bg-[#F36827]';
            statusText.textContent = 'Data Streaming Aktif';
        } else {
            badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600';
            dot.className = 'h-1.5 w-1.5 rounded-full bg-slate-400';
            statusText.textContent = 'Menyambung ulang...';
        }
    }

    function renderLowStock(items) {
        const emptyEl = document.getElementById('low-stock-empty');
        const wrapEl = document.getElementById('low-stock-table-wrap');
        const container = document.getElementById('low-stock-tbody');

        container.textContent = '';
        if (!items || items.length === 0) {
            emptyEl.classList.remove('hidden');
            wrapEl.classList.add('hidden');
            return;
        }

        emptyEl.classList.add('hidden');
        wrapEl.classList.remove('hidden');

        items.forEach(function (item, idx) {
            if (idx === 0) {
                const card = document.createElement('div');
                card.className = 'rounded-2xl border border-[#F36827] bg-white p-3.5 space-y-3 shadow-[0_6px_18px_rgba(243,104,39,0.08)]';

                const top = document.createElement('div');
                top.className = 'flex items-center justify-between gap-2';

                const info = document.createElement('div');
                info.className = 'min-w-0';
                const link = document.createElement('a');
                link.href = item.show_url;
                link.className = 'block text-sm font-semibold text-[#111111] truncate hover:underline';
                link.textContent = item.nama;
                const sub = document.createElement('div');
                sub.className = 'text-[11px] text-[#71757D] tabular-nums';
                sub.textContent = 'Sisa ' + item.stok + ' ' + item.satuan + ' • Min ' + item.stok_minimum;
                info.appendChild(link);
                info.appendChild(sub);

                const arrow = document.createElement('a');
                arrow.href = item.show_url;
                arrow.className = 'h-7 w-7 rounded-full bg-[#111111] text-white flex items-center justify-center shrink-0 text-xs';
                arrow.textContent = '\u2197';

                top.appendChild(info);
                top.appendChild(arrow);

                const cta = document.createElement('a');
                cta.href = item.restock_url;
                cta.className = 'dm-btn-orange w-full rounded-full py-2 text-xs font-semibold flex items-center justify-center gap-1.5';
                cta.textContent = '+ Restok Sekarang';

                card.appendChild(top);
                card.appendChild(cta);
                container.appendChild(card);
            } else {
                const card = document.createElement('div');
                card.className = 'rounded-2xl bg-[#FAFAFB] border border-black/[0.05] p-3 flex items-center justify-between gap-2 hover:bg-white transition-colors';

                const info = document.createElement('div');
                info.className = 'min-w-0';
                const link = document.createElement('a');
                link.href = item.show_url;
                link.className = 'block text-xs font-semibold text-[#111111] truncate hover:underline';
                link.textContent = item.nama;
                const sub = document.createElement('div');
                sub.className = 'text-[11px] text-[#D94F14] font-medium tabular-nums';
                sub.textContent = item.stok + ' ' + item.satuan + ' (min ' + item.stok_minimum + ')';
                info.appendChild(link);
                info.appendChild(sub);

                const arrow = document.createElement('a');
                arrow.href = item.restock_url;
                arrow.className = 'h-7 w-7 rounded-full bg-white border border-black/10 text-[#111111] flex items-center justify-center shrink-0 text-xs hover:bg-[#111111] hover:text-white transition';
                arrow.textContent = '\u2197';

                card.appendChild(info);
                card.appendChild(arrow);
                container.appendChild(card);
            }
        });
    }

    function renderTransactions(items) {
        const emptyEl = document.getElementById('recent-trx-empty');
        const wrapEl = document.getElementById('recent-trx-table-wrap');
        const container = document.getElementById('recent-trx-tbody');

        container.textContent = '';
        if (!items || items.length === 0) {
            emptyEl.classList.remove('hidden');
            wrapEl.classList.add('hidden');
            return;
        }

        emptyEl.classList.add('hidden');
        wrapEl.classList.remove('hidden');

        items.forEach(function (trx) {
            const row = document.createElement('div');
            row.className = 'rounded-2xl bg-[#FAFAFB] border border-black/[0.05] p-3 flex items-center justify-between gap-2.5';

            const left = document.createElement('div');
            left.className = 'min-w-0';
            const nameDiv = document.createElement('div');
            nameDiv.className = 'text-xs font-semibold text-[#111111] truncate';
            nameDiv.textContent = trx.product_nama;
            const metaDiv = document.createElement('div');
            metaDiv.className = 'text-[10px] text-[#71757D] truncate tabular-nums';
            metaDiv.textContent = trx.pelaku + ' • ' + trx.waktu;
            left.appendChild(nameDiv);
            left.appendChild(metaDiv);

            const pill = document.createElement('span');
            pill.className = 'px-2.5 py-1 rounded-full text-[11px] font-semibold shrink-0 tabular-nums ' +
                (trx.tipe === 'masuk' ? 'bg-[#FFF0E8] text-[#D94F14]' : 'bg-[#111111] text-white');
            pill.textContent = (trx.tipe === 'masuk' ? '+' : '-') + trx.jumlah;

            row.appendChild(left);
            row.appendChild(pill);
            container.appendChild(row);
        });
    }

    function renderCategoryList(rings) {
        const container = document.getElementById('category-rings-list');
        if (!container || !rings) return;

        container.textContent = '';
        rings.forEach(function (cat) {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between text-xs py-1.5 border-b border-black/[0.04] last:border-0';
            const name = document.createElement('span');
            name.className = 'font-medium text-[#111111] truncate pr-2';
            name.textContent = cat.nama_kategori;
            const pct = document.createElement('span');
            pct.className = 'text-[#71757D] tabular-nums shrink-0';
            pct.textContent = cat.healthy_percent + '%';
            row.appendChild(name);
            row.appendChild(pct);
            container.appendChild(row);
        });
    }

    function applySnapshot(data) {
        document.getElementById('last-updated').textContent = data.updated_at;
        document.getElementById('stat-total-jenis').textContent = String(data.total_jenis_barang);
        document.getElementById('stat-total-stok').textContent = fmtId(data.total_stok);
        document.getElementById('stat-total-kategori').textContent = String(data.total_kategori);
        document.getElementById('stat-low-stock').textContent = String(data.low_stock_count);

        const valEl = document.getElementById('stat-inventory-value');
        if (valEl && typeof data.total_inventory_value !== 'undefined') {
            valEl.textContent = 'Rp ' + fmtId(Math.round(data.total_inventory_value));
        }

        if (typeof data.total_transactions !== 'undefined') {
            document.getElementById('stat-total-trx').textContent = String(data.total_transactions);
            document.getElementById('stat-masuk-count').textContent = String(data.masuk_count || 0);
            document.getElementById('stat-keluar-count').textContent = String(data.keluar_count || 0);
            document.getElementById('stat-masuk-units').textContent = '+' + fmtId(data.masuk_units);
            document.getElementById('stat-keluar-units').textContent = '-' + fmtId(data.keluar_units);
            document.getElementById('stat-today-trx').textContent = String(data.today_transactions || 0);
            const flowEl = document.getElementById('stat-flow-total');
            if (flowEl) {
                flowEl.textContent = fmtId((data.masuk_units || 0) + (data.keluar_units || 0));
            }
        }

        renderLowStock(data.low_stock_products);
        renderTransactions(data.recent_transactions);
        renderCategoryList(data.category_rings);

        if (data.version !== currentVersion) {
            if (data.low_stock_count > previousLowCount) {
                alertMessage.textContent = 'Terdapat barang yang stoknya mencapai batas minimum (' + data.low_stock_count + ' barang).';
            } else {
                alertMessage.textContent = 'Stok atau transaksi inventaris baru saja diperbarui pada ' + data.updated_at + '.';
            }
            alertBanner.classList.remove('hidden');
            currentVersion = data.version;
            previousLowCount = data.low_stock_count;
        }
    }

    if (typeof EventSource !== 'undefined') {
        const source = new EventSource(@json(route('dashboard.stream')));
        source.onopen = function () {
            setStreamState(true);
        };
        source.addEventListener('inventory-updated', function (event) {
            setStreamState(true);
            try {
                applySnapshot(JSON.parse(event.data));
            } catch (e) {}
        });
        source.onerror = function () {
            setStreamState(false);
        };
    }
})();
</script>
@endsection
