<?php
require_once __DIR__ . '/../config/auth.php';
requerirSesionPagina();
if (!esAdministrador()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$ventana = "Usuarios y Accesos";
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
        <!-- ÁREA DE CONTENIDO PRINCIPAL -->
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
                    <div class="card mb-3 shadow-sm">
                        <div class="card-body">
                            <div class="row g-3 align-items-end">
                                <div class="col-12 col-lg-4">
                                    <label for="filtroGeneral" class="form-label fw-semibold">Buscar usuarios</label>
                                    <input type="text" id="filtroGeneral" class="form-control"
                                        placeholder="Nombre, usuario o correo...">
                                </div>
                                <input type="hidden" id="idUsuario">
                                <div class="col-sm-6 col-lg-2">
                                    <label for="consultaRol" class="form-label fw-semibold">Rol</label>
                                    <select class="form-select" id="consultaRol" name="consultaRol" required>
                                        <option value="">Todos</option>
                                        <option value="Administrador">Administrador</option>
                                        <option value="Oficial">Oficial de Crédito</option>
                                        <option value="Cajero">Cajero</option>
                                    </select>
                                </div>
                                <div class="col-sm-6 col-lg-2">
                                    <label for="consultaEstado" class="form-label fw-semibold">Estado</label>
                                    <select class="form-select" id="consultaEstado" name="consultaEstado">
                                        <option value="">Todos</option>
                                        <option value="1">Activo</option>
                                        <option value="0">Inactivo</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4 col-lg-1 d-grid">
                                    <button type="button" id="btnBuscar" class="btn btn-success">
                                        Buscar
                                    </button>
                                </div>

                                <div class="col-6 col-md-4 col-lg-1 d-grid">
                                    <button type="button" id="btnLimpiarFiltros" title="Limpiar filtros" class="btn btn-outline-secondary">
                                        Limpiar
                                    </button>
                                </div>
                                <!-- BOTÓN PARA ABRIR EL MODAL -->
                                <div class="col-12 col-md-4 col-lg-2 d-grid">
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                                        data-bs-target="#modalAgregarUsuario">
                                        <i class="fas fa-user-plus me-2"></i>Nuevo Usuario
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover table-condensed table-bordered" id="tablaUsuarios">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombres</th>
                                    <th>Usuario</th>
                                    <th>Correo</th>
                                    <th>Rol</th>
                                    <th>Fecha de Creacion</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>

                                </tr>
                            </thead>

                            <tbody>

                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <?php
    include("../Modals/agregarUsuarios.php");
    include("../scripts.php");

    ?>
    <script src="../src/js/usuarios.js?v=<?= APP_VERSION ?>"></script>


</body>

</html>