@extends('layouts.app')


@section('pagename')
    Maestro de Entidades
@endsection

@section('content')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .rowborder {
            margin: 20px;
            /* Establece el margen deseado */
            padding: 10px;
            /* Añade un relleno interno para separar el contenido del margen */
            border: 2px solid #ccc;
            /* Añade un borde para crear el efecto rectangular */
            border-radius: 10px;
            /* Agrega bordes circulares en las esquinas */
            box-sizing: border-box;
            /* Incluye el borde y el relleno en el tamaño total del elemento */
        }

        /* Contenedor de elementos seleccionados */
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

        /* Estilo para deshabilitar botones */
        .no-pointer {
            pointer-events: none;
            cursor: not-allowed;
            background-color: #eee !important;
        }
    </style>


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
                <section class="card" id="w3">
                    <header class="card-header">
                        <h2 class="card-title">Gestión de Entidades</h2>
                    </header>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-12">
                                        @can('Obligaciones Legales - Entidades - Crear')
                                            <button class="btn btn-primary mb-3" data-toggle="modal"
                                                data-target="#ModalEntidad">Agregar Nuevo Registro</button>
                                        @endcan
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col">
                                <section class="card">
                                    <header class="card-header">
                                        <h2 class="card-title">Listado de Entidades creadas</h2>
                                    </header>
                                    <div class="card-body overflow-x-auto max-w-full">
                                        <table class="table table-bordered table-striped mb-0" id="dataTable"
                                            data-url-rows="{{ route('admin.entidades.rows') }}"
                                            data-url-detalle-base="{{ route('admin.entidades.detalle', ['id' => '__ID__']) }}"
                                            data-url-eliminar-base="{{ route('admin.entidades.eliminar', ['id' => '__ID__']) }}"
                                            data-url-registrar="{{ route('admin.entidades.registrar') }}"
                                            data-url-modificar="{{ route('admin.entidades.modificar') }}">
                                            <thead>
                                                <tr>
                                                    <th>Fecha de Ingreso</th>
                                                    <th>Nombre</th>
                                                    <th>Tipo</th>
                                                    <th>Dirección</th>
                                                    <th>Representante Legal</th>
                                                    <th>Acciones</th>
                                                </tr>
                                            </thead>
                                        </table>
                                    </div>
                                </section>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="container">
        <form enctype="multipart/form-data" class="modal fade" id="ModalEntidad" tabindex="-1"
            aria-labelledby="ModalEntidadLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalEntidadLabel"><b>Agregar una nueva Entidad</b></h5>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <div class="row">
                                <div class="col-md-2">
                                    Nombre
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="entidad" id="entidad"
                                        placeholder="Entidad">
                                </div>
                                <div class="col-md-2">
                                    Ruc
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="ruc" id="ruc"
                                        placeholder="Ruc" maxlength="13" pattern="\d{13}" inputmode="numeric">
                                    <div id="error-ruc" style="color: red; display: none;">El RUC debe tener 13 dígitos.
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Clase
                                </div>
                                <div class="col-md-4">
                                    <select id="tipo_entidad" name="tipo_entidad" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($tipo_entidad as $id => $nombre)
                                            <option value={{ $id }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    Alcance
                                </div>
                                <div class="col-md-4">
                                    <select id="alcance" name="alcance" class="form-control populate">
                                        <option value=-1>Seleccionar</option>
                                        <option value="1">GENERAL</option>
                                        <option value="2">LOCAL</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Dirección
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="direccion" id="direccion"
                                        placeholder="Dirección">
                                </div>
                                <div class="col-md-2">
                                    Teléfono
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono" id="telefono"
                                        placeholder="Teléfono">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Representante Legal
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="representante" id="representante"
                                        placeholder="Representante Legal">
                                </div>
                                <div class="col-md-2">
                                    Teléfono Representante Legal
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono_representante"
                                        id="telefono_representante" placeholder="Teléfono Representante Legal">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    País
                                </div>
                                <div class="col-md-4">
                                    <select id="pais" name="pais" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($paises as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 57 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    Provincia
                                </div>
                                <div class="col-md-4">
                                    <select id="provincia" name="provincia" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($provincias as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Cantón
                                </div>
                                <div class="col-md-4">
                                    <select id="canton" name="canton" class="form-control populate">
                                        <option value="" selected>Seleccionar</option>
                                        @foreach ($cantones as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    &nbsp;
                                </div>
                                <small id="geoHelp" class="text-muted d-none"></small>
                                <div class="col-md-4">
                                    &nbsp;
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-register-entidad">Guardar</button>
                    </div>
                </div>
            </div>
        </form>


        <form enctype="multipart/form-data" class="modal fade" id="ModalModificarEntidad" tabindex="-1"
            aria-labelledby="ModalModificarEntidadLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header ">
                        <h5 class="modal-title" id="ModalModificarEntidadLabel"><b>Modificar Entidad</b></h5>
                        <button type="button" class="btn btn-warning" id="btn-more-info">
                            <i class="fas fa-info"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <div class="row">
                                <div class="col-md-2">
                                    Nombre
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="entidad_mod" id="entidad_mod"
                                        placeholder="Entidad">
                                    <input type="hidden" id="entidad_id" name="entidad_id">
                                </div>
                                <div class="col-md-2">
                                    Ruc
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="ruc_mod" id="ruc_mod"
                                        placeholder="Ruc" maxlength="13" pattern="\d{13}" inputmode="numeric">
                                    <div id="error-ruc-mod" style="color: red; display: none;">El RUC debe tener 13
                                        dígitos.</div>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Clase
                                </div>
                                <div class="col-md-4">
                                    <select id="tipo_entidad_mod" name="tipo_entidad_mod" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($tipo_entidad as $id => $nombre)
                                            <option value={{ $id }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    Alcance
                                </div>
                                <div class="col-md-4">
                                    <select id="alcance_mod" name="alcance_mod" class="form-control populate">
                                        <option value=-1>Seleccionar</option>
                                        <option value="1">GENERAL</option>
                                        <option value="2">LOCAL</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Dirección
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="direccion_mod" id="direccion_mod"
                                        placeholder="Dirección">
                                </div>
                                <div class="col-md-2">
                                    Teléfono
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono_mod" id="telefono_mod"
                                        placeholder="Teléfono">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Representante Legal
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="representante_mod"
                                        id="representante_mod" placeholder="Representante Legal">
                                </div>
                                <div class="col-md-2">
                                    Teléfono Representante Legal
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono_representante_mod"
                                        id="telefono_representante_mod" placeholder="Teléfono Representante Legal">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    País
                                </div>
                                <div class="col-md-4">
                                    <select id="pais_mod" name="pais_mod" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($paises as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 57 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    Provincia
                                </div>
                                <div class="col-md-4">
                                    <select id="provincia_mod" name="provincia_mod" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($provincias as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Cantón
                                </div>
                                <div class="col-md-4">
                                    <select id="canton_mod" name="canton_mod" class="form-control populate">
                                        <option value="" selected>Seleccionar</option>
                                        @foreach ($cantones as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    &nbsp;
                                </div>
                                <small id="geoHelp_mod" class="text-muted d-none"></small>
                                <div class="col-md-4">
                                    &nbsp;
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" id="btn-close"
                            data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-modificar-entidad">Guardar
                            Cambios</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div id="carga"
        style="display: none; text-align: center; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 9999;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
            <img src="{{ asset('storage/loading/loading_256.gif') }}" alt="Cargando..."
                style="width: 50px; height: 50px;">
            <p style="color: white;">Procesando petición, por favor espera...</p>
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
            let entidad_selected = null;

            const DEFAULT_PAIS = '57';
            const CSRF = $('meta[name="csrf-token"]').attr('content');

            // Rutas desde data-atributos de la tabla
            const $DT = $('#dataTable');
            const URL_ROWS = $DT.data('url-rows');
            const URL_DETALLE_BASE = $DT.data('url-detalle-base'); // .../detalle/__ID__
            const URL_ELIMINAR_BASE = $DT.data('url-eliminar-base'); // .../eliminar/__ID__
            const URL_REGISTRAR = $DT.data('url-registrar');
            const URL_MODIFICAR = $DT.data('url-modificar');

            // Checks de similitud (las exponemos directo con Blade)
            const URL_CHECK = "{{ route('admin.entidades.check') }}";
            const URL_CHECK_MOD = "{{ route('admin.entidades.check.mod') }}";

            const urlWithId = (base, id) => String(base).replace('__ID__', id);

            /* ========== Select2 en ambos modales ========== */
            function initSelect2() {
                // Crear
                $('#tipo_entidad').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalEntidad')
                });
                $('#alcance').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalEntidad')
                });
                $('#pais').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalEntidad')
                });
                $('#provincia').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalEntidad')
                });
                $('#canton').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalEntidad')
                });

                // Modificar
                $('#tipo_entidad_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarEntidad')
                });
                $('#alcance_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarEntidad')
                });
                $('#pais_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarEntidad')
                });
                $('#provincia_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarEntidad')
                });
                $('#canton_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarEntidad')
                });
            }
            initSelect2();

            /* ========== Helpers UX (activar/desactivar geográficos) ========== */
            function disableGeoCreate(disable, msg) {
                const $geo = $('#pais, #provincia, #canton');
                $geo.prop('disabled', disable).toggleClass('no-pointer', disable).trigger('change.select2');
                $('#geoHelp').toggleClass('d-none', !disable).text(disable ? (msg ||
                    'Estos campos no aplican para alcance general.') : '');
                if (disable) {
                    $('#pais, #provincia, #canton').val('').trigger('change');
                }
            }

            function disableGeoMod(disable, msg) {
                const $geo = $('#pais_mod, #provincia_mod, #canton_mod');
                $geo.prop('disabled', disable).toggleClass('no-pointer', disable).trigger('change.select2');
                $('#geoHelp_mod').toggleClass('d-none', !disable).text(disable ? (msg ||
                    'Estos campos no aplican para alcance general.') : '');
                if (disable) {
                    $('#pais_mod, #provincia_mod, #canton_mod').val('').trigger('change');
                }
            }

            Swal.fire({
                title: 'Cargando',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            const table = $DT.DataTable({
                destroy: true,
                processing: true,
                serverSide: true,
                ajax: {
                    url: URL_ROWS,
                    type: "GET",
                    data: function(d) {
                        d.start = d.start || 0;
                        d.length = d.length || 10;
                        // No hay filtros por cámara aquí; dejamos limpio
                    },
                    error: function(error) {
                        console.error("Error al cargar los datos: ", error);
                    },
                    complete: function() {
                        Swal.close();
                    },
                },
                pageLength: 10,
                columns: [{
                        data: 'fecha_ingreso',
                        width: '15%'
                    },
                    {
                        data: 'entidad',
                        width: '25%'
                    },
                    {
                        data: 'tipo_entidad',
                        width: '10%'
                    },
                    {
                        data: 'direccion',
                        width: '20%'
                    },
                    {
                        data: 'representante',
                        width: '20%'
                    },
                    {
                        data: 'btn',
                        width: '10%'
                    }
                ],
                order: [
                    [0, "asc"]
                ],
                createdRow: function(row) {
                    $(row).find(".truncate, .truncate2").each(function() {
                        $(this).attr("title", $(this).text());
                    });
                }
            });

            /* ========================
               Helpers de UI/validación
               ======================== */
            const toUpperLive = (sel) => $(sel).on('input', function() {
                $(this).val($(this).val().toUpperCase());
            });

            toUpperLive('#entidad');
            toUpperLive('#direccion');
            toUpperLive('#representante');
            toUpperLive('#entidad_mod');
            toUpperLive('#direccion_mod');
            toUpperLive('#representante_mod');

            const numericPhone = (sel) => $(sel).on('input', function() {
                let v = $(this).val().replace(/[^0-9]/g, '');
                if (v.length > 11) v = v.slice(0, 11);
                $(this).val(v);
            });

            numericPhone('#telefono');
            numericPhone('#telefono_representante');
            numericPhone('#telefono_mod');
            numericPhone('#telefono_representante_mod');

            // Alcance: habilita/inhabilita País/Provincia/Cantón
            $('#alcance').on('change', function() {
                const v = $(this).val(); // "", "1"(GENERAL), "2"(LOCAL)
                if (v === '1') {
                    disableGeoCreate(true, 'Para alcance GENERAL no se requiere País/Provincia/Cantón.');
                } else if (v === '2') {
                    disableGeoCreate(false, '');
                    // país por defecto para cargar provincias
                    $('#pais').val(DEFAULT_PAIS).trigger('change');
                } else {
                    disableGeoCreate(true);
                }
            });

            $('#alcance_mod').on('change', function() {
                const v = $(this).val();
                if (v === '1') {
                    disableGeoMod(true, 'Para alcance GENERAL no se requiere País/Provincia/Cantón.');
                } else if (v === '2') {
                    disableGeoMod(false, '');
                    if (!$('#pais_mod').val()) {
                        $('#pais_mod').val(DEFAULT_PAIS).trigger('change');
                    }
                } else {
                    disableGeoMod(true);
                }
            });

            // Validación simple de RUC (cliente)
            $("#ruc").on("input", function() {
                const ok = /^\d{13}$/.test($(this).val());
                $("#error-ruc").toggle(!ok);
            });
            $("#ruc_mod").on("input", function() {
                const ok = /^\d{13}$/.test($(this).val());
                $("#error-ruc-mod").toggle(!ok);
            });

            /* ========================
               Abrir modal crear
               ======================== */

            // Estado inicial al abrir "Crear"
            $('#ModalEntidad').on('show.bs.modal', function() {
                $('#alcance').val('').trigger('change'); // sin selección
                disableGeoCreate(true); // bloquea País/Prov/Cantón + help
            });

            // Cerrar modal editar
            $('#btn-close').on('click', function() {
                $('#ModalModificarEntidad').modal('hide');
            });

            /* ========================
               Registrar Entidad
               ======================== */
            $("#btn-register-entidad").click(function() {
                // Validaciones rápidas
                if (!$('#entidad').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el nombre de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#entidad').focus();
                    return;
                }
                if (!/^\d{13}$/.test($('#ruc').val())) {
                    $("#error-ruc").show();
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'El RUC debe tener 13 dígitos',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#ruc').focus();
                    return;
                }
                if (!$('#tipo_entidad').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar la Clase de Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#tipo_entidad').focus();
                    return;
                }
                if (!$('#alcance').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar un alcance para la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#alcance').focus();
                    return;
                }
                if (!$('#direccion').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar la Dirección de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#direccion').focus();
                    return;
                }
                if (!$('#telefono').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el Teléfono de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#telefono').focus();
                    return;
                }
                if ($('#alcance').val() === '2') {
                    if (!$('#pais').val() || !$('#provincia').val() || !$('#canton').val()) {
                        Swal.fire({
                            target: document.getElementById('ModalEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Si seleccionó alcance LOCAL, debe seleccionar País, Provincia y Cantón',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        return;
                    }
                }

                // Check similitud
                $.ajax({
                    url: URL_CHECK,
                    type: "POST",
                    data: {
                        entidad: $('#entidad').val(),
                        ruc: $('#ruc').val(),
                        _token: CSRF
                    },
                    success: async function(resp) {
                        if (resp.similar && resp.similar.length > 0) {
                            const similarMessage =
                                `Se encontraron registros similares:\n- ${resp.similar.join('\n- ')}\n\n¿Registrar de todas formas?`;
                            const {
                                isConfirmed
                            } = await Swal.fire({
                                target: document.getElementById('ModalEntidad'),
                                title: 'Registros similares encontrados',
                                text: similarMessage,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Registrar de todas formas',
                                cancelButtonText: 'Cancelar',
                                allowOutsideClick: false,
                            });
                            if (!isConfirmed) return;
                        }
                        registrarEntidad();
                    },
                    error: function() {
                        Swal.fire({
                            target: document.getElementById('ModalEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al verificar registros similares. Intente nuevamente.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                });
            });

            function registrarEntidad() {
                const formData = new FormData(document.getElementById("ModalEntidad"));

                Swal.fire({
                    target: document.getElementById('ModalEntidad'),
                    title: 'Enviando datos para registro',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: URL_REGISTRAR,
                    type: "POST",
                    data: formData,
                    dataType: "json",
                    cache: false,
                    contentType: false,
                    processData: false,
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    }
                }).done(function(res) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'success',
                        title: 'Éxito',
                        text: res.success || 'Entidad registrada correctamente',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        // Resetear el formulario
                        $('#ModalEntidad')[0].reset();

                        $('#ModalEntidad').css('display', 'none'); // Oculta el modal
                        $('.modal-backdrop').remove(); // Elimina el fondo negro
                        //$('body').removeClass('modal-open'); // Elimina el scroll bloqueado

                        // Recargar la tabla
                        table.ajax.reload(null, false);
                    });
                }).fail(function(res) {
                    Swal.close();
                    if (res.status === 422 && res.responseJSON?.error) {
                        Swal.fire({
                            target: document.getElementById('ModalEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: res.responseJSON.error,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    } else {
                        Swal.fire({
                            target: document.getElementById('ModalEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error al registrar la entidad',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                    console.error(res.responseText);
                });
            }

            /* ========================
               Modificar Entidad
               ======================== */
            $("#btn-modificar-entidad").click(function() {
                if (!$('#entidad_mod').val()) {
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el nombre de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#entidad_mod').focus();
                    return;
                }
                if (!/^\d{13}$/.test($('#ruc_mod').val())) {
                    $("#error-ruc-mod").show();
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'El RUC debe tener 13 dígitos',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#ruc_mod').focus();
                    return;
                }
                if (!$('#tipo_entidad_mod').val()) {
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar la Clase de Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#tipo_entidad_mod').focus();
                    return;
                }
                if (!$('#alcance_mod').val()) {
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar un alcance para la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#alcance_mod').focus();
                    return;
                }
                if (!$('#direccion_mod').val()) {
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar la Dirección de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#direccion_mod').focus();
                    return;
                }
                if (!$('#telefono_mod').val()) {
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el Teléfono de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#telefono_mod').focus();
                    return;
                }
                if ($('#alcance_mod').val() === '2') {
                    if (!$('#pais_mod').val() || !$('#provincia_mod').val() || !$('#canton_mod').val()) {
                        Swal.fire({
                            target: '#ModalModificarEntidad',
                            icon: 'error',
                            title: 'Error',
                            text: 'Si el alcance es LOCAL, seleccione País, Provincia y Cantón',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        return;
                    }
                }

                // Check similitud mod
                $.ajax({
                    url: URL_CHECK_MOD,
                    type: "POST",
                    data: {
                        entidad: $('#entidad_mod').val(),
                        ruc: $('#ruc_mod').val(),
                        entidad_id: $('#entidad_id').val(),
                        _token: CSRF
                    },
                    success: async function(resp) {
                        if (resp.similar && resp.similar.length > 0) {
                            const msg =
                                `Se encontraron registros similares:\n- ${resp.similar.join('\n- ')}\n\n¿Modificar de todas formas?`;
                            const {
                                isConfirmed
                            } = await Swal.fire({
                                target: document.getElementById(
                                    'ModalModificarEntidad'),
                                title: 'Registros similares encontrados',
                                text: msg,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Modificar de todas formas',
                                cancelButtonText: 'Cancelar',
                                allowOutsideClick: false,
                            });
                            if (!isConfirmed) return;
                        }
                        modificarEntidad();
                    },
                    error: function() {
                        Swal.fire({
                            target: document.getElementById('ModalModificarEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al verificar registros similares. Intente nuevamente.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                });
            });

            function modificarEntidad() {
                const formData = new FormData(document.getElementById("ModalModificarEntidad"));

                Swal.fire({
                    target: document.getElementById('ModalModificarEntidad'),
                    title: 'Enviando datos para la modificación',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: URL_MODIFICAR,
                    type: "POST",
                    data: formData,
                    dataType: "json",
                    cache: false,
                    contentType: false,
                    processData: false,
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    }
                }).done(function(res) {
                    Swal.fire({
                        target: document.getElementById('ModalModificarEntidad'),
                        icon: 'success',
                        title: 'Éxito',
                        text: res.success || 'Entidad modificada correctamente',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        $('#ModalModificarEntidad').modal('hide');
                        table.ajax.reload(null, false);
                    });
                }).fail(function(res) {
                    Swal.close();
                    if (res.status === 422 && res.responseJSON?.error) {
                        Swal.fire({
                            target: document.getElementById('ModalModificarEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: res.responseJSON.error,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    } else {
                        Swal.fire({
                            target: document.getElementById('ModalModificarEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error al modificar la entidad',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                    console.error(res.responseText);
                });
            }

            /* ========================
               Abrir modal editar (detalle)
               ======================== */
            $(document).on('click', '.open-modal', function() {
                const entidadId = $(this).data('id');

                Swal.fire({
                    title: 'Cargando datos de la Entidad',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: urlWithId(URL_DETALLE_BASE, entidadId),
                    method: 'GET'
                }).done(function(response) {
                    entidad_selected = response;

                    $('#entidad_id').val(response.id);
                    $('#entidad_mod').val(response.entidad);
                    $('#ruc_mod').val(response.ruc);
                    $('#tipo_entidad_mod').val(String(response.id_tipo_entidad)).trigger(
                        'change.select2');
                    $('#alcance_mod').val(response.alcance);
                    $('#direccion_mod').val(response.direccion);
                    $('#telefono_mod').val(response.telefono);
                    $('#representante_mod').val(response.representante);
                    $('#telefono_representante_mod').val(response.telefono_representante);

                    // Forzar el cambio de alcance para activar/desactivar geográficos
                    $('#alcance_mod').trigger('change');

                    if (response.id_pais && Number(response.id_pais) !== 0) {
                        $('#pais_mod').prop('disabled', false).val(response.id_pais).trigger(
                            'change');
                        cargarProvincias(response.id_pais).then(() => {
                            $('#provincia_mod').prop('disabled', false).val(response
                                .id_provincia).trigger('change');
                            cargarCantones(response.id_pais, response.id_provincia).then(
                                () => {
                                    $('#canton_mod').prop('disabled', false).val(
                                        response.id_canton).trigger('change');
                                });
                        });
                    } else {
                        $('#pais_mod, #provincia_mod, #canton_mod').prop('disabled', true).val('')
                            .change();
                    }

                    Swal.close();
                    $('#ModalModificarEntidad').modal('show');
                }).fail(function(xhr) {
                    Swal.close();
                    console.error(xhr.responseText);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo cargar la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                });
            });

            /* ========================
               Eliminar Entidad
               ======================== */
            $(document).on('click', '.delete-entidad', async function() {
                const entidadId = $(this).data('id');

                const {
                    isConfirmed
                } = await Swal.fire({
                    title: '¿Está seguro de que desea eliminar este registro?',
                    text: "Esta acción no se puede deshacer.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false,
                });

                if (!isConfirmed) return;

                Swal.fire({
                    title: 'Eliminando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: urlWithId(URL_ELIMINAR_BASE, entidadId),
                    type: 'POST',
                    data: {
                        _token: CSRF,
                        _method: 'DELETE'
                    }
                }).done(function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Éxito',
                        text: 'Registro eliminado correctamente.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        table.ajax.reload(null, false);
                    });
                }).fail(function(xhr) {
                    console.error(xhr.responseText);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Hubo un problema al eliminar el Registro.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                });
            });

            /* ========================
               Cargas geográficas (modales)
               ======================== */

            // Cargar provincias (crear)
            $('#pais').on('change', function() {
                const paisId = $(this).val();
                if (!paisId) {
                    $('#provincia').empty().append('<option value=""></option>').trigger('change');
                    $('#canton').empty().append('<option value=""></option>').trigger('change');
                    return;
                }
                $.ajax({
                    url: "{{ route('funciones_generales.get_provincias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId
                    },
                    success: function(resp) {
                        const $prov = $('#provincia');
                        const $cant = $('#canton');
                        $prov.empty().append('<option value=""></option>');
                        $cant.empty().append('<option value=""></option>');
                        (resp.provincias || []).forEach(p => $prov.append(
                            `<option value="${p.id}">${p.nombre}</option>`));
                        $prov.trigger('change');
                    },
                    error: function() {
                        alert('Hubo un error al cargar las provincias.');
                    }
                });
            });

            // Cargar cantones (crear) con fallback a DEFAULT_PAIS
            $('#provincia').on('change', function() {
                let paisId = $('#pais').val() || DEFAULT_PAIS; // fallback si el país quedó vacío
                const provinciaId = $(this).val();
                if (!provinciaId) {
                    $('#canton').empty().append('<option value=""></option>').trigger('change');
                    return;
                }
                $.ajax({
                    url: "{{ route('funciones_generales.get_cantones') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId
                    },
                    success: function(resp) {
                        const $cant = $('#canton');
                        $cant.empty().append('<option value=""></option>');
                        (resp.cantones || []).forEach(c => $cant.append(
                            `<option value="${c.id}">${c.nombre}</option>`));
                        $cant.trigger('change');
                    },
                    error: function() {
                        alert('Hubo un error al cargar los cantones.');
                    }
                });
            });

            // Cargar provincias (modificar)
            function cargarProvincias(paisId) {
                return $.ajax({
                    url: "{{ route('funciones_generales.get_provincias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId
                    },
                    success: function(response) {
                        const $prov = $('#provincia_mod');
                        const $cant = $('#canton_mod');
                        const $parr = $('#parroquia_mod');

                        $prov.empty().append('<option value="">Seleccionar</option>');
                        $cant.empty().append('<option value="">Seleccionar</option>');
                        if ($parr.length) $parr.empty().append('<option value="">Seleccionar</option>');

                        (response.provincias || []).forEach(p =>
                            $prov.append(`<option value="${p.id}">${p.nombre}</option>`)
                        );
                    },
                    error: function() {
                        alert('Hubo un error al cargar las provincias.');
                    }
                });
            }

            // Cargar cantones (modificar) con fallback a DEFAULT_PAIS
            function cargarCantones(paisId, provinciaId) {
                return $.ajax({
                    url: "{{ route('funciones_generales.get_cantones') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId
                    },
                    success: function(response) {
                        const $cant = $('#canton_mod');
                        const $parr = $('#parroquia_mod');

                        $cant.empty().append('<option value="">Seleccionar</option>');
                        if ($parr.length) $parr.empty().append('<option value="">Seleccionar</option>');

                        (response.cantones || []).forEach(c =>
                            $cant.append(`<option value="${c.id}">${c.nombre}</option>`)
                        );
                    },
                    error: function() {
                        alert('Hubo un error al cargar los cantones.');
                    }
                });
            }

            // (Opcional) parroquias si las usas:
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
                        const $parr = $('#parroquia_mod');
                        if (!$parr.length) return;

                        $parr.empty().append('<option value="">Seleccionar</option>');
                        (response.parroquias || []).forEach(p =>
                            $parr.append(`<option value="${p.id}">${p.nombre}</option>`)
                        );
                    },
                    error: function() {
                        alert('Hubo un error al cargar las parroquias.');
                    }
                });
            }

            /* ========================
               Más info (logs)
               ======================== */
            $('#btn-more-info').on('click', function() {
                const ins = entidad_selected?.insert;
                const upd = entidad_selected?.update;

                let lastItem = null;
                if (Array.isArray(upd) && upd.length > 0) {
                    lastItem = upd[upd.length - 1];
                } else {
                    lastItem = {
                        created_at: 'No hay modificaciones',
                        user: {
                            name: 'N/A'
                        }
                    };
                }

                const formatDate = (dateString) => {
                    if (dateString === 'No hay modificaciones') return dateString;
                    const options = {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    };
                    return new Date(dateString).toLocaleDateString('es-ES', options);
                };

                const formattedCreatedAt = ins ? formatDate(ins.created_at) : 'N/A';
                const formattedUpdatedAt = formatDate(lastItem?.created_at);

                Swal.fire({
                    target: document.getElementById('ModalModificarEntidad'),
                    title: 'Información adicional',
                    html: `
        <div class="container">
          <div class="row"><div class="col-12">
            <h5><strong>Creación</strong></h5>
            <p><strong>Usuario:</strong> ${ins?.user?.name ?? 'N/A'}</p>
            <p><strong>Fecha de creación:</strong> ${formattedCreatedAt}</p>
          </div></div>
          <div class="row"><div class="col-12">
            <h5><strong>Última modificación</strong></h5>
            <p><strong>Usuario:</strong> ${lastItem?.user?.name ?? 'N/A'}</p>
            <p><strong>Fecha de modificación:</strong> ${formattedUpdatedAt}</p>
          </div></div>
        </div>
      `,
                    showCloseButton: true,
                    showConfirmButton: true,
                    allowOutsideClick: false,
                });
            });
        });
    </script>
@endsection
