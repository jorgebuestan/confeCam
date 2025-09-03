<div class="modal fade" id="createRoleModal" tabindex="-1" aria-labelledby="createRoleLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl"> {{-- ancho grande para columnas --}}
        <div class="modal-content">
            <form id="createRoleForm" method="POST" action="{{ route('roles.store') }}">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title" id="createRoleLabel">Crear Rol</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    {{-- Nombre del rol + buscador de permisos --}}
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label">Nombre del rol</label>
                            <input type="text" name="name" id = 'createRoleName' class="form-control" required
                                placeholder="Ej. Operador Zonal">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Buscar permiso</label>
                            <input type="search" id="perm-search" class="form-control"
                                placeholder="Filtrar por módulo, submódulo o acción…">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="w-100 text-end">
                                <span class="badge bg-light text-dark border">
                                    Seleccionados: <b id="perm-count">0</b>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Acordeón por MÓDULO --}}
                    @php
                        $moduleIndex = 0;
                        $accId = 'permAccordion-create'; // id único para ESTE modal
                    @endphp

                    <div class="accordion" id="{{ $accId }}">
                        @foreach ($permTree as $module => $submodules)
                            @php
                                $moduleIndex++;
                                $headingId = "create-heading-{$moduleIndex}";
                                $collapseId = "create-collapse-{$moduleIndex}";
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
                                                                                class="form-check-input perm-checkbox"
                                                                                type="checkbox" name="permissions[]"
                                                                                value="{{ $perm['id'] }}"
                                                                                id="p-{{ $perm['id'] }}">
                                                                            <label class="form-check-label"
                                                                                for="p-{{ $perm['id'] }}">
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
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Rol</button>
                </div>
            </form>
        </div>
    </div>
</div>
