<?php
require_once __DIR__ . '/../config/auth.php';
requerirSesionPagina();
$ventana = "Registrar Cliente";

$id_cliente = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_cliente > 0) {
    $ventana = "Editar Expediente";
}
$tituloPagina = ($id_cliente > 0 ? 'Editar Expediente' : 'Registrar Cliente/Garante') . " | CrediGest";
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <!--- ARCHIVOS CSS Y JS COMUNES A TODAS LAS PÁGINAS -->
    <?php
    include("../head.php")
    ?>
</head>

<body class="bg-light">

    <div class="d-flex vh-100">

        <?php include("../bar.php"); ?>

        <!-- ÁREA DE CONTENIDO PRINCIPAL -->
        <div class="flex-grow-1 d-flex flex-column overflow-hidden" style="min-width: 0;">

            <!-- Barra Superior (Navbar) -->
            <header class="navbar navbar-light bg-white border-bottom px-3 px-md-4 py-2 shadow-sm flex-shrink-0">

                <div class="d-flex align-items-center" style="min-width: 0;">
                    <button type="button" class="btn btn-outline-secondary btn-sm me-3" id="btnToggleSidebar" aria-label="Mostrar u ocultar menú">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h5 class="mb-0 fw-semibold text-secondary" id="tituloModuloActual"><?php echo $ventana; ?></h5>
                </div>
                <div class="text-muted small d-none d-md-block text-nowrap">
                    <i class="far fa-calendar-alt me-1"></i> <span id="fechaActual"></span>
                </div>
            </header>


            <!-- CONTENIDO PRINCIPAL -->
            <main class="p-3 p-md-4 flex-grow-1 overflow-y-auto" id="contenedorVistas">
                <div class="contenedor">
                    <div class="container-fluid">

                        <!-- ENCABEZADO SUPERIOR -->
                        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 encabezado-pagina">
                            <div>
                                <h4 class="mb-0 fw-bold text-dark">
                                    <i class="fa-solid fa-address-card text-primary me-2"></i>
                                    <span id="tituloPagina"><?= $id_cliente > 0 ? 'Editar Expediente' : 'Nuevo Registro: Cliente / Garante' ?></span>
                                </h4>
                                <small class="text-muted">Complete las secciones correspondientes según el perfil de la persona</small>
                            </div>
                            <a href="consultarCliente.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fa-solid fa-arrow-left me-1"></i> Volver al Listado
                            </a>
                        </div>

                        <!-- FORMULARIO PRINCIPAL -->
                        <form id="formExpedienteCliente" novalidate>
                            <input type="hidden" id="id_cliente" name="id_cliente" value="<?= $id_cliente ?>">

                            <!-- BARRA DE CONTROL DE PERFIL Y ACCIÓN PRINCIPAL -->
                            <div class="card shadow-sm border-0 mb-3">
                                <div class="card-body py-2 px-3">
                                    <div class="row align-items-center g-2">
                                        <!-- Selector de Rol: Cliente Oficial vs Solo Garante -->
                                        <div class="col-lg-5">
                                            <label class="form-label small fw-bold text-muted d-block mb-1">Tipo de Perfil *</label>
                                            <div class="btn-group btn-group-wrap w-100" role="group">
                                                <input type="radio" class="btn-check" name="tipo_perfil" id="perfilCliente" value="cliente" checked>
                                                <label class="btn btn-outline-primary btn-sm fw-semibold" for="perfilCliente">
                                                    <i class="fa-solid fa-user-check me-1"></i> Cliente Oficial (Con Crédito)
                                                </label>

                                                <input type="radio" class="btn-check" name="tipo_perfil" id="perfilGarante" value="garante">
                                                <label class="btn btn-outline-secondary btn-sm fw-semibold" for="perfilGarante">
                                                    <i class="fa-solid fa-user-shield me-1"></i> Solo Garante (Fiador)
                                                </label>
                                            </div>
                                        </div>

                                        <!-- Límite de Crédito (Tabla clientes.limite_credito) -->
                                        <div class="col-sm-6 col-md-4 col-lg-3" id="contenedorLimiteCredito">
                                            <label for="limite_credito" class="form-label small fw-bold text-muted mb-1">Límite de Crédito (RD$) *</label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-success text-white fw-bold">RD$</span>
                                                <input type="text" inputmode="decimal" autocomplete="off" class="form-control fw-bold text-success" id="limite_credito" name="limite_credito" placeholder="Ej. 50,000.00" aria-describedby="limiteCreditoAyuda" required>
                                            </div>
                                            <div class="form-text d-none" id="limiteCreditoAyuda">Formato de moneda dominicana</div>
                                        </div>

                                        <!-- Estado (Tabla clientes.estado) -->
                                        <div class="col-sm-6 col-md-4 col-lg-2">
                                            <label for="estado" class="form-label small fw-bold text-muted mb-1">Estado</label>
                                            <select class="form-select form-select-sm" id="estado" name="estado">
                                                <option value="1" selected>Activo</option>
                                                <option value="0">Inactivo</option>
                                            </select>
                                        </div>

                                        <!-- Botón Guardar Global -->
                                        <div class="col-12 col-md-4 col-lg-2 text-end mt-auto">
                                            <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold py-2">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Guardar Expediente
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- NAVEGACIÓN POR PESTAÑAS -->
                            <div class="card shadow-sm border-0">
                                <div class="card-header bg-white border-bottom-0 pt-3 px-3 pb-0">
                                    <ul class="nav nav-tabs card-header-tabs" id="tabsExpediente" role="tablist">
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link active fw-semibold" id="tab-personales-btn" data-bs-toggle="tab" data-bs-target="#tab-personales" type="button" role="tab">
                                                <i class="fa-solid fa-id-card me-1"></i> 1. Datos Personales
                                            </button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link fw-semibold" id="tab-telefonos-btn" data-bs-toggle="tab" data-bs-target="#tab-telefonos" type="button" role="tab">
                                                <i class="fa-solid fa-phone me-1"></i> 2. Teléfonos <span class="badge bg-secondary ms-1" id="badgeTelefonos">0</span>
                                            </button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link fw-semibold" id="tab-laboral-btn" data-bs-toggle="tab" data-bs-target="#tab-laboral" type="button" role="tab">
                                                <i class="fa-solid fa-briefcase me-1"></i> 3. Datos Laborales
                                            </button>
                                        </li>
                                        <li class="nav-item solo-cliente" role="presentation">
                                            <button class="nav-link fw-semibold" id="tab-referencias-btn" data-bs-toggle="tab" data-bs-target="#tab-referencias" type="button" role="tab">
                                                <i class="fa-solid fa-users me-1"></i> 4. Familiares y Referencias
                                            </button>
                                        </li>
                                        <li class="nav-item solo-cliente" role="presentation">
                                            <button class="nav-link fw-semibold" id="tab-garantes-btn" data-bs-toggle="tab" data-bs-target="#tab-garantes" type="button" role="tab">
                                                <i class="fa-solid fa-user-shield me-1"></i> 5. Garantes Asociados <span class="badge bg-primary ms-1" id="badgeGarantes">0</span>
                                            </button>
                                        </li>
                                    </ul>
                                </div>

                                <!-- CONTENIDO DE PESTAÑAS -->
                                <div class="card-body p-4">
                                    <div class="tab-content" id="tabsExpedienteContent">

                                        <!-- PESTAÑA 1: DATOS PERSONALES (Tabla: clientes) -->
                                        <div class="tab-pane fade show active" id="tab-personales" role="tabpanel">
                                            <div class="row g-3">
                                                <div class="col-sm-6 col-md-3">
                                                    <label for="tipos_documentos_id" class="form-label small fw-semibold">Tipo Documento *</label>
                                                    <select class="form-select" id="tipos_documentos_id" name="tipos_documentos_id" required>

                                                    </select>
                                                </div>

                                                <div class="col-sm-6 col-md-3">
                                                    <label for="numero_documento" class="form-label small fw-semibold">Número Documento *</label>
                                                    <input type="text" inputmode="text" pattern="[a-zA-Z0-9]{1,13}" maxlength="13" class="form-control documento" id="numero_documento" name="numero_documento" placeholder="000-0000000-0" required>
                                                    <div class="form-text small" id="msgDocumento"></div>
                                                </div>

                                                <div class="col-sm-6 col-md-3">
                                                    <label for="nombres_cliente" class="form-label small fw-semibold">Nombres *</label>
                                                    <input type="text" maxlength="40" class="form-control solo-letras" id="nombres_cliente" name="nombres_cliente" required>
                                                </div>

                                                <div class="col-sm-6 col-md-3">
                                                    <label for="apellidos_clientes" class="form-label small fw-semibold">Apellidos *</label>
                                                    <input type="text" maxlength="40" class="form-control solo-letras" id="apellidos_clientes" name="apellidos_clientes" required>
                                                </div>

                                                <div class="col-sm-6 col-md-3">
                                                    <label for="fecha_nacimiento" class="form-label small fw-semibold">Fecha Nacimiento *</label>
                                                    <input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento" required>
                                                </div>

                                                <div class="col-sm-6 col-md-3">
                                                    <label for="estado_civil" class="form-label small fw-semibold">Estado Civil *</label>
                                                    <select class="form-select" id="estado_civil" name="estado_civil" required>
                                                        <option value="">Seleccione...</option>
                                                        <option value="Soltero/a">Soltero/a</option>
                                                        <option value="Casado/a">Casado/a</option>
                                                        <option value="Unión Libre">Unión Libre</option>
                                                        <option value="Divorciado/a">Divorciado/a</option>
                                                        <option value="Viudo/a">Viudo/a</option>
                                                    </select>
                                                </div>

                                                <div class="col-sm-6 col-md-3">
                                                    <label for="nacionalidades_id" class="form-label small fw-semibold">Nacionalidad *</label>
                                                    <select class="form-select" id="nacionalidades_id" name="nacionalidades_id" required>

                                                    </select>
                                                </div>

                                                <div class="col-sm-6 col-md-3">
                                                    <label for="correo" class="form-label small fw-semibold">Correo Electrónico <span class="req-cliente">*</span></label>
                                                    <input type="email" maxlength="60" class="form-control" id="correo" name="correo" placeholder="correo@ejemplo.com">
                                                </div>

                                                <div class="col-md-6">
                                                    <label for="direccion" class="form-label small fw-semibold">Dirección Residencial *</label>
                                                    <textarea class="form-control" id="direccion" name="direccion" rows="2" placeholder="Calle, número, sector, ciudad" required></textarea>
                                                </div>

                                                <div class="col-md-6">
                                                    <label for="referencia_direccion" class="form-label small fw-semibold">Referencia de Llegada (opcional)</label>
                                                    <textarea class="form-control" id="referencia_direccion" name="referencia_direccion" rows="2" placeholder="Ej. Frente al parque, casa blanca de dos niveles"></textarea>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- PESTAÑA 2: TELÉFONOS (Tabla: clientes_telefonos) -->
                                        <div class="tab-pane fade" id="tab-telefonos" role="tabpanel">
                                            <div class="row g-2 align-items-end bg-light p-3 rounded border mb-3">
                                                <div class="col-sm-6 col-md-3">
                                                    <label class="form-label small fw-semibold">Tipo de Teléfono</label>
                                                    <select class="form-select form-select-sm" id="tmp_tipo_telefono">
                                                        <option value="Celular">Celular</option>
                                                        <option value="Residencial">Residencial</option>
                                                        <option value="Trabajo">Trabajo</option>
                                                    </select>
                                                </div>
                                                <div class="col-sm-6 col-md-4">
                                                    <label class="form-label small fw-semibold">Número</label>
                                                    <input type="text" inputmode="numeric" pattern="[0-9-]*" maxlength="20" class="form-control form-control-sm telefono" id="tmp_numero_telefono" placeholder="809-000-0000">
                                                </div>
                                                <div class="col-sm-6 col-md-3">
                                                    <div class="form-check mb-1">
                                                        <input class="form-check-input" type="checkbox" id="tmp_principal_telefono" checked>
                                                        <label class="form-check-label small fw-semibold" for="tmp_principal_telefono">Marcar como Principal</label>
                                                    </div>
                                                </div>
                                                <div class="col-sm-6 col-md-2">
                                                    <button type="button" class="btn btn-primary btn-sm w-100" id="btnAgregarTelefono">
                                                        <i class="fa-solid fa-plus me-1"></i> Agregar
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- Tabla de Teléfonos -->
                                            <div class="table-responsive">
                                                <table class="table table-sm table-bordered align-middle mb-0" id="tablaTelefonos">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>Tipo</th>
                                                            <th>Número</th>
                                                            <th class="text-center" style="width: 130px;">Principal</th>
                                                            <th class="text-center" style="width: 90px;">Acción</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody></tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- PESTAÑA 3: DATOS LABORALES (Tabla: clientes_empresas) -->
                                        <div class="tab-pane fade" id="tab-laboral" role="tabpanel">
                                            <div class="alert alert-info py-2 small solo-garante d-none">
                                                <i class="fa-solid fa-circle-info me-1"></i> Los datos laborales son obligatorios para registrar un garante.
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-sm-6 col-md-4">
                                                    <label for="empresa" class="form-label small fw-semibold">Empresa / Lugar de Trabajo *</label>
                                                    <input type="text" maxlength="40" class="form-control" id="empresa" name="empresa">
                                                </div>
                                                <div class="col-sm-6 col-md-4">
                                                    <label for="cargo" class="form-label small fw-semibold">Cargo / Puesto *</label>
                                                    <input type="text" maxlength="30" class="form-control" id="cargo" name="cargo">
                                                </div>
                                                <div class="col-sm-6 col-md-2">
                                                    <label for="tiempo_laborando" class="form-label small fw-semibold">Año Ingreso *</label>
                                                    <input type="number" inputmode="numeric" min="1960" max="<?= date('Y') ?>" class="form-control solo-numeros" id="tiempo_laborando" name="tiempo_laborando" placeholder="<?= date('Y') ?>">
                                                </div>
                                                <div class="col-sm-6 col-md-2">
                                                    <label for="sueldo" class="form-label small fw-semibold">Sueldo Mensual (RD$) *</label>
                                                    <input type="text" inputmode="numeric" pattern="[0-9,]*" maxlength="19" class="form-control" id="sueldo" name="sueldo">
                                                </div>
                                                <div class="col-sm-6 col-md-4">
                                                    <label for="telefono_empresa" class="form-label small fw-semibold">Teléfono Empresa *</label>
                                                    <input type="text" inputmode="numeric" pattern="[0-9-]*" maxlength="20" class="form-control telefono" id="telefono_empresa" name="telefono_empresa" placeholder="809-000-0000">
                                                </div>
                                                <div class="col-md-8">
                                                    <label for="direccion_empresa" class="form-label small fw-semibold">Dirección de la Empresa *</label>
                                                    <input type="text" class="form-control" id="direccion_empresa" name="direccion_empresa">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- PESTAÑA 4: FAMILIARES Y REFERENCIAS (2 tablas hijas) -->
                                        <div class="tab-pane fade" id="tab-referencias" role="tabpanel">
                                            <!-- Bloque A: Familiares (clientes_familiares) -->
                                            <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-people-roof me-1"></i> Familiares Cercanos / Contacto</h6>
                                            <div class="row g-2 align-items-end bg-light p-3 rounded border mb-2">
                                                <div class="col-sm-6 col-md-3">
                                                    <label class="form-label small fw-semibold">Nombre Completo</label>
                                                    <input type="text" maxlength="40" class="form-control form-control-sm solo-letras" id="tmp_fam_nombre">
                                                </div>
                                                <div class="col-sm-6 col-md-2">
                                                    <label class="form-label small fw-semibold">Parentesco</label>
                                                    <select class="form-select form-select-sm" id="tmp_fam_parentesco">
                                                        <option value="">Seleccione...</option>
                                                        <option value="Madre">Madre</option>
                                                        <option value="Padre">Padre</option>
                                                        <option value="Hijo/a">Hijo/a</option>
                                                        <option value="Hermano/a">Hermano/a</option>
                                                        <option value="Cónyuge">Cónyuge</option>
                                                        <option value="Abuelo/a">Abuelo/a</option>
                                                        <option value="Nieto/a">Nieto/a</option>
                                                        <option value="Tío/a">Tío/a</option>
                                                        <option value="Primo/a">Primo/a</option>
                                                        <option value="Sobrino/a">Sobrino/a</option>
                                                        <option value="Suegro/a">Suegro/a</option>
                                                        <option value="Cuñado/a">Cuñado/a</option>
                                                        <option value="Otro">Otro</option>
                                                    </select>
                                                </div>
                                                <div class="col-sm-6 col-md-2">
                                                    <label class="form-label small fw-semibold">Teléfono</label>
                                                    <input type="text" inputmode="numeric" pattern="[0-9-]*" maxlength="20" class="form-control form-control-sm telefono" id="tmp_fam_telefono">
                                                </div>
                                                <div class="col-sm-6 col-md-3">
                                                    <label class="form-label small fw-semibold">Dirección</label>
                                                    <input type="text" class="form-control form-control-sm" id="tmp_fam_direccion">
                                                </div>
                                                <div class="col-sm-6 col-md-2">
                                                    <div class="form-check mb-1">
                                                        <input class="form-check-input" type="checkbox" id="tmp_fam_cercano" checked>
                                                        <label class="form-check-label small" for="tmp_fam_cercano">Familiar cercano</label>
                                                    </div>
                                                    <button type="button" class="btn btn-primary btn-sm w-100" id="btnAgregarFamiliar">
                                                        <i class="fa-solid fa-plus me-1"></i> Agregar
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- Tabla de Familiares -->
                                            <table class="table table-sm table-bordered align-middle mb-4" id="tablaFamiliares">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Nombre</th>
                                                        <th>Parentesco</th>
                                                        <th>Teléfono</th>
                                                        <th>Dirección</th>
                                                        <th class="text-center">Cercano</th>
                                                        <th class="text-center" style="width: 80px;">Acción</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>

                                            <!-- Bloque B: Referencias Personales (clientes_referencias) -->
                                            <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-address-book me-1"></i> Referencias Personales</h6>
                                            <div class="row g-2 align-items-end bg-light p-3 rounded border mb-2">
                                                <div class="col-md-5">
                                                    <label class="form-label small fw-semibold">Nombre de Referencia</label>
                                                    <input type="text" maxlength="60" class="form-control form-control-sm solo-letras" id="tmp_ref_nombre">
                                                </div>
                                                <div class="col-sm-6 col-md-4">
                                                    <label class="form-label small fw-semibold">Teléfono</label>
                                                    <input type="text" inputmode="numeric" pattern="[0-9-]*" maxlength="20" class="form-control form-control-sm telefono" id="tmp_ref_telefono">
                                                </div>
                                                <div class="col-sm-6 col-md-3">
                                                    <button type="button" class="btn btn-primary btn-sm w-100" id="btnAgregarReferencia">
                                                        <i class="fa-solid fa-plus me-1"></i> Agregar Referencia
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- Tabla de Referencias -->
                                            <table class="table table-sm table-bordered align-middle mb-0" id="tablaReferencias">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Nombre</th>
                                                        <th>Teléfono</th>
                                                        <th class="text-center" style="width: 80px;">Acción</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>

                                        <!-- PESTAÑA 5: GARANTES ASOCIADOS (Tabla: clientes_garantes) -->
                                        <div class="tab-pane fade" id="tab-garantes" role="tabpanel">
                                            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 encabezado-pagina">
                                                <div>
                                                    <h6 class="fw-bold mb-0">Fiadores / Garantes Vinculados al Cliente</h6>
                                                    <small class="text-muted">Puede asociar uno o varios garantes registrados previamente o crear uno nuevo al instante.</small>
                                                </div>
                                                <div class="d-flex gap-2 acciones-encabezado">
                                                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBuscarGarante">
                                                        <i class="fa-solid fa-magnifying-glass me-1"></i> Buscar Garante Existente
                                                    </button>
                                                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoGaranteRapido">
                                                        <i class="fa-solid fa-user-plus me-1"></i> Crear Garante Rápido
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- Tabla de Garantes Asociados -->
                                            <div class="table-responsive">
                                                <table class="table table-sm table-bordered align-middle mb-0" id="tablaGarantes">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>Cédula / Documento</th>
                                                            <th>Nombre Completo</th>
                                                            <th>Teléfono Principal</th>
                                                            <th>Fecha Asignación</th>
                                                            <th class="text-center" style="width: 90px;">Quitar</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody></tbody>
                                                </table>
                                            </div>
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


    <?php include("../Modals/nuevoGarante.php"); ?>
    <?php include("../Modals/buscarGarante.php"); ?>
    <?php include("../scripts.php"); ?>
    <script src="../src/js/mantenimientoCliente.js?v=<?= APP_VERSION ?>"></script>
</body>

</html>