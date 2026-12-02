<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Services\DataImportService;
use App\Models\User;

class ConflictDataImportSeeder extends Seeder
{
    public function run(DataImportService $service): void
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $filePath = storage_path('app/source_data/Statististika DNPCC-MI.xlsx');
        if (file_exists($filePath)) {
            $service->importExcel($filePath, $superadmin?->id);
        }
    }
}
