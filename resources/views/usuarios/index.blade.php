@extends('layouts.app')

@section('pagename', 'Administrar Usuarios')

@section('content')
    <div class="container">
        <h1 class="mb-3">Usuarios del Sistema</h1>

        <div class="d-flex justify-content-between align-items-center mb-4">
            @can('Usuarios - Crear')
                <button class="btn btn-primary" id="btn-create-user" data-bs-toggle="modal" data-bs-target="#createModal">
                    Crear Usuario
                </button>
            @endcan
        </div>

        <table id="usuarios-table" class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Username</th>
                    <th>Rol</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($usuarios as $usuario)
                    <tr>
                        <td>{{ $usuario->name }}</td>
                        <td>{{ $usuario->email }}</td>
                        <td>{{ $usuario->username }}</td>
                        <td>
                            @foreach ($usuario->roles as $rol)
                                <span class="badge bg-secondary">{{ $rol->name }}</span>
                            @endforeach
                        </td>
                        <td>
                            <div class="d-flex justify-content-center gap-2">
                                @can('Usuarios - Editar')
                                    <button class="btn btn-warning btn-sm" title="Editar Usuario" data-bs-toggle="modal"
                                        data-bs-target="#editModal" data-id="{{ $usuario->id }}"
                                        data-name="{{ $usuario->name }}" data-email="{{ $usuario->email }}"
                                        data-username="{{ $usuario->username }}"
                                        data-role="{{ $usuario->roles->first()->name ?? '' }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                @endcan

                                @can('Usuarios - Eliminar')
                                    <button class="btn btn-danger btn-sm delete-user" data-id="{{ $usuario->id }}"
                                        title="Eliminar Usuario">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Modales -->
    {{-- @include('usuarios.create') --}}
    @include('usuarios.create', [
        'roles' => $roles,
        'camaras' => $camaras,
        'camara' => $camara,
    ])
    @include('usuarios.edit')
@endsection


<!-- Scripts de cada página -->
@push('scripts')
    @include('usuarios.scripts')
@endpush
