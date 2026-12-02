<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ApplicationSetting;

class ApplicationSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // Identidade Institusionál
            [
                'key' => 'app_name',
                'value' => 'SISTEMA INFORMASAUN KONFLITUS KOMUNITÁRIA (SIKK)',
                'group' => 'identity',
                'label' => 'Naran Sistema',
                'type' => 'text',
                'description' => 'Naran ofisiál husi aplikasaun SIKK.'
            ],
            [
                'key' => 'app_short_name',
                'value' => 'SIKK - DNPCC',
                'group' => 'identity',
                'label' => 'Sigla / Naran Badak',
                'type' => 'text',
                'description' => 'Sigla ofisiál ba painél no relatóriu.'
            ],
            [
                'key' => 'ministry_name',
                'value' => 'Ministério do Interior',
                'group' => 'identity',
                'label' => 'Naran Ministériu',
                'type' => 'text',
                'description' => 'Ministériu tutela.'
            ],
            [
                'key' => 'directorate_name',
                'value' => 'Diresaun Nasionál Prevensaun Konflitus Komunitária (DNPCC)',
                'group' => 'identity',
                'label' => 'Naran Diresaun',
                'type' => 'text',
                'description' => 'Diresaun responsavel.'
            ],
            [
                'key' => 'network_name',
                'value' => 'Resaun Nasional Prevensaun Konflitus Komunitária',
                'group' => 'identity',
                'label' => 'Naran Rede',
                'type' => 'text',
                'description' => 'Naran rede nasionál prevensaun konflitu.'
            ],
            [
                'key' => 'institution_address',
                'value' => 'Vila Verde, Díli, Timor-Leste',
                'group' => 'identity',
                'label' => 'Enderesu Eskritóriu',
                'type' => 'text',
                'description' => 'Enderesu sentrál DNPCC.'
            ],
            [
                'key' => 'app_version',
                'value' => '1.0.0',
                'group' => 'general',
                'label' => 'Versaun Sistema',
                'type' => 'text',
                'description' => 'Versaun aplikasaun atual.'
            ],
            [
                'key' => 'system_language',
                'value' => 'tetum',
                'group' => 'general',
                'label' => 'Lian Prinsipál',
                'type' => 'text',
                'description' => 'Lian ofisiál ba interface (Tetum).'
            ],

            // Mapa & GPS Timor-Leste
            [
                'key' => 'map_default_lat',
                'value' => '-8.8742',
                'group' => 'maps',
                'label' => 'Latitude Sentrál Mapa',
                'type' => 'text',
                'description' => 'Sentru jeográfiku Timor-Leste.'
            ],
            [
                'key' => 'map_default_lng',
                'value' => '125.7275',
                'group' => 'maps',
                'label' => 'Lonjitude Sentrál Mapa',
                'type' => 'text',
                'description' => 'Sentru jeográfiku Timor-Leste.'
            ],
            [
                'key' => 'map_default_zoom',
                'value' => '9',
                'group' => 'maps',
                'label' => 'Nivel Zoom Inisiál',
                'type' => 'number',
                'description' => 'Nivel zoom padraun ba mapa nasionál.'
            ],

            // KoboToolbox API
            [
                'key' => 'kobo_api_url',
                'value' => 'https://kf.kobotoolbox.org/api/v2',
                'group' => 'kobo',
                'label' => 'KoboToolbox API Endpoint',
                'type' => 'text',
                'description' => 'URL baze ba API KoboToolbox.'
            ],
            [
                'key' => 'kobo_asset_id',
                'value' => 'aNRfdFykZyFir7ewq55Fsm',
                'group' => 'kobo',
                'label' => 'Form / Asset ID Kobo',
                'type' => 'text',
                'description' => 'ID formuláriu SIPKK iha KoboToolbox.'
            ],
            [
                'key' => 'kobo_username',
                'value' => 'dnpcc2026',
                'group' => 'kobo',
                'label' => 'Username Kobo',
                'type' => 'text',
                'description' => 'Konta utilizador KoboToolbox.'
            ],
            [
                'key' => 'case_number_prefix',
                'value' => 'SIKK',
                'group' => 'general',
                'label' => 'Préfiksu Númeru Kazu',
                'type' => 'text',
                'description' => 'Préfiksu ba númeru kazu foun (ez: SIKK-2026-0001).'
            ],
            [
                'key' => 'max_upload_size_kb',
                'value' => '10240',
                'group' => 'general',
                'label' => 'Kapasidade Máksimu Upload (KB)',
                'type' => 'number',
                'description' => 'Limitasaun upload dokumentu no foto (KB).'
            ]
        ];

        foreach ($settings as $setting) {
            ApplicationSetting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
