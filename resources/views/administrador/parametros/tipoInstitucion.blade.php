@extends('layouts.app')

@section('suppress_global_success', 'true')

@section('pagename', 'Parámetros - Tipos de Institución')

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
                        <h2 class="card-title">Nuevo Tipo de Institución</h2>
                    </header>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.parametros_tipos_institucion_store') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="nombreTipoInstitucion" class="form-label">Nombre del Tipo de Institución <span class="text-danger">*</span></label>
                                <input type="text" id="nombreTipoInstitucion" name="nombreTipoInstitucion" class="form-control"
                                       value="{{ old('nombreTipoInstitucion') }}" maxlength="255" required autocomplete="off"
                                       placeholder="Ejemplo: Cámara de Comercio">
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Guardar Tipo de Institución</button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>

            {{-- Tabla de tipos de institución --}}
            <div class="col-lg-7">
                <section class="card h-100">
                    <header class="card-header d-flex align-items-center flex-wrap gap-3">
                        <h2 class="card-title mb-0">Listado de Tipos de Institución</h2>
                        <span class="badge bg-primary">{{ $tipos->count() }}</span>
                    </header>
                    <div class="card-body p-0">
                        <div class="table-responsive p-3">
                            @if($tipos->isEmpty())
                                <p class="text-muted mb-0">Aún no existen tipos de instituciones registrados.</p>
                            @else
                                <table class="table table-striped align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Nombre del Tipo de Institución</th>
                                            <th>Estado</th>
                                            <th class="text-center">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($tipos as $tipo)
                                            <tr>
                                                <td>{{ $tipo->id }}</td>
                                                <td>{{ $tipo->nombreTipoInstitucion }}</td>
                                                <td>
                                                    @if($tipo->estado)
                                                        <span class="badge bg-success">Activo</span>
                                                    @else
                                                        <span class="badge bg-danger">Inactivo</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    {{-- Botón Editar --}}
                                                    <button type="button"
                                                            class="btn btn-outline-warning btn-sm rounded-circle me-1"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalEditarTipoInstitucion"
                                                            data-id="{{ $tipo->id }}"
                                                            data-nombre="{{ $tipo->nombreTipoInstitucion }}">
                                                        <i class="fa fa-pen" style="color:rgba(0, 0, 0, 1);"></i>
                                                    </button>

                                                    {{-- Botón Eliminar --}}
                                                    <button type="button"
                                                            class="btn btn-outline-danger btn-sm rounded-circle"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalEliminarTipoInstitucion"
                                                            data-id="{{ $tipo->id }}"
                                                            data-nombre="{{ $tipo->nombreTipoInstitucion }}"
                                                            title="Eliminar tipo de institución">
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
    <div class="modal fade" id="modalEditarTipoInstitucion" tabindex="-1" aria-labelledby="modalEditarTipoInstitucionLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" id="formEditarTipoInstitucion">
                @csrf
                @method('PUT')
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalEditarTipoInstitucionLabel">Editar Tipo de Institución</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editNombreTipoInstitucion" class="form-label">Nombre del Tipo de Institución</label>
                            <input type="text" id="editNombreTipoInstitucion" name="nombreTipoInstitucion" class="form-control" required maxlength="255">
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

    {{-- Modal Eliminar (actualizado con mismo estilo del anterior) --}}
    <div class="modal fade" id="modalEliminarTipoInstitucion" tabindex="-1" aria-labelledby="modalEliminarTipoInstitucionLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content text-center border-0 shadow-lg p-4">

                {{-- Ícono de advertencia --}}
                <div class="mx-auto mb-3"
                     style="width:70px; height:70px; border-radius:50%; background-color:#FFF4E5; display:flex; align-items:center; justify-content:center;">
                    <i class="fa fa-exclamation fs-1" style="color:#F4B266;"></i>
                </div>

                {{-- Título --}}
                <h3 class="fw-bold mb-2" style="color:#333;">¿Eliminar Institución?</h3>

                {{-- Texto descriptivo --}}
                <p class="text-muted mb-4">
                    Esta acción no se puede deshacer.<br>
                    Se eliminará "<span id="nombreTipoInstitucionAEliminar" class="fw-semibold text-dark"></span>".
                </p>

                {{-- Botones --}}
                <div class="d-flex justify-content-center gap-2">
                    <form id="formEliminarTipoInstitucion" method="POST" style="display:inline;">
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

    {{-- Script para pasar datos al modal de editar --}}
    <script>
        const modalEditarTipoInstitucion = document.getElementById('modalEditarTipoInstitucion');
        modalEditarTipoInstitucion.addEventListener('show.bs.modal', event => {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const nombre = button.getAttribute('data-nombre');
            const form = document.getElementById('formEditarTipoInstitucion');
            form.action = `/tipos-institucion/${id}`;
            document.getElementById('editNombreTipoInstitucion').value = nombre;
        });
    </script>

    {{-- Script para pasar datos al modal de eliminar --}}
    <script>
        const modalEliminarTipoInstitucion = document.getElementById('modalEliminarTipoInstitucion');
        modalEliminarTipoInstitucion.addEventListener('show.bs.modal', event => {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const nombre = button.getAttribute('data-nombre');
            const form = document.getElementById('formEliminarTipoInstitucion');
            form.action = `/tipos-institucion/${id}`;
            document.getElementById('nombreTipoInstitucionAEliminar').textContent = nombre;
        });
    </script>
@endsection
