@extends('layouts.app')

@section('pagename', 'Roles y Permisos')

@section('content')
    <div class="container">
        <h1 class="mb-3">Gestión de Roles y Permisos</h1>

        {{-- ✅ Modal de creación con permisos agrupados globales --}}
        @include('roles.create', ['permisos' => $permisosAgrupados])

        @can('Roles y Permisos - Crear')
            <button class="btn btn-primary mb-3" id="btn-create-role" data-bs-toggle="modal" data-bs-target="#createRoleModal">
                Crear Rol
            </button>
        @endcan

        <table id="roles-table" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Rol</th>
                    <th>Permisos</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($roles as $rol)
                    <tr>
                        <td>{{ $rol->name }}</td>
                        <td>
                            @php
                                // ✅ Agrupar los permisos del rol actual (no todos)
                                $permisosDelRolAgrupados = $rol->permissions->groupBy(function ($permiso) {
                                    return Str::before($permiso->name, ' - ');
                                });
                            @endphp

                            @foreach ($permisosDelRolAgrupados as $modulo => $permisos)
                                <div class="mb-2">
                                    <strong>{{ $modulo }}</strong><br>
                                    @foreach ($permisos as $permiso)
                                        <span class="badge bg-info text-dark">
                                            {{ Str::after($permiso->name, ' - ') }}
                                        </span>
                                    @endforeach
                                </div>
                            @endforeach
                        </td>
                        <td>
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
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @include('roles.edit', ['permisos' => $permisosAgrupados])
@endsection

@section('scripts')
    @include('roles.scripts')
@endsection
