<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        $superadmin = Role::firstOrCreate(
            ['name' => 'superadmin'],
            [
                'display_name' => 'Superadministradór',
                'description' => 'Kontrolu totál ba sistema tomak, jestaun utilizador, master dadus, konfigurasaun no backup.'
            ]
        );

        $admin = Role::firstOrCreate(
            ['name' => 'admin'],
            [
                'display_name' => 'Administradór Munisípiu / DNPCC',
                'description' => 'Jestaun operasionál tuir jurisdisaun munisípiu ka unidade servisu, jestaun kazu, mediasaun no relatóriu.'
            ]
        );

        $user = Role::firstOrCreate(
            ['name' => 'user'],
            [
                'display_name' => 'Ofisiál / Peskizadór Kampu',
                'description' => 'Rejistu kazu foun, atualiza informasaun mediasaun, hatama evidénsia no koordenada GPS.'
            ]
        );

        // 2. Permissions
        $permissions = [
            // Dashboard
            ['name' => 'dashboard.view', 'display_name' => 'Haree Dashboard Nasionál', 'group_name' => 'Dashboard'],
            
            // Conflict Cases
            ['name' => 'conflicts.view', 'display_name' => 'Haree Lista Konflitus', 'group_name' => 'Dadus Konflitus'],
            ['name' => 'conflicts.create', 'display_name' => 'Rejistu Konflitu Foun', 'group_name' => 'Dadus Konflitus'],
            ['name' => 'conflicts.edit', 'display_name' => 'Hadia Dadus Konflitu', 'group_name' => 'Dadus Konflitus'],
            ['name' => 'conflicts.delete', 'display_name' => 'Hamos / Arkiva Konflitu', 'group_name' => 'Dadus Konflitus'],
            ['name' => 'conflicts.detail', 'display_name' => 'Haree Detallu Konflitu', 'group_name' => 'Dadus Konflitus'],
            
            // Disputantes
            ['name' => 'disputants.manage', 'display_name' => 'Jestaun Disputante', 'group_name' => 'Disputante'],
            
            // Mediation & Agreement
            ['name' => 'mediation.manage', 'display_name' => 'Jestaun Mediasaun', 'group_name' => 'Mediasaun'],
            ['name' => 'agreements.manage', 'display_name' => 'Jestaun Akordu & Implementasaun', 'group_name' => 'Akordu'],
            
            // Monitoring
            ['name' => 'monitoring.view', 'display_name' => 'Haree Monitorizasaun', 'group_name' => 'Monitorizasaun'],
            ['name' => 'monitoring.create', 'display_name' => 'Rejistu Monitorizasaun Kampu', 'group_name' => 'Monitorizasaun'],
            
            // Map
            ['name' => 'map.view', 'display_name' => 'Haree Mapa Konflitus Timor-Leste', 'group_name' => 'Mapa'],
            
            // Reports
            ['name' => 'reports.view', 'display_name' => 'Haree Relatóriu Nasionál & Munisípiu', 'group_name' => 'Relatóriu'],
            ['name' => 'reports.export', 'display_name' => 'Esporta Relatóriu PDF / Excel', 'group_name' => 'Relatóriu'],
            
            // Master Data
            ['name' => 'master.manage', 'display_name' => 'Jestaun Master Dadus', 'group_name' => 'Master Dadus'],
            
            // User Management
            ['name' => 'users.manage', 'display_name' => 'Jestaun Utilizador Sistema', 'group_name' => 'Jestaun Utilizador'],
            
            // System Audit & Configuration
            ['name' => 'audit.view', 'display_name' => 'Haree Audit Log Sistema', 'group_name' => 'Seguransa'],
            ['name' => 'settings.manage', 'display_name' => 'Jestaun Konfigurasaun Sistema', 'group_name' => 'Konfigurasaun'],
            ['name' => 'backup.manage', 'display_name' => 'Backup no Restore Baze de Dadus', 'group_name' => 'Konfigurasaun'],
            ['name' => 'kobo.sync', 'display_name' => 'Sinkronizasaun KoboToolbox', 'group_name' => 'Konfigurasaun'],
        ];

        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p['name']], $p);
        }

        // 3. Assign Permissions
        // Superadmin gets everything
        $allPermissions = Permission::all();
        $superadmin->permissions()->sync($allPermissions->pluck('id'));

        // Admin gets operational, case management, reports, monitoring, disputants, mediation
        $adminPermissions = Permission::whereIn('name', [
            'dashboard.view', 'conflicts.view', 'conflicts.create', 'conflicts.edit', 'conflicts.detail',
            'disputants.manage', 'mediation.manage', 'agreements.manage',
            'monitoring.view', 'monitoring.create', 'map.view',
            'reports.view', 'reports.export',
        ])->pluck('id');
        $admin->permissions()->sync($adminPermissions);

        // User (field officer) gets view, create, edit allowed, monitoring create
        $userPermissions = Permission::whereIn('name', [
            'dashboard.view', 'conflicts.view', 'conflicts.create', 'conflicts.detail',
            'mediation.manage', 'agreements.manage',
            'monitoring.view', 'monitoring.create', 'map.view'
        ])->pluck('id');
        $user->permissions()->sync($userPermissions);
    }
}
