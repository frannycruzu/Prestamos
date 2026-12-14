<!-- MODAL VISTA 360° DEL CLIENTE / GARANTE (Botón Ojo) -->
<div class="modal fade" id="modalDetalleCliente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content border-0 shadow">
            <!-- Cabecera con Identidad y Badge de Perfil -->
            <div class="modal-header bg-dark text-white py-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-eye"></i>
                    <h6 class="modal-title mb-0 fw-bold" id="det_nombre_titulo">Detalle del Expediente</h6>
                    <span class="badge" id="det_badge_perfil"></span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <!-- Resumen Financiero Rápido (Solo visible si es Cliente Oficial) -->
            <div class="bg-light border-bottom px-3 py-2" id="det_barra_credito">
                <div class="row text-center g-2 small">
                    <div class="col-12 col-sm-4 border-end">
                        <span class="text-muted d-block">Límite Aprobado</span>
                        <strong class="text-dark" id="det_limite_credito">RD$ 0.00</strong>
                    </div>
                    <div class="col-12 col-sm-4 border-end">
                        <span class="text-muted d-block">Capital Adeudado</span>
                        <strong class="text-danger" id="det_capital_adeudado">RD$ 0.00</strong>
                    </div>
                    <div class="col-12 col-sm-4">
                        <span class="text-muted d-block">Crédito Disponible</span>
                        <strong class="text-success" id="det_credito_disponible">RD$ 0.00</strong>
                    </div>
                </div>
            </div>

            <div class="modal-body p-3">
                <!-- Pestañas de Solo Lectura -->
                <ul class="nav nav-tabs nav-fill small fw-semibold mb-3" id="tabsDetalleCliente" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#det-tab-general" type="button">
                            1. General y Teléfonos
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#det-tab-laboral" type="button">
                            2. Datos Laborales
                        </button>
                    </li>
                    <li class="nav-item det-solo-cliente">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#det-tab-referencias" type="button">
                            3. Familiares y Ref.
                        </button>
                    </li>
                    <li class="nav-item det-solo-cliente">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#det-tab-garantes" type="button">
                            4. Garantes (<span id="det_count_garantes">0</span>)
                        </button>
                    </li>
                </ul>

                <div class="tab-content small">
                    <!-- PESTAÑA 1: GENERAL + TELÉFONOS -->
                    <div class="tab-pane fade show active" id="det-tab-general">
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6 col-md-4"><span class="text-muted d-block">Documento:</span><strong id="det_documento">-</strong></div>
                            <div class="col-sm-6 col-md-4"><span class="text-muted d-block">Fecha Nacimiento:</span><strong id="det_nacimiento">-</strong></div>
                            <div class="col-sm-6 col-md-4"><span class="text-muted d-block">Estado Civil:</span><strong id="det_estado_civil">-</strong></div>
                            <div class="col-sm-6 col-md-4"><span class="text-muted d-block">Nacionalidad:</span><strong id="det_nacionalidad">-</strong></div>
                            <div class="col-md-8"><span class="text-muted d-block">Correo Electrónico:</span><strong id="det_correo">-</strong></div>
                            <div class="col-12"><span class="text-muted d-block">Dirección:</span><strong id="det_direccion">-</strong></div>
                            <div class="col-12"><span class="text-muted d-block">Referencia de Llegada:</span><strong id="det_referencia">-</strong></div>
                        </div>
                        <h6 class="fw-bold text-primary border-top pt-2 mb-2"><i class="fa-solid fa-phone me-1"></i>Teléfonos</h6>
                        <div id="det_lista_telefonos" class="d-flex flex-wrap gap-2"></div>
                    </div>

                    <!-- PESTAÑA 2: LABORAL -->
                    <div class="tab-pane fade" id="det-tab-laboral">
                        <div id="det_contenido_laboral" class="row g-2"></div>
                    </div>

                    <!-- PESTAÑA 3: FAMILIARES Y REFERENCIAS -->
                    <div class="tab-pane fade" id="det-tab-referencias">
                        <h6 class="fw-bold text-primary mb-2">Familiares</h6>
                        <table class="table table-sm table-bordered mb-3">
                            <thead class="table-light"><tr><th>Nombre</th><th>Parentesco</th><th>Teléfono</th><th>Dirección</th><th>Cercano</th></tr></thead>
                            <tbody id="det_tbody_familiares"></tbody>
                        </table>
                        <h6 class="fw-bold text-primary mb-2">Referencias Personales</h6>
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light"><tr><th>Nombre</th><th>Teléfono</th></tr></thead>
                            <tbody id="det_tbody_referencias"></tbody>
                        </table>
                    </div>

                    <!-- PESTAÑA 4: GARANTES ASOCIADOS -->
                    <div class="tab-pane fade" id="det-tab-garantes">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light"><tr><th>Documento</th><th>Nombre del Garante</th><th>Teléfono</th><th>Asignado</th></tr></thead>
                            <tbody id="det_tbody_garantes"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Pie con Botón Directo a Edición -->
            <div class="modal-footer bg-light py-2 justify-content-between">
                <small class="text-muted" id="det_auditoria"></small>
                <div>
                    <a href="#" id="btnIrEditarDesdeModal" class="btn btn-warning btn-sm fw-semibold">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Editar Expediente
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>