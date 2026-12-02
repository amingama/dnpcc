<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Municipio;
use App\Models\Posto;
use App\Models\Suco;
use App\Models\Aldeia;
use App\Models\ConflictCase;
use App\Models\ConflictClassification;
use App\Models\Disputante;
use App\Models\MediationSession;
use App\Models\MediationTeam;
use App\Models\Agreement;
use App\Models\AgreementImplementation;
use App\Models\MasterConflictSource;
use App\Models\MasterConflictType;
use App\Models\MasterConflictCause;
use App\Models\MasterConflictConsequence;
use App\Models\MasterConflictNature;
use App\Models\MasterCrimeInvolvement;
use App\Models\MasterOccupation;
use App\Models\MasterVulnerability;
use App\Models\MasterReferral;
use App\Models\MasterPreviousMediation;
use App\Models\MasterDnpccDecision;
use App\Models\MasterArchiveReason;
use App\Models\MasterAgreementImplementation;
use App\Models\MasterMediationEntity;
use App\Models\MasterHumanRightsViolation;
use App\Models\MasterMediationTeamEntity;
use App\Services\AuditService;

class DataConfigurationController extends Controller
{
    public function index()
    {
        return redirect()->route('configurasaun.municipios');
    }

    /* -------------------------------------------------------------
     * 1. MUNISIPIU
     * ------------------------------------------------------------- */
    public function municipios(Request $request)
    {
        $query = Municipio::withCount(['postos', 'sucos', 'conflicts']);

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'LIKE', "%{$q}%")
                    ->orWhere('code', 'LIKE', "%{$q}%");
            });
        }

        $items = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('konfigurasaun.municipios', compact('items'));
    }

    public function storeMunicipio(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:municipios,name',
            'code' => 'nullable|string|max:10|unique:municipios,code',
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'Naran Munisípiu tenke prenxe.',
            'name.unique' => 'Naran Munisípiu ne\'e eziste ona.',
            'code.unique' => 'Kódigu Munisípiu ne\'e eziste ona.',
        ]);

        $mun = Municipio::create([
            'name' => strtoupper(trim($request->name)),
            'code' => $request->code ? strtoupper(trim($request->code)) : null,
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        AuditService::log('Kria Munisípiu', 'Municipio', $mun->id, null, $mun->toArray(), "Kria Munisípiu foun: {$mun->name}");

        return back()->with('success', "Munisípiu '{$mun->name}' aumenta ona ho susesu!");
    }

    public function updateMunicipio(Request $request, $id)
    {
        $mun = Municipio::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:municipios,name,' . $mun->id,
            'code' => 'nullable|string|max:10|unique:municipios,code,' . $mun->id,
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'Naran Munisípiu tenke prenxe.',
            'name.unique' => 'Naran Munisípiu ne\'e eziste ona.',
        ]);

        $old = $mun->toArray();
        $mun->update([
            'name' => strtoupper(trim($request->name)),
            'code' => $request->code ? strtoupper(trim($request->code)) : null,
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        AuditService::log('Hadia Munisípiu', 'Municipio', $mun->id, $old, $mun->toArray(), "Hadia Munisípiu: {$mun->name}");

        return back()->with('success', "Munisípiu '{$mun->name}' atualiza ona ho susesu!");
    }

    public function destroyMunicipio($id)
    {
        $mun = Municipio::withCount(['postos', 'conflicts'])->findOrFail($id);

        if ($mun->postos_count > 0 || $mun->conflicts_count > 0) {
            return back()->with('error', "Munisípiu ne'e uza hela iha rejistu postu ({$mun->postos_count}) ka kazu konflitu ({$mun->conflicts_count}), labele hamoos permanente. Favór halo de'it inativu.");
        }

        $name = $mun->name;
        $old = $mun->toArray();
        $mun->delete();

        AuditService::log('Hamoos Munisípiu', 'Municipio', $id, $old, null, "Hamoos Munisípiu: {$name}");

        return back()->with('success', "Munisípiu '{$name}' hamoos ona husi konfigurasaun!");
    }

    public function toggleMunicipio($id)
    {
        $mun = Municipio::findOrFail($id);
        $mun->is_active = !$mun->is_active;
        $mun->save();

        $statusStr = $mun->is_active ? 'ativu' : 'inativu';
        AuditService::log('Muda Status Munisípiu', 'Municipio', $mun->id, null, ['is_active' => $mun->is_active], "Muda status Munisípiu {$mun->name} ba {$statusStr}");

        return back()->with('success', "Status Munisípiu '{$mun->name}' muda ona ba {$statusStr}!");
    }

    /* -------------------------------------------------------------
     * 2. POSTO
     * ------------------------------------------------------------- */
    public function postos(Request $request)
    {
        $query = Posto::with('municipio')->withCount(['sucos', 'conflicts']);

        if ($request->filled('municipio_id')) {
            $query->where('municipio_id', $request->municipio_id);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where('name', 'LIKE', "%{$q}%");
        }

        $items = $query->orderBy('name')->paginate(15)->withQueryString();
        $municipios = Municipio::orderBy('name')->get();

        return view('konfigurasaun.postos', compact('items', 'municipios'));
    }

    public function storePosto(Request $request)
    {
        $validated = $request->validate([
            'municipio_id' => 'required|exists:municipios,id',
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
        ], [
            'municipio_id.required' => 'Munisípiu tenke hili.',
            'name.required' => 'Naran Postu tenke prenxe.',
        ]);

        $name = trim($request->name);
        $existing = Posto::where('municipio_id', $request->municipio_id)->where('name', $name)->first();
        if ($existing) {
            return back()->with('error', "Postu '{$name}' eziste ona iha munisípiu ida ne'e.");
        }

        $mun = Municipio::findOrFail($request->municipio_id);

        $posto = Posto::create([
            'municipio_id' => $mun->id,
            'name' => $name,
            'label' => $name,
            'filter_provinsi' => $mun->name,
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        AuditService::log('Kria Postu', 'Posto', $posto->id, null, $posto->toArray(), "Kria Postu foun: {$posto->name}");

        return back()->with('success', "Postu '{$posto->name}' aumenta ona ho susesu!");
    }

    public function updatePosto(Request $request, $id)
    {
        $posto = Posto::findOrFail($id);

        $validated = $request->validate([
            'municipio_id' => 'required|exists:municipios,id',
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
        ], [
            'municipio_id.required' => 'Munisípiu tenke hili.',
            'name.required' => 'Naran Postu tenke prenxe.',
        ]);

        $name = trim($request->name);
        $existing = Posto::where('municipio_id', $request->municipio_id)
            ->where('name', $name)
            ->where('id', '!=', $posto->id)
            ->first();

        if ($existing) {
            return back()->with('error', "Postu '{$name}' eziste ona iha munisípiu ida ne'e.");
        }

        $mun = Municipio::findOrFail($request->municipio_id);

        $old = $posto->toArray();
        $posto->update([
            'municipio_id' => $mun->id,
            'name' => $name,
            'label' => $name,
            'filter_provinsi' => $mun->name,
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        AuditService::log('Hadia Postu', 'Posto', $posto->id, $old, $posto->toArray(), "Hadia Postu: {$posto->name}");

        return back()->with('success', "Postu '{$posto->name}' atualiza ona ho susesu!");
    }

    public function destroyPosto($id)
    {
        $posto = Posto::withCount(['sucos', 'conflicts'])->findOrFail($id);

        if ($posto->sucos_count > 0 || $posto->conflicts_count > 0) {
            return back()->with('error', "Postu ne'e uza hela iha rejistu suku ({$posto->sucos_count}) ka kazu konflitu ({$posto->conflicts_count}), labele hamoos permanente. Favór halo de'it inativu.");
        }

        $name = $posto->name;
        $old = $posto->toArray();
        $posto->delete();

        AuditService::log('Hamoos Postu', 'Posto', $id, $old, null, "Hamoos Postu: {$name}");

        return back()->with('success', "Postu '{$name}' hamoos ona husi konfigurasaun!");
    }

    public function togglePosto($id)
    {
        $posto = Posto::findOrFail($id);
        $posto->is_active = !$posto->is_active;
        $posto->save();

        $statusStr = $posto->is_active ? 'ativu' : 'inativu';
        AuditService::log('Muda Status Postu', 'Posto', $posto->id, null, ['is_active' => $posto->is_active], "Muda status Postu {$posto->name} ba {$statusStr}");

        return back()->with('success', "Status Postu '{$posto->name}' muda ona ba {$statusStr}!");
    }

    /* -------------------------------------------------------------
     * 3. SUCO
     * ------------------------------------------------------------- */
    public function sucos(Request $request)
    {
        $query = Suco::with(['posto.municipio'])->withCount(['aldeias', 'conflicts']);

        if ($request->filled('posto_id')) {
            $query->where('posto_id', $request->posto_id);
        } elseif ($request->filled('municipio_id')) {
            $query->whereHas('posto', function ($q) use ($request) {
                $q->where('municipio_id', $request->municipio_id);
            });
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where('name', 'LIKE', "%{$q}%");
        }

        $items = $query->orderBy('name')->paginate(15)->withQueryString();
        $municipios = Municipio::orderBy('name')->get();

        return view('konfigurasaun.sucos', compact('items', 'municipios'));
    }

    public function storeSuco(Request $request)
    {
        $validated = $request->validate([
            'posto_id' => 'required|exists:postos,id',
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
        ], [
            'posto_id.required' => 'Postu tenke hili.',
            'name.required' => 'Naran Suku tenke prenxe.',
        ]);

        $name = trim($request->name);
        $existing = Suco::where('posto_id', $request->posto_id)->where('name', $name)->first();
        if ($existing) {
            return back()->with('error', "Suku '{$name}' eziste ona iha postu ida ne'e.");
        }

        $posto = Posto::findOrFail($request->posto_id);

        $suco = Suco::create([
            'posto_id' => $posto->id,
            'name' => $name,
            'label' => $name,
            'filter_kabupatenkota' => $posto->name,
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        AuditService::log('Kria Suku', 'Suco', $suco->id, null, $suco->toArray(), "Kria Suku foun: {$suco->name}");

        return back()->with('success', "Suku '{$suco->name}' aumenta ona ho susesu!");
    }

    public function updateSuco(Request $request, $id)
    {
        $suco = Suco::findOrFail($id);

        $validated = $request->validate([
            'posto_id' => 'required|exists:postos,id',
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
        ], [
            'posto_id.required' => 'Postu tenke hili.',
            'name.required' => 'Naran Suku tenke prenxe.',
        ]);

        $name = trim($request->name);
        $existing = Suco::where('posto_id', $request->posto_id)
            ->where('name', $name)
            ->where('id', '!=', $suco->id)
            ->first();

        if ($existing) {
            return back()->with('error', "Suku '{$name}' eziste ona iha postu ida ne'e.");
        }

        $posto = Posto::findOrFail($request->posto_id);

        $old = $suco->toArray();
        $suco->update([
            'posto_id' => $posto->id,
            'name' => $name,
            'label' => $name,
            'filter_kabupatenkota' => $posto->name,
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        AuditService::log('Hadia Suku', 'Suco', $suco->id, $old, $suco->toArray(), "Hadia Suku: {$suco->name}");

        return back()->with('success', "Suku '{$suco->name}' atualiza ona ho susesu!");
    }

    public function destroySuco($id)
    {
        $suco = Suco::withCount(['aldeias', 'conflicts'])->findOrFail($id);

        if ($suco->aldeias_count > 0 || $suco->conflicts_count > 0) {
            return back()->with('error', "Suku ne'e uza hela iha rejistu aldeia ({$suco->aldeias_count}) ka kazu konflitu ({$suco->conflicts_count}), labele hamoos permanente. Favór halo de'it inativu.");
        }

        $name = $suco->name;
        $old = $suco->toArray();
        $suco->delete();

        AuditService::log('Hamoos Suku', 'Suco', $id, $old, null, "Hamoos Suku: {$name}");

        return back()->with('success', "Suku '{$name}' hamoos ona husi konfigurasaun!");
    }

    public function toggleSuco($id)
    {
        $suco = Suco::findOrFail($id);
        $suco->is_active = !$suco->is_active;
        $suco->save();

        $statusStr = $suco->is_active ? 'ativu' : 'inativu';
        AuditService::log('Muda Status Suku', 'Suco', $suco->id, null, ['is_active' => $suco->is_active], "Muda status Suku {$suco->name} ba {$statusStr}");

        return back()->with('success', "Status Suku '{$suco->name}' muda ona ba {$statusStr}!");
    }

    /* -------------------------------------------------------------
     * 4. ALDEIA
     * ------------------------------------------------------------- */
    public function aldeias(Request $request)
    {
        $query = Aldeia::with(['suco.posto.municipio'])->withCount(['conflicts']);

        if ($request->filled('suco_id')) {
            $query->where('suco_id', $request->suco_id);
        } elseif ($request->filled('posto_id')) {
            $query->whereHas('suco', function ($q) use ($request) {
                $q->where('posto_id', $request->posto_id);
            });
        } elseif ($request->filled('municipio_id')) {
            $query->whereHas('suco.posto', function ($q) use ($request) {
                $q->where('municipio_id', $request->municipio_id);
            });
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where('name', 'LIKE', "%{$q}%");
        }

        $items = $query->orderBy('name')->paginate(15)->withQueryString();
        $municipios = Municipio::orderBy('name')->get();

        return view('konfigurasaun.aldeias', compact('items', 'municipios'));
    }

    public function storeAldeia(Request $request)
    {
        $validated = $request->validate([
            'suco_id' => 'required|exists:sucos,id',
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
        ], [
            'suco_id.required' => 'Suku tenke hili.',
            'name.required' => 'Naran Aldeia tenke prenxe.',
        ]);

        $name = trim($request->name);
        $existing = Aldeia::where('suco_id', $request->suco_id)->where('name', $name)->first();
        if ($existing) {
            return back()->with('error', "Aldeia '{$name}' eziste ona iha suku ida ne'e.");
        }

        $suco = Suco::findOrFail($request->suco_id);

        $aldeia = Aldeia::create([
            'suco_id' => $suco->id,
            'name' => $name,
            'label' => $name,
            'filter_kecamatan' => $suco->name,
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        AuditService::log('Kria Aldeia', 'Aldeia', $aldeia->id, null, $aldeia->toArray(), "Kria Aldeia foun: {$aldeia->name}");

        return back()->with('success', "Aldeia '{$aldeia->name}' aumenta ona ho susesu!");
    }

    public function updateAldeia(Request $request, $id)
    {
        $aldeia = Aldeia::findOrFail($id);

        $validated = $request->validate([
            'suco_id' => 'required|exists:sucos,id',
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
        ], [
            'suco_id.required' => 'Suku tenke hili.',
            'name.required' => 'Naran Aldeia tenke prenxe.',
        ]);

        $name = trim($request->name);
        $existing = Aldeia::where('suco_id', $request->suco_id)
            ->where('name', $name)
            ->where('id', '!=', $aldeia->id)
            ->first();

        if ($existing) {
            return back()->with('error', "Aldeia '{$name}' eziste ona iha suku ida ne'e.");
        }

        $suco = Suco::findOrFail($request->suco_id);

        $old = $aldeia->toArray();
        $aldeia->update([
            'suco_id' => $suco->id,
            'name' => $name,
            'label' => $name,
            'filter_kecamatan' => $suco->name,
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        AuditService::log('Hadia Aldeia', 'Aldeia', $aldeia->id, $old, $aldeia->toArray(), "Hadia Aldeia: {$aldeia->name}");

        return back()->with('success', "Aldeia '{$aldeia->name}' atualiza ona ho susesu!");
    }

    public function destroyAldeia($id)
    {
        $aldeia = Aldeia::withCount(['conflicts'])->findOrFail($id);

        if ($aldeia->conflicts_count > 0) {
            return back()->with('error', "Aldeia ne'e uza hela iha rejistu kazu konflitu ({$aldeia->conflicts_count}), labele hamoos permanente. Favór halo de'it inativu.");
        }

        $name = $aldeia->name;
        $old = $aldeia->toArray();
        $aldeia->delete();

        AuditService::log('Hamoos Aldeia', 'Aldeia', $id, $old, null, "Hamoos Aldeia: {$name}");

        return back()->with('success', "Aldeia '{$name}' hamoos ona husi konfigurasaun!");
    }

    public function toggleAldeia($id)
    {
        $aldeia = Aldeia::findOrFail($id);
        $aldeia->is_active = !$aldeia->is_active;
        $aldeia->save();

        $statusStr = $aldeia->is_active ? 'ativu' : 'inativu';
        AuditService::log('Muda Status Aldeia', 'Aldeia', $aldeia->id, null, ['is_active' => $aldeia->is_active], "Muda status Aldeia {$aldeia->name} ba {$statusStr}");

        return back()->with('success', "Status Aldeia '{$aldeia->name}' muda ona ba {$statusStr}!");
    }

    /* -------------------------------------------------------------
     * B. DROPDOWN MASTER DATA (17 SUB MENUS)
     * ------------------------------------------------------------- */
    public static function getMasterTypes(): array
    {
        return [
            'fonte-informasaun' => [
                'model' => MasterConflictSource::class,
                'title' => 'Fonte Informasaun',
                'description' => 'Konfigurasaun lista fontes informasaun kazu konflitu',
                'icon' => 'bi-broadcast',
                'check_usage' => function ($item) {
                    return ConflictCase::where('source_information', $item->name)->exists();
                }
            ],
            'tipu-konflitu' => [
                'model' => MasterConflictType::class,
                'title' => 'Tipu Konflitu',
                'description' => 'Konfigurasaun lista tipu no kategoria konflitus',
                'icon' => 'bi-diagram-3',
                'check_usage' => function ($item) {
                    return ConflictClassification::where('conflict_type', $item->name)->exists();
                }
            ],
            'abut-konflitu' => [
                'model' => MasterConflictCause::class,
                'title' => 'Abut Konflitu (Causa Raiz)',
                'description' => 'Konfigurasaun lista abut ka kauza prinsipal konflitu',
                'icon' => 'bi-tree',
                'check_usage' => function ($item) {
                    return ConflictClassification::where('root_cause', $item->name)->exists();
                }
            ],
            'konsekuensia-konflitu' => [
                'model' => MasterConflictConsequence::class,
                'title' => 'Konsekuénsia Konflitu',
                'description' => 'Konfigurasaun lista impaktu no konsekuensia konflitus',
                'icon' => 'bi-exclamation-diamond',
                'check_usage' => function ($item) {
                    return ConflictClassification::where('consequence', $item->name)->exists();
                }
            ],
            'natureza-konflitus' => [
                'model' => MasterConflictNature::class,
                'title' => 'Natureza Konflitus',
                'description' => 'Konfigurasaun natureza konflitu (Sivil, Krime, etc.)',
                'icon' => 'bi-shuffle',
                'check_usage' => function ($item) {
                    return ConflictClassification::where('conflict_nature', $item->name)->exists();
                }
            ],
            'involve-krime' => [
                'model' => MasterCrimeInvolvement::class,
                'title' => 'Involve Krime',
                'description' => 'Konfigurasaun klasifikasaun krime (Publiku, Semi Publiku, La Iha)',
                'icon' => 'bi-shield-slash',
                'check_usage' => function ($item) {
                    return ConflictClassification::where('involve_crime', $item->name)->exists();
                }
            ],
            'okupasaun' => [
                'model' => MasterOccupation::class,
                'title' => 'Okupasaun',
                'description' => 'Konfigurasaun lista profisaun no okupasaun disputante',
                'icon' => 'bi-briefcase',
                'check_usage' => function ($item) {
                    return Disputante::where('occupation', $item->name)->exists();
                }
            ],
            'vulnerabilidade-1' => [
                'model' => MasterVulnerability::class,
                'title' => 'Vulnerabilidade 1',
                'description' => 'Konfigurasaun kondisaun vulnerabilidade dahuluk ba disputante',
                'icon' => 'bi-heart-pulse',
                'check_usage' => function ($item) {
                    return Disputante::where('vulnerability_1', $item->name)->exists();
                }
            ],
            'vulnerabilidade-2' => [
                'model' => MasterVulnerability::class,
                'title' => 'Vulnerabilidade 2',
                'description' => 'Konfigurasaun kondisaun vulnerabilidade daruak ba disputante',
                'icon' => 'bi-heart-pulse-fill',
                'check_usage' => function ($item) {
                    return Disputante::where('vulnerability_2', $item->name)->exists();
                }
            ],
            'tipu-referal' => [
                'model' => MasterReferral::class,
                'title' => 'Tipu Referál',
                'description' => 'Konfigurasaun lista instituisaun referal ba disputante',
                'icon' => 'bi-arrow-up-right-circle',
                'check_usage' => function ($item) {
                    return Disputante::where('referral_type', $item->name)->exists();
                }
            ],
            'mediasaun-uluk-ona' => [
                'model' => MasterPreviousMediation::class,
                'title' => 'Mediasaun Uluk Ona',
                'description' => 'Konfigurasaun istóriku mediasaun ne’ebé halo ona uluk',
                'icon' => 'bi-clock-history',
                'check_usage' => function ($item) {
                    return MediationSession::where('had_previous_mediation', $item->name)->exists();
                }
            ],
            'desizaun-dnpcc' => [
                'model' => MasterDnpccDecision::class,
                'title' => 'Desizaun DNPKK / DNPCC',
                'description' => 'Konfigurasaun lista desizaun institusionál DNPCC',
                'icon' => 'bi-check2-circle',
                'check_usage' => function ($item) {
                    return MediationSession::where('dnpcc_decision', $item->name)->exists();
                }
            ],
            'razaun-arkivu' => [
                'model' => MasterArchiveReason::class,
                'title' => 'Razaun Arkivu (Karik Arkivu)',
                'description' => 'Konfigurasaun lista motivu arkiva kazu konflitu',
                'icon' => 'bi-archive',
                'check_usage' => function ($item) {
                    return MediationSession::where('archive_reason', $item->name)->exists();
                }
            ],
            'implementasaun-akordu' => [
                'model' => MasterAgreementImplementation::class,
                'title' => 'Implementasaun Akordu',
                'description' => 'Konfigurasaun status implementasaun akordu pás',
                'icon' => 'bi-journal-check',
                'check_usage' => function ($item) {
                    return AgreementImplementation::where('compliance_status', $item->name)->exists();
                }
            ],
            'entidade-mediasaun' => [
                'model' => MasterMediationEntity::class,
                'title' => 'Entidade Halo Mediasaun',
                'description' => 'Konfigurasaun instituisaun ka entidade fasilitador mediasaun',
                'icon' => 'bi-building',
                'check_usage' => function ($item) {
                    return Agreement::where('mediator_entity', $item->name)->exists();
                }
            ],
            'violasaun-direitu-umanu' => [
                'model' => MasterHumanRightsViolation::class,
                'title' => 'Violasaun Prinsípiu Direitu Umanu',
                'description' => 'Konfigurasaun lista tipu violasaun direitu umanu',
                'icon' => 'bi-shield-exclamation',
                'check_usage' => function ($item) {
                    return ConflictCase::where('human_rights_violation', $item->name)->exists();
                }
            ],
            'ekipa-mediasaun' => [
                'model' => MasterMediationTeamEntity::class,
                'title' => 'Kompozisaun Ekipa Mediasaun Direitu Umanu',
                'description' => 'Konfigurasaun membru no entidade ekipa mediasaun',
                'icon' => 'bi-people',
                'check_usage' => function ($item) {
                    return MediationTeam::where('other_team_details', 'LIKE', "%{$item->name}%")->exists();
                }
            ],
        ];
    }

    private function getMasterConfig(string $key): array
    {
        $types = self::getMasterTypes();
        if (!isset($types[$key])) {
            abort(404, "Sub Menu Master '{$key}' la eziste.");
        }
        return $types[$key];
    }

    public function masterIndex(Request $request, string $key)
    {
        $cfg = $this->getMasterConfig($key);
        $modelClass = $cfg['model'];

        $query = $modelClass::query();

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where('name', 'LIKE', "%{$q}%");
        }

        $items = $query->orderBy('name')->paginate(15)->withQueryString();
        $allMasterTypes = self::getMasterTypes();

        return view('konfigurasaun.master_item', compact('key', 'cfg', 'items', 'allMasterTypes'));
    }

    public function masterStore(Request $request, string $key)
    {
        $cfg = $this->getMasterConfig($key);
        $modelClass = $cfg['model'];

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'Naran dadus tenke prenxe.',
        ]);

        $name = trim($request->name);
        $exists = $modelClass::where('name', $name)->first();
        if ($exists) {
            return back()->with('error', "Dadus '{$name}' eziste ona iha konfigurasaun ida ne'e.");
        }

        $item = $modelClass::create([
            'name' => $name,
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        AuditService::log('Kria Master Dadus', class_basename($modelClass), $item->id, null, $item->toArray(), "Aumenta dadus foun iha {$cfg['title']}: {$item->name}");

        return back()->with('success', "Dadus foun '{$item->name}' aumenta ona ho susesu ba {$cfg['title']}!");
    }

    public function masterUpdate(Request $request, string $key, $id)
    {
        $cfg = $this->getMasterConfig($key);
        $modelClass = $cfg['model'];

        $item = $modelClass::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'Naran dadus tenke prenxe.',
        ]);

        $name = trim($request->name);
        $exists = $modelClass::where('name', $name)->where('id', '!=', $item->id)->first();
        if ($exists) {
            return back()->with('error', "Dadus '{$name}' eziste ona iha konfigurasaun ida ne'e.");
        }

        $old = $item->toArray();
        $item->update([
            'name' => $name,
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        AuditService::log('Hadia Master Dadus', class_basename($modelClass), $item->id, $old, $item->toArray(), "Hadia dadus iha {$cfg['title']}: {$item->name}");

        return back()->with('success', "Dadus '{$item->name}' atualiza ona ho susesu!");
    }

    public function masterDestroy(string $key, $id)
    {
        $cfg = $this->getMasterConfig($key);
        $modelClass = $cfg['model'];

        $item = $modelClass::findOrFail($id);

        // Check if data is already used in conflict records
        $isUsed = false;
        if (isset($cfg['check_usage']) && is_callable($cfg['check_usage'])) {
            $isUsed = $cfg['check_usage']($item);
        }

        if ($isUsed) {
            return back()->with('error', "Dadus ne'e uza hela iha rejistu kazu konflitu, labele hamoos permanente. Favór halo de'it inativu.");
        }

        $name = $item->name;
        $old = $item->toArray();
        $item->delete();

        AuditService::log('Hamoos Master Dadus', class_basename($modelClass), $id, $old, null, "Hamoos dadus husi {$cfg['title']}: {$name}");

        return back()->with('success', "Dadus '{$name}' hamoos ona husi konfigurasaun!");
    }

    public function masterToggle(string $key, $id)
    {
        $cfg = $this->getMasterConfig($key);
        $modelClass = $cfg['model'];

        $item = $modelClass::findOrFail($id);
        $item->is_active = !$item->is_active;
        $item->save();

        $statusStr = $item->is_active ? 'ativu' : 'inativu';
        AuditService::log('Muda Status Master Dadus', class_basename($modelClass), $item->id, null, ['is_active' => $item->is_active], "Muda status {$item->name} ba {$statusStr} iha {$cfg['title']}");

        return back()->with('success', "Status ba '{$item->name}' muda ona ba {$statusStr}!");
    }
}
