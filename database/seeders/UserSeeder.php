<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Owner
        User::firstOrCreate(
            ['email' => 'owner@kleanglass.com'],
            [
                'name' => 'Owner Klean Glass',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_OWNER,
                'phone' => '081234567890',
                'is_active' => true,
            ]
        );

        // 2. Kasir
        User::firstOrCreate(
            ['email' => 'kasir@kleanglass.com'],
            [
                'name' => 'Kasir Salsabila',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_KASIR,
                'phone' => '081298765432',
                'is_active' => true,
            ]
        );

        // 3. Petugas
        User::firstOrCreate(
            ['email' => 'petugas@kleanglass.com'],
            [
                'name' => 'Petugas Budi Santoso',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_PETUGAS,
                'phone' => '081345678901',
                'is_active' => true,
            ]
        );

        // 4. Pelanggan
        $pelangganUser = User::firstOrCreate(
            ['email' => 'pelanggan@kleanglass.com'],
            [
                'name' => 'Anisa Rahmawati',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_PELANGGAN,
                'phone' => '085712345678',
                'is_active' => true,
            ]
        );

        // Link Customer profile for Pelanggan
        Customer::firstOrCreate(
            ['user_id' => $pelangganUser->id],
            [
                'name' => $pelangganUser->name,
                'phone' => $pelangganUser->phone,
                'address' => 'Jl. Anggrek No. 42, RT 02 / RW 05, Jakarta Selatan',
                'notes' => 'Pelanggan tetap / langganan reguler',
            ]
        );
    }
}
