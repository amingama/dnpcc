<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MonitoringRecord;
use App\Models\ConflictCase;
use App\Services\AuditService;

class MonitoringController extends Controller
{
    public function index(Request $request)
    {
        $query = MonitoringRecord::with(['conflictCase.municipio', 'officer']);

        if ($request->filled('status')) {
            $query->where('monitoring_status', $request->status);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function($sub) use ($q) {
                $sub->where('field_findings', 'like', "%{$q}%")
                    ->orWhere('violation_notes', 'like', "%{$q}%")
                    ->orWhere('unresolved_reasons', 'like', "%{$q}%")
                    ->orWhereHas('conflictCase', fn($c) => $c->where('case_number', 'like', "%{$q}%"));
            });
        }

        $records = $query->latest('visit_date')->paginate(15)->withQueryString();

        return view('monitoring.index', compact('records'));
    }

    public function create(Request $request)
    {
        $selectedCaseId = $request->query('case_id');
        $cases = ConflictCase::orderBy('case_number')->get(['id', 'case_number', 'municipio_name', 'status']);
        return view('monitoring.create', compact('cases', 'selectedCaseId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'conflict_case_id' => 'required|exists:conflict_cases,id',
            'visit_date' => 'required|date',
            'monitoring_status' => 'required|in:Ativu,Iha Prosesu,Rezolvidu,Arkivadu',
            'field_findings' => 'required|string',
            'agreement_compliance' => 'nullable|string',
            'violation_notes' => 'nullable|string',
            'unresolved_reasons' => 'nullable|string',
            'documentation_file' => 'nullable|file|max:10240',
        ], [
            'conflict_case_id.required' => 'Favor hili kazu konflitu.',
            'visit_date.required' => 'Data vizita kampu tenke prenxe.',
            'monitoring_status.required' => 'Status monitorizasaun tenke hili.',
            'field_findings.required' => 'Rezultadu vizita kampu tenke prenxe.',
        ]);

        $filePath = null;
        if ($request->hasFile('documentation_file')) {
            $filePath = $request->file('documentation_file')->store('monitoring', 'public');
        }

        $record = MonitoringRecord::create([
            'conflict_case_id' => $request->conflict_case_id,
            'visit_date' => $request->visit_date,
            'monitoring_status' => $request->monitoring_status,
            'field_findings' => $request->field_findings,
            'agreement_compliance' => $request->agreement_compliance,
            'violation_notes' => $request->violation_notes,
            'unresolved_reasons' => $request->unresolved_reasons,
            'documentation_file' => $filePath,
            'monitored_by' => auth()->id(),
        ]);

        // Optionally update case status to match monitoring evaluation
        $case = ConflictCase::find($request->conflict_case_id);
        $case->update(['status' => $request->monitoring_status]);

        AuditService::log('Rejistu Monitorizasaun Kampu', 'MonitoringRecord', $record->id, null, $record->toArray(), "Rejistu vizita monitorizasaun ba kazu {$case->case_number}");

        return redirect()->route('monitoring.index')
            ->with('success', "Rezultadu monitorizasaun ba kazu {$case->case_number} salva ho susesu!");
    }
}
