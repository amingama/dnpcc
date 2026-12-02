<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ConflictCase;
use App\Models\Municipio;
use App\Models\Posto;
use App\Models\MasterConflictType;
use App\Models\MasterConflictLevel;
use App\Models\MasterStatus;
use App\Models\ApplicationSetting;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->buildReportQuery($request);
        $cases = $query->latest('registration_date')->paginate(20)->withQueryString();

        // Statistics for summary box
        $totalCases = (clone $query)->count();
        $activeCases = (clone $query)->where('status', 'Ativu')->count();
        $inMediationCases = (clone $query)->whereIn('status', ['Iha Mediasaun', 'Iha Prosesu'])->count();
        $resolvedCases = (clone $query)->where('status', 'Rezolvidu')->count();
        $archivedCases = (clone $query)->where('status', 'Arkivadu')->count();

        $municipios = Municipio::orderBy('name')->get();
        $conflictTypes = MasterConflictType::where('is_active', true)->orderBy('name')->get();
        $conflictLevels = MasterConflictLevel::where('is_active', true)->get();
        $statuses = MasterStatus::where('is_active', true)->get();
        $years = ConflictCase::select('annual')->whereNotNull('annual')->distinct()->pluck('annual')->sortDesc();

        return view('reports.index', compact(
            'cases', 'totalCases', 'activeCases', 'inMediationCases', 'resolvedCases', 'archivedCases',
            'municipios', 'conflictTypes', 'conflictLevels', 'statuses', 'years'
        ));
    }

    public function exportPdf(Request $request)
    {
        $query = $this->buildReportQuery($request);
        $cases = $query->latest('registration_date')->get();

        $totalCases = $cases->count();
        $activeCases = $cases->where('status', 'Ativu')->count();
        $resolvedCases = $cases->where('status', 'Rezolvidu')->count();
        $inMediationCases = $cases->whereIn('status', ['Iha Mediasaun', 'Iha Prosesu'])->count();
        $archivedCases = $cases->where('status', 'Arkivadu')->count();

        $title = $request->input('report_title', 'RELATÓRIU NASIONÁL KONFLITUS KOMUNITÁRIA');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $municipioName = null;
        if ($request->filled('municipio_id')) {
            $mun = Municipio::find($request->municipio_id);
            $municipioName = $mun?->name;
        }

        $appData = [
            'ministry' => ApplicationSetting::get('ministry_name', 'MINISTÉRIO DO INTERIOR'),
            'directorate' => ApplicationSetting::get('directorate_name', 'Diresaun Nasionál Prevensaun Konflitus Komunitária (DNPCC)'),
            'network' => ApplicationSetting::get('network_name', 'Resaun Nasional Prevensaun Konflitus Komunitária'),
            'address' => ApplicationSetting::get('institution_address', 'Vila Verde, Díli, Timor-Leste'),
        ];

        AuditService::log('Esporta Relatóriu PDF', 'Report', null, null, null, "Esporta relatóriu PDF: {$title}");

        $pdf = Pdf::loadView('reports.pdf', compact(
            'cases', 'totalCases', 'activeCases', 'resolvedCases', 'inMediationCases', 'archivedCases',
            'title', 'startDate', 'endDate', 'municipioName', 'appData'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('Relatoriu_Konflitus_DNPCC_' . date('Ymd_His') . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $query = $this->buildReportQuery($request);
        $cases = $query->latest('registration_date')->get();

        AuditService::log('Esporta Relatóriu Excel', 'Report', null, null, null, "Esporta relatóriu Excel");

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Relatoriu_DNPCC');

        // Header Titles
        $sheet->setCellValue('A1', 'REPÚBLIKA DEMOKRÁTIKA DE TIMOR-LESTE');
        $sheet->setCellValue('A2', 'MINISTÉRIO DO INTERIOR - DNPCC');
        $sheet->setCellValue('A3', 'RELATÓRIU SISTEMA INFORMASAUN KONFLITUS KOMUNITÁRIA (SIKK)');
        $sheet->setCellValue('A4', 'Data Emisaun: ' . date('d/m/Y H:i') . ' | Utilizador: ' . auth()->user()->name);

        $sheet->getStyle('A1:A4')->getFont()->setBold(true);
        $sheet->getStyle('A1')->getFont()->setSize(14);
        $sheet->getStyle('A2')->getFont()->setSize(12);

        // Column Headers
        $headers = [
            'No', 'Númeru Kazu', 'Loron Rejistu', 'Munisípiu', 'Posto', 'Suco', 'Aldeia',
            'Tipu Konflitu', 'Nivel Konflitu', 'Status', 'Disputante A', 'Disputante B',
            'Desizaun DNPCC', 'Akordu', 'Implementasaun Akordu', 'Latitude', 'Longitude'
        ];

        $col = 'A';
        $row = 6;
        foreach ($headers as $h) {
            $sheet->setCellValue($col . $row, $h);
            $sheet->getStyle($col . $row)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle($col . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1A365D');
            $sheet->getStyle($col . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $col++;
        }

        // Data Rows
        $row = 7;
        foreach ($cases as $idx => $c) {
            $sheet->setCellValue('A' . $row, $idx + 1);
            $sheet->setCellValue('B' . $row, $c->case_number);
            $sheet->setCellValue('C' . $row, $c->registration_date ? $c->registration_date->format('d/m/Y') : '-');
            $sheet->setCellValue('D' . $row, $c->municipio_name ?? '-');
            $sheet->setCellValue('E' . $row, $c->posto_name ?? '-');
            $sheet->setCellValue('F' . $row, $c->suco_name ?? '-');
            $sheet->setCellValue('G' . $row, $c->aldeia_name ?? '-');
            $sheet->setCellValue('H' . $row, $c->classification?->conflict_type ?? '-');
            $sheet->setCellValue('I' . $row, $c->classification?->conflict_level ?? '-');
            $sheet->setCellValue('J' . $row, $c->status);
            $sheet->setCellValue('K' . $row, $c->disputantA?->full_name ?? '-');
            $sheet->setCellValue('L' . $row, $c->disputantB?->full_name ?? '-');
            $sheet->setCellValue('M' . $row, $c->latestMediationSession?->dnpcc_decision ?? '-');
            $sheet->setCellValue('N' . $row, $c->agreement?->has_agreement ?? '-');
            $sheet->setCellValue('O' . $row, $c->latestImplementation?->implementation_status ?? '-');
            $sheet->setCellValue('P' . $row, $c->latitude ?: '-');
            $sheet->setCellValue('Q' . $row, $c->longitude ?: '-');

            $row++;
        }

        // Auto width
        foreach (range('A', 'Q') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $fileName = 'Relatoriu_Konflitus_DNPCC_' . date('Ymd_His') . '.xlsx';
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', "attachment; filename=\"{$fileName}\"");
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    private function buildReportQuery(Request $request)
    {
        $query = ConflictCase::with([
            'municipio', 'posto', 'suco', 'aldeia',
            'classification', 'disputantA', 'disputantB',
            'latestMediationSession', 'agreement', 'latestImplementation'
        ]);

        $user = auth()->user();
        if ($user && !$user->isSuperAdmin()) {
            if ($user->municipio_id) {
                $query->where('municipio_id', $user->municipio_id);
            }
            if ($user->posto_id) {
                $query->where('posto_id', $user->posto_id);
            }
        }

        if ($request->filled('start_date')) {
            $query->where('registration_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->where('registration_date', '<=', $request->end_date);
        }

        if ($request->filled('annual')) {
            $query->where('annual', $request->annual);
        }

        if ($request->filled('mensal')) {
            $query->where('mensal', $request->mensal);
        }

        if ($request->filled('municipio_id')) {
            $query->where('municipio_id', $request->municipio_id);
        }

        if ($request->filled('posto_id')) {
            $query->where('posto_id', $request->posto_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('conflict_type')) {
            $query->whereHas('classification', fn($c) => $c->where('conflict_type', $request->conflict_type));
        }

        if ($request->filled('conflict_level')) {
            $query->whereHas('classification', fn($c) => $c->where('conflict_level', $request->conflict_level));
        }

        return $query;
    }
}
