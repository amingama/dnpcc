<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\Municipio;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $superadminRole = Role::where('name', 'superadmin')->first();
        $adminRole = Role::where('name', 'admin')->first();
        $userRole = Role::where('name', 'user')->first();

        // 1. Superadmin Nasionál
        User::firstOrCreate(
            ['username' => 'superadmin'],
            [
                'name' => 'Superadministradór DNPCC',
                'email' => 'superadmin@dnpcc.gov.tl',
                'password' => Hash::make('password'),
                'role_id' => $superadminRole?->id,
                'phone' => '+670 77123456',
                'is_active' => true,
            ]
        );

        // 2. Admin Munisípiu (Díli)
        User::firstOrCreate(
            ['username' => 'admin_dili'],
            [
                'name' => 'Administradór Munisípiu Díli',
                'email' => 'admin.dili@dnpcc.gov.tl',
                'password' => Hash::make('password'),
                'role_id' => $adminRole?->id,
                'phone' => '+670 77234567',
                'is_active' => true,
            ]
        );

        // 3. Ofisiál Kampu (Peskizadór)
        User::firstOrCreate(
            ['username' => 'ofisial_kampu'],
            [
                'name' => 'Ofisiál Peskizadór Kampu',
                'email' => 'ofisial@dnpcc.gov.tl',
                'password' => Hash::make('password'),
                'role_id' => $userRole?->id,
                'phone' => '+670 77345678',
                'is_active' => true,
            ]
        );
    }
}
