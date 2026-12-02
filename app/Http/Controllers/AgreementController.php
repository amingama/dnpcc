<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Agreement;
use App\Models\AgreementImplementation;
use App\Models\ConflictCase;
use App\Services\AuditService;

class AgreementController extends Controller
{
    public function index(Request $request)
    {
        $query = Agreement::with(['conflictCase.municipio', 'implementations']);

        if ($request->filled('has_agreement')) {
            $query->where('has_agreement', $request->has_agreement);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function($sub) use ($q) {
                $sub->where('mediation_entity', 'like', "%{$q}%")
                    ->orWhere('agreement_content', 'like', "%{$q}%")
                    ->orWhereHas('conflictCase', fn($c) => $c->where('case_number', 'like', "%{$q}%"));
            });
        }

        $agreements = $query->latest('id')->paginate(15)->withQueryString();

        return view('agreements.index', compact('agreements'));
    }

    public function updateImplementation(Request $request, $id)
    {
        $agreement = Agreement::findOrFail($id);

        $validated = $request->validate([
            'implementation_status' => 'required|in:Totál,Parsiál,La kumpre',
            'monitoring_date' => 'required|date',
            'monitoring_notes' => 'nullable|string',
        ], [
            'implementation_status.required' => 'Favor hili status implementasaun.',
            'monitoring_date.required' => 'Data monitorizasaun tenke prenxe.',
        ]);

        $impl = AgreementImplementation::create([
            'conflict_case_id' => $agreement->conflict_case_id,
            'agreement_id' => $agreement->id,
            'implementation_status' => $request->implementation_status,
            'monitoring_date' => $request->monitoring_date,
            'monitoring_notes' => $request->monitoring_notes,
            'verified_by' => auth()->user()->name,
        ]);

        // If implementation is Totál, mark case as Rezolvidu
        if ($request->implementation_status === 'Totál') {
            $agreement->conflictCase->update(['status' => 'Rezolvidu']);
        }

        AuditService::log('Atualiza Implementasaun Akordu', 'AgreementImplementation', $impl->id, null, $impl->toArray(), "Atualiza status implementasaun akordu ba kazu {$agreement->conflictCase->case_number}");

        return back()->with('success', 'Status implementasaun akordu atualizadu ho susesu!');
    }
}
