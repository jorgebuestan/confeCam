@extends('layouts.app')


@section('pagename')
    Archivos de Obligaciones por Socios
@endsection

@section('content')
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <style>
        /* Para que SweetAlert nunca quede bajo el modal/otros overlays */
        .swal2-container {
            z-index: 200000 !important;
        }
    </style>

    <div class="container">
        <div class="row">
            <div class="col-12">
                <section class="card" id="w3">
                    <header class="card-header">
                        <h2 class="card-title">Archivos de Obligaciones por Socios</h2>
                    </header>

                    <div class="card-body">
                        <form method="POST" id="FormArchivoObligacion" enctype="multipart/form-data">
                            @csrf

                            {{-- Filtros / carga superior --}}
                            <div class="row g-3">
                                <div class="col-lg-4">
                                    <label for="camara">Selecciona la Cámara:</label>
                                    <select id="camara" name="camara" data-plugin-selectTwo
                                        class="form-control populate">
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($camaras as $id => $descripcion)
                                            <option value="{{ $id }}">{{ $descripcion }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-lg-4">
                                    <label for="socio">Selecciona el Socio:</label>
                                    <select id="socio" name="socio" data-plugin-selectTwo
                                        class="form-control populate">
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($socios as $id => $descripcion)
                                            <option value="{{ $id }}">{{ $descripcion }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-lg-4">
                                    <label for="filtro_archivo">Filtro de archivo:</label>
                                    <select id="filtro_archivo" class="form-control">
                                        <option value="">Todos</option>
                                        <option value="1">Con archivo</option>
                                        <option value="0">Sin archivo</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Bloque de carga (arriba del DataTable) --}}
                            <div class="row g-3 mt-3">
                                <div class="col-lg-8">
                                    <label for="archivo_nombre" class="form-label">Archivo seleccionado:</label>

                                    <div class="input-group">
                                        <input type="text" id="archivo_nombre" class="form-control"
                                            value="Subir o Reemplace un archivo" readonly>
                                        <button type="button" class="btn btn-primary" id="btn-subir-archivo-obligacion"
                                            disabled>
                                            Guardar
                                        </button>
                                    </div>

                                    {{-- input file oculto; se abre desde el botón "Subir/Reemplazar" de la tabla --}}
                                    <input type="file" id="archivo" class="d-none"
                                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.zip">
                                </div>
                            </div>

                            {{-- Hidden de contexto general (si los usas en otros flujos) --}}
                            <input type="hidden" id="camara_id" name="camara_id" value="">
                            <input type="hidden" id="socio_id" name="socio_id" value="">

                            {{-- Hidden con el contexto de la fila seleccionada (se setean al pulsar Subir/Reemplazar) --}}
                            <input type="hidden" id="id_socio_h">
                            <input type="hidden" id="id_establecimiento_h">
                            <input type="hidden" id="id_entidad_h">
                            <input type="hidden" id="id_obligacion_h">

                            {{-- Tabla inferior --}}
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped mb-0 w-100" id="dataTable"
                                            data-url-rows="{{ route('socio.obligaciones.rows') }}"
                                            data-url-upload="{{ route('socio.obligaciones.archivo.subir') }}"
                                            data-url-view-base="{{ route('socio.obligaciones.archivo.ver', ['id' => '__ID__']) }}"
                                            data-url-delete-base="{{ route('socio.obligaciones.archivo.eliminar', ['id' => '__ID__']) }}">
                                            <thead>
                                                <tr>
                                                    <th>Establecimiento</th>
                                                    <th>Entidad</th>
                                                    <th>Obligación</th>
                                                    <th>Archivo</th>
                                                    <th>Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>


    <!-- jQuery (una sola vez y versión completa) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- SweetAlert2 (está bien así) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>


    <script>
        $(document).ready(function() {

            Swal.fire({
                title: 'Cargando',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading()
                }
            });

            // === Helpers ===
            function cargarSociosPorCamara(idCamara) {
                $('#socio').empty().append('<option value="-1">Seleccionar</option>');
                if (!idCamara || idCamara === '-1') return;

                $.get("{{ route('socio.obligaciones.socios.por.camara') }}", {
                        id_camara: idCamara
                    })
                    .done(function(res) {
                        (res.socios || []).forEach(function(s) {
                            $('#socio').append(`<option value="${s.id}">${s.nombre}</option>`);
                        });
                    })
                    .fail(function(xhr) {
                        console.error('Error cargando socios:', xhr?.responseText || xhr);
                    });
            }

            // === Eventos de filtros ===
            $('#camara').on('change', function() {
                const idCamara = $(this).val();
                cargarSociosPorCamara(idCamara);
                $('#socio').val('-1').trigger('change');
                $('#filtro_archivo').val('').trigger('change'); // Todos
                table.ajax.reload();
            });

            $('#socio, #filtro_archivo').on('change', function() {
                table.ajax.reload();
            });

            // === DataTable ===
            var table = $('#dataTable').DataTable({
                destroy: true,
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('socio.obligaciones.rows') }}",
                    type: "GET",
                    data: function(d) {
                        d.start = d.start || 0;
                        d.length = d.length || 10;
                        d.id_camara = $('#camara').val();
                        d.id_socio = $('#socio').val() || $('#socio_id').val();
                        d.con_archivo = $('#filtro_archivo')
                            .val(); // '' (Todos) | '1' (Con) | '0' (Sin)
                    },
                    error: function(xhr) {
                        console.error("Error al cargar los datos:", xhr?.responseText || xhr);
                        Swal.close();
                    },
                    complete: function() {
                        Swal.close();
                    },
                },
                pageLength: 10,
                columns: [{ // Establecimiento
                        data: 'establecimiento_codigo',
                        width: '10%',
                        render: function(v) {
                            return v ? String(v).padStart(3, '0') : '—';
                        }
                    },
                    {
                        data: 'entidad',
                        width: '30%',
                        defaultContent: '—'
                    },
                    {
                        data: 'obligacion',
                        width: '35%'
                    },
                    { // Archivo
                        data: 'tiene_archivo',
                        width: '10%',
                        render: function(v) {
                            return v ? 'Con archivo' : 'Sin archivo';
                        }
                    },
                    { // Acciones con permisos
                        data: null,
                        orderable: false,
                        width: '15%',
                        render: function(row) {
                            const puedeSubirOReemplazar = (row.can_subir || row.can_reemplazar);

                            const btnSubir = puedeSubirOReemplazar ? `
                                <button type="button" class="btn btn-info btn-subir"
                                    title="Subir/Reemplazar"
                                    data-co="${row.co_id}"
                                    data-camara="${row.id_camara || ($('#camara').val() || '')}"
                                    data-socio="${row.id_socio}"
                                    data-est="${row.id_establecimiento}"
                                    data-entidad="${row.id_entidad}"
                                    data-oblig="${row.id_obligacion}">
                                Subir/Reemplazar
                                </button>` : '';

                            const btnVer = row.can_ver ? `
                                <button type="button" class="btn btn-success btn-ver"
                                    title="Ver"
                                    data-archivo="${row.archivo_id}">
                                Ver
                                </button>` : `
                            <button type="button" class="btn btn-success" title="Ver" disabled>Ver</button>`;

                            const btnEliminar = row.can_eliminar ? `
                                <button type="button" class="btn btn-danger btn-eliminar"
                                    title="Eliminar"
                                    data-archivo="${row.archivo_id}">
                                Eliminar
                                </button>` : `
                            <button type="button" class="btn btn-danger" title="Eliminar" disabled>Eliminar</button>`;

                            return `<div class="btn-group btn-group-sm" role="group">${btnSubir}${btnVer}${btnEliminar}</div>`;
                        }
                    }
                ],
                order: [
                    [0, "asc"]
                ]
            });

            $(document).on('click', '.btn-subir, .btn-ver, .btn-eliminar', function(e) {
                e.preventDefault();
            });


            /*------------------------------------- 
                  FLUJO DE SUBIDA DE ARCHIVO 
            ---------------------------------------*/

            function resetUploaderUI() {
                $('#archivo').val('');
                $('#archivo_nombre').val('Subir o Reemplace un archivo');
                $('#btn-subir-archivo-obligacion').prop('disabled', true);
            }

            // Abrir explorador al hacer clic en "Subir/Reemplazar" (botón de cada fila)
            $(document).on('click', '.btn-subir', function() {
                const $btn = $(this);
                $('#id_socio_h').val($btn.data('socio'));
                $('#id_establecimiento_h').val($btn.data('est'));
                $('#id_entidad_h').val($btn.data('entidad'));
                $('#id_obligacion_h').val($btn.data('oblig'));

                resetUploaderUI();
                $('#archivo').trigger('click');
            });

            // Al elegir archivo, habilitar Guardar y mostrar nombre
            $('#archivo').on('change', function() {
                const file = this.files && this.files[0] ? this.files[0] : null;
                if (file) {
                    $('#archivo_nombre').val(file.name);
                    $('#btn-subir-archivo-obligacion').prop('disabled', false);
                } else {
                    resetUploaderUI();
                }
            });

            // Guardar (POST al endpoint correcto)
            $('#btn-subir-archivo-obligacion').on('click', function() {
                const file = $('#archivo')[0].files[0];
                const id_socio = $('#id_socio_h').val();
                const id_establecimiento = $('#id_establecimiento_h').val();
                const id_entidad = $('#id_entidad_h').val();
                const id_obligacion = $('#id_obligacion_h').val();

                if (!file) {
                    return Swal.fire({
                        icon: 'warning',
                        title: 'Archivo requerido',
                        text: 'Primero selecciona un archivo.'
                    });
                }
                if (!id_socio || !id_establecimiento || !id_entidad || !id_obligacion) {
                    return Swal.fire({
                        icon: 'error',
                        title: 'Faltan datos',
                        text: 'Vuelve a pulsar "Subir/Reemplazar".'
                    });
                }

                const fd = new FormData();
                fd.append('archivo', file);
                fd.append('id_socio', id_socio);
                fd.append('id_establecimiento', id_establecimiento);
                fd.append('id_entidad', id_entidad);
                fd.append('id_obligacion', id_obligacion);

                const urlUpload = $('#dataTable').data('url-upload'); // <- AQUÍ está la URL correcta

                Swal.fire({
                    title: 'Subiendo archivo',
                    text: 'Por favor espera…',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: urlUpload,
                        type: 'POST',
                        data: fd,
                        processData: false,
                        contentType: false,
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    })
                    .done(function(res) {
                        Swal.close();
                        Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: res?.message || 'Archivo subido correctamente.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false,
                            showConfirmButton: true
                        }).then(() => {
                            resetUploaderUI();
                            $('#dataTable').DataTable().ajax.reload(null, false);
                        });
                    })
                    .fail(function(xhr) {
                        Swal.close();
                        let msg = 'Error al subir el archivo.';
                        if (xhr.status === 422 && xhr.responseJSON?.errors) {
                            msg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                        } else if (xhr.responseJSON?.message) {
                            msg = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg
                        });
                    });
            });

            /*------------------------------------- 
                FLUJO DE VISUALIZACIÓN DE ARCHIVO 
            ---------------------------------------*/
            $(document).on('click', '.btn-ver', function(e) {
                const id = $(this).data('archivo');
                if (!id) {
                    return Swal.fire({
                        icon: 'info',
                        title: 'Sin archivo',
                        text: 'Esta obligación aún no tiene archivo.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                }

                const base = $('#dataTable').data('url-view-base'); // ej: /.../__ID__/ver
                const url = base.replace('__ID__', id);

                // Abrir en una nueva pestaña
                const win = window.open(url, '_blank', 'noopener');
                // if (!win) {
                //     // Si un bloqueador evita la nueva pestaña
                //     window.location.href = url;
                // }
            });

            /*------------------------------------- 
                FLUJO DE ELIMINACIÓN DE ARCHIVO 
            ---------------------------------------*/
            $(document).on('click', '.btn-eliminar', function(e) {
                const id = $(this).data('archivo');
                if (!id) {
                    return Swal.fire({
                        icon: 'info',
                        title: 'Sin archivo',
                        text: 'No hay archivo para eliminar en esta fila.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                }

                Swal.fire({
                    icon: 'warning',
                    title: '¿Eliminar archivo?',
                    text: 'Esta acción es irreversible. ¿Deseas continuar?',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false
                }).then((res) => {
                    if (!res.isConfirmed) return;

                    const base = $('#dataTable').data('url-delete-base'); // .../__ID__
                    const url = base.replace('__ID__', id);

                    Swal.fire({
                        title: 'Eliminando…',
                        text: 'Por favor espera',
                        icon: 'info',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    $.ajax({
                            url: url,
                            type: 'DELETE',
                            data: {}, // por compatibilidad con Laravel
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            }
                        })
                        .done(function(resp) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Eliminado',
                                text: resp?.message ||
                                    'Archivo eliminado correctamente.',
                                confirmButtonText: 'Aceptar',
                                allowOutsideClick: false
                            }).then(() => {
                                // Limpia el área de subida por si quedó contexto previo
                                if (typeof resetUploaderUI === 'function')
                                    resetUploaderUI();
                                // Recarga la tabla conservando la página
                                $('#dataTable').DataTable().ajax.reload(null, false);
                            });
                        })
                        .fail(function(xhr) {
                            let msg = 'No se pudo eliminar el archivo.';
                            if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: msg,
                                confirmButtonText: 'Aceptar',
                                allowOutsideClick: false
                            });
                        });
                });
            });

        });
    </script>
@endsection
