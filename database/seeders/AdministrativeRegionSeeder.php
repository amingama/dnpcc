<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Municipio;
use App\Models\Posto;
use App\Models\Suco;
use App\Models\Aldeia;
use Illuminate\Support\Facades\DB;

class AdministrativeRegionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Municipios from MUNISPIIO.xlsx (14 Official Municipalities)
        $municipiosData = [
            ['name' => 'AILEU', 'code' => 'AL', 'latitude' => -8.7281, 'longitude' => 125.5664],
            ['name' => 'AINARO', 'code' => 'AN', 'latitude' => -8.9925, 'longitude' => 125.5081],
            ['name' => 'ATAURO', 'code' => 'AT', 'latitude' => -8.2747, 'longitude' => 125.5975],
            ['name' => 'BAUCAU', 'code' => 'BA', 'latitude' => -8.4714, 'longitude' => 126.4583],
            ['name' => 'BOBONARO', 'code' => 'BO', 'latitude' => -8.9486, 'longitude' => 125.3253],
            ['name' => 'COVALIMA', 'code' => 'CO', 'latitude' => -9.3139, 'longitude' => 125.2575],
            ['name' => 'DILI', 'code' => 'DI', 'latitude' => -8.5569, 'longitude' => 125.5789],
            ['name' => 'ERMERA', 'code' => 'ER', 'latitude' => -8.7522, 'longitude' => 125.3972],
            ['name' => 'LAUTEM', 'code' => 'LA', 'latitude' => -8.3644, 'longitude' => 126.9042],
            ['name' => 'LIQUICA', 'code' => 'LI', 'latitude' => -8.5911, 'longitude' => 125.3283],
            ['name' => 'MANATUTO', 'code' => 'MT', 'latitude' => -8.5117, 'longitude' => 126.0131],
            ['name' => 'MANUFAHI', 'code' => 'MF', 'latitude' => -9.0117, 'longitude' => 125.6542],
            ['name' => 'OE-CUSSI', 'code' => 'OE', 'latitude' => -9.2008, 'longitude' => 124.3811],
            ['name' => 'VIQUEQUE', 'code' => 'VI', 'latitude' => -8.8575, 'longitude' => 126.3647],
        ];

        $municipioMap = [];
        foreach ($municipiosData as $m) {
            $record = Municipio::updateOrCreate(
                ['name' => $m['name']],
                [
                    'code' => $m['code'],
                    'latitude' => $m['latitude'],
                    'longitude' => $m['longitude'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            $municipioMap[$m['name']] = $record->id;
        }

        // 2. Postos from kabupatenkota.csv
        $postoCsv = storage_path('app/source_data/kabupatenkota.csv');
        $postoMap = [];
        if (file_exists($postoCsv)) {
            $handle = fopen($postoCsv, 'r');
            $header = fgetcsv($handle);
            $postoRows = [];
            while (($row = fgetcsv($handle)) !== false) {
                if (empty($row[1])) continue;
                $name = trim($row[1]);
                $label = trim($row[2] ?? $name);
                $prov = trim($row[3] ?? '');

                // find parent municipio id
                $munId = $municipioMap[$prov] ?? ($municipioMap[strtoupper($prov)] ?? null);

                $postoId = DB::table('postos')->insertGetId([
                    'municipio_id' => $munId,
                    'name' => $name,
                    'label' => $label,
                    'filter_provinsi' => $prov,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $postoMap[$name] = $postoId;
            }
            fclose($handle);
        }

        // 3. Sucos from Kecamatan.csv
        $sucoCsv = storage_path('app/source_data/Kecamatan.csv');
        $sucoMap = [];
        if (file_exists($sucoCsv)) {
            $handle = fopen($sucoCsv, 'r');
            $header = fgetcsv($handle);
            while (($row = fgetcsv($handle)) !== false) {
                if (empty($row[1])) continue;
                $name = trim($row[1]);
                $label = trim($row[2] ?? $name);
                $filterPosto = trim($row[3] ?? '');

                $postoId = $postoMap[$filterPosto] ?? null;

                $sucoId = DB::table('sucos')->insertGetId([
                    'posto_id' => $postoId,
                    'name' => $name,
                    'label' => $label,
                    'filter_kabupatenkota' => $filterPosto,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $sucoMap[$name] = $sucoId;
            }
            fclose($handle);
        }

        // 4. Aldeias from Kelurahan.csv
        $aldeiaCsv = storage_path('app/source_data/Kelurahan.csv');
        if (file_exists($aldeiaCsv)) {
            $handle = fopen($aldeiaCsv, 'r');
            $header = fgetcsv($handle);
            $aldeiaBatch = [];
            while (($row = fgetcsv($handle)) !== false) {
                if (empty($row[1])) continue;
                $name = trim($row[1]);
                $label = trim($row[2] ?? $name);
                $filterSuco = trim($row[3] ?? '');

                $sucoId = $sucoMap[$filterSuco] ?? null;

                $aldeiaBatch[] = [
                    'suco_id' => $sucoId,
                    'name' => $name,
                    'label' => $label,
                    'filter_kecamatan' => $filterSuco,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($aldeiaBatch) >= 500) {
                    DB::table('aldeias')->insert($aldeiaBatch);
                    $aldeiaBatch = [];
                }
            }
            if (count($aldeiaBatch) > 0) {
                DB::table('aldeias')->insert($aldeiaBatch);
            }
            fclose($handle);
        }
    }
}
