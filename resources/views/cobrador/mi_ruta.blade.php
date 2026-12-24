@extends('layouts.app')

@section('title', 'Mi Ruta de Cobro - Muebles Espinosa')

@section('content')
<div class="container-fluid px-1 px-md-2 pb-5">

    <!-- 1. SEMÁFORO DE CONEXIÓN Y RESPALDO OFFLINE -->
    <div class="card border-0 shadow-sm rounded-4 mb-3 overflow-hidden" id="card_estado_red">
        <div class="card-body p-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2" id="banner_estado_bg" style="background-color: #ecfdf5;">
            <div class="d-flex align-items-start align-items-sm-center gap-2">
                <i class="bi bi-cloud-check-fill fs-3 text-success" id="icono_estado_red"></i>
                <div>
                    <strong class="d-block text-dark fs-6" id="titulo_estado_red">Con internet • Todo guardado</strong>
                    <small class="text-muted d-block" id="subtitulo_estado_red">Ruta descargada en el teléfono. Puedes entrar a zonas sin señal.</small>
                </div>
            </div>
            <button type="button" class="btn btn-warning text-dark rounded-3 fw-bold shadow-sm px-3 py-2 d-none text-nowrap" id="btn_subir_pendientes" onclick="sincronizarAbonosManual(false)">
                <i class="bi bi-cloud-arrow-up-fill me-1"></i> Subir <span id="badge_pendientes_btn">0</span> cobro(s)
            </button>
        </div>
    </div>

    <!-- 2. RESUMEN DE CORTE DEL DÍA EN VIVO -->
    <div class="row g-2 mb-3">
        <div class="col-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-3 h-100">
                <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.7rem;">Efectivo Cobrado Hoy</small>
                <h4 class="fw-bold text-success m-0 mt-1" id="resumen_dinero_hoy">$0.00</h4>
                <small class="text-muted" style="font-size: 0.72rem;" id="resumen_detalle_sync">0 guardados en teléfono</small>
            </div>
        </div>
        <div class="col-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white p-3 h-100">
                <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.7rem;">Avance de Visitas</small>
                <h4 class="fw-bold text-primary m-0 mt-1" id="resumen_avance_visitas">0 / 0</h4>
                <small class="text-muted" style="font-size: 0.72rem;" id="resumen_ruta_fecha">Ruta {{ \Carbon\Carbon::parse($hoy ?? date('Y-m-d'))->format('d/m/Y') }}</small>
            </div>
        </div>
    </div>

    <!-- 3. BUSCADOR INSTANTÁNEO -->
    <div class="mb-3">
        <div class="input-group shadow-sm rounded-4 overflow-hidden bg-white border">
            <span class="input-group-text bg-white border-0 text-muted"><i class="bi bi-search"></i></span>
            <input type="text" id="input_buscar_ruta_movil" class="form-control border-0 py-2 shadow-none" placeholder="Buscar cliente, folio o colonia..." onkeyup="filtrarTarjetasMovil()">
            <button type="button" class="btn bg-white border-0 text-muted d-none" id="btn_limpiar_busqueda_movil" onclick="limpiarBusquedaMovil()">
                <i class="bi bi-x-circle-fill"></i>
            </button>
        </div>
    </div>

    <!-- 4. PESTAÑAS DE NAVEGACIÓN -->
    <ul class="nav nav-pills nav-fill bg-white p-1 rounded-4 shadow-sm mb-3 border" id="pills-tab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active rounded-3 fw-bold py-2 px-2 small" id="tab-hoy-tab" data-bs-toggle="pill" data-bs-target="#tab-hoy" type="button" role="tab">
                <i class="bi bi-calendar-check me-1"></i> Hoy (<span id="cnt_hoy">0</span>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-3 fw-bold py-2 px-2 small text-danger" id="tab-atrasados-tab" data-bs-toggle="pill" data-bs-target="#tab-atrasados" type="button" role="tab">
                <i class="bi bi-exclamation-circle me-1"></i> Atrasados (<span id="cnt_atrasados">0</span>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-3 fw-bold py-2 px-2 small text-success" id="tab-cubiertos-tab" data-bs-toggle="pill" data-bs-target="#tab-cubiertos" type="button" role="tab">
                <i class="bi bi-check-circle me-1"></i> Listos (<span id="cnt_cubiertos">0</span>)
            </button>
        </li>
    </ul>

    <!-- CONTENIDO DE LAS PESTAÑAS -->
    <div class="tab-content" id="pills-tabContent">
        <div class="tab-pane fade show active" id="tab-hoy" role="tabpanel">
            <div class="row g-2" id="contenedor_hoy"></div>
        </div>

        <div class="tab-pane fade" id="tab-atrasados" role="tabpanel">
            <div class="row g-2" id="contenedor_atrasados"></div>
        </div>

        <div class="tab-pane fade" id="tab-cubiertos" role="tabpanel">
            <div class="row g-2" id="contenedor_cubiertos"></div>
        </div>
    </div>
</div>

<!-- MODAL SIMPLIFICADO PARA CAPTURAR COBRO O VISITA -->
<div class="modal fade" id="modalCapturaCobro" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-dark">Registrar Visita</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-4">
                <!-- Datos del cliente y saldo actual -->
                <div class="p-3 bg-light rounded-4 mb-3 border">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="badge bg-dark rounded-pill" id="lbl_modal_folio">Vta #---</span>
                        <small class="text-muted fw-bold">Saldo actual: <span class="text-danger" id="lbl_modal_saldo_actual">$0.00</span></small>
                    </div>
                    <strong class="text-dark d-block fs-6" id="lbl_modal_cliente">---</strong>
                </div>

                <!-- Botones grandes táctiles para elegir el resultado -->
                <label class="form-label fw-bold text-muted small">1. ¿Qué pasó en la visita?</label>
                <div class="row g-2 mb-3">
                    @if(auth()->user()->tienePermiso('cobranza.register'))
                        <div class="col-12">
                            <button type="button" class="btn btn-outline-success w-100 text-start p-3 rounded-3 fw-bold btn-opcion-visita active" data-status="Cobrado" onclick="seleccionarStatusVisita('Cobrado')">
                                <i class="bi bi-cash-coin fs-5 me-2"></i> Sí abonó (Recibí dinero)
                            </button>
                        </div>
                    @endif
                    <div class="col-6">
                        <button type="button" class="btn btn-outline-warning text-dark w-100 text-center p-2 rounded-3 fw-bold btn-opcion-visita" data-status="No_Encontrado" onclick="seleccionarStatusVisita('No_Encontrado')">
                            <i class="bi bi-house-slash d-block fs-5 mb-1"></i> No estaba
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="button" class="btn btn-outline-primary w-100 text-center p-2 rounded-3 fw-bold btn-opcion-visita" data-status="Promesa_Pago" onclick="seleccionarStatusVisita('Promesa_Pago')">
                            <i class="bi bi-calendar-event d-block fs-5 mb-1"></i> Pasa otro día
                        </button>
                    </div>
                </div>
                <input type="hidden" id="modal_select_status" value="{{ auth()->user()->tienePermiso('cobranza.register') ? 'Cobrado' : 'No_Encontrado' }}">

                <!-- Bloque de monto con botón de 1 toque para cuota exacta -->
                @if(auth()->user()->tienePermiso('cobranza.register'))
                    <div class="mb-3" id="div_monto_input">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold text-muted small m-0">2. ¿Cuánto dinero entregó? ($)</label>
                            <button type="button" class="btn btn-xs btn-primary rounded-pill px-2 py-1 fw-bold" id="btn_atajo_cuota" onclick="aplicarCuotaExacta()">
                                Cuota exacta: $0.00
                            </button>
                        </div>
                        <input type="number" step="0.01" inputmode="decimal" id="modal_input_monto" class="form-control form-control-lg border-2 border-success text-success fw-bold fs-4" placeholder="0.00" oninput="actualizarVistaPreviaSaldo()">
                        <div class="d-flex justify-content-between mt-1 small">
                            <span class="text-muted">Nuevo saldo después del abono:</span>
                            <strong class="text-dark" id="lbl_nuevo_saldo_previo">$0.00</strong>
                        </div>
                    </div>
                @endif

                <div class="mb-0">
                    <label class="form-label fw-bold text-muted small">Nota rápida (opcional):</label>
                    <input type="text" id="modal_input_obs" class="form-control border-2" placeholder="Ej. Abonó completo, o pidió pasar el viernes">
                </div>
            </div>

            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-3 fw-bold" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success rounded-3 px-4 py-2 fw-bold shadow-sm flex-grow-1" id="btn_guardar_cobro" onclick="guardarCobroLocal()">
                    <i class="bi bi-check-circle-fill me-1"></i> Confirmar y Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let db;
    let ventaActiva = null;
    let clienteActivo = null;
    let saldoActivo = 0;
    let cuotaActiva = 0;
    let guardandoCobro = false;
    let sincronizandoAhora = false;

    const puedeCobrar = @json(auth()->user()->tienePermiso('cobranza.register'));
    const cuentasHoySrv = @json($cuentasHoy ?? []);
    const cuentasAtrasadasSrv = @json($cuentasAtrasadas ?? []);

    const cuentasServidor = [
        ...cuentasHoySrv.map(c => ({ ...c, _grupo: 'hoy' })),
        ...cuentasAtrasadasSrv.map(c => ({ ...c, _grupo: 'atrasados' }))
    ];

    function generarUuidSimple() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            const r = Math.random() * 16 | 0;
            const v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }

    window.addEventListener('online', function() {
        actualizarPanelEstado();
        sincronizarAbonosManual(true);
    });
    window.addEventListener('offline', actualizarPanelEstado);

    const request = indexedDB.open("MueblesEspinosaCobrosDB", 6);

    request.onupgradeneeded = function(e) {
        db = e.target.result;
        if (db.objectStoreNames.contains("cobros_pendientes")) {
            db.deleteObjectStore("cobros_pendientes");
        }
        db.createObjectStore("cobros_pendientes", { keyPath: "venta_id" });

        if (!db.objectStoreNames.contains("ruta_cache")) {
            db.createObjectStore("ruta_cache", { keyPath: "id" });
        }
    };

    request.onsuccess = function(e) {
        db = e.target.result;
        inicializarModuloRuta();
        actualizarPanelEstado();
    };

    request.onerror = function(e) {
        console.error("Error al abrir IndexedDB:", e.target.error);
    };

    function inicializarModuloRuta() {
        if (navigator.onLine && Array.isArray(cuentasServidor)) {
            const tx = db.transaction(["ruta_cache"], "readwrite");
            tx.objectStore("ruta_cache").put({
                id: "cuentas_ruta",
                datos: cuentasServidor,
                actualizado_en: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
            });
            tx.oncomplete = function() {
                renderizarListaClientes(cuentasServidor);
            };
        } else {
            const tx = db.transaction(["ruta_cache"], "readonly");
            const req = tx.objectStore("ruta_cache").get("cuentas_ruta");
            req.onsuccess = function() {
                if (req.result && req.result.datos) {
                    renderizarListaClientes(req.result.datos);
                } else {
                    document.getElementById('contenedor_hoy').innerHTML = `
                        <div class="col-12 text-center py-5 text-muted bg-white rounded-4 shadow-sm">
                            <i class="bi bi-wifi-off fs-1 d-block mb-2 text-danger"></i>
                            <h6 class="fw-bold text-dark">Aún no se descarga tu ruta</h6>
                            <p class="small mb-0">Conéctate 10 segundos a internet o Wi-Fi y recarga esta pantalla para guardar tus clientes en el teléfono.</p>
                        </div>`;
                }
            };
        }
    }

    function actualizarPanelEstado() {
        if (!db) return;
        const tx = db.transaction(["cobros_pendientes"], "readonly");
        const getAllReq = tx.objectStore("cobros_pendientes").getAll();

        getAllReq.onsuccess = function() {
            const pendientes = getAllReq.result || [];
            const totalPendientes = pendientes.length;
            const dineroOffline = pendientes.reduce((acc, item) => acc + parseFloat(item.monto || 0), 0);

            const bannerBg = document.getElementById('banner_estado_bg');
            const icono = document.getElementById('icono_estado_red');
            const titulo = document.getElementById('titulo_estado_red');
            const subtitulo = document.getElementById('subtitulo_estado_red');
            const btnSubir = document.getElementById('btn_subir_pendientes');
            const badgeBtn = document.getElementById('badge_pendientes_btn');

            document.getElementById('resumen_dinero_hoy').innerText = '$' + dineroOffline.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('resumen_detalle_sync').innerText = totalPendientes === 0
                ? 'Todo enviado al servidor'
                : `${totalPendientes} cobro(s) en teléfono por subir`;

            if (badgeBtn) badgeBtn.innerText = totalPendientes;

            if (!navigator.onLine) {
                bannerBg.style.backgroundColor = '#fef2f2';
                icono.className = 'bi bi-wifi-off fs-3 text-danger';
                titulo.innerText = 'Sin Internet (Modo Seguro Offline)';
                subtitulo.innerText = totalPendientes > 0
                    ? `Tienes ${totalPendientes} cobro(s) guardados aquí. Se subirán solos al volver la señal.`
                    : 'No te preocupes: cobra normal, todo se guarda seguro en tu teléfono.';
                btnSubir.classList.add('d-none');
            } else if (totalPendientes > 0) {
                bannerBg.style.backgroundColor = '#fffbeb';
                icono.className = 'bi bi-exclamation-triangle-fill fs-3 text-warning';
                titulo.innerText = `Tienes ${totalPendientes} cobro(s) pendientes por subir`;
                subtitulo.innerText = 'Ya tienes señal. Presiona el botón para guardarlos en el servidor.';
                btnSubir.classList.remove('d-none');
            } else {
                bannerBg.style.backgroundColor = '#ecfdf5';
                icono.className = 'bi bi-cloud-check-fill fs-3 text-success';
                titulo.innerText = 'Con Internet • Todo sincronizado';
                subtitulo.innerText = 'Tu ruta ya está guardada en el teléfono por si pierdes señal.';
                btnSubir.classList.add('d-none');
            }
        };
    }

    function renderizarListaClientes(listaCuentas) {
        const contenedorHoy = document.getElementById('contenedor_hoy');
        const contenedorAtrasados = document.getElementById('contenedor_atrasados');
        const contenedorCubiertos = document.getElementById('contenedor_cubiertos');

        contenedorHoy.innerHTML = '';
        contenedorAtrasados.innerHTML = '';
        contenedorCubiertos.innerHTML = '';

        const tx = db.transaction(["cobros_pendientes"], "readonly");
        const getAllReq = tx.objectStore("cobros_pendientes").getAll();

        getAllReq.onsuccess = function() {
            const cobrosLocales = {};
            getAllReq.result.forEach(item => {
                cobrosLocales[String(item.venta_id)] = item;
            });

            let countHoy = 0;
            let countAtrasados = 0;
            let countCubiertos = 0;

            listaCuentas.forEach(cta => {
                const ventaIdStr = String(cta.venta_id || cta.id || '');
                const local = cobrosLocales[ventaIdStr];
                const yaSincronizadoHoy = Boolean(cta._visitado && !local);
                const estaCubierto = Boolean(local || cta._visitado);
                const esAtrasado = (cta._grupo === 'atrasados');
                const diasAtraso = parseInt(cta.dias_atraso || 0);

                let statusMostrar = 'Toca Hoy';
                let badgeClass = 'bg-primary bg-opacity-10 text-primary border-primary';

                if (local) {
                    statusMostrar = local.status === 'Cobrado'
                        ? `Cobrado $${parseFloat(local.monto).toFixed(2)} (En teléfono)`
                        : `${local.status.replace('_', ' ')} (En teléfono)`;
                    badgeClass = 'bg-warning text-dark border-warning';
                } else if (yaSincronizadoHoy) {
                    statusMostrar = 'Cobro Registrado Hoy ✓';
                    badgeClass = 'bg-success text-white border-success';
                } else if (esAtrasado) {
                    statusMostrar = `Atrasado ${diasAtraso} ${diasAtraso === 1 ? 'día' : 'días'}`;
                    badgeClass = 'bg-danger bg-opacity-10 text-danger border-danger';
                }

                const folio = cta.venta_id_legacy || cta.folio || 'S/F';
                const nombreSeguro = (cta.cliente_nombre || 'Cliente').replace(/'/g, "\\'");
                const searchData = `${cta.cliente_nombre || ''} ${folio} ${cta.colonia || ''} ${cta.calle || ''} ${cta.ciudad || ''}`.toLowerCase();
                const telLimpio = (cta.telefono || '').replace(/\D/g, '');

                // CANDADO VISUAL: Si ya se subió al servidor hoy, bloquear nuevo cobro desde móvil
                const botonAccionHtml = yaSincronizadoHoy
                    ? `<button type="button" class="btn btn-success w-100 rounded-3 fw-bold py-2 opacity-75" disabled>
                           <i class="bi bi-lock-fill me-1"></i> Ya registrado en servidor (Bloqueado)
                       </button>`
                    : `<button type="button" class="btn ${local ? 'btn-outline-warning text-dark' : 'btn-success'} w-100 rounded-3 fw-bold py-2 shadow-sm"
                           onclick="abrirModalRegistrarCobro('${ventaIdStr}', '${cta.cliente_id || ''}', '${nombreSeguro}', '${folio}', '${cta.saldo_restante}', '${cta.pago_cuota}')">
                           <i class="bi bi-cash-coin me-1"></i> ${local ? 'Corregir antes de subir' : (puedeCobrar ? 'Cobrar / Registrar Visita' : 'Registrar Visita')}
                       </button>`;

                const htmlCard = `
                    <div class="col-12 tarjeta-ruta-movil" id="card_venta_${ventaIdStr}" data-search="${searchData}">
                        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <span class="badge bg-dark rounded-pill mb-1">Vta #${folio}</span>
                                    <h6 class="fw-bold text-dark m-0">${cta.cliente_nombre || 'SIN CLIENTE ASIGNADO'}</h6>
                                </div>
                                <span class="badge ${badgeClass} border rounded-pill px-2 py-1 small">
                                    ${statusMostrar}
                                </span>
                            </div>

                            <div class="small text-muted mb-2">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i> ${cta.calle || 'Sin calle'}${cta.colonia ? ', Col. ' + cta.colonia : ''}${cta.ciudad ? ' — ' + cta.ciudad : ''}
                            </div>

                            ${telLimpio ? `
                                <div class="d-flex gap-2 mb-2">
                                    <a href="tel:${telLimpio}" class="btn btn-sm btn-light border rounded-3 px-2 py-1 small fw-semibold text-dark">
                                        <i class="bi bi-telephone-fill text-success me-1"></i> Llamar
                                    </a>
                                    <a href="https://wa.me/52${telLimpio}" target="_blank" class="btn btn-sm btn-light border rounded-3 px-2 py-1 small fw-semibold text-dark">
                                        <i class="bi bi-whatsapp text-success me-1"></i> WhatsApp
                                    </a>
                                </div>
                            ` : ''}

                            ${cta.nota_cobranza ? `<div class="alert alert-warning py-1 px-2 small mb-2 rounded-3"><i class="bi bi-chat-left-text me-1"></i>${cta.nota_cobranza}</div>` : ''}

                            <div class="p-2 bg-light rounded-3 d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <small class="text-muted d-block fw-bold" style="font-size: 0.72rem;">SALDO RESTANTE</small>
                                    <strong class="text-danger fs-6">$${parseFloat(cta.saldo_restante || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted d-block fw-bold" style="font-size: 0.72rem;">CUOTA SUGERIDA</small>
                                    <strong class="text-primary fs-6">$${parseFloat(cta.pago_cuota || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong>
                                </div>
                            </div>

                            ${botonAccionHtml}
                        </div>
                    </div>
                `;

                if (estaCubierto) {
                    contenedorCubiertos.innerHTML += htmlCard;
                    countCubiertos++;
                } else if (esAtrasado) {
                    contenedorAtrasados.innerHTML += htmlCard;
                    countAtrasados++;
                } else {
                    contenedorHoy.innerHTML += htmlCard;
                    countHoy++;
                }
            });

            document.getElementById('cnt_hoy').innerText = countHoy;
            document.getElementById('cnt_atrasados').innerText = countAtrasados;
            document.getElementById('cnt_cubiertos').innerText = countCubiertos;
            document.getElementById('resumen_avance_visitas').innerText = `${countCubiertos} / ${listaCuentas.length}`;

            if (countHoy === 0) {
                contenedorHoy.innerHTML = `<div class="col-12 text-center py-4 text-success fw-bold bg-white rounded-4 shadow-sm"><i class="bi bi-check-circle-fill fs-2 d-block mb-2"></i>¡Terminaste tus cobros de hoy!</div>`;
            }
            if (countAtrasados === 0) {
                contenedorAtrasados.innerHTML = `<div class="col-12 text-center py-4 text-muted bg-white rounded-4 shadow-sm">No tienes cuentas atrasadas pendientes.</div>`;
            }
            if (countCubiertos === 0) {
                contenedorCubiertos.innerHTML = `<div class="col-12 text-center py-4 text-muted bg-white rounded-4 shadow-sm">Aquí aparecerán las visitas que vayas registrando.</div>`;
            }

            filtrarTarjetasMovil();
            actualizarPanelEstado();
        };
    }

    function filtrarTarjetasMovil() {
        const input = document.getElementById('input_buscar_ruta_movil');
        const btnLimpiar = document.getElementById('btn_limpiar_busqueda_movil');
        const q = (input?.value || '').toLowerCase().trim();

        if (btnLimpiar) btnLimpiar.classList.toggle('d-none', q.length === 0);

        document.querySelectorAll('.tarjeta-ruta-movil').forEach(card => {
            const texto = card.getAttribute('data-search') || '';
            card.style.display = texto.includes(q) ? '' : 'none';
        });
    }

    function limpiarBusquedaMovil() {
        const input = document.getElementById('input_buscar_ruta_movil');
        if (input) {
            input.value = '';
            filtrarTarjetasMovil();
        }
    }

    function seleccionarStatusVisita(status) {
        document.getElementById('modal_select_status').value = status;
        document.querySelectorAll('.btn-opcion-visita').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-status') === status);
        });

        const divMonto = document.getElementById('div_monto_input');
        if (!divMonto) return;

        if (status === 'Cobrado') {
            divMonto.style.display = 'block';
            aplicarCuotaExacta();
        } else {
            divMonto.style.display = 'none';
            const inputMonto = document.getElementById('modal_input_monto');
            if (inputMonto) inputMonto.value = '0.00';
        }
    }

    function aplicarCuotaExacta() {
        const inputMonto = document.getElementById('modal_input_monto');
        if (inputMonto) {
            const sugerido = Math.min(saldoActivo, cuotaActiva > 0 ? cuotaActiva : saldoActivo);
            inputMonto.value = sugerido.toFixed(2);
            actualizarVistaPreviaSaldo();
        }
    }

    function actualizarVistaPreviaSaldo() {
        const inputMonto = document.getElementById('modal_input_monto');
        const lblNuevo = document.getElementById('lbl_nuevo_saldo_previo');
        if (!inputMonto || !lblNuevo) return;

        const abono = parseFloat(inputMonto.value || 0);
        const restante = Math.max(0, saldoActivo - abono);
        lblNuevo.innerText = '$' + restante.toFixed(2);
        lblNuevo.className = restante === 0 ? 'fw-bold text-success' : 'fw-bold text-dark';
    }

    function abrirModalRegistrarCobro(ventaId, clienteId, nombreCliente, folio, saldoRestante, montoSugerido) {
        guardandoCobro = false;
        ventaActiva = ventaId;
        clienteActivo = clienteId;
        saldoActivo = parseFloat(saldoRestante || 0);
        cuotaActiva = parseFloat(montoSugerido || 0);

        document.getElementById('lbl_modal_folio').innerText = `Vta #${folio}`;
        document.getElementById('lbl_modal_cliente').innerText = nombreCliente;
        document.getElementById('lbl_modal_saldo_actual').innerText = '$' + saldoActivo.toFixed(2);
        document.getElementById('modal_input_obs').value = '';

        const btnCuota = document.getElementById('btn_atajo_cuota');
        if (btnCuota) {
            btnCuota.innerText = `Cuota exacta: $${cuotaActiva.toFixed(2)}`;
        }

        seleccionarStatusVisita(puedeCobrar ? 'Cobrado' : 'No_Encontrado');

        const modalElement = document.getElementById('modalCapturaCobro');
        bootstrap.Modal.getOrCreateInstance(modalElement).show();
    }

    function guardarCobroLocal() {
        // CANDADO 1: Evita doble toque táctil simultáneo
        if (guardandoCobro) return;

        const status = document.getElementById('modal_select_status').value;
        const inputMonto = document.getElementById('modal_input_monto');
        const monto = (status === 'Cobrado' && puedeCobrar && inputMonto)
            ? Math.round((parseFloat(inputMonto.value || 0) + Number.EPSILON) * 100) / 100
            : 0;

        if (status === 'Cobrado') {
            if (monto <= 0) {
                alert('⚠️ Por favor escribe cuánto dinero entregó el cliente.');
                return;
            }
            // CANDADO 2: No permitir abonos mayores al saldo restante
            if (monto > saldoActivo + 0.01) {
                alert(`⚠️ El monto ingresado ($${monto.toFixed(2)}) es MAYOR al saldo restante ($${saldoActivo.toFixed(2)}). Verifica la cantidad.`);
                inputMonto.focus();
                return;
            }
            // CANDADO 3: Confirmar explícitamente si teclearon un monto distinto a la cuota sugerida
            const cuotaSugerida = Math.min(saldoActivo, cuotaActiva > 0 ? cuotaActiva : saldoActivo);
            if (Math.abs(monto - cuotaSugerida) >= 0.01) {
                const ok = confirm(`⚠️ La cuota normal es $${cuotaSugerida.toFixed(2)}, pero ingresaste $${monto.toFixed(2)}.\n\n¿Confirmas que recibiste $${monto.toFixed(2)}?`);
                if (!ok) {
                    inputMonto.focus();
                    return;
                }
            }
        }

        guardandoCobro = true;
        const btn = document.getElementById('btn_guardar_cobro');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

        const obs = document.getElementById('modal_input_obs').value;
        const ahora = new Date();
        const fechaFormateada = ahora.getFullYear() + '-' +
            String(ahora.getMonth() + 1).padStart(2, '0') + '-' +
            String(ahora.getDate()).padStart(2, '0') + ' ' +
            String(ahora.getHours()).padStart(2, '0') + ':' +
            String(ahora.getMinutes()).padStart(2, '0') + ':' +
            String(ahora.getSeconds()).padStart(2, '0');

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const coords = position.coords.latitude + ',' + position.coords.longitude;
                    finalizarGuardadoLocal(status, monto, obs, fechaFormateada, coords);
                },
                function() {
                    finalizarGuardadoLocal(status, monto, obs, fechaFormateada, null);
                },
                { enableHighAccuracy: true, timeout: 4000 }
            );
        } else {
            finalizarGuardadoLocal(status, monto, obs, fechaFormateada, null);
        }
    }

    function finalizarGuardadoLocal(status, monto, obs, fechaFormateada, gpsCoords) {
        const btn = document.getElementById('btn_guardar_cobro');

        if (!ventaActiva) {
            guardandoCobro = false;
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Confirmar y Guardar';
            }
            alert('No se detectó la venta seleccionada. Cierra y vuelve a abrir el cliente.');
            return;
        }

        const txCheck = db.transaction(["cobros_pendientes"], "readonly");
        const reqExistente = txCheck.objectStore("cobros_pendientes").get(String(ventaActiva));

        reqExistente.onsuccess = function() {
            const previo = reqExistente.result;
            // Reutiliza el mismo offline_uuid si está corrigiendo un cobro aún no sincronizado
            const uuidUsar = (previo && previo.offline_uuid) ? previo.offline_uuid : generarUuidSimple();

            const registro = {
                venta_id: String(ventaActiva),
                offline_uuid: uuidUsar,
                cliente_id: clienteActivo ? String(clienteActivo) : null,
                monto: monto,
                status: status,
                observaciones: obs,
                fecha_local: fechaFormateada,
                coordenadas_gps: gpsCoords
            };

            try {
                const tx = db.transaction(["cobros_pendientes", "ruta_cache"], "readwrite");
                tx.objectStore("cobros_pendientes").put(registro);

                const storeCache = tx.objectStore("ruta_cache");
                const reqCache = storeCache.get("cuentas_ruta");

                reqCache.onsuccess = function() {
                    if (reqCache.result && reqCache.result.datos) {
                        let listaActual = reqCache.result.datos;
                        let cuenta = listaActual.find(c => String(c.venta_id) === String(ventaActiva));
                        if (cuenta) {
                            cuenta._visitado = true;
                            cuenta._status_local = status;
                            storeCache.put({ id: "cuentas_ruta", datos: listaActual });
                        }
                    }
                };

                tx.onerror = function(ev) {
                    guardandoCobro = false;
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Confirmar y Guardar';
                    }
                    alert('Error al guardar localmente: ' + (ev.target.error?.message || 'Error IndexedDB'));
                };

                tx.oncomplete = function() {
                    guardandoCobro = false;
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Confirmar y Guardar';
                    }

                    const modalEl = document.getElementById('modalCapturaCobro');
                    const modalInst = bootstrap.Modal.getInstance(modalEl);
                    if (modalInst) modalInst.hide();

                    const txRead = db.transaction(["ruta_cache"], "readonly");
                    const reqRead = txRead.objectStore("ruta_cache").get("cuentas_ruta");
                    reqRead.onsuccess = function() {
                        if (reqRead.result && reqRead.result.datos) {
                            renderizarListaClientes(reqRead.result.datos);
                        }
                    };

                    if (navigator.onLine) {
                        sincronizarAbonosManual(true);
                    } else if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Guardado en el teléfono (Sin internet)',
                            showConfirmButton: false,
                            timer: 2500
                        });
                    }
                };
            } catch (err) {
                guardandoCobro = false;
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Confirmar y Guardar';
                }
                alert('Error inesperado al guardar: ' + err.message);
            }
        };
    }

    function sincronizarAbonosManual(silencioso = false) {
        if (sincronizandoAhora) return;

        if (!navigator.onLine) {
            if (!silencioso && typeof Swal !== 'undefined') {
                Swal.fire('Sin Internet', 'Tus cobros están seguros en el teléfono. Se subirán solos cuando recuperes señal.', 'info');
            }
            return;
        }

        if (!db) return;

        const tx = db.transaction(["cobros_pendientes"], "readonly");
        const getAllReq = tx.objectStore("cobros_pendientes").getAll();

        getAllReq.onsuccess = function() {
            const abonosPendientes = getAllReq.result;

            if (!abonosPendientes || abonosPendientes.length === 0) {
                if (!silencioso && typeof Swal !== 'undefined') {
                    Swal.fire('Todo al día', 'No hay cobros pendientes por subir.', 'success');
                }
                return;
            }

            sincronizandoAhora = true;

            if (!silencioso && typeof mostrarCargando === 'function') {
                mostrarCargando('Subiendo cobros...', 'Guardando ' + abonosPendientes.length + ' registro(s) en el servidor.');
            }

            fetch(`{{ route('cobrador.sincronizar') }}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(abonosPendientes)
            })
            .then(async response => {
                const isJson = response.headers.get('content-type')?.includes('application/json');
                const data = isJson ? await response.json() : null;
                if (!response.ok) {
                    throw new Error((data && data.message) || response.statusText);
                }
                return data;
            })
            .then(data => {
                sincronizandoAhora = false;
                if (typeof ocultarCargando === 'function') ocultarCargando();

                if (data && (data.status === 'success' || data.success)) {
                    const transaction = db.transaction(["cobros_pendientes", "ruta_cache"], "readwrite");
                    transaction.objectStore("cobros_pendientes").clear();
                    transaction.objectStore("ruta_cache").delete("cuentas_ruta");

                    transaction.oncomplete = function() {
                        actualizarPanelEstado();
                        const avisoDuplicados = (data.duplicados && data.duplicados > 0)
                            ? ` (${data.duplicados} duplicado(s) bloqueados)`
                            : '';

                        if (!silencioso) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire('¡Listo!', 'Todos tus cobros se subieron al servidor.' + avisoDuplicados, 'success').then(() => {
                                    window.location.reload();
                                });
                            } else {
                                window.location.reload();
                            }
                        } else {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'Cobro guardado en el servidor ✓' + avisoDuplicados,
                                    showConfirmButton: false,
                                    timer: 1200
                                });
                            }
                            setTimeout(() => window.location.reload(), 1200);
                        }
                    };
                } else if (!silencioso) {
                    alert('Atención: ' + (data.message || 'No se pudo completar la sincronización.'));
                }
            })
            .catch(err => {
                sincronizandoAhora = false;
                if (typeof ocultarCargando === 'function') ocultarCargando();
                console.error('Detalle sincronización:', err);
                if (!silencioso && typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'No se pudo subir aún',
                        html: `Tus cobros siguen seguros en el teléfono.<br><small class="text-muted d-block mt-2">Detalle: ${err.message}</small>`
                    });
                }
            });
        };
    }
</script>
@endsection