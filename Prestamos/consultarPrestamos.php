<?php
require_once __DIR__ . '/../config/auth.php';
requerirSesionPagina();

$ventana = "Cartera de Préstamos";
$tituloPagina = $ventana . " | CrediGest";

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <?php
    include("../head.php")
    ?>
</head>
<body>

    <div class="d-flex vh-100">
        <?php include("../bar.php"); ?>

        <!-- Contenedor principal de la sección -->
        <div class="flex-grow-1 d-flex flex-column overflow-hidden" style="min-width: 0;">
            <!-- Encabezado de la sección -->
            <header class="navbar navbar-light bg-white border-bottom px-3 px-md-4 py-2 shadow-sm flex-shrink-0">
            <!-- Botón para mostrar/ocultar la barra lateral y título de la sección -->
                <div class="d-flex align-items-center" style="min-width: 0;">
                    <!-- Botón para mostrar/ocultar la barra lateral -->
                    <button type="button" class="btn btn-outline-secondary btn-sm me-3" id="btnToggleSidebar" aria-label="Mostrar u ocultar menú">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h5 class="mb-0 fw-semibold text-secondary" id="tituloModuloActual"><?php echo $ventana; ?></h5>
                </div>
                <!-- Fecha actual -->
                <div class="text-muted small d-none d-md-block text-nowrap">
                    <i class="far fa-calendar-alt me-1"></i> <span id="fechaActual"></span>
                </div>
            </header>

            <!-- Contenedor principal de la sección -->
            <main class="p-3 p-md-4 flex-grow-1 overflow-y-auto" id="contenedorVistas">
                <!-- Contenedor principal de la sección -->
                <div class="contenedor">
                    <!-- Título de la sección -->
                    <div class="card mb-3 shadow-sm">
                        <!-- Encabezado de la tarjeta -->
                        <div class="card-body">
                            <!-- Filtros de búsqueda -->
                            <div class="row g-3 align-items-end">
                                <!-- Filtro de búsqueda general -->
                                <div class="col-12 col-md-6 col-xl-4">
                                    <label for="filtroGeneral" class="form-label fw-semibold">Buscar préstamo</label>
                                    <input type="search" id="filtroGeneral" class="form-control" placeholder="No. préstamo, cliente o documento...">
                                </div>

                                <!-- Filtro de tipo de préstamo -->
                                <div class="col-sm-6 col-md-3 col-xl-3">
                                    <label for="filtroTipoPrestamo" class="form-label fw-semibold">Tipo de préstamo</label>
                                    <select id="filtroTipoPrestamo" class="form-select">
                                        <option value="">Todos</option>
                                    </select>
                                </div>

                                <!-- Filtro de estado del préstamo -->
                                <div class="col-sm-6 col-md-3 col-xl-2">
                                    <label for="filtroEstado" class="form-label fw-semibold">Estado</label>
                                    <select id="filtroEstado" class="form-select">
                                        <option value="">Todos</option>
                                    </select>
                                </div>

                                <!-- Botón para buscar según los filtros -->
                                <div class="col-6 col-md-3 col-xl-1 d-grid">
                                    <button type="button" id="btnBuscar" class="btn btn-success">
                                        Buscar
                                    </button>
                                </div>

                                <!-- Botón para limpiar los filtros -->
                                <div class="col-6 col-md-3 col-xl-2 d-grid">
                                    <button type="button" id="btnLimpiarFiltros" class="btn btn-outline-secondary">
                                        Limpiar
                                    </button>
                                </div>

                                <!-- Rango de fecha de apertura -->
                                <div class="col-12 col-md-6 col-xxl-4 mt-3">
                                    <label class="form-label fw-semibold mb-1">Rango de fecha de apertura</label>
                                    <!-- Contenedor para los campos de fecha -->
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label for="filtroFechaDesde" class="form-label small text-muted">Desde</label>
                                            <input type="date" id="filtroFechaDesde" class="form-control">
                                        </div>
                                        <div class="col-6">
                                            <label for="filtroFechaHasta" class="form-label small text-muted">Hasta</label>
                                            <input type="date" id="filtroFechaHasta" class="form-control">
                                        </div>
                                    </div>
                                </div>

                                <!-- Rango de capital pendiente -->
                                <div class="col-12 col-md-6 col-xxl-4 mt-3">
                                    <div class="d-flex justify-content-between">
                                        <label class="form-label fw-semibold mb-1">Rango de Capital Pendiente</label>
                                        <!-- Etiqueta que muestra el rango seleccionado -->
                                        <span id="etiquetaRangoCapitalPendiente" class="badge bg-primary fs-6">RD$ 0 - RD$ 500,000</span>
                                    </div>
                                    <!-- Contenedor para el slider de rango -->
                                    <div class="range-slider-container mt-2">
                                        <div class="slider-track" id="sliderTrack"></div>
                                        <input type="range" id="rangoMinCapitalPendiente" min="0" max="500000" step="5000" value="0">
                                        <input type="range" id="rangoMaxCapitalPendiente" min="0" max="500000" step="5000" value="500000">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla de préstamos -->
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered" id="tablaPrestamos">
                            <thead>
                                <!-- Encabezado de la tabla -->
                                <tr>
                                    <!-- Columnas de la tabla -->
                                    <th>ID</th>
                                    <th>N.º préstamo</th>
                                    <th>Cliente</th>
                                    <th>Documento</th>
                                    <th>Teléfono</th>
                                    <th>Tipo de préstamo</th>
                                    <th>Monto</th>
                                    <th>Capital pendiente</th>
                                    <th>Fecha de apertura</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <!-- Cuerpo de la tabla, que se llenará dinámicamente con los datos obtenidos del servidor -->
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts de la sección -->
    <?php include("../scripts.php"); ?>
    <script src="../src/js/consultarPrestamos.js?v=<?= APP_VERSION ?>"></script>

</body>
</html>