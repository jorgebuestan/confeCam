<div class="modal fade" id="editRoleModal" tabindex="-1" aria-labelledby="editRoleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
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
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Nombre del Rol</label>
                            <input type="text" class="form-control" id="editRoleName" name="name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Buscar permiso</label>
                            <input type="search" id="edit-perm-search" class="form-control"
                                placeholder="Filtrar por módulo, submódulo o acción…">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <span class="badge bg-light text-dark border w-100 text-center">
                                Seleccionados: <b id="edit-perm-count">0</b>
                            </span>
                        </div>
                    </div>

                    @php
                        $moduleIndex = 0;
                        $accId = 'permAccordion-edit';
                    @endphp
                    <div class="accordion" id="{{ $accId }}">
                        @foreach ($permTree as $module => $submodules)
                            @php
                                $moduleIndex++;
                                $headingId = "edit-heading-{$moduleIndex}";
                                $collapseId = "edit-collapse-{$moduleIndex}";
                            @endphp

                            <div class="accordion-item permission-module" data-module="{{ Str::lower($module) }}">
                                <h2 class="accordion-header" id="{{ $headingId }}">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#{{ $collapseId }}" aria-expanded="false"
                                        aria-controls="{{ $collapseId }}">
                                        <span class="fw-bold">{{ $module }}</span>
                                    </button>
                                </h2>

                                <div id="{{ $collapseId }}" class="accordion-collapse collapse"
                                    aria-labelledby="{{ $headingId }}">
                                    <div class="accordion-body">
                                        <div class="row g-4">
                                            @foreach ($submodules as $submodule => $perms)
                                                <div class="col-lg-6 col-xl-4 permission-submodule"
                                                    data-submodule="{{ Str::lower($submodule) }}"
                                                    data-module="{{ Str::lower($module) }}">
                                                    <div class="card border-0 shadow-sm h-100">
                                                        <div class="card-header bg-white">
                                                            <h6 class="mb-0 submodule-title">{{ $submodule }}</h6>
                                                        </div>
                                                        <div class="card-body">
                                                            <div class="row gy-2">
                                                                @foreach ($perms as $perm)
                                                                    <div class="col-12">
                                                                        <div class="form-check">
                                                                            <input
                                                                                class="form-check-input perm-checkbox-edit"
                                                                                type="checkbox" name="permissions[]"
                                                                                value="{{ $perm['id'] }}"
                                                                                id="ep-{{ $perm['id'] }}">
                                                                            <label class="form-check-label"
                                                                                for="ep-{{ $perm['id'] }}">
                                                                                <span
                                                                                    class="badge badge-action">{{ $perm['action'] }}</span>
                                                                            </label>
                                                                        </div>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div> {{-- /row --}}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div> {{-- /accordion --}}
                </div>

                <div class="modal-footer">
                    <span id="editRoleFeedback" class="text-danger me-auto"></span>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Actualizar Rol</button>
                </div>
            </form>
        </div>
    </div>
</div>
