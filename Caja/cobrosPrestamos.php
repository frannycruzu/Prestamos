<?php
require_once __DIR__ . '/../config/auth.php';
requerirSesionPagina();
$ventana = "Cobro de Cuotas";
$tituloPagina = $ventana . " | CrediGest";
// Si viene desde el Resumen General (?prestamo_id=X)
$prestamo_id_url = isset($_GET['prestamo_id']) ? (int)$_GET['prestamo_id'] : 0;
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
                    <h5 class="mb-0 fw-semibold text-secondary" id="tituloModuloActual"><?php echo $ventana ?></h5>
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
                                    <i class="fa-solid fa-cash-register text-success me-2"></i>Ventanilla de Cobros
                                </h4>
                                <small class="text-muted">Seleccione un préstamo activo para registrar pagos normales, abonos a capital o gestión de mora</small>
                            </div>
                            <div class="d-flex gap-2 acciones-encabezado">
                                <button type="button" class="btn btn-outline-info btn-sm d-none" id="btnVerHistorialPagos" data-bs-toggle="modal" data-bs-target="#modalHistorialPagos">
                                    <i class="fa-solid fa-clock-rotate-left me-1"></i> Historial del Préstamo
                                </button>
                                <a href="consultar.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fa-solid fa-receipt me-1"></i> Todos los Recibos
                                </a>
                            </div>
                        </div>

                        <input type="hidden" id="prestamo_id_inicial" value="<?= $prestamo_id_url ?>">

                        <div class="row g-3">
                            <!-- ============================================================== -->
                            <!-- COLUMNA IZQUIERDA (7 cols): BÚSQUEDA Y TABLA DE CUOTAS         -->
                            <!-- ============================================================== -->
                            <div class="col-lg-7">
                                <!-- Buscador Rápido de Préstamo Activo -->
                                <div class="card border-0 shadow-sm mb-3">
                                    <div class="card-body py-2 px-3 position-relative">
                                        <label for="buscarPrestamoInput" class="form-label small fw-bold text-muted mb-1">
                                            Buscar Préstamo Activo (por # Préstamo, Cédula o Nombre del Cliente)
                                        </label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-primary"></i></span>
                                            <input type="text" class="form-control" id="buscarPrestamoInput" placeholder="Ej. 1001, 031-0512389-7 o María Fernanda..." autocomplete="off">
                                            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#modalListaPrestamosActivos" title="Ver todos los préstamos activos">
                                                <i class="fa-solid fa-list d-sm-none"></i><span class="d-none d-sm-inline">Ver Todos Activos</span>
                                            </button>
                                        </div>
                                        <div id="resultadosBusquedaRapida" class="list-group position-absolute shadow-sm mt-1" style="z-index: 1050; display: none;"></div>
                                    </div>
                                </div>

                                <!-- Ficha Resumen del Préstamo Seleccionado -->
                                <div class="card border-0 shadow-sm mb-3 d-none" id="cardInfoPrestamo">
                                    <div class="card-header bg-dark text-white py-2 d-flex flex-wrap gap-1 justify-content-between align-items-center">
                                        <span class="fw-bold small">
                                            <i class="fa-solid fa-file-invoice-dollar text-info me-1"></i>
                                            Préstamo #<span id="info_numero_prestamo">-</span> · <span id="info_cliente_nombre">-</span>
                                        </span>
                                        <span class="badge bg-primary" id="info_frecuencia">-</span>
                                    </div>
                                    <div class="card-body py-2 px-3 bg-white">
                                        <div class="row text-center g-2 small">
                                            <div class="col-6 col-md-3 border-end">
                                                <span class="text-muted d-block">Cédula</span>
                                                <strong id="info_cliente_cedula">-</strong>
                                            </div>
                                            <div class="col-6 col-md-3 border-end">
                                                <span class="text-muted d-block">Monto Prestado</span>
                                                <strong id="info_monto_prestado">RD$ 0.00</strong>
                                            </div>
                                            <div class="col-6 col-md-3 border-end">
                                                <span class="text-muted d-block">Capital Pendiente</span>
                                                <strong class="text-danger" id="info_capital_pendiente">RD$ 0.00</strong>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <span class="text-muted d-block">Tasa / Mora</span>
                                                <strong id="info_tasas">0% / 0%</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tabla de Cuotas Pendientes y Vencidas -->
                                <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-2 d-flex flex-wrap gap-1 justify-content-between align-items-center">
                                    <h6 class="mb-0 fw-bold small"><i class="fa-solid fa-list-ol text-primary me-1"></i> Cuotas Pendientes del Préstamo</h6>
                                    <small class="text-muted">Prelación: Seguro → G.Cierre → Mora → Interés → Capital</small>
                                </div>
                                <div class="card-body p-2">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover align-middle mb-0 small w-100" id="tablaCuotasCobro">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="text-center" style="width: 35px;">
                                                        <input class="form-check-input" type="checkbox" id="checkTodasCuotas">
                                                    </th>
                                                    <th class="text-center">#</th>
                                                    <th>Vencimiento</th>
                                                    <th class="text-end">Seguro</th>
                                                    <th class="text-end">G. Cierre</th>
                                                    <th class="text-end">Mora</th>
                                                    <th class="text-end">Interés</th>
                                                    <th class="text-end">Capital</th>
                                                    <th class="text-end">Balance</th>
                                                    <th class="text-center">Estado</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                </div>
                            </div>

                            <!-- ============================================================== -->
                            <!-- COLUMNA DERECHA (5 cols): PANEL DE LIQUIDACIÓN Y RECIBO        -->
                            <!-- ============================================================== -->
                            <div class="col-lg-5">
                                <div class="card border-0 shadow-sm border-top border-success border-4">
                                    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0 fw-bold text-success"><i class="fa-solid fa-receipt me-1"></i> Detalle del Recibo</h6>
                                        <span class="badge bg-light text-dark border"><?= date('d/m/Y') ?></span>
                                    </div>

                                    <form id="formProcesarCobro" novalidate>
                                        <input type="hidden" id="cobro_prestamos_id" name="prestamos_id" value="0">

                                        <div class="card-body p-3">
                                            <!-- 2. Los 3 Tipos de Pago del Documento (tipos_pagos_id: 1, 2, 3) -->
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold text-muted d-block mb-1">Tipo de Pago *</label>
                                                <div class="btn-group btn-group-wrap w-100" role="group">
                                                    <input type="radio" class="btn-check" name="tipos_pagos_id" id="tipoNormal" value="1" checked>
                                                    <label class="btn btn-outline-primary btn-sm fw-semibold" for="tipoNormal">Pago Normal</label>

                                                    <input type="radio" class="btn-check" name="tipos_pagos_id" id="tipoAbono" value="2">
                                                    <label class="btn btn-outline-primary btn-sm fw-semibold" for="tipoAbono">Abono a Capital</label>

                                                    <input type="radio" class="btn-check" name="tipos_pagos_id" id="tipoMora" value="3">
                                                    <label class="btn btn-outline-danger btn-sm fw-semibold" for="tipoMora">Gestión de Mora</label>
                                                </div>
                                            </div>

                                            <!-- Forma de Pago, Fecha y Formato de Impresión -->
                                            <div class="row g-2 mb-3">
                                                <div class="col-12 col-sm-5 col-lg-12 col-xl-5">
                                                    <label for="formas_pago_id" class="form-label small fw-semibold">Forma de Pago *</label>
                                                    <select class="form-select form-select-sm" id="formas_pago_id" name="formas_pago_id" required>

                                                    </select>
                                                </div>
                                                <div class="col-6 col-sm-4 col-lg-6 col-xl-4">
                                                    <label for="fecha_recibo" class="form-label small fw-semibold">Fecha *</label>
                                                    <input type="date" class="form-control form-control-sm" id="fecha_recibo" name="fecha" value="<?= date('Y-m-d') ?>" required>
                                                </div>
                                                <div class="col-6 col-sm-3 col-lg-6 col-xl-3">
                                                    <label for="formato_impreso" class="form-label small fw-semibold">Formato *</label>
                                                    <select class="form-select form-select-sm" id="formato_impreso" name="formato_impreso">
                                                        <option value="POS 80mm" selected>POS 80mm</option>
                                                        <option value="A4">Hoja A4</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <!-- 4. Desglose Contable en el Orden Exacto (Seguro -> Mora -> Interés -> Capital) -->
                                            <!-- Desglose Contable Separado (5 conceptos) -->
                                            <div class="bg-light rounded border p-2 mb-3 small">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span class="text-muted">1. Seguro a cobrar:</span>
                                                    <strong id="desglose_seguro">RD$ 0.00</strong>
                                                </div>
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span class="text-muted">2. Gasto de cierre a cobrar:</span>
                                                    <strong id="desglose_gasto_cierre">RD$ 0.00</strong>
                                                </div>
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span class="text-muted">3. Mora a cobrar:</span>
                                                    <strong class="text-danger" id="desglose_mora">RD$ 0.00</strong>
                                                </div>
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span class="text-muted">4. Interés a cobrar:</span>
                                                    <strong id="desglose_interes">RD$ 0.00</strong>
                                                </div>
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span class="text-muted">5. Amortización a capital:</span>
                                                    <strong class="text-primary" id="desglose_capital">RD$ 0.00</strong>
                                                </div>
                                            </div>

                                            <!-- Monto Recibido -->
                                            <div class="mb-3">
                                                <label for="monto_recibo" class="form-label small fw-bold text-dark">Monto Recibido (RD$) *</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-success text-white fw-bold">RD$</span>
                                                    <input type="number" step="0.01" min="0.01" inputmode="decimal" class="form-control form-control-lg fw-bold text-success text-end" id="monto_recibo" name="monto_recibo" placeholder="0.00" required disabled>
                                                </div>
                                                <div class="form-text small" id="ayudaMontoCobro">Si el monto es menor a la cuota, quedará en estado Parcial.</div>
                                            </div>

                                            <!-- Botón Principal -->
                                            <button type="submit" class="btn btn-success w-100 fw-bold py-2" id="btnGuardarRecibo" disabled>
                                                <i class="fa-solid fa-print me-1"></i> Procesar Cobro y Generar Recibo
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </main>

        </div>
    </div>




    <?php include '../Modals/historialPagos.php'; ?>
    <?php include '../Modals/listaPrestamos.php'; ?>
    <?php include '../scripts.php'; ?>
    <script src="../src/js/cobrarPrestamo.js?v=<?= APP_VERSION ?>"></script>


</body>

</html>