    <?php require_once __DIR__ . '/config/app.php'; ?>

    <!-- Fondo oscuro que cubre el contenido cuando el menú está abierto en móvil -->
    <div id="sidebarBackdrop" class="sidebar-backdrop"></div>

    <nav id="sidebar" class="d-flex flex-column" aria-label="Menú principal">
        <!-- Logo / Nombre del Sistema -->
        <div class="sidebar-header d-flex align-items-center justify-content-between">
            <span class="fs-5 fw-bold text-white">
                <i class="fas fa-landmark text-primary me-2"></i>CrediGest
            </span>
            <button type="button" class="btn btn-sm text-white-50 d-lg-none" id="btnCerrarSidebar" aria-label="Cerrar menú">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <ul class="nav flex-column mb-auto pb-4">
            <!-- Dashboard -->
            <li class="nav-item mt-2">
                <a href="<?= BASE_URL ?>/index.php" class="nav-link" data-vista="dashboard">
                    <i class="fas fa-chart-pie menu-icon"></i> Resumen General
                </a>
            </li>

            <!-- SECCIÓN 1: CLIENTES -->
            <li class="sidebar-heading">Clientes/Garantes</li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/Clientes/mantenimientoCliente.php" class="nav-link" data-vista="clientes-registro">
                    <i class="fas fa-user-plus menu-icon"></i> Registrar
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/Clientes/consultarCliente.php" class="nav-link" data-vista="clientes-consulta">
                    <i class="fas fa-users menu-icon"></i> Consultar
                </a>
            </li>

            <!-- SECCIÓN 2: PRÉSTAMOS -->
            <li class="sidebar-heading">Préstamos</li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/Prestamos/aperturaPrestamo.php" class="nav-link" data-vista="prestamos-apertura">
                    <i class="fas fa-hand-holding-usd menu-icon"></i> Apertura de Préstamo
                </a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link disabled opacity-50" aria-disabled="true" tabindex="-1" title="Próximamente">
                    <i class="fas fa-sync-alt menu-icon"></i> Renovaciones <small class="ms-auto badge bg-secondary">Pronto</small>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/Prestamos/consultarPrestamos.php" class="nav-link" data-vista="prestamos-consulta">
                    <i class="fas fa-file-invoice-dollar menu-icon"></i> Cartera de Préstamos
                </a>
            </li>

            <!-- SECCIÓN 3: CAJA / RECIBOS -->
            <li class="sidebar-heading">Caja y Recibos</li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/Caja/cobrosPrestamos.php" class="nav-link" data-vista="recibos-cobro">
                    <i class="fas fa-cash-register menu-icon"></i> Cobro de Cuotas
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/Caja/consultar.php" class="nav-link" data-vista="recibos-historial">
                    <i class="fas fa-receipt menu-icon"></i> Historial de Recibos
                </a>
            </li>

            <!-- SECCIÓN 4: MANTENIMIENTO / CONFIGURACIÓN -->
            <li class="sidebar-heading">Mantenimiento</li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="collapse" href="#menuCatalogos" role="button" aria-expanded="false">
                    <i class="fas fa-sliders-h menu-icon"></i> Tablas Auxiliares
                    <i class="fas fa-chevron-right chevron-icon"></i>
                </a>
                <div class="collapse submenu" id="menuCatalogos">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a href="#" class="nav-link disabled opacity-50" aria-disabled="true" tabindex="-1" title="Próximamente">Tipos de Préstamo</a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link disabled opacity-50" aria-disabled="true" tabindex="-1" title="Próximamente">Tipos de Documento</a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link disabled opacity-50" aria-disabled="true" tabindex="-1" title="Próximamente">Métodos de Pago</a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php if (($_SESSION['rol'] ?? '') === 'Administrador'): ?>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/Configuracion/usuarios.php" class="nav-link" data-vista="config-usuarios">
                    <i class="fas fa-user-shield menu-icon"></i> Usuarios y Accesos
                </a>
            </li>
            <?php endif; ?>
        </ul>

        <!-- Pie del Sidebar (Usuario en sesión) -->
        <div class="p-3 border-top border-secondary d-flex align-items-center justify-content-between" style="background-color: #0f172a;">
            <div class="small">
                <div class="text-white fw-semibold text-truncate" id="lblUsuarioSesion" style="max-width: 170px;"><?= htmlspecialchars($_SESSION['nombre_completo'] ?? 'Usuario', ENT_QUOTES, 'UTF-8') ?></div>
                <span class="text-success" style="font-size: 0.75rem;"><i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>En línea</span>
            </div>
            <a href="<?= BASE_URL ?>/login.php?logout" class="cerrarSesion btn btn-sm btn-outline-danger" title="Cerrar sesión">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </nav>