<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg"> {{-- ancho un poco mayor para 2 columnas --}}
        <div class="modal-content">
            <form id="createUserForm" autocomplete="off">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title" id="createModalLabel">Crear Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        {{-- Fila 1 --}}
                        <div class="col-12 col-md-6">
                            <label for="createName" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="createName" name="name" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="createEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="createEmail" name="email"
                                autocomplete="email" required>
                        </div>

                        {{-- Fila 2 --}}
                        <div class="col-12 col-md-6">
                            <label for="createUsername" class="form-label">Usuario</label>
                            <input type="text" class="form-control" id="createUsername" name="username"
                                maxlength="10" inputmode="numeric" pattern="\d{10}" autocomplete="off" required>
                            <div id="createUsernameError" class="text-danger mt-1" style="display:none;">
                                El usuario debe ser el número de cédula.
                            </div>

                        </div>

                        <div class="col-12 col-md-6">
                            <label for="createPassword" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="createPassword" name="password"
                                autocomplete="new-password" required>
                        </div>

                        {{-- Fila 3 --}}
                        <div class="col-12 col-md-6">
                            <label for="createPassword_confirmation" class="form-label">Confirmar Contraseña</label>
                            <input type="password" class="form-control" id="createPassword_confirmation"
                                name="password_confirmation" autocomplete="new-password" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="createRole" class="form-label">Rol</label>
                            <select id="createRole" class="form-control" name="rol" required>
                                <option value="" disabled selected>Seleccione un rol</option>
                                @foreach ($roles as $nombreRol)
                                    <option value="{{ $nombreRol }}">{{ $nombreRol }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Fila 4: Cámara (solo Superadmin tiene selector) --}}
                        @role('Superadministrador')
                            <div class="col-12 col-md-6">
                                <label for="createCamara" class="form-label">Cámara</label>
                                <select id="createCamara" class="form-control" name="camara_id" required>
                                    <option value="" disabled selected>Seleccione una cámara</option>
                                    @foreach ($camaras as $c)
                                        <option value="{{ $c->id }}">{{ $c->razon_social }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <div class="col-12 col-md-6">
                                <label class="form-label">Cámara</label>
                                <input type="text" class="form-control" value="{{ $camara->razon_social ?? '—' }}" readonly>
                            </div>
                        @endrole
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary">Guardar Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>
