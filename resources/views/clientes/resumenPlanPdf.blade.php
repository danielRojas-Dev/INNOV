<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Resumen de Plan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #222;
        }

        .encabezado td {
            border: none;
            vertical-align: middle;
        }

        h1 {
            font-size: 18px;
            margin: 0 0 4px 0;
        }

        h2 {
            font-size: 13px;
            margin: 16px 0 6px 0;
            border-bottom: 1px solid #999;
            padding-bottom: 2px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #999;
            padding: 4px;
            text-align: center;
        }

        th {
            background: #e9e9e9;
        }

        tfoot th {
            background: #f4f4f4;
        }

        .totales td {
            width: 25%;
            padding: 8px 4px;
        }

        .totales .valor {
            font-size: 14px;
            font-weight: bold;
        }

        .rojo {
            color: #c0392b;
        }

        .verde {
            color: #1e8449;
        }

        .gris {
            color: #888;
        }

        .nota {
            font-size: 9px;
            color: #666;
            margin-top: 3px;
        }
    </style>
</head>

<body>
    @php
        $formatearFecha = fn ($fecha) => $fecha ? \Carbon\Carbon::parse($fecha)->format('d/m/Y') : '-';
        $formatearPorcentaje = fn ($valor) => rtrim(rtrim(number_format($valor, 2, ',', '.'), '0'), ',') . '%';
        $noRegistrado = '<span class="gris"><i>No registrado</i></span>';
    @endphp

    <table class="encabezado">
        <tr>
            <td style="width: 30%; text-align: left;"><img src="{{ $logo }}" width="160" height="90"></td>
            <td style="text-align: left;">
                <h1>Resumen de Plan</h1>
                <div><b>Cliente:</b> {{ getFormatNombreApellido($cliente->nombre, $cliente->apellido) }} &nbsp; <b>DNI:</b>
                    {{ $cliente->dni }}</div>
                <div><b>Lote:</b> {{ $parcela->lote->nombre_lote ?? '' }} &nbsp; <b>Parcela:</b>
                    {{ $parcela->descripcion_parcela }}</div>
                <div><b>Actualización:</b> {{ $venta->update_period }} &nbsp; <b>Fecha:</b> {{ date('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    <h2>Totales</h2>
    <table class="totales">
        <tr>
            <td>Cuotas pagadas<br><span class="valor">{{ $cantidadPagadas }} de {{ $cuotasPlan }}</span><br>Restan
                {{ $cuotasRestantes }}</td>
            <td>Total abonado<br><span class="valor verde">{{ formatoMoneda($totalAbonado) }}</span><br>Sin interés:
                {{ formatoMoneda($totalSinInteres) }}</td>
            <td>Intereses cobrados<br><span class="valor">{{ formatoMoneda($totalIntereses) }}</span><br>{{ $cantidadConInteres }}
                con interés / {{ $cantidadSinInteres }} sin interés</td>
            <td>Cuotas vencidas impagas<br><span
                    class="valor {{ $vencidas->count() ? 'rojo' : 'verde' }}">{{ formatoMoneda($totalVencido) }}</span><br>{{ $vencidas->count() ? $vencidas->count() . ($vencidas->count() === 1 ? ' cuota vencida' : ' cuotas vencidas') : 'Cliente al día' }}
            </td>
        </tr>
    </table>

    <h2>Pagos agrupados por importe</h2>
    <table>
        <thead>
            <tr>
                <th>Cantidad</th>
                <th>Importe cobrado</th>
                <th>Subtotal</th>
                <th>Cuotas N°</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pagadasPorImporte as $grupo)
                <tr>
                    <td>{{ $grupo['cantidad'] }}</td>
                    <td>{{ formatoMoneda($grupo['importe']) }}</td>
                    <td>{{ formatoMoneda($grupo['subtotal']) }}</td>
                    <td>{{ $grupo['cuotas'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">El cliente todavía no pagó ninguna cuota.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($pagadasPorImporte->count())
            <tfoot>
                <tr>
                    <th>{{ $cantidadPagadas }}</th>
                    <th>Total abonado</th>
                    <th>{{ formatoMoneda($totalAbonado) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        @endif
    </table>

    <h2>Cuotas vencidas impagas</h2>
    <table>
        <thead>
            <tr>
                <th>Cuota</th>
                <th>Vencimiento</th>
                <th>Días de atraso</th>
                <th>Monto cuota</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($vencidas as $cuota)
                <tr>
                    <td>{{ $cuota->numero_cuota }}</td>
                    <td class="rojo">{{ $formatearFecha($cuota->fecha_maxima_a_pagar) }}</td>
                    <td>{{ \Carbon\Carbon::parse($cuota->fecha_maxima_a_pagar)->diffInDays(\Carbon\Carbon::today()) }}</td>
                    <td>{{ formatoMoneda($cuota->total_estimado_a_pagar) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="verde">No tiene cuotas vencidas.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($vencidas->count())
            <tfoot>
                <tr>
                    <th>{{ $vencidas->count() }}</th>
                    <th colspan="2">Total vencido</th>
                    <th>{{ formatoMoneda($totalVencido) }}</th>
                </tr>
            </tfoot>
        @endif
    </table>
    @if ($vencidas->count())
        <div class="nota">Montos sin interés: el interés se aplica al momento de cobrar cada cuota.</div>
    @endif
    @if ($aVencer->count())
        <div style="margin-top: 4px;">Cuotas pendientes a vencer: <b>{{ $aVencer->count() }}</b>
            ({{ formatoMoneda($totalAVencer) }})</div>
    @endif

    <h2>Detalle de cuotas pagadas</h2>
    <table>
        <thead>
            <tr>
                <th>Cuota</th>
                <th>Vencimiento</th>
                <th>Fecha pago</th>
                <th>Estimado</th>
                <th>Interés</th>
                <th>Total pagado</th>
                <th>Recibo</th>
                <th>Forma pago</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pagadas as $cuota)
                <tr>
                    <td>{{ $cuota->numero_cuota }}</td>
                    <td>{{ $formatearFecha($cuota->fecha_maxima_a_pagar) }}</td>
                    <td>{{ $formatearFecha($cuota->fecha_pago) }}</td>
                    <td>{{ formatoMoneda($cuota->total_estimado_a_pagar) }}</td>
                    <td>
                        @if ($cuota->monto_interes > 0)
                            <span class="rojo">{{ formatoMoneda($cuota->monto_interes) }}
                                ({{ $formatearPorcentaje($cuota->porcentaje_interes) }})</span>
                        @else
                            <span class="verde">Sin interés</span>
                        @endif
                    </td>
                    <td><b>{{ formatoMoneda($cuota->total_pago) }}</b></td>
                    <td>{!! $cuota->numero_recibo ? e($cuota->numero_recibo) : $noRegistrado !!}</td>
                    <td>{!! $cuota->forma_pago ? e($cuota->forma_pago) : $noRegistrado !!}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">El cliente todavía no pagó ninguna cuota.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($pagadas->count())
            <tfoot>
                <tr>
                    <th colspan="3">Totales</th>
                    <th>{{ formatoMoneda($totalSinInteres) }}</th>
                    <th>{{ formatoMoneda($totalIntereses) }}</th>
                    <th>{{ formatoMoneda($totalAbonado) }}</th>
                    <th colspan="2"></th>
                </tr>
            </tfoot>
        @endif
    </table>
    @if ($pagadas->contains(fn ($cuota) => !$cuota->numero_recibo || !$cuota->forma_pago))
        <div class="nota">"No registrado": pagos cargados antes de que el sistema guardara el número de recibo y la forma de pago (aprox. hasta 2023).</div>
    @endif
</body>

</html>
