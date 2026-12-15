<?php
require_once __DIR__ . '/config/auth.php';
requerirSesionPagina();

$ventana = "Resumen General";
$tituloPagina = $ventana . " | CrediGest";

$nombre_usuario = $_SESSION['nombre_completo'] ?? 'Usuario';
$rol_usuario    = $_SESSION['rol'] ?? 'Cajero'; // 'Administrador' o 'Cajero'
$es_admin       = ($rol_usuario === 'Administrador');

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="base-url" content="<?= BASE_URL ?>">
    <title><?= htmlspecialchars($tituloPagina) ?></title>

    <link rel="stylesheet" href="src/css/bootstrap.min.css">

    <link rel="stylesheet" href="src/css/datatables.min.css">

    <link rel="stylesheet" href="src/css/all.min.css">

    <link rel="stylesheet" href="src/css/navbar.css?v=<?= APP_VERSION ?>">

    <link rel="stylesheet" href="src/css/general.css?v=<?= APP_VERSION ?>">
</head>

<body>
    <div class="d-flex vh-100">
        <?php
        include("bar.php");
        ?>

        <!-- ÁREA DE CONTENIDO PRINCIPAL -->
        <div class="flex-grow-1 d-flex flex-column overflow-hidden" style="min-width: 0;">
            <!-- Barra Superior (Navbar) -->
            <header class="navbar navbar-light bg-white border-bottom px-3 px-md-4 py-2 shadow-sm flex-shrink-0">
                <div class="d-flex align-items-center" style="min-width: 0;">
                    <button type="button" class="btn btn-outline-secondary btn-sm me-3" id="btnToggleSidebar" aria-label="Mostrar u ocultar menú">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h5 class="mb-0 fw-semibold text-secondary" id="tituloModuloActual">Resumen General</h5>
                </div>
                <div class="text-muted small d-none d-md-block text-nowrap">
                    <i class="far fa-calendar-alt me-1"></i> <span id="fechaActual"></span>
                </div>
            </header>

            <!-- Contenedor dinámico donde se cargan las vistas/módulos -->
            <main class="p-3 p-md-4 flex-grow-1 overflow-y-auto" id="contenedorVistas">
                <!-- Aquí cargas tus archivos PHP o muestras/ocultas las vistas -->
                <div class="contenedor">
                    <div class="container-fluid">

                        <!-- ENCABEZADO DE BIENVENIDA Y ACCESOS RÁPIDOS -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 encabezado-pagina">
                            <div>
                                <h4 class="mb-0 fw-bold text-dark">
                                    <i class="fa-solid fa-chart-line text-primary me-2"></i>Resumen General
                                </h4>
                                <small class="text-muted">
                                    Bienvenido, <strong><?= htmlspecialchars($nombre_usuario) ?></strong>
                                    <span class="badge <?= $es_admin ? 'bg-dark' : 'bg-info text-dark' ?> ms-1"><?= htmlspecialchars($rol_usuario) ?></span>
                                </small>
                            </div>

                            <!-- Accesos Directos Operativos -->
                            <div class="d-flex gap-2 acciones-encabezado">
                                <a href="Caja/cobrosPrestamos.php" class="btn btn-success btn-sm fw-semibold">
                                    <i class="fa-solid fa-cash-register me-1"></i> Registrar Cobro
                                </a>
                                <a href="Prestamos/aperturaPrestamo.php" class="btn btn-primary btn-sm fw-semibold">
                                    <i class="fa-solid fa-hand-holding-dollar me-1"></i> Nuevo Préstamo
                                </a>
                                <a href="Clientes/mantenimientoCliente.php" class="btn btn-outline-primary btn-sm fw-semibold">
                                    <i class="fa-solid fa-user-plus me-1"></i> Nuevo Cliente
                                </a>
                            </div>
                        </div>

                        <!-- FILA 1: TARJETAS KPI -->
                        <div class="row g-3 mb-3">
                            <?php if ($es_admin): ?>
                                <!-- KPI 1: Solo Administrador -->
                                <div class="col-sm-6 col-xl-3">
                                    <div class="card border-0 shadow-sm border-start border-primary border-4 h-100">
                                        <div class="card-body py-3">
                                            <div class="d-flex justify-content-between align-items-center gap-2">
                                                <div class="kpi-texto">
                                                    <span class="text-muted small fw-semibold text-uppercase kpi-titulo">Cartera Activa</span>
                                                    <h4 class="fw-bold text-primary mb-0 mt-1" id="kpi_cartera_activa">RD$ 0.00</h4>
                                                    <small class="text-muted" id="kpi_prestamos_activos">0 préstamos activos</small>
                                                </div>
                                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle kpi-icono">
                                                    <i class="fa-solid fa-sack-dollar fa-lg"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- KPI 2: Visible para Admin y Cajero -->
                            <div class="<?= $es_admin ? 'col-sm-6 col-xl-3' : 'col-sm-6 col-lg-4' ?>">
                                <div class="card border-0 shadow-sm border-start border-success border-4 h-100">
                                    <div class="card-body py-3">
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <div class="kpi-texto">
                                                <span class="text-muted small fw-semibold text-uppercase kpi-titulo">Recaudado Hoy</span>
                                                <h4 class="fw-bold text-success mb-0 mt-1" id="kpi_recaudado_hoy">RD$ 0.00</h4>
                                                <small class="text-muted" id="kpi_recibos_hoy">0 recibos emitidos</small>
                                            </div>
                                            <div class="bg-success bg-opacity-10 text-success rounded-circle kpi-icono">
                                                <i class="fa-solid fa-money-bill-trend-up fa-lg"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- KPI 3: Visible para Admin y Cajero -->
                            <div class="<?= $es_admin ? 'col-sm-6 col-xl-3' : 'col-sm-6 col-lg-4' ?>">
                                <div class="card border-0 shadow-sm border-start border-warning border-4 h-100">
                                    <div class="card-body py-3">
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <div class="kpi-texto">
                                                <span class="text-muted small fw-semibold text-uppercase kpi-titulo">Cobros de Hoy</span>
                                                <h4 class="fw-bold text-dark mb-0 mt-1" id="kpi_proyectado_hoy">RD$ 0.00</h4>
                                                <small class="text-muted" id="kpi_cuotas_hoy">0 cuotas programadas</small>
                                            </div>
                                            <div class="bg-warning bg-opacity-10 text-warning rounded-circle kpi-icono">
                                                <i class="fa-solid fa-calendar-day fa-lg"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- KPI 4: Visible para Admin y Cajero -->
                            <div class="<?= $es_admin ? 'col-sm-6 col-xl-3' : 'col-sm-6 col-lg-4' ?>">
                                <div class="card border-0 shadow-sm border-start border-danger border-4 h-100">
                                    <div class="card-body py-3">
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <div class="kpi-texto">
                                                <span class="text-muted small fw-semibold text-uppercase kpi-titulo" title="Monto vencido, incluye mora">Monto Vencido</span>
                                                <h4 class="fw-bold text-danger mb-0 mt-1" id="kpi_monto_vencido">RD$ 0.00</h4>
                                                <small class="text-muted" id="kpi_cuotas_vencidas">0 cuotas en atraso</small>
                                            </div>
                                            <div class="bg-danger bg-opacity-10 text-danger rounded-circle kpi-icono">
                                                <i class="fa-solid fa-triangle-exclamation fa-lg"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- FILA 2: GRÁFICOS (SOLO ADMINISTRADOR) -->
                        <?php if ($es_admin): ?>
                            <div class="row g-3 mb-3">
                                <div class="col-lg-8">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0 fw-bold"><i class="fa-solid fa-chart-column text-primary me-1"></i> Desembolsos vs. Cobros (Últimos 6 Meses)</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="position-relative" style="height: 280px;">
                                                <canvas id="graficoFlujoMensual"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-header bg-white py-2">
                                            <h6 class="mb-0 fw-bold"><i class="fa-solid fa-chart-pie text-primary me-1"></i> Estado de Cuotas Activas</h6>
                                        </div>
                                        <div class="card-body d-flex align-items-center justify-content-center">
                                            <div class="position-relative w-100" style="height: 280px;">
                                                <canvas id="graficoEstadoCuotas"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- FILA 3: TABLAS OPERATIVAS DE GESTIÓN DE COBRO (ADMIN Y CAJERO) -->
                        <div class="row g-3 mb-3">
                            <!-- Tabla 1: Cuotas Vencidas Urgentes -->
                            <div class="col-lg-7">
                                <div class="card border-0 shadow-sm h-100">
                                    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0 fw-bold text-danger">
                                            <i class="fa-solid fa-clock-rotate-left me-1"></i> Cuotas Vencidas (Gestión Prioritaria)
                                        </h6>
                                        <span class="badge bg-danger">Top 8</span>
                                    </div>
                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover align-middle mb-0 small text-nowrap">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Prést.</th>
                                                        <th>Cliente</th>
                                                        <th>Teléfono</th>
                                                        <th class="text-center">Cuota</th>
                                                        <th class="text-center">Atraso</th>
                                                        <th class="text-end">Balance</th>
                                                        <th class="text-center">Acción</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tbodyCuotasVencidas"></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tabla 2: Próximos Vencimientos (Hoy y próximos 3 días) -->
                            <div class="col-lg-5">
                                <div class="card border-0 shadow-sm h-100">
                                    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0 fw-bold text-dark">
                                            <i class="fa-solid fa-calendar-check text-warning me-1"></i> Próximos Cobros (Hoy y +3 días)
                                        </h6>
                                    </div>
                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover align-middle mb-0 small text-nowrap">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Fecha</th>
                                                        <th>Cliente</th>
                                                        <th class="text-end">Monto</th>
                                                        <th class="text-center">Cobrar</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tbodyProximosCobros"></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- FILA 4: BITÁCORA DE ÚLTIMOS RECIBOS (SOLO ADMINISTRADOR) -->
                        <?php if ($es_admin): ?>
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0 fw-bold"><i class="fa-solid fa-receipt text-success me-1"></i> Últimos Recibos Emitidos en Caja</h6>
                                    <a href="Caja/consultar.php" class="btn btn-link btn-sm text-decoration-none p-0">Ver todos</a>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-striped align-middle mb-0 small text-nowrap">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Recibo #</th>
                                                    <th>Fecha</th>
                                                    <th>Cliente</th>
                                                    <th>Préstamo #</th>
                                                    <th>Tipo / Forma Pago</th>
                                                    <th class="text-end">Monto Cobrado</th>
                                                    <th>Cajero</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbodyUltimosRecibos"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>
            </main>
        </div>
    </div>
    <input type="hidden" id="rol_usuario_actual" value="<?= htmlspecialchars($rol_usuario) ?>">
    <!-- 1. jQuery (siempre primero) -->
    <script src="src/js/jquery-4.1.0.js"></script>

    <!-- 2. JS de Bootstrap 5 -->
    <script src="src/js/bootstrap.bundle.min.js"></script>

    <!-- 3. JS de DataTables -->
    <script src="src/js/datatables.min.js"></script>

    <script src="src/js/sweetalert2.all.min.js"></script>

    <script src="src/js/chart.umd.min.js"></script>

    <script src="src/js/funciones.js?v=<?= APP_VERSION ?>"></script>

    <script src="src/js/sidebar.js?v=<?= APP_VERSION ?>"></script>

    <script src="src/js/inicio.js?v=<?= APP_VERSION ?>"></script>


</body>

</html>