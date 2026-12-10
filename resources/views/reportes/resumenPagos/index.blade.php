@extends('layouts.app')

@section('titulo', 'INNOV')

@section('contenido')
    <div class="main-panel">
        <div class="content-wrapper d-flex justify-content-center">
            <div class="col-md-12 grid-margin transparent">
                <h3 class="text-center mb-4"><i class="fa fa-file-invoice-dollar fa-lg"></i> Resumen de Pagos por Cliente
                </h3>

                <form method="GET" action="{{ route('reportes.resumenPagos') }}" class="row g-2 align-items-end mb-3">
                    <div class="col-md-4">
                        <label for="buscar">Buscar</label>
                        <input type="text" name="buscar" id="buscar" value="{{ $buscar }}" class="form-control"
                            placeholder="Nombre, apellido, DNI, lote o parcela">
                    </div>
                    <div class="col-md-3">
                        <label for="estado">Estado</label>
                        <select name="estado" id="estado" class="form-control">
                            <option value="">Todos</option>
                            <option value="al_dia" @selected($estado === 'al_dia')>Al día</option>
                            <option value="con_deuda" @selected($estado === 'con_deuda')>Con cuotas vencidas</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                        <a href="{{ route('reportes.resumenPagos') }}" class="btn btn-warning">Limpiar</a>
                        <a href="{{ route('reportes.exportarResumenPagos', request()->query()) }}"
                            class="btn btn-success"><i class="ti-download"></i> Descargar Excel</a>
                    </div>
                </form>

                <div class="row text-center">
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <p class="mb-1 text-muted">Planes</p>
                                <h3 class="mb-0">{{ $filas->count() }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <p class="mb-1 text-muted">Total abonado</p>
                                <h3 class="mb-0 text-success">{{ formatoMoneda($filas->sum('total_abonado')) }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <p class="mb-1 text-muted">Intereses cobrados</p>
                                <h3 class="mb-0">{{ formatoMoneda($filas->sum('total_intereses')) }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <p class="mb-1 text-muted">Monto vencido impago</p>
                                <h3 class="mb-0 text-danger">{{ formatoMoneda($filas->sum('total_vencido')) }}</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="tablaResumenPagos" class="table table-striped table-bordered text-center" width="100%">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>DNI</th>
                                <th>Lote / Parcela</th>
                                <th>Cuotas pagadas</th>
                                <th>Total abonado</th>
                                <th>Intereses cobrados</th>
                                <th>Cuotas vencidas</th>
                                <th>Monto vencido</th>
                                <th>Resumen</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($filas as $fila)
                                <tr>
                                    <td>{{ getFormatNombreApellido($fila->nombre, $fila->apellido) }}</td>
                                    <td>{{ $fila->dni }}</td>
                                    <td>{{ $fila->nombre_lote }} - {{ $fila->descripcion_parcela }}</td>
                                    <td data-order="{{ $fila->cantidad_pagadas }}">{{ $fila->cantidad_pagadas }} de
                                        {{ $fila->cuotas_plan }}</td>
                                    <td data-order="{{ $fila->total_abonado }}">{{ formatoMoneda($fila->total_abonado) }}
                                    </td>
                                    <td data-order="{{ $fila->total_intereses }}">
                                        {{ formatoMoneda($fila->total_intereses) }}
                                        <br><small>{{ $fila->cantidad_con_interes }} cuotas</small>
                                    </td>
                                    <td class="{{ $fila->cantidad_vencidas ? 'text-danger' : 'text-success' }}">
                                        {{ $fila->cantidad_vencidas }}</td>
                                    <td data-order="{{ $fila->total_vencido }}"
                                        class="{{ $fila->cantidad_vencidas ? 'text-danger' : '' }}">
                                        {{ formatoMoneda($fila->total_vencido) }}</td>
                                    <td>
                                        <a href="{{ route('clientes.resumenPlan', $fila->id_parcela) }}"
                                            class="btn btn-info btn-sm">Ver</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('#tablaResumenPagos').DataTable({
                responsive: true,
                pageLength: 25,
                order: [],
                language: {
                    url: '//cdn.datatables.net/plug-ins/9dcbecd42ad/i18n/Spanish.json'
                },
            });
        });
    </script>
@endpush
