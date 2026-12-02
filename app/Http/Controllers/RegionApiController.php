<?php

namespace App\Http\Controllers;

use App\Models\Municipio;
use App\Models\Posto;
use App\Models\Suco;
use App\Models\Aldeia;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RegionApiController extends Controller
{
    public function getPostos(Request $request): JsonResponse
    {
        $municipioId = $request->query('municipio_id');
        $prov = $request->query('provinsi');

        $query = Posto::query();

        if ($municipioId) {
            if (is_numeric($municipioId)) {
                $query->where('municipio_id', $municipioId);
            } else {
                $mun = Municipio::where('name', $municipioId)->orWhere('name', strtoupper($municipioId))->first();
                if ($mun) {
                    $query->where('municipio_id', $mun->id);
                } else {
                    $query->where('filter_provinsi', strtoupper($municipioId));
                }
            }
        } elseif ($prov) {
            $query->where('filter_provinsi', strtoupper($prov));
        }

        $postos = $query->orderBy('name')->get(['id', 'name', 'label']);
        return response()->json($postos);
    }

    public function getSucos(Request $request): JsonResponse
    {
        $postoId = $request->query('posto_id');
        $postoName = $request->query('posto_name');

        $query = Suco::query();

        if ($postoId) {
            if (is_numeric($postoId)) {
                $query->where('posto_id', $postoId);
            } else {
                $posto = Posto::where('name', $postoId)->orWhere('name', strtoupper($postoId))->first();
                if ($posto) {
                    $query->where('posto_id', $posto->id);
                } else {
                    $query->where('filter_kabupatenkota', strtoupper($postoId));
                }
            }
        } elseif ($postoName) {
            $query->where('filter_kabupatenkota', strtoupper($postoName));
        }

        $sucos = $query->orderBy('name')->get(['id', 'name', 'label']);
        return response()->json($sucos);
    }

    public function getAldeias(Request $request): JsonResponse
    {
        $sucoId = $request->query('suco_id');
        $sucoName = $request->query('suco_name');

        $query = Aldeia::query();

        if ($sucoId) {
            if (is_numeric($sucoId)) {
                $query->where('suco_id', $sucoId);
            } else {
                $suco = Suco::where('name', $sucoId)->orWhere('name', strtoupper($sucoId))->first();
                if ($suco) {
                    $query->where('suco_id', $suco->id);
                } else {
                    $query->where('filter_kecamatan', strtoupper($sucoId));
                }
            }
        } elseif ($sucoName) {
            $query->where('filter_kecamatan', strtoupper($sucoName));
        }

        $aldeias = $query->orderBy('name')->get(['id', 'name', 'label']);
        return response()->json($aldeias);
    }
}
