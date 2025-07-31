<section class="mb-4">
    <div class="mb-3">
        <h4 class="fw-bold text-danger">Eliminar Cuenta</h4>
        <p class="text-muted mb-0">
            Una vez que elimines tu cuenta, todos tus datos serán borrados permanentemente.
            Asegúrate de guardar la información que desees conservar antes de continuar.
        </p>
    </div>

    <!-- Botón para abrir el modal -->
    <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">
        Eliminar cuenta
    </button>

    <!-- Modal de confirmación -->
    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('profile.destroy') }}">
                @csrf
                @method('DELETE')

                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="confirmDeleteModalLabel">¿Estás seguro?</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body">
                        <p>
                            Una vez que elimines tu cuenta, toda la información será eliminada de forma permanente.
                            Ingresa tu contraseña para confirmar esta acción.
                        </p>

                        <div class="mb-3">
                            <label for="delete_password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="delete_password" name="password"
                                placeholder="Contraseña" required>
                            @error('password', 'userDeletion')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Eliminar cuenta</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>
