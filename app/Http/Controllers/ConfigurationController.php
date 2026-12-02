<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ApplicationSetting;
use App\Services\AuditService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ConfigurationController extends Controller
{
    public function index()
    {
        $settings = ApplicationSetting::all()->groupBy('group');
        return view('config.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->except(['_token', 'logo', 'favicon']);

        foreach ($data as $key => $val) {
            ApplicationSetting::updateOrCreate(['key' => $key], ['value' => $val]);
        }

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('branding', 'public');
            ApplicationSetting::updateOrCreate(['key' => 'app_logo'], ['value' => $path]);
        }

        if ($request->hasFile('favicon')) {
            $path = $request->file('favicon')->store('branding', 'public');
            ApplicationSetting::updateOrCreate(['key' => 'app_favicon'], ['value' => $path]);
        }

        AuditService::log('Atualiza Konfigurasaun', 'ApplicationSetting', null, null, null, 'Atualiza konfigurasaun sistema SIKK');

        return back()->with('success', 'Konfigurasaun sistema atualizadu ho susesu!');
    }

    public function backupDatabase()
    {
        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');
        $dbHost = config('database.connections.mysql.host');

        $backupDir = storage_path('app/backups');
        if (!file_exists($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $fileName = 'backup_sikk_dnpcc_' . date('Y_m_d_His') . '.sql';
        $backupPath = $backupDir . DIRECTORY_SEPARATOR . $fileName;

        $mysqldumpPath = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
        if (!file_exists($mysqldumpPath)) {
            $mysqldumpPath = 'mysqldump';
        }

        $cmd = "\"{$mysqldumpPath}\" --user={$dbUser} " . (!empty($dbPass) ? "--password={$dbPass} " : "") . "--host={$dbHost} {$dbName} > \"{$backupPath}\"";
        
        exec($cmd, $output, $returnVar);

        if ($returnVar === 0 && file_exists($backupPath)) {
            AuditService::log('Backup Baze de Dadus', 'System', null, null, null, "Kria backup baze de dadus: {$fileName}");
            return response()->download($backupPath);
        } else {
            return back()->with('error', 'Falha atu kria backup baze de dadus.');
        }
    }
}
