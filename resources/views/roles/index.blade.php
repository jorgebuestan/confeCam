@extends('layouts.app')

@section('pagename', 'Roles y Permisos')

@section('content')
    <div class="container">
        <h1 class="mb-3">Gestión de Roles y Permisos</h1>

        {{-- ✅ Modal de creación con permisos agrupados globales --}}
        @include('roles.create', ['permisos' => $permisosAgrupados])

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            @can('Roles y Permisos - Crear')
                <div>
                    <button class="btn btn-primary" id="btn-create-role" data-bs-toggle="modal" data-bs-target="#createRoleModal">
                        Crear Rol
                    </button>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label for="selectPorPagina" class="mb-0">Mostrar:</label>
                    <select id="selectPorPagina" class="form-select form-select-sm w-auto">
                        <option value="2" selected>2</option>
                        <option value="4">4</option>
                        <option value="6">6</option>
                    </select>
                    <input type="text" id="buscadorRoles" class="form-control form-control-sm"
                        placeholder="Buscar rol o permiso...">
                </div>
            @endcan
        </div>

        <div class="row" id="contenedorRoles">
            @foreach ($roles as $rol)
                <div class="col-md-6 mb-4 rol-card" data-nombre="{{ strtolower($rol->name) }}">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">{{ $rol->name }}</h5>
                            <div class="d-flex gap-2">
                                @can('Roles y Permisos - Editar')
                                    <button class="btn btn-sm btn-warning edit-role-btn" data-id="{{ $rol->id }}"
                                        data-name="{{ $rol->name }}"
                                        data-permisos="{{ $rol->permissions->pluck('name')->toJson() }}" data-bs-toggle="modal"
                                        data-bs-target="#editRoleModal" title="Editar Rol">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                @endcan

                                @can('Roles y Permisos - Eliminar')
                                    <button class="btn btn-sm btn-danger delete-role-btn" data-id="{{ $rol->id }}"
                                        title="Eliminar Rol">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endcan
                            </div>
                        </div>

                        <div class="card-body">
                            @php
                                $permisosDelRolAgrupados = $rol->permissions->groupBy(function ($permiso) {
                                    return Str::before($permiso->name, ' - ');
                                });
                            @endphp

                            @foreach ($permisosDelRolAgrupados as $modulo => $permisos)
                                <div class="mb-3">
                                    <strong>{{ $modulo }}</strong><br>
                                    @foreach ($permisos as $permiso)
                                        <span class="badge bg-info text-dark mb-1">
                                            {{ Str::after($permiso->name, ' - ') }}
                                        </span>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <nav aria-label="Paginación de roles" class="mt-3">
            <ul class="pagination justify-content-center" id="paginacionRoles"></ul>
        </nav>
    </div>

    @include('roles.edit', ['permisos' => $permisosAgrupados])
@endsection

@section('scripts')
    @include('roles.scripts')
@endsection
