<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Reservation;
use App\Models\Payment;
use App\Models\Room;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = [
            [
                'name' => 'Juan dela Cruz',
                'email' => 'juan@tenant.com',
                'password' => Hash::make('password123'),
                'role' => 'tenant',
                'phone' => '09991234567',
                'address' => '456 Student Street, Quezon City',
                'status' => 'active',
            ],
            [
                'name' => 'Maria Santos',
                'email' => 'maria@tenant.com',
                'password' => Hash::make('password123'),
                'role' => 'tenant',
                'phone' => '09198765432',
                'address' => '789 College Avenue, Manila',
                'status' => 'active',
            ],
            [
                'name' => 'Pedro Garcia',
                'email' => 'pedro@tenant.com',
                'password' => Hash::make('password123'),
                'role' => 'tenant',
                'phone' => '09236549871',
                'address' => '321 University Road, Diliman',
                'status' => 'active',
            ],
        ];

        foreach ($tenants as $tenantData) {
            User::create($tenantData);
        }

        $this->command->info('Created ' . count($tenants) . ' sample tenants');
    }
}
