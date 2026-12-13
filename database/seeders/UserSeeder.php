<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Mengisi akun awal Admin dan Staf FadilaMart.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@fadilamart.test'],
            [
                'nama' => 'Fadila (Admin)',
                'password' => Hash::make('Admin123!'),
                'role' => User::ROLE_ADMIN,
                'aktif' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'staf@fadilamart.test'],
            [
                'nama' => 'Budi (Staf Gudang)',
                'password' => Hash::make('Staf123!'),
                'role' => User::ROLE_STAF,
                'aktif' => true,
            ]
        );
    }
}
