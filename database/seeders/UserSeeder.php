<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'nama' => 'Admin Bargainify',
                'email' => 'admin@bargainify.test',
                'password' => Hash::make('password123'),
                'telp' => '081234567890',
                'alamat' => 'Jl. Sudirman No. 1, Jakarta',
                'fto_profile' => null,
                'role' => 'admin',
                'created_at' => now(),
            ],
            [
                'nama' => 'AzzyGm',
                'email' => 'azzytest@gmail.com',
                'password' => Hash::make('password123'),
                'telp' => '081111111111',
                'alamat' => 'Jakarta Selatan',
                'fto_profile' => null,
                'role' => 'user',
                'created_at' => now(),
            ],
            [
                'nama' => 'Toko Seller Demo',
                'email' => 'seller@bargainify.test',
                'password' => Hash::make('password123'),
                'telp' => '082222222222',
                'alamat' => 'Bandung',
                'fto_profile' => null,
                'role' => 'user',
                'created_at' => now(),
            ],
        ];

        foreach ($accounts as $account) {
            DB::table('users')->updateOrInsert(
                ['email' => $account['email']],
                $account
            );
        }
    }
}
