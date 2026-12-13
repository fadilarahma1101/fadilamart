@extends('layouts.app')

@section('title', 'Manajemen Pengguna — FadilaMart Inventory')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="dm-heading text-2xl font-semibold text-[#111111]">Manajemen Pengguna</h1>
        <p class="text-sm text-[#71757D] mt-0.5">Tambah akun Staf atau Admin dan atur status aktif akun</p>
    </div>

    <div class="ag-stagger dm-card rounded-[24px] p-5">
        <h2 class="text-xs font-semibold uppercase tracking-wider text-[#71757D] mb-4">Tambah Pengguna Baru</h2>
        <form method="POST" action="{{ route('users.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            @csrf
            <input type="text" name="nama" placeholder="Nama lengkap" required class="dm-input rounded-full px-4 py-2 text-sm">
            <input type="email" name="email" placeholder="Email" required class="dm-input rounded-full px-4 py-2 text-sm">
            <input type="password" name="password" placeholder="Password (min 8)" required class="dm-input rounded-full px-4 py-2 text-sm">
            <select name="role" class="dm-input rounded-full px-4 py-2 text-sm">
                <option value="staf">Staf</option>
                <option value="admin">Admin</option>
            </select>
            <button type="submit" class="dm-btn-orange rounded-full text-xs font-semibold py-2 px-4">
                + Tambah Akun
            </button>
        </form>
    </div>

    <div class="ag-stagger dm-card rounded-[24px] overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-[#FAFAFB] border-b border-black/[0.06] text-left text-[11px] font-semibold uppercase tracking-wider text-[#71757D]">
                <tr>
                    <th class="px-5 py-3.5">Nama</th>
                    <th class="px-4 py-3.5">Email</th>
                    <th class="px-4 py-3.5">Peran</th>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-black/[0.04]">
                @foreach($users as $user)
                <tr class="hover:bg-[#FAFAFB] transition-colors">
                    <td class="px-5 py-3 font-semibold text-[#111111]">{{ $user->nama }}</td>
                    <td class="px-4 py-3 text-[#71757D]">{{ $user->email }}</td>
                    <td class="px-4 py-3 uppercase text-xs font-semibold text-[#111111]">{{ $user->role }}</td>
                    <td class="px-4 py-3">
                        @if($user->aktif)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF0E8] text-[#D94F14]">Aktif</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#F2F3F5] text-[#71757D]">Nonaktif</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-right">
                        @if(auth()->id() !== $user->id)
                            <form method="POST" action="{{ route('users.toggle-active', $user) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-xs font-semibold {{ $user->aktif ? 'text-rose-600 hover:underline' : 'text-[#D94F14] hover:underline' }}">
                                    {{ $user->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        @else
                            <span class="text-xs text-[#71757D]">Akun saat ini</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
