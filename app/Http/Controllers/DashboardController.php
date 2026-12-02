<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ConflictCase;
use App\Models\Disputante;
use App\Models\Agreement;
use App\Models\AgreementImplementation;
use App\Models\Municipio;
use App\Models\MasterConflictType;
use App\Models\MasterConflictLevel;
use App\Models\MasterStatus;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        // Base query with RBAC scoping
        $query = ConflictCase::query();
        if ($user->isAdmin() || $user->isFieldUser()) {
            if ($user->municipio_id) {
                $query->where('municipio_id', $user->municipio_id);
            }
            if ($user->posto_id) {
                $query->where('posto_id', $user->posto_id);
            }
        }

        // Apply filters
        $filters = $this->applyFilters($query, $request);

        // Summary Cards
        $totalCases = (clone $query)->count();
        $activeCases = (clone $query)->where('status', 'Ativu')->count();
        $resolvedCases = (clone $query)->where('status', 'Rezolvidu')->count();
        $inMediationCases = (clone $query)->where(function($q) {
            $q->where('status', 'Iha Mediasaun')->orWhere('status', 'Iha Prosesu');
        })->count();
        $pendingCases = (clone $query)->where('status', 'Pending')->count();
        $archivedCases = (clone $query)->where('status', 'Arkivadu')->count();

        // Disputantes count linked to filtered cases
        $caseIds = (clone $query)->pluck('id');
        $totalDisputants = Disputante::whereIn('conflict_case_id', $caseIds)->count();

        // Agreements count
        $totalAgreements = Agreement::whereIn('conflict_case_id', $caseIds)->count();
        $implementedAgreements = AgreementImplementation::whereIn('conflict_case_id', $caseIds)
            ->whereIn('implementation_status', ['Totál', 'Parsiál'])
            ->count();
        $notImplementedAgreements = AgreementImplementation::whereIn('conflict_case_id', $caseIds)
            ->where('implementation_status', 'La kumpre')
            ->count();

        // 1. Chart: Konflitus kada Munisípiu
        $casesByMun = ConflictCase::query()
            ->when(!empty($caseIds), fn($q) => $q->whereIn('id', $caseIds))
            ->select('municipio_name', DB::raw('count(*) as count'))
            ->whereNotNull('municipio_name')
            ->groupBy('municipio_name')
            ->orderBy('count', 'desc')
            ->pluck('count', 'municipio_name')
            ->toArray();

        // 2. Chart: Tipu Konflitu
        $casesByType = DB::table('conflict_classifications')
            ->whereIn('conflict_case_id', $caseIds)
            ->select('conflict_type', DB::raw('count(*) as count'))
            ->whereNotNull('conflict_type')
            ->groupBy('conflict_type')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->pluck('count', 'conflict_type')
            ->toArray();

        // 3. Chart: Nivel Konflitu
        $casesByLevel = DB::table('conflict_classifications')
            ->whereIn('conflict_case_id', $caseIds)
            ->select('conflict_level', DB::raw('count(*) as count'))
            ->whereNotNull('conflict_level')
            ->groupBy('conflict_level')
            ->pluck('count', 'conflict_level')
            ->toArray();

        // 4. Chart: Status Konflitu
        $casesByStatus = (clone $query)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // 5. Chart: Tendénsia Mensál
        $casesByMonth = (clone $query)
            ->select('mensal', DB::raw('count(*) as count'))
            ->whereNotNull('mensal')
            ->groupBy('mensal')
            ->pluck('count', 'mensal')
            ->toArray();

        // Recent cases for dashboard table
        $recentCases = (clone $query)
            ->with(['municipio', 'classification', 'disputantA', 'disputantB'])
            ->latest('id')
            ->limit(6)
            ->get();

        // Filter master lists
        $municipios = Municipio::orderBy('name')->get();
        $conflictTypes = MasterConflictType::where('is_active', true)->orderBy('name')->get();
        $conflictLevels = MasterConflictLevel::where('is_active', true)->get();
        $statuses = MasterStatus::where('is_active', true)->get();
        $years = ConflictCase::select('annual')->whereNotNull('annual')->distinct()->pluck('annual')->sortDesc();

        // Digital Notice Board (Papan Informasaun Digital)
        $digitalNotices = \App\Models\Notice::with(['category', 'attachments'])
            ->published()
            ->valid()
            ->orderByRaw("CASE 
                WHEN priority = 'kritiku' THEN 1 
                WHEN priority = 'urjente' THEN 2 
                WHEN priority = 'importante' THEN 3 
                ELSE 4 END")
            ->latest('published_at')
            ->limit(6)
            ->get();

        $readNoticeIds = \App\Models\NoticeRead::where('user_id', $user->id)->pluck('notice_id');
        $unreadNoticesCount = \App\Models\Notice::published()->valid()->whereNotIn('id', $readNoticeIds)->count();

        return view('dashboard.index', compact(
            'totalCases',
            'activeCases',
            'resolvedCases',
            'inMediationCases',
            'pendingCases',
            'archivedCases',
            'totalDisputants',
            'totalAgreements',
            'implementedAgreements',
            'notImplementedAgreements',
            'casesByMun',
            'casesByType',
            'casesByLevel',
            'casesByStatus',
            'casesByMonth',
            'recentCases',
            'municipios',
            'conflictTypes',
            'conflictLevels',
            'statuses',
            'years',
            'filters',
            'digitalNotices',
            'unreadNoticesCount'
        ));
    }

    private function applyFilters($query, Request $request): array
    {
        $filters = [];

        if ($request->filled('annual')) {
            $query->where('annual', $request->annual);
            $filters['annual'] = $request->annual;
        }

        if ($request->filled('mensal')) {
            $query->where('mensal', $request->mensal);
            $filters['mensal'] = $request->mensal;
        }

        if ($request->filled('semanal')) {
            $query->where('semanal', $request->semanal);
            $filters['semanal'] = $request->semanal;
        }

        if ($request->filled('municipio_id')) {
            $query->where('municipio_id', $request->municipio_id);
            $filters['municipio_id'] = $request->municipio_id;
        }

        if ($request->filled('posto_id')) {
            $query->where('posto_id', $request->posto_id);
            $filters['posto_id'] = $request->posto_id;
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
            $filters['status'] = $request->status;
        }

        if ($request->filled('conflict_type')) {
            $query->whereHas('classification', function ($q) use ($request) {
                $q->where('conflict_type', $request->conflict_type);
            });
            $filters['conflict_type'] = $request->conflict_type;
        }

        if ($request->filled('conflict_level')) {
            $query->whereHas('classification', function ($q) use ($request) {
                $q->where('conflict_level', $request->conflict_level);
            });
            $filters['conflict_level'] = $request->conflict_level;
        }

        return $filters;
    }
}
