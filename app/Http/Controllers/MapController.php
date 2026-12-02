<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ConflictCase;
use App\Models\Municipio;
use App\Models\Posto;
use App\Models\MasterConflictType;
use App\Models\MasterStatus;
use Illuminate\Http\JsonResponse;

class MapController extends Controller
{
    public function index(Request $request)
    {
        $municipios = Municipio::orderBy('name')->get();
        $statuses = MasterStatus::where('is_active', true)->get();
        $conflictTypes = MasterConflictType::where('is_active', true)->orderBy('name')->get();
        $years = ConflictCase::select('annual')->whereNotNull('annual')->distinct()->pluck('annual')->sortDesc();

        return view('maps.index', compact('municipios', 'statuses', 'conflictTypes', 'years'));
    }

    public function getMarkers(Request $request): JsonResponse
    {
        $query = ConflictCase::with(['classification', 'municipio', 'posto', 'suco', 'aldeia'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', 0)
            ->where('longitude', '!=', 0);

        $user = auth()->user();
        if ($user && !$user->isSuperAdmin()) {
            if ($user->municipio_id) {
                $query->where('municipio_id', $user->municipio_id);
            }
            if ($user->posto_id) {
                $query->where('posto_id', $user->posto_id);
            }
        }

        // Filters
        if ($request->filled('municipio_id')) {
            $query->where('municipio_id', $request->municipio_id);
        }
        if ($request->filled('posto_id')) {
            $query->where('posto_id', $request->posto_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('annual')) {
            $query->where('annual', $request->annual);
        }
        if ($request->filled('conflict_type')) {
            $query->whereHas('classification', fn($c) => $c->where('conflict_type', $request->conflict_type));
        }

        $cases = $query->get();

        $features = [];
        foreach ($cases as $c) {
            $features[] = [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float)$c->longitude, (float)$c->latitude],
                ],
                'properties' => [
                    'id' => $c->id,
                    'case_number' => $c->case_number,
                    'status' => $c->status,
                    'status_color' => $c->status_color,
                    'registration_date' => $c->registration_date ? $c->registration_date->format('d/m/Y') : '-',
                    'municipio' => $c->municipio_name ?? ($c->municipio?->name ?? '-'),
                    'posto' => $c->posto_name ?? ($c->posto?->name ?? '-'),
                    'suco' => $c->suco_name ?? ($c->suco?->name ?? '-'),
                    'aldeia' => $c->aldeia_name ?? ($c->aldeia?->name ?? '-'),
                    'conflict_type' => $c->classification?->conflict_type ?? '-',
                    'conflict_level' => $c->classification?->conflict_level ?? '-',
                    'mediation_decision' => $c->latestMediationSession?->dnpcc_decision ?? 'Pendente',
                    'detail_url' => route('conflicts.show', $c->id),
                ]
            ];
        }

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features,
            'total' => count($features),
        ]);
    }
}
