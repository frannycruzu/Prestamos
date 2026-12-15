<?php
require_once __DIR__ . '/../config/auth.php';
requerirSesionPagina();

$ventana = "Historial de Recibos";
$tituloPagina = $ventana . " | CrediGest";
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <?php include '../head.php'; ?>
</head>

<body class="bg-light">

    <div class="d-flex vh-100">
        <?php include '../bar.php'; ?>

        <div class="flex-grow-1 d-flex flex-column overflow-hidden" style="min-width: 0;">

            <header class="navbar navbar-light bg-white border-bottom px-3 px-md-4 py-2 shadow-sm flex-shrink-0">
                <div class="d-flex align-items-center" style="min-width: 0;">
                    <button type="button" class="btn btn-outline-secondary btn-sm me-3" id="btnToggleSidebar" aria-label="Mostrar u ocultar menú">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h5 class="mb-0 fw-semibold text-secondary" id="tituloModuloActual"><?= $ventana ?></h5>
                </div>
                <div class="text-muted small d-none d-md-block text-nowrap">
                    <i class="far fa-calendar-alt me-1"></i> <span id="fechaActual"></span>
                </div>
            </header>

            <main class="p-3 p-md-4 flex-grow-1 overflow-y-auto" id="contenedorVistas">
                <div class="contenedor">
                    <div class="container-fluid">

                        <!-- ENCABEZADO -->
                        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 encabezado-pagina">
                            <div>
                                <h4 class="mb-0 fw-bold text-dark">
                                    <i class="fa-solid fa-receipt text-primary me-2"></i>Historial General de Recibos
                                </h4>
                                <small class="text-muted">Consulte los cobros realizados, filtre por fechas y reimprima comprobantes</small>
                            </div>
                            <a href="cobrosPrestamos.php" class="btn btn-success btn-sm fw-semibold">
                                <i class="fa-solid fa-cash-register me-1"></i> Ir a Ventanilla de Cobros
                            </a>
                        </div>

                        <!-- TARJETAS RESUMEN DE RECAUDACIÓN (FILTRADO ACTUAL) -->
                        <div class="row g-2 mb-3">
                            <div class="col-6 col-lg-3">
                                <div class="card border-0 shadow-sm border-start border-success border-4">
                                    <div class="card-body py-2 px-3">
                                        <small class="text-muted d-block fw-semibold">Total Recaudado</small>
                                        <h5 class="mb-0 fw-bold text-success" id="kpiTotalRecaudado">RD$ 0.00</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="card border-0 shadow-sm border-start border-primary border-4">
                                    <div class="card-body py-2 px-3">
                                        <small class="text-muted d-block fw-semibold">Capital Recuperado</small>
                                        <h5 class="mb-0 fw-bold text-primary" id="kpiTotalCapital">RD$ 0.00</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="card border-0 shadow-sm border-start border-info border-4">
                                    <div class="card-body py-2 px-3">
                                        <small class="text-muted d-block fw-semibold">Intereses + Seg./G.C.</small>
                                        <h5 class="mb-0 fw-bold text-dark" id="kpiTotalInteresOtros">RD$ 0.00</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="card border-0 shadow-sm border-start border-danger border-4">
                                    <div class="card-body py-2 px-3">
                                        <small class="text-muted d-block fw-semibold">Moras Cobradas</small>
                                        <h5 class="mb-0 fw-bold text-danger" id="kpiTotalMora">RD$ 0.00</h5>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- BARRA DE FILTROS + BUSCADOR PERSONALIZADO -->
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-body py-2 px-3">
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-lg-4">
                                        <label for="buscadorRecibos" class="form-label small fw-bold text-muted mb-1">Búsqueda Rápida</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-primary"></i></span>
                                            <input type="text" class="form-control" id="buscadorRecibos" placeholder="# Recibo, # Préstamo, cédula, cliente o cajero...">
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2">
                                        <label for="filtroFechaDesde" class="form-label small fw-bold text-muted mb-1">Desde</label>
                                        <input type="date" class="form-control form-control-sm" id="filtroFechaDesde" value="<?= date('Y-m-01') ?>">
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2">
                                        <label for="filtroFechaHasta" class="form-label small fw-bold text-muted mb-1">Hasta</label>
                                        <input type="date" class="form-control form-control-sm" id="filtroFechaHasta" value="<?= date('Y-m-d') ?>">
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2">
                                        <label for="filtroEstadoRecibo" class="form-label small fw-bold text-muted mb-1">Estado</label>
                                        <select class="form-select form-select-sm" id="filtroEstadoRecibo">
                                            <option value="">Todos</option>
                                            <option value="1" selected>Válidos</option>
                                            <option value="0">Anulados</option>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 d-flex gap-1">
                                        <button type="button" class="btn btn-primary btn-sm w-100" id="btnFiltrarRecibos">
                                            <i class="fa-solid fa-filter me-1"></i> Filtrar
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpiarFiltrosRecibos" title="Ver todos sin límite de fecha">
                                            <i class="fa-solid fa-rotate-left"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TABLA DATATABLE DE RECIBOS -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-3">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle w-100 small" id="dtRecibos" style="cursor: pointer;">
                                        <thead class="table-light">
                                            <tr>
                                                <th># Recibo</th>
                                                <th>Fecha</th>
                                                <th># Préstamo</th>
                                                <th>Cliente</th>
                                                <th>Tipo Pago</th>
                                                <th>Forma Pago</th>
                                                <th class="text-end">Monto</th>
                                                <th class="text-end">Bal. Posterior</th>
                                                <th class="text-center">Estado</th>
                                                <th class="text-center">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- MODAL: DETALLE CONTABLE Y CUOTAS AFECTADAS DEL RECIBO -->
    <div class="modal fade" id="modalDetalleRecibo" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white py-2">
                    <h6 class="modal-title">
                        <i class="fa-solid fa-file-invoice text-info me-2"></i>
                        Detalle del Recibo #<span id="det_numero_recibo">-</span>
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 small bg-light p-2 rounded border mb-3">
                        <div class="col-md-6">
                            <div><strong>Cliente:</strong> <span id="det_cliente">-</span> (<span id="det_cedula">-</span>)</div>
                            <div><strong>Préstamo:</strong> #<span id="det_prestamo">-</span></div>
                            <div><strong>Cajero:</strong> <span id="det_cajero">-</span></div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <div><strong>Fecha:</strong> <span id="det_fecha">-</span></div>
                            <div><strong>Concepto:</strong> <span id="det_tipo_pago">-</span> (<span id="det_forma_pago">-</span>)</div>
                            <div><strong>Total Recibo:</strong> <span class="text-success fw-bold fs-6" id="det_monto_total">RD$ 0.00</span></div>
                        </div>
                    </div>

                    <!-- Desglose en los 5 rubros -->
                    <div class="row row-cols-2 row-cols-sm-3 row-cols-md-5 text-center g-2 small mb-3">
                        <div class="col"><div class="border rounded py-1 bg-white h-100">
                            <span class="text-muted d-block">1. Seguro</span>
                            <strong id="det_seguro">RD$ 0.00</strong>
                        </div></div>
                        <div class="col"><div class="border rounded py-1 bg-white h-100">
                            <span class="text-muted d-block">2. G. Cierre</span>
                            <strong id="det_gasto_cierre">RD$ 0.00</strong>
                        </div></div>
                        <div class="col"><div class="border rounded py-1 bg-white h-100">
                            <span class="text-muted d-block">3. Mora</span>
                            <strong class="text-danger" id="det_mora">RD$ 0.00</strong>
                        </div></div>
                        <div class="col"><div class="border rounded py-1 bg-white h-100">
                            <span class="text-muted d-block">4. Interés</span>
                            <strong id="det_interes">RD$ 0.00</strong>
                        </div></div>
                        <div class="col"><div class="border rounded py-1 bg-white h-100">
                            <span class="text-muted d-block">5. Capital</span>
                            <strong class="text-primary" id="det_capital">RD$ 0.00</strong>
                        </div></div>
                    </div>

                    <h6 class="fw-bold small text-secondary mb-2">Cuotas Afectadas en este Pago</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle w-100 small" id="dtCuotasReciboDetalle">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center"># Cuota</th>
                                    <th>Vencimiento</th>
                                    <th class="text-end">Seguro</th>
                                    <th class="text-end">G. Cierre</th>
                                    <th class="text-end">Mora</th>
                                    <th class="text-end">Interés</th>
                                    <th class="text-end">Capital</th>
                                    <th class="text-center">Estado Cuota</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer py-2 flex-wrap">
                    <a href="#" target="_blank" class="btn btn-dark btn-sm" id="btnReimprimirPOS">
                        <i class="fa-solid fa-print me-1"></i> Reimprimir POS 80mm
                    </a>
                    <a href="#" target="_blank" class="btn btn-outline-primary btn-sm" id="btnReimprimirA4">
                        <i class="fa-solid fa-file-pdf me-1"></i> Reimprimir A4
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <?php include '../scripts.php'; ?>
    <script src="../src/js/consultarRecibos.js?v=<?= APP_VERSION ?>"></script>
</body>

</html>