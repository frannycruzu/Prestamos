    <!-- MODAL 2: REGISTRO DE GARANTE UNIFICADO (Mismos campos que el expediente de garante) -->
    <div class="modal fade" id="modalNuevoGaranteRapido" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white py-2">
                    <h6 class="modal-title fw-bold">
                        <i class="fa-solid fa-user-shield me-2"></i>Registrar Nuevo Garante
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <form id="formModalGarante" novalidate>
                    <div class="modal-body p-3">
                        <!-- Pestañas internas del Modal para mantener el mismo orden del formulario -->
                        <ul class="nav nav-pills nav-fill bg-light p-1 rounded mb-3 small fw-semibold" id="tabsModalGarante" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active py-1" id="m-tab-personales-btn" data-bs-toggle="pill" data-bs-target="#m-tab-personales" type="button">
                                    1. Datos Personales y Teléfono
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1" id="m-tab-laboral-btn" data-bs-toggle="pill" data-bs-target="#m-tab-laboral" type="button">
                                    2. Datos Laborales
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <!-- BLOQUE 1: DATOS PERSONALES + TELÉFONO PRINCIPAL -->
                            <div class="tab-pane fade show active" id="m-tab-personales" role="tabpanel">
                                <div class="row g-2">
                                    <div class="col-sm-6 col-md-4">
                                        <label for="modal_garante_tipos_documentos_id" class="form-label small fw-semibold">Tipo Documento *</label>
                                        <select class="form-select form-select-sm" id="modal_garante_tipos_documentos_id" required>
                                        </select>
                                    </div>

                                    <div class="col-sm-6 col-md-4">
                                        <label for="modal_garante_numero_documento" class="form-label small fw-semibold">Número Documento *</label>
                                        <input type="text" inputmode="text" pattern="[a-zA-Z0-9]{1,13}" maxlength="13" class="form-control form-control-sm documento" id="modal_garante_numero_documento" placeholder="000-0000000-0" required>
                                    </div>

                                    <div class="col-sm-6 col-md-4">
                                        <label for="modal_garante_telefono" class="form-label small fw-semibold">Teléfono Principal *</label>
                                        <div class="input-group input-group-sm">
                                            <select class="form-select" id="modal_garante_tipo_telefono" style="max-width: 105px;">
                                                <option value="Celular" selected>Celular</option>
                                                <option value="Residencial">Casa</option>
                                                <option value="Trabajo">Trabajo</option>
                                            </select>
                                            <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="15" class="form-control solo-numeros telefono" id="modal_garante_telefono" placeholder="809-000-0000" required>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="modal_garante_nombres_cliente" class="form-label small fw-semibold">Nombres *</label>
                                        <input type="text" maxlength="40" class="form-control form-control-sm solo-letras" id="modal_garante_nombres_cliente" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="modal_garante_apellidos_clientes" class="form-label small fw-semibold">Apellidos *</label>
                                        <input type="text" maxlength="40" class="form-control form-control-sm solo-letras" id="modal_garante_apellidos_clientes" required>
                                    </div>

                                    <div class="col-sm-6 col-md-4">
                                        <label for="modal_garante_fecha_nacimiento" class="form-label small fw-semibold">Fecha Nacimiento *</label>
                                        <input type="date" class="form-control form-control-sm" id="modal_garante_fecha_nacimiento" required>
                                    </div>

                                    <div class="col-sm-6 col-md-4">
                                        <label for="modal_garante_estado_civil" class="form-label small fw-semibold">Estado Civil *</label>
                                        <select class="form-select form-select-sm" id="modal_garante_estado_civil" required>
                                            <option value="">Seleccione...</option>
                                            <option value="Soltero/a">Soltero/a</option>
                                            <option value="Casado/a">Casado/a</option>
                                            <option value="Unión Libre">Unión Libre</option>
                                            <option value="Divorciado/a">Divorciado/a</option>
                                            <option value="Viudo/a">Viudo/a</option>
                                        </select>
                                    </div>

                                    <div class="col-sm-6 col-md-4">
                                        <label for="modal_garante_nacionalidades_id" class="form-label small fw-semibold">Nacionalidad *</label>
                                        <select class="form-select form-select-sm" id="modal_garante_nacionalidades_id" required>

                                        </select>
                                    </div>

                                    <div class="col-md-12">
                                        <label for="modal_garante_correo" class="form-label small fw-semibold">Correo Electrónico (opcional)</label>
                                        <input type="email" maxlength="60" class="form-control form-control-sm" id="modal_garante_correo" placeholder="No requerido" disabled>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="modal_garante_direccion" class="form-label small fw-semibold">Dirección Residencial *</label>
                                        <textarea class="form-control form-control-sm" id="modal_garante_direccion" rows="2" required></textarea>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="modal_garante_referencia_direccion" class="form-label small fw-semibold">Referencia de Llegada (opcional)</label>
                                        <textarea class="form-control form-control-sm" id="modal_garante_referencia_direccion" rows="2" disabled></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- BLOQUE 2: DATOS LABORALES (Tabla: clientes_empresas) -->
                            <div class="tab-pane fade" id="m-tab-laboral" role="tabpanel">
                            
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label for="modal_garante_empresa" class="form-label small fw-semibold">Empresa / Lugar de Trabajo *</label>
                                        <input type="text" maxlength="40" class="form-control form-control-sm" id="modal_garante_empresa" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="modal_garante_cargo" class="form-label small fw-semibold">Cargo / Puesto *</label>
                                        <input type="text" maxlength="30" class="form-control form-control-sm" id="modal_garante_cargo" required>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <label for="modal_garante_tiempo_laborando" class="form-label small fw-semibold">Año Ingreso *</label>
                                        <input type="number" inputmode="numeric" min="1960" max="<?= date('Y') ?>" class="form-control form-control-sm solo-numeros" id="modal_garante_tiempo_laborando" placeholder="<?= date('Y') ?>" required>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <label for="modal_garante_sueldo" class="form-label small fw-semibold">Sueldo Mensual (RD$) *</label>
                                        <input type="number" inputmode="numeric" min="0" step="1" class="form-control form-control-sm solo-numeros" id="modal_garante_sueldo" required>
                                    </div>
                                    <div class="col-sm-6 col-md-4">
                                        <label for="modal_garante_telefono_empresa" class="form-label small fw-semibold">Teléfono Empresa *</label>
                                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="15" class="form-control form-control-sm solo-numeros telefono" id="modal_garante_telefono_empresa" placeholder="809-000-0000" required>
                                    </div>
                                    <div class="col-12">
                                        <label for="modal_garante_direccion_empresa" class="form-label small fw-semibold">Dirección de la Empresa *</label>
                                        <input type="text" class="form-control form-control-sm" id="modal_garante_direccion_empresa" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success btn-sm fw-semibold">
                            <i class="fa-solid fa-check me-1"></i> Guardar y Asociar Garante
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>