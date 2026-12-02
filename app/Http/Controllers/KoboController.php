<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\KoboSyncService;
use App\Services\DataImportService;
use App\Models\KoboSyncLog;
use App\Services\AuditService;

class KoboController extends Controller
{
    public function index()
    {
        $logs = KoboSyncLog::with('syncer')->latest('id')->paginate(15);
        return view('kobo.index', compact('logs'));
    }

    public function sync(KoboSyncService $syncService)
    {
        $result = $syncService->syncLive(auth()->id());

        AuditService::log('Sinkroniza KoboToolbox', 'Kobo', null, null, null, $result['message']);

        if ($result['success']) {
            return back()->with('success', $result['message']);
        } else {
            return back()->with('error', $result['message']);
        }
    }

    public function uploadExcel(Request $request, DataImportService $importService)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls|max:20480',
        ], [
            'excel_file.required' => 'Favor hili arkivu Excel atu importa.',
            'excel_file.mimes' => 'Arkivu tenke ho formatu Excel (.xlsx ka .xls).',
        ]);

        $path = $request->file('excel_file')->store('temp_imports');
        $fullPath = storage_path('app/' . $path);

        $result = $importService->importExcel($fullPath, auth()->id());

        AuditService::log('Importa Excel Nasionál', 'ConflictCase', null, null, null, $result['message']);

        if ($result['success']) {
            return back()->with('success', $result['message']);
        } else {
            return back()->with('error', $result['message']);
        }
    }
}
