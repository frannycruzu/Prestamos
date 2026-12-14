    <!-- MODAL BUSCAR CLIENTE -->
    <div class="modal fade" id="modalBuscarCliente" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-lg-down">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title"><i class="fas fa-users me-2"></i>Seleccionar Cliente</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="text" id="filtroClienteModal" class="form-control mb-3" placeholder="Escriba nombre o cédula para filtrar...">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle" id="tablaSeleccionClientes">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Documento</th>
                                    <th>Nombre</th>
                                    <th>Apellido</th>
                                    <th>Teléfono</th>
                                    <th>Límite de crédito</th>
                                    <th>Crédito adeudado</th>
                                    <th>Crédito disponible</th>
                                    <th>Prestamos activos</th>

                                </tr>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>