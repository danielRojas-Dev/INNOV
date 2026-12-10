<?php

namespace App\Services;

use App\Models\DetalleVenta;
use App\Models\Venta;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Calcula el resumen de pagos de los planes de cuotas.
 *
 * Criterio de interes: lo cobrado de mas sobre el valor base de la cuota
 * (total_pago - total_estimado_a_pagar). El % de interes se define al cobrar
 * cada cuota; las cuotas vencidas impagas se informan por su valor base.
 */
class ResumenPlanService
{
    /**
     * Resumen completo de una venta (un cliente / una parcela).
     */
    public function resumenVenta(Venta $venta): array
    {
        $venta->loadMissing('cliente', 'parcela.lote');

        $cuotas = DetalleVenta::where('id_venta', $venta->id_venta)
            ->orderByRaw('CAST(numero_cuota AS UNSIGNED) ASC')
            ->get();

        $pagadas = $cuotas->where('pagado', 'si')->values();
        $impagas = $cuotas->where('pagado', '!=', 'si')->values();
        $vencidas = $impagas->filter(fn ($cuota) => $cuota->esta_vencida)->values();
        $aVencer = $impagas->reject(fn ($cuota) => $cuota->esta_vencida)->values();

        $conInteres = $pagadas->filter(fn ($cuota) => $cuota->monto_interes > 0);

        // Agrupa lo pagado por importe cobrado: "6 cuotas de $195.000".
        $pagadasPorImporte = $pagadas
            ->groupBy(fn ($cuota) => number_format((float) $cuota->total_pago, 2, '.', ''))
            ->map(fn ($grupo, $importe) => [
                'importe' => (float) $importe,
                'cantidad' => $grupo->count(),
                'subtotal' => $grupo->sum(fn ($cuota) => (float) $cuota->total_pago),
                'cuotas' => $grupo->pluck('numero_cuota')->implode(', '),
            ])
            ->sortBy(fn ($grupo) => (int) explode(', ', $grupo['cuotas'])[0])
            ->values();

        $totalAbonado = $pagadas->sum(fn ($cuota) => (float) $cuota->total_pago);
        $totalIntereses = $pagadas->sum(fn ($cuota) => $cuota->monto_interes);

        return [
            'venta' => $venta,
            'cliente' => $venta->cliente,
            'parcela' => $venta->parcela,
            'cuotasPlan' => (int) $venta->cuotas,
            'cuotasGeneradas' => $cuotas->count(),
            'cantidadPagadas' => $pagadas->count(),
            'cantidadConInteres' => $conInteres->count(),
            'cantidadSinInteres' => $pagadas->count() - $conInteres->count(),
            'cuotasRestantes' => max((int) $venta->cuotas - $pagadas->count(), 0),
            'totalAbonado' => $totalAbonado,
            'totalIntereses' => $totalIntereses,
            'totalSinInteres' => $totalAbonado - $totalIntereses,
            'pagadas' => $pagadas,
            'pagadasPorImporte' => $pagadasPorImporte,
            'vencidas' => $vencidas,
            'totalVencido' => $vencidas->sum(fn ($cuota) => (float) $cuota->total_estimado_a_pagar),
            'aVencer' => $aVencer,
            'totalAVencer' => $aVencer->sum(fn ($cuota) => (float) $cuota->total_estimado_a_pagar),
        ];
    }

    /**
     * Resumen de todas las ventas, una fila por cliente/parcela.
     *
     * @param string|null $buscar  Texto a buscar en nombre, apellido, DNI o parcela.
     * @param string|null $estado  'al_dia' | 'con_deuda' | null (todos).
     */
    public function resumenGeneral(?string $buscar = null, ?string $estado = null): Collection
    {
        $hoy = date('Y-m-d');

        // Las columnas de montos son varchar: se castean para sumar y comparar como numeros.
        $pago = 'CAST(d.total_pago AS DECIMAL(15,2))';
        $base = 'CAST(d.total_estimado_a_pagar AS DECIMAL(15,2))';
        $pagada = "d.pagado = 'si'";
        $vencida = "(d.pagado <> 'si' AND d.fecha_maxima_a_pagar < ?)";

        $query = DB::table('ventas as v')
            ->join('personas as p', 'p.id_persona', '=', 'v.id_cliente')
            ->join('parcelas as pa', 'pa.id_parcela', '=', 'v.id_parcela')
            ->leftJoin('lotes as l', 'l.id_lote', '=', 'pa.id_lote')
            ->leftJoin('detalle_ventas as d', 'd.id_venta', '=', 'v.id_venta')
            ->groupBy('v.id_venta', 'v.cuotas', 'v.id_parcela', 'p.id_persona', 'p.nombre', 'p.apellido', 'p.dni', 'pa.descripcion_parcela', 'l.nombre_lote')
            ->select([
                'v.id_venta',
                'v.id_parcela',
                'v.cuotas as cuotas_plan',
                'p.id_persona',
                'p.nombre',
                'p.apellido',
                'p.dni',
                'pa.descripcion_parcela',
                'l.nombre_lote',
            ])
            ->selectRaw("COALESCE(SUM($pagada), 0) as cantidad_pagadas")
            ->selectRaw("COALESCE(SUM(CASE WHEN $pagada THEN $pago ELSE 0 END), 0) as total_abonado")
            ->selectRaw("COALESCE(SUM(CASE WHEN $pagada AND $pago - $base > 0.01 THEN $pago - $base ELSE 0 END), 0) as total_intereses")
            ->selectRaw("COALESCE(SUM($pagada AND $pago - $base > 0.01), 0) as cantidad_con_interes")
            ->selectRaw("COALESCE(SUM($vencida), 0) as cantidad_vencidas", [$hoy])
            ->selectRaw("COALESCE(SUM(CASE WHEN $vencida THEN $base ELSE 0 END), 0) as total_vencido", [$hoy])
            ->orderBy('p.apellido')
            ->orderBy('p.nombre');

        if ($buscar) {
            $like = '%' . $buscar . '%';
            $query->where(function ($q) use ($like) {
                $q->where('p.nombre', 'like', $like)
                    ->orWhere('p.apellido', 'like', $like)
                    ->orWhere('p.dni', 'like', $like)
                    ->orWhere('pa.descripcion_parcela', 'like', $like)
                    ->orWhere('l.nombre_lote', 'like', $like);
            });
        }

        if ($estado === 'con_deuda') {
            $query->havingRaw('cantidad_vencidas > 0');
        } elseif ($estado === 'al_dia') {
            $query->havingRaw('cantidad_vencidas = 0');
        }

        return $query->get()->map(function ($fila) {
            $fila->cantidad_pagadas = (int) $fila->cantidad_pagadas;
            $fila->cantidad_con_interes = (int) $fila->cantidad_con_interes;
            $fila->cantidad_vencidas = (int) $fila->cantidad_vencidas;
            $fila->total_abonado = (float) $fila->total_abonado;
            $fila->total_intereses = (float) $fila->total_intereses;
            $fila->total_sin_interes = $fila->total_abonado - $fila->total_intereses;
            $fila->total_vencido = (float) $fila->total_vencido;

            return $fila;
        });
    }
}
