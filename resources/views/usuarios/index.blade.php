@extends('layouts.app')

@section('pagename', 'Administrar Usuarios')

@section('content')
    <div class="container">
        <h1 class="mb-3">Usuarios del Sistema</h1>

        @can('Crear Usuarios')
            <button class="btn btn-primary mb-3" id="btn-create-user" data-bs-toggle="modal" data-bs-target="#createModal">
                Crear Usuario
            </button>
        @endcan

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
                            @can('Editar Usuarios')
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal"
                                    data-id="{{ $usuario->id }}" data-name="{{ $usuario->name }}"
                                    data-email="{{ $usuario->email }}" data-username="{{ $usuario->username }}"
                                    data-role="{{ $usuario->roles->first()->name ?? '' }}">
                                    Editar
                                </button>
                            @endcan

                            @can('Eliminar Usuarios')
                                <button class="btn btn-danger btn-sm delete-user" data-id="{{ $usuario->id }}">
                                    Eliminar
                                </button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Modales -->
    @include('usuarios.create')
    @include('usuarios.edit')
@endsection

@section('scripts')
   @include('usuarios.scripts')
@endsection
