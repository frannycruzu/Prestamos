<?php
require_once __DIR__ . '/../config/auth.php';
requerirSesionPagina();
$ventana = "Renovaciones";
$tituloPagina = $ventana . " | CrediGest";
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <?php include("../head.php") ?>
</head>

<body class="bg-light">
    <div class="d-flex vh-100">
        <?php include("../bar.php"); ?>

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
                    <div class="encabezado-pagina d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold"><i class="fas fa-sync-alt text-primary me-2"></i>Renovación de Préstamos</h4>
                            <small class="text-muted">Salde un préstamo activo con uno nuevo y, si quiere, entregue dinero adicional al cliente.</small>
                        </div>
                    </div>

                    <!-- Indicadores -->
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-lg-3">
                            <div class="card shadow-sm border-0 border-start border-4 border-primary h-100">
                                <div class="card-body py-2">
                                    <small class="text-muted">Préstamos activos</small>
                                    <h4 class="mb-0 fw-bold" id="kpi_activos">0</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card shadow-sm border-0 border-start border-4 border-success h-100">
                                <div class="card-body py-2">
                                    <small class="text-muted">Al día (sin atraso)</small>
                                    <h4 class="mb-0 fw-bold text-success" id="kpi_al_dia">0</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card shadow-sm border-0 border-start border-4 border-info h-100">
                                <div class="card-body py-2">
                                    <small class="text-muted">Renovados este mes</small>
                                    <h4 class="mb-0 fw-bold text-info" id="kpi_mes">0</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card shadow-sm border-0 border-start border-4 border-warning h-100">
                                <div class="card-body py-2">
                                    <small class="text-muted">Saldo renovado este mes</small>
                                    <h4 class="mb-0 fw-bold text-warning" id="kpi_monto_mes">RD$ 0.00</h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabElegibles" type="button" role="tab">
                                <i class="fas fa-list-check me-1"></i>Préstamos para renovar
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabHistorial" type="button" role="tab">
                                <i class="fas fa-history me-1"></i>Historial de renovaciones
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- PRÉSTAMOS ACTIVOS -->
                        <div class="tab-pane fade show active" id="tabElegibles" role="tabpanel">
                            <div class="card shadow-sm mb-3">
                                <div class="card-body">
                                    <div class="row g-3 align-items-end">
                                        <div class="col-12 col-md-5">
                                            <label for="filtroRenovacion" class="form-label fw-semibold">Buscar</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                <input type="search" id="filtroRenovacion" class="form-control" placeholder="Cliente, cédula o número de préstamo...">
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label for="filtroAtraso" class="form-label fw-semibold">Situación</label>
                                            <select id="filtroAtraso" class="form-select">
                                                <option value="">Todos</option>
                                                <option value="al_dia">Al día</option>
                                                <option value="atraso">Con atraso</option>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label for="filtroAvance" class="form-label fw-semibold">Avance mínimo</label>
                                            <select id="filtroAvance" class="form-select">
                                                <option value="0">Cualquiera</option>
                                                <option value="25">25% pagado</option>
                                                <option value="50">50% pagado</option>
                                                <option value="75">75% pagado</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-2 d-grid">
                                            <button type="button" id="btnLimpiarRenovacion" class="btn btn-outline-secondary">
                                                <i class="fas fa-eraser me-1"></i>Limpiar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <table class="table table-hover align-middle w-100 text-nowrap" id="tablaElegibles">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Préstamo</th>
                                                <th>Cliente</th>
                                                <th class="text-end">Monto original</th>
                                                <th class="text-end">Capital pendiente</th>
                                                <th>Avance</th>
                                                <th class="text-center">Situación</th>
                                                <th class="text-end">Saldo para renovar</th>
                                                <th class="text-end">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- HISTORIAL -->
                        <div class="tab-pane fade" id="tabHistorial" role="tabpanel">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <table class="table table-hover align-middle w-100 text-nowrap" id="tablaHistorial">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Fecha</th>
                                                <th>Cliente</th>
                                                <th class="text-center">Préstamo anterior</th>
                                                <th class="text-center">Préstamo nuevo</th>
                                                <th class="text-end">Saldo renovado</th>
                                                <th class="text-end">Monto nuevo</th>
                                                <th class="text-end">Entregado al cliente</th>
                                                <th>Usuario</th>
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

    <!-- MODAL: LIQUIDACIÓN -->
    <div class="modal fade" id="modalLiquidacion" tabindex="-1" aria-labelledby="tituloLiquidacion" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="tituloLiquidacion"><i class="fas fa-file-invoice-dollar me-2"></i>Liquidación</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="cuerpoLiquidacion"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <a href="#" class="btn btn-primary" id="btnIrRenovar"><i class="fas fa-sync-alt me-1"></i>Renovar préstamo</a>
                </div>
            </div>
        </div>
    </div>

    <?php include("../scripts.php"); ?>
    <script src="../src/js/renovaciones.js?v=20261215"></script>
</body>

</html>
