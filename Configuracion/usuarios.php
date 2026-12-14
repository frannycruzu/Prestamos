<?php
session_start();

if (!isset($_SESSION['user_login_status']) and $_SESSION['user_login_status'] != 1) {
    header("Location: /sistema-prestamos/login.php");
    exit;
}

$ventana = "Usuarios";
$tituloPagina = $ventana . " | CrediGest";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php
    include("../head.php")
    ?>
    <title><?php echo $tituloPagina; ?></title>
</head>

<body>
    <div class="d-flex vh-100">
        <?php
        include("../bar.php");

        ?>
        <!-- ÁREA DE CONTENIDO PRINCIPAL -->
        <div class="flex-grow-1 d-flex flex-column overflow-hidden">
            <!-- Barra Superior (Navbar) -->
            <header class="navbar  navbar-light bg-white border-bottom px-4 py-2 shadow-sm">
                <div class="d-flex align-items-center">
                    <button class="btn btn-outline-secondary btn-sm me-3" id="btnToggleSidebar">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h5 class="mb-0 fw-semibold text-secondary" id="tituloModuloActual">Usuarios</h5>
                </div>

                <div class="text-muted small">
                    <i class="far fa-calendar-alt me-1"></i> <span id="fechaActual"></span>
                </div>
            </header>

            <!-- Contenedor  -->
            <main class="p-4 flex-grow-1 overflow-y-auto" id="contenedorVistas">
                <div class="contenedor">
                    <div class="card mb-3 shadow-sm">
                        <div class="card-body">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-4">
                                    <label for="filtroGeneral" class="form-label fw-semibold">Buscar usuarios</label>
                                    <input type="text" id="filtroGeneral" class="form-control"
                                        placeholder="Nombre, usuario o correo...">
                                </div>
                                <input type="hidden" id="idUsuario">
                                <div class="col-md-2">
                                    <label for="consultaRol" class="form-label fw-semibold">Rol</label>
                                    <select class="form-select" id="consultaRol" name="consultaRol" required>
                                        <option value="">Todos</option>
                                        <option value="Administrador">Administrador</option>
                                        <option value="Oficial">Oficial de Crédito</option>
                                        <option value="Cajero">Cajero</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="consultaEstado" class="form-label fw-semibold">Estado</label>
                                    <select class="form-select" id="consultaEstado" name="consultaEstado">
                                        <option value="">Todos</option>
                                        <option value="1">Activo</option>
                                        <option value="0">Inactivo</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="button" id="btnBuscar" class="btn col-md-12 btn-success">
                                        Buscar
                                    </button>
                                </div>

                                <div class="col-md-2 d-grid">
                                    <button type="button" id="btnLimpiarFiltros" class="btn btn-outline-secondary">
                                        Limpiar filtros
                                    </button>
                                </div>
                                <!-- BOTÓN PARA ABRIR EL MODAL -->
                                <button type="button" class="btn btn-primary col-md-2" data-bs-toggle="modal"
                                    data-bs-target="#modalAgregarUsuario">
                                    <i class="fas fa-user-plus me-2"></i>Nuevo Usuario
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive col-lg-12 px-0">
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
    <script src="../src/js/usuarios.js"></script>


</body>

</html>