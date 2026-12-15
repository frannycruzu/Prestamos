<?php
require_once __DIR__ . '/../config/auth.php';
requerirSesionPagina();
$ventana = "Apertura de Préstamos";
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
        <?php
        include("../bar.php");

        ?>
        <div class="flex-grow-1 d-flex flex-column overflow-hidden" style="min-width: 0;">
            <!-- Barra Superior (Navbar) -->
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
            <!-- Contenedor  -->
            <main class="p-3 p-md-4 flex-grow-1 overflow-y-auto" id="contenedorVistas">
                <div class="contenedor">

                    <div class="container-fluid">
                        <div class="d-flex justify-content-between align-items-center mb-3 mt-1">
                            <h4 class="mb-0 fw-bold text-dark" id="tituloApertura">
                                <i class="fas fa-hand-holding-usd text-primary me-2"></i>Apertura de Nuevo Préstamo
                            </h4>

                        </div>

                        <!-- Panel de renovación (solo visible al renovar un préstamo) -->
                        <div class="card border-primary shadow-sm mb-3 d-none" id="panelRenovacion">
                            <div class="card-header bg-primary text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="fw-semibold"><i class="fas fa-sync-alt me-2"></i>Renovando el préstamo <span id="renNumero">#</span></span>
                                <a href="renovaciones.php" class="btn btn-sm btn-light"><i class="fas fa-times me-1"></i>Cancelar renovación</a>
                            </div>
                            <div class="card-body">
                                <div class="row g-3 align-items-end">
                                    <div class="col-12 col-xl-6">
                                        <div class="row row-cols-2 row-cols-sm-3 g-2 small">
                                            <div class="col"><span class="text-muted d-block">Capital pendiente</span><strong id="renCapital">RD$ 0.00</strong></div>
                                            <div class="col"><span class="text-muted d-block">Interés vencido</span><strong id="renInteres">RD$ 0.00</strong></div>
                                            <div class="col"><span class="text-muted d-block">Mora</span><strong id="renMora" class="text-danger">RD$ 0.00</strong></div>
                                            <div class="col"><span class="text-muted d-block">Seguro vencido</span><strong id="renSeguro">RD$ 0.00</strong></div>
                                            <div class="col"><span class="text-muted d-block">Gasto de cierre pend.</span><strong id="renGasto">RD$ 0.00</strong></div>
                                            <div class="col"><span class="text-muted d-block">Cuotas atrasadas</span><strong id="renAtraso">0</strong></div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-xl-3">
                                        <div class="p-2 rounded bg-primary-subtle border border-primary-subtle text-center">
                                            <small class="text-primary-emphasis d-block">Saldo para renovar</small>
                                            <span class="fs-5 fw-bold text-primary-emphasis" id="renTotal">RD$ 0.00</span>
                                        </div>
                                    </div>
                                    <div class="col-sm-6 col-xl-3">
                                        <label for="monto_adicional" class="form-label fw-semibold small mb-1">Dinero adicional para el cliente (RD$)</label>
                                        <input type="number" step="0.01" min="0" class="form-control" id="monto_adicional" placeholder="0.00">
                                    </div>
                                </div>
                                <small class="text-muted d-block mt-2"><i class="fas fa-info-circle me-1"></i>
                                    El monto del préstamo nuevo = saldo para renovar + dinero adicional. Al generarlo, el préstamo anterior queda como <strong>Renovado</strong>.
                                </small>
                            </div>
                        </div>

                        <form id="formAperturaPrestamo" autocomplete="off">
                            <!-- <input type="hidden" id="clientes_id" name="clientes_id" required> -->

                            <div class="row g-3">
                                <!-- COLUMNA IZQUIERDA: DATOS DEL CLIENTE Y CONFIGURACIÓN DEL PRÉSTAMO -->
                                <div class="col-lg-5">

                                    <!-- 1. Selección del Cliente -->
                                    <div class="card shadow-sm border-0 mb-2">
                                        <div class="card-header bg-dark text-white fw-semibold">
                                            <i class="fas fa-user me-2"></i>1. Datos del Solicitante
                                        </div>
                                        <div class="card-body">
                                            <label class="form-label fw-semibold">Buscar Cliente <span
                                                    class="text-danger">*</span></label>
                                            <div class="input-group mb-2">
                                                <input type="text" class="form-control" id="txtBuscarCliente"
                                                    placeholder="Cédula o nombre del cliente...">
                                                <button type="button" class="btn btn-primary btnBuscarCliente"
                                                    data-bs-toggle="modal" data-bs-target="#modalBuscarCliente">
                                                    <i class="fas fa-search"></i> Buscar
                                                </button>
                                            </div>
                                            <div class="row mt-2 g-2 small text-muted bg-light p-2 rounded border">
                                                <div class="col-sm-6"><strong>Documento:</strong> <span
                                                        id="infoDoc">---</span></div>
                                                <div class="col-sm-6"><strong>Teléfono:</strong> <span
                                                        id="infoTel">---</span></div>
                                                <div class="col-sm-6"><strong>Crédito Disponible:</strong> <span
                                                        id="infoLimite" class="text-success fw-bold">RD$ 0.00</span>
                                                </div>
                                                <div class="col-sm-6"><strong>Préstamos Activos:</strong> <span
                                                        id="infoActivos" class="badge bg-info text-dark">0</span></div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 2. Condiciones Financieras -->
                                    <div class="card shadow-sm border-0 mb-2">
                                        <div class="card-header bg-dark text-white fw-semibold">
                                            <i class="fas fa-sliders-h me-2"></i>2. Condiciones del Préstamo
                                        </div>
                                        <div class="card-body">
                                            <div class="row g-2">
                                                <div class="col-sm-6 mb-2">
                                                    <label for="tipos_prestamos_id" class="form-label fw-semibold">Tipo
                                                        de Préstamo <span class="text-danger">*</span></label>
                                                    <select class="form-select" id="tipos_prestamos_id"
                                                        name="tipos_prestamos_id" required>

                                                    </select>
                                                </div>

                                                <div class="col-sm-6 mb-2">
                                                    <label for="tipos_amortizacion_id"
                                                        class="form-label fw-semibold">Amortización <span
                                                            class="text-danger">*</span></label>
                                                    <select class="form-select" id="tipos_amortizacion_id"
                                                        name="tipos_amortizacion_id" required>

                                                    </select>
                                                </div>

                                                <div class="col-sm-4 col-lg-6 col-xxl-4 mb-2">
                                                    <label for="monto" class="form-label fw-semibold">Monto (RD$) <span
                                                            class="text-danger">*</span></label>
                                                    <input type="number" step="0.01" min="100"
                                                        class="form-control fw-bold text-primary" id="monto"
                                                        placeholder="0.00" name="monto" required>
                                                </div>

                                                <div class="col-sm-4 col-lg-6 col-xxl-4 mb-2">
                                                    <label for="tasa" class="form-label fw-semibold">Tasa (%) <span
                                                            class="text-danger">*</span></label>
                                                    <input type="number" step="0.01" min="0" class="form-control"
                                                        id="tasa" name="tasa" placeholder="0" required>
                                                </div>

                                                <div class="col-sm-4 col-lg-6 col-xxl-4 mb-2">
                                                    <label for="plazos" class="form-label fw-semibold">Plazos (Cuotas)
                                                        <span class="text-danger">*</span></label>
                                                    <input type="number" min="1" max="120" class="form-control"
                                                        id="plazos" name="plazos" placeholder="0" required>
                                                </div>

                                                <div class="col-sm-4 col-lg-6 col-xxl-4 mb-2">
                                                    <label for="tipos_cuotas_id"
                                                        class="form-label fw-semibold">Frecuencia <span
                                                            class="text-danger">*</span></label>
                                                    <select class="form-select" id="tipos_cuotas_id"
                                                        name="tipos_cuotas_id" required>

                                                    </select>
                                                </div>

                                                <div class="col-sm-4 col-lg-6 col-xxl-4 mb-2">
                                                    <label for="fecha_apertura" class="form-label fw-semibold">Fecha
                                                        Apertura</label>
                                                    <input type="date" class="form-control" id="fecha_apertura"
                                                        name="fecha_apertura" value="<?= date('Y-m-d') ?>" required>
                                                </div>

                                                <div class="col-sm-4 col-lg-6 col-xxl-4 mb-2">
                                                    <label for="fecha_primer_pago" class="form-label fw-semibold">1er
                                                        Pago</label>
                                                    <input type="date" class="form-control" id="fecha_primer_pago"
                                                        name="fecha_primer_pago"
                                                        value="<?= date('Y-m-d', strtotime('+1 month')) ?>" required>
                                                </div>
                                            </div>

                                            <hr class="my-2">

                                            <!-- Cargos Adicionales y Días Hábiles -->
                                            <div class="row g-2 align-items-end">
                                                <div class="col-sm-6">
                                                    <label for="gasto_cierre"
                                                        class="form-label small fw-semibold mb-1">Gasto de Cierre
                                                        (RD$)</label>
                                                    <input type="number" step="0.01" min="0"
                                                        class="form-control form-control-sm" id="gasto_cierre"
                                                        name="gasto_cierre" placeholder="0.00">
                                                </div>
                                                <div class="col-sm-6">
                                                    <div class="form-check form-switch mb-1">
                                                        <input class="form-check-input" type="checkbox"
                                                            id="gasto_cierre_financiado" name="gasto_cierre_financiado"
                                                            value="1" checked>
                                                        <label class="form-check-label small"
                                                            for="gasto_cierre_financiado">Financiar en cuotas (no
                                                            descontar)</label>
                                                    </div>
                                                </div>

                                                <div class="col-sm-6 mt-2">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="seguro"
                                                            name="seguro" value="1">
                                                        <label class="form-check-label small fw-semibold"
                                                            for="seguro">Aplicar Seguro por Cuota</label>
                                                    </div>
                                                    <input type="number" step="0.01" min="0"
                                                        class="form-control form-control-sm mt-1" id="valor_seguro"
                                                        name="valor_seguro" placeholder="0.00" disabled>
                                                </div>

                                                <div class="col-sm-6 mt-2">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="mora"
                                                            name="mora" value="1">
                                                        <label class="form-check-label small fw-semibold"
                                                            for="mora">Aplicar Mora</label>
                                                    </div>
                                                    <div class="input-group input-group-sm mt-1">
                                                        <select class="form-select" id="tipo_mora" name="tipo_mora"
                                                            style="max-width: 140px;" disabled>
                                                            <option value="porcentual" selected>Porcentual (%)</option>
                                                            <option value="fija">Fija (RD$)</option>
                                                        </select>
                                                        <input type="number" step="0.01" min="0" class="form-control"
                                                            id="valor_mora" name="valor_mora" placeholder="0.00" disabled>
                                                            
                                                    </div>
                                                </div>

                                                <div class="col-12 mt-2 d-flex flex-wrap gap-3 gap-sm-4">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox"
                                                            id="incluye_sabado" name="incluye_sabado" value="1">
                                                        <label class="form-check-label small"
                                                            for="incluye_sabado">Cobrar Sábados</label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox"
                                                            id="incluye_domingo" name="incluye_domingo" value="1">
                                                        <label class="form-check-label small"
                                                            for="incluye_domingo">Cobrar Domingos</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row g-2 align-items-end">
                                                <div class="mt-3 col-12 col-xl-7 d-grid">
                                                    <button type="button" id="btnCalcularTabla"
                                                        class="btn btn-outline-primary fw-semibold">
                                                        <i class="fas fa-calculator me-2"></i>Calcular Tabla de Cuotas
                                                    </button>
                                                </div>
                                                <div class="mt-3 col-12 col-xl-5 d-grid">
                                                    <button type="button" id="btnLimpiarPrestamo" class="btn btn-outline-secondary fw-semibold">
                                                        <i class="fas fa-eraser me-2"></i>Limpiar Formulario
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- COLUMNA DERECHA: RESUMEN FINANCIERO Y TABLA DE AMORTIZACIÓN -->
                                <div class="col-lg-7">

                                    <!-- Tarjetas de Resumen -->
                                    <div class="row g-2 mb-3">
                                        <div class="col-6 col-md-3">
                                            <div class="card border-0 shadow-sm text-center p-2 bg-white">
                                                <small class="text-muted">Monto Solicitado</small>
                                                <h6 class="fw-bold mb-0 text-dark" id="resMonto">RD$ 0.00</h6>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="card border-0 shadow-sm text-center p-2 bg-white">
                                                <small class="text-muted">Total Intereses</small>
                                                <h6 class="fw-bold mb-0 text-warning" id="resInteres">RD$ 0.00</h6>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="card border-0 shadow-sm text-center p-2 bg-white">
                                                <small class="text-muted">Total a Pagar</small>
                                                <h6 class="fw-bold mb-0 text-primary" id="resTotalPagar">RD$ 0.00</h6>
                                            </div>
                                        </div>

                                        <div class="col-6 col-md-3">
                                            <div class="card border-0 shadow-sm text-center p-2 bg-success text-white">
                                                <small class="opacity-75">Neto a Desembolsar</small>
                                                <h6 class="fw-bold mb-0" id="resDesembolso">RD$ 0.00</h6>
                                                <input type="hidden" id="desembolso" name="desembolso" value="0">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Tabla Previa de Cuotas (Mismos campos de prestamos_cuotas) -->
                                    <div class="card shadow-sm border-0">
                                        <div
                                            class="card-header bg-white d-flex flex-wrap gap-1 justify-content-between align-items-center">
                                            <span class="fw-bold text-dark"><i
                                                    class="fas fa-table me-2 text-primary"></i>Proyección de
                                                Cuotas</span>
                                            <small class="text-muted">Verifique las fechas antes de procesar</small>
                                        </div>
                                        <div class="card-body p-0">
                                            <div class="table-responsive" style="max-height: 410px; overflow-y: auto;">
                                                <table
                                                    class="table table-sm table-striped table-hover align-middle mb-0 text-end"
                                                    id="tablaProyeccionCuotas">
                                                    <thead class="table-light sticky-top">
                                                        <tr>
                                                            <th class="text-center">#</th>
                                                            <th class="text-center">Fecha Pago</th>
                                                            <th>Capital</th>
                                                            <th>Interés</th>
                                                            <th>Seguro</th>
                                                            <th>G. Cierre</th>
                                                            <th>Valor Cuota</th>
                                                            <th>Saldo Capital</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td colspan="8" class="text-center text-muted py-4">
                                                                Presione <strong>Calcular Tabla de
                                                                    Cuotas</strong> para visualizar el calendario.
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="card-footer bg-white d-flex flex-column flex-sm-row justify-content-end gap-2 py-3">
                                            <button type="button" class="btn btn-secondary" id="limpiarPrestamo">
                                                <i class="fas fa-eraser me-1"></i>Limpiar Tabla
                                            </button>
                                            <button type="button" class="btn btn-success fw-semibold px-4" id="generarPrestamo">
                                                <i class="fas fa-check-circle me-1"></i>Generar y Desembolsar Préstamo
                                            </button>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </form>
                    </div>

                </div>
            </main>

        </div>
    </div>

    <?php
    include("../scripts.php");
    include("../Modals/buscarClientes.php");

    ?>

    <script src="../src/js/aperturaPrestamo.js?v=20261215"></script>



</body>

</html>