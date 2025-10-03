@extends('layouts.app')


@section('pagename')
    Solicitudes de Socios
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
                                    @cannot('Camaras - Modulo - Ver Todas')
                                        <div class="mb-2">
                                            <span class="badge rounded-pill bg-primary">
                                                <i class="fas fa-building me-1"></i>
                                                {{ auth()->user()->camara->razon_social ?? 'Cámara no asignada' }}
                                            </span>
                                        </div>
                                    @endcannot
                                    @can('Camaras - Modulo - Ver Todas')
                                        <div class="mb-2">
                                            <span class="badge rounded-pill bg-secondary" id="badgeCamara">
                                                <i class="fas fa-building me-1"></i>
                                                {{ isset($camarasOptions) && count($camarasOptions) > 1 ? 'Todas las cámaras' : auth()->user()->camara->razon_social ?? 'Cámara' }}
                                            </span>
                                        </div>
                                    @endcan

                                    {{-- Barra de filtros --}}
                                    <div class="row g-2 mb-3" id="barra-filtros">
                                        @if (!empty($camarasOptions) && count($camarasOptions) > 1)
                                            <div class="col-auto">
                                                <label class="form-label mb-0">Cámara</label>
                                                <select id="filtro_camara" class="form-select">
                                                    <option value="">Todas</option>
                                                    @foreach ($camarasOptions as $id => $razon_social)
                                                        <option value="{{ $id }}">{{ $razon_social }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endif
                                        <div class="col-auto">
                                            <label class="form-label mb-0">Desde</label>
                                            <input type="text" id="filtro_desde" class="form-control"
                                                placeholder="dd/mm/yyyy" data-plugin-datepicker>
                                        </div>
                                        <div class="col-auto">
                                            <label class="form-label mb-0">Hasta</label>
                                            <input type="text" id="filtro_hasta" class="form-control"
                                                placeholder="dd/mm/yyyy" data-plugin-datepicker>
                                        </div>
                                        <div class="col-auto">
                                            <label class="form-label mb-0">Estado</label>
                                            <select id="filtro_estado" class="form-select">
                                                <option value="">Todos</option>
                                                @isset($estados)
                                                    @foreach ($estados as $id => $desc)
                                                        <option value="{{ $id }}">{{ $desc }}</option>
                                                    @endforeach
                                                @endisset
                                            </select>
                                        </div>
                                        <div class="col-auto">
                                            <label class="form-label mb-0">Personería</label>
                                            <select id="filtro_tipo_personeria" class="form-select">
                                                <option value="">Todas</option>
                                                @foreach ($tiposPersoneria as $id => $desc)
                                                    <option value="{{ $id }}">{{ $desc }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-auto align-self-end">
                                            <button id="btn_filtrar" class="btn btn-primary">Filtrar</button>
                                            <button id="btn_limpiar" class="btn btn-light">Limpiar</button>
                                        </div>
                                    </div>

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
                                                name="fecha_ingreso" id="fecha_ingreso"
                                                placeholder="Fecha de Registro" />
                                        </div>
                                        @can('Camaras - Modulo - Ver Todas')
                                            <script>
                                                window.CAMARAS_OPTIONS = {!! json_encode($camarasOptions ?? []) !!};
                                            </script>
                                            <div class="col-md-6">
                                                <label class="form-label">Cámara</label>
                                                <select id="camara_id" name="camara_id" class="form-select">
                                                    @foreach ($camarasOptions as $id => $razon_social)
                                                        <option value="{{ $id }}">{{ $razon_social }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endcan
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

            const dt = $('#dataTable').DataTable({
                serverSide: true,
                processing: true,
                ajax: {
                    url: '{{ route('admin.solicitudes_socio.datatable') }}',
                    type: 'GET',
                    data: function(d) {
                        d.camara_id = $('#filtro_camara').val() || '';
                        d.estado = $('#filtro_estado').val() || '';
                        d.tipo_personeria = $('#filtro_tipo_personeria').val() || '';
                        d.desde = $('#filtro_desde').val() || '';
                        d.hasta = $('#filtro_hasta').val() || '';
                    }
                },
                columns: [{
                        data: 'fecha',
                        title: 'Fecha'
                    },
                    {
                        data: 'tipo_personeria',
                        title: 'Tipo Personería',
                        orderable: false
                    },
                    {
                        data: 'identificacion',
                        title: 'Identificación'
                    },
                    {
                        data: 'nombre_razon',
                        title: 'Nombre / Razón Social',
                        orderable: true
                    },
                    {
                        data: null,
                        title: 'Estado',
                        orderable: false,
                        searchable: false,
                        render: row =>
                            `<span class="${row.estado_badge || 'badge bg-light text-dark'}">${row.estado_text || '—'}</span>`
                    },
                    {
                        data: null,
                        title: 'Archivos',
                        orderable: false,
                        searchable: false,
                        render: row => row.can_ver ?
                            `<button class="btn btn-outline-primary btn-sm js-archivos" data-id="${row.id}">
               <i class="fas fa-folder-open"></i> Ver / Subir
             </button>` : '<span class="text-muted">—</span>'
                    },
                    {
                        data: null,
                        title: 'Acciones',
                        orderable: false,
                        searchable: false,
                        render: function(row) {
                            const btns = [];
                            if (row.can_ver) btns.push(
                                `<button class="btn btn-outline-secondary btn-sm js-estado" data-id="${row.id}" data-estado="{{ \App\Models\SolicitudSocio::EN_REVISION }}"><i class="fas fa-eye"></i> Revisar</button>`
                            );
                            if (row.can_aprobar) btns.push(
                                `<button class="btn btn-success btn-sm js-estado" data-id="${row.id}" data-estado="{{ \App\Models\SolicitudSocio::APROBADO }}"><i class="fas fa-check"></i> Aprobar</button>`
                            );
                            if (row.can_rechazar) btns.push(
                                `<button class="btn btn-danger btn-sm js-estado" data-id="${row.id}" data-estado="{{ \App\Models\SolicitudSocio::RECHAZADO }}"><i class="fas fa-times"></i> Rechazar</button>`
                            );
                            if (row.can_agregar) btns.push(
                                `<button class="btn btn-warning btn-sm js-editar" data-id="${row.id}">
                                    <i class="fas fa-edit"></i> Editar
                                </button>`);
                            if (row.can_eliminar) btns.push(
                                `<button class="btn btn-outline-danger btn-sm js-eliminar" data-id="${row.id}"><i class="fas fa-trash"></i> Eliminar</button>`
                            );
                            return btns.length ? `<div class="btn-group">${btns.join(' ')}</div>` :
                                '<span class="text-muted">—</span>';
                        }
                    },
                ],
                createdRow: function(tr, data) {
                    $(tr).attr('data-id', data.id);
                },
                order: [
                    [0, 'desc']
                ],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
                },
                responsive: true,
            });

            // Exponer helper de recarga
            window.reloadSolicitudes = () => dt.ajax.reload(null, false);


            // Filtros: disparan recarga
            $('#btn_filtrar').on('click', function() {
                dt.ajax.reload();
            });
            $('#btn_limpiar').on('click', function() {
                $('#filtro_desde, #filtro_hasta').val('');
                $('#filtro_estado, #filtro_tipo_personeria').val('');
                dt.ajax.reload();
            });

            // (Opcional) recarga al cambiar selects
            $('#filtro_estado, #filtro_tipo_personeria', ).on('change', function() {
                dt.ajax.reload();
            });

            $('#filtro_camara').on('change', function() {
                dt.ajax.reload();
            });

            // Si tienes el select de filtro de cámaras:
            $(document).on('change', '#filtro_camara', function() {
                const txt = $(this).val() ?
                    $('#filtro_camara option:selected').text() :
                    'Todas las cámaras';
                $('#badgeCamara').html(`<i class="fas fa-building me-1"></i>${txt}`);
            });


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


            // SweetAlert sobre el modal (opcional)
            if (window.Swal) {
                $('<style>.swal2-container{z-index:2000!important}.modal{z-index:1050}.modal-backdrop{z-index:1040}</style>')
                    .appendTo(document.head);
            }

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
                        let $provinciaSelect = $('#provincia');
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
                        let $cantonSelect = $('#canton');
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
                        let $parroquiaSelect = $('#parroquia');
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

            // (HELPER) Función para preseleccionar ubicación (país, provincia, cantón, parroquia)
            async function preselectUbicacion(paisId, provinciaId, cantonId, parroquiaId) {
                const $pais = $('#pais');
                const $provincia = $('#provincia');
                const $canton = $('#canton');
                const $parroquia = $('#parroquia');

                // 1) Set país SIN disparar change (evita doble AJAX)
                $pais.val(paisId ?? -1);

                // 2) Limpiar dependientes
                $provincia.empty().append('<option value="-1">Seleccionar</option>');
                $canton.empty().append('<option value="-1">Seleccionar</option>');
                $parroquia.empty().append('<option value="-1">Seleccionar</option>');

                // 3) Cascada manual con tus funciones existentes (Opción A)
                if (paisId && paisId !== -1) {
                    await cargarProvincias(paisId);
                    $provincia.val(provinciaId ?? -1);

                    if (provinciaId && provinciaId !== -1) {
                        await cargarCantones(paisId, provinciaId);
                        $canton.val(cantonId ?? -1);

                        if (cantonId && cantonId !== -1) {
                            await cargarParroquias(paisId, provinciaId, cantonId);
                            $parroquia.val(parroquiaId ?? -1);
                        }
                    }
                }

                // 4) Refrescar UI si usas select2
                $pais.trigger('change.select2');
                $provincia.trigger('change.select2');
                $canton.trigger('change.select2');
                $parroquia.trigger('change.select2');
            }


            /*--------------------------------------------------
             *   MANEJO DEL ENVÍO DEL FORMULARIO PARA CREAR
                   Y EDITAR SOLICITUD DE SOCIO (AJAX)
             * --------------------------------------------------*/

            /* ============ Abrir modal en modo CREAR ============ */
            $(document).on('click', '#btn_new_socio', function() {
                limpiarFormulario();
                $('#btn_register_socio').removeClass('d-none');
                $('#btn_update_socio').addClass('d-none');
                $('#btn-more-info').addClass('d-none');
                mostrarNavTributarios(false);
                const $modal = $('#ModalSocio');
                const $form = $('#form-socio');
                $form.find('input[name="_method"]').remove();

                // Limpieza mínima (sin clearErrors/showErrors)
                $form.find('.is-invalid').removeClass('is-invalid');
                $form.find('.invalid-feedback').remove();
                // Si tienes contenedores específicos, los oculto si existen
                ['#error_identificacion', '#error_identificacion_sin_ruc', '#error_correo',
                    '#error_telefono'
                ]
                .forEach(sel => {
                    if ($(sel).length) $(sel).addClass('d-none').text('');
                });

                $form.trigger('reset');
                $form.attr('action', "{{ route('admin.solicitudes_socio.store') }}");
                $form.data('mode', 'create');

                $modal.find('.modal-title').text('Registrar Solicitud');
                $modal.modal('show');
            });

            /* ============ Abrir modal en modo EDITAR ============ */
            // Editar Solicitud (carga modal + logs para "Más info")
            $(document).on('click', '.js-editar', async function() {
                const id = getRowIdFromBtn($(this));
                if (!id) {
                    return Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo determinar la solicitud.'
                    });
                }

                const $modal = $('#ModalSocio');
                const $form = $('#form-socio');

                // Limpieza rápida
                $form.find('.is-invalid').removeClass('is-invalid');
                $form.find('.invalid-feedback').remove();
                $form.trigger('reset');

                // Loader breve (opcional)
                Swal.fire({
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading()
                });

                try {
                    const url = `{{ url('administrador/solicitudes-socios') }}/${id}`;
                    const res = await $.getJSON(url);
                    if (!res || !res.ok || !res.data) throw new Error('Respuesta inválida');

                    const d = res.data;

                    // === 1) Guardar ID de la solicitud y logs para "Más info" ===
                    if ($('#solicitud_id').length === 0) {
                        // por si aún no lo agregaste al modal
                        $modal.find('.modal-body').prepend('<input type="hidden" id="solicitud_id">');
                    }
                    $('#solicitud_id').val(d.id);

                    // ⬅️ CAMBIO CLAVE: guardar logs en el modal (no en variable global)
                    $modal.data('logs', res.camara_log || {});
                    // console.log('Logs guardados en modal:', $modal.data('logs')); // (opcional)

                    // === 2) Preselects dependientes de ubicación ===
                    await preselectUbicacion(d.id_pais, d.id_provincia, d.id_canton, d.id_parroquia);
                    console.log('Pais en edición:', d.id_pais, $('#pais option[value="' + d.id_pais +
                        '"]').length);

                    // === 3) Pintar campos del modal ===
                    $('#fecha_ingreso').val(d.fecha_ingreso || '');

                    $('#tipo_personeria').val(d.id_tipo_personeria ?? '-1').trigger('change');
                    aplicarTipoPersoneriaUI(d.id_tipo_personeria);

                    $('#tipo_identificacion').val(d.id_tipo_identificacion ?? '-1').trigger('change');

                    // Identificación (Natural sin RUC vs con RUC / Jurídica)
                    if (String(d.id_tipo_personeria) === '1') {
                        $('#identificacion_sin_ruc').val(d.identificacion || '');
                        $('#razon_social_nombre').val(d.nombre_persona || '');
                        $('#identificacion').val('');
                        $('#razon_social').val('');
                    } else {
                        $('#identificacion').val(d.identificacion || '');
                        $('#razon_social').val(d.razon_social || '');
                        $('#identificacion_sin_ruc').val('');
                        $('#razon_social_nombre').val('');
                    }

                    // Contacto
                    $('#correo').val(d.correo || '');
                    $('#telefono').val(d.telefono || '');

                    // Dirección
                    $('#calle').val(d.direccion || '');

                    // Representante legal
                    $('#cedula_representante').val(d.cedula_representante || '');
                    $('#nombre_representante').val(d.nombre_representante || '');
                    $('#apellido_representante').val(d.apellido_representante || '');

                    // Cámara (si usas un select de cámara)
                    preselectCamara(d.camara_id);

                    // === 4) Modo editar: acción + _method ===
                    $form.attr('action', `{{ url('administrador/solicitudes-socios') }}/${id}`);
                    if ($form.find('input[name="_method"]').length === 0) {
                        $form.append('<input type="hidden" name="_method" value="PUT">');
                    } else {
                        $form.find('input[name="_method"]').val('PUT');
                    }
                    $form.data('mode', 'edit');

                    // === 5) Título y mostrar modal ===
                    $modal.find('.modal-title').text('Editar Solicitud');
                    $modal.modal('show');

                } catch (e) {
                    console.error(e);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudieron cargar los datos de la solicitud.'
                    });
                } finally {
                    Swal.close();
                }
            });



            /* ============ Envío (STORE) por AJAX ============ */
            $(document).on('submit', '#form-socio', function(e) {
                e.preventDefault();

                const $form = $(this);
                const action = $form.attr('action') || "{{ route('admin.solicitudes_socio.store') }}";

                // Limpieza mínima visual previa
                $form.find('.is-invalid').removeClass('is-invalid');
                $form.find('.invalid-feedback').remove();
                ['#error_identificacion', '#error_identificacion_sin_ruc', '#error_correo',
                    '#error_telefono'
                ]
                .forEach(sel => {
                    if ($(sel).length) $(sel).addClass('d-none').text('');
                });

                // Validación final (ya la tienes en tu código)
                if (typeof validarRegistro === 'function' && !validarRegistro()) return;

                Swal.fire({
                    target: document.getElementById('ModalSocio'),
                    title: 'Guardando…',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: action,
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        data: $form.serialize()
                    })
                    .done(function(res) {
                        Swal.close();

                        if (res && res.ok) {
                            $('#ModalSocio').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: res.msg || 'Solicitud registrada.'
                            });

                            // Recargar DataTable
                            if (typeof window.reloadSolicitudes === 'function') {
                                window.reloadSolicitudes();
                            } else if ($.fn.DataTable.isDataTable('#dataTable')) {
                                $('#dataTable').DataTable().ajax.reload(null, false);
                            }
                        } else {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Atención',
                                text: (res && res.msg) ? res.msg :
                                    'No se recibió confirmación del servidor.'
                            });
                        }
                    })
                    .fail(function(xhr) {
                        Swal.close();

                        if (xhr.status === 422) {
                            const json = xhr.responseJSON || {};
                            const errs = json.errors || {};

                            // Pintar errores campo a campo (Bootstrap)
                            Object.keys(errs).forEach(function(name) {
                                const msg = Array.isArray(errs[name]) ? errs[name][0] : errs[
                                    name];
                                const $input = $form.find('[name="' + name + '"]');
                                if ($input.length) {
                                    $input.addClass('is-invalid');
                                    if ($input.next('.invalid-feedback').length === 0) {
                                        $input.after('<div class="invalid-feedback">' + msg +
                                            '</div>');
                                    } else {
                                        $input.next('.invalid-feedback').text(msg);
                                    }
                                }
                            });

                            // (Opcional) si existen contenedores específicos, también llenarlos
                            if (errs.identificacion && $('#error_identificacion').length) {
                                $('#error_identificacion').removeClass('d-none').text(errs
                                    .identificacion[0] || errs.identificacion);
                            }
                            if (errs.identificacion_sin_ruc && $('#error_identificacion_sin_ruc')
                                .length) {
                                $('#error_identificacion_sin_ruc').removeClass('d-none').text(errs
                                    .identificacion_sin_ruc[0] || errs.identificacion_sin_ruc);
                            }
                            if (errs.correo && $('#error_correo').length) {
                                $('#error_correo').removeClass('d-none').text(errs.correo[0] || errs
                                    .correo);
                            }
                            if (errs.telefono && $('#error_telefono').length) {
                                $('#error_telefono').removeClass('d-none').text(errs.telefono[0] || errs
                                    .telefono);
                            }
                        } else {
                            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr
                                .responseJSON.message : 'Error inesperado al guardar.';
                            Swal.fire({
                                icon: 'error',
                                title: 'Oops',
                                text: msg
                            });
                        }
                    });
            });


            /* --------------------------------------------------
             *   MANEJO DE ARCHIVOS DE LA SOLICITUD DE SOCIO
             * --------------------------------------------------*/

            const BASE = "{{ url('administrador/solicitudes-socios') }}";
            let CURRENT_ID = null;

            // Utilidad: tamaño legible
            function humanSize(bytes) {
                if (bytes == null) return '—';
                const u = ['B', 'KB', 'MB', 'GB', 'TB'];
                let i = 0,
                    n = +bytes;
                while (n >= 1024 && i < u.length - 1) {
                    n /= 1024;
                    i++;
                }
                return (n < 10 ? n.toFixed(2) : n.toFixed(1)) + ' ' + u[i];
            }

            // Render de lista de archivos
            function renderLista(lista, canEliminar) {
                if (!Array.isArray(lista) || !lista.length) {
                    return '<li class="list-group-item text-muted">Sin archivos.</li>';
                }
                return lista.map(f => `
                    <li class="list-group-item d-flex justify-content-between align-items-center" data-file-id="${f.id}">
                        <div class="me-2">
                            <div><strong>${f.nombre}</strong></div>
                            <small class="text-muted">${humanSize(f.size)} · ${f.mime || '—'} · ${f.created || ''}</small>
                        </div>
                        <div class="btn-group">
                            ${ f.url ? `<a href="${f.url}" target="_blank" class="btn btn-outline-primary btn-sm"><i class="fas fa-download"></i> Abrir</a>` : '' }
                            ${ canEliminar ? `<button type="button" class="btn btn-outline-danger btn-sm ma-del"><i class="fas fa-trash"></i> Eliminar</button>` : '' }
                        </div>
                    </li>`).join('');
            }

            // Abre modal y carga lista
            async function abrirArchivosModal(id) {
                CURRENT_ID = id;
                $('#ma-solicitud').text(`#${id}`);
                $('#ma-files').val('');
                $('#ma-lista').html('<li class="list-group-item text-muted">Cargando…</li>');

                try {
                    const res = await $.getJSON(`${BASE}/${id}/archivos`);
                    if (!res || !res.ok) throw new Error('Respuesta inválida');

                    // Render
                    $('#ma-lista').html(renderLista(res.data, res.can_eliminar));

                    // Mostrar/ocultar uploader según permisos y cupo
                    if (res.can_subir && res.remaining > 0) {
                        $('#formArchivos [type="submit"]').prop('disabled', false).show();
                        $('#ma-files').prop('disabled', false).closest('.mb-3').show();
                    } else {
                        $('#formArchivos [type="submit"]').prop('disabled', true).hide();
                        $('#ma-files').prop('disabled', true).closest('.mb-3').hide();
                    }

                    $('#modalArchivos').modal('show');
                } catch (e) {
                    console.error(e);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudieron cargar los archivos de la solicitud.'
                    });
                }
            }

            // Click en “Ver / Subir” desde la DataTable
            $(document).on('click', '.js-archivos', function() {
                let id = $(this).data('id');
                if (!id) {
                    let tr = $(this).closest('tr');
                    if (tr.hasClass('child')) tr = tr.prev();
                    id = dt.row(tr).data()?.id || $(tr).data('id');
                }
                if (!id) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo determinar la solicitud.'
                    });
                    return;
                }
                abrirArchivosModal(id);
            });

            // Subir (submit del form)
            $(document).on('submit', '#formArchivos', async function(e) {
                e.preventDefault();
                if (!CURRENT_ID) return;

                const input = document.getElementById('ma-files');
                const files = input?.files;
                if (!files || !files.length) {
                    return Swal.fire({
                        icon: 'warning',
                        title: 'Seleccione archivo(s) para subir.'
                    });
                }

                // Construye FormData mapeando a 'archivos[]' (lo que espera el backend)
                const fd = new FormData();
                for (let i = 0; i < files.length; i++) {
                    fd.append('archivos[]', files[i]);
                }

                Swal.fire({
                    target: document.getElementById('modalArchivos'),
                    title: 'Subiendo…',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                try {
                    const res = await $.ajax({
                        url: `${BASE}/${CURRENT_ID}/archivos`,
                        method: 'POST',
                        data: fd,
                        processData: false,
                        contentType: false,
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });

                    Swal.close();

                    if (res && res.ok) {
                        $('#ma-files').val('');
                        // Recargar lista
                        abrirArchivosModal(CURRENT_ID);
                        // Si quieres refrescar la tabla principal: if (window.reloadSolicitudes) reloadSolicitudes();
                    } else {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Atención',
                            text: (res && res.msg) ? res.msg : 'No se pudo subir el archivo.'
                        });
                    }
                } catch (xhr) {
                    Swal.close();
                    const json = xhr.responseJSON || {};
                    if (xhr.status === 422) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Validación',
                            text: json.msg ||
                                'Revise tipo/size del archivo. Máx. 10MB; formatos permitidos.'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: json.message || 'Error al subir.'
                        });
                    }
                }
            });

            // Eliminar archivo
            $(document).on('click', '#ma-lista .ma-del', async function() {
                const $li = $(this).closest('li[data-file-id]');
                const fileId = $li.data('file-id');

                const conf = await Swal.fire({
                    icon: 'warning',
                    title: '¿Eliminar archivo?',
                    text: 'Esta acción no se puede deshacer.',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                });
                if (!conf.isConfirmed) return;

                try {
                    const res = await $.ajax({
                        url: `${BASE}/${CURRENT_ID}/archivos/${fileId}`,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });

                    if (res && res.ok) {
                        // Quitar del DOM o recargar lista
                        $li.remove();
                        // Vuelve a cargar para refrescar permisos/cupo
                        abrirArchivosModal(CURRENT_ID);
                    } else {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Atención',
                            text: (res && res.msg) ? res.msg : 'No se pudo eliminar.'
                        });
                    }
                } catch (xhr) {
                    const json = xhr.responseJSON || {};
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: json.message || 'Error al eliminar.'
                    });
                }
            });


            /*--------------------------------------------------
             *   MANEJO DEL ESTADO DE LAS SOLICITUDES DE SOCIO
             * --------------------------------------------------*/


            // Constantes del modelo (renderizadas por Blade)
            const ESTADO = {
                EN_REVISION: {{ \App\Models\SolicitudSocio::EN_REVISION }},
                APROBADO: {{ \App\Models\SolicitudSocio::APROBADO }},
                RECHAZADO: {{ \App\Models\SolicitudSocio::RECHAZADO }},
            };

            // Recupera el id de la solicitud, robusto para filas child de DataTables
            function getSolicitudIdFromButton($btn) {
                let id = $btn.data('id');
                if (id) return id;

                const dt = $('#dataTable').DataTable();
                let tr = $btn.closest('tr');
                if (tr.hasClass('child')) tr = tr.prev(); // subir a la fila padre
                const data = dt.row(tr).data();
                return (data && data.id) ? data.id : $(tr).data('id');
            }

            // Confirma acción y arma payload según el estado destino
            async function confirmarYConstruirPayload(estado) {
                // Aprobar
                if (estado === ESTADO.APROBADO) {
                    const conf = await Swal.fire({
                        icon: 'question',
                        title: '¿Aprobar solicitud?',
                        text: 'El estado pasará a APROBADO.',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, aprobar',
                        cancelButtonText: 'Cancelar'
                    });
                    if (!conf.isConfirmed) return {
                        ok: false
                    };
                    return {
                        ok: true,
                        payload: {
                            estado
                        }
                    };
                }

                // Rechazar (con motivo opcional)
                if (estado === ESTADO.RECHAZADO) {
                    const {
                        value: motivo,
                        isConfirmed
                    } = await Swal.fire({
                        icon: 'warning',
                        title: 'Rechazar solicitud',
                        input: 'textarea',
                        inputPlaceholder: 'Motivo del rechazo (opcional)',
                        showCancelButton: true,
                        confirmButtonText: 'Rechazar',
                        cancelButtonText: 'Cancelar'
                    });
                    if (!isConfirmed) return {
                        ok: false
                    };
                    const payload = {
                        estado
                    };
                    if (motivo) payload.motivo = motivo; // ⬅️ tu backend espera "motivo"
                    return {
                        ok: true,
                        payload
                    };
                }

                // En revisión
                const conf = await Swal.fire({
                    icon: 'question',
                    title: '¿Marcar como EN REVISIÓN?',
                    showCancelButton: true,
                    confirmButtonText: 'Sí',
                    cancelButtonText: 'Cancelar'
                });
                if (!conf.isConfirmed) return {
                    ok: false
                };
                return {
                    ok: true,
                    payload: {
                        estado
                    }
                };
            }

            // Handler principal
            $(document).on('click', '.js-estado', async function() {
                const $btn = $(this);
                const estado = parseInt($btn.data('estado'), 10);

                // Id robusto
                const id = getSolicitudIdFromButton($btn);
                if (!id || Number.isNaN(estado)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo determinar la solicitud.'
                    });
                    return;
                }

                // Confirmar y armar payload
                const res = await confirmarYConstruirPayload(estado);
                if (!res.ok) return;
                const payload = res.payload;

                // PATCH al backend
                try {
                    const resp = await $.ajax({
                        url: `{{ url('administrador/solicitudes-socios') }}/${id}/estado`,
                        method: 'PATCH',
                        data: payload,
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });

                    if (resp && resp.ok) {
                        Swal.fire({
                            icon: 'success',
                            title: resp.msg || 'Estado actualizado.'
                        });
                        if (typeof window.reloadSolicitudes === 'function') {
                            window.reloadSolicitudes();
                        } else {
                            $('#dataTable').DataTable().ajax.reload(null, false);
                        }
                    } else {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Atención',
                            text: resp?.msg || 'No se pudo actualizar.'
                        });
                    }
                } catch (xhr) {
                    const json = xhr.responseJSON || {};
                    if (xhr.status === 403) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Permisos insuficientes',
                            text: 'No tiene permiso para esta acción.'
                        });
                    } else if (xhr.status === 422) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Transición no permitida',
                            text: json.message || 'Verifique el estado actual.'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: json.message || 'No se pudo cambiar el estado.'
                        });
                    }
                }
            });


            /* ============ Botón "Más info" ============ */
            $(document).on('click', '#btn-more-info', function() {
                const $modal = $('#ModalSocio');
                const data = $modal.data(
                'logs'); // <- seteado en .js-editar con $modal.data('logs', res.camara_log)

                if (!data) {
                    return Swal.fire({
                        icon: 'info',
                        title: 'Información adicional',
                        text: 'No hay información adicional para mostrar.',
                        showConfirmButton: true,
                        allowOutsideClick: false
                    });
                }

                // Utilidades de fecha
                const parseServerDateAsUTC = (value) => {
                    if (!value) return null;
                    if (value instanceof Date) return value;

                    let s = String(value).trim();
                    if (!s.includes('T')) s = s.replace(' ',
                    'T'); // "YYYY-MM-DD HH:mm:ss" -> "YYYY-MM-DDTHH:mm:ss"

                    // ¿Trae zona horaria explícita? (Z o ±HH:MM)
                    const hasTZ = /[zZ]$|([+\-]\d{2}:?\d{2})$/.test(s);
                    if (!hasTZ) s += 'Z'; // si no trae, asumimos UTC

                    const d = new Date(s);
                    return isNaN(d.getTime()) ? null : d;
                };

                const formatDateTimeEC = (value) => {
                    const d = parseServerDateAsUTC(value);
                    if (!d) return 'No hay modificaciones';
                    return d.toLocaleString('es-EC', {
                        timeZone: 'America/Guayaquil',
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    });
                };

                // Normaliza estructura esperada { insert: {...} | [...], update: [...] }
                let insert = data.insert ?? null;
                let updates = Array.isArray(data.update) ? data.update : [];

                if (Array.isArray(insert)) insert = insert[0] ?? null;

                const lastItem = updates.length ?
                    updates[updates.length - 1] :
                    {
                        created_at: null,
                        user: {
                            name: 'N/A'
                        }
                    };

                const createdUser = insert?.user?.name ?? 'N/A';
                const updatedUser = lastItem?.user?.name ?? 'N/A';
                const createdAtStr = insert ? formatDateTimeEC(insert.created_at) : 'No hay modificaciones';
                const updatedAtStr = formatDateTimeEC(lastItem.created_at);

                // Si no hay insert y tampoco updates, mensaje simple
                if (!insert && updates.length === 0) {
                    return Swal.fire({
                        icon: 'info',
                        title: 'Información adicional',
                        text: 'No hay información adicional para mostrar.',
                        showConfirmButton: true,
                        allowOutsideClick: false
                    });
                }

                // SweetAlert2 (sin target para que quede por encima del modal)
                Swal.fire({
                    title: 'Información adicional',
                    html: `
      <div class="container">
        <div class="row">
          <div class="col-12">
            <h5><strong>Creación</strong></h5>
            <p><strong>Usuario:</strong> ${createdUser}</p>
            <p><strong>Fecha de creación:</strong> ${createdAtStr}</p>
          </div>
        </div>
        <div class="row mt-2">
          <div class="col-12">
            <h5><strong>Última modificación</strong></h5>
            <p><strong>Usuario:</strong> ${updatedUser}</p>
            <p><strong>Fecha de modificación:</strong> ${updatedAtStr}</p>
          </div>
        </div>
      </div>
    `,
                    showCloseButton: true,
                    showConfirmButton: true,
                    allowOutsideClick: false,
                    customClass: {
                        popup: 'swal2-over-modal'
                    },
                    didOpen: () => {
                        $('.swal2-container').css('z-index', 20000);
                    }
                });
            });



            /**
             * Functions
             */

            function validarRegistro() {
                const $modal = $('#ModalSocio');

                // Helpers
                const val = (sel) => ($(sel).val() || '').toString().trim();
                const isEmail = (s) => /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(s);
                const isPhone = (s) => /^\+?\d{7,14}$/.test(s); // E.164 básico (7–14 dígitos)
                const isCed10 = (s) => /^\d{10}$/.test(s);
                const isRuc13 = (s) => /^\d{13}$/.test(s);

                // SweetAlert helper (apunta al modal)
                const alertModal = (msg, tabId, focusSel) => {
                    Swal.fire({
                        target: $modal.get(0),
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar'
                    });
                    if (tabId) $('.nav-tabs a[href="#' + tabId + '"]').tab('show');
                    if (focusSel) $(focusSel).focus();
                    return false;
                };

                // ====== Lectura de campos ======
                const fecha_ingreso = val('#fecha_ingreso'); // dd/mm/yyyy (datepicker)
                const tipo_personeria = val('#tipo_personeria'); // 1: Natural, 2: Jurídica, 3: Jurídica+Rep.
                const tipo_identificacion = val('#tipo_identificacion'); // puede venir -1 / vacío
                const identificacion = val('#identificacion'); // para 2/3 (RUC)
                const identificacion_sin_ruc = val('#identificacion_sin_ruc'); // para 1 (cédula)

                const razon_social = val('#razon_social'); // 2/3
                const nombre_persona = val('#razon_social_nombre'); // 1

                const correo = val('#correo'); // requerido SIEMPRE
                const telefono = val('#telefono'); // requerido SIEMPRE

                const pais = val('#pais');
                const provincia = val('#provincia');
                const canton = val('#canton');
                const parroquia = val('#parroquia');
                const calle = val('#calle');

                // Representante (solo para 3)
                const cedula_rep = val('#cedula_representante');
                const nombre_rep = val('#nombre_representante');
                const apellido_rep = val('#apellido_representante');

                // ====== Validaciones ======
                if (!fecha_ingreso) {
                    return alertModal('Por favor, ingrese la fecha de ingreso.', 'datos_generales',
                        '#fecha_ingreso');
                }

                if (!tipo_personeria || tipo_personeria === '-1') {
                    return alertModal('Por favor, seleccione el tipo de personería.', 'datos_generales',
                        '#tipo_personeria');
                }

                // Natural (1)
                if (tipo_personeria === '1') {
                    if ($('#tipo_identificacion').length && (tipo_identificacion === '-1' || !
                            tipo_identificacion)) {
                        return alertModal('Por favor, seleccione el tipo de identificación.', 'datos_generales',
                            '#tipo_identificacion');
                    }
                    if (!identificacion_sin_ruc) {
                        return alertModal('Por favor, ingrese la identificación.', 'datos_generales',
                            '#identificacion_sin_ruc');
                    }
                    if (!isCed10(identificacion_sin_ruc)) {
                        return alertModal('La identificación debe tener 10 dígitos.', 'datos_generales',
                            '#identificacion_sin_ruc');
                    }
                    if (!nombre_persona) {
                        return alertModal('Por favor, ingrese el nombre del socio.', 'datos_generales',
                            '#razon_social_nombre');
                    }
                }

                // Jurídica (2) o Jurídica con representante (3)
                if (tipo_personeria === '2' || tipo_personeria === '3') {
                    if (!identificacion) {
                        return alertModal('Por favor, ingrese el RUC.', 'datos_generales', '#identificacion');
                    }
                    if (!isRuc13(identificacion)) {
                        return alertModal('El RUC debe tener 13 dígitos.', 'datos_generales', '#identificacion');
                    }
                    if (!razon_social) {
                        return alertModal('Por favor, ingrese la razón social.', 'datos_generales',
                            '#razon_social');
                    }
                }

                // Representante obligatorio para tipo 3
                if (tipo_personeria === '3') {
                    if (!nombre_rep) return alertModal('Por favor, ingrese el nombre del representante legal.',
                        'datos_tributarios', '#nombre_representante');
                    if (!apellido_rep) return alertModal('Por favor, ingrese el apellido del representante legal.',
                        'datos_tributarios', '#apellido_representante');
                    if (!isCed10(cedula_rep)) {
                        return alertModal('La cédula del representante legal debe tener 10 dígitos.',
                            'datos_tributarios', '#cedula_representante');
                    }
                }

                // Correo y teléfono: SIEMPRE requeridos
                if (!isEmail(correo)) {
                    return alertModal('El correo no tiene el formato adecuado o se encuentra vacío.',
                        'datos_generales', '#correo');
                }
                if (!isPhone(telefono)) {
                    return alertModal('El teléfono no tiene el formato adecuado o se encuentra vacío.',
                        'datos_generales', '#telefono');
                }

                // Ubicación requerida para 2/3 (ajusta si la quieres para todos)
                const requiereUbicacion = (tipo_personeria === '2' || tipo_personeria === '3' || tipo_personeria ===
                    '1');
                if (requiereUbicacion) {
                    if (!pais || pais === '-1') return alertModal('Por favor, seleccione el país.',
                        'datos_generales', '#pais');
                    if (!provincia || provincia === '-1') return alertModal('Por favor, seleccione la provincia.',
                        'datos_generales', '#provincia');
                    if (!canton || canton === '-1') return alertModal('Por favor, seleccione el cantón.',
                        'datos_generales', '#canton');
                    if (!parroquia || parroquia === '-1') return alertModal('Por favor, seleccione la parroquia.',
                        'datos_generales', '#parroquia');
                    if (!calle) return alertModal('Por favor, ingrese la dirección.', 'datos_generales', '#calle');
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

            function getRowIdFromBtn($btn) {
                let id = $btn.data('id');
                if (id) return id;
                const dt = $('#dataTable').DataTable();
                let tr = $btn.closest('tr');
                if (tr.hasClass('child')) tr = tr.prev();
                return dt.row(tr).data()?.id || $(tr).data('id');
            }

            // Opcional: pequeñas reglas de UI según tipo de personería
            function aplicarTipoPersoneriaUI(tipo) {
                // 1=Natural, 2=Jurídica, 3=Jurídica+Rep
                if (tipo === '1' || tipo === 1) {
                    $('#sin_razon_social').show();
                    $('#con_razon_social').hide();
                    $('#id_sin_ruc').show();
                    $('#id_con_ruc').hide();
                    $('#juridico').addClass('d-none');
                } else {
                    $('#sin_razon_social').hide();
                    $('#con_razon_social').show();
                    $('#id_sin_ruc').hide();
                    $('#id_con_ruc').show();
                    if (String(tipo) === '3') $('#juridico').removeClass('d-none');
                    else $('#juridico').addClass('d-none');
                }
            }

            function preselectCamara(camaraId) {
                const $sel = $('#camara_id');
                if (!$sel.length) return; // el usuario no tiene “Ver Todas”

                const v = (camaraId != null && camaraId !== '') ? String(camaraId) : '';
                // Solo setea si existe el option (evita que .val() falle silenciosamente)
                if ($sel.find(`option[value="${v}"]`).length) {
                    $sel.val(v);
                } else {
                    // Debug útil si algo no cuadra
                    console.warn('camara_id no encontrado en opciones:', camaraId);
                }
            }

            /**
             * Call to functions
             */
            //setupDatePicker();

            // ===== Patrones centralizados =====
            const RE = {
                email: /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/,
                phone: /^\+?\d{7,14}$/, // E.164 básico
                ced10: /^\d{10}$/,
                ruc13: /^\d{13}$/,
            };

            // ===== Fecha dd/mm/yyyy =====
            function esFechaValida(fecha) {
                const m = /^(0[1-9]|[12][0-9]|3[01])\/(0[1-9]|1[0-2])\/\d{4}$/.exec(fecha || '');
                if (!m) return false;
                const [, dd, mm, yyyy] = m;
                const d = parseInt(dd, 10),
                    m0 = parseInt(mm, 10) - 1,
                    y = parseInt(yyyy, 10);
                const f = new Date(y, m0, d);
                return f.getFullYear() === y && f.getMonth() === m0 && f.getDate() === d;
            }

            // SweetAlert sobre el modal
            function swalInModal(msg) {
                Swal.fire({
                    target: document.getElementById('ModalSocio'),
                    icon: 'error',
                    title: 'Error',
                    text: msg,
                    showConfirmButton: true,
                    allowOutsideClick: false,
                    confirmButtonText: 'Aceptar',
                });
            }

            // Valida un input fecha al perder foco
            function validarFechaOnBlur(idCampoFecha) {
                const $el = $('#' + idCampoFecha);
                if (!$el.length) return;
                $el.on('blur', function() {
                    const v = ($(this).val() || '').trim();
                    if (v && !esFechaValida(v)) {
                        swalInModal('Por favor, ingrese una fecha válida en formato dd/mm/yyyy.');
                        $(this).val('');
                        setTimeout(() => $(this).focus(), 0);
                    }
                });
            }

            // Valida email mientras escribe y muestra/oculta un span de error
            function validarCorreo(idInput, idError) {
                const $in = $('#' + idInput),
                    $err = $('#' + idError);
                if (!$in.length) return;
                $in.on('input', function() {
                    const ok = RE.email.test(($in.val() || '').trim());
                    if ($err.length) $err.toggle(!ok).text(ok ? '' : 'Correo inválido.');
                });
            }

            // Valida cédula 10 dígitos (para natural y representante)
            function validarCedula(idInput, idError) {
                const $in = $('#' + idInput),
                    $err = $('#' + idError);
                if (!$in.length) return;
                $in.on('input', function() {
                    const ok = RE.ced10.test(($in.val() || '').trim());
                    if ($err.length) $err.toggle(!ok).text(ok ? '' : 'La cédula debe tener 10 dígitos.');
                });
            }

            // Valida teléfono E.164 básico
            function validarTelefono(idInput, idError) {
                const $in = $('#' + idInput),
                    $err = $('#' + idError);
                if (!$in.length) return;
                $in.on('input', function() {
                    const ok = RE.phone.test(($in.val() || '').trim());
                    if ($err.length) $err.toggle(!ok).text(ok ? '' :
                        'Teléfono inválido. Use 7–14 dígitos, opcional +');
                });
            }

            // Forzar MAYÚSCULAS en campos de texto (no correos)
            function onInputUppercase(idCampo) {
                const $in = $('#' + idCampo);
                if (!$in.length) return;
                $in.on('input', function() {
                    const t = $in.val();
                    // Evita upper en emails o números puros
                    if (/@/.test(t)) return;
                    $in.val(t.toUpperCase());
                });
            }

            /* ===================== INIT (llamadas) ===================== */
            // Datepicker (si lo usas)
            if (typeof setupDatePicker === 'function') setupDatePicker();

            // Solo las fechas que realmente existen hoy:
            validarFechaOnBlur('fecha_ingreso'); // dd/mm/yyyy en el modal

            // Uppercase en textos que conviene
            onInputUppercase('razon_social');
            onInputUppercase('razon_social_nombre');
            onInputUppercase('nombre_representante');
            onInputUppercase('apellido_representante');
            onInputUppercase('calle');

            // Validaciones en vivo (muestran/ocultan tus spans de error si existen)
            validarCorreo('correo', 'error_correo');
            validarTelefono('telefono', 'error_telefono');

            // Cedulas (si el campo existe en el DOM)
            validarCedula('identificacion_sin_ruc', 'error_identificacion_sin_ruc'); // Natural
            validarCedula('cedula_representante', 'error_cedula_representante'); // Tipo 3
        });
    </script>
@endsection
