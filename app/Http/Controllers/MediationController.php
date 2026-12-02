<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MediationSession;
use App\Models\ConflictCase;
use App\Models\MasterMediationEntity;
use App\Services\AuditService;

class MediationController extends Controller
{
    public function index(Request $request)
    {
        $query = MediationSession::with('conflictCase.municipio');

        if ($request->filled('decision')) {
            $query->where('dnpcc_decision', $request->decision);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function($sub) use ($q) {
                $sub->where('mediator_names', 'like', "%{$q}%")
                    ->orWhere('session_result', 'like', "%{$q}%")
                    ->orWhereHas('conflictCase', fn($c) => $c->where('case_number', 'like', "%{$q}%"));
            });
        }

        $sessions = $query->latest('session_date')->paginate(15)->withQueryString();

        return view('mediation.index', compact('sessions'));
    }

    public function storeSession(Request $request, $caseId)
    {
        $case = ConflictCase::findOrFail($caseId);

        $validated = $request->validate([
            'session_date' => 'required|date',
            'mediator_names' => 'required|string',
            'session_result' => 'required|string',
            'dnpcc_decision' => 'nullable|string',
        ], [
            'session_date.required' => 'Data sesaun tenke prenxe.',
            'mediator_names.required' => 'Naran mediatór tenke prenxe.',
            'session_result.required' => 'Rezultadu sesaun tenke prenxe.',
        ]);

        $nextNumber = $case->mediationSessions()->count() + 1;

        $session = MediationSession::create([
            'conflict_case_id' => $case->id,
            'session_number' => $nextNumber,
            'session_date' => $request->session_date,
            'mediator_names' => $request->mediator_names,
            'session_result' => $request->session_result,
            'dnpcc_decision' => $request->dnpcc_decision ?? 'Fasilita mediasaun',
            'decision_date' => $request->decision_date,
            'archive_reason' => $request->archive_reason,
            'chronology' => $request->chronology,
            'total_sessions_count' => $nextNumber,
        ]);

        // If decision is Arkivu, update case status
        if ($request->dnpcc_decision === 'Arkivu') {
            $case->update(['status' => 'Arkivadu']);
        } elseif ($case->status !== 'Rezolvidu') {
            $case->update(['status' => 'Iha Mediasaun']);
        }

        AuditService::log('Rejistu Sesaun Mediasaun', 'MediationSession', $session->id, null, $session->toArray(), "Aumenta sesaun mediasaun #{$nextNumber} ba kazu {$case->case_number}");

        return back()->with('success', "Sesaun mediasaun #{$nextNumber} rejistadu ho susesu!");
    }
}
