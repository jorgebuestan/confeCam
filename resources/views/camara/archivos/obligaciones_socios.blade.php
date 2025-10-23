@extends('layouts.app')


@section('pagename')
    Archivos de Obligaciones por Socios
@endsection

@push('styles')
    <style>
        /* Para que SweetAlert nunca quede bajo el modal/otros overlays */
        .swal2-container {
            z-index: 200000 !important;
        }
    </style>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush


@section('content')
    <meta name="csrf-token" content="{{ csrf_token() }}">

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

                            {{-- Filtros / carga superior (se conservan) --}}
                            <div class="row g-3">
                                <div class="col-lg-4">
                                    <label for="camara">Selecciona la Cámara:</label>
                                    <select id="camara" name="camara" class="form-control populate">
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($camaras as $id => $descripcion)
                                            <option value="{{ $id }}">{{ $descripcion }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-lg-4">
                                    <label for="socio">Selecciona el Socio:</label>
                                    <select id="socio" name="socio" class="form-control populate">
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($socios as $id => $descripcion)
                                            <option value="{{ $id }}">{{ $descripcion }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Tabla inferior --}}
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped mb-0 w-100" id="dataTable"
                                            data-url-rows="{{ route('socio.obligaciones.rows') }}"
                                            data-url-periodos-upload="{{ route('socio.obligaciones.archivo.subir') }}"
                                            data-url-periodos-view-base="{{ route('socio.obligaciones.archivo.ver', ['id' => '__ID__']) }}"
                                            data-url-periodos-delete-base="{{ route('socio.obligaciones.archivo.eliminar', ['id' => '__ID__']) }}"
                                            data-url-periodos-list="{{ route('socio.obligaciones.periodos.listar') }}">
                                            <thead>
                                                <tr>
                                                    <th>Establecimiento</th>
                                                    <th>Entidad</th>
                                                    <th>Obligación</th>
                                                    <th>Estado</th>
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

    {{-- ============================== Modal de Períodos (idéntico al de Cámaras) ============================== --}}
    <div class="modal fade" id="modalPeriodos" tabindex="-1" aria-labelledby="modalPeriodosLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="modalPeriodosLabel">Períodos de la obligación</h5>
                        <div class="small text-muted" id="modalSubtitulo"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="d-flex align-items-end gap-2 mb-3">
                        <div style="min-width:160px">
                            <label class="form-label mb-1">Año</label>
                            <select id="modalYear" class="form-select form-select-sm"></select>
                        </div>

                        {{-- input file para subir al período seleccionado --}}
                        <input type="file" id="modalUploadFile" class="d-none"
                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.zip">
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0" id="modalTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:40%">Periodo</th>
                                    <th style="width:20%">Estado</th>
                                    <th style="width:40%">Acciones</th>
                                </tr>
                            </thead>
                            <tbody><!-- JS inyecta aquí --></tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    {{-- ============================ Fin Modal de Períodos ============================ --}}
@endsection


@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>


    <script>
        $(document).ready(function() {

            $('.populate').select2({
                placeholder: "Seleccionar",
                allowClear: true,
                width: '100%'
            });

            // Swal.fire({
            //     title: 'Cargando',
            //     text: 'Por favor espere',
            //     icon: 'info',
            //     allowOutsideClick: false,
            //     didOpen: () => {
            //         Swal.showLoading()
            //     }
            // });

            // === Helpers ===
            function cargarSociosPorCamara(idCamara) {
                const $socio = $('#socio');

                // Vaciar el select y reiniciar las opciones
                $socio.empty().append('<option value="-1">Seleccionar</option>');

                // Si no hay cámara seleccionada, reseteamos Select2 y salimos
                if (!idCamara || idCamara === '-1') {
                    $socio.val('-1').trigger('change'); // Notificar a Select2
                    return;
                }

                $.get("{{ route('socio.obligaciones.socios.por.camara') }}", {
                        id_camara: idCamara
                    })
                    .done(function(res) {
                        (res.socios || []).forEach(function(s) {
                            $socio.append(`<option value="${s.id}">${s.nombre}</option>`);
                        });

                        // Avisar a Select2 que se actualizaron las opciones
                        $socio.trigger('change.select2');
                    })
                    .fail(function(xhr) {
                        console.error('Error cargando socios:', xhr?.responseText || xhr);
                    });
            }



            // === Eventos de filtros ===
            $('#camara').on('change', function() {
                const idCamara = $(this).val();

                // Cargar socios según cámara seleccionada
                cargarSociosPorCamara(idCamara);

                // Reiniciar select de socios visualmente
                $('#socio').val('-1').trigger('change.select2');

                // Recargar la tabla
                table.ajax.reload();
            });

            $('#socio').on('change', function() {
                const v = $(this).val();
                if (!v || v === '-1') return; // no hacer nada si no hay socio seleccionado
                table.ajax.reload();
            });

            // Helper para escapar textos en atributos/data
            function esc(s) {
                return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
            }


            // =============== DataTable===============
            var table = $('#dataTable').DataTable({
                destroy: true,
                /*processing: true,
                language: {
                    processing: "Cargando datos...."
                },*/
                serverSide: true,
                ajax: {
                    url: "{{ route('socio.obligaciones.rows') }}",
                    type: "GET",
                    data: function(d) {
                        d.start = d.start || 0;
                        d.length = d.length || 10;
                        d.id_camara = $('#camara').val();
                        d.id_socio = $('#socio').val() || $('#socio_id').val();
                    },
                    error: function(xhr) {
                        console.error("Error al cargar los datos:", xhr?.responseText || xhr);
                        Swal.close();
                    },
                    complete: function() {},
                },
                pageLength: 10,
                columns: [{ // Establecimiento
                        data: 'establecimiento_codigo',
                        width: '10%',
                        render: function(v) {
                            return v ? String(v).padStart(3, '0') : '—';
                        }
                    },
                    { // Entidad
                        data: 'entidad',
                        width: '30%',
                        defaultContent: '—'
                    },
                    { // Obligación
                        data: 'obligacion',
                        width: '35%'
                    },
                    { // Estado (badges)
                        data: 'al_dia',
                        width: '10%',
                        render: function(v) {
                            return v ?
                                '<span class="badge bg-success">Al día</span>' :
                                '<span class="badge bg-warning text-dark">Faltan archivos</span>';
                        }
                    },
                    { // Acciones (único botón Detalles)
                        data: null,
                        orderable: false,
                        width: '15%',
                        render: function(row) {
                            const disabled = row.can_detalles ? '' : 'disabled';
                            return `
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button type="button"
                                                class="btn btn-primary btn-detalles"
                                                title="Detalles"
                                                ${disabled}
                                                data-camara="${esc(row.id_camara || ($('#camara').val() || ''))}"
                                                data-socio="${esc(row.id_socio)}"
                                                data-est="${esc(row.id_establecimiento)}"
                                                data-entidad="${esc(row.id_entidad)}"
                                                data-oblig="${esc(row.id_obligacion)}"
                                                data-entidad-nombre="${esc(row.entidad)}"
                                                data-obligacion-nombre="${esc(row.obligacion)}"
                                                data-establecimiento-codigo="${esc(row.establecimiento_codigo)}">
                                                Detalles
                                            </button>
                                        </div>`;
                        }
                    }
                ],
                order: [
                    [0, "asc"]
                ]
            });

            $('#dataTable').on('preXhr.dt', function() {
                    Swal.fire({
                        title: 'Cargando',
                        text: 'Por favor espere…',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });
                })
                .on('xhr.dt', function() {
                    Swal.close();
                })
                .on('error.dt', function() {
                    Swal.close();
                });

            // Abrir MODAL desde "Detalles"
            $(document).off('click', '.btn-detalles').on('click', '.btn-detalles', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const $btn = $(this);
                const ctxNew = {
                    id_camara: $btn.data('camara') || $('#camara').val() || null,
                    id_socio: $btn.data('socio'),
                    id_est: $btn.data('est'),
                    id_ent: $btn.data('entidad'),
                    id_obl: $btn.data('oblig')
                };

                const subtitulo =
                    `Establecimiento: ${($btn.data('establecimiento-codigo')||'—')} · Entidad: ${($btn.data('entidad-nombre')||'—')} · Obligación: ${($btn.data('obligacion-nombre')||'—')}`;
                $('#modalSubtitulo').text(subtitulo);

                const $modal = $('#modalPeriodos');
                $modal.data('ctx', ctxNew);

                inicializarModalPeriodos($modal); // carga años + períodos
                new bootstrap.Modal(document.getElementById('modalPeriodos')).show();
            });

            // (Opcional) abrir modal al clickear la fila completa
            $('#dataTable').on('click', 'tbody tr', function(e) {
                if ($(e.target).closest('.btn-group,button,a,input,label').length) return;
                const $btn = $(this).find('.btn-detalles').first();
                if ($btn.length) $btn.trigger('click');
            });


            // =============== MODAL por períodos (SOCIOS) ===============
            const $table = $('#dataTable');
            const URL_PERIODOS = $table.data('url-periodos-list'); // GET
            const URL_UPLOAD = $table.data('url-periodos-upload'); // POST
            const URL_VIEW_BASE = $table.data('url-periodos-view-base'); // GET (/:id)
            const URL_DELETE_BASE = $table.data('url-periodos-delete-base'); // DELETE (/:id)

            const $modal = $('#modalPeriodos');
            const $modalYear = $('#modalYear');
            const $modalBody = $('#modalTable tbody');
            const $upload = $('#modalUploadFile');
            const $modalSubtitulo = $('#modalSubtitulo');
            const $cam = $('#camara');

            // Contexto del modal (SOCIOS)
            const ctx = {
                idCam: null,
                idSoc: null,
                idEst: null,
                idEnt: null,
                idObl: null,
                year: (new Date()).getFullYear(),
                periodo_key: null,
                aos_id: null // id archivo-período (si aplica)
            };

            function fillYears(selectedYear) {
                const currentYear = (new Date()).getFullYear();
                const baseYear = selectedYear || currentYear;
                const years = new Set();
                for (let i = 0; i <= 5; i++) years.add(baseYear - i);
                if (baseYear < currentYear)
                    for (let y = baseYear + 1; y <= currentYear; y++) years.add(y);
                const sortedYears = Array.from(years).sort((a, b) => b - a);
                $modalYear.empty();
                sortedYears.forEach(yy => {
                    $modalYear.append(
                        `<option value="${yy}" ${yy === baseYear ? 'selected' : ''}>${yy}</option>`);
                });
            }

            function badgePeriodo(estado) {
                return (parseInt(estado, 10) === 1) ?
                    '<span class="badge bg-success">Con archivo</span>' :
                    '<span class="badge bg-warning text-dark">Sin archivo</span>';
            }

            function renderPeriodos(rows, canVer, canGuardar, canEliminar) {
                $modalBody.empty();
                if (!rows || !rows.length) {
                    $modalBody.append('<tr><td colspan="3" class="text-center text-muted">Sin períodos</td></tr>');
                    return;
                }
                rows.forEach(r => {
                    const btnUp = canGuardar ?
                        `<button class="btn btn-info btn-sm btn-modal-subir" data-periodo="${r.periodo_key}" data-aos="${r.aos_id || ''}">Subir/Reemplazar</button>` :
                        `<button class="btn btn-info btn-sm" disabled>Subir</button>`;

                    const btnVer = (r.aos_id && canVer) ?
                        `<button class="btn btn-success btn-sm btn-modal-ver" data-aos="${r.aos_id}">Ver</button>` :
                        `<button class="btn btn-success btn-sm" disabled>Ver</button>`;

                    const btnDel = (r.aos_id && canEliminar) ?
                        `<button class="btn btn-danger btn-sm btn-modal-eliminar" data-aos="${r.aos_id}">Eliminar</button>` :
                        `<button class="btn btn-danger btn-sm" disabled>Eliminar</button>`;

                    $modalBody.append(`
                                        <tr>
                                            <td>${r.label}</td>
                                            <td>${badgePeriodo(r.estado)}</td>
                                            <td class="d-flex gap-2">${btnUp}${btnVer}${btnDel}</td>
                                            </tr>
                                    `);
                });
            }

            async function loadPeriodosSocios() {
                if (!ctx.idSoc || !ctx.idEst || !ctx.idEnt || !ctx.idObl) {
                    renderPeriodos([], false, false, false);
                    return;
                }
                try {
                    const res = await $.get(URL_PERIODOS, {
                        id_camara: ctx.idCam || ($cam.val() || null),
                        id_socio: ctx.idSoc,
                        id_establecimiento: ctx.idEst,
                        id_entidad: ctx.idEnt,
                        id_obligacion: ctx.idObl,
                        year: $modalYear.val() || ctx.year
                    });
                    const periodos = res.periodos || [];
                    const canVer = !!res.canVer;
                    const canGuardar = !!res.canGuardar;
                    const canEliminar = !!res.canEliminar;
                    renderPeriodos(periodos, canVer, canGuardar, canEliminar);
                } catch (err) {
                    console.error('Error periodos socios:', err);
                    renderPeriodos([], false, false, false);
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo cargar períodos',
                        confirmButtonText: 'Aceptar'
                    });
                }
            }

            function inicializarModalPeriodos($m) {
                const d = $m.data('ctx') || {};
                ctx.idCam = d.id_camara ?? ctx.idCam ?? ($cam.val() || null);
                ctx.idSoc = d.id_socio;
                ctx.idEst = d.id_est;
                ctx.idEnt = d.id_ent;
                ctx.idObl = d.id_obl;

                fillYears(ctx.year);
                loadPeriodosSocios();
            }

            // Cambio de año
            $modalYear.on('change', function() {
                ctx.year = parseInt($(this).val(), 10);
                loadPeriodosSocios();
            });


            /*------------------------------------- 
                    FLUJO DE SUBIDA DE ARCHIVO 
            ---------------------------------------*/

            $modal.on('click', '.btn-modal-subir', function() {
                ctx.periodo_key = $(this).data('periodo') || null;
                ctx.aos_id = $(this).data('aos') || null;
                if (!ctx.periodo_key) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Período no identificado',
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }
                $upload.val('');
                $upload.trigger('click');
            });

            // Enviar archivo seleccionado (modal)
            $upload.on('change', async function() {
                const file = this.files && this.files[0];
                if (!file) return;

                const fd = new FormData();
                fd.append('id_socio', ctx.idSoc);
                fd.append('id_establecimiento', ctx.idEst);
                fd.append('id_entidad', ctx.idEnt);
                fd.append('id_obligacion', ctx.idObl);
                fd.append('periodo_key', ctx.periodo_key);
                fd.append('archivo', file); // clave correcta para el backend

                // Loader mientras sube
                Swal.fire({
                    title: 'Subiendo archivo',
                    text: 'Por favor espera…',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                try {
                    await $.ajax({
                        url: URL_UPLOAD,
                        method: 'POST',
                        data: fd,
                        processData: false,
                        contentType: false,
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });

                    // Cierra loader y muestra confirmación
                    Swal.close();
                    await Swal.fire({
                        icon: 'success',
                        title: 'Archivo subido correctamente',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });

                    // Recargar modal y tabla principal
                    loadPeriodosSocios();
                    $('#dataTable').DataTable().ajax.reload(null, false);

                } catch (err) {
                    Swal.close();

                    // Mensaje detallado si viene desde el validador (422)
                    let msg = 'No se pudo subir el archivo.';
                    if (err?.status === 422 && err.responseJSON?.errors) {
                        const errs = err.responseJSON.errors;
                        msg = (errs.archivo?.join('\n')) ||
                            Object.values(errs).flat().join('\n') ||
                            msg;
                    } else if (err?.responseJSON?.message) {
                        msg = err.responseJSON.message;
                    }

                    await Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                }
            });



            /*------------------------------------- 
                FLUJO DE VISUALIZACIÓN DE ARCHIVO 
            ---------------------------------------*/

            $modal.on('click', '.btn-modal-ver', function() {
                const aosId = $(this).data('aos');
                if (!aosId) return;
                const url = String(URL_VIEW_BASE || '').replace('__ID__', aosId);
                window.open(url, '_blank');
            });


            /*------------------------------------- 
                FLUJO DE ELIMINACIÓN DE ARCHIVO 
            ---------------------------------------*/

            $modal.on('click', '.btn-modal-eliminar', async function() {
                const aosId = $(this).data('aos');
                if (!aosId) return;

                const {
                    isConfirmed
                } = await Swal.fire({
                    title: '¿Eliminar archivo?',
                    text: 'Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Eliminar',
                    cancelButtonText: 'Cancelar'
                });
                if (!isConfirmed) return;

                const url = String(URL_DELETE_BASE || '').replace('__ID__', aosId);
                try {
                    await $.ajax({
                        url,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });
                    Swal.fire({
                        icon: 'success',
                        title: 'Archivo eliminado',
                        timer: 1200,
                        showConfirmButton: false
                    });
                    loadPeriodosSocios();
                    // refrescar tabla principal (estado)
                    $('#dataTable').DataTable().ajax.reload(null, false);
                } catch (err) {
                    console.error('Delete error (socios):', err);
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo eliminar',
                        confirmButtonText: 'Aceptar'
                    });
                }
            });
        });
    </script>
@endpush
