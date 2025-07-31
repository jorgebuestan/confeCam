<div class="modal fade" id="createRoleModal" tabindex="-1" aria-labelledby="createRoleModalLabel" aria-hidden="true">
    {{-- @php dd($permisos); @endphp --}}
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="createRoleForm" method="POST" action="{{ route('roles.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="createRoleModalLabel">Crear Nuevo Rol</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="createRoleName">Nombre del Rol</label>
                        <input type="text" class="form-control" id="createRoleName" name="name" required>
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
                                                    value="{{ $permiso->name }}" id="permiso_{{ $permiso->id }}">
                                                <label class="form-check-label" for="permiso_{{ $permiso->id }}">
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
                        <span id="createRoleFeedback" class="text-danger me-auto"></span>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear Rol</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
