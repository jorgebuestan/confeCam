@extends('layouts.app')


@section('pagename')
    Archivos de Obligaciones por Cámara
@endsection

@section('content')
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <div class="container">
        <div class="row">
            <div class="col-12">
                <section class="card" id="w3">
                    <header class="card-header">
                        <h2 class="card-title">Archivos de Obligaciones por Cámara</h2>
                    </header>

                    <div class="card-body">
                        <form method="POST" id="ModalArchivoObligacion" enctype="multipart/form-data">
                            @csrf

                            {{-- Filtros y carga de archivo (arriba) --}}
                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label for="camara" class="form-label">Selecciona la Cámara:</label>
                                        <select id="camara" name="camara"
                                            data-url-rows="{{ route('camara.obligaciones.rows') }}"
                                            data-url-oblig="{{ route('camara.obligaciones.opciones', ['id_camara' => '__ID__']) }}"
                                            data-plugin-options='{"placeholder":"Seleccione una Cámara","allowClear":true}'>
                                            <option value=""></option>
                                            @foreach ($camaras as $id => $descripcion)
                                                <option value="{{ $id }}"
                                                    {{ (string) $id === (string) $id_camara ? 'selected' : '' }}>
                                                    {{ $descripcion }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="archivo_nombre" class="form-label">Archivo seleccionado:</label>
                                        <input type="text" id="archivo_nombre" class="form-control"
                                            value="No se ha seleccionado ningún archivo" readonly>
                                        {{-- input file oculto; lo abrimos desde el botón "Subir/Reemplazar" --}}
                                        <input type="file" name="archivo" id="archivo" class="d-none"
                                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.zip">
                                    </div>

                                    <div class="mb-3">
                                        @can('Camaras - Archivos Obligaciones - Guardar')
                                            <button type="button" class="btn btn-primary" id="btn-subir-archivo-obligacion"
                                                disabled>
                                                Guardar
                                            </button>
                                        @endcan
                                    </div>
                                </div>
                            </div>

                            {{-- Tabla (abajo) --}}
                            <div class="row mt-3">
                                <div class="col-12">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped mb-0 w-100" id="dataTable">
                                            <thead>
                                                <tr>
                                                    <th>Establecimiento</th>
                                                    <th>Entidad</th>
                                                    <th>Obligación</th>
                                                    <th>Archivo</th>
                                                    <th>Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($rows as $r)
                                                    @php
                                                        $codigo =
                                                            $r->establecimiento_codigo !== null
                                                                ? str_pad(
                                                                    (string) $r->establecimiento_codigo,
                                                                    3,
                                                                    '0',
                                                                    STR_PAD_LEFT,
                                                                )
                                                                : '—';
                                                    @endphp
                                                    <tr>
                                                        <td>{{ $codigo }}</td>
                                                        <td>{{ $r->entidad ?? '—' }}</td>
                                                        <td>{{ $r->obligacion }}</td>
                                                        <td>{{ $r->archivo_id ? 'Con archivo' : 'Sin archivo' }}</td>
                                                        <td>
                                                            <div class="btn-group btn-group-sm" role="group"
                                                                aria-label="Acciones">
                                                                <button class="btn btn-info btn-subir"
                                                                    data-co="{{ $r->co_id }}"
                                                                    data-camara="{{ $r->id_camara }}"
                                                                    data-est="{{ $r->id_establecimiento }}"
                                                                    data-oblig="{{ $r->id_obligacion }}">
                                                                    Subir/Reemplazar
                                                                </button>

                                                                <button class="btn btn-success btn-ver"
                                                                    data-co="{{ $r->co_id }}"
                                                                    data-archivo="{{ $r->archivo_id }}"
                                                                    {{ $r->archivo_id ? '' : 'disabled' }}>
                                                                    Ver
                                                                </button>

                                                                <button class="btn btn-danger btn-eliminar"
                                                                    data-co="{{ $r->co_id }}"
                                                                    data-archivo="{{ $r->archivo_id }}"
                                                                    {{ $r->archivo_id ? '' : 'disabled' }}>
                                                                    Eliminar
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @empty
                                                @endforelse
                                            </tbody>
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
@endsection

@push('scripts')
    {{-- Carga una sola vez jQuery y DataTables (evita duplicados) --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(function() {

            const $cam = $('#camara');
            let urlRows = $cam.data('url-rows');
            if (!urlRows) {
                urlRows = "{{ route('camara.obligaciones.rows') }}";
            } // ⬅️ NUEVO: fallback de URL

            // Inicializa DataTable sobre el DOM actual (sin ajax)
            const dt = $('#dataTable').DataTable({
                processing: true,
                serverSide: false,
                searching: true,
                paging: true,
                language: {
                    url: "{{ asset('vendor/datatables/i18n/es.json') }}"
                }
            });

            function recargarTabla() {
                const idCam = String($cam.val() ?? '').trim();

                if (!idCam) {
                    dt.clear().draw();
                    return;
                }

                // ⬅️ NUEVO: usa $.ajax con manejo de errores
                $.ajax({
                    url: urlRows,
                    method: 'GET',
                    data: {
                        id_camara: idCam
                    },
                    success: function(html) {
                        // html son <tr>...</tr> (todas las filas de la cámara)
                        const $rows = $(html);
                        dt.clear().rows.add($rows).draw(); // SIN ajax.reload()
                    },
                    error: function(xhr) {
                        let msg = 'No se pudo cargar la tabla.';
                        if (xhr.status === 403) msg = 'No tienes permiso para ver esta cámara.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg,
                            confirmButtonText: 'Aceptar'
                        });
                        dt.clear().draw();
                    }
                });
            }

            // ===== Subida / reemplazo (SweetAlert2 sin timer y con confirmación) =====
            const URL_GUARDAR = "{{ route('camara.obligaciones.guardar') }}";
            const $file = $('#archivo');
            const $fileName = $('#archivo_nombre');
            const $btnGuardar = $('#btn-subir-archivo-obligacion');
            const $selectCamara = $('#camara');

            // Contexto de la fila seleccionada
            const ctx = {
                co: null,
                est: null,
                oblig: null
            };

            // Click en “Subir/Reemplazar”: fijar contexto, limpiar file, deshabilitar Guardar y abrir file picker
            $('#dataTable').on('click', '.btn-subir', function() {
                ctx.co = $(this).data('co');
                ctx.est = $(this).data('est');
                ctx.oblig = $(this).data('oblig');

                $file.val(null);
                $fileName.val('No se ha seleccionado ningún archivo').attr('title', '');
                $btnGuardar.prop('disabled', true);
                $file.trigger('click'); // abre el explorador
            });

            // Cuando el usuario elige archivo -> mostrar nombre y habilitar Guardar (si hay contexto)
            $file.on('change', function() {
                const f = $file[0].files && $file[0].files[0];
                if (f) {
                    $fileName.val(f.name).attr('title', f.name);
                    $btnGuardar.prop('disabled', !(ctx.est && ctx
                        .oblig)); // habilita solo si hay fila seleccionada
                } else {
                    $fileName.val('No se ha seleccionado ningún archivo').attr('title', '');
                    $btnGuardar.prop('disabled', true);
                }
            });

            // Enviar archivo
            $btnGuardar.on('click', function() {
                const idCam = String($selectCamara.val() ?? '').trim();
                const file = $file[0].files[0];

                if (!idCam) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Seleccione una cámara',
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }
                if (!ctx.est || !ctx.oblig) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Seleccione una fila con “Subir/Reemplazar”',
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }
                if (!file) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Seleccione un archivo',
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }

                const $btn = $(this).prop('disabled', true);

                const fd = new FormData();
                fd.append('id_camara', idCam);
                fd.append('id_establecimiento', ctx.est);
                fd.append('id_obligacion', ctx.oblig);
                fd.append('archivo', file);

                // Loader (sin timer)
                Swal.fire({
                    title: 'Subiendo archivo...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: URL_GUARDAR,
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        Swal.close();
                        $file.val(null);
                        $fileName.val('No se ha seleccionado ningún archivo').attr('title', '');
                        $btnGuardar.prop('disabled', true);

                        // refresca TODAS las filas de la cámara
                        if (typeof recargarTabla === 'function') recargarTabla();

                        Swal.fire({
                            icon: 'success',
                            title: res.message || 'Archivo guardado correctamente.',
                            confirmButtonText: 'Aceptar'
                        });
                    },
                    error: function(xhr) {
                        Swal.close();
                        let msg = 'Error al guardar.';
                        if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;
                        if (xhr.responseJSON?.errors) {
                            const first = Object.values(xhr.responseJSON.errors)[0];
                            if (first?.[0]) msg = first[0];
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'No se pudo guardar',
                            text: msg,
                            confirmButtonText: 'Aceptar'
                        });
                    },
                    complete: function() {
                        $btn.prop('disabled', false);
                    }
                });
            });

            // === Ver archivo ===
            const URL_VER_TEMPLATE = "{{ route('camara.obligaciones.ver', ['id' => '__ID__']) }}";

            $('#dataTable').on('click', '.btn-ver', function() {
                const id = $(this).data('archivo');
                if (!id) {
                    Swal.fire({
                        icon: 'info',
                        title: 'No hay archivo para ver',
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }
                const url = URL_VER_TEMPLATE.replace('__ID__', String(id)) + '?v=' + Date
            .now(); // 👈 cache buster
                window.open(url, '_blank'); // abre nueva pestaña
            });


            // === Eliminar archivo ===
            const URL_ELIM_TEMPLATE = "{{ route('camara.obligaciones.eliminar', ['id' => '__ID__']) }}";

            $('#dataTable').on('click', '.btn-eliminar', function() {
                const id = $(this).data('archivo');
                if (!id) {
                    Swal.fire({
                        icon: 'info',
                        title: 'No hay archivo para eliminar',
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }

                Swal.fire({
                    icon: 'warning',
                    title: '¿Eliminar archivo?',
                    text: 'Esta acción quitará el archivo del registro.',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((res) => {
                    if (!res.isConfirmed) return;

                    const url = URL_ELIM_TEMPLATE.replace('__ID__', String(id));

                    Swal.fire({
                        title: 'Eliminando...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    $.ajax({
                        url: url,
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        data: {
                            _method: 'DELETE'
                        }, // spoof DELETE
                        success: function(resp) {
                            Swal.close();
                            if (typeof recargarTabla === 'function') recargarTabla();
                            Swal.fire({
                                icon: 'success',
                                title: resp.message || 'Archivo eliminado.',
                                confirmButtonText: 'Aceptar'
                            });
                        },
                        error: function(xhr) {
                            Swal.close();
                            let msg = 'No se pudo eliminar.';
                            if (xhr.responseJSON?.message) msg = xhr.responseJSON
                                .message;
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: msg,
                                confirmButtonText: 'Aceptar'
                            });
                        }
                    });
                });
            });

            // Higiene: al cambiar cámara, limpiar contexto/archivo y deshabilitar Guardar
            $selectCamara.on('change', function() {
                ctx.co = ctx.est = ctx.oblig = null;
                $file.val(null);
                $fileName.val('No se ha seleccionado ningún archivo').attr('title', '');
                $btnGuardar.prop('disabled', true);
                recargarTabla(); // ⬅️ NUEVO: refrescar al elegir cámara
            });

            // ⬅️ NUEVO: carga inicial si ya viene preseleccionada una cámara
            if (String($cam.val() ?? '').trim()) {
                recargarTabla();
            }

            // Evita que cualquier botón de acciones dispare submit del form
            $('#dataTable').on('click', '.btn-subir, .btn-ver, .btn-eliminar', function(e) {
                e.preventDefault();
                e.stopPropagation();
            });
        });
    </script>
@endpush
