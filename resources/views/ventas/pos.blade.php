@extends('layouts.app')

@section('title', isset($ventaEditar) ? 'Editar Venta #' . $ventaEditar->folio . ' - Muebles Espinosa' : 'Punto de Venta - Muebles Espinosa')

@section('content')
@php
    $esAdminPOS          = auth()->user()->isAdmin();
    $puedeCambiarFecha   = $esAdminPOS;
    $puedeDescontarPOS   = auth()->user()->tienePermiso('pos.discount');
    $puedeCrearCliente   = auth()->user()->tienePermiso('clientes.create');
    $puedeEliminarVenta  = auth()->user()->tienePermiso('ventas.delete');
    $esEdicion           = isset($ventaEditar);

    // Valores iniciales (Venta nueva vs Edición)
    $vendedorNombreInit  = $esEdicion ? ($ventaEditar->vendedor->username ?? $usuarioLogueado->username) : $usuarioLogueado->username;
    $tipoVentaInit       = $esEdicion ? $ventaEditar->tipo_venta : 'Credito';
    $tipoVentaLabelInit  = $tipoVentaInit === 'Contado' ? '💵 Contado' : '📝 Crédito';
    $fechaVentaInit      = $esEdicion ? \Carbon\Carbon::parse($ventaEditar->fecha_venta)->format('Y-m-d') : date('Y-m-d');
    $fechaVentaLabelInit = \Carbon\Carbon::parse($fechaVentaInit)->format('d/m/Y');
    $formaPagoInit       = $esEdicion ? ($ventaEditar->forma_pago ?? 'Efectivo') : 'Efectivo';
    $formaPagoLabelInit  = $formaPagoInit === 'Transferencia' ? '🏦 Transferencia' : '💳 Efectivo';
    $anticipoInit        = $esEdicion ? floatval($ventaEditar->anticipo ?? 0) : 0;
    $clienteIdInit       = $esEdicion ? $ventaEditar->cliente_id : '';
    $clienteNombreInit   = $esEdicion ? ($ventaEditar->cliente->nombre ?? 'Seleccionar...') : '';
    $cobradorIdInit      = $esEdicion ? ($ventaEditar->cobrador_id ?? '') : '';
    $cobradorNombreInit  = $esEdicion ? ($ventaEditar->cobrador->username ?? '') : '';
    $frecuenciaInit      = $esEdicion ? ($ventaEditar->frecuencia_nombre ?? 'Semanal') : 'Semanal';
    $numPagosInit        = $esEdicion ? ($ventaEditar->num_pagos ?? 1) : 1;
    $primerPagoInit      = ($esEdicion && $ventaEditar->fecha_primer_pago) ? \Carbon\Carbon::parse($ventaEditar->fecha_primer_pago)->format('Y-m-d') : date('Y-m-d', strtotime('+7 days'));
    $primerPagoLabelInit = \Carbon\Carbon::parse($primerPagoInit)->format('d/m/Y');
    $diaSemanaInit       = $esEdicion ? ($ventaEditar->dia_semana ?? 'Sábado') : 'Sábado';
@endphp

<div class="container-fluid px-0" style="max-width: 1200px;">

    @if($esEdicion)
        <div class="alert alert-warning border-warning rounded-4 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <i class="bi bi-pencil-square me-1"></i>
                <strong>Modo Edición Activo (Venta #{{ $ventaEditar->folio }}):</strong> Puedes modificar cliente, artículos o plan de pagos.
                @if(($abonosPrevios ?? 0) > 0)
                    <span class="badge bg-success ms-2">Abonos previos cobrados: ${{ number_format($abonosPrevios, 2) }}</span>
                @endif
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <!-- Selector de política de precios en edición -->
                <div class="input-group input-group-sm bg-white rounded-pill overflow-hidden border border-warning shadow-sm" style="width: auto;">
                    <span class="input-group-text bg-white border-0 fw-bold text-dark">
                        <i class="bi bi-tag-fill text-warning me-1"></i> Precios:
                    </span>
                    <select id="select_politica_precios" class="form-select form-select-sm border-0 fw-bold text-primary pe-4" onchange="recalcularPreciosTabla()">
                        <option value="conservar" selected>🔒 Conservar precios de esta venta</option>
                        <option value="actualizar">📈 Aplicar aumento (Precios actuales)</option>
                    </select>
                </div>

                <a href="{{ route('ventas.index', ['filtro' => 'Pendiente']) }}" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Volver sin guardar
                </a>
            </div>
        </div>
    @endif
    
    <form id="form_venta" action="{{ $esEdicion ? route('ventas.update', $ventaEditar->id) : route('ventas.store') }}" method="POST">
        @csrf
        @if($esEdicion)
            @method('PUT')
        @endif

        <!-- CABECERA PRINCIPAL POS -->
        <div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-4">
            
            <!-- TITULO Y ACCIONES -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div class="d-flex align-items-center gap-2">
                    @if($esEdicion)
                        <h4 class="fw-bold text-dark m-0"><i class="bi bi-pencil-square text-warning me-2"></i>Editando Venta</h4>
                        <span class="badge bg-warning text-dark fs-6 px-3 py-2 rounded-pill">Folio #{{ $nuevoFolio }}</span>
                    @else
                        <h4 class="fw-bold text-dark m-0"><i class="bi bi-cart3 text-primary me-2"></i>Módulo Punto de Venta</h4>
                        <span class="badge bg-primary fs-6 px-3 py-2 rounded-pill">Folio #{{ $nuevoFolio }}</span>
                    @endif
                </div>
                <div class="d-flex gap-2">
                    @if($esEdicion)
                        @if($puedeEliminarVenta)
                            <button type="button" class="btn btn-outline-danger rounded-pill px-3 fw-semibold" onclick="cancelarYEliminarVentaEdicion()">
                                <i class="bi bi-trash3 me-1"></i> Cancelar y Eliminar Venta
                            </button>
                        @endif
                        <button type="button" id="btn_finalizar" class="btn btn-warning text-dark rounded-pill px-4 fw-bold shadow-sm" onclick="prepararResumenVenta()">
                            <i class="bi bi-check2-circle me-1"></i> Guardar Cambios
                        </button>
                    @else
                        <button type="button" class="btn btn-outline-danger rounded-pill px-3 fw-semibold" onclick="resetearVenta()">
                            <i class="bi bi-x-circle me-1"></i> Cancelar Venta
                        </button>
                        <button type="button" id="btn_finalizar" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm" onclick="prepararResumenVenta()">
                            <i class="bi bi-check2-circle me-1"></i> Finalizar Venta Crédito
                        </button>
                    @endif
                </div>
            </div>

            <!-- GRILLA DE PARÁMETROS CONFIGURABLES (UNIFORME EN PC Y MÓVIL) -->
            <div class="row g-2 g-md-3">
                
                <!-- 1. VENDEDOR -->
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="p-2 px-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-center {{ $esAdminPOS ? 'hover-card' : '' }}" {{ $esAdminPOS ? 'data-bs-toggle=modal data-bs-target=#modalVendedor' : '' }}>
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">
                            Vendedor {!! $esAdminPOS ? '<i class="bi bi-pencil-fill text-primary ms-1"></i>' : '' !!}
                        </small>
                        <input type="hidden" id="input_vendedor_id" name="vendedor_id" value="{{ $vendedorIdEfectivo }}">
                        <span class="fw-bold text-dark d-block text-truncate mt-1 small" id="lbl_vendedor_nombre">
                            <i class="bi bi-person-badge-fill text-primary me-1"></i> {{ $vendedorNombreInit }}
                        </span>
                    </div>
                </div>

                <!-- 2. TIPO VENTA -->
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="p-2 px-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-center hover-card" data-bs-toggle="modal" data-bs-target="#modalTipoVenta">
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">
                            Tipo Venta <i class="bi bi-pencil-fill text-primary ms-1"></i>
                        </small>
                        <input type="hidden" id="tipo_venta" name="tipo_venta" value="{{ $tipoVentaInit }}">
                        <span class="fw-bold text-primary d-block text-truncate mt-1 small" id="lbl_tipo_venta">{{ $tipoVentaLabelInit }}</span>
                    </div>
                </div>

                <!-- 3. FECHA VENTA -->
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="p-2 px-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-center {{ $puedeCambiarFecha ? 'hover-card' : '' }}" {{ $puedeCambiarFecha ? 'data-bs-toggle=modal data-bs-target=#modalFechaVenta' : '' }}>
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">
                            Fecha Venta {!! $puedeCambiarFecha ? '<i class="bi bi-pencil-fill text-primary ms-1"></i>' : '<i class="bi bi-lock-fill text-secondary ms-1"></i>' !!}
                        </small>
                        <input type="hidden" id="input_fecha_venta" name="fecha_venta" value="{{ $fechaVentaInit }}">
                        <span class="fw-semibold text-dark d-block text-nowrap mt-1 small" id="lbl_fecha_venta">
                            <i class="bi bi-calendar-event me-1"></i> {{ $fechaVentaLabelInit }}
                        </span>
                    </div>
                </div>

                <!-- 4. FORMA PAGO -->
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="p-2 px-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-center hover-card" data-bs-toggle="modal" data-bs-target="#modalFormaPago">
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">
                            Forma Pago <i class="bi bi-pencil-fill text-primary ms-1"></i>
                        </small>
                        <input type="hidden" id="input_forma_pago" name="forma_pago" value="{{ $formaPagoInit }}">
                        <span class="fw-semibold text-dark d-block text-truncate mt-1 small" id="lbl_forma_pago">{{ $formaPagoLabelInit }}</span>
                    </div>
                </div>

                <!-- 5. ANTICIPO -->
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="p-2 px-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-center hover-card" data-bs-toggle="modal" data-bs-target="#modalAnticipo">
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">
                            Anticipo <i class="bi bi-pencil-fill text-success ms-1"></i>
                        </small>
                        <input type="hidden" id="anticipo" name="anticipo" value="{{ $anticipoInit }}">
                        @if($esAdminPOS)
                            <input type="hidden" id="input_fecha_anticipo" name="fecha_anticipo" value="{{ $fechaVentaInit }}">
                        @endif
                        <span class="fw-bold text-success d-block text-nowrap mt-1 small" id="lbl_anticipo">${{ $anticipoInit > 0 ? number_format($anticipoInit, 2) : '0.00' }}</span>
                        @if($esAdminPOS)
                            <small class="text-muted extra-small text-nowrap" id="lbl_fecha_anticipo" style="{{ $anticipoInit > 0 ? '' : 'display:none;' }}"></small>
                        @endif
                    </div>
                </div>

                <!-- 6. CLIENTE -->
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="p-2 px-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-center hover-card" data-bs-toggle="modal" data-bs-target="#modalBuscarCliente">
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">Cliente (*)</small>
                        <input type="hidden" id="input_cliente_id" name="cliente_id" value="{{ $clienteIdInit }}" required>
                        <span class="fw-bold {{ $clienteIdInit ? 'text-dark' : 'text-danger' }} d-block text-truncate mt-1 small" id="lbl_cliente_nombre">
                            @if($clienteIdInit)
                                <i class="bi bi-person-check-fill text-success me-1"></i> {{ $clienteNombreInit }}
                            @else
                                <i class="bi bi-person-plus-fill me-1"></i> Seleccionar...
                            @endif
                        </span>
                    </div>
                </div>

                <!-- 7. CATÁLOGO -->
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="p-2 px-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-center hover-card" data-bs-toggle="modal" data-bs-target="#modalCatalogo">
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">Catálogo</small>
                        <span class="fw-bold text-primary d-block text-truncate mt-1 small">
                            <i class="bi bi-box-seam-fill me-1"></i> Productos (<span id="lbl_cant_articulos">{{ count($articulosEnStock) }}</span>)
                        </span>
                    </div>
                </div>

                <!-- 8. COBRADOR -->
                <div class="col-6 col-md-4 col-lg-2 campo-credito">
                    <div class="p-2 px-3 border rounded-3 bg-light border-warning h-100 d-flex flex-column justify-content-center hover-card" data-bs-toggle="modal" data-bs-target="#modalBuscarCobrador">
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">Cobrador Asignado</small>
                        <input type="hidden" id="input_cobrador_id" name="cobrador_id" value="{{ $cobradorIdInit }}">
                        <span class="fw-bold {{ $cobradorIdInit ? 'text-dark' : 'text-danger' }} d-block text-truncate mt-1 small" id="lbl_cobrador_nombre">
                            @if($cobradorIdInit)
                                <i class="bi bi-check-circle-fill text-success me-1"></i> {{ $cobradorNombreInit }}
                            @else
                                <i class="bi bi-truck me-1"></i> Seleccionar...
                            @endif
                        </span>
                    </div>
                </div>

                <!-- 9. FRECUENCIA -->
                <div class="col-6 col-md-4 col-lg-2 campo-credito">
                    <div class="p-2 px-3 border rounded-3 bg-warning bg-opacity-10 border-warning h-100 d-flex flex-column justify-content-center hover-card" data-bs-toggle="modal" data-bs-target="#modalFrecuencia">
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">Frecuencia</small>
                        <input type="hidden" id="frecuencia_nombre" name="frecuencia_nombre" value="{{ $frecuenciaInit }}">
                        <span class="fw-bold text-dark d-block text-truncate mt-1 small" id="lbl_frecuencia">{{ $frecuenciaInit }}</span>
                    </div>
                </div>

                <!-- 10. PAGOS -->
                <div class="col-6 col-md-4 col-lg-2 campo-credito">
                    <div class="p-2 px-3 border rounded-3 bg-warning bg-opacity-10 border-warning h-100 d-flex flex-column justify-content-center hover-card" data-bs-toggle="modal" data-bs-target="#modalPagos">
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">Pagos (Meses)</small>
                        <input type="hidden" id="num_pagos" name="num_pagos" value="{{ $numPagosInit }}">
                        <span class="fw-bold text-dark d-block text-nowrap mt-1 small" id="lbl_num_pagos">{{ $numPagosInit }}</span>
                    </div>
                </div>

                <!-- 11. 1ER PAGO -->
                <div class="col-6 col-md-4 col-lg-2 campo-credito">
                    <div class="p-2 px-3 border rounded-3 bg-warning bg-opacity-10 border-warning h-100 d-flex flex-column justify-content-center hover-card" data-bs-toggle="modal" data-bs-target="#modalPrimerPago">
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">1er Pago</small>
                        <input type="hidden" id="input_fecha_primer_pago" name="fecha_primer_pago" value="{{ $primerPagoInit }}">
                        <span class="fw-bold text-dark d-block text-nowrap mt-1 small" id="lbl_fecha_primer_pago">
                            <i class="bi bi-calendar-check me-1"></i> {{ $primerPagoLabelInit }}
                        </span>
                    </div>
                </div>

                <!-- 12. DÍA DE COBRO -->
                <div class="col-6 col-md-4 col-lg-2 campo-credito">
                    <div class="p-2 px-3 border rounded-3 bg-warning bg-opacity-10 border-warning h-100 d-flex flex-column justify-content-center hover-card" data-bs-toggle="modal" data-bs-target="#modalDiaCobro">
                        <small class="text-muted fw-bold d-block extra-small text-nowrap">Día de Cobro</small>
                        <input type="hidden" id="input_dia_semana" name="dia_semana" value="{{ $diaSemanaInit }}">
                        <span class="fw-bold text-dark d-block text-nowrap mt-1 small" id="lbl_dia_semana">{{ $diaSemanaInit }}</span>
                    </div>
                </div>

            </div>
        </div>

        <!-- ESCANEO RÁPIDO DE CÓDIGO DE BARRAS -->
        <div class="card border-0 shadow-sm rounded-4 bg-white p-3 mb-4">
            <div class="row align-items-center">
                <div class="col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-primary border-primary text-white"><i class="bi bi-barcode"></i></span>
                        <input type="text" id="scanner_input" class="form-control border-primary" placeholder="Escaneo de código de barras..." autofocus onkeypress="manejarScanner(event)">
                    </div>
                </div>
                <div class="col-md-5 text-end text-muted extra-small mt-2 mt-md-0">
                    <i class="bi bi-info-circle me-1"></i> Presione un punto <code>.</code> al final del código para registrar rápido.
                </div>
            </div>
        </div>

        <!-- TABLA DE PRODUCTOS EN EL CARRITO -->
        <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden mb-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tabla_venta">
                    <thead class="table-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4 text-center" style="width: 70px;">Acción</th>
                            <th class="text-center" style="width: 120px;">Cantidad</th>
                            <th>Descripción del Artículo</th>
                            <th style="width: 180px;">Número de Serie</th>
                            <th class="text-end" style="width: 130px;">Descuento</th>
                            <th class="text-end" style="width: 140px;">Precio U.</th>
                            <th class="text-end pe-4" style="width: 150px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody id="body_articulos">
                        <!-- Carga dinámica -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RESUMEN FINAL DE TOTALES -->
        <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
            <div class="row justify-content-end align-items-center g-3">
                @if($esEdicion && ($abonosPrevios ?? 0) > 0)
                    <div class="col-md-3 text-end">
                        <small class="text-muted fw-bold d-block">ABONOS COBRADOS</small>
                        <h5 class="fw-bold text-success m-0">${{ number_format($abonosPrevios, 2) }}</h5>
                    </div>
                @endif
                <div class="col-md-3 text-end">
                    <small class="text-muted fw-bold d-block">SUBTOTAL / RESTANTE</small>
                    <h5 class="fw-bold text-dark m-0" id="txt_subtotal">$0.00</h5>
                    <input type="hidden" id="input_subtotal" name="subtotal" value="0">
                </div>
                <div class="col-md-3 text-end">
                    <small class="text-muted fw-bold d-block">TOTAL VENTA</small>
                    <h3 class="fw-bold text-primary m-0" id="txt_total">$0.00</h3>
                    <input type="hidden" id="input_total" name="total" value="0">
                </div>
                <div class="col-md-3 text-end campo-credito">
                    <small class="text-muted fw-bold d-block text-warning">MENSUALIDAD</small>
                    <h4 class="fw-bold text-warning m-0" id="txt_cuota">$0.00</h4>
                    <input type="hidden" id="input_cuota" name="cuota_pago" value="0">
                </div>
            </div>
        </div>

    </form>

    @if($esEdicion && $puedeEliminarVenta)
        <form id="form_cancelar_eliminar_venta" action="{{ route('ventas.cambiar_estatus', $ventaEditar->id) }}" method="POST" class="d-none">
            @csrf
            <input type="hidden" name="nuevo_estatus" value="Eliminar">
            <input type="hidden" name="redirect_to" value="{{ route('ventas.index', ['filtro' => 'Eliminar']) }}">
        </form>
    @endif
</div>

<!-- ================= MODALES FLOTANTES DE CONFIGURACIÓN ================= -->

<!-- MODAL VENDEDOR -->
<div class="modal fade" id="modalVendedor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-person-badge text-primary me-2"></i>Seleccionar Vendedor</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3">
                @if($esAdminPOS)
                    <div class="list-group list-group-flush">
                        @foreach($vendedores as $v)
                            <button type="button" class="list-group-item list-group-item-action border-0 rounded-3 py-2 mb-1" onclick="setVendedor('{{ $v->id }}', '{{ addslashes($v->username) }}')">
                                👤 {{ $v->username }}
                            </button>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted small m-0">Vendedor asignado: <strong>{{ $vendedorNombreInit }}</strong></p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- MODAL TIPO VENTA -->
<div class="modal fade" id="modalTipoVenta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-cart-check me-2 text-primary"></i>Tipo de Venta</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3 d-grid gap-2">
                <button type="button" class="btn btn-outline-primary fw-bold text-start py-2" onclick="setTipoVenta('Credito', '📝 Crédito')">📝 Venta a Crédito</button>
                <button type="button" class="btn btn-outline-success fw-bold text-start py-2" onclick="setTipoVenta('Contado', '💵 Contado')">💵 Venta de Contado</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL FECHA VENTA -->
@if($puedeCambiarFecha)
<div class="modal fade" id="modalFechaVenta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-calendar-event me-2 text-primary"></i>Fecha de Venta</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3">
                <input type="date" id="temp_fecha_venta" class="form-control rounded-3" value="{{ $fechaVentaInit }}">
                <button type="button" class="btn btn-primary btn-sm rounded-pill w-100 fw-bold mt-3" onclick="setFechaVenta()">Guardar Fecha</button>
            </div>
        </div>
    </div>
</div>
@endif

<!-- MODAL FORMA PAGO -->
<div class="modal fade" id="modalFormaPago" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-credit-card me-2 text-primary"></i>Forma de Pago</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3 d-grid gap-2">
                <button type="button" class="btn btn-outline-dark fw-bold text-start py-2" onclick="setFormaPago('Efectivo', '💳 Efectivo')">💳 Efectivo</button>
                <button type="button" class="btn btn-outline-dark fw-bold text-start py-2" onclick="setFormaPago('Transferencia', '🏦 Transferencia')">🏦 Transferencia</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL ANTICIPO -->
<div class="modal fade" id="modalAnticipo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-cash me-2 text-success"></i>Monto de Anticipo</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3">
                <label class="form-label small fw-bold text-muted">Enganche ($)</label>
                <input type="number" step="0.01" id="temp_anticipo" class="form-control rounded-3 fw-bold text-success" value="{{ $anticipoInit }}" min="0">

                @if($esAdminPOS)
                    <div class="mt-3" id="box_fecha_anticipo">
                        <label class="form-label small fw-bold text-muted">
                            <i class="bi bi-calendar-event text-primary me-1"></i> Fecha del Enganche / 1er Abono
                        </label>
                        <input type="date" id="temp_fecha_anticipo" class="form-control rounded-3" value="{{ $fechaVentaInit }}">
                    </div>
                @endif

                <button type="button" class="btn btn-success btn-sm rounded-pill w-100 fw-bold mt-3" onclick="setAnticipo()">Aplicar Anticipo</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL CLIENTE ÚNICO CON REGISTRO EXPRESS -->
<div class="modal fade" id="modalBuscarCliente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold text-dark mb-0">
                    <i class="bi bi-people text-danger me-2"></i>Seleccionar Cliente
                </h5>
                <div class="d-flex align-items-center gap-2">
                    @if($puedeCrearCliente)
                        <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-bold shadow-sm" onclick="toggleFormNuevoClientePos()">
                            <i class="bi bi-person-plus-fill me-1"></i> + Nuevo Cliente
                        </button>
                    @endif
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            
            <div class="modal-body py-3">
                @if($puedeCrearCliente)
                    <div id="box_nuevo_cliente_pos" class="p-3 border rounded-4 bg-light mb-3" style="display: none;">
                        <h6 class="fw-bold text-success mb-3">
                            <i class="bi bi-person-check-fill me-1"></i> Registro Rápido de Cliente
                        </h6>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <input type="text" id="pos_nc_nombre" class="form-control form-control-sm rounded-3" placeholder="Nombre completo (*)">
                            </div>
                            <div class="col-md-6">
                                <input type="text" id="pos_nc_telefono" class="form-control form-control-sm rounded-3" placeholder="Teléfono (10 dígitos)">
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <input type="text" id="pos_nc_ciudad" class="form-control form-control-sm rounded-3" placeholder="Ciudad / Población">
                            </div>
                            <div class="col-md-4">
                                <input type="text" id="pos_nc_colonia" class="form-control form-control-sm rounded-3" placeholder="Colonia">
                            </div>
                            <div class="col-md-4">
                                <input type="text" id="pos_nc_calle" class="form-control form-control-sm rounded-3" placeholder="Calle y número">
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" onclick="toggleFormNuevoClientePos()">Cancelar</button>
                            <button type="button" class="btn btn-sm btn-success rounded-pill px-4 fw-bold shadow-sm" onclick="guardarYAsignarClientePos()">
                                <i class="bi bi-check-circle me-1"></i> Guardar y Asignar
                            </button>
                        </div>
                    </div>
                @endif

                <div class="input-group mb-3">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" id="input_buscar_cliente" class="form-control bg-light border-start-0 ps-0" placeholder="Buscar por nombre, ciudad o teléfono..." onkeyup="filtrarClientesModal()">
                </div>

                <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-muted extra-small sticky-top">
                            <tr>
                                <th>Cliente</th>
                                <th>Ubicación</th>
                                <th>Teléfono</th>
                                <th class="text-end pe-3">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tbody_clientes_modal">
                            @foreach($clientes as $c)
                                <tr class="item-cliente-modal" data-nombre="{{ strtolower($c->nombre) }}" data-ciudad="{{ strtolower($c->ciudad ?? '') }}" data-colonia="{{ strtolower($c->colonia ?? '') }}" data-tel="{{ $c->telefono ?? '' }}">
                                    <td>
                                        <strong class="text-dark d-block">{{ $c->nombre }}</strong>
                                        <small class="text-muted">{{ $c->calle ?? '' }}</small>
                                    </td>
                                    <td class="small">{{ implode(', ', array_filter([$c->colonia ?? '', $c->ciudad ?? ''])) ?: '-' }}</td>
                                    <td class="small text-muted">{{ $c->telefono ?? 'Sin Teléfono' }}</td>
                                    <td class="text-end pe-3">
                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold" onclick="setCliente('{{ $c->id }}', '{{ addslashes($c->nombre) }}')">
                                            <i class="bi bi-check2 me-1"></i> Seleccionar
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL COBRADOR -->
<div class="modal fade" id="modalBuscarCobrador" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-truck text-warning me-2"></i>Asignar Cobrador</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3">
                <div class="list-group list-group-flush">
                    @foreach($cobradores as $cob)
                        <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3 border-0 rounded-3 mb-1 bg-light" onclick="setCobrador('{{ $cob->id }}', '{{ addslashes($cob->username) }}')">
                            <span class="fw-bold text-dark"><i class="bi bi-person-check me-2 text-warning"></i> {{ $cob->username }}</span>
                            <span class="badge bg-warning text-dark rounded-pill px-3 py-1 fw-bold">Seleccionar</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL FRECUENCIA -->
<div class="modal fade" id="modalFrecuencia" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-clock me-2 text-warning"></i>Frecuencia de Pago</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3 d-grid gap-2">
                <button type="button" class="btn btn-outline-warning text-dark fw-bold py-2" onclick="setFrecuencia('Semanal')">Semanal (Cada 7 días)</button>
                <button type="button" class="btn btn-outline-warning text-dark fw-bold py-2" onclick="setFrecuencia('Quincenal')">Quincenal (Cada 15 días)</button>
                <button type="button" class="btn btn-outline-warning text-dark fw-bold py-2" onclick="setFrecuencia('Mensual')">Mensual (Cada 30 días)</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PAGOS (MESES) -->
<div class="modal fade" id="modalPagos" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-hash me-2 text-warning"></i>Número de Pagos (Meses)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3">
                <div class="row g-2">
                    @for($m = 1; $m <= 12; $m++)
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-dark fw-bold w-100 py-2" onclick="setPagos({{ $m }})">{{ $m }} Mes</button>
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 1ER PAGO -->
<div class="modal fade" id="modalPrimerPago" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-calendar-check me-2 text-warning"></i>Fecha de Primer Pago</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3">
                <input type="date" id="temp_primer_pago" class="form-control rounded-3 fw-bold" value="{{ $primerPagoInit }}">
                <button type="button" class="btn btn-warning text-dark btn-sm rounded-pill w-100 fw-bold mt-3" onclick="setPrimerPago()">Guardar Fecha</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DÍA DE COBRO -->
<div class="modal fade" id="modalDiaCobro" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-calendar-day me-2 text-warning"></i>Día de Cobro</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3 d-grid gap-2">
                @foreach(['Sábado', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Domingo'] as $dia)
                    <button type="button" class="btn btn-outline-secondary fw-bold py-2 text-start" onclick="setDiaCobro('{{ $dia }}')">{{ $dia }}</button>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- MODAL CATÁLOGO DE PRODUCTOS -->
<div class="modal fade" id="modalCatalogo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-box-seam text-primary me-2"></i>Artículos Disponibles en Inventario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3">
                <div class="input-group mb-3">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" id="input_buscar_catalogo" class="form-control bg-light border-start-0 ps-0" placeholder="Escribe nombre, marca, modelo o código de barras para filtrar..." onkeyup="filtrarCatalogoModal()">
                </div>
                <div class="table-responsive" style="min-height: 280px;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-muted small">
                            <tr>
                                <th>Producto</th>
                                <th class="text-center">Stock</th>
                                <th class="text-end">P. Contado</th>
                                <th class="text-end pe-3">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tbody_catalogo_modal"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 d-flex justify-content-between align-items-center">
                <small class="text-muted" id="lbl_info_paginacion">Mostrando 0 de 0 productos</small>
                <nav aria-label="Paginación catálogo">
                    <ul class="pagination pagination-sm m-0" id="ul_paginacion_catalogo"></ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- MODAL RESUMEN DE CONCLUSIÓN DE VENTA -->
<div class="modal fade" id="modalResumenVenta" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-text text-primary fs-4"></i>
                    <span id="txt_titulo_resumen">Resumen de Venta</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body py-4 px-4">
                <div class="mb-3">
                    <small class="text-muted fw-bold d-block">Cliente:</small>
                    <strong class="text-dark fs-6" id="resumen_cliente_nombre">---</strong>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <small class="text-muted fw-bold">Forma de Pago:</small>
                    <strong class="text-dark" id="resumen_forma_pago">Efectivo</strong>
                </div>

                <div class="p-3 bg-success bg-opacity-10 rounded-4 text-center mb-4">
                    <small class="text-muted fw-bold d-block text-uppercase">Total de la Venta:</small>
                    <h2 class="fw-bold text-success m-0" id="resumen_total_venta">$0.00</h2>
                </div>

                <div class="d-flex justify-content-center gap-2 mb-2">
                    <button type="button" id="btn_pdf_ticket" class="btn btn-outline-secondary rounded-3 px-3 fw-bold" disabled onclick="abrirPdfTicket()">
                        <i class="bi bi-receipt me-1"></i> Ticket
                    </button>
                    <button type="button" id="btn_pdf_boletas" class="btn btn-outline-secondary rounded-3 px-3 fw-bold" disabled onclick="abrirPdfBoletas()">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Boletas
                    </button>
                </div>
            </div>

            <div class="modal-footer border-0 pt-0 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light rounded-3 fw-bold px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btn_confirmar_guardar" class="btn btn-success rounded-3 fw-bold px-4 shadow-sm" onclick="enviarVentaBD()">
                    <i class="bi bi-check-lg me-1"></i> {{ $esEdicion ? 'Guardar Cambios' : 'Aceptar Venta' }}
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    const puedeDescontarPOS  = @json($puedeDescontarPOS);
    const esEdicionVenta     = @json($esEdicion);
    const abonosPreviosVenta = @json(floatval($abonosPrevios ?? 0));
    const urlGuardarVenta    = @json($esEdicion ? route('ventas.update', $ventaEditar->id) : route('ventas.store'));

    let carrito = @json($carritoInicial ?? []);
    let articulosDB = @json($articulosEnStock);
    let ventaProcesadaId = @json($esEdicion ? $ventaEditar->id : null);
    let detallesVentaIds = [];
    let ventaFinalizadaExitosamente = false;

    // Formateador de moneda con separador de miles y 2 decimales (ej. $10,590.00)
    function formatoMoneda(valor) {
        const num = parseFloat(valor) || 0;
        return '$' + num.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function debeConservarPrecios() {
        if (!esEdicionVenta) return false;
        const sel = document.getElementById('select_politica_precios');
        return sel ? (sel.value === 'conservar') : true;
    }

    // Resuelve el precio unitario respetando la elección en Modo Edición (Conservar vs Actualizar)
    function obtenerPrecioUnitarioItem(item, tipo, meses) {
        // 1. Si el usuario editó manualmente el precio en la venta, se respeta siempre
        if (item.precio_personalizado !== null && item.precio_personalizado !== undefined && !isNaN(item.precio_personalizado)) {
            return parseFloat(item.precio_personalizado);
        }

        // 2. Si está en modo edición y el selector está en "Conservar precios de esta venta"
        const precioHist = parseFloat(item.precio_unitario_original ?? item.precio_original ?? 0);
        if (debeConservarPrecios() && precioHist > 0) {
            return precioHist;
        }

        // 3. Precio de Contado
        if (tipo !== 'Credito') {
            return parseFloat(item.pcontado || 0);
        }

        // 4. Precio de Crédito (regla exacta por meses)
        const mesesNum = parseInt(meses, 10) || 1;
        const pcredito = parseFloat(item.pcredito || 0);

        // A partir del mes 9 ya NO aplica descuento: es siempre el Precio Crédito Base
        if (mesesNum >= 9) {
            return pcredito > 0 ? pcredito : parseFloat(item.pcontado || 0);
        }

        // Del mes 1 al 8: aplica descuento sobre pcredito (40% en mes 1 hasta 5% en mes 8)
        const descuentos = {
            1: 40,
            2: 35,
            3: 30,
            4: 25,
            5: 20,
            6: 15,
            7: 10,
            8: 5
        };

        if (pcredito > 0 && descuentos[mesesNum] !== undefined) {
            const pct = descuentos[mesesNum];
            return Math.round((pcredito * (1 - pct / 100)) * 100) / 100;
        }

        return pcredito > 0 ? pcredito : parseFloat(item.pcontado || 0);
    }

    function setVendedor(id, nombre) {
        document.getElementById('input_vendedor_id').value = id;
        document.getElementById('lbl_vendedor_nombre').innerHTML = `<i class="bi bi-person-badge-fill text-primary me-1"></i> ${nombre}`;
        cerrarModal('modalVendedor');

        if (carrito.length > 0 && !confirm('⚠️ Cambiar de vendedor reiniciará el carrito. ¿Continuar?')) return;
        carrito = [];

        fetch(`{{ route('ventas.pos') }}?vendedor_id=${id}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(res => res.json())
        .then(data => {
            articulosDB = data.articulos;
            articulosFiltrados = [...articulosDB];
            document.getElementById('lbl_cant_articulos').innerText = articulosDB.length;

            paginaActualCatalogo = 1;
            renderizarTablaCatalogoModal();
            recalcularPreciosTabla();
        });
    }

    function setTipoVenta(tipo, label) {
        document.getElementById('tipo_venta').value = tipo;
        document.getElementById('lbl_tipo_venta').innerText = label;
        cerrarModal('modalTipoVenta');
        alternarTipoVenta();
    }

    function setFechaVenta() {
        const val = document.getElementById('temp_fecha_venta').value;
        document.getElementById('input_fecha_venta').value = val;
        const partes = val.split('-');
        document.getElementById('lbl_fecha_venta').innerHTML = `<i class="bi bi-calendar-event me-1"></i> ${partes[2]}/${partes[1]}/${partes[0]}`;
        cerrarModal('modalFechaVenta');
    }

    function setFormaPago(val, label) {
        document.getElementById('input_forma_pago').value = val;
        document.getElementById('lbl_forma_pago').innerText = label;
        cerrarModal('modalFormaPago');
    }

    function setAnticipo() {
    const val = parseFloat(document.getElementById('temp_anticipo').value) || 0;
    document.getElementById('anticipo').value = val;
    document.getElementById('lbl_anticipo').innerText = formatoMoneda(val);

    // Solo existe para el Administrador
    const inputFechaAnt = document.getElementById('temp_fecha_anticipo');
    const hiddenFechaAnt = document.getElementById('input_fecha_anticipo');
    const lblFechaAnt = document.getElementById('lbl_fecha_anticipo');

    if (inputFechaAnt && hiddenFechaAnt) {
        if (val > 0 && !inputFechaAnt.value) {
            alert('⚠️ Selecciona la fecha del enganche / primer abono.');
            inputFechaAnt.focus();
            return;
        }
        hiddenFechaAnt.value = inputFechaAnt.value;

        if (lblFechaAnt) {
            if (val > 0 && inputFechaAnt.value) {
                const p = inputFechaAnt.value.split('-');
                lblFechaAnt.innerText = `Fecha: ${p[2]}/${p[1]}/${p[0]}`;
                lblFechaAnt.style.display = 'block';
            } else {
                lblFechaAnt.style.display = 'none';
            }
        }
    }

    cerrarModal('modalAnticipo');
    calcularTotales();
}

    function setCliente(id, nombre) {
        document.getElementById('input_cliente_id').value = id;
        document.getElementById('lbl_cliente_nombre').innerHTML = `<i class="bi bi-person-check-fill text-success me-1"></i> ${nombre}`;
        cerrarModal('modalBuscarCliente');
    }

    function setCobrador(id, nombre) {
        document.getElementById('input_cobrador_id').value = id;
        document.getElementById('lbl_cobrador_nombre').innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i> ${nombre}`;
        cerrarModal('modalBuscarCobrador');
    }

    function setFrecuencia(val) {
        document.getElementById('frecuencia_nombre').value = val;
        document.getElementById('lbl_frecuencia').innerText = val;
        cerrarModal('modalFrecuencia');
        recalcularPreciosTabla();
    }

    function setPagos(val) {
        document.getElementById('num_pagos').value = val;
        document.getElementById('lbl_num_pagos').innerText = val;
        cerrarModal('modalPagos');
        recalcularPreciosTabla();
    }

    function setPrimerPago() {
        const val = document.getElementById('temp_primer_pago').value;
        document.getElementById('input_fecha_primer_pago').value = val;
        const partes = val.split('-');
        document.getElementById('lbl_fecha_primer_pago').innerHTML = `<i class="bi bi-calendar-check me-1"></i> ${partes[2]}/${partes[1]}/${partes[0]}`;
        cerrarModal('modalPrimerPago');
    }

    function setDiaCobro(val) {
        document.getElementById('input_dia_semana').value = val;
        document.getElementById('lbl_dia_semana').innerText = val;
        cerrarModal('modalDiaCobro');
    }

    function cerrarModal(modalId) {
        const modalEl = document.getElementById(modalId);
        if (modalEl) {
            const instance = bootstrap.Modal.getInstance(modalEl);
            if (instance) {
                instance.hide();
            } else {
                const newModal = new bootstrap.Modal(modalEl);
                newModal.hide();
            }
        }
        setTimeout(() => {
            const backdrops = document.querySelectorAll('.modal-backdrop');
            if (document.querySelectorAll('.modal.show').length === 0) {
                backdrops.forEach(b => b.remove());
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');
                document.body.style.removeProperty('overflow');
            }
        }, 200);
    }

    let timerBuscarClientePos = null;

    function filtrarClientesModal() {
        clearTimeout(timerBuscarClientePos);
        const q = document.getElementById('input_buscar_cliente').value.trim();

        timerBuscarClientePos = setTimeout(() => {
            fetch(`{{ route('ventas.clientes.buscar') }}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(clientes => {
                const tbody = document.getElementById('tbody_clientes_modal');
                if (!clientes.length) {
                    tbody.innerHTML = `<tr><td colspan="4" class="text-center text-muted py-3">No se encontraron clientes.</td></tr>`;
                    return;
                }

                tbody.innerHTML = clientes.map(c => {
                    const ubicacion = [c.colonia, c.ciudad].filter(Boolean).join(', ') || '-';
                    const nombreEsc = (c.nombre || '').replace(/'/g, "\\'");
                    return `
                        <tr class="item-cliente-modal">
                            <td>
                                <strong class="text-dark d-block">${c.nombre}</strong>
                                <small class="text-muted">${c.calle || ''}</small>
                            </td>
                            <td class="small">${ubicacion}</td>
                            <td class="small text-muted">${c.telefono || 'Sin Teléfono'}</td>
                            <td class="text-end pe-3">
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold" onclick="setCliente('${c.id}', '${nombreEsc}')">
                                    <i class="bi bi-check2 me-1"></i> Seleccionar
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');
            });
        }, 250);
    }

    function alternarTipoVenta() {
        const tipo = document.getElementById('tipo_venta').value;
        const camposCredito = document.querySelectorAll('.campo-credito');
        const btnFinalizar = document.getElementById('btn_finalizar');

        if (tipo === 'Contado') {
            camposCredito.forEach(el => el.style.display = 'none');
            if (esEdicionVenta) {
                btnFinalizar.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Guardar Cambios (Contado)';
                btnFinalizar.className = 'btn btn-warning text-dark rounded-pill px-4 fw-bold shadow-sm';
            } else {
                btnFinalizar.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Finalizar Venta Contado';
                btnFinalizar.className = 'btn btn-success rounded-pill px-4 fw-bold shadow-sm';
            }
        } else {
            camposCredito.forEach(el => el.style.display = 'block');
            if (esEdicionVenta) {
                btnFinalizar.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Guardar Cambios (Crédito)';
                btnFinalizar.className = 'btn btn-warning text-dark rounded-pill px-4 fw-bold shadow-sm';
            } else {
                btnFinalizar.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Finalizar Venta Crédito';
                btnFinalizar.className = 'btn btn-primary rounded-pill px-4 fw-bold shadow-sm';
            }
        }

        recalcularPreciosTabla();
    }

    function agregarArticulo(art) {
        const existe = carrito.find(item => item.id === art.id);

        if (existe) {
            if (existe.cantidad < art.stock_vendedor) {
                existe.cantidad++;
            } else {
                alert('⚠️ Has alcanzado el límite de stock disponible.');
            }
        } else {
            carrito.push({
                id: art.id,
                nombre: art.nombre,
                pcompra: parseFloat(art.pcompra || 0),
                pcontado: parseFloat(art.pcontado || 0),
                pcredito: parseFloat(art.pcredito || 0),
                precios_credito: art.precios || [],
                cantidad: 1,
                n_serie: '',
                descuento: 0,
                stock_max: art.stock_vendedor,
                es_item_original: false,
                precio_original: 0,
                precio_personalizado: null
            });
        }

        recalcularPreciosTabla();
        cerrarModal('modalCatalogo');
    }

    function recalcularPreciosTabla() {
        const tipo = document.getElementById('tipo_venta').value;
        const meses = parseInt(document.getElementById('num_pagos').value) || 1;
        const politica = document.getElementById('select_politica_precios')?.value || 'actualizar';

        const tbody = document.getElementById('body_articulos');
        tbody.innerHTML = '';

        if (carrito.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-4">No hay artículos agregados a la venta.</td></tr>`;
            calcularTotales();
            return;
        }

        carrito.forEach((item, index) => {
            const precioUnitario = obtenerPrecioUnitarioItem(item, tipo, meses);
            const descuento = parseFloat(item.descuento) || 0;
            const subtotal = (precioUnitario * item.cantidad) - descuento;

            // 👇 Deben ir AQUÍ ADENTRO, porque aquí sí existe "item"
            const tienePrecioOrig = parseFloat(item.precio_unitario_original ?? item.precio_original ?? 0) > 0;
            const conservaHistorico = (esEdicionVenta && politica === 'conservar' && tienePrecioOrig);

            const badgePrecio = esEdicionVenta
                ? (conservaHistorico
                    ? `<span class="badge bg-info bg-opacity-10 text-dark border border-info ms-1" style="font-size:0.68rem;">Precio original</span>`
                    : `<span class="badge bg-warning bg-opacity-10 text-dark border border-warning ms-1" style="font-size:0.68rem;">Precio actual</span>`)
                : '';

            tbody.innerHTML += `
                <tr>
                    <td class="text-center ps-4">
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-circle" onclick="eliminarItem(${index})">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                    <td class="text-center">
                        <div class="input-group input-group-sm">
                            <button type="button" class="btn btn-outline-secondary" onclick="cambiarCantidad(${index}, -1)">-</button>
                            <input type="number" class="form-control text-center px-0 fw-bold" value="${item.cantidad}" readonly>
                            <button type="button" class="btn btn-outline-secondary" onclick="cambiarCantidad(${index}, 1)">+</button>
                        </div>
                    </td>
                    <td>
                        <strong class="text-dark d-inline">${item.nombre}</strong>
                        ${badgePrecio}
                        <input type="hidden" name="articulos[${index}][id]" value="${item.id}">
                        <input type="hidden" name="articulos[${index}][cantidad]" value="${item.cantidad}">
                        <input type="hidden" name="articulos[${index}][precio_unitario]" value="${precioUnitario.toFixed(2)}">
                        <input type="hidden" name="articulos[${index}][subtotal]" value="${subtotal.toFixed(2)}">
                    </td>
                    <td>
                        <input type="text" name="articulos[${index}][n_serie]" class="form-control form-control-sm bg-light" placeholder="# Agregar S/N" value="${item.n_serie || ''}" onchange="item.n_serie = this.value">
                    </td>
                    <td class="text-end">
                        <input type="number" step="0.01" name="articulos[${index}][descuento]" 
                               class="form-control form-control-sm text-end ${puedeDescontarPOS ? '' : 'bg-light text-muted'}" 
                               value="${descuento}" 
                               ${puedeDescontarPOS ? `oninput="actualizarDescuento(${index}, this.value)"` : 'readonly title="Sin permiso para aplicar descuentos"'}>
                    </td>
                    <td class="text-end" style="min-width: 120px;">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">$</span>
                            <input type="number" step="0.01" min="0"
                                class="form-control text-end fw-semibold"
                                value="${precioUnitario.toFixed(2)}"
                                onchange="actualizarPrecioUnitario(${index}, this.value)">
                        </div>
                    </td>
                    <td class="text-end pe-4 fw-bold text-primary">${formatoMoneda(subtotal)}</td>
                </tr>
            `;
        });

        calcularTotales();
    }

    function cambiarCantidad(index, delta) {
        const item = carrito[index];
        const nuevaCant = item.cantidad + delta;

        if (nuevaCant >= 1 && nuevaCant <= item.stock_max) {
            item.cantidad = nuevaCant;
            recalcularPreciosTabla();
        } else if (nuevaCant > item.stock_max) {
            alert('⚠️ Supera el stock disponible.');
        }
    }

    function actualizarDescuento(index, val) {
        if (!puedeDescontarPOS) return;
        carrito[index].descuento = parseFloat(val) || 0;
        recalcularPreciosTabla();
    }

    function actualizarPrecioUnitario(index, val) {
        const nuevoPrecio = parseFloat(val);
        if (!isNaN(nuevoPrecio) && nuevoPrecio >= 0) {
            carrito[index].precio_personalizado = nuevoPrecio;
            carrito[index].precio_original = nuevoPrecio;
            recalcularPreciosTabla();
        }
    }

    function eliminarItem(index) {
        carrito.splice(index, 1);
        recalcularPreciosTabla();
    }

    function calcularTotales() {
        const tipo = document.getElementById('tipo_venta').value;
        const meses = parseInt(document.getElementById('num_pagos').value) || 1;
        const anticipo = parseFloat(document.getElementById('anticipo').value) || 0;

        let totalVenta = 0;
        carrito.forEach(item => {
            const precio = obtenerPrecioUnitarioItem(item, tipo, meses);
            totalVenta += (precio * item.cantidad) - (parseFloat(item.descuento) || 0);
        });

        const saldoRestante = Math.max(0, totalVenta - anticipo - abonosPreviosVenta);
        const cuota = (tipo === 'Credito' && meses > 0) ? (saldoRestante / meses) : saldoRestante;

        document.getElementById('txt_subtotal').innerText = formatoMoneda(saldoRestante);
        document.getElementById('input_subtotal').value = saldoRestante.toFixed(2);

        document.getElementById('txt_total').innerText = formatoMoneda(totalVenta);
        document.getElementById('input_total').value = totalVenta.toFixed(2);

        document.getElementById('txt_cuota').innerText = formatoMoneda(cuota);
        document.getElementById('input_cuota').value = cuota.toFixed(2);
    }

    function manejarScanner(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const code = document.getElementById('scanner_input').value.trim();
            if (!code) return;

            const art = articulosDB.find(a => a.barras === code || a.nombre.toLowerCase().includes(code.toLowerCase()));
            if (art) {
                agregarArticulo(art);
                document.getElementById('scanner_input').value = '';
            } else {
                alert('⚠️ Producto no encontrado.');
            }
        }
    }

    function resetearVenta() {
        if (confirm('¿Deseas cancelar la venta actual y limpiar la pantalla?')) {
            carrito = [];
            document.getElementById('form_venta').reset();
            alternarTipoVenta();
        }
    }

    function cancelarYEliminarVentaEdicion() {
        if (confirm('⚠️ ¡ATENCIÓN! ¿Confirmas que deseas CANCELAR Y ELIMINAR por completo esta venta del sistema?\n\nLa mercancía será devuelta al inventario del vendedor y el registro quedará eliminado.')) {
            const formDel = document.getElementById('form_cancelar_eliminar_venta');
            if (formDel) formDel.submit();
        }
    }

    let paginaActualCatalogo = 1;
    const articulosPorPagina = 6;
    let articulosFiltrados = [...articulosDB];

    function filtrarCatalogoModal() {
        const q = document.getElementById('input_buscar_catalogo').value.toLowerCase().trim();
        
        articulosFiltrados = articulosDB.filter(art => {
            const nombre = (art.nombre || '').toLowerCase();
            const marca = (art.marca || '').toLowerCase();
            const modelo = (art.modelo || '').toLowerCase();
            const barras = (art.barras || '').toLowerCase();
            
            return nombre.includes(q) || marca.includes(q) || modelo.includes(q) || barras.includes(q);
        });

        paginaActualCatalogo = 1;
        renderizarTablaCatalogoModal();
    }

    function renderizarTablaCatalogoModal() {
        const tbody = document.getElementById('tbody_catalogo_modal');
        const lblInfo = document.getElementById('lbl_info_paginacion');
        const ulPaginacion = document.getElementById('ul_paginacion_catalogo');

        tbody.innerHTML = '';
        ulPaginacion.innerHTML = '';

        const total = articulosFiltrados.length;

        if (total === 0) {
            tbody.innerHTML = `<tr><td colspan="4" class="text-center text-muted py-4"><i class="bi bi-search me-1"></i> No se encontraron productos que coincidan con la búsqueda.</td></tr>`;
            lblInfo.innerText = 'Mostrando 0 de 0 productos';
            return;
        }

        const totalPaginas = Math.ceil(total / articulosPorPagina);
        if (paginaActualCatalogo > totalPaginas) paginaActualCatalogo = totalPaginas;

        const inicio = (paginaActualCatalogo - 1) * articulosPorPagina;
        const fin = Math.min(inicio + articulosPorPagina, total);
        const articulosPagina = articulosFiltrados.slice(inicio, fin);

        articulosPagina.forEach(art => {
            let condicionStr = art.condicion || 'Nuevo';
            let badgeCondicion = '<span class="badge bg-success bg-opacity-10 text-success border border-success ms-2">Nuevo</span>';
            
            if (condicionStr === 'Devolución' || condicionStr === 'Devolucion') {
                badgeCondicion = '<span class="badge bg-warning bg-opacity-10 text-dark border border-warning ms-2">Devolución</span>';
            } else if (condicionStr === 'Recogido') {
                badgeCondicion = '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger ms-2">Recogido</span>';
            }

            tbody.innerHTML += `
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <strong class="text-dark d-block">${art.nombre}</strong>
                            ${badgeCondicion}
                        </div>
                        <small class="text-muted">${art.marca || ''} ${art.modelo ? '('+art.modelo+')' : ''} | Cod: ${art.barras || 'S/C'}</small>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 rounded-pill fw-bold">
                            ${art.stock_vendedor} pzas.
                        </span>
                    </td>
                    <td class="text-end fw-bold text-success">${formatoMoneda(art.pcontado)}</td>
                    <td class="text-end pe-3">
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold shadow-sm" onclick='agregarArticulo(${JSON.stringify(art)})'>
                            <i class="bi bi-plus-lg me-1"></i> Agregar
                        </button>
                    </td>
                </tr>
            `;
        });

        lblInfo.innerText = `Mostrando ${inicio + 1} a ${fin} de ${total} productos`;

        ulPaginacion.innerHTML += `
            <li class="page-item ${paginaActualCatalogo === 1 ? 'disabled' : ''}">
                <button type="button" class="page-link" onclick="cambiarPaginaCatalogo(${paginaActualCatalogo - 1})">«</button>
            </li>
        `;

        for (let p = 1; p <= totalPaginas; p++) {
            ulPaginacion.innerHTML += `
                <li class="page-item ${p === paginaActualCatalogo ? 'active' : ''}">
                    <button type="button" class="page-link fw-semibold" onclick="cambiarPaginaCatalogo(${p})">${p}</button>
                </li>
            `;
        }

        ulPaginacion.innerHTML += `
            <li class="page-item ${paginaActualCatalogo === totalPaginas ? 'disabled' : ''}">
                <button type="button" class="page-link" onclick="cambiarPaginaCatalogo(${paginaActualCatalogo + 1})">»</button>
            </li>
        `;
    }

    function cambiarPaginaCatalogo(nuevaPagina) {
        const totalPaginas = Math.ceil(articulosFiltrados.length / articulosPorPagina);
        if (nuevaPagina >= 1 && nuevaPagina <= totalPaginas) {
            paginaActualCatalogo = nuevaPagina;
            renderizarTablaCatalogoModal();
        }
    }

    function prepararResumenVenta() {
        if (ventaFinalizadaExitosamente) {
            alert('⚠️ Esta venta ya fue guardada correctamente.');
            return;
        }

        const clienteId = document.getElementById('input_cliente_id').value;
        if (!clienteId) {
            alert('⚠️ Por favor selecciona un Cliente antes de finalizar.');
            return;
        }

        if (carrito.length === 0) {
            alert('⚠️ Debes agregar al menos un artículo a la venta.');
            return;
        }

        ocultarOverlaysCarga();

        const tipo = document.getElementById('tipo_venta').value;
        const anticipo = parseFloat(document.getElementById('anticipo').value) || 0;
        const totalVenta = parseFloat(document.getElementById('input_total').value) || 0;
        const saldoRestante = Math.max(0, totalVenta - anticipo - abonosPreviosVenta);

        document.getElementById('txt_titulo_resumen').innerText = esEdicionVenta
            ? 'Confirmar Cambios en la Venta'
            : ((tipo === 'Contado') ? 'Resumen de Venta de Contado' : 'Resumen de Venta a Crédito');

        document.getElementById('resumen_cliente_nombre').innerText = document.getElementById('lbl_cliente_nombre').innerText;
        document.getElementById('resumen_forma_pago').innerText = document.getElementById('lbl_forma_pago').innerText;
        document.getElementById('resumen_total_venta').innerText = formatoMoneda(totalVenta);

        const elemSaldo = document.getElementById('resumen_saldo_restante');
        if (elemSaldo) {
            elemSaldo.innerText = formatoMoneda(saldoRestante);
        }

        document.getElementById('btn_pdf_ticket').disabled = true;
        document.getElementById('btn_pdf_boletas').disabled = true;
        
        const btnAceptar = document.getElementById('btn_confirmar_guardar');
        btnAceptar.disabled = false;
        btnAceptar.innerHTML = esEdicionVenta
            ? '<i class="bi bi-check-lg me-1"></i> Guardar Cambios'
            : '<i class="bi bi-check-lg me-1"></i> Aceptar Venta';

        const modalResumenEl = document.getElementById('modalResumenVenta');
        const modalResumen = bootstrap.Modal.getInstance(modalResumenEl) || new bootstrap.Modal(modalResumenEl);
        modalResumen.show();
    }

    let enviandoVentaBD = false;

    function enviarVentaBD() {
        if (ventaFinalizadaExitosamente || enviandoVentaBD) return;

        enviandoVentaBD = true;
        const btnAceptar = document.getElementById('btn_confirmar_guardar');
        const footerModal = document.querySelector('#modalResumenVenta .modal-footer');

        btnAceptar.disabled = true;
        btnAceptar.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando cambios...';

        const formData = new FormData(document.getElementById('form_venta'));

        fetch(urlGuardarVenta, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            ocultarOverlaysCarga();

            if (data.status === 'success') {
                ventaProcesadaId = data.venta_id;
                detallesVentaIds = data.detalles;
                ventaFinalizadaExitosamente = true;

                document.getElementById('btn_pdf_ticket').disabled = false;
                document.getElementById('btn_pdf_boletas').disabled = false;

                document.getElementById('btn_finalizar').disabled = true;
                document.querySelectorAll('#form_venta input, #form_venta button').forEach(el => el.disabled = true);

                if (esEdicionVenta) {
                    footerModal.innerHTML = `
                        <a href="{{ route('ventas.index', ['filtro' => 'Pendiente']) }}" class="btn btn-primary rounded-3 fw-bold px-4 shadow-sm w-100 py-2">
                            <i class="bi bi-arrow-left-circle me-1"></i> Volver a Consulta de Ventas Pendientes
                        </a>
                    `;
                } else {
                    footerModal.innerHTML = `
                        <button type="button" class="btn btn-primary rounded-3 fw-bold px-4 shadow-sm w-100 py-2" onclick="iniciarNuevaVenta()">
                            <i class="bi bi-plus-circle me-1"></i> Iniciar Nueva Venta
                        </button>
                    `;
                }
            } else {
                enviandoVentaBD = false;
                alert('❌ Error: ' + data.message);
                btnAceptar.disabled = false;
                btnAceptar.innerHTML = esEdicionVenta ? '<i class="bi bi-check-lg me-1"></i> Guardar Cambios' : '<i class="bi bi-check-lg me-1"></i> Aceptar Venta';
            }
        })
        .catch(err => {
            enviandoVentaBD = false;
            ocultarOverlaysCarga();
            console.error(err);
            alert('❌ Ocurrió un error inesperado al procesar la venta.');
            btnAceptar.disabled = false;
            btnAceptar.innerHTML = esEdicionVenta ? '<i class="bi bi-check-lg me-1"></i> Guardar Cambios' : '<i class="bi bi-check-lg me-1"></i> Aceptar Venta';
        });
    }

    function ocultarOverlaysCarga() {
        const loaderModals = document.querySelectorAll('#modalGuardando, #modalLoading, .loading-overlay');
        loaderModals.forEach(el => {
            el.style.display = 'none';
            const instance = bootstrap.Modal.getInstance(el);
            if (instance) instance.hide();
        });

        const backdrops = document.querySelectorAll('.modal-backdrop');
        if (document.querySelectorAll('.modal.show').length <= 1) {
            backdrops.forEach((b, idx) => {
                if (idx > 0) b.remove();
            });
        }
    }

    function iniciarNuevaVenta() {
        window.location.reload();
    }

    function abrirPdfTicket() {
        if (ventaProcesadaId) {
            const baseUrl = window.location.pathname.split('/ventas')[0];
            const url = `${window.location.origin}${baseUrl}/ventas/${ventaProcesadaId}/pdf-ticket`;
            window.open(url, '_blank');
        }
    }

    function abrirPdfBoletas() {
        if (ventaProcesadaId && detallesVentaIds.length > 0) {
            const baseUrl = window.location.pathname.split('/ventas')[0];
            detallesVentaIds.forEach(detalle => {
                const detalleId = (typeof detalle === 'object') ? (detalle.id || detalle.va_id) : detalle;
                const url = `${window.location.origin}${baseUrl}/ventas/${ventaProcesadaId}/pdf-boleta/${detalleId}`;
                window.open(url, '_blank');
            });
        }
    }

    function toggleFormNuevoClientePos() {
        const box = document.getElementById('box_nuevo_cliente_pos');
        if (!box) return;
        if (box.style.display === 'none') {
            box.style.display = 'block';
            document.getElementById('pos_nc_nombre').focus();
        } else {
            box.style.display = 'none';
        }
    }

    function guardarYAsignarClientePos() {
        const nombre   = document.getElementById('pos_nc_nombre').value.trim();
        const telefono = document.getElementById('pos_nc_telefono').value.trim();
        const ciudad   = document.getElementById('pos_nc_ciudad').value.trim();
        const colonia  = document.getElementById('pos_nc_colonia').value.trim();
        const calle    = document.getElementById('pos_nc_calle').value.trim();

        if (!nombre) {
            alert('⚠️ Ingresa el nombre del cliente.');
            return;
        }

        fetch("{{ route('ventas.clientes.storeAjax') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                nombre: nombre,
                telefono: telefono,
                ciudad: ciudad,
                colonia: colonia,
                calle: calle
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                const cliente = data.cliente;

                setCliente(cliente.id, cliente.nombre);

                const tbody = document.getElementById('tbody_clientes_modal');
                const newTr = document.createElement('tr');
                newTr.className = 'item-cliente-modal';
                newTr.setAttribute('data-nombre', (cliente.nombre || '').toLowerCase());
                newTr.setAttribute('data-ciudad', (cliente.ciudad || '').toLowerCase());
                newTr.setAttribute('data-colonia', (cliente.colonia || '').toLowerCase());
                newTr.setAttribute('data-tel', cliente.telefono || '');

                const ubicacionTexto = [cliente.colonia, cliente.ciudad].filter(Boolean).join(', ') || '-';

                newTr.innerHTML = `
                    <td>
                        <strong class="text-dark d-block">${cliente.nombre}</strong>
                        <small class="text-muted">${cliente.calle || ''}</small>
                    </td>
                    <td class="small">${ubicacionTexto}</td>
                    <td class="small text-muted">${cliente.telefono || 'Sin Teléfono'}</td>
                    <td class="text-end pe-3">
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold" onclick="setCliente('${cliente.id}', '${cliente.nombre.replace(/'/g, "\\'")}')">
                            <i class="bi bi-check2 me-1"></i> Seleccionar
                        </button>
                    </td>
                `;

                tbody.insertBefore(newTr, tbody.firstChild);

                document.getElementById('pos_nc_nombre').value = '';
                document.getElementById('pos_nc_telefono').value = '';
                document.getElementById('pos_nc_ciudad').value = '';
                document.getElementById('pos_nc_colonia').value = '';
                document.getElementById('pos_nc_calle').value = '';
                toggleFormNuevoClientePos();
            } else {
                alert('❌ Error: ' + data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert('❌ Error de conexión al guardar el cliente.');
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        alternarTipoVenta();
        articulosFiltrados = articulosDB.filter(art => (parseInt(art.stock_vendedor, 10) || 0) > 0);
        renderizarTablaCatalogoModal();
    });
</script>
@endsection