<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Message;
use App\Models\ApplicationSetting;
use Illuminate\Support\Facades\Hash;

class InternalMessagingSeeder extends Seeder
{
    public function run(): void
    {
        $superadminRole = Role::where('name', 'superadmin')->first();
        $adminRole = Role::where('name', 'admin')->first();
        $userRole = Role::where('name', 'user')->first();

        // 1. Update existing core users with institutional hierarchy
        $superadmin = User::where('username', 'superadmin')->first();
        if ($superadmin) {
            $superadmin->update([
                'position' => 'Diretór Jerál DNPCC',
                'department' => 'Gabinete Diretór Jerál',
                'presence_status' => 'online',
                'last_seen_at' => now(),
            ]);
        }

        $adminDili = User::where('username', 'admin_dili')->first();
        if ($adminDili) {
            $adminDili->update([
                'position' => 'Diretór Nasionál Prevensaun Konflitu',
                'department' => 'Diresaun Nasionál Prevensaun Konflitus Komunitária',
                'presence_status' => 'online',
                'last_seen_at' => now(),
            ]);
        }

        $ofisialKampu = User::where('username', 'ofisial_kampu')->first();
        if ($ofisialKampu) {
            $ofisialKampu->update([
                'position' => 'Xefe Sesaun Kampu & Peskiza',
                'department' => 'Departamentu Operasaun & Prevensaun',
                'presence_status' => 'online',
                'last_seen_at' => now(),
            ]);
        }

        // 2. Ensure institutional staff accounts exist for each department
        $xefeAdmin = User::firstOrCreate(
            ['username' => 'xefe_admin'],
            [
                'name' => 'Xefe Dept. Administrasaun',
                'email' => 'admin.dept@dnpcc.gov.tl',
                'password' => Hash::make('password'),
                'role_id' => $adminRole?->id,
                'position' => 'Xefe Departamentu Administrasaun',
                'department' => 'Departamentu Administrasaun',
                'phone' => '+670 77456789',
                'is_active' => true,
                'presence_status' => 'online',
                'last_seen_at' => now(),
            ]
        );

        $xefeFinansas = User::firstOrCreate(
            ['username' => 'xefe_finansas'],
            [
                'name' => 'Xefe Dept. Finansas',
                'email' => 'finansas@dnpcc.gov.tl',
                'password' => Hash::make('password'),
                'role_id' => $adminRole?->id,
                'position' => 'Xefe Departamentu Finansas',
                'department' => 'Departamentu Finansas',
                'phone' => '+670 77567890',
                'is_active' => true,
                'presence_status' => 'online',
                'last_seen_at' => now(),
            ]
        );

        $ofisialTi = User::firstOrCreate(
            ['username' => 'ofisial_ti'],
            [
                'name' => 'Ofisiál Tékniku TI',
                'email' => 'it.support@dnpcc.gov.tl',
                'password' => Hash::make('password'),
                'role_id' => $adminRole?->id,
                'position' => 'Xefe Departamentu Teknolojia Informasaun',
                'department' => 'Departamentu Teknolojia Informasaun',
                'phone' => '+670 77678901',
                'is_active' => true,
                'presence_status' => 'online',
                'last_seen_at' => now(),
            ]
        );

        // Update other existing users to have default position & department if null
        User::whereNull('position')->update([
            'position' => 'Funsionáriu DNPCC',
            'department' => 'Diresaun Nasionál Prevensaun Konflitus Komunitária',
            'presence_status' => 'offline',
        ]);

        // 3. Configure file upload limit
        ApplicationSetting::updateOrCreate(
            ['key' => 'messaging_max_file_size_mb'],
            [
                'value' => '25',
                'group' => 'messaging',
                'label' => 'Limitasaun Tamanhu Arkivu Mensajen (MB)',
                'type' => 'number',
                'description' => 'Tamanhu másimu ba kada arkivu ne\'ebé haruka liu husi Mensajen Internu (iha Megabytes)',
            ]
        );

        // 4. Create Standard Institutional Groups requested in prompt
        $creator = $superadmin ?: User::first();
        if (!$creator) return;

        $groupsToSeed = [
            [
                'title' => 'Diretor Geral',
                'description' => 'Kanál komunikasaun estratéjiku Gabinete Diretór Jerál no lideransa sira.',
                'members' => array_filter([$superadmin?->id, $adminDili?->id]),
            ],
            [
                'title' => 'Diretor Nasional',
                'description' => 'Grupu koordenasaun Diresaun Nasionál Prevensaun Konflitus Komunitária.',
                'members' => array_filter([$superadmin?->id, $adminDili?->id, $xefeAdmin?->id, $xefeFinansas?->id, $ofisialTi?->id]),
            ],
            [
                'title' => 'Departamentu Administrasaun',
                'description' => 'Diskusaun servisu no administrasaun jerál DNPCC.',
                'members' => array_filter([$superadmin?->id, $xefeAdmin?->id, $ofisialKampu?->id]),
            ],
            [
                'title' => 'Departamentu Finansas',
                'description' => 'Koordinasaun orsamantu, pagamentu no finansas.',
                'members' => array_filter([$superadmin?->id, $xefeFinansas?->id]),
            ],
            [
                'title' => 'Departamentu Teknolojia Informasaun',
                'description' => 'Suporte tékniku, jestaun sistema SIKK no infraestrutura TI.',
                'members' => array_filter([$superadmin?->id, $ofisialTi?->id]),
            ],
            [
                'title' => 'Funsionáriu Hotu-Hotu',
                'description' => 'Grupu komunikasaun jerál ba funsionáriu no ofisiál hotu iha DNPCC.',
                'members' => User::where('is_active', true)->pluck('id')->toArray(),
            ],
        ];

        foreach ($groupsToSeed as $grp) {
            $conv = Conversation::firstOrCreate(
                ['title' => $grp['title'], 'type' => 'group'],
                [
                    'description' => $grp['description'],
                    'created_by' => $creator->id,
                    'last_message_at' => now(),
                ]
            );

            foreach ($grp['members'] as $userId) {
                ConversationMember::firstOrCreate(
                    [
                        'conversation_id' => $conv->id,
                        'user_id' => $userId,
                    ],
                    [
                        'role' => ($userId === $creator->id) ? 'admin' : 'member',
                        'joined_at' => now(),
                    ]
                );
            }

            // Create initial welcome message if group has no messages
            if ($conv->messages()->count() === 0) {
                Message::create([
                    'conversation_id' => $conv->id,
                    'sender_id' => $creator->id,
                    'body' => "Benvindu ba grupu \"{$grp['title']}\". Kanál ida-ne'e kria ba komunikasaun ofisiál no fahe informasaun internu.",
                    'type' => 'system',
                ]);
            }
        }
    }
}
