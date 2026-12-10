<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ResumenPagosClientesExport implements FromCollection, WithHeadings, WithColumnFormatting, ShouldAutoSize, WithStyles, WithStrictNullComparison
{
    private const FORMATO_MONEDA = '"$" #,##0.00';

    public function __construct(private Collection $filas)
    {
    }

    public function collection()
    {
        $filas = $this->filas->map(fn ($fila) => [
            getFormatNombreApellido($fila->nombre, $fila->apellido),
            $fila->dni,
            $fila->nombre_lote,
            $fila->descripcion_parcela,
            $fila->cantidad_pagadas . ' de ' . $fila->cuotas_plan,
            $fila->cantidad_con_interes,
            $fila->total_abonado,
            $fila->total_sin_interes,
            $fila->total_intereses,
            $fila->cantidad_vencidas,
            $fila->total_vencido,
        ]);

        $filas->push([
            'TOTALES', '', '', '', '',
            $this->filas->sum('cantidad_con_interes'),
            $this->filas->sum('total_abonado'),
            $this->filas->sum('total_sin_interes'),
            $this->filas->sum('total_intereses'),
            $this->filas->sum('cantidad_vencidas'),
            $this->filas->sum('total_vencido'),
        ]);

        return $filas;
    }

    public function headings(): array
    {
        return [
            'Cliente',
            'DNI',
            'Lote',
            'Parcela',
            'Cuotas Pagadas',
            'Cuotas con Interés',
            'Total Abonado',
            'Abonado sin Interés',
            'Intereses Cobrados',
            'Cuotas Vencidas',
            'Monto Vencido',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'G' => self::FORMATO_MONEDA,
            'H' => self::FORMATO_MONEDA,
            'I' => self::FORMATO_MONEDA,
            'K' => self::FORMATO_MONEDA,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $ultimaFila = $this->filas->count() + 2;

        return [
            1 => ['font' => ['bold' => true]],
            $ultimaFila => ['font' => ['bold' => true]],
        ];
    }
}
