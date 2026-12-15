<?php
require_once __DIR__ . '/../config/auth.php';
requerirSesionPagina();

$catalogos = [
    'tipos_prestamos'  => ['titulo' => 'Tipos de Préstamo',  'icono' => 'fa-hand-holding-usd'],
    'tipos_documentos' => ['titulo' => 'Tipos de Documento', 'icono' => 'fa-id-card'],
    'formas_pago'      => ['titulo' => 'Métodos de Pago',    'icono' => 'fa-money-check-alt'],
];
$catalogo = $_GET['catalogo'] ?? 'tipos_prestamos';
if (!isset($catalogos[$catalogo])) {
    $catalogo = 'tipos_prestamos';
}
$ventana = $catalogos[$catalogo]['titulo'];
$tituloPagina = $ventana . " | CrediGest";
$puedeEditar = esAdministrador();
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
                    <h5 class="mb-0 fw-semibold text-secondary" id="tituloModuloActual">Tablas Auxiliares</h5>
                </div>
                <div class="text-muted small d-none d-md-block text-nowrap">
                    <i class="far fa-calendar-alt me-1"></i> <span id="fechaActual"></span>
                </div>
            </header>

            <main class="p-3 p-md-4 flex-grow-1 overflow-y-auto" id="contenedorVistas">
                <div class="contenedor" id="vistaCatalogo"
                    data-catalogo="<?= htmlspecialchars($catalogo, ENT_QUOTES, 'UTF-8') ?>"
                    data-puede-editar="<?= $puedeEditar ? '1' : '0' ?>">

                    <!-- Selector de catálogo -->
                    <ul class="nav nav-pills mb-3 flex-nowrap overflow-auto pb-1 selector-catalogos">
                        <?php foreach ($catalogos as $clave => $info): ?>
                            <li class="nav-item">
                                <a class="nav-link text-nowrap <?= $clave === $catalogo ? 'active' : '' ?>"
                                    href="?catalogo=<?= $clave ?>" <?= $clave === $catalogo ? 'aria-current="page"' : '' ?>>
                                    <i class="fas <?= $info['icono'] ?> me-1"></i><?= $info['titulo'] ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <!-- Encabezado -->
                    <div class="encabezado-pagina d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="mb-0 fw-bold"><i class="fas <?= $catalogos[$catalogo]['icono'] ?> text-primary me-2"></i><?= $ventana ?></h4>
                            <small class="text-muted" id="subtituloCatalogo">Administre las opciones disponibles en el sistema.</small>
                        </div>
                        <div class="acciones-encabezado d-flex flex-wrap gap-2">
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-secondary" id="btnExportarCsv" title="Descargar en Excel (CSV)">
                                    <i class="fas fa-file-excel me-1 text-success"></i>Excel
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="btnImprimir" title="Imprimir listado">
                                    <i class="fas fa-print me-1"></i>Imprimir
                                </button>
                            </div>
                            <?php if ($puedeEditar): ?>
                                <button type="button" class="btn btn-primary" id="btnNuevoRegistro">
                                    <i class="fas fa-plus me-1"></i>Nuevo
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!$puedeEditar): ?>
                        <div class="alert alert-info py-2 small">
                            <i class="fas fa-info-circle me-1"></i> Está en modo consulta. Solo un Administrador puede modificar estas tablas.
                        </div>
                    <?php endif; ?>

                    <!-- Indicadores -->
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-lg-3">
                            <div class="card shadow-sm border-0 border-start border-4 border-primary h-100">
                                <div class="card-body py-2">
                                    <small class="text-muted">Total</small>
                                    <h4 class="mb-0 fw-bold" id="kpi_total">0</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card shadow-sm border-0 border-start border-4 border-success h-100">
                                <div class="card-body py-2">
                                    <small class="text-muted">Activos</small>
                                    <h4 class="mb-0 fw-bold text-success" id="kpi_activos">0</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card shadow-sm border-0 border-start border-4 border-secondary h-100">
                                <div class="card-body py-2">
                                    <small class="text-muted">Inactivos</small>
                                    <h4 class="mb-0 fw-bold text-secondary" id="kpi_inactivos">0</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="card shadow-sm border-0 border-start border-4 border-warning h-100">
                                <div class="card-body py-2">
                                    <small class="text-muted">Sin usar</small>
                                    <h4 class="mb-0 fw-bold text-warning" id="kpi_sin_uso">0</h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filtros -->
                    <div class="card shadow-sm mb-3">
                        <div class="card-body">
                            <div class="row g-3 align-items-end">
                                <div class="col-12 col-md-6 col-lg-5">
                                    <label for="filtroCatalogo" class="form-label fw-semibold">Buscar</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                                        <input type="search" id="filtroCatalogo" class="form-control" placeholder="Escriba para filtrar...">
                                    </div>
                                </div>
                                <div class="col-6 col-md-3 col-lg-2" id="contenedorFiltroEstado">
                                    <label for="filtroEstadoCatalogo" class="form-label fw-semibold">Estado</label>
                                    <select id="filtroEstadoCatalogo" class="form-select">
                                        <option value="">Todos</option>
                                        <option value="1">Activos</option>
                                        <option value="0">Inactivos</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-3 col-lg-2">
                                    <label for="filtroUsoCatalogo" class="form-label fw-semibold">Uso</label>
                                    <select id="filtroUsoCatalogo" class="form-select">
                                        <option value="">Todos</option>
                                        <option value="usado">En uso</option>
                                        <option value="libre">Sin usar</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-3 col-lg-2 d-grid">
                                    <button type="button" id="btnLimpiarCatalogo" class="btn btn-outline-secondary">
                                        <i class="fas fa-eraser me-1"></i>Limpiar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla -->
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <table class="table table-hover align-middle w-100 text-nowrap" id="tablaCatalogo">
                                <thead class="table-light"></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- MODAL: CREAR / EDITAR -->
    <div class="modal fade" id="modalCatalogo" tabindex="-1" aria-labelledby="tituloModalCatalogo" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <form class="modal-content" id="formCatalogo" autocomplete="off" novalidate>
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="tituloModalCatalogo">Nuevo registro</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="idRegistroCatalogo">
                    <div class="mb-3">
                        <label for="nombreRegistroCatalogo" class="form-label fw-semibold">
                            <span id="etiquetaNombreCatalogo">Nombre</span> <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="nombreRegistroCatalogo" required>
                        <div class="d-flex justify-content-between">
                            <div class="invalid-feedback d-block" id="errorNombreCatalogo"></div>
                            <small class="text-muted text-nowrap ms-2" id="contadorNombreCatalogo"></small>
                        </div>
                    </div>
                    <div id="camposExtraCatalogo"></div>
                    <div class="alert alert-warning small py-2 d-none" id="avisoUsoCatalogo"></div>
                    <small class="text-muted"><span class="text-danger">*</span> Campos obligatorios</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btnGuardarCatalogo">
                        <i class="fas fa-save me-1"></i>Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php include("../scripts.php"); ?>
    <script src="../src/js/tablasAuxiliares.js?v=20261215"></script>
</body>

</html>
