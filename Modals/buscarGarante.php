    <!-- MODAL 1: BUSCAR GARANTE EXISTENTE (Reutiliza la tabla clientes) -->
    <div class="modal fade" id="modalBuscarGarante" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white py-2">
                    <h6 class="modal-title"><i class="fa-solid fa-user-shield me-2"></i>Seleccionar Garante Existente</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="buscarGaranteTexto" class="form-label small fw-semibold">Buscar por documento o nombre</label>
                        <input type="search" class="form-control form-control-sm" id="buscarGaranteTexto" autocomplete="off">
                    </div>
                    <table class="table table-hover table-sm w-100" id="dtGarantesExistentes">
                        <thead class="table-light">
                            <tr>
                                <th>Documento</th>
                                <th>Nombre</th>
                                <th>Apellido</th>
                                <th>Teléfono</th>
                                <th>Perfil</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>