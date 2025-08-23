<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="createUserForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="createModalLabel">Crear Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="createName">Nombre</label>
                        <input type="text" class="form-control" id="createName" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="createEmail">Email</label>
                        <input type="email" class="form-control" id="createEmail" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="createUsername">Username</label>
                        <input type="text" class="form-control" id="createUsername" name="username" maxlength="13"
                            autocomplete="off" required>
                        <div id="createUsernameError" style="color: red; display: none;">
                            El usuario debe ser el RUC de la empresa
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="createPassword">Contraseña</label>
                        <input type="password" class="form-control" id="createPassword" name="password" required>
                    </div>
                    <div class="form-group">
                        <label for="createPassword_confirmation">Confirmar Contraseña</label>
                        <input type="password" class="form-control" id="createPassword_confirmation"
                            name="password_confirmation" required>
                    </div>
                    <div class="form-group">
                        <label for="createRole">Rol</label>
                        <select id="createRole" class="form-control" name="rol" required>
                            <option value="" disabled selected>Seleccione un rol</option>
                            @foreach ($roles as $nombreRol)
                                <option value="{{ $nombreRol }}">{{ $nombreRol }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-primary">Guardar Usuario</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>


