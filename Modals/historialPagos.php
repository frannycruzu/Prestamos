    <!-- MODAL 2: HISTORIAL DE PAGOS DEL PRÉSTAMO SELECCIONADO -->
    <div class="modal fade" id="modalHistorialPagos" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
            <div class="modal-content">
                <div class="modal-header bg-info text-dark py-2">
                    <h6 class="modal-title fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Historial de Recibos del Préstamo</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped align-middle mb-0 small" id="tablaHistorialRecibosPrestamo">
                            <thead class="table-light">
                                <tr>
                                    <th>Recibo #</th>
                                    <th>Fecha</th>
                                    <th>Tipo Pago</th>
                                    <th>Forma Pago</th>
                                    <th class="text-end">Monto</th>
                                    <th class="text-end">Bal. Posterior</th>
                                    <th>Cajero</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
