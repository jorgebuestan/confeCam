@extends('dashboard')

@section('pagename')
    Solicitudes de Socios por Página Web
@endsection
@section('content')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .rowborder {
            margin: 20px;
            padding: 10px;
            border: 2px solid #ccc;
            border-radius: 10px;
            box-sizing: border-box;
        }

        .selected-items {
            margin-top: 20px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #f9f9f9;
            max-height: 200px;
            overflow-y: auto;
        }

        .selected-items .badge {
            font-size: 12px;
            padding: 5px 10px;
            margin: 5px 5px 0 0;
            display: inline-block;
            background-color: #007bff;
            color: #fff;
            border-radius: 3px;
        }

        .selected-items .badge .remove-item {
            margin-left: 5px;
            color: #fff;
            font-weight: bold;
            cursor: pointer;
        }

        .selected-items .badge .remove-item:hover {
            color: #ff0000;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 5px;
        }

        .status-active {
            background-color: green;
            color: white;
        }

        .status-inactive {
            background-color: red;
            color: white;
        }
    </style>

    {{-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> --}}
    {{-- <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script> --}}
    <script src="https://code.jquery.com/ui/1.12.1/i18n/datepicker-es.js"></script>

    <div class="container">
        <div class="row">
            <div class="col-lg-11 text-end">
                &nbsp;
            </div>
            <div class="col-lg-1">
                <a href="{{ route('dashboard') }}" id="videoLink">
                    <button type="button" class="mb-1 mt-1 me-1 btn btn-primary">Regresar</button>
                </a>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12 text-end">
                &nbsp;
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <section id="w3">
                    <header class="card-header">
                        <h2 class="card-title">Gestión de Solicitudes</h2>
                    </header>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-12">
                                        <button id="btn_new_socio" class="btn btn-primary mb-3">Agregar Nueva
                                            Solicitud</button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">

                            </div>
                        </div>
                        <div class="row">
                            <div class="col">
                                <section class="card">
                                    <header class="card-header">
                                        <h2 class="card-title">Listado de Solicitudes pendientes</h2>
                                    </header>
                                    <div class="card-body overflow-x-auto max-w-full">
                                        <table class="table table-bordered table-striped mb-0" id="dataTable">
                                            <thead>
                                                <tr>
                                                    <th>Fecha</th>
                                                    <th>Tipo Personería</th>
                                                    <th>Identificación</th>
                                                    <th>Nombre / Razón Social</th>
                                                    <th>Estado</th>
                                                    <th>Archivos</th>
                                                    <th>Acciones</th>
                                                </tr>
                                            </thead>

                                        </table>
                                    </div>
                                </section>
                            </div>
                        </div>
                    </div>
            </div>
            </section>
        </div>
    </div>


    {{-- Modal para agregar/editar solicitud de socio --}}
    <div class="modal fade" id="ModalSocio" tabindex="-1" aria-labelledby="ModalSocioLabel" aria-hidden="true"
        data-bs-backdrop="static">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <form id="form-socio" enctype="multipart/form-data" method="POST" action="#">
                    @csrf

                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalSocioLabel">Registrar/Editar Socio</h5>
                        <button type="button" class="btn btn-warning" id="btn-more-info" title="Más información">
                            <i class="fas fa-info"></i>
                        </button>
                    </div>

                    <div class="modal-body">
                        <div class="tabs">
                            <ul class="nav nav-tabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" id="tab-datos-generales" data-bs-toggle="tab"
                                        href="#datos_generales" role="tab" aria-controls="datos_generales"
                                        aria-selected="true">
                                        Datos Generales
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="tab-datos-tributarios" data-bs-toggle="tab"
                                        href="#datos_tributarios" role="tab" aria-controls="datos_tributarios"
                                        aria-selected="false">
                                        Datos Tributarios
                                    </a>
                                </li>
                            </ul>

                            <div class="tab-content pt-3">
                                {{-- TAB: DATOS GENERALES --}}
                                <div id="datos_generales" class="tab-pane fade show active" role="tabpanel"
                                    aria-labelledby="tab-datos-generales">
                                    <div class="row g-3 mb-2">
                                        <div class="col-md-6">
                                            <label for="fecha_ingreso" class="form-label">Fecha de Registro de
                                                Solicitud</label>
                                            <input type="text" class="form-control" data-plugin-datepicker
                                                name="fecha_ingreso" id="fecha_ingreso" placeholder="Fecha de Registro" />
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-2">
                                        <div class="col-md-6">
                                            <label for="tipo_personeria" class="form-label">Tipo de Personería</label>
                                            <select id="tipo_personeria" name="tipo_personeria" class="form-select">
                                                <option value="-1">Seleccionar</option>
                                                @foreach ($tiposPersoneria as $id => $descripcion)
                                                    <option value="{{ $id }}">{{ $descripcion }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        {{-- flujo con RUC (identificación directa) --}}
                                        <div id="id_con_ruc" class="col-md-6">
                                            <label for="identificacion" class="form-label">Identificación</label>
                                            <input type="text" class="form-control" name="identificacion"
                                                id="identificacion" placeholder="Identificación" />
                                            <div id="error_identificacion" class="text-danger d-none"></div>
                                        </div>

                                        {{-- flujo sin RUC: primero tipo de identificación --}}
                                        <div id="id_sin_ruc" class="col-md-6">
                                            <label for="tipo_identificacion" class="form-label">Tipo de
                                                Identificación</label>
                                            <select id="tipo_identificacion" name="tipo_identificacion"
                                                class="form-select">
                                                <option value="-1" selected>Seleccionar</option>
                                                @foreach ($tipo_identificacion as $id => $descripcion)
                                                    <option value="{{ $id }}">{{ $descripcion }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-2" id="div_tipo_identificacion">
                                        <div class="col-md-6">&nbsp;</div>
                                        <div class="col-md-6">
                                            <label for="identificacion_sin_ruc" class="form-label">Identificación</label>
                                            <input type="text" class="form-control" name="identificacion_sin_ruc"
                                                id="identificacion_sin_ruc" placeholder="Identificación sin RUC" />
                                            <div id="error_identificacion_sin_ruc" class="text-danger d-none"></div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-12">
                                            <h4 class="mb-1">Datos Personales</h4>
                                            <hr class="my-1">
                                        </div>
                                    </div>

                                    <div id="datos_personales">
                                        {{-- Persona natural (sin razón social) --}}
                                        <div id="sin_razon_social" class="row g-3 mb-2">
                                            <div class="col-12">
                                                <label for="razon_social_nombre" class="form-label">Nombre</label>
                                                <input type="text" class="form-control" name="razon_social_nombre"
                                                    id="razon_social_nombre" placeholder="Nombres y Apellidos" />
                                            </div>
                                        </div>

                                        {{-- Persona jurídica (con razón social) --}}
                                        <div id="con_razon_social" class="row g-3 mb-2">
                                            <div class="col-12">
                                                <label for="razon_social" class="form-label">Razón Social</label>
                                                <input type="text" class="form-control" name="razon_social"
                                                    id="razon_social" placeholder="Razón Social" />
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-2">
                                            <div class="col-md-6">
                                                <label for="correo" class="form-label">Correo</label>
                                                <input type="email" class="form-control" name="correo" id="correo"
                                                    placeholder="correo@ejemplo.com" />
                                                <div id="error_correo" class="text-danger d-none">Ingrese un correo
                                                    electrónico válido</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="telefono" class="form-label">Teléfono</label>
                                                <input type="text" class="form-control" name="telefono"
                                                    id="telefono" placeholder="Teléfono" />
                                                <div id="error_telefono" class="text-danger d-none"></div>
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-2">
                                            <div class="col-md-6">
                                                <label for="pais" class="form-label">País</label>
                                                <select id="pais" name="pais" class="form-select">
                                                    <option value="-1">Seleccionar</option>
                                                    @foreach ($paises as $id => $nombre)
                                                        <option value="{{ $id }}"
                                                            {{ $id == 57 ? 'selected' : '' }}>{{ $nombre }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="provincia" class="form-label">Provincia</label>
                                                <select id="provincia" name="provincia" class="form-select">
                                                    <option value="-1">Seleccionar</option>
                                                    @foreach ($provincias as $id => $nombre)
                                                        <option value="{{ $id }}"
                                                            {{ $id == 2 ? 'selected' : '' }}>{{ $nombre }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-2">
                                            <div class="col-md-6">
                                                <label for="canton" class="form-label">Cantón</label>
                                                <select id="canton" name="canton" class="form-select">
                                                    <option value="-1" selected>Seleccionar</option>
                                                    @foreach ($cantones as $id => $nombre)
                                                        <option value="{{ $id }}"
                                                            {{ $id == 2 ? 'selected' : '' }}>{{ $nombre }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="parroquia" class="form-label">Parroquia</label>
                                                <select id="parroquia" name="parroquia" class="form-select">
                                                    <option value="-1">Seleccionar</option>
                                                    @foreach ($parroquias as $id => $nombre)
                                                        <option value="{{ $id }}">{{ $nombre }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-2">
                                            <div class="col-md-6">
                                                <label for="calle" class="form-label">Dirección</label>
                                                <input type="text" class="form-control" name="calle" id="calle"
                                                    placeholder="Calle" />
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- TAB: DATOS TRIBUTARIOS --}}
                                <div id="datos_tributarios" class="tab-pane fade" role="tabpanel"
                                    aria-labelledby="tab-datos-tributarios">
                                    <div id="juridico" class="d-none">
                                        <div class="row">
                                            <div class="col-12">
                                                <h4 class="mb-1">Datos Representante Legal</h4>
                                                <hr class="my-1">
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-2">
                                            <div class="col-md-6">
                                                <label for="cedula_representante" class="form-label">Cédula Representante
                                                    Legal</label>
                                                <input type="text" class="form-control" name="cedula_representante"
                                                    id="cedula_representante" placeholder="Cédula Representante Legal"
                                                    maxlength="10">
                                                <div id="error_cedula_representante" class="text-danger d-none"></div>
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-2">
                                            <div class="col-md-6">
                                                <label for="nombre_representante" class="form-label">Nombre de
                                                    Representante Legal</label>
                                                <input type="text" class="form-control" name="nombre_representante"
                                                    id="nombre_representante" placeholder="Nombre de Representante Legal">
                                            </div>
                                            <div class="col-md-6">
                                                <label for="apellido_representante" class="form-label">Apellido de
                                                    Representante Legal</label>
                                                <input type="text" class="form-control" name="apellido_representante"
                                                    id="apellido_representante"
                                                    placeholder="Apellido de Representante Legal">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                {{-- /tab --}}
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary cerrar-modal"
                            data-bs-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-primary" id="btn_register_socio">Guardar</button>
                        <button type="submit" class="btn btn-primary d-none" id="btn_update_socio">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal para ver archivos --}}

    <div class="modal fade" id="modalArchivos" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form id="formArchivos" class="modal-content" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Archivos de la solicitud <span id="ma-solicitud"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Subir archivos (máx. 5)</label>
                        <input type="file" name="files[]" id="ma-files" class="form-control" multiple>
                        <div class="form-text">Formatos comunes (PDF, JPG, PNG, DOCX…). Máximo 10 MB por archivo.</div>
                    </div>

                    <hr>
                    <h6 class="mb-2">Archivos existentes</h6>
                    <ul class="list-group" id="ma-lista">
                        <li class="list-group-item text-muted">Cargando…</li>
                    </ul>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Subir</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </form>
        </div>
    </div>


    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-1.11.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        const PERSONERIA_NATURAL_SIN_RUC = '1';
        const PERSONERIA_NATURAL_CON_RUC = '2';
        const PERSONERIA_JURIDICA = '3';

        $(document).ready(function() {
            /** 
             * Default values and States
             */
            $.datepicker.regional['es'] = {
                closeText: 'Cerrar',
                prevText: '<Ant',
                nextText: 'Sig>',
                currentText: 'Hoy',
                monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto',
                    'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
                ],
                monthNamesShort: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov',
                    'Dic'
                ],
                dayNames: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
                dayNamesShort: ['Dom', 'Lun', 'Mar', 'Mié', 'Juv', 'Vie', 'Sáb'],
                dayNamesMin: ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá'],
                weekHeader: 'Sm',
                dateFormat: 'dd/mm/yy',
                firstDay: 1,
                isRTL: false,
                showMonthAfterYear: false,
                yearSuffix: ''
            };
            $.datepicker.setDefaults($.datepicker.regional['es']);

            $('#identificacion').attr('maxlength', 13);
            $('#identificacion_sin_ruc').attr('maxlength', 10);

            var socioSelected = null;
            let socios = [];
            /**
             * DataTable - Initial Load of Socios
             */
            // let loadingSwal = Swal.fire({
            //     title: 'Cargando',
            //     text: 'Por favor espere',
            //     icon: 'info',
            //     allowOutsideClick: false,
            //     didOpen: () => {
            //         Swal.showLoading()
            //     }
            // });

            const dt = $('#dataTable').DataTable({
                ajax: '{{ route('admin.solicitudes_socio.datatable') }}',
                columns: [{
                        data: 'fecha',
                        title: 'Fecha'
                    },
                    {
                        data: 'tipo_personeria',
                        title: 'Tipo Personería'
                    },
                    {
                        data: 'identificacion',
                        title: 'Identificación'
                    },
                    {
                        data: 'nombre_razon',
                        title: 'Nombre / Razón Social'
                    },

                    {
                        data: null,
                        title: 'Estado',
                        orderable: false,
                        searchable: false,
                        render: function(row) {
                            return `<span class="${row.estado_badge || 'badge bg-light text-dark'}">${row.estado_text || '—'}</span>`;
                        }
                    },

                    // ---- Archivos (visible si puede "Ver") ----
                    {
                        data: null,
                        title: 'Archivos',
                        orderable: false,
                        searchable: false,
                        render: function(row) {
                            if (!row.can_ver) return '<span class="text-muted">—</span>';
                            return `
            <button class="btn btn-outline-primary btn-sm js-archivos">
              <i class="fas fa-folder-open"></i> Ver / Subir
            </button>`;
                        }
                    },

                    // ---- Acciones, según permisos ----
                    {
                        data: null,
                        title: 'Acciones',
                        orderable: false,
                        searchable: false,
                        render: function(row) {
                            const botones = [];

                            // Revisar (usa permiso Ver)
                            if (row.can_ver) {
                                botones.push(
                                    `<button class="btn btn-outline-secondary btn-sm js-estado" data-estado="{{ \App\Models\SolicitudSocio::EN_REVISION }}">Revisar</button>`
                                );
                            }

                            if (row.can_aprobar) {
                                botones.push(
                                    `<button class="btn btn-success btn-sm js-estado" data-estado="{{ \App\Models\SolicitudSocio::APROBADO }}">Aprobar</button>`
                                );
                            }

                            if (row.can_rechazar) {
                                botones.push(
                                    `<button class="btn btn-danger btn-sm js-estado" data-estado="{{ \App\Models\SolicitudSocio::RECHAZADO }}">Rechazar</button>`
                                );
                            }

                            if (row.can_eliminar) {
                                botones.push(
                                    `<button class="btn btn-outline-danger btn-sm js-eliminar">Eliminar</button>`
                                );
                            }

                            return botones.length ?
                                `<div class="btn-group">${botones.join(' ')}</div>` :
                                '<span class="text-muted">—</span>';
                        }
                    },
                ],
                createdRow: function(tr, data) {
                    $(tr).attr('data-id', data.id);
                },
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
                },
                pageLength: 10,
                order: [
                    [0, 'desc']
                ],
                responsive: true,
                processing: true,
            });

            // Recarga helper luego de aprobar/rechazar/subir/eliminar
            //window.reloadSolicitudes = () => dt.ajax.reload(null, false);
            window.reloadSolicitudes = function(resetPaging = false) {
                dt.ajax.reload(null, resetPaging); // false = conserva la página actual
            };

            /* --------------------------------------------------
             *   MANEJO DEL CAMBIO DE TABS Y CAMPOS EN EL MODAL
             * --------------------------------------------------*/

            // --- Cache de elementos ---
            const $modal = $('#ModalSocio');
            const $form = $('#form-socio');
            const $tipoPers = $('#tipo_personeria');

            const $sinRazon = $('#sin_razon_social'); // Nombre (Natural sin RUC)
            const $conRazon = $('#con_razon_social'); // Razón social (Natural con RUC / Jurídica)
            const $conRuc = $('#id_con_ruc'); // Input identificación con RUC
            const $sinRuc = $('#id_sin_ruc'); // Select tipo + input identificación
            const $divTipoId = $('#div_tipo_identificacion'); // Contenedor "Identificación sin RUC"
            const $juridico = $('#juridico'); // Bloque Representante Legal (solo Jurídica)

            const $tabGenLink = $('.nav-link[href="#datos_generales"]');
            const $tabTribLink = $('.nav-link[href="#datos_tributarios"]');
            const $paneGen = $('#datos_generales');
            const $paneTrib = $('#datos_tributarios');

            // --- Helpers de Tabs ---
            function activarTabGenerales() {
                $tabTribLink.removeClass('active').attr('aria-selected', 'false');
                $paneTrib.removeClass('show active');

                $tabGenLink.addClass('active').attr('aria-selected', 'true');
                $paneGen.addClass('show active');
            }

            function mostrarNavTributarios(mostrar) {
                const $li = $tabTribLink.closest('.nav-item');
                if (mostrar) {
                    $li.removeClass('d-none');
                } else {
                    if ($tabTribLink.hasClass('active')) activarTabGenerales();
                    $li.addClass('d-none');
                }
            }

            // --- Reset del formulario/modal ---
            function limpiarFormulario() {
                if ($form.length && $form[0].reset) $form[0].reset();
                $form.find('.text-danger').addClass('d-none').text('');

                $sinRazon.addClass('d-none');
                $conRazon.addClass('d-none');
                $conRuc.addClass('d-none');
                $sinRuc.addClass('d-none');
                $divTipoId.addClass('d-none');
                $juridico.addClass('d-none');

                mostrarNavTributarios(false);
                activarTabGenerales();
            }

            // --- Lógica principal (3 tipos) ---
            function actualizarFlujoPersoneria() {
                const tipo = $tipoPers.val();

                if (tipo === PERSONERIA_NATURAL_SIN_RUC) {
                    // NATURAL SIN RUC
                    $sinRuc.removeClass('d-none'); // muestra select tipo + identificación sin RUC
                    $divTipoId.removeClass('d-none'); // muestra input de identificación sin RUC
                    $sinRazon.removeClass('d-none'); // muestra Nombres y Apellidos

                    $conRuc.addClass('d-none');
                    $conRazon.addClass('d-none');
                    $juridico.addClass('d-none');

                    mostrarNavTributarios(false); // sin pestaña tributaria
                } else if (tipo === PERSONERIA_NATURAL_CON_RUC) {
                    // NATURAL CON RUC  (según tu flujo original: usa Razón Social)
                    $conRuc.removeClass('d-none'); // identificación con RUC
                    $conRazon.removeClass('d-none'); // usa campo Razón Social (Nombres y Apellidos)

                    $sinRuc.addClass('d-none');
                    $divTipoId.addClass('d-none');
                    $sinRazon.addClass('d-none');
                    $juridico.addClass('d-none');

                    mostrarNavTributarios(false); // sin pestaña tributaria
                } else if (tipo === PERSONERIA_JURIDICA) {
                    // JURÍDICA
                    $conRuc.removeClass('d-none'); // identificación con RUC
                    $conRazon.removeClass('d-none'); // razón social
                    $juridico.removeClass('d-none'); // representante legal

                    $sinRuc.addClass('d-none');
                    $divTipoId.addClass('d-none');
                    $sinRazon.addClass('d-none');

                    mostrarNavTributarios(true); // mostrar pestaña tributaria
                } else {
                    // Sin selección
                    $conRuc.addClass('d-none');
                    $sinRuc.addClass('d-none');
                    $divTipoId.addClass('d-none');
                    $sinRazon.addClass('d-none');
                    $conRazon.addClass('d-none');
                    $juridico.addClass('d-none');

                    mostrarNavTributarios(false);
                }
            }

            // --- Estado inicial ---
            limpiarFormulario();

            // --- Eventos ---
            $tipoPers.on('change', function() {
                actualizarFlujoPersoneria();

                // Enfoque al campo que corresponda
                if (!$conRuc.hasClass('d-none')) {
                    $('#identificacion').trigger('focus'); // RUC
                } else if (!$sinRuc.hasClass('d-none')) {
                    $('#tipo_identificacion').trigger('focus'); // primer paso sin RUC
                }
            });

            // Botón cerrar modal
            $(document).on('click', '.cerrar-modal', function() {
                $modal.modal('hide');
                limpiarFormulario();
            });

            // Botón "nuevo socio" (si lo tienes en la vista)
            $(document).on('click', '#btn_new_socio', function() {
                limpiarFormulario();
                $('#btn_register_socio').removeClass('d-none');
                $('#btn_update_socio').addClass('d-none');
                $('#ModalSocioLabel').html('<b>Registro de Solicitud de Socio</b>');
                $('#btn-more-info').addClass('d-none');
                mostrarNavTributarios(false);
                $modal.modal('show');
            });

            // SweetAlert sobre el modal (opcional)
            if (window.Swal) {
                $('<style>.swal2-container{z-index:2000!important}.modal{z-index:1050}.modal-backdrop{z-index:1040}</style>')
                    .appendTo(document.head);
            }


            // Event listener for onInput of input identificacion
            $('#identificacion').on('input', function() {
                var identificacion = $(this).val();
                var validRuc = /^\d{13}$/.test(identificacion);
                if (!validRuc) {
                    $('#error_identificacion').text('La identificación debe tener 13 dígitos.');
                    $('#error_identificacion').show();
                } else {
                    $('#error_identificacion').hide();
                }
            });

            $('#identificacion_sin_ruc').on('input', function() {
                var identificacion = $(this).val();
                var validRuc = /^\d{10}$/.test(identificacion);
                if (!validRuc) {
                    $('#error_identificacion_sin_ruc').text('La identificación debe tener 10 dígitos.');
                    $('#error_identificacion_sin_ruc').show();
                } else {
                    $('#error_identificacion_sin_ruc').hide();
                }
            });

            // Función para cargar provincias
            function cargarProvincias(paisId) {
                return $.ajax({
                    url: "{{ route('funciones_generales.get_provincias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId
                    },
                    success: function(response) {
                        let provincias = response.provincias;
                        let $provinciaSelect = $('#provincia_mod');
                        $provinciaSelect.empty().append('<option value=-1>Seleccionar</option>');

                        provincias.forEach(function(provincia) {
                            $provinciaSelect.append(
                                `<option value=${provincia.id}>${provincia.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar las provincias.');
                    }
                });
            }

            // Función para cargar cantones
            function cargarCantones(paisId, provinciaId) {
                return $.ajax({
                    url: "{{ route('funciones_generales.get_cantones') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId
                    },
                    success: function(response) {
                        let cantones = response.cantones;
                        let $cantonSelect = $('#canton_mod');
                        $cantonSelect.empty().append('<option value=-1>Seleccionar</option>');

                        cantones.forEach(function(canton) {
                            $cantonSelect.append(
                                `<option value=${canton.id}>${canton.nombre}</option>`);
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar los cantones.');
                    }
                });
            }

            // Función para cargar parroquias
            function cargarParroquias(paisId, provinciaId, cantonId) {
                return $.ajax({
                    url: "{{ route('funciones_generales.get_parroquias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId,
                        id_canton: cantonId
                    },
                    success: function(response) {
                        let parroquias = response.parroquias;
                        let $parroquiaSelect = $('#parroquia_mod');
                        $parroquiaSelect.empty().append('<option value=-1>Seleccionar</option>');

                        parroquias.forEach(function(parroquia) {
                            $parroquiaSelect.append(
                                `<option value=${parroquia.id}>${parroquia.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar las parroquias.');
                    }
                });
            }

            $('#pais').change(function() {
                let paisId = $(this).val();

                if (paisId != -1) {
                    $.ajax({
                        url: "{{ route('funciones_generales.get_provincias') }}", // Ruta para obtener las provincias
                        method: 'GET',
                        data: {
                            id_pais: paisId
                        },
                        success: function(response) {
                            let provincias = response.provincias;
                            let $provinciaSelect = $('#provincia');
                            let $cantonSelect = $('#canton');
                            let $parroquiaSelect = $('#parroquia');

                            $provinciaSelect.empty(); // Limpiamos el select de provincias
                            $provinciaSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            $cantonSelect.empty(); // Limpiamos el select de provincias
                            $cantonSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            $parroquiaSelect.empty(); // Limpiamos el select de provincias
                            $parroquiaSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            // Agregamos las provincias al select
                            provincias.forEach(function(provincia) {
                                $provinciaSelect.append(
                                    `<option value=${provincia.id}>${provincia.nombre}</option>`
                                );
                            });
                        },
                        error: function() {
                            alert('Hubo un error al cargar las provincias.');
                        }
                    });
                }
            });

            $('#provincia').change(function() {
                let paisId = $('#pais').val(); // ID del país seleccionado
                let provinciaId = $(this).val(); // ID de la provincia seleccionada

                if (paisId != -1 && provinciaId != -1) {
                    $.ajax({
                        url: "{{ route('funciones_generales.get_cantones') }}", // Ruta para obtener los cantones
                        method: 'GET',
                        data: {
                            id_pais: paisId, // Enviamos el ID del país
                            id_provincia: provinciaId // Enviamos el ID de la provincia
                        },
                        success: function(response) {
                            let cantones = response.cantones;
                            let $cantonSelect = $('#canton'); // Select de cantones
                            let $parroquiaSelect = $('#parroquia'); // Select de parroquias

                            $cantonSelect.empty(); // Limpiamos el select de cantones
                            $parroquiaSelect.empty().append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Limpiamos parroquias

                            $cantonSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            // Agregamos los cantones al select
                            cantones.forEach(function(canton) {
                                $cantonSelect.append(
                                    `<option value=${canton.id}>${canton.nombre}</option>`
                                );
                            });
                        },
                        error: function() {
                            alert('Hubo un error al cargar los cantones.');
                        }
                    });
                } else {
                    $('#canton').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de cantones
                    $('#parroquia').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de parroquias
                }
            });

            $('#canton').change(function() {
                let paisId = $('#pais').val(); // ID del país seleccionado
                let provinciaId = $('#provincia').val(); // ID de la provincia seleccionada
                let cantonId = $(this).val(); // ID del cantón seleccionado

                if (paisId != -1 && provinciaId != -1 && cantonId != -1) {
                    $.ajax({
                        url: "{{ route('funciones_generales.get_parroquias') }}", // Ruta para obtener las parroquias
                        method: 'GET',
                        data: {
                            id_pais: paisId, // Enviamos el ID del país
                            id_provincia: provinciaId, // Enviamos el ID de la provincia
                            id_canton: cantonId // Enviamos el ID del cantón
                        },
                        success: function(response) {
                            let parroquias = response
                                .parroquias; // Asegúrate de usar el nombre correcto en el JSON de respuesta
                            let $parroquiaSelect = $('#parroquia'); // Select de parroquias

                            $parroquiaSelect.empty(); // Limpiamos el select de parroquias
                            $parroquiaSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            // Agregamos las parroquias al select
                            parroquias.forEach(function(parroquia) {
                                $parroquiaSelect.append(
                                    `<option value=${parroquia.id}>${parroquia.nombre}</option>`
                                );
                            });
                        },
                        error: function() {
                            alert('Hubo un error al cargar las parroquias.');
                        }
                    });
                } else {
                    $('#parroquia').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de parroquias
                }
            });


            $("#btn_register_socio").click(function() {
                if (!validarRegistro()) {
                    return;
                }

                let formData = new FormData();
                const data = {};

                const commonFields = [
                    'fecha_ingreso', 'tipo_identificacion', 'tipo_personeria', 'identificacion',
                    'identificacion_sin_ruc',
                    'fotoFile', 'razon_social', 'estado_sri', 'tipo_regimen', 'razon_social_nombre',
                    'fecha_registro_sri',
                    'fecha_actualizacion_ruc', 'fecha_constitucion', 'agente_retencion',
                    'contribuyente_especial', 'pais', 'provincia', 'canton', 'parroquia', 'calle',
                    'manzana',
                    'numero',
                    'interseccion', 'referencia', 'hiddenSelectedItems'
                ];

                const requiredFieldsJuridico = commonFields.concat([
                    'cedula_representante', 'nombre_representante', 'apellido_representante',
                    'telefono_representante', 'correo_representante', 'fecha_registro_mercantil',
                    'vencimiento_nombramiento'
                ]);
                const requiredFieldsNaturalRuc = commonFields.concat([
                    'correo', 'telefono', , 'fecha_nacimiento'
                ]);

                let requiredFields = $('#tipo_personeria').val() == 3 ? requiredFieldsJuridico :
                    requiredFieldsNaturalRuc;


                requiredFields.forEach(field => {
                    const value = $(`#${field}`).val();
                    if (value) {
                        data[field] = value;
                    }
                    formData.append(field, value);
                });
                if ($('#fotoFile')[0].files.length > 0) {
                    formData.append('foto', $('#fotoFile')[0].files[0]);
                }
                formData.append('_token', '{{ csrf_token() }}');
                Swal.fire({
                    target: document.getElementById('ModalSocio'),
                    title: 'Procesando...',
                    html: 'Por favor espere',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading()
                    }
                });
                $.ajax({
                    url: "{{ route('admin.registrar_socio') }}",
                    type: "POST",
                    data: formData,
                    dataType: 'json',
                    cache: false,
                    processData: false,
                    contentType: false,
                }).done(async function(response) {
                    await Swal.fire({
                        target: document.getElementById('ModalSocio'),
                        icon: 'success',
                        title: 'Éxito',
                        text: response.message,
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                    });
                    $('#ModalSocio').modal('hide');
                    table.ajax.reload(null, false);
                }).fail(function(error) {
                    Swal.fire({
                        target: document.getElementById('ModalSocio'),
                        icon: 'error',
                        title: 'Error',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                        text: error.responseJSON?.message ||
                            "Error al registrar el socio.",
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                    });
                    console.error("Error al registrar el socio: ", error);
                });
            });

            $("#btn_update_socio").click(function() {
                if (!validarRegistro()) {
                    return;
                }
                let formData = new FormData();
                const data = {};

                const commonFields = [
                    'fecha_ingreso', 'tipo_personeria', 'identificacion', 'identificacion_sin_ruc',
                    'fotoFile', 'razon_social', 'estado_sri', 'tipo_regimen', 'razon_social_nombre',
                    'fecha_registro_sri',
                    'fecha_actualizacion_ruc', 'fecha_constitucion', 'agente_retencion',
                    'contribuyente_especial',
                    'pais', 'provincia', 'canton', 'parroquia', 'calle',
                    'manzana',
                    'numero',
                    'interseccion', 'referencia'
                ];

                const requiredFieldsJuridico = commonFields.concat([
                    'cedula_representante', 'nombre_representante', 'apellido_representante',
                    'telefono_representante', 'correo_representante', 'fecha_registro_mercantil',
                    'vencimiento_nombramiento'
                ]);
                const requiredFieldsNaturalRuc = commonFields.concat([
                    'correo', 'telefono', , 'fecha_nacimiento'
                ]);

                let requiredFields = $('#tipo_personeria').val() == 3 ? requiredFieldsJuridico :
                    requiredFieldsNaturalRuc;


                requiredFields.forEach(field => {
                    const value = $(`#${field}`).val();
                    if (value) {
                        data[field] = value;
                    }
                    formData.append(field, value);
                });
                if ($('#fotoFile')[0].files.length > 0) {
                    formData.append('foto', $('#fotoFile')[0].files[0]);
                }
                formData.append('_token', '{{ csrf_token() }}');
                formData.append('socio_id', socioSelected);
                let loadingSwal = Swal.fire({
                    target: document.getElementById('ModalSocio'),
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading()
                    }
                });
                $.ajax({
                    url: "{{ route('admin.actualizar_socio') }}",
                    type: "post",
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr(
                            'content') // Ensure CSRF token is passed if needed
                    },
                }).done(async function(response) {
                    loadingSwal.close();
                    await Swal.fire({
                        target: document.getElementById('ModalSocio'),
                        icon: 'success',
                        title: 'Éxito',
                        text: response.message,
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                    });
                    $('#ModalSocio').modal('hide');
                    table.ajax.reload(null, false);
                }).fail(function(error) {
                    Swal.fire({
                        target: document.getElementById('ModalSocio'),
                        icon: 'error',
                        title: 'Error',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                        text: error.responseJSON?.message ||
                            "Error al actualizar el socio.",
                    }).then((result) => {
                        if (result.isConfirmed) {
                            console.error("Error al actualizar los datos: ", error);
                        }
                    });
                    return;
                });
            });

            $(document).on('click', '.delete-socio', async function() {
                let button = $(this);
                let socioId = button.data('id');

                const {
                    value: motivo
                } = await Swal.fire({
                    title: '¿Está seguro de eliminar el socio?',
                    text: "Indiquenos el motivo de la eliminación",
                    input: 'textarea',
                    inputAttributes: {
                        maxlength: "140",
                        inputAutoTrim: true,
                        inputAutoFocus: true,
                        style: 'text-transform: uppercase;',
                    },
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false,
                });
                if (motivo) {
                    let loadingSwal = Swal.fire({
                        title: 'Cargando',
                        text: 'Por favor espere',
                        icon: 'info',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading()
                        }
                    });
                    $.ajax({
                        url: "{{ route('admin.eliminar_socio') }}",
                        type: "POST",
                        data: {
                            socio_id: socioId,
                            motivo: motivo.toUpperCase(),
                            _token: '{{ csrf_token() }}'
                        },
                    }).done(async function(response) {
                        loadingSwal.close();
                        await Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: response.message,
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                        });
                        table.ajax.reload(null, false);
                    }).fail(function(error) {
                        loadingSwal.close();
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: error.responseJSON?.message ||
                                "Error al eliminar el socio.",
                        }).then((result) => {
                            if (result.isConfirmed) {
                                console.error("Error al cargar los datos: ", error);
                            }
                        });
                        return;
                    });
                }
            });

            $(document).on('click', '.open-modal', async function() {
                let button = $(this);
                solicitudID = button.data('id');
                //alert(solicitudID); return;
                limpiarFormulario();
                $('#ModalSocioLabel').html('<b>Registrar Socio</b>');
                $('#estado_sri').prop('readonly', false);
                $('#btn-more-info').show();

                Swal.fire({
                    title: 'Cargando información de la Solicitud',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading()
                    }
                });

                $.ajax({
                    url: "{{ route('admin.detalle_solicitud', ':id') }}".replace(':id',
                        solicitudID),
                    method: 'GET',
                    success: function(response) {

                        Swal.close();
                        console.log('Datos recibidos:', response);

                        var tipoPersoneria = $('#tipo_personeria');
                        var tipoIdentificacion = $('#tipo_identificacion');
                        var IdentificacionSinRuc = $('#identificacion_sin_ruc');
                        identificacion
                        var Identificacion = $('#identificacion');
                        var RazonSocial = $('#razon_social_nombre');
                        var RazonSocialNombre = $('#razon_social');
                        var Correo = $('#correo');
                        var Telefono = $('#telefono');
                        var CorreoRepresentante = $('#correo_representante');
                        var TelefonoRepresentante = $('#telefono_representante');

                        //FechaIngreso.val(response.fecha_ingreso); 
                        //tipoPersoneria.val(response.tipo_personeria);

                        console.log('Tipo Personeria:', response.id_tipo_personeria);
                        $('#ModalSocio').find('#tipo_personeria').val(response
                            .id_tipo_personeria).trigger(
                            'change');
                        //tipoPersoneria.val(response.tipo_personeria);
                        tipoIdentificacion.val(response.id_tipo_identificacion);
                        Identificacion.val(response.cedula_ruc);
                        IdentificacionSinRuc.val(response.cedula_ruc);

                        RazonSocial.val(response.razon_social);
                        RazonSocialNombre.val(response.razon_social);

                        Correo.val(response.correo);
                        Telefono.val(response.telefono);

                        CorreoRepresentante.val(response.correo);
                        TelefonoRepresentante.val(response.telefono);



                        $('#ModalSocio').modal('show');
                    },
                    error: function(xhr, status, error) {
                        console.error(xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al momento de Cargar la Cámara',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                });

                $('.nav-tabs a[href="#datos_generales"]').tab('show');

                $('#ModalSocio').find('#btn_register_socio').show();
                $('#ModalSocio').find('#btn_update_socio').hide();
                $('#ModalSocio').modal('show');
            });
            $('#btn-more-info').on('click', function() {
                let socio = socios.find(socio => socio.id == socioSelected);
                let socioLogInsert = socio.logs.insert ?? [];
                let socioLogUpdate = socio.logs.update ?? [];

                if (Array.isArray(socioLogInsert) && socioLogInsert.length > 0) {
                    socioLogInsert = socioLogInsert[0];
                } else {
                    Swal.fire({
                        target: document.getElementById('ModalSocio'),
                        icon: 'info',
                        title: 'Información adicional',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                        text: 'No hay información adicional para mostrar.',
                    });
                }
                let lastItem = null;
                if (Array.isArray(socioLogUpdate) && socioLogUpdate.length > 0) {
                    lastItem = socioLogUpdate[socioLogUpdate.length - 1];
                } else {
                    lastItem = {
                        created_at: 'No hay modificaciones',
                        user: {
                            name: 'N/A'
                        }
                    };
                }

                const formatDate = (dateString) => {
                    if (dateString === 'No hay modificaciones') {
                        return dateString;
                    }
                    const options = {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false, // Para formato 24 horas
                    };
                    return new Date(dateString).toLocaleDateString('es-ES', options);
                };

                // Formatear las fechas
                const formattedCreatedAt = formatDate(socioLogInsert.created_at);
                const formattedUpdatedAt = formatDate(lastItem?.created_at);

                // Mostrar el modal con SweetAlert2
                const swalInfo = Swal.fire({
                    target: document.getElementById('ModalSocio'),
                    title: 'Información adicional',
                    html: `
                    <div class="container">
                        <div class="row">
                            <div class="col-12">
                                <h5><strong>Creación</strong></h5>
                                <p><strong>Usuario:</strong> ${socioLogInsert.user.name}</p>
                                <p><strong>Fecha de creación:</strong> ${formattedCreatedAt}</p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <h5><strong>Última modificación</strong></h5>
                                <p><strong>Usuario:</strong> ${lastItem?.user?.name}</p>
                                <p><strong>Fecha de modificación:</strong> ${formattedUpdatedAt}</p>
                            </div>
                        </div>
                    </div>
                    `,
                    showCloseButton: true,
                    showConfirmButton: true,
                    allowOutsideClick: false,
                });
            });
            /**
             * Functions
             */
            function limpiarFormulario() {
                $('#ModalSocio').find('input, select, textarea').val('');
                $('#ModalSocio').find(
                        '#tipo_personeria, #tipo_regimen, #agente_retencion, #contribuyente_especial, #pais, #provincia, #canton, #parroquia'
                    )
                    .val(-1);
            }

            function validarRegistro() { //Para validacion de Registro
                if ($('#fecha_ingreso').val() == "") {
                    Swal.fire({
                        target: document.getElementById('ModalSocio'),
                        icon: 'error',
                        title: 'Error',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                        text: 'Por favor, ingrese la fecha de ingreso.',
                    });
                    $('.nav-tabs a[href="#datos_generales"]').tab('show');
                    return false;
                }
                if ($('#tipo_personeria').val() == -1) {
                    Swal.fire({
                        target: document.getElementById('ModalSocio'),
                        icon: 'error',
                        title: 'Error',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                        text: 'Por favor, seleccione el tipo de personería.',
                    });
                    $('.nav-tabs a[href="#datos_generales"]').tab('show');
                    $('#tipo_personeria').focus();
                    return false;
                }

                if ($('#tipo_personeria').val() == 1) {
                    if ($('#identificacion_sin_ruc').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la identificación.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#identificacion_sin_ruc').focus();
                        return false;
                    }

                    if ($('#razon_social_nombre').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese el nombre del Socio.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#razon_social').focus();
                        return false;
                    }

                    if (!/^\d{10}$/.test($('#identificacion_sin_ruc').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'La Identificación debe tener 10 dígitos.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#identificacion_sin_ruc').focus();
                        return false;
                    }
                }

                if ($('#tipo_personeria').val() == 2 || $('#tipo_personeria').val() == 3) {

                    if ($('#identificacion').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la identificación.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#identificacion').focus();
                        return false;
                    }

                    if ($('#razon_social').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la razón social.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#razon_social').focus();
                        return false;
                    }

                    if (!/^\d{13}$/.test($('#identificacion').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'El RUC debe tener 13 dígitos.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#identificacion').focus();
                        return false;
                    }

                }




                if ($('#tipo_personeria').val() == 3) {
                    if ($('#nombre_representante').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese el nombre del representante legal.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#nombre_representante').focus();
                        return false;
                    }
                    if ($('#apellido_representante').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese el apellido del representante legal.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#apellido_representante').focus();
                        return false;
                    }
                    if ($('#fecha_registro_mercantil').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la fecha de registro mercantil.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        return false;
                    }
                    if ($('#vencimiento_nombramiento').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la fecha de vencimiento del nombramiento.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        return false;
                    }
                    if (!/^\d{10}$/.test($('#cedula_representante').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'La cédula del representante legal debe tener 10 dígitos.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#cedula_representante').focus();
                        return false;
                    }
                    if (!/^\+?\d{1,14}$/.test($('#telefono_representante').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'El teléfono del representante legal no tiene el formato adecuado.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#telefono_representante').focus();
                        return false;
                    }
                    if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test($('#correo_representante')
                            .val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'El correo del representante legal no tiene el formato adecuado.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#correo_representante').focus();
                        return false;
                    }
                    if (!esFechaValida($('#fecha_registro_mercantil').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#fecha_registro_mercantil').focus();
                        return false;
                    }
                    if (!esFechaValida($('#vencimiento_nombramiento').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#vencimiento_nombramiento').focus();
                        return false;
                    }
                } else if ($('#tipo_personeria').val() == 2) {
                    if (!/^\+?\d{1,14}$/.test($('#telefono').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'El teléfono no tiene el formato adecuado o se encuentra vacio.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#telefono').focus();
                        return false;
                    }
                    if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test($('#correo')
                            .val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'El correo no tiene el formato adecuado o se encuentra vacio.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#correo').focus();
                        return false;
                    }
                    if ($('#fecha_nacimiento').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la fecha de nacimiento.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        return false;
                    }
                    if (!esFechaValida($('#fecha_nacimiento').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_nacimiento').focus();
                        return false;
                    }
                }

                if ($('#tipo_personeria').val() == 2 || $('#tipo_personeria').val() == 3) {

                    if ($('#estado_sri').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione el estado del SRI.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#estado_sri').focus();
                        return false;
                    }
                    if ($('#tipo_regimen').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione el tipo de régimen.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#tipo_regimen').focus();
                        return false;
                    }
                    if ($('#fecha_registro_sri').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la fecha de registro en el SRI.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_registro_sri').focus();
                        return false;
                    }
                    if (!esFechaValida($('#fecha_registro_sri').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_registro_sri').focus();
                        return false;
                    }
                    if ($('#fecha_actualizacion_ruc').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la fecha de actualización del RUC.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_actualizacion_ruc').focus();
                        return false;
                    }
                    if (!esFechaValida($('#fecha_actualizacion_ruc').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_actualizacion_ruc').focus();
                        return false;
                    }
                    if ($('#fecha_constitucion').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la fecha de constitución.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_constitucion').focus();
                        return false;
                    }
                    if (!esFechaValida($('#fecha_constitucion').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_constitucion').focus();
                        return false;
                    }
                    if ($('#agente_retencion').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione si es agente de retención.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#agente_retencion').focus();
                        return false;
                    }
                    if ($('#contribuyente_especial').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione si es contribuyente especial.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#contribuyente_especial').focus();
                        return false;
                    }
                    if ($('#pais').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione el país.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#pais').focus();
                        return false;
                    }
                    if ($('#provincia').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione la provincia.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#provincia').focus();
                        return false;
                    }
                    if ($('#canton').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione el cantón.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#canton').focus();
                        return false;
                    }
                    if ($('#parroquia').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione la parroquia.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#parroquia').focus();
                        return false;
                    }
                    if ($('#calle').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la calle.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#calle').focus();
                        return false;
                    }
                    if ($('#numero').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese el número.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#numero').focus();
                        return false;
                    }
                    if ($('#interseccion').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la intersección.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#interseccion').focus();
                        return false;
                    }
                    if ($('#referencia').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la referencia.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#referencia').focus();
                        return false;
                    }

                }

                return true;
            }

            function setupDatePicker() {

                $('#fecha_ingreso').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                    todayHighlight: true,
                    language: 'es'
                });
                $('#fecha_registro_mercantil').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
                $('#vencimiento_nombramiento').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
                $('#fecha_registro_sri').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
                $('#fecha_actualizacion_ruc').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
                $('#fecha_constitucion').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
                $('#fecha_nacimiento').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
            }

            function esFechaValida(fecha) {
                var regex = /^(0[1-9]|[12][0-9]|3[01])\/(0[1-9]|1[0-2])\/\d{4}$/;

                if (!regex.test(fecha)) {
                    return false;
                }

                var partes = fecha.split('/');
                var dia = parseInt(partes[0], 10);
                var mes = parseInt(partes[1], 10) - 1;
                var anio = parseInt(partes[2], 10);

                var fechaObj = new Date(anio, mes, dia);
                return (
                    fechaObj.getDate() === dia &&
                    fechaObj.getMonth() === mes &&
                    fechaObj.getFullYear() === anio
                );
            }

            function validarFechaOnBlur(idCampoFecha) {
                let fecha = $('#' + idCampoFecha);
                fecha.on('blur', function() {
                    let value = $(this).val();

                    if (value && !esFechaValida(value)) {
                        alert('Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.');
                        fecha.val('');

                        setTimeout(() => {
                            fecha.focus();
                        }, 0);
                    }
                });
            }

            function validarCorreo(idCorreo, idError) {
                let correo = $("#" + idCorreo)
                let error = $("#" + idError)
                let regexCorreo = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
                correo.on('input', function() {
                    if (regexCorreo.test(correo.val())) {
                        error.hide();
                    } else {
                        error.show();
                    }
                });
            }

            function validarCedula(idCedula, idError) {
                let cedula = $('#' + idCedula);
                let error = $('#' + idError);
                let validCedula = /^\d{10}$/;
                cedula.on('input', function() {
                    if (!validCedula.test(cedula.val())) {
                        error.text('La cédula debe tener 10 dígitos.');
                        error.show();
                    } else {
                        error.hide();
                    }
                });
            }

            function validarTelefono(idTelefono, idError) {
                let telefono = $('#' + idTelefono);
                let error = $('#' + idError);
                let validTelefono = /^\+?\d{1,14}$/;
                telefono.on('input', function() {
                    if (!validTelefono.test(telefono.val())) {
                        error.text('El teléfono no tiene el formato adecuado.');
                        error.show();
                    } else {
                        error.hide();
                    }
                });
            }

            function onInputUppercase(idCampo) {
                let campo = $('#' + idCampo);
                campo.on('input', function() {
                    campo.val(campo.val().toUpperCase());
                });
            }

            /**
             * Call to functions
             */
            setupDatePicker();
            validarFechaOnBlur('fecha_ingreso');
            validarFechaOnBlur(
                'fecha_registro_mercantil');
            validarFechaOnBlur('vencimiento_nombramiento');
            validarFechaOnBlur(
                'fecha_registro_sri');
            validarFechaOnBlur('fecha_actualizacion_ruc');
            validarFechaOnBlur(
                'fecha_constitucion');
            validarFechaOnBlur('fecha_nacimiento');

            onInputUppercase('razon_social');
            onInputUppercase('razon_social_nombre');
            onInputUppercase('identificacion');
            onInputUppercase('correo');
            onInputUppercase('correo');
            onInputUppercase(
                'nombre_representante');
            onInputUppercase('apellido_representante');
            onInputUppercase(
                'correo_representante');
            onInputUppercase('calle');
            onInputUppercase('manzana');
            onInputUppercase(
                'numero');
            onInputUppercase('interseccion');
            onInputUppercase('referencia');


            validarCorreo('correo', 'error_correo');
            validarCorreo('correo_representante',
                'error_correo_representante');
            validarCorreo('correo', 'error_correo');

            validarCedula('cedula_representante', 'error_cedula_representante');
            validarTelefono('telefono',
                'error_telefono');
            validarTelefono('telefono', 'error_telefono');
            validarTelefono(
                'telefono_representante', 'error_telefono_representante');

            aniosVencimiento('fecha_ingreso', 'vencimiento_nombramiento',
                'anios_nombramiento');
        });
    </script>
@endsection
