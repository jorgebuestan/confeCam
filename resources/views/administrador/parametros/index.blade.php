@extends('layouts.app')

@section('suppress_global_success', 'true')

@section('pagename', 'Parámetros - Cargos')

@section('content')
    <div class="container">
        <div class="col-lg-11 text-end my-4 d-flex justify-content-start">
            <a href="{{ route('dashboard') }}" id="backToDashboard" class="btn btn-outline-secondary btn-sm">← Volver al dashboard</a>
        </div>

        {{-- Mensajes --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-3">
            {{-- Formulario --}}
            <div class="col-lg-5">
                <section class="card h-100">
                    <header class="card-header">
                        <h2 class="card-title">Nuevo Cargo</h2>
                    </header>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.parametros_cargos_store') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="nombreCargos" class="form-label">Nombre del Cargo <span class="text-danger">*</span></label>
                                <input type="text" id="nombreCargos" name="nombreCargos" class="form-control"
                                       value="{{ old('nombreCargos') }}" maxlength="255" required autocomplete="off"
                                       placeholder="Ejemplo: Gerente de Ventas">
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Guardar Cargo</button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>

            {{-- Tabla de cargos --}}
            <div class="col-lg-7">
                <section class="card h-100">
                    <header class="card-header d-flex align-items-center flex-wrap gap-3">
                        <h2 class="card-title mb-0">Listado de Cargos</h2>
                        <span class="badge bg-primary">{{ $cargos->count() }}</span>
                    </header>
                    <div class="card-body p-0">
                        <div class="table-responsive p-3">
                            @if($cargos->isEmpty())
                                <p class="text-muted mb-0">Aún no existen cargos registrados.</p>
                            @else
                                <table class="table table-striped align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Nombre del Cargo</th>
                                            <th class="text-center">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($cargos as $cargo)
                                            <tr>
                                                <td>{{ $cargo->id }}</td>
                                                <td>{{ $cargo->nombreCargos }}</td>
                                                <td class="text-center">
                                                    {{-- Botón Editar --}}
                                                    <button type="button"
                                                            class="btn btn-outline-warning btn-sm rounded-circle me-1"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalEditarCargo"
                                                            data-id="{{ $cargo->id }}"
                                                            data-nombre="{{ $cargo->nombreCargos }}">
                                                        <i class="fa fa-pen" style="color:rgba(0, 0, 0, 1);"></i>
                                                    </button>

                                                    {{-- Botón Eliminar --}}
                                                    <button type="button"
                                                            class="btn btn-outline-danger btn-sm rounded-circle"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalEliminarCargo"
                                                            data-id="{{ $cargo->id }}"
                                                            data-nombre="{{ $cargo->nombreCargos }}"
                                                            title="Eliminar cargo">
                                                        <i class="fa fa-trash" style="color:rgba(0, 0, 0, 1);"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    {{-- Modal Editar --}}
    <div class="modal fade" id="modalEditarCargo" tabindex="-1" aria-labelledby="modalEditarCargoLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" id="formEditarCargo">
                @csrf
                @method('PUT')
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalEditarCargoLabel">Editar Cargo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editNombreCargo" class="form-label">Nombre del Cargo</label>
                            <input type="text" id="editNombreCargo" name="nombreCargos" class="form-control" required maxlength="255">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Eliminar --}}
    <div class="modal fade" id="modalEliminarCargo" tabindex="-1" aria-labelledby="modalEliminarCargoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content text-center border-0 shadow-lg p-4">

                {{-- Ícono de advertencia --}}
                <div class="mx-auto mb-3"
                     style="width:70px; height:70px; border-radius:50%; background-color:#FFF4E5; display:flex; align-items:center; justify-content:center;">
                    <i class="fa fa-exclamation fs-1" style="color:#F4B266;"></i>
                </div>

                {{-- Accion Eliminar --}}
                <h3 class="fw-bold mb-2" style="color:#333;">¿Eliminar Cargo?</h3>

                {{-- Texto accion eliminar --}}
                <p class="text-muted mb-4">
                    Esta acción no se puede deshacer.<br>
                    Se eliminará el cargo <span id="nombreCargoAEliminar" class="fw-semibold text-dark"></span>.
                </p>

                {{-- Botones --}}
                <div class="d-flex justify-content-center gap-2">
                    <form id="formEliminarCargo" method="POST" style="display:inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="btn btn-danger px-4 fw-semibold"
                                style="border-radius:8px;">
                            Sí, eliminar
                        </button>
                    </form>

                    <button type="button"
                            class="btn btn-primary px-4 fw-semibold"
                            data-bs-dismiss="modal"
                            style="border-radius:8px;">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- JS para pasar datos al modal de editar --}}
    <script>
        const modalEditarCargo = document.getElementById('modalEditarCargo');
        modalEditarCargo.addEventListener('show.bs.modal', event => {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const nombre = button.getAttribute('data-nombre');
            const form = document.getElementById('formEditarCargo');
            form.action = `/cargo/${id}`;
            document.getElementById('editNombreCargo').value = nombre;
        });
    </script>

    {{-- JS para pasar datos al modal de eliminar --}}
    <script>
        const modalEliminarCargo = document.getElementById('modalEliminarCargo');
        modalEliminarCargo.addEventListener('show.bs.modal', event => {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const nombre = button.getAttribute('data-nombre');
            const form = document.getElementById('formEliminarCargo');
            form.action = `/cargo/${id}`;
            document.getElementById('nombreCargoAEliminar').textContent = nombre;
        });
    </script>
@endsection
