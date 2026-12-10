<?php

namespace App\Http\Controllers;

use App\Exports\PlanillaExport;
use App\Exports\ResumenPagosClientesExport;
use App\Services\ResumenPlanService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportesController extends Controller
{

    public function planilla()
    {
        return view('reportes.planilla.index');
    }

    // public function exportarPlanilla(Request $request)
    // {

    //     dd($request->all());

    //     return Excel::download(new PlanillaExport(), 'users.xlsx');
    // }

    public function resumenPagos(Request $request, ResumenPlanService $resumenPlanService)
    {
        $buscar = $request->query('buscar');
        $estado = $request->query('estado');

        $filas = $resumenPlanService->resumenGeneral($buscar, $estado);

        return view('reportes.resumenPagos.index', compact('filas', 'buscar', 'estado'));
    }

    public function exportarResumenPagos(Request $request, ResumenPlanService $resumenPlanService)
    {
        $filas = $resumenPlanService->resumenGeneral($request->query('buscar'), $request->query('estado'));

        return Excel::download(new ResumenPagosClientesExport($filas), 'resumen-pagos-clientes-' . date('d-m-Y') . '.xlsx');
    }
}
