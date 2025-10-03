@extends('layouts.app')


@section('pagename')
    Documentos registrados por Socio
@endsection

@section('content')
    <div class="container">
        <div class="row">
            <div class="col-lg-11 text-end">
                &nbsp;
            </div>
            <div class="col-lg-1">
                <button type="button" class="mb-1 mt-1 me-1 btn btn-primary" id="volver">Regresar</button>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12 text-end">
                &nbsp;
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <section class="card" id="w3">
                    <header class="card-header">
                        <h2 class="card-title">Adjunta los documentos para el Socio
                            {{ $razon_social ?? 'Sin razón social' }}</h2>
                    </header>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="row align-items-start">
                                    <div class="col-md-3">
                                        Cédula
                                    </div>
                                    <div class="col-md-9">
                                        <div class="rowborder">
                                            @if (count($cedula) == 0)
                                                @can('Socios - Archivos Socios - Agregar')
                                                    <button class="btn btn-primary mb-3" data-toggle="modal"
                                                        data-target="#ModalCedula">Agregar</button>
                                                @endcan
                                            @else
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        @can('Socios - Archivos Socios - Agregar')
                                                            <button class="btn btn-primary mb-3" data-toggle="modal"
                                                                data-target="#ModalCedula">Agregar</button>
                                                        @endcan
                                                    </div>
                                                    <div class="col-md-9">
                                                        {{ count($cedula) }} Documento(s) cargado(s)
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        &nbsp;
                                                    </div>
                                                </div>
                                                @foreach ($cedula as $key => $item)
                                                    <div class="row">
                                                        <div class="col-md-2">
                                                            &nbsp;
                                                        </div>
                                                        <div class="col-md-6 boton-container boton-cedula">
                                                            @can('Socios - Archivos Socios - Ver')
                                                                <button type="button" class="btn btn-info"
                                                                    onclick="showFile('{{ $item->id }}')">Ver</button>
                                                            @endcan
                                                        </div>
                                                        <div class="col-md-3 d-flex align-items-center">
                                                            @can('Socios - Archivos Socios - Eliminar')
                                                                <button type="button" class="btn btn-danger"
                                                                    onclick="deleteArchivo('{{ $item->id }}')">Eliminar</button>
                                                            @endcan
                                                        </div>
                                                    </div>
                                                    @if (count($cedula) > 1)
                                                        <div class="row">
                                                            <div class="col-md-12">
                                                                &nbsp;
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-3">
                                        Foto
                                    </div>
                                    <div class="col-md-9">
                                        <div class="rowborder">
                                            @if (count($foto) == 0)
                                                @can('Socios - Archivos Socios - Agregar')
                                                    <button class="btn btn-primary mb-3" data-toggle="modal"
                                                        data-target="#ModalFoto">Agregar</button>
                                                @endcan
                                            @else
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        @can('Socios - Archivos Socios - Agregar')
                                                            <button class="btn btn-primary mb-3" data-toggle="modal"
                                                                data-target="#ModalFoto">Agregar</button>
                                                        @endcan
                                                    </div>
                                                    <div class="col-md-9">
                                                        {{ count($foto) }} Documento(s) cargado(s)
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        &nbsp;
                                                    </div>
                                                </div>
                                                @foreach ($foto as $key => $item)
                                                    <div class="row">
                                                        <div class="col-md-2">
                                                            &nbsp;
                                                        </div>
                                                        <div class="col-md-6 boton-container boton-foto">
                                                            @can('Socios - Archivos Socios - Ver')
                                                                <button type="button" class="btn btn-info"
                                                                    onclick="showFile('{{ $item->id }}')">Ver</button>
                                                            @endcan
                                                        </div>
                                                        <div class="col-md-3 d-flex align-items-center">
                                                            @can('Socios - Archivos Socios - Eliminar')
                                                                <button type="button" class="btn btn-danger"
                                                                    onclick="deleteArchivo('{{ $item->id }}')">Eliminar</button>
                                                            @endcan
                                                        </div>
                                                    </div>
                                                    @if (count($foto) > 1)
                                                        <div class="row">
                                                            <div class="col-md-12">
                                                                &nbsp;
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                &nbsp;
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-3">
                                        Nombramiento
                                    </div>
                                    <div class="col-md-9">
                                        <div class="rowborder">
                                            @if (count($nombramiento) == 0)
                                                @can('Socios - Archivos Socios - Agregar')
                                                    <button class="btn btn-primary mb-3" data-toggle="modal"
                                                        data-target="#ModalNombramiento">Agregar</button>
                                                @endcan
                                            @else
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        @can('Socios - Archivos Socios - Agregar')
                                                            <button class="btn btn-primary mb-3" data-toggle="modal"
                                                                data-target="#ModalNombramiento">Agregar</button>
                                                        @endcan
                                                    </div>
                                                    <div class="col-md-9">
                                                        {{ count($nombramiento) }} Documento(s) cargado(s)
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        &nbsp;
                                                    </div>
                                                </div>
                                                @foreach ($nombramiento as $key => $item)
                                                    <div class="row">
                                                        <div class="col-md-2">
                                                            &nbsp;
                                                        </div>
                                                        <div class="col-md-6 boton-container boton-nombramiento">
                                                            @can('Socios - Archivos Socios - Ver')
                                                                <button type="button" class="btn btn-info"
                                                                    onclick="showFile('{{ $item->id }}')">Ver</button>
                                                            @endcan
                                                        </div>
                                                        <div class="col-md-3 d-flex align-items-center">
                                                            @can('Socios - Archivos Socios - Eliminar')
                                                                <button type="button" class="btn btn-danger"
                                                                    onclick="deleteArchivo('{{ $item->id }}')">Eliminar</button>
                                                            @endcan
                                                        </div>
                                                    </div>
                                                    @if (count($nombramiento) > 1)
                                                        <div class="row">
                                                            <div class="col-md-12">
                                                                &nbsp;
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-3">
                                        RUC
                                    </div>
                                    <div class="col-md-9">
                                        <div class="rowborder">
                                            @if (count($ruc) == 0)
                                                @can('Socios - Archivos Socios - Agregar')
                                                    <button class="btn btn-primary mb-3" data-toggle="modal"
                                                        data-target="#ModalRuc">Agregar</button>
                                                @endcan
                                            @else
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        @can('Socios - Archivos Socios - Agregar')
                                                            <button class="btn btn-primary mb-3" data-toggle="modal"
                                                                data-target="#ModalRuc">Agregar</button>
                                                        @endcan
                                                    </div>
                                                    <div class="col-md-9">
                                                        {{ count($ruc) }} Documento(s) cargado(s)
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        &nbsp;
                                                    </div>
                                                </div>
                                                @foreach ($ruc as $key => $item)
                                                    <div class="row">
                                                        <div class="col-md-2">
                                                            &nbsp;
                                                        </div>
                                                        <div class="col-md-6 boton-container boton-ruc">
                                                            @can('Socios - Archivos Socios - Ver')
                                                                <button type="button" class="btn btn-info"
                                                                    onclick="showFile('{{ $item->id }}')">Ver</button>
                                                            @endcan
                                                        </div>
                                                        <div class="col-md-3 d-flex align-items-center">
                                                            @can('Socios - Archivos Socios - Eliminar')
                                                                <button type="button" class="btn btn-danger"
                                                                    onclick="deleteArchivo('{{ $item->id }}')">Eliminar</button>
                                                            @endcan
                                                        </div>
                                                    </div>
                                                    @if (count($ruc) > 1)
                                                        <div class="row">
                                                            <div class="col-md-12">
                                                                &nbsp;
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                &nbsp;
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-3">
                                        Varios
                                    </div>
                                    <div class="col-md-9">
                                        <div class="rowborder">
                                            @if (count($varios) == 0)
                                                @can('Socios - Archivos Socios - Agregar')
                                                    <button class="btn btn-primary mb-3" data-toggle="modal"
                                                        data-target="#ModalVarios">Agregar</button>
                                                @endcan
                                            @else
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        @can('Socios - Archivos Socios - Agregar')
                                                            <button class="btn btn-primary mb-3" data-toggle="modal"
                                                                data-target="#ModalVarios">Agregar</button>
                                                        @endcan
                                                    </div>
                                                    <div class="col-md-9">
                                                        {{ count($varios) }} Documento(s) cargado(s)
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        &nbsp;
                                                    </div>
                                                </div>
                                                @foreach ($varios as $key => $item)
                                                    <div class="row">
                                                        <div class="col-md-2">
                                                            &nbsp;
                                                        </div>
                                                        <div class="col-md-10">
                                                            {{ $item->titulo }}
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-md-2">
                                                            &nbsp;
                                                        </div>
                                                        <div class="col-md-3">
                                                            @can('Socios - Archivos Socios - Ver')
                                                                <button type="button" class="btn btn-info w-100"
                                                                    onclick="showFile('{{ $item->id }}')">Ver</button>
                                                            @endcan
                                                        </div>
                                                        <div class="col-md-3">
                                                            @can('Socios - Archivos Socios - Eliminar')
                                                                <button type="button" class="btn btn-danger w-100"
                                                                    onclick="deleteArchivo('{{ $item->id }}')">Eliminar</button>
                                                            @endcan
                                                        </div>
                                                    </div>
                                                    @if (count($varios) > 1)
                                                        <div class="row">
                                                            <div class="col-md-12">
                                                                &nbsp;
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-12">
                                        &nbsp;
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                &nbsp;
                            </div>
                            <div class="col-md-6">
                                &nbsp;
                            </div>
                        </div>
                    </div>
            </div>
            </section>
        </div>
    </div>
    </div>
    <div class="container">
        <!-- Modal -->
        <form enctype="multipart/form-data" class="modal fade" id="ModalCedula" tabindex="-1"
            aria-labelledby="ModalCedulaLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalCedulaLabel">Cédula del Socio</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="nombreArchivo">Nombre del Archivo</label>
                            <input type="text" class="form-control" id="nombreArchivo" name="nombreArchivo">

                        </div>
                        <div class="form-group">
                            <label for="exampleFormControlFile1">Archivo</label>
                            <input type="file" class="form-control-file" id="exampleFormControlFile1" name="file">
                            <input type="hidden" name="tipoDoc" value="1">
                            <input type="hidden" name="id_socio" id="id_socio" value="{{ $socio->id }}">
                        </div>
                        <div class="form-group">
                            Cédula del Socio
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-register-escritura">Guardar</button>
                    </div>
                </div>
            </div>
        </form>

        <form enctype="multipart/form-data" class="modal fade" id="ModalFoto" tabindex="-1"
            aria-labelledby="ModalFotoLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalFotoLabel">Foto del Socio</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="nombreArchivo">Nombre del Archivo</label>
                            <input type="text" class="form-control" id="nombreArchivo" name="nombreArchivo">

                        </div>
                        <div class="form-group">
                            <label for="exampleFormControlFile1">Archivo</label>
                            <input type="file" class="form-control-file" id="exampleFormControlFile1" name="file">
                            <input type="hidden" name="tipoDoc" value="4">
                            <input type="hidden" name="id_socio" id="id_socio" value="{{ $socio->id }}">
                        </div>
                        <div class="form-group">
                            Foto del Socio
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-register-estatuto">Guardar</button>
                    </div>
                </div>
            </div>
        </form>

        <form enctype="multipart/form-data" class="modal fade" id="ModalNombramiento" tabindex="-1"
            aria-labelledby="ModalNombramientoLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalNombramientoLabel">Nombramiento del Socio</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="nombreArchivo">Nombre del Archivo</label>
                            <input type="text" class="form-control" id="nombreArchivo" name="nombreArchivo">

                        </div>
                        <div class="form-group">
                            <label for="exampleFormControlFile1">Archivo</label>
                            <input type="file" class="form-control-file" id="exampleFormControlFile1" name="file">
                            <input type="hidden" name="tipoDoc" value="5">
                            <input type="hidden" name="id_socio" id="id_socio" value="{{ $socio->id }}">
                        </div>
                        <div class="form-group">
                            Nombramiento del Socio
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-register-nombramiento">Guardar</button>
                    </div>
                </div>
            </div>
        </form>

        <form enctype="multipart/form-data" class="modal fade" id="ModalRuc" tabindex="-1"
            aria-labelledby="ModalRucLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalRucLabel">Ruc del Socio</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="nombreArchivo">Nombre del Archivo</label>
                            <input type="text" class="form-control" id="nombreArchivo" name="nombreArchivo">

                        </div>
                        <div class="form-group">
                            <label for="exampleFormControlFile1">Archivo</label>
                            <input type="file" class="form-control-file" id="exampleFormControlFile1" name="file">
                            <input type="hidden" name="tipoDoc" value="6">
                            <input type="hidden" name="id_socio" id="id_socio" value="{{ $socio->id }}">
                        </div>
                        <div class="form-group">
                            Ruc del Socio
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-register-ruc">Guardar</button>
                    </div>
                </div>
            </div>
        </form>

        <form enctype="multipart/form-data" class="modal fade" id="ModalVarios" tabindex="-1"
            aria-labelledby="ModalVariosLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalVariosLabel">Documentos Varios del Socio</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="nombreArchivo">Nombre del Archivo</label>
                            <input type="text" class="form-control" id="nombreArchivo" name="nombreArchivo">

                        </div>
                        <div class="form-group">
                            <label for="exampleFormControlFile1">Archivo</label>
                            <input type="file" class="form-control-file" id="exampleFormControlFile1" name="file">
                            <input type="hidden" name="tipoDoc" value="8">
                            <input type="hidden" name="id_socio" id="id_socio" value="{{ $socio->id }}">
                        </div>
                        <div class="form-group">
                            Documentos Varios del Socio
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-register-varios">Guardar</button>
                    </div>
                </div>
            </div>
        </form>

    </div>
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function modalEdit(id, tit, est, cod) {
            $('#title-edit').val(tit);
            $('#state-edit').val(est);
            $('#thesis_id').val(id);
            $('#thesis_code').val(cod);
        }
    </script>

    <script src="https://code.jquery.com/jquery-1.11.1.min.js"></script>

    <script>
        // Regresar
        document.getElementById('volver')
            .addEventListener('click', () => window.location.href = "{{ route('admin.maestro_socios') }}");

        //jbuestan
        $("#btn-register-escritura").click(function() {
            var formData = new FormData(document.getElementById("ModalCedula"));

            // Cerrar el modal antes de enviar la solicitud 

            // Mostrar mensaje de carga mientras la solicitud está en curso
            Swal.fire({
                target: document.getElementById('ModalCedula'),
                title: 'Cargando...',
                text: 'Por favor espere, estamos procesando su solicitud.',
                allowOutsideClick: false, // Evitar que el usuario cierre el modal o la alerta
                didOpen: () => {
                    Swal.showLoading(); // Mostrar el icono de carga
                }
            });

            $.ajax({
                url: "{{ route('admin.registrar_documento_socio') }}",
                type: "post",
                dataType: "html",
                data: formData,
                cache: false,
                contentType: false,
                processData: false
            }).done(function(res) {
                // Obtener el mensaje de respuesta
                const msg = res.message ?? res.response?.msg ?? 'Archivo registrado correctamente.';

                // Mostrar mensaje de éxito
                Swal.fire({
                    target: document.getElementById('ModalCedula'),
                    icon: 'success',
                    title: '¡Éxito!',
                    text: msg,
                    confirmButtonText: 'Aceptar'
                }).then(() => {
                    $('#ModalCedula').modal('hide');
                    // Recargar la página si es necesario o realizar alguna otra acción
                    location.reload();
                });
            }).fail(function(res) {
                Swal.close();
                try {
                    const msg =
                        res.responseJSON?.message ||
                        res.responseJSON?.response?.msg ||
                        'No se pudo registrar el documento.';

                    // Mostrar mensaje de error
                    Swal.fire({
                        target: document.getElementById('ModalCedula'),
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        // Si hubo un error, reabrir el modal para que el usuario corrija la acción
                        $('#ModalCedula').modal('show');
                    });
                } catch (e) {
                    // Si ocurre un error al parsear, muestra un mensaje genérico
                    Swal.fire({
                        target: document.getElementById('ModalCedula'),
                        icon: 'error',
                        title: 'Error',
                        text: "Ocurrió un error al procesar la solicitud.",
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        // Si hubo un error, reabrir el modal para que el usuario corrija la acción
                        $('#ModalCedula').modal('show');
                    });
                }
                console.log(res); // Muestra el error en la consola para depuración
            });
        });

        $("#btn-register-estatuto").click(function() {
            var formData = new FormData(document.getElementById("ModalFoto"));

            Swal.fire({
                target: document.getElementById('ModalFoto'),
                title: 'Cargando...',
                text: 'Por favor espere, estamos procesando su solicitud.',
                allowOutsideClick: false, // Evitar que el usuario cierre el modal o la alerta
                didOpen: () => {
                    Swal.showLoading(); // Mostrar el icono de carga
                }
            });

            $.ajax({
                url: "{{ route('admin.registrar_documento_socio') }}",
                type: "post",
                dataType: "html",
                data: formData,
                cache: false,
                contentType: false,
                processData: false
            }).done(function(res) {
                const msg = res.message ?? res.response?.msg ?? 'Archivo registrado correctamente.';

                // Mostrar mensaje de éxito
                Swal.fire({
                    target: document.getElementById('ModalFoto'),
                    icon: 'success',
                    title: '¡Éxito!',
                    text: msg,
                    confirmButtonText: 'Aceptar'
                }).then(() => {
                    $('#ModalFoto').modal('hide');
                    // Recargar la página si es necesario o realizar alguna otra acción
                    location.reload();
                });
            }).fail(function(res) {
                try {
                    const msg =
                        res.responseJSON?.message ||
                        res.responseJSON?.response?.msg ||
                        'No se pudo registrar el documento.';


                    // Mostrar mensaje de error
                    Swal.fire({
                        target: document.getElementById('ModalFoto'),
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        // Si hubo un error, reabrir el modal para que el usuario corrija la acción
                        $('#ModalFoto').modal('show');
                    });
                } catch (e) {
                    // Si ocurre un error al parsear, muestra un mensaje genérico
                    Swal.fire({
                        target: document.getElementById('ModalFoto'),
                        icon: 'error',
                        title: 'Error',
                        text: "Ocurrió un error al procesar la solicitud.",
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        // Si hubo un error, reabrir el modal para que el usuario corrija la acción
                        $('#ModalFoto').modal('show');
                    });
                }
                console.log(res); // Muestra el error en la consola para depuración
            });
        });

        $("#btn-register-nombramiento").click(function() {
            var formData = new FormData(document.getElementById("ModalNombramiento"));

            // Cerrar el modal antes de enviar la solicitud 

            // Mostrar mensaje de carga mientras la solicitud está en curso
            Swal.fire({
                target: document.getElementById('ModalNombramiento'),
                title: 'Cargando...',
                text: 'Por favor espere, estamos procesando su solicitud.',
                allowOutsideClick: false, // Evitar que el usuario cierre el modal o la alerta
                didOpen: () => {
                    Swal.showLoading(); // Mostrar el icono de carga
                }
            });

            $.ajax({
                url: "{{ route('admin.registrar_documento_socio') }}",
                type: "post",
                dataType: "html",
                data: formData,
                cache: false,
                contentType: false,
                processData: false
            }).done(function(res) {
                const msg = res.message ?? res.response?.msg ?? 'Archivo registrado correctamente.';

                // Mostrar mensaje de éxito
                Swal.fire({
                    target: document.getElementById('ModalNombramiento'),
                    icon: 'success',
                    title: '¡Éxito!',
                    text: msg,
                    confirmButtonText: 'Aceptar'
                }).then(() => {
                    $('#ModalNombramiento').modal('hide');
                    // Recargar la página si es necesario o realizar alguna otra acción
                    location.reload();
                });
            }).fail(function(res) {
                try {
                    const msg =
                        res.responseJSON?.message ||
                        res.responseJSON?.response?.msg ||
                        'No se pudo registrar el documento.';

                    // Mostrar mensaje de error
                    Swal.fire({
                        target: document.getElementById('ModalNombramiento'),
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        // Si hubo un error, reabrir el modal para que el usuario corrija la acción
                        $('#ModalNombramiento').modal('show');
                    });
                } catch (e) {
                    // Si ocurre un error al parsear, muestra un mensaje genérico
                    Swal.fire({
                        target: document.getElementById('ModalNombramiento'),
                        icon: 'error',
                        title: 'Error',
                        text: "Ocurrió un error al procesar la solicitud.",
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        // Si hubo un error, reabrir el modal para que el usuario corrija la acción
                        $('#ModalNombramiento').modal('show');
                    });
                }
                console.log(res); // Muestra el error en la consola para depuración
            });
        });

        $("#btn-register-ruc").click(function() {
            var formData = new FormData(document.getElementById("ModalRuc"));

            // Cerrar el modal antes de enviar la solicitud 

            // Mostrar mensaje de carga mientras la solicitud está en curso
            Swal.fire({
                target: document.getElementById('ModalRuc'),
                title: 'Cargando...',
                text: 'Por favor espere, estamos procesando su solicitud.',
                allowOutsideClick: false, // Evitar que el usuario cierre el modal o la alerta
                didOpen: () => {
                    Swal.showLoading(); // Mostrar el icono de carga
                }
            });

            $.ajax({
                url: "{{ route('admin.registrar_documento_socio') }}",
                type: "post",
                dataType: "html",
                data: formData,
                cache: false,
                contentType: false,
                processData: false
            }).done(function(res) {
                const msg = res.message ?? res.response?.msg ?? 'Archivo registrado correctamente.';

                // Mostrar mensaje de éxito
                Swal.fire({
                    target: document.getElementById('ModalRuc'),
                    icon: 'success',
                    title: '¡Éxito!',
                    text: msg,
                    confirmButtonText: 'Aceptar'
                }).then(() => {
                    $('#ModalRuc').modal('hide');
                    // Recargar la página si es necesario o realizar alguna otra acción
                    location.reload();
                });
            }).fail(function(res) {
                try {
                    const msg =
                        res.responseJSON?.message ||
                        res.responseJSON?.response?.msg ||
                        'No se pudo registrar el documento.';

                    // Mostrar mensaje de error
                    Swal.fire({
                        target: document.getElementById('ModalRuc'),
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        // Si hubo un error, reabrir el modal para que el usuario corrija la acción
                        $('#ModalRuc').modal('show');
                    });
                } catch (e) {
                    // Si ocurre un error al parsear, muestra un mensaje genérico
                    Swal.fire({
                        target: document.getElementById('ModalRuc'),
                        icon: 'error',
                        title: 'Error',
                        text: "Ocurrió un error al procesar la solicitud.",
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        // Si hubo un error, reabrir el modal para que el usuario corrija la acción
                        $('#ModalRuc').modal('show');
                    });
                }
                console.log(res); // Muestra el error en la consola para depuración
            });
        });

        $("#btn-register-varios").click(function() {
            var formData = new FormData(document.getElementById("ModalVarios"));

            // Cerrar el modal antes de enviar la solicitud 

            // Mostrar mensaje de carga mientras la solicitud está en curso
            Swal.fire({
                target: document.getElementById('ModalVarios'),
                title: 'Cargando...',
                text: 'Por favor espere, estamos procesando su solicitud.',
                allowOutsideClick: false, // Evitar que el usuario cierre el modal o la alerta
                didOpen: () => {
                    Swal.showLoading(); // Mostrar el icono de carga
                }
            });

            $.ajax({
                url: "{{ route('admin.registrar_documento_socio') }}",
                type: "post",
                dataType: "html",
                data: formData,
                cache: false,
                contentType: false,
                processData: false
            }).done(function(res) {
                const msg = res.message ?? res.response?.msg ?? 'Archivo registrado correctamente.';

                // Mostrar mensaje de éxito
                Swal.fire({
                    target: document.getElementById('ModalVarios'),
                    icon: 'success',
                    title: '¡Éxito!',
                    text: msg,
                    confirmButtonText: 'Aceptar'
                }).then(() => {
                    $('#ModalVarios').modal('hide');
                    // Recargar la página si es necesario o realizar alguna otra acción
                    location.reload();
                });
            }).fail(function(res) {
                try {
                    const msg =
                        res.responseJSON?.message ||
                        res.responseJSON?.response?.msg ||
                        'No se pudo registrar el documento.';

                    // Mostrar mensaje de error
                    Swal.fire({
                        target: document.getElementById('ModalVarios'),
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        // Si hubo un error, reabrir el modal para que el usuario corrija la acción
                        $('#ModalVarios').modal('show');
                    });
                } catch (e) {
                    // Si ocurre un error al parsear, muestra un mensaje genérico
                    Swal.fire({
                        target: document.getElementById('ModalVarios'),
                        icon: 'error',
                        title: 'Error',
                        text: "Ocurrió un error al procesar la solicitud.",
                        confirmButtonText: 'Aceptar'
                    }).then(() => {
                        // Si hubo un error, reabrir el modal para que el usuario corrija la acción
                        $('#ModalVarios').modal('show');
                    });
                }
                console.log(res); // Muestra el error en la consola para depuración
            });
        });

        function showFile(id) {
            const url = "{{ url('/administrador/socio/file/ver') }}/" + id;
            window.open(url, '_blank', 'noopener'); // nueva pestaña
        }

        function deleteArchivo(id) {
            const url = "{{ route('admin.eliminar_archivo_socio', ['id' => '__ID__']) }}".replace('__ID__', id);

            Swal.fire({
                title: '¿Estás seguro?',
                text: 'Esta acción eliminará el archivo.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Aceptar',
                cancelButtonText: 'Cancelar',
                allowOutsideClick: false
            }).then((result) => {
                if (!result.isConfirmed) return;

                Swal.fire({
                    title: 'Eliminando...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: url,
                        type: 'POST', // <--- POST (no GET)
                        dataType: 'json',
                        data: {
                            _token: '{{ csrf_token() }}'
                        } // CSRF requerido
                    })
                    .done(function(res) {
                        Swal.close();
                        Swal.fire({
                            icon: 'success',
                            title: res.message || 'Archivo eliminado correctamente.',
                            confirmButtonText: 'Aceptar'
                        }).then(() => {
                            // Si tienes contenedor por fila, elimínalo aquí para evitar recargar toda la página:
                            // $('#file-row-' + id).remove();
                            location
                        .reload(); // o refresca sólo la lista si tienes una función para eso
                        });
                    })
                    .fail(function(xhr) {
                        Swal.close();
                        let msg = 'Hubo un problema al eliminar el archivo.';
                        if (xhr.status === 403) msg = 'No tienes permisos para eliminar este archivo.';
                        else if (xhr.status === 404) msg = 'Archivo no encontrado.';
                        else if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg,
                            confirmButtonText: 'Aceptar'
                        });
                        console.error('Eliminar archivo - error:', xhr);
                    });
            });
        }
    </script>
@endsection
