<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Municipio;
use App\Models\Posto;
use App\Models\Suco;
use App\Models\Aldeia;
use App\Models\MasterStatus;
use App\Models\MasterConflictType;
use App\Models\MasterConflictLevel;
use App\Models\MasterConflictSource;
use App\Models\MasterConflictCause;
use App\Models\MasterConflictConsequence;
use App\Models\MasterCrimeType;
use App\Models\MasterOccupation;
use App\Models\MasterVulnerability;
use App\Models\MasterReferral;
use App\Models\MasterMediationEntity;
use App\Services\AuditService;

class MasterDataController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'regions');

        $municipios = Municipio::withCount(['postos', 'sucos', 'conflicts'])->orderBy('name')->get();
        $postos = Posto::with(['municipio'])->orderBy('name')->paginate(20, ['*'], 'postos_page');
        $sucos = Suco::with(['posto'])->orderBy('name')->paginate(20, ['*'], 'sucos_page');
        $aldeias = Aldeia::with(['suco'])->orderBy('name')->paginate(20, ['*'], 'aldeias_page');

        $statuses = MasterStatus::all();
        $conflictTypes = MasterConflictType::orderBy('name')->get();
        $conflictLevels = MasterConflictLevel::all();
        $conflictSources = MasterConflictSource::orderBy('name')->get();
        $conflictCauses = MasterConflictCause::orderBy('name')->get();
        $conflictConsequences = MasterConflictConsequence::orderBy('name')->get();
        $crimeTypes = MasterCrimeType::orderBy('category')->orderBy('name')->get();
        $occupations = MasterOccupation::orderBy('name')->get();
        $vulnerabilities = MasterVulnerability::orderBy('name')->get();
        $referrals = MasterReferral::orderBy('name')->get();
        $mediationEntities = MasterMediationEntity::orderBy('name')->get();

        return view('master.index', compact(
            'tab', 'municipios', 'postos', 'sucos', 'aldeias',
            'statuses', 'conflictTypes', 'conflictLevels', 'conflictSources',
            'conflictCauses', 'conflictConsequences', 'crimeTypes', 'occupations',
            'vulnerabilities', 'referrals', 'mediationEntities'
        ));
    }

    public function storeItem(Request $request, $type)
    {
        $name = trim($request->input('name'));
        if (empty($name)) {
            return back()->with('error', 'Naran kategoria labele mamuk.');
        }

        switch ($type) {
            case 'conflict_type':
                MasterConflictType::firstOrCreate(['name' => $name]);
                break;
            case 'conflict_level':
                MasterConflictLevel::firstOrCreate(['name' => $name], ['badge_class' => $request->input('badge_class', 'badge-primary')]);
                break;
            case 'conflict_source':
                MasterConflictSource::firstOrCreate(['name' => $name]);
                break;
            case 'conflict_cause':
                MasterConflictCause::firstOrCreate(['name' => $name]);
                break;
            case 'conflict_consequence':
                MasterConflictConsequence::firstOrCreate(['name' => $name]);
                break;
            case 'crime_type':
                MasterCrimeType::firstOrCreate([
                    'category' => $request->input('category', 'Publiku'),
                    'name' => $name
                ]);
                break;
            case 'occupation':
                MasterOccupation::firstOrCreate(['name' => $name]);
                break;
            case 'vulnerability':
                MasterVulnerability::firstOrCreate(['name' => $name]);
                break;
            case 'referral':
                MasterReferral::firstOrCreate(['name' => $name]);
                break;
            case 'mediation_entity':
                MasterMediationEntity::firstOrCreate(['name' => $name]);
                break;
            case 'status':
                MasterStatus::firstOrCreate(['name' => $name], [
                    'badge_class' => $request->input('badge_class', 'badge-info'),
                    'marker_color' => $request->input('marker_color', '#17a2b8')
                ]);
                break;
            default:
                return back()->with('error', 'Tipu kategoria la rekoñesidu.');
        }

        AuditService::log('Aumenta Master Dadus', 'MasterData', null, null, null, "Aumenta kategoria {$type}: {$name}");

        return back()->with('success', "Kategoria foun '{$name}' aumenta ona ho susesu!");
    }
}
