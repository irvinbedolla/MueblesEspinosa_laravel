@extends('layouts.app')

@section('title', 'Consulta de Ventas - Muebles Espinosa')

@section('content')
@php
    $puedeEditarVenta   = auth()->user()->tienePermiso('ventas.edit');
    $puedeEliminarVenta = auth()->user()->tienePermiso('ventas.delete');
    $puedeVerAbonos     = auth()->user()->tienePermiso('cobranza.access');
    $puedeGestionar     = $puedeEditarVenta || $puedeEliminarVenta;
    $esAdminUsuario     = auth()->user()->isAdmin();
@endphp

<div class="container-fluid px-0 px-md-2">
    
    <!-- ENCABEZADO Y BARRA DE BOTONES SUPERIORES RESPONSIVA -->
    <div class="card border-0 shadow-sm rounded-4 bg-white p-3 p-md-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
            <div>
                <h4 class="fw-bold text-dark m-0"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Consulta General de Ventas</h4>
                <p class="text-muted small m-0">Filtra y revisa el estado financiero de ventas de contado y crédito</p>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 pt-2 border-top">
            @php
                $params = request()->except('page');
            @endphp
            <a href="{{ route('ventas.index', array_merge($params, ['filtro' => 'Abierta'])) }}" class="btn {{ ($filtro ?? 'Abierta') === 'Abierta' ? 'btn-primary' : 'btn-outline-primary' }} fw-bold px-3 py-2 rounded-3 text-uppercase small flex-grow-1 flex-md-grow-0 text-center">
                V. Abiertas
            </a>
            <a href="{{ route('ventas.index', array_merge($params, ['filtro' => 'Validar'])) }}" class="btn {{ ($filtro ?? '') === 'Validar' ? 'btn-purple text-white' : 'btn-outline-secondary' }} fw-bold px-3 py-2 rounded-3 text-uppercase small flex-grow-1 flex-md-grow-0 text-center" style="{{ ($filtro ?? '') === 'Validar' ? 'background-color: #6f42c1; border-color: #6f42c1;' : 'color: #6f42c1; border-color: #6f42c1;' }}">
                Por Validar
            </a>
            <a href="{{ route('ventas.index', array_merge($params, ['filtro' => 'Pendiente'])) }}" class="btn {{ ($filtro ?? '') === 'Pendiente' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' }} fw-bold px-3 py-2 rounded-3 text-uppercase small flex-grow-1 flex-md-grow-0 text-center">
                V. Pendientes
            </a>
            <a href="{{ route('ventas.index', array_merge($params, ['filtro' => 'TODAS'])) }}" class="btn {{ ($filtro ?? '') === 'TODAS' ? 'btn-secondary' : 'btn-outline-secondary' }} fw-bold px-3 py-2 rounded-3 text-uppercase small flex-grow-1 flex-md-grow-0 text-center">
                Todas
            </a>
            <a href="{{ route('ventas.index', array_merge($params, ['filtro' => 'Pagado'])) }}" class="btn {{ ($filtro ?? '') === 'Pagado' ? 'btn-success' : 'btn-outline-success' }} fw-bold px-3 py-2 rounded-3 text-uppercase small flex-grow-1 flex-md-grow-0 text-center">
                V. Pagadas
            </a>
            <a href="{{ route('ventas.index', array_merge($params, ['filtro' => 'V_CREDITO'])) }}" class="btn {{ ($filtro ?? '') === 'V_CREDITO' ? 'btn-info text-white' : 'btn-outline-info' }} fw-bold px-3 py-2 rounded-3 text-uppercase small flex-grow-1 flex-md-grow-0 text-center">
                V. Crédito
            </a>
            @if($puedeEliminarVenta)
                <a href="{{ route('ventas.index', array_merge($params, ['filtro' => 'Eliminar'])) }}" class="btn {{ ($filtro ?? '') === 'Eliminar' ? 'btn-danger' : 'btn-outline-danger' }} fw-bold px-3 py-2 rounded-3 text-uppercase small flex-grow-1 flex-md-grow-0 text-center">
                    V. Eliminadas
                </a>
            @endif
            <a href="{{ route('ventas.index', array_merge($params, ['filtro' => 'LISTA_NEGRA'])) }}" class="btn {{ ($filtro ?? '') === 'LISTA_NEGRA' ? 'btn-dark' : 'btn-outline-dark' }} fw-bold px-3 py-2 rounded-3 text-uppercase small flex-grow-1 flex-md-grow-0 text-center">
                Lista Negra
            </a>
        </div>
    </div>

    <!-- BUSCADOR E INTEGRACIÓN DE FECHAS -->
    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
        <form action="{{ route('ventas.index') }}" method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="filtro" value="{{ $filtro }}">
            
            <div class="col-12 col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="buscar" class="form-control bg-light border-start-0 ps-0" placeholder="Buscar por Folio o Cliente..." value="{{ $busqueda }}">
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted small">Desde</span>
                    <input type="date" name="fecha_inicio" class="form-control bg-light" value="{{ request('fecha_inicio') }}">
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted small">Hasta</span>
                    <input type="date" name="fecha_fin" class="form-control bg-light" value="{{ request('fecha_fin') }}">
                </div>
            </div>

            <div class="col-12 col-md-2 d-grid">
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold"><i class="bi bi-filter me-1"></i> Filtrar</button>
            </div>
        </form>
    </div>

    <!-- TABLA GENERAL DE VENTAS -->
    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4 text-nowrap">N° Venta</th>
                        <th class="text-nowrap">Fecha</th>
                        <th class="text-nowrap">Estatus</th>
                        <th class="text-nowrap">Cliente</th>
                        <th class="text-nowrap">Vendedor</th>
                        <th class="text-nowrap">T. Pago</th>
                        <th class="text-nowrap">Artículo(s)</th>
                        <th class="text-end text-nowrap">Precio</th>
                        <th class="text-nowrap">Lugar</th>
                        <th class="text-end text-nowrap">Enganche / Abonos</th>
                        <th class="text-end text-nowrap">Total Venta</th>
                        <th class="text-center text-nowrap">Valor (%)</th>
                        <th class="text-center text-nowrap">Detalles</th>
                        <th class="text-center text-nowrap">Historial</th>
                        <th class="text-center text-nowrap">Editar</th>
                        <th class="text-center pe-4 text-nowrap">Cambiar Estatus</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ventas as $venta)
                        @php

                        $totalVenta = floatval($venta->total ?? 0);
                        $detalles = $venta->detalles ?? collect();
                        $primerDetalle = $detalles->first();
                        $precioUnitario = $primerDetalle ? floatval($primerDetalle->precio_unitario ?? 0) : $totalVenta;

                        // Comisión guardada en BD (o cálculo automático al 5% como respaldo)
                        $valorPorcentaje = floatval($venta->venta_porcentaje ?? 0);
                        if ($valorPorcentaje <= 0 && $totalVenta > 0) {
                            $pct = floatval($venta->porcentaje ?? 5);
                            $valorPorcentaje = round(($pct * $totalVenta) / 100, 2);
                        }

                            // Cliente mapeado desde VentaController@index (cliente_obj o relación cliente)
                            $cliente = $venta->cliente_obj ?? $venta->cliente ?? null;
                            $nombreCliente = $cliente->nombre ?? 'Sin Cliente';

                            // Lugar / Ciudad del cliente
                            $lugar = trim($cliente->ciudad ?? $cliente->colonia ?? '');
                            $lugarTexto = $lugar !== '' ? $lugar : 'No registrado';

                            // Estatus y color de badge
                            $estatus = $venta->status ?? 'Pendiente';
                            $badgeEstatus = match($estatus) {
                                'Pagado'      => 'bg-success bg-opacity-10 text-success',
                                'Abierta'     => 'bg-info bg-opacity-10 text-info',
                                'Eliminar'    => 'bg-danger bg-opacity-10 text-danger',
                                'Devolucion',
                                'Recogido',
                                'Fuga',
                                'Problema'    => 'bg-warning bg-opacity-10 text-warning',
                                default       => 'bg-secondary bg-opacity-10 text-secondary',
                            };

                            // Total, enganche/abonos y primer precio unitario
                            
                            $engancheAbonos = max(0, $totalVenta - floatval($venta->saldo_restante ?? $totalVenta));
                            if ($engancheAbonos == 0 && floatval($venta->anticipo ?? 0) > 0) {
                                $engancheAbonos = floatval($venta->anticipo);
                            }

                            $detalles = $venta->detalles ?? collect();
                            $primerDetalle = $detalles->first();
                            $precioUnitario = $primerDetalle ? floatval($primerDetalle->precio_unitario ?? 0) : $totalVenta;
                        @endphp
                        <tr>
                            {{-- N° Venta --}}
                            <td class="ps-4 fw-bold text-dark text-nowrap">
                                #{{ $venta->folio ?? $venta->venta_id_legacy ?? $venta->id }}
                            </td>

                            {{-- Fecha --}}
                            <td class="text-nowrap small text-dark">
                                {{ !empty($venta->fecha_venta) ? \Carbon\Carbon::parse($venta->fecha_venta)->format('d / m / Y') : '-' }}
                            </td>

                            {{-- Estatus --}}
                            <td class="text-nowrap">
                                <span class="badge {{ $badgeEstatus }} px-3 py-1 rounded-pill fw-semibold">
                                    {{ $estatus }}
                                </span>
                            </td>

                            {{-- Cliente --}}
                            <td class="fw-bold text-dark" style="min-width: 170px;">
                                {{ $nombreCliente }}
                            </td>

                            {{-- Vendedor --}}
                            <td class="text-muted text-nowrap small">
                                {{ strtoupper($venta->vendedor->username ?? 'S/A') }}
                            </td>

                            {{-- T. Pago --}}
                            <td class="text-nowrap">
                                <span class="badge bg-light text-dark border px-2 py-1 fw-semibold">
                                    {{ $venta->forma_pago ?? 'Efectivo' }}
                                </span>
                            </td>

                            {{-- Artículo(s) --}}
                            <td class="small" style="min-width: 190px;">
                                @forelse($detalles as $det)
                                    <div class="text-dark">
                                        <i class="bi bi-box text-muted me-1"></i>
                                        {{ $det->nombre_articulo ?? ($det->articulo->nombre ?? 'Artículo') }}
                                    </div>
                                @empty
                                    <span class="text-muted">Sin artículos</span>
                                @endforelse
                            </td>

                            {{-- Precio --}}
                            <td class="text-end text-nowrap text-dark">
                                ${{ number_format($precioUnitario, 2) }}
                            </td>

                            {{-- Lugar --}}
                            <td class="text-nowrap small text-muted">
                                <i class="bi bi-building me-1"></i>{{ $lugarTexto }}
                            </td>

                            {{-- Enganche / Abonos --}}
                            <td class="text-end text-nowrap fw-bold text-success">
                                ${{ number_format($engancheAbonos, 2) }}
                            </td>

                            {{-- Total Venta --}}
                            <td class="text-end text-nowrap fw-bold text-primary">
                                ${{ number_format($totalVenta, 2) }}
                            </td>

                            <td class="text-warning fw-bold text-center text-nowrap">
                                ${{ number_format(floatval($valorPorcentaje), 2) }}
                            </td>


                            {{-- Últimas 4 columnas: Detalles, Historial, Editar, Cambiar Estatus --}}
                            <td class="text-center text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-3"
                                    onclick="verDetallesVenta('{{ $venta->id }}')" title="Ver detalles">
                                    <i class="bi bi-eye d-block"></i>
                                </button>
                            </td>

                            <td class="text-center text-nowrap">
                                @if($puedeVerAbonos)
                                    <button type="button" class="btn btn-sm btn-outline-info rounded-3 px-3 text-dark"
                                        onclick="verHistorialPagos('{{ $venta->id }}')" title="Ver historial de abonos">
                                        <i class="bi bi-clock-history d-block"></i>
                                    </button>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>

                            <td class="text-center text-nowrap">
                                @if($puedeEditarVenta)
                                    @if($estatus === 'Pendiente')
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-2"
                                            onclick="confirmarEdicionVenta('{{ $venta->id }}', '{{ $venta->folio ?? $venta->venta_id_legacy ?? $venta->id }}')"
                                            title="Editar venta">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    @else
                                        <a href="{{ route('ventas.edit', $venta->id) }}" class="btn btn-sm btn-outline-primary rounded-3 px-2" title="Editar venta">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endif
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>

                            <td class="text-center pe-4 text-nowrap">
                                @if($puedeGestionar)
                                    <button type="button" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold"
                                        onclick="abrirModalCambioEstatus('{{ $venta->id }}', '{{ $venta->folio ?? $venta->venta_id_legacy ?? $venta->id }}', '{{ $estatus }}', @js($nombreCliente))">
                                        <i class="bi bi-gear-fill me-1"></i> Cambiar
                                    </button>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="text-center text-muted py-4">
                                No se encontraron ventas para el filtro seleccionado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($ventas->hasPages())
            <div class="card-footer bg-white border-0 py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-muted">
                    Mostrando {{ $ventas->firstItem() }} al {{ $ventas->lastItem() }} de {{ $ventas->total() }} ventas
                </small>
                <div>{{ $ventas->links() }}</div>
            </div>
        @endif


        @php
                $res = $resumen ?? [
                    'total_ventas' => 0, 'gran_total' => 0,
                    'contado_qty' => 0, 'contado_total' => 0, 'contado_cobrado' => 0,
                    'credito_qty' => 0, 'credito_total' => 0, 'credito_abonado' => 0, 'credito_restante' => 0,
                    'total_cobrado' => 0, 'total_restante' => 0, 'total_comision' => 0,
                    'efectivo' => 0, 'tarjeta' => 0, 'transferencia' => 0, 'total_formas' => 0,
                ];
                $etiquetaFiltro = match($filtro ?? 'Abierta') {
                    'Abierta'     => 'V. ABIERTAS',
                    'Validar'     => 'POR VALIDAR',
                    'Pendiente'   => 'V. PENDIENTES',
                    'Pagado'      => 'V. PAGADAS',
                    'V_CREDITO'   => 'V. CRÉDITO',
                    'Eliminar'    => 'V. ELIMINADAS',
                    'LISTA_NEGRA' => 'LISTA NEGRA',
                    default       => 'TODOS',
                };
            @endphp

            <!-- RESUMEN DESGLOSADO DE VENTAS (DINÁMICO) -->
            <div class="card border-0 shadow-sm rounded-4 bg-white p-3 p-md-4 mb-4">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <h6 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                        <i class="bi bi-graph-up-arrow text-primary fs-5"></i>
                        Resumen Desglosado de Ventas
                    </h6>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-3 px-2 py-1 small">
                        Filtro: {{ $etiquetaFiltro }}
                    </span>
                    @if(!in_array($filtro ?? '', ['Eliminar', 'V_ELIMINADAS']))
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-3 px-2 py-1 small">
                            Sin ventas eliminadas
                        </span>
                    @endif
                    @if(request('fecha_inicio') || request('fecha_fin'))
                        <span class="badge bg-light text-dark border rounded-3 px-2 py-1 small">
                            <i class="bi bi-calendar3 me-1"></i>
                            {{ request('fecha_inicio') ? \Carbon\Carbon::parse(request('fecha_inicio'))->format('d/m/Y') : 'Inicio' }}
                            –
                            {{ request('fecha_fin') ? \Carbon\Carbon::parse(request('fecha_fin'))->format('d/m/Y') : 'Hoy' }}
                        </span>
                    @endif
                </div>

                <!-- FILA 1: CONTADO Y CRÉDITO -->
                <div class="row g-3 mb-3">
                    <!-- Ventas a Contado -->
                    <div class="col-12 col-lg-6">
                        <div class="rounded-4 border border-start border-4 border-success shadow-sm p-3 h-100 bg-white">
                            <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                                <span class="fw-bold text-success d-flex align-items-center gap-2">
                                    <i class="bi bi-cash-stack"></i> Ventas a Contado
                                </span>
                                <span class="badge bg-success rounded-pill px-3 py-1 fw-bold">
                                    ${{ number_format($res['contado_total'], 2) }}
                                </span>
                            </div>
                            <div class="row g-2">
                                <div class="col-4">
                                    <div class="bg-light border rounded-3 py-2 px-1 text-center h-100">
                                        <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Operaciones</small>
                                        <strong class="text-dark">{{ $res['contado_qty'] }}</strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="bg-light border rounded-3 py-2 px-1 text-center h-100">
                                        <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Cobrado</small>
                                        <strong class="text-success">${{ number_format($res['contado_cobrado'], 2) }}</strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="bg-light border rounded-3 py-2 px-1 text-center h-100">
                                        <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Total</small>
                                        <strong class="text-dark">${{ number_format($res['contado_total'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ventas a Crédito -->
                    <div class="col-12 col-lg-6">
                        <div class="rounded-4 border border-start border-4 border-warning shadow-sm p-3 h-100 bg-white">
                            <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                                <span class="fw-bold text-warning d-flex align-items-center gap-2">
                                    <i class="bi bi-credit-card-2-front-fill"></i> Ventas a Crédito
                                </span>
                                <span class="badge bg-warning text-dark rounded-pill px-3 py-1 fw-bold">
                                    ${{ number_format($res['credito_total'], 2) }}
                                </span>
                            </div>
                            <div class="row g-2">
                                <div class="col-4">
                                    <div class="bg-light border rounded-3 py-2 px-1 text-center h-100">
                                        <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Operaciones</small>
                                        <strong class="text-dark">{{ $res['credito_qty'] }}</strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="bg-light border rounded-3 py-2 px-1 text-center h-100">
                                        <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Abonado</small>
                                        <strong class="text-success">${{ number_format($res['credito_abonado'], 2) }}</strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="bg-light border rounded-3 py-2 px-1 text-center h-100">
                                        <small class="text-muted d-block text-uppercase" style="font-size: 0.7rem;">Restante</small>
                                        <strong class="text-danger">${{ number_format($res['credito_restante'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FILA 2: DESGLOSE POR FORMA DE PAGO -->
                <div class="rounded-4 border border-start border-4 border-info shadow-sm p-3 mb-3 bg-white">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <span class="fw-bold text-dark d-flex align-items-center gap-2">
                            <i class="bi bi-wallet2 text-info"></i> Desglose por Forma de Pago
                        </span>
                        <span class="badge bg-info text-dark rounded-pill px-3 py-1 fw-bold">
                            Total Formas de Pago: ${{ number_format($res['total_formas'], 2) }}
                        </span>
                    </div>
                    <div class="row g-2">
                        <div class="col-12 col-md-4">
                            <div class="bg-light border rounded-3 py-2 px-2 text-center h-100">
                                <small class="text-muted d-block text-uppercase" style="font-size: 0.72rem;">
                                    <i class="bi bi-cash text-success me-1"></i> Efectivo
                                </small>
                                <strong class="text-dark">${{ number_format($res['efectivo'], 2) }}</strong>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="bg-light border rounded-3 py-2 px-2 text-center h-100">
                                <small class="text-muted d-block text-uppercase" style="font-size: 0.72rem;">
                                    <i class="bi bi-credit-card text-primary me-1"></i> Pago con Tarjeta
                                </small>
                                <strong class="text-dark">${{ number_format($res['tarjeta'], 2) }}</strong>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="bg-light border rounded-3 py-2 px-2 text-center h-100">
                                <small class="text-muted d-block text-uppercase" style="font-size: 0.72rem;">
                                    <i class="bi bi-bank text-warning me-1"></i> Transferencia
                                </small>
                                <strong class="text-dark">${{ number_format($res['transferencia'], 2) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- LÍNEA DE SUBTOTALES RÁPIDOS -->
                <div class="d-flex flex-wrap gap-2 gap-md-3 small text-muted mb-3 px-1">
                    <span>Total Operaciones: <strong class="text-dark">{{ $res['total_ventas'] }}</strong></span>
                    <span class="d-none d-sm-inline">|</span>
                    <span>Enganche / Abonos: <strong class="text-success">${{ number_format($res['total_cobrado'], 2) }}</strong></span>
                    <span class="d-none d-sm-inline">|</span>
                    <span>Saldo Restante: <strong class="text-danger">${{ number_format($res['total_restante'], 2) }}</strong></span>
                    <span class="d-none d-sm-inline">|</span>
                    <span>Comisiones: <strong class="text-warning">${{ number_format($res['total_comision'], 2) }}</strong></span>
                </div>

                <!-- GRAN TOTAL VENTAS (COLOR DEL SISTEMA) -->
                <div class="rounded-4 bg-primary text-white text-center py-3 px-3 fw-bold fs-5 shadow-sm">
                    GRAN TOTAL VENTAS: ${{ number_format($res['gran_total'], 2) }}
                </div>
            </div>
    </div>

    <!-- MODAL DE ADVERTENCIA PARA EDICIÓN / CANCELACIÓN DE VENTA (SOLO PENDIENTES) -->
    @if($puedeEditarVenta)
        <div class="modal fade" id="modalAdvertenciaEdicion" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered modal-md">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-0 bg-warning bg-opacity-10 py-3 px-4">
                        <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle-fill text-warning fs-4"></i>
                            ¡Alerta Importante!
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 text-center">
                        <p class="fs-6 text-dark fw-semibold mb-2">
                            Estás a punto de editar la Venta <span id="lblVentaIdModal" class="badge bg-primary px-2 py-1"></span>
                        </p>
                        <div class="alert alert-danger bg-danger bg-opacity-10 border-danger-subtle text-danger small mb-0 rounded-3 text-start">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            <strong>Toma en cuenta:</strong> Si ingresas a editar esta venta y posteriormente decides <strong>cancelarla</strong> dentro del formulario, el registro se <u>borrará por completo del sistema</u>.
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 p-3 bg-light d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light border text-muted fw-semibold px-3" data-bs-dismiss="modal">
                            Cancelar
                        </button>
                        <a id="btnContinuarEdicion" href="#" class="btn btn-warning fw-bold px-4 shadow-sm text-dark">
                            <i class="bi bi-pencil-square me-1"></i> Entendido, Continuar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL DESGLOSE TÉCNICO -->
    <div class="modal fade" id="modalDesgloseTecnico" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center">
                        <i class="bi bi-box-seam text-primary me-2 fs-4"></i> Desglose Técnico de Venta #<span id="lbl_modal_folio"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead class="table-light small text-uppercase">
                                <tr>
                                    <th>N° Venta</th>
                                    <th>Cantidad</th>
                                    <th>Artículo</th>
                                    <th class="text-center">N° Serie</th>
                                    <th class="text-end">Precio U.</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-center">Boletas / PDF</th>
                                    @if($puedeEditarVenta)
                                        <th class="text-center">Cambio Art.</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody id="tbl_desglose_body">
                                <!-- Inyección dinámica vía JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 px-4 fw-bold" data-bs-dismiss="modal">Cerrar Ventana</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL PARA CAMBIO DE ARTÍCULO -->
    @if($puedeEditarVenta)
        <div class="modal fade" id="modalCambiarArticuloModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom-0">
                        <h5 class="modal-title fw-bold text-dark">
                            <i class="bi bi-arrow-repeat text-warning me-2 fs-4"></i> Sustituir Artículo en Venta
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <form id="formCambiarArticuloModal">
                            <input type="hidden" id="ca_venta_id">
                            <input type="hidden" id="ca_detalle_id">
                            <input type="hidden" id="ca_nuevo_articulo_id">

                            <div class="mb-3">
                                <small class="text-muted fw-bold d-block">ARTÍCULO ACTUAL:</small>
                                <strong class="text-dark fs-6" id="ca_articulo_actual_nombre">---</strong>
                            </div>

                            <div class="mb-3 position-relative">
                                <label class="form-label text-muted fw-semibold">Seleccionar Nuevo Artículo (Stock del Vendedor)</label>
                                <input type="text" id="ca_input_buscar_articulo" class="form-control rounded-3" placeholder="Escribe el nombre o código del artículo..." autocomplete="off">
                                <div id="ca_lista_resultados" class="list-group position-absolute w-100 shadow-sm d-none mt-1" style="max-height: 200px; overflow-y: auto; z-index: 1070;"></div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label text-muted fw-semibold">Precio Unitario ($)</label>
                                    <input type="number" step="0.01" id="ca_nuevo_precio" class="form-control rounded-3" placeholder="0.00" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-muted fw-semibold">Stock Disponible</label>
                                    <input type="text" id="ca_stock_disp" class="form-control bg-light rounded-3" readonly value="0 pzas">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-muted fw-semibold">Motivo del Cambio / Observación</label>
                                <textarea id="ca_motivo" class="form-control rounded-3" rows="2" placeholder="Describe la causa del cambio de mercancía..."></textarea>
                            </div>

                            <button type="button" onclick="guardarCambioArticuloAccion()" class="btn btn-warning text-dark rounded-pill w-100 fw-bold shadow-sm">
                                <i class="bi bi-check-circle-fill me-1"></i> Aplicar Cambio e Incrementar/Descontar Stocks
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL HISTORIAL DE PAGOS / ABONOS -->
    @if($puedeVerAbonos)
        <div class="modal fade" id="modalHistorialPagos" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom-0 pb-0">
                        <h5 class="modal-title fw-bold text-dark d-flex align-items-center">
                            <i class="bi bi-clock-history text-info me-2 fs-4"></i> Historial de Abonos - Venta #<span id="lbl_historial_folio"></span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    
                    <div class="modal-body p-4">
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded-3 border">
                                    <small class="text-muted fw-bold d-block">CLIENTE</small>
                                    <strong class="text-dark d-block text-truncate" id="lbl_historial_cliente">---</strong>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded-3 border">
                                    <small class="text-muted fw-bold d-block">TOTAL VENTA</small>
                                    <strong class="text-primary fs-5" id="lbl_historial_total">$0.00</strong>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-danger bg-opacity-10 rounded-3 border border-danger">
                                    <small class="text-danger fw-bold d-block">SALDO RESTANTE</small>
                                    <strong class="text-danger fs-5" id="lbl_historial_saldo">$0.00</strong>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light small text-uppercase">
                                    <tr>
                                        <th class="ps-3">N° Pago</th>
                                        <th>Fecha / Hora</th>
                                        <th>Cobrador / Forma</th>
                                        <th>Concepto / Referencia</th>
                                        <th class="text-end pe-3">Monto Abonado</th>
                                        @if($esAdminUsuario)
                                            <th class="text-center">Eliminar</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody id="tbl_historial_body"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-3 px-4 fw-bold" data-bs-dismiss="modal">Cerrar Ventana</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL GESTIÓN DE ESTATUS -->
    @if($puedeGestionar)
        <div class="modal fade" id="modalCambiarEstatus" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom-0 pb-0">
                        <h5 class="modal-title fw-bold text-dark d-flex align-items-center">
                            <i class="bi bi-sliders text-primary me-2 fs-4"></i> Gestión de Estatus para Venta <span class="badge bg-primary ms-2" id="lbl_estatus_folio">#0000</span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <small class="text-muted fw-bold d-block">CLIENTE:</small>
                            <strong class="text-dark fs-6" id="lbl_estatus_cliente">---</strong>
                        </div>

                        <div class="row g-4">
                            <div class="col-md-5 border-end pe-md-4">
                                <h6 class="fw-bold text-muted small text-uppercase mb-3">
                                    <i class="bi bi-info-circle me-1"></i> Glosario de Acciones
                                </h6>
                                <ul class="list-unstyled small lh-base text-secondary m-0">
                                    @if($puedeEditarVenta)
                                        <li class="mb-3">
                                            <strong class="text-success d-block">Pagado:</strong> Se cancela la deuda por completo.
                                        </li>
                                        <li class="mb-3">
                                            <strong class="text-primary d-block">Devolución:</strong> Se regresan los artículos al inventario.
                                        </li>
                                        <li class="mb-3">
                                            <strong class="text-warning text-dark d-block">Recogido:</strong> Regresa producto a almacén y cliente a lista negra.
                                        </li>
                                        <li class="mb-3">
                                            <strong class="text-danger d-block">Fuga / Problema:</strong> La cuenta se suspende y el cliente va a lista negra.
                                        </li>
                                        <li class="mb-3">
                                            <strong class="text-warning text-dark d-block">Cambio de Artículo:</strong> Sustituye una pieza por otra del inventario del vendedor ajustando montos y stocks.
                                        </li>
                                    @endif
                                    @if($puedeEliminarVenta)
                                        <li class="mb-0">
                                            <strong class="text-dark d-block">Eliminar:</strong> Borra la venta físicamente y retorna stock.
                                        </li>
                                    @endif
                                </ul>
                            </div>

                            <div class="col-md-7 ps-md-4">
                                <h6 class="fw-bold text-muted small text-uppercase mb-3">
                                    <i class="bi bi-lightning me-1"></i> Seleccionar Nuevo Estado
                                </h6>

                                <div class="d-grid gap-2" id="contenedor_botones_estatus">
                                    @if($puedeEditarVenta)
                                        <button type="button" class="btn btn-outline-success text-start py-2 px-3 rounded-3 fw-semibold" onclick="confirmarCambioEstatus('Pagado', 'Marcar como Pagado', 'Se saldará la deuda por completo marcando el saldo restante en $0.00.')">
                                            <i class="bi bi-check-circle-fill text-success me-2"></i> Marcar como Pagado
                                        </button>

                                        <button type="button" class="btn btn-outline-primary text-start py-2 px-3 rounded-3 fw-semibold" onclick="confirmarCambioEstatus('Devolucion', 'Aplicar Devolución', 'Se cancelará el cobro y los artículos serán retornados al inventario activo.')">
                                            <i class="bi bi-arrow-counterclockwise text-primary me-2"></i> Aplicar Devolución
                                        </button>

                                        <button type="button" class="btn btn-outline-warning text-dark text-start py-2 px-3 rounded-3 fw-semibold" onclick="confirmarCambioEstatus('Recogido', 'Registrar Recogido', 'Se retornarán los artículos al almacén y el cliente cambiará a estatus Recogido (Lista Negra).')">
                                            <i class="bi bi-box-arrow-in-left text-warning me-2"></i> Registrar Recogido
                                        </button>

                                        <button type="button" class="btn btn-outline-danger text-start py-2 px-3 rounded-3 fw-semibold" onclick="confirmarCambioEstatus('Fuga', 'Reportar Fuga', 'La cuenta quedará suspendida y el cliente será enviado inmediatamente a la Lista Negra.')">
                                            <i class="bi bi-person-x-fill text-danger me-2"></i> Reportar Fuga
                                        </button>

                                        <button type="button" class="btn btn-outline-secondary text-start py-2 px-3 rounded-3 fw-semibold" onclick="confirmarCambioEstatus('Problema', 'Marcar con Problema', 'Se registrará la observación técnica en la venta para seguimiento directo.')">
                                            <i class="bi bi-exclamation-triangle-fill me-2"></i> Marcar con Problema
                                        </button>
                                    @endif

                                    @if($puedeEliminarVenta)
                                        <button type="button" class="btn btn-danger text-start py-2 px-3 rounded-3 fw-bold" onclick="confirmarCambioEstatus('Eliminar', 'Eliminar Venta Permanente', '⚠️ ¡Atención! Esta acción cancelará las mercancías y desvinculará los folios asociados.')">
                                            <i class="bi bi-trash-fill me-2"></i> Eliminar Venta Permanente
                                        </button>
                                    @endif

                                    @if($puedeEditarVenta)
                                        <button type="button" class="btn btn-outline-warning text-dark text-start py-2 px-3 rounded-3 fw-semibold" onclick="abrirSustitucionDesdeEstatus()">
                                            <i class="bi bi-arrow-repeat me-2"></i> Realizar Cambio de Artículo
                                        </button>

                                        <button type="button" class="btn btn-outline-info text-dark text-start py-2 px-3 rounded-3 fw-semibold" onclick="confirmarCambioEstatus('Pendiente', 'Reactivar Venta (Regresar a Pendiente)', 'Se volverá a activar el cobro y la cuenta regresará a estado Pendiente.')">
                                            <i class="bi bi-arrow-repeat text-info me-2"></i> Reactivar Venta (Regresar a Pendiente)
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <form id="form_procesar_estatus" method="POST" action="" class="d-none">
            @csrf
            <input type="hidden" name="nuevo_estatus" id="hidden_nuevo_estatus">
        </form>
    @endif

    <!-- JAVASCRIPT PRINCIPAL -->
    <script>
        window.ventaSeleccionadaActual = null;
        window.inventarioVendedorCargado = [];
        window.idVentaEstatusActiva = null;
        window.folioVentaEstatusActiva = null;

        const puedeEditarVentasJS = @json($puedeEditarVenta);

        // 0. Abrir modal de advertencia antes de editar venta Pendiente
        window.confirmarEdicionVenta = function(ventaId, folio) {
            const lbl = document.getElementById('lblVentaIdModal');
            const btn = document.getElementById('btnContinuarEdicion');

            if (lbl) lbl.innerText = '#' + folio;
            if (btn) btn.href = `{{ url('ventas') }}/${ventaId}/editar`;

            const modalEl = document.getElementById('modalAdvertenciaEdicion');
            if (modalEl) {
                const inst = bootstrap.Modal.getOrCreateInstance(modalEl);
                inst.show();
            }
        };

        // 1. Cargar detalles de artículos en el modal Desglose Técnico
        window.verDetallesVenta = function(ventaId) {
            window.ventaSeleccionadaActual = ventaId;
            
            fetch(`{{ url('ventas') }}/${ventaId}/detalles-ajax`)
                .then(res => {
                    if (!res.ok) throw new Error('Error al consultar detalles');
                    return res.json();
                })
                .then(data => {
                    document.getElementById('lbl_modal_folio').innerText = data.folio;
                    const tbody = document.getElementById('tbl_desglose_body');
                    tbody.innerHTML = '';

                    data.detalles.forEach(d => {
                        const nombreArt = d.nombre_articulo || (d.articulo ? d.articulo.nombre : 'Artículo');
                        const nSerie = d.numero_serie || 'S/N';
                        const subtotal = (parseFloat(d.precio_unitario) - parseFloat(d.descuento || 0)) * parseInt(d.cantidad);

                        const btnEditarSerie = puedeEditarVentasJS
                            ? `<button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-2 py-0" onclick="window.activarEdicionSerie('${d.id}', '${nSerie}')">
                                   <i class="bi bi-pencil-square"></i> Cambiar
                               </button>`
                            : '';

                        const colCambio = puedeEditarVentasJS
                            ? `<td class="text-center">
                                   <button type="button" class="btn btn-sm btn-outline-warning text-dark rounded-3 px-2 py-1" onclick="window.abrirModalCambioArticulo('${ventaId}', '${d.id}', '${nombreArt.replace(/'/g, "\\'")}', '${d.precio_unitario}')">
                                       <i class="bi bi-arrow-repeat me-1"></i> Sustituir
                                   </button>
                               </td>`
                            : '';

                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td class="fw-bold text-muted">#${data.folio}</td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1">${d.cantidad} pza</span></td>
                            <td class="fw-bold text-dark">${nombreArt}</td>
                            <td class="text-center" id="td_serie_${d.id}">
                                <span class="badge bg-light text-dark border px-2 py-1 me-1">${nSerie}</span>
                                ${btnEditarSerie}
                            </td>
                            <td class="text-end">$${parseFloat(d.precio_unitario).toFixed(2)}</td>
                            <td class="text-end fw-bold">$${subtotal.toFixed(2)}</td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm border rounded-3 overflow-hidden" role="group">
                                    <a href="{{ url('ventas') }}/${ventaId}/pdf-boleta-pc/${d.id}" target="_blank" class="btn btn-light border-end">
                                        <i class="bi bi-display text-primary"></i> PC
                                    </a>
                                    <a href="{{ url('ventas') }}/${ventaId}/pdf-boleta-movil/${d.id}" target="_blank" class="btn btn-light">
                                        <i class="bi bi-phone text-success"></i> Móvil
                                    </a>
                                </div>
                            </td>
                            ${colCambio}
                        `;
                        tbody.appendChild(tr);
                    });

                    const modal = new bootstrap.Modal(document.getElementById('modalDesgloseTecnico'));
                    modal.show();
                })
                .catch(err => {
                    console.error('Error:', err);
                    alert('❌ No se pudieron cargar los detalles de esta venta.');
                });
        };

        // 2. Abrir Modal de Cambio de Artículo
        window.abrirModalCambioArticulo = function(ventaId, detalleId, nombreArticuloActual, precioActual) {
            if (!puedeEditarVentasJS) return;

            document.getElementById('ca_venta_id').value = ventaId;
            document.getElementById('ca_detalle_id').value = detalleId;
            document.getElementById('ca_articulo_actual_nombre').innerText = nombreArticuloActual;
            document.getElementById('ca_nuevo_precio').value = parseFloat(precioActual).toFixed(2);
            document.getElementById('ca_input_buscar_articulo').value = '';
            document.getElementById('ca_nuevo_articulo_id').value = '';
            document.getElementById('ca_stock_disp').value = '0 pzas';
            document.getElementById('ca_motivo').value = '';
            document.getElementById('ca_lista_resultados').classList.add('d-none');

            const modalDesgloseEl = document.getElementById('modalDesgloseTecnico');
            if (modalDesgloseEl) {
                const modalDesglose = bootstrap.Modal.getInstance(modalDesgloseEl);
                if (modalDesglose) modalDesglose.hide();
            }

            fetch(`{{ url('ventas') }}/${ventaId}/inventario-vendedor`)
                .then(res => {
                    if (!res.ok) throw new Error(`El servidor respondió con estatus ${res.status}`);
                    return res.json();
                })
                .then(data => {
                    if (data.status === 'success') {
                        window.inventarioVendedorCargado = data.articulos;
                        const modal = new bootstrap.Modal(document.getElementById('modalCambiarArticuloModal'));
                        modal.show();
                    } else {
                        alert('❌ Error: ' + (data.message || 'No se pudo consultar el inventario.'));
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('❌ Ocurrió un error al cargar el inventario del vendedor: ' + err.message);
                });
        };

        // 3. Abrir sustitución desde modal de estatus
        window.abrirSustitucionDesdeEstatus = function() {
            const modalEstatusEl = document.getElementById('modalCambiarEstatus');
            const modalEstatus = bootstrap.Modal.getInstance(modalEstatusEl);
            if (modalEstatus) modalEstatus.hide();

            if (window.idVentaEstatusActiva) {
                window.verDetallesVenta(window.idVentaEstatusActiva);
            } else {
                alert('❌ Ocurrió un detalle al identificar la venta activa.');
            }
        };

        // 4. Guardar cambio de artículo vía AJAX
        window.guardarCambioArticuloAccion = function() {
            const ventaId = document.getElementById('ca_venta_id').value;
            const detalleId = document.getElementById('ca_detalle_id').value;
            const nuevoArticuloId = document.getElementById('ca_nuevo_articulo_id').value;
            const nuevoPrecio = document.getElementById('ca_nuevo_precio').value;
            const motivo = document.getElementById('ca_motivo').value;

            if (!nuevoArticuloId) {
                alert('⚠️ Selecciona un nuevo artículo de la lista desplegable.');
                return;
            }
            if (!nuevoPrecio || parseFloat(nuevoPrecio) < 0) {
                alert('⚠️ Ingresa un precio unitario válido.');
                return;
            }

            fetch(`{{ url('ventas') }}/${ventaId}/cambiar-articulo`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    detalle_id: detalleId,
                    nuevo_articulo_id: nuevoArticuloId,
                    nuevo_precio: nuevoPrecio,
                    motivo: motivo
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    alert('✅ ' + data.message);
                    location.reload();
                } else {
                    alert('❌ Error: ' + data.message);
                }
            })
            .catch(err => {
                console.error(err);
                alert('❌ Ocurrió un error al procesar el cambio de artículo.');
            });
        };

        // 5. Historial de Abonos con opción de Eliminar (Admin)
        window.ventaHistorialActualId = null;
        const esAdminHistorialJS = @json($esAdminUsuario);

        window.verHistorialPagos = function(ventaId, abrirModal = true) {
            window.ventaHistorialActualId = ventaId;
            const tbody = document.getElementById('tbl_historial_body');
            if (!tbody) return;
            const colSpan = esAdminHistorialJS ? 6 : 5;
            tbody.innerHTML = `<tr><td colspan="${colSpan}" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span> Cargando historial...</td></tr>`;

            fetch(`{{ url('ventas') }}/${ventaId}/historial-ajax`)
                .then(res => res.json())
                .then(data => {
                    document.getElementById('lbl_historial_folio').innerText = data.folio;
                    document.getElementById('lbl_historial_cliente').innerText = data.cliente;
                    document.getElementById('lbl_historial_total').innerText = `$${parseFloat(data.total).toFixed(2)}`;
                    document.getElementById('lbl_historial_saldo').innerText = `$${parseFloat(data.saldo_restante).toFixed(2)}`;

                    tbody.innerHTML = '';

                    if (!data.abonos || data.abonos.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="${colSpan}" class="text-center py-4 text-muted"><i class="bi bi-inbox me-1"></i> No se han registrado abonos para esta venta.</td></tr>`;
                    } else {
                        data.abonos.forEach((a, index) => {
                            const npago    = a.a_npago !== undefined ? a.a_npago : (index + 1);
                            const monto    = parseFloat(a.a_pago !== undefined ? a.a_pago : (a.monto || a.pago || 0));
                            const fechaRaw = a.a_fecha || a.created_at || '';
                            const fecha    = fechaRaw ? new Date(fechaRaw.replace(' ', 'T')).toLocaleString('es-MX', { dateStyle: 'short', timeStyle: 'short' }) : '---';
                            const cobrador = (a.nombre_cobrador || 'Sistema').toUpperCase();
                            const forma    = a.a_tipopago || 'Efectivo';

                            const colEliminar = esAdminHistorialJS
                                ? `<td class="text-center">
                                       <button type="button" class="btn btn-sm btn-outline-danger rounded-3 px-2 py-1" title="Eliminar este abono"
                                               onclick="window.eliminarAbonoDesdeHistorial('${a.id}', ${monto}, ${npago})">
                                           <i class="bi bi-trash-fill"></i>
                                       </button>
                                   </td>`
                                : '';

                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td class="ps-3"><span class="badge bg-secondary bg-opacity-10 text-dark border px-2 py-1">Pago #${npago}</span></td>
                                <td><small class="text-muted fw-semibold">${fecha}</small></td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary fw-bold">${cobrador}</span>
                                    <small class="d-block text-muted">${forma}</small>
                                </td>
                                <td><span class="small text-dark">${a.observaciones || a.a_tipo || 'Abono realizado'}</span></td>
                                <td class="text-end pe-3 fw-bold text-success">+$${monto.toFixed(2)}</td>
                                ${colEliminar}
                            `;
                            tbody.appendChild(tr);
                        });
                    }

                    if (abrirModal) {
                        const modalEl = document.getElementById('modalHistorialPagos');
                        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                        modal.show();
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('❌ No se pudo cargar el historial de pagos de esta venta.');
                });
        };

        window.eliminarAbonoDesdeHistorial = function(abonoId, monto, npago) {
            if (!confirm(`¿Seguro que deseas eliminar el Pago #${npago} por $${monto.toFixed(2)}?\n\nEl monto se devolverá automáticamente al saldo restante de la venta.`)) {
                return;
            }

            fetch(`{{ url('abonos') }}/${abonoId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('✅ ' + data.message);
                    if (window.ventaHistorialActualId) {
                        window.verHistorialPagos(window.ventaHistorialActualId, false);
                    }
                } else {
                    alert('❌ ' + (data.message || 'No se pudo eliminar el abono.'));
                }
            })
            .catch(err => {
                console.error(err);
                alert('❌ Ocurrió un error al intentar eliminar el abono.');
            });
        };

        // 6. Editar número de serie inline
        window.activarEdicionSerie = function(detalleId, serieActual) {
            if (!puedeEditarVentasJS) return;
            const td = document.getElementById(`td_serie_${detalleId}`);
            td.innerHTML = `
                <div class="input-group input-group-sm">
                    <input type="text" id="input_serie_${detalleId}" class="form-control" placeholder="Escriba N/S..." value="${serieActual === 'S/N' ? '' : serieActual}">
                    <button type="button" class="btn btn-primary" onclick="window.guardarNuevoSerie('${detalleId}')">
                        <i class="bi bi-check-lg"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" onclick="window.verDetallesVenta(window.ventaSeleccionadaActual)">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            `;
        };

        window.guardarNuevoSerie = function(detalleId) {
            const nuevoSerie = document.getElementById(`input_serie_${detalleId}`).value;
            const url = `{{ url('ventas/detalles') }}/${detalleId}/update-serie`;

            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ numero_serie: nuevoSerie })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    const td = document.getElementById(`td_serie_${detalleId}`);
                    td.innerHTML = `
                        <span class="badge bg-light text-dark border px-2 py-1 me-1">${data.numero_serie}</span>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-2 py-0" onclick="window.activarEdicionSerie('${detalleId}', '${data.numero_serie}')">
                            <i class="bi bi-pencil-square"></i> Cambiar
                        </button>
                    `;
                } else {
                    alert('❌ No se pudo actualizar el número de serie.');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                alert('❌ Ocurrió un error al intentar guardar el número de serie.');
            });
        };

        // 7. Modal de Cambio de Estatus
        window.abrirModalCambioEstatus = function(ventaId, folioActual, estatusActual, clienteNombre) {
            window.idVentaEstatusActiva = ventaId;
            window.folioVentaEstatusActiva = folioActual;

            document.getElementById('lbl_estatus_folio').innerText = '#' + folioActual;
            document.getElementById('lbl_estatus_cliente').innerText = clienteNombre || 'Sin Cliente Asignado';

            const modal = new bootstrap.Modal(document.getElementById('modalCambiarEstatus'));
            modal.show();
        };

        window.confirmarCambioEstatus = function(estatusClave, tituloAccion, explicacion) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: `¿${tituloAccion}?`,
                    text: explicacion,
                    icon: (estatusClave === 'Eliminar' || estatusClave === 'Fuga') ? 'warning' : 'question',
                    showCancelButton: true,
                    confirmButtonColor: estatusClave === 'Eliminar' ? '#d33' : '#3085d6',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, aplicar cambio',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.ejecutarEnvioEstatus(estatusClave);
                    }
                });
            } else {
                if (confirm(`¿${tituloAccion}?\n\n${explicacion}`)) {
                    window.ejecutarEnvioEstatus(estatusClave);
                }
            }
        };

        window.ejecutarEnvioEstatus = function(nuevoEstatus) {
            const form = document.getElementById('form_procesar_estatus');
            const hiddenInput = document.getElementById('hidden_nuevo_estatus');

            if (form && hiddenInput && window.idVentaEstatusActiva) {
                form.action = `{{ url('ventas') }}/${window.idVentaEstatusActiva}/cambiar-estatus`;
                hiddenInput.value = nuevoEstatus;
                form.submit();
            } else {
                alert('❌ Error al identificar la venta activa.');
            }
        };

        // 8. Event Listener Autocomplete
        document.addEventListener('DOMContentLoaded', function() {
            const inputBuscar = document.getElementById('ca_input_buscar_articulo');
            if (inputBuscar) {
                inputBuscar.addEventListener('input', function() {
                    const query = this.value.trim().toLowerCase();
                    const lista = document.getElementById('ca_lista_resultados');
                    lista.innerHTML = '';

                    if (query.length < 1) {
                        lista.classList.add('d-none');
                        return;
                    }

                    const filtrados = (window.inventarioVendedorCargado || []).filter(item => 
                        item.nombre.toLowerCase().includes(query) || item.codigo.toString().toLowerCase().includes(query)
                    );

                    if (filtrados.length === 0) {
                        lista.innerHTML = '<div class="list-group-item disabled small text-muted">Sin stock disponible para este vendedor</div>';
                    } else {
                        filtrados.forEach(item => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'list-group-item list-group-item-action py-2';
                            btn.innerHTML = `<div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong class="d-block text-dark small">${item.nombre}</strong>
                                    <small class="text-muted">Código: ${item.codigo}</small>
                                </div>
                                <span class="badge bg-success rounded-pill">${item.stock} pzas</span>
                            </div>`;
                            
                            btn.onclick = function() {
                                document.getElementById('ca_input_buscar_articulo').value = item.nombre;
                                document.getElementById('ca_nuevo_articulo_id').value = item.id;
                                document.getElementById('ca_nuevo_precio').value = parseFloat(item.precio).toFixed(2);
                                document.getElementById('ca_stock_disp').value = `${item.stock} pzas`;
                                lista.classList.add('d-none');
                            };
                            lista.appendChild(btn);
                        });
                    }
                    lista.classList.remove('d-none');
                });
            }
        });
    </script>
</div>
@endsection