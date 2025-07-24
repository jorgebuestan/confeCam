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
                        <input type="text" class="form-control" id="createUsername" name="username" required>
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
                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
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
