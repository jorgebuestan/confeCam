<div class="modal fade" id="editRoleModal" tabindex="-1" aria-labelledby="editRoleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="editRoleForm">
                @csrf
                <input type="hidden" name="id" id="editRoleId">

                <div class="modal-header">
                    <h5 class="modal-title" id="editRoleModalLabel">Editar Rol</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="editRoleName">Nombre del Rol</label>
                        <input type="text" class="form-control" id="editRoleName" name="name" required>
                    </div>

                    <div class="form-group">
                        <label>Permisos asignados</label>
                        <div class="row">
                            @foreach ($permisos as $permiso)
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input permiso-checkbox" type="checkbox"
                                            name="permisos[]" value="{{ $permiso->name }}"
                                            id="edit_permiso_{{ $permiso->id }}">
                                        <label class="form-check-label" for="edit_permiso_{{ $permiso->id }}">
                                            {{ $permiso->name }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
