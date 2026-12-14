<!-- MODAL: AGREGAR USUARIO -->
<div class="modal fade" id="modalAgregarUsuario" tabindex="-1" aria-labelledby="tituloModalUsuario" aria-hidden="true"
    data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">

            <!-- Encabezado con el título y la "X" de cierre -->
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="tituloModalUsuario">
                    <i class="fas fa-user-shield me-2"></i>Registrar Nuevo Usuario
                </h5>
                <!-- Botón "X" blanco para cerrar el modal -->
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Cerrar"></button>
            </div>

            <!-- Cuerpo del Formulario -->
            <form id="formAgregarUsuario" autocomplete="off">
                <div class="modal-body">

                    <div class="mb-3">
                        <label for="nombre_completo" class="form-label fw-semibold">Nombre Completo <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nombre_completo" name="nombre_completo"
                            aria-describedby="invalidFeedbackNombre" placeholder="Ej. Ana María López" required>
                        <div id="invalidFeedbackNombre" class="invalid-feedback">
                            Este campo es obligatorio.
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="usuario" class="form-label fw-semibold">Usuario <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="usuario" name="usuario" placeholder="Ej. alopez"
                                aria-describedby="invalidFeedbackUsuario" required>
                            <div id="invalidFeedbackUsuario" class="invalid-feedback">
                                Este campo es obligatorio.
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="rol_registar" class="form-label fw-semibold">Rol <span
                                    class="text-danger">*</span></label>
                            <select class="form-select" id="rol_registar" name="rol" aria-describedby="invalidFeedbackRol"
                                required>
                                <option value="" selected disabled>Seleccione...</option>
                                <option value="Administrador">Administrador</option>
                                <option value="Oficial">Oficial de Crédito</option>
                                <option value="Cajero">Cajero</option>
                            </select>

                            <div id="invalidFeedbackRol" class="invalid-feedback">
                                Este campo es obligatorio.
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="correo" class="form-label fw-semibold">Correo Electrónico <span
                                class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="correo" name="correo"
                            placeholder="usuario@empresa.com" autocomplete="off" readonly
                            onfocus="this.removeAttribute('readonly')" aria-describedby="invalidFeedbackCorreo" required>
                        <div id="invalidFeedbackCorreo" class="invalid-feedback">
                            No cumple con la estructura de un correo.
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-7 mb-3 div-password">
                            <label for="password" class="form-label fw-semibold">Contraseña <span
                                    class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password"
                                placeholder="••••••••" autocomplete="off" readonly
                                onfocus="this.removeAttribute('readonly')" aria-describedby="invalidFeedbackPass" required>
                            <div id="invalidFeedbackPass" class="invalid-feedback">
                                La contraseña debe tener mínimo 8 caracteres e incluir letras, números y símbolos
                            </div>
                        </div>

                        <div class="col-md-5 mb-3">
                            <label for="estado" class="form-label fw-semibold">Estado</label>
                            <select class="form-select" id="estado" name="estado" aria-describedby="invalidFeedbackEstado">
                                <option value="" selected disabled>Seleccione...</option>
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                            <div id="invalidFeedbackEstado" class="invalid-feedback">
                                Este campo es obligatorio.
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Pie del Modal con botones de acción -->
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancelar
                    </button>
                    <button type="button" class="btn btn-primary" id="guardarUsuario">
                        <i class="fas fa-save me-1"></i>Guardar Usuario
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>