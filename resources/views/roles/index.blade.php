@extends('layouts.app')

@section('pagename', 'Roles y Permisos')

@section('content')
    <div class="container">
        <h1 class="mb-3">Gestión de Roles y Permisos</h1>

        @can('Crear Roles')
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
                            @foreach ($rol->permissions as $permiso)
                                <span class="badge bg-info text-dark">{{ $permiso->name }}</span>
                            @endforeach
                        </td>
                        <td>
                            @can('Editar Roles')
                                <button class="btn btn-sm btn-warning edit-role-btn" data-id="{{ $rol->id }}"
                                    data-name="{{ $rol->name }}"
                                    data-permisos="{{ $rol->permissions->pluck('name')->toJson() }}" data-bs-toggle="modal"
                                    data-bs-target="#editRoleModal">
                                    Editar
                                </button>
                            @endcan
                            @can('Eliminar Roles')
                                <button class="btn btn-sm btn-danger delete-role-btn" data-id="{{ $rol->id }}">
                                    Eliminar
                                </button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @include('roles.create')
    @include('roles.edit')
@endsection

@section('scripts')
    @include('roles.scripts')
@endsection
