<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\DataImportService;
use App\Services\KoboSyncService;

class ImportExcelCommand extends Command
{
    protected $signature = 'sikk:import-excel {--file= : Kaminho ba arkivu Excel} {--live-kobo : Sinkroniza diretu husi KoboToolbox API}';
    protected $description = 'Importa dadus estatístika konflitus husi Excel ka KoboToolbox ba baze de dadus SIKK';

    public function handle(DataImportService $importService, KoboSyncService $koboService)
    {
        $this->info("Hahú prosesu importasaun dadus SIKK...");

        if ($this->option('live-kobo')) {
            $this->info("Sinkroniza dadus diretu husi KoboToolbox API...");
            $res = $koboService->syncLive();
            if ($res['success']) {
                $this->info($res['message']);
            } else {
                $this->error($res['message']);
            }
            return;
        }

        $filePath = $this->option('file') ?: storage_path('app/source_data/Statististika DNPCC-MI.xlsx');
        $this->info("Lee dadus husi arkivu: {$filePath}");

        $result = $importService->importExcel($filePath);

        if ($result['success']) {
            $this->info($result['message']);
            if (!empty($result['errors'])) {
                $this->warn("Avisu erru balun:");
                foreach (array_slice($result['errors'], 0, 5) as $err) {
                    $this->warn(" - " . $err);
                }
            }
        } else {
            $this->error($result['message']);
        }
    }
}
