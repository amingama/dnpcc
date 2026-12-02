<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Disputante;
use App\Models\Municipio;
use App\Models\MasterOccupation;
use App\Models\MasterVulnerability;

class DisputanteController extends Controller
{
    public function index(Request $request)
    {
        $query = Disputante::with('conflictCase');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function($sub) use ($q) {
                $sub->where('full_name', 'like', "%{$q}%")
                    ->orWhere('group_name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }

        if ($request->filled('municipio_name')) {
            $query->where('municipio_name', $request->municipio_name);
        }

        if ($request->filled('vulnerability')) {
            $v = $request->vulnerability;
            $query->where(function($q) use ($v) {
                $q->where('vulnerability_1', $v)->orWhere('vulnerability_2', $v);
            });
        }

        $disputantes = $query->latest('id')->paginate(20)->withQueryString();

        $municipios = Municipio::orderBy('name')->get();
        $occupations = MasterOccupation::where('is_active', true)->get();
        $vulnerabilities = MasterVulnerability::where('is_active', true)->get();

        return view('disputantes.index', compact('disputantes', 'municipios', 'occupations', 'vulnerabilities'));
    }
}
