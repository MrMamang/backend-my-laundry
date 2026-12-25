<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Admin Bawaan (ubah password di environment production)
        User::updateOrCreate(
            ['phone_number' => '6281234567890'],
            [
                'name' => 'Admin MyLaundry',
                'password' => Hash::make(env('DEFAULT_ADMIN_PASSWORD', 'admin12345')),
                'role' => 'admin',
            ]
        );

        // 2. Katalog Layanan Awal
        $services = [
            [
                'service_name' => 'Cuci Komplit Kiloan',
                'unit' => 'kg',
                'price_per_unit' => 7000,
                'estimated_hours' => 48,
            ],
            [
                'service_name' => 'Cuci Kering',
                'unit' => 'kg',
                'price_per_unit' => 5000,
                'estimated_hours' => 24,
            ],
            [
                'service_name' => 'Setrika Saja',
                'unit' => 'kg',
                'price_per_unit' => 5000,
                'estimated_hours' => 24,
            ],
            [
                'service_name' => 'Cuci Satuan (Jaket/Bedcover)',
                'unit' => 'pcs',
                'price_per_unit' => 15000,
                'estimated_hours' => 72,
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['service_name' => $service['service_name']],
                $service
            );
        }
    }
}
