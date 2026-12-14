<!-- MODAL 1: LISTADO COMPLETO DE PRÉSTAMOS ACTIVOS -->
<div class="modal fade" id="modalListaPrestamosActivos" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title"><i class="fa-solid fa-hand-holding-dollar me-2"></i>Préstamos Activos Disponibles para Cobro</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Input de búsqueda personalizado -->
                <div class="input-group input-group-sm mb-3">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-primary"></i></span>
                    <input type="text" class="form-control" id="buscadorModalPrestamos" placeholder="Filtrar por # préstamo, cédula o nombre del cliente...">
                    <span class="input-group-text bg-light text-muted small">Doble clic para elegir</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle w-100 small" id="dtPrestamosActivosModal" style="cursor: pointer;">
                        <thead class="table-light">
                            <tr>
                                <th># Préstamo</th>
                                <th>Cédula</th>
                                <th>Cliente</th>
                                <th class="text-end">Cap. Pendiente</th>
                                <th class="text-center">Cuotas Venc.</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>