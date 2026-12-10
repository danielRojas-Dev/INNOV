@extends('layouts.app')

@section('titulo', 'INNOV')

@section('contenido')
    @php
        $formatearFecha = fn ($fecha) => $fecha ? \Carbon\Carbon::parse($fecha)->format('d/m/Y') : '-';
        $formatearPorcentaje = fn ($valor) => rtrim(rtrim(number_format($valor, 2, ',', '.'), '0'), ',') . '%';
        $noRegistrado = '<span class="text-muted"><i>No registrado</i></span>';
    @endphp

    <div class="main-panel">
        <div class="content-wrapper d-flex justify-content-center">
            <div class="col-md-12 grid-margin transparent">
                <div class="app-title mb-4">
                    <h3 class="text-center"><i class="fa fa-file-invoice-dollar fa-lg"></i> Resumen de Plan:
                        {{ getFormatNombreApellido($cliente->nombre, $cliente->apellido) }}
                    </h3>
                    <p class="text-center mb-3">
                        DNI {{ $cliente->dni }} | {{ $parcela->lote->nombre_lote ?? '' }} - Parcela
                        {{ $parcela->descripcion_parcela }} | Actualización {{ $venta->update_period }} |
                        Al {{ date('d/m/Y') }}
                    </p>
                    <a href="{{ route('clientes.estado', $cliente->id_persona) }}" class="btn btn-warning">Volver Atrás</a>
                    <a href="{{ route('clientes.estadoCuotas', $parcela->id_parcela) }}" class="btn btn-primary">Ver
                        Cuotas</a>
                    <a href="{{ route('clientes.resumenPlanPdf', $parcela->id_parcela) }}" class="btn btn-success"><i
                            class="ti-download"></i> Descargar PDF</a>
                </div>

                {{-- Totales --}}
                <div class="row text-center">
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <p class="mb-1 text-muted">Cuotas pagadas</p>
                                <h3 class="mb-1">{{ $cantidadPagadas }} de {{ $cuotasPlan }}</h3>
                                <small>Restan {{ $cuotasRestantes }} cuotas del plan</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <p class="mb-1 text-muted">Total abonado</p>
                                <h3 class="mb-1 text-success">{{ formatoMoneda($totalAbonado) }}</h3>
                                <small>Sin interés: {{ formatoMoneda($totalSinInteres) }}</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <p class="mb-1 text-muted">Intereses cobrados</p>
                                <h3 class="mb-1">{{ formatoMoneda($totalIntereses) }}</h3>
                                <small>{{ $cantidadConInteres }} cuotas con interés | {{ $cantidadSinInteres }} sin
                                    interés</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <p class="mb-1 text-muted">Cuotas vencidas impagas</p>
                                <h3 class="mb-1 {{ $vencidas->count() ? 'text-danger' : 'text-success' }}">
                                    {{ formatoMoneda($totalVencido) }}</h3>
                                <small>{{ $vencidas->count() ? $vencidas->count() . ($vencidas->count() === 1 ? ' cuota vencida' : ' cuotas vencidas') : 'Cliente al día' }}</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Pagado agrupado por importe --}}
                <div class="card mt-3">
                    <div class="card-body">
                        <h4 class="card-title">Pagos agrupados por importe</h4>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered text-center">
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
                        </div>
                    </div>
                </div>

                {{-- Cuotas vencidas --}}
                <div class="card mt-3">
                    <div class="card-body">
                        <h4 class="card-title text-danger">Cuotas vencidas impagas</h4>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered text-center">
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
                                            <td class="text-danger">{{ $formatearFecha($cuota->fecha_maxima_a_pagar) }}</td>
                                            <td>{{ \Carbon\Carbon::parse($cuota->fecha_maxima_a_pagar)->diffInDays(\Carbon\Carbon::today()) }}</td>
                                            <td>{{ formatoMoneda($cuota->total_estimado_a_pagar) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-success">No tiene cuotas vencidas.</td>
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
                        </div>
                        @if ($vencidas->count())
                            <small class="text-muted">Montos sin interés: el interés se aplica al momento de cobrar
                                cada cuota.</small>
                        @endif
                        @if ($aVencer->count())
                            <p class="mt-2 mb-0">Cuotas pendientes a vencer: <b>{{ $aVencer->count() }}</b>
                                ({{ formatoMoneda($totalAVencer) }})</p>
                        @endif
                    </div>
                </div>

                {{-- Detalle de pagadas --}}
                <div class="card mt-3">
                    <div class="card-body">
                        <h4 class="card-title">Detalle de cuotas pagadas</h4>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered text-center">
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
                                                    <span class="text-danger">{{ formatoMoneda($cuota->monto_interes) }}
                                                        ({{ $formatearPorcentaje($cuota->porcentaje_interes) }})</span>
                                                @else
                                                    <span class="text-success">Sin interés</span>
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
                        </div>
                        @if ($pagadas->contains(fn ($cuota) => !$cuota->numero_recibo || !$cuota->forma_pago))
                            <small class="text-muted">"No registrado": pagos cargados antes de que el sistema guardara el
                                número de recibo y la forma de pago (aprox. hasta 2023).</small>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
