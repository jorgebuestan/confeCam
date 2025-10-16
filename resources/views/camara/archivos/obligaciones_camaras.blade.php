@extends('layouts.app')


@section('pagename')
    Archivos de Obligaciones por Cámara
@endsection

@push('styles')
    <style>
        .swal2-container {
            z-index: 2000 !important;
        }
    </style>
@endpush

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
                                                    <th>Estado</th>
                                                    <th>Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tabla-contenido">
                                                {{-- Aquí se inyectan las filas vía AJAX desde tablaRows() --}}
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

    <!-- Modal de Períodos -->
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
                            <tbody><!-- JS --></tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Fin Modal de Períodos -->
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
            const URL_ROWS = $cam.data('url-rows') || "{{ route('camara.obligaciones.rows') }}";
            const URL_PERIODOS = "{{ route('camara.obligaciones.periodos') }}"; // GET ?co_id=&year=
            const URL_GUARDAR = "{{ route('camara.obligaciones.guardar') }}"; // POST (+ periodo_key)
            const URL_VER_TPL = "{{ route('camara.obligaciones.ver', ['id' => '__ID__']) }}";
            const URL_ELIM_TPL = "{{ route('camara.obligaciones.eliminar', ['id' => '__ID__']) }}";

            // ====== DataTable principal ======
            const dt = $('#dataTable').DataTable({
                processing: true,
                serverSide: false,
                searching: true,
                paging: true,
                language: {
                    url: "{{ asset('vendor/datatables/i18n/es.json') }}"
                }
            });

            // Recarga las filas de la tabla según la cámara seleccionada
            function recargarTabla() {
                const idCam = String($cam.val() ?? '').trim();
                if (!idCam) {
                    $('#tabla-contenido').html('');
                    return;
                }

                $.ajax({
                    url: URL_ROWS,
                    method: 'GET',
                    data: {
                        id_camara: idCam
                    },
                    success: function(html) {
                        $('#tabla-contenido').html(html);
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
                        $('#tabla-contenido').html('');
                    }
                });
            }


            // ====== MODAL por períodos ======
            const $modal = $('#modalPeriodos');
            const $modalYear = $('#modalYear');
            const $modalBody = $('#modalTable tbody');
            const $upload = $('#modalUploadFile');
            const $modalSubtitulo = $('#modalSubtitulo');

            const ctx = {
                co: null,
                idCam: null,
                idEst: null,
                idObl: null,
                year: (new Date()).getFullYear(),
                periodo_key: null,
                aoc_id: null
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

            // badge en el modal: ahora estado 0/1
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
                    // Subir solo si tiene permiso de guardar
                    const btnUp = canGuardar ?
                        `<button class="btn btn-info btn-sm btn-modal-subir" data-periodo="${r.periodo_key}" data-aoc="${r.aoc_id || ''}">Subir/Reemplazar</button>` :
                        `<button class="btn btn-info btn-sm" disabled>Subir</button>`;

                    // Ver solo si tiene archivo y permiso para ver
                    const btnVer = r.aoc_id && canVer ?
                        `<button class="btn btn-success btn-sm btn-modal-ver" data-aoc="${r.aoc_id}">Ver</button>` :
                        `<button class="btn btn-success btn-sm" disabled>Ver</button>`;

                    // Eliminar solo si tiene archivo y permiso para eliminar
                    const btnDel = r.aoc_id && canEliminar ?
                        `<button class="btn btn-danger btn-sm btn-modal-eliminar" data-aoc="${r.aoc_id}">Eliminar</button>` :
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


            async function loadPeriodos() {
                if (!ctx.co) return;

                try {
                    const res = await $.get(URL_PERIODOS, {
                        co_id: ctx.co,
                        year: $modalYear.val() || ctx.year
                    });

                    // Desestructura respuesta y pásala correctamente a renderPeriodos
                    const periodos = res.periodos || [];
                    const canVer = !!res.canVer;
                    const canGuardar = !!res.canGuardar;
                    const canEliminar = !!res.canEliminar;

                    renderPeriodos(periodos, canVer, canGuardar, canEliminar);

                } catch {
                    // En error, pasa valores por defecto
                    renderPeriodos([], false, false, false);
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo cargar períodos',
                        confirmButtonText: 'Aceptar'
                    });
                }
            }


            // === ABRIR MODAL desde el botón "Detalles" (nuevo botón único en la tabla) ===
            $('#dataTable').on('click', '.btn-detalles', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const $tr = $(this).closest('tr');
                ctx.co = $(this).data('co');
                ctx.idCam = String($cam.val() ?? '').trim();
                ctx.idEst = $(this).data('est');
                ctx.idObl = $(this).data('oblig');

                if (!ctx.co || !ctx.idCam || !ctx.idEst || !ctx.idObl) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Fila incompleta',
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }

                // subtítulo (0=Establecimiento, 1=Entidad, 2=Obligación)
                const est = $tr.children('td').eq(0).text().trim();
                const ent = $tr.children('td').eq(1).text().trim();
                const obl = $tr.children('td').eq(2).text().trim();
                $modalSubtitulo.text(`Estab. ${est} · ${ent !== '—' ? (ent + ' · ') : ''}${obl}`);

                fillYears(ctx.year);
                loadPeriodos();
                new bootstrap.Modal(document.getElementById('modalPeriodos')).show();
            });

            // (opcional) abrir modal al clickear la fila completa (menos controles)
            $('#dataTable').on('click', 'tbody tr', function(e) {
                if ($(e.target).closest('.btn-group,button,a,input,label').length) return;
                const $btn = $(this).find('.btn-detalles').first();
                if ($btn.length) $btn.trigger('click');
            });

            $modalYear.on('change', function() {
                ctx.year = parseInt($(this).val(), 10);
                loadPeriodos();
            });

            // === Subir/Reemplazar dentro del modal ===
            $modalBody.on('click', '.btn-modal-subir', function() {
                ctx.periodo_key = $(this).data('periodo');
                ctx.aoc_id = $(this).data('aoc') || null;
                $upload.val(null).trigger('click');
            });

            $upload.on('change', function() {
                const f = this.files && this.files[0];
                if (!f) return;
                if (!ctx.idCam || !ctx.idEst || !ctx.idObl || !ctx.periodo_key) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Contexto incompleto',
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }

                const fd = new FormData();
                fd.append('id_camara', ctx.idCam);
                fd.append('id_establecimiento', ctx.idEst);
                fd.append('id_obligacion', ctx.idObl);
                fd.append('periodo_key', ctx.periodo_key); // 🔑 requerido
                fd.append('archivo', f);

                Swal.fire({
                    title: 'Subiendo...',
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
                    success: res => {
                        Swal.close();
                        Swal.fire({
                            icon: 'success',
                            title: (res.message || 'Archivo guardado'),
                            confirmButtonText: 'Aceptar'
                        });
                        loadPeriodos();
                        recargarTabla();
                    },
                    error: xhr => {
                        Swal.close();
                        let msg = 'No se pudo guardar.';
                        if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;
                        if (xhr.responseJSON?.errors) {
                            const first = Object.values(xhr.responseJSON.errors)[0];
                            if (first?.[0]) msg = first[0];
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg,
                            confirmButtonText: 'Aceptar'
                        });
                    }
                });
            });

            // === Ver / Eliminar dentro del modal ===
            $modalBody.on('click', '.btn-modal-ver', function() {
                const id = $(this).data('aoc');
                if (!id) return;
                const url = URL_VER_TPL.replace('__ID__', String(id)) + '?v=' + Date.now();
                window.open(url, '_blank');
            });

            $modalBody.on('click', '.btn-modal-eliminar', function() {
                const id = $(this).data('aoc');
                if (!id) return;
                Swal.fire({
                    icon: 'warning',
                    title: '¿Eliminar archivo?',
                    text: 'Quitarás el archivo del período.',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then(r => {
                    if (!r.isConfirmed) return;
                    Swal.fire({
                        title: 'Eliminando...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });
                    const url = URL_ELIM_TPL.replace('__ID__', String(id));
                    $.ajax({
                        url,
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        data: {
                            _method: 'DELETE'
                        },
                        success: resp => {
                            Swal.close();
                            Swal.fire({
                                icon: 'success',
                                title: (resp.message || 'Archivo eliminado'),
                                confirmButtonText: 'Aceptar'
                            });
                            loadPeriodos();
                            recargarTabla();
                        },
                        error: xhr => {
                            Swal.close();
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: (xhr.responseJSON?.message ||
                                    'No se pudo eliminar'),
                                confirmButtonText: 'Aceptar'
                            });
                        }
                    });
                });
            });

            // cámara → refrescar
            $cam.on('change', recargarTabla);

            // carga inicial si ya viene seleccionada
            if (String($cam.val() ?? '').trim()) recargarTabla();

            // higiene: evita submit del form por clicks
            $('#dataTable').on('click', '.btn-detalles', function(e) {
                e.preventDefault();
                e.stopPropagation();
            });
        });
    </script>
@endpush
