<div class="modal fade" id="editRoleModal" tabindex="-1" aria-labelledby="editRoleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="editRoleForm" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="id" id="editRoleId">

                <div class="modal-header">
                    <h5 class="modal-title" id="editRoleModalLabel">Editar Rol</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="editRoleName">Nombre del Rol</label>
                        <input type="text" class="form-control" id="editRoleName" name="nombre" required>
                    </div>

                    <div class="form-group">
                        <label>Permisos disponibles</label>

                        @foreach ($permisos as $modulo => $grupoPermisos)
                            <div class="mt-3">
                                <h6 class="text-primary"><strong>{{ $modulo }}</strong></h6>
                                <div class="row">
                                    @foreach ($grupoPermisos as $permiso)
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permisos[]"
                                                    value="{{ $permiso->name }}" id="permiso_edit_{{ $permiso->id }}">
                                                <label class="form-check-label" for="permiso_edit_{{ $permiso->id }}">
                                                    {{ Str::after($permiso->name, ' - ') }}
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                    </div>
                </div>

                <div class="modal-footer">
                    <div class="d-flex justify-content-end gap-2">
                        <span id="editRoleFeedback" class="text-danger me-auto"></span>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Actualizar Rol</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
