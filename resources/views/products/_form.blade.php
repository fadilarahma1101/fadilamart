<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="kode_sku" class="block text-xs font-semibold text-[#111111] mb-1.5">Kode SKU</label>
        <input id="kode_sku" type="text" name="kode_sku" value="{{ old('kode_sku', $product->kode_sku ?? '') }}" required
               placeholder="Contoh: FM-051"
               class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm">
    </div>

    <div>
        <label for="category_id" class="block text-xs font-semibold text-[#111111] mb-1.5">Kategori</label>
        <select id="category_id" name="category_id" required
                class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm">
            <option value="">Pilih kategori...</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id ?? 0) === $category->id)>
                    {{ $category->nama_kategori }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="sm:col-span-2">
        <label for="nama" class="block text-xs font-semibold text-[#111111] mb-1.5">Nama Barang</label>
        <input id="nama" type="text" name="nama" value="{{ old('nama', $product->nama ?? '') }}" required
               placeholder="Masukkan nama barang"
               class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm">
    </div>

    <div>
        <label for="harga" class="block text-xs font-semibold text-[#111111] mb-1.5">Harga (Rp)</label>
        <input id="harga" type="number" name="harga" min="0" step="1" value="{{ old('harga', isset($product) ? (int) $product->harga : 0) }}" required
               class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm tabular-nums">
    </div>

    <div>
        <label for="satuan" class="block text-xs font-semibold text-[#111111] mb-1.5">Satuan</label>
        <input id="satuan" type="text" name="satuan" value="{{ old('satuan', $product->satuan ?? 'pcs') }}" required
               placeholder="Contoh: pcs, bungkus, botol, kg"
               class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm">
    </div>

    <div>
        <label for="stok" class="block text-xs font-semibold text-[#111111] mb-1.5">Stok Saat Ini</label>
        <input id="stok" type="number" name="stok" min="0" value="{{ old('stok', $product->stok ?? 0) }}" required
               class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm tabular-nums">
    </div>

    <div>
        <label for="stok_minimum" class="block text-xs font-semibold text-[#111111] mb-1.5">Batas Stok Minimum</label>
        <input id="stok_minimum" type="number" name="stok_minimum" min="0" value="{{ old('stok_minimum', $product->stok_minimum ?? 5) }}" required
               class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm tabular-nums">
    </div>

    <div class="sm:col-span-2">
        <label for="foto" class="block text-xs font-semibold text-[#111111] mb-1.5">Foto Barang (JPG/PNG/WebP, maks 2 MB)</label>
        <input id="foto" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp"
               class="dm-input w-full rounded-2xl px-4 py-2.5 text-sm">
        @if(isset($product) && $product->foto_url)
            <div class="mt-3 flex items-center gap-4">
                <img src="{{ $product->foto_url }}" alt="{{ $product->nama }}" class="h-16 w-16 rounded-2xl object-cover border border-black/10">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-rose-700">
                    <input type="checkbox" name="hapus_foto" value="1" class="rounded border-slate-300 text-rose-600">
                    Hapus foto saat ini
                </label>
            </div>
        @endif
    </div>
</div>
