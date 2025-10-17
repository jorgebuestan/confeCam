@extends('layouts.app')


@section('pagename')
    Maestro de Obligaciones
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
            <div class="col-lg-12 text-end">&nbsp;</div>
        </div>

        <div class="row">
            <div class="col-lg-12">
                <section class="card" id="w3">
                    <header class="card-header">
                        <h2 class="card-title">Gestión de Obligaciones</h2>
                    </header>

                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="row mb-4">
                                    <div class="col-md-12">
                                        <button class="btn btn-primary mb-3" id="btn-agregar" {{-- para controlarlo desde JS --}}
                                            data-toggle="modal" data-target="#ModalObligacion">
                                            Agregar Nuevo Registro
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col">
                                <section class="card">
                                    <header class="card-header">
                                        <h2 class="card-title">Listado de Obligaciones creadas</h2>
                                    </header>

                                    <div class="card-body overflow-x-auto max-w-full">
                                        <table class="table table-bordered table-striped mb-0" id="dataTable"
                                            data-url-rows="{{ route('admin.obtener_listado_obligaciones') }}"
                                            data-url-detalle-base="{{ route('admin.detalle_obligacion', ['id' => '__ID__']) }}"
                                            data-url-eliminar-base="{{ route('admin.eliminar_obligacion', ['id' => '__ID__']) }}"
                                            data-url-registrar="{{ route('admin.registrar_obligacion') }}"
                                            data-url-modificar="{{ route('admin.modificar_obligacion') }}"
                                            {{-- flags de permisos para el JS --}}
                                            data-perm-create="{{ isset($canCreate) && $canCreate ? 1 : 0 }}"
                                            data-perm-edit="{{ isset($canEdit) && $canEdit ? 1 : 0 }}"
                                            data-perm-delete="{{ isset($canDelete) && $canDelete ? 1 : 0 }}">
                                            <thead>
                                                <tr>
                                                    <th>Obligación</th>
                                                    <th>Tiempo de Presentación</th>
                                                    <th>Tipo de Presentación</th>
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
    <!-- Modales de Crear / Editar Obligación -->
    <div class="container">
        {{-- CREAR --}}
        <form enctype="multipart/form-data" class="modal fade" id="ModalObligacion" tabindex="-1"
            aria-labelledby="ModalObligacionLabel" aria-hidden="true"
            data-url-check="{{ route('admin.obligaciones.check') }}"> {{-- si aún no existe la ruta, créala --}}
            @csrf
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalObligacionLabel"><b>Agregar una nueva Obligación</b></h5>
                    </div>

                    <div class="modal-body">
                        <div class="form-group">
                            <div class="row align-items-center">
                                <div class="col-md-2">Nombre</div>
                                <div class="col-md-10">
                                    <input type="text" class="form-control" name="obligacion" id="obligacion"
                                        placeholder="Obligación">
                                </div>
                            </div>

                            <div class="row my-3"></div>

                            <div class="row align-items-center">
                                <div class="col-md-2">Tiempo de Presentación</div>
                                <div class="col-md-4">
                                    <select id="tiempo_presentacion" name="tiempo_presentacion"
                                        class="form-control populate"
                                        data-plugin-options='{"placeholder":"Seleccionar","allowClear":true}'>
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($tiempo_presentacion as $id => $nombre)
                                            <option value="{{ $id }}">{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row my-3"></div>

                            <div class="row align-items-center">
                                <div class="col-md-2">Tipo de Presentación</div>
                                <div class="col-md-4">
                                    <select id="tipo_presentacion" name="tipo_presentacion" class="form-control populate"
                                        disabled data-plugin-options='{"placeholder":"Seleccionar","allowClear":true}'>
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($tipo_presentacion as $id => $nombre)
                                            <option value="{{ $id }}">{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                    <small id="tpHelp" class="form-text text-muted d-block mt-1">
                                        Se habilitará cuando selecciones un tiempo de presentación.
                                    </small>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-register-obligacion">Guardar</button>
                    </div>
                </div>
            </div>
        </form>

        {{-- EDITAR --}}
        <form enctype="multipart/form-data" class="modal fade" id="ModalModificarObligacion" tabindex="-1"
            aria-labelledby="ModalModificarObligacionLabel" aria-hidden="true"
            data-url-check="{{ route('admin.obligaciones.check') }}">
            @csrf
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalModificarObligacionLabel">
                            <b>Modificar Obligación</b>
                            <span id="badgeBloqueo" class="badge bg-warning text-dark ms-2 d-none">Bloqueada</span>
                        </h5>
                        <button type="button" class="btn btn-warning" id="btn-more-info">
                            <i class="fas fa-info"></i>
                        </button>
                    </div>

                    <div class="modal-body">
                        <div class="form-group">
                            <div id="alertBloqueo" class="alert alert-warning py-2 px-3 d-none" role="alert"></div>
                            <div class="row align-items-center">
                                <div class="col-md-2">Nombre</div>
                                <div class="col-md-10">
                                    <input type="text" class="form-control" name="obligacion_mod" id="obligacion_mod"
                                        placeholder="Obligación">
                                    <input type="hidden" id="obligacion_id" name="obligacion_id">
                                </div>
                            </div>

                            <div class="row my-3"></div>

                            <div class="row align-items-center">
                                <div class="col-md-2">Tiempo de Presentación</div>
                                <div class="col-md-4">
                                    <select id="tiempo_presentacion_mod" name="tiempo_presentacion_mod"
                                        class="form-control populate"
                                        data-plugin-options='{"placeholder":"Seleccionar","allowClear":true}'>
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($tiempo_presentacion as $id => $nombre)
                                            <option value="{{ $id }}">{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row my-3"></div>

                            <div class="row align-items-center">
                                <div class="col-md-2">Tipo de Presentación</div>
                                <div class="col-md-4">
                                    <select id="tipo_presentacion_mod" name="tipo_presentacion_mod"
                                        class="form-control populate" disabled
                                        data-plugin-options='{"placeholder":"Seleccionar","allowClear":true}'>
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($tipo_presentacion as $id => $nombre)
                                            <option value="{{ $id }}">{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                    <small id="tpHelp_mod" class="form-text text-muted d-block mt-1">
                                        Se habilitará cuando selecciones un tiempo de presentación.
                                    </small>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" id="btn-close"
                            data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-modificar-obligacion">Guardar
                            Cambios</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <!-- Modal -->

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
            let obligacion_selected = null;

            const CSRF = $('meta[name="csrf-token"]').attr('content');

            // URLs desde data-atributos del <table>
            const $DT = $('#dataTable');
            const URL_ROWS = $DT.data('url-rows');
            const URL_DETALLE_BASE = $DT.data('url-detalle-base'); // .../__ID__
            const URL_ELIMINAR_BASE = $DT.data('url-eliminar-base'); // .../__ID__
            const URL_REGISTRAR = $DT.data('url-registrar');
            const URL_MODIFICAR = $DT.data('url-modificar');

            // URL check similitud desde cualquiera de los modales
            const URL_CHECK = $('#ModalObligacion').data('url-check') || $('#ModalModificarObligacion').data(
                'url-check');

            const urlWithId = (base, id) => String(base).replace('__ID__', id);

            /* ========== Select2 en ambos modales ========== */
            function initSelect2() {
                // Crear
                $('#tiempo_presentacion').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalObligacion')
                });
                $('#tipo_presentacion').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalObligacion')
                });

                // Modificar
                $('#tiempo_presentacion_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarObligacion')
                });
                $('#tipo_presentacion_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarObligacion')
                });
            }
            initSelect2();

            /* ===== Reglas: Tipo de presentación según Tiempo de presentación =====
               - v === '-1' o vacío  -> deshabilitar y limpiar tipo
               - v === '1' (Única vez) -> deshabilitar y limpiar tipo
               - otro valor (p.ej. periódica) -> habilitar tipo
            */
            function applyTipoPresentacionRules($tiempo, $tipo, $help) {
                // Si el Tipo está bloqueado por “en uso”, no tocar nada
                if ($tipo.data('locked') === true) {
                    $tipo.prop('disabled', true).trigger('change.select2');
                    if ($help && $help.length) {
                        $help.removeClass('d-none').text(
                            'Bloqueado porque la obligación está en uso: solo puede editarse el nombre.');
                    }
                    return; // <<-- corta aquí para no re-habilitar por error
                }

                const v = String($tiempo.val() ?? '');
                const mustDisable = (v === '' || v === '-1' || v === '1'); // 1 = Única vez (según tu lógica)

                if (mustDisable) {
                    $tipo.val('-1').trigger('change'); // limpiar selección
                    $tipo.prop('disabled', true).trigger('change.select2');
                    if ($help && $help.length) {
                        const msg = (v === '1') ?
                            'No aplica Tipo de presentación para “Única vez”.' :
                            'Se habilitará cuando selecciones un tiempo de presentación.';
                        $help.removeClass('d-none').text(msg);
                    }
                } else {
                    // Aquí solo habilitamos si NO está bloqueado (ya filtrado arriba)
                    $tipo.prop('disabled', false).trigger('change.select2');
                    if ($help && $help.length) $help.addClass('d-none').text('');
                }
            }


            function setLock($el, locked) {
                // Guarda el estado de candado en data()
                $el.data('locked', !!locked);
                if (locked) {
                    $el.prop('disabled', true).trigger('change.select2');
                } else {
                    $el.prop('disabled', false).trigger('change.select2');
                }
            }


            // Crear
            $('#tiempo_presentacion').on('change', function() {
                applyTipoPresentacionRules($('#tiempo_presentacion'), $('#tipo_presentacion'), $(
                    '#tpHelp'));
            });

            // Modificar
            $('#tiempo_presentacion_mod').off('change._tpRule').on('change._tpRule', function() {
                applyTipoPresentacionRules($('#tiempo_presentacion_mod'), $('#tipo_presentacion_mod'), $(
                    '#tpHelp_mod'));
            });

            // Estado inicial al cargar la página / abrir modal crear
            $('#tipo_presentacion, #tipo_presentacion_mod').prop('disabled', true);
            applyTipoPresentacionRules($('#tiempo_presentacion'), $('#tipo_presentacion'), $('#tpHelp'));


            /* ========== DataTable ========== */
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
                    type: 'GET',
                    data: function(d) {
                        d.start = d.start || 0;
                        d.length = d.length || 10;
                        d.tipo_boton = 1; // para que el backend devuelva los botones de acción
                    },
                    error: function(error) {
                        console.error('Error al cargar los datos: ', error);
                    },
                    complete: function() {
                        Swal.close();
                    }
                },
                pageLength: 10,
                columns: [{
                        data: 'obligacion',
                        width: '60%'
                    },
                    {
                        data: 'tiempo_presentacion',
                        width: '15%'
                    },
                    {
                        data: 'tipo_presentacion',
                        width: '15%'
                    },
                    {
                        data: 'btn',
                        width: '10%'
                    }
                ],
                order: [
                    [0, 'asc']
                ],
                createdRow: function(row) {
                    $(row).find('.truncate, .truncate2').each(function() {
                        $(this).attr('title', $(this).text());
                    });
                }
            });

            /* ========================
               Helpers UI/validación
               ======================== */
            const toUpperLive = (sel) => $(sel).on('input', function() {
                $(this).val($(this).val().toUpperCase());
            });
            toUpperLive('#obligacion');
            toUpperLive('#obligacion_mod');

            /* ========================
                    Crear Obligación
               ======================== */
            $('#btn-register-obligacion').on('click', function() {
                // Validaciones rápidas
                if (!$('#obligacion').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalObligacion'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el nombre de la Obligación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#obligacion').focus();
                    return;
                }
                if (!$('#tiempo_presentacion').val() || $('#tiempo_presentacion').val() === '-1') {
                    Swal.fire({
                        target: document.getElementById('ModalObligacion'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar el Tiempo de Presentación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#tiempo_presentacion').focus();
                    return;
                }
                // Si requiere tipo_presentacion (regla actual: cualquier valor válido habilita el combo)
                if (!$('#tipo_presentacion').prop('disabled') &&
                    (!$('#tipo_presentacion').val() || $('#tipo_presentacion').val() === '-1')) {
                    Swal.fire({
                        target: document.getElementById('ModalObligacion'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar el Tipo de Presentación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#tipo_presentacion').focus();
                    return;
                }

                // Check similitud
                $.ajax({
                    url: URL_CHECK,
                    type: 'POST',
                    data: {
                        obligacion: $('#obligacion').val(),
                        _token: CSRF
                    }
                }).done(async function(resp) {
                    if (resp.similar && resp.similar.length > 0) {
                        const txt =
                            `Se encontraron registros similares:\n- ${resp.similar.join('\n- ')}\n\n¿Registrar de todas formas?`;
                        const {
                            isConfirmed
                        } = await Swal.fire({
                            target: document.getElementById('ModalObligacion'),
                            title: 'Registros similares encontrados',
                            text: txt,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Registrar de todas formas',
                            cancelButtonText: 'Cancelar',
                            allowOutsideClick: false
                        });
                        if (!isConfirmed) return;
                    }
                    registrarObligacion();
                }).fail(function() {
                    Swal.fire({
                        target: document.getElementById('ModalObligacion'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al verificar registros similares. Intente nuevamente.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                });
            });

            function registrarObligacion() {
                const formData = new FormData(document.getElementById('ModalObligacion'));
                Swal.fire({
                    target: document.getElementById('ModalObligacion'),
                    title: 'Enviando datos para registro',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: URL_REGISTRAR,
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    cache: false,
                    contentType: false,
                    processData: false,
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    }
                }).done(function(res) {
                    Swal.fire({
                        target: document.getElementById('ModalObligacion'),
                        icon: 'success',
                        title: 'Éxito',
                        text: res.success || 'Obligación registrada correctamente',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        // reset + cerrar + recargar tabla
                        document.getElementById('ModalObligacion').reset();
                        $('#tipo_presentacion').val('-1').trigger('change').prop('disabled', true);
                        $('#tpHelp').removeClass('d-none').text(
                            'Se habilitará cuando selecciones un tiempo de presentación.');
                        $('#ModalObligacion').css('display', 'none'); // Oculta el modal
                        $('.modal-backdrop').remove(); // Elimina el fondo negro
                        //$('body').removeClass('modal-open'); // Elimina el scroll bloqueado
                        table.ajax.reload(null, false);


                    });
                }).fail(function(res) {
                    Swal.close();
                    if (res.status === 422 && res.responseJSON?.error) {
                        Swal.fire({
                            target: document.getElementById('ModalObligacion'),
                            icon: 'error',
                            title: 'Error',
                            text: res.responseJSON.error,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    } else {
                        Swal.fire({
                            target: document.getElementById('ModalObligacion'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error al registrar la obligación',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                    console.error(res.responseText);
                });
            }

            /* ========================
                    Abrir modal Editar
               ======================== */
            $(document).on('click', '.open-modal', function() {
                const id = $(this).data('id');

                Swal.fire({
                    title: 'Cargando datos',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: urlWithId(URL_DETALLE_BASE, id),
                    method: 'GET',
                    dataType: 'json'
                }).done(function(resp) {
                    obligacion_selected = resp;

                    // Campos base
                    $('#obligacion_id').val(resp.id);
                    $('#obligacion_mod').val(resp.obligacion);

                    // Set selects (como string)
                    $('#tiempo_presentacion_mod')
                        .val(String(resp.id_tiempo_presentacion))
                        .trigger('change');

                    $('#tipo_presentacion_mod')
                        .val(resp.id_tipo_presentacion ? String(resp.id_tipo_presentacion) : '-1')
                        .trigger('change');

                    // === Bloquear campos críticos si está en uso ===
                    // === Bloquear campos críticos si está en uso ===
                    const enUso = !!resp.en_uso;
                    const bloquea = !!resp.bloquea_campos_criticos;

                    $('#badgeBloqueo').addClass('d-none').attr('title', '');
                    $('#alertBloqueo').addClass('d-none').text('');

                    if (bloquea) {
                        // Candado ON en ambos selects
                        setLock($('#tiempo_presentacion_mod'), true);
                        setLock($('#tipo_presentacion_mod'), true);

                        const msg = resp.mensaje_bloqueo ||
                            'Esta obligación está en uso: solo puede editarse el nombre.';
                        $('#badgeBloqueo').removeClass('d-none').attr('title', msg);
                        $('#alertBloqueo').removeClass('d-none').text(msg);
                    } else {
                        // Candado OFF en ambos selects (el estado dinámico lo decide applyTipoPresentacionRules)
                        setLock($('#tiempo_presentacion_mod'), false);
                        setLock($('#tipo_presentacion_mod'), false);
                    }

                    setTimeout(() => {
                        applyTipoPresentacionRules(
                            $('#tiempo_presentacion_mod'),
                            $('#tipo_presentacion_mod'),
                            $('#tpHelp_mod')
                        );
                    }, 0);


                    Swal.close();
                    $('#ModalModificarObligacion').modal('show');
                }).fail(function(xhr) {
                    Swal.close();
                    console.error(xhr.responseText);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo cargar la Obligación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                });
            });


            /* ========================
                Modificar Obligación
               ======================== */
            $('#btn-modificar-obligacion').on('click', function() {
                const enUso = !!(obligacion_selected && obligacion_selected.en_uso);

                // Nombre requerido siempre
                if (!$('#obligacion_mod').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalModificarObligacion'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el nombre de la Obligación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#obligacion_mod').focus();
                    return;
                }

                // Si NO está en uso, exigimos tiempo/tipo (como ya hacías)
                if (!enUso) {
                    if (!$('#tiempo_presentacion_mod').val() || $('#tiempo_presentacion_mod').val() ===
                        '-1') {
                        Swal.fire({
                            target: document.getElementById('ModalModificarObligacion'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Debe seleccionar el Tiempo de Presentación',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        $('#tiempo_presentacion_mod').focus();
                        return;
                    }
                    if (!$('#tipo_presentacion_mod').prop('disabled') &&
                        (!$('#tipo_presentacion_mod').val() || $('#tipo_presentacion_mod').val() === '-1')
                    ) {
                        Swal.fire({
                            target: document.getElementById('ModalModificarObligacion'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Debe seleccionar el Tipo de Presentación',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        $('#tipo_presentacion_mod').focus();
                        return;
                    }
                }
                // Si está en uso, NO exigimos tiempo/tipo (los campos están bloqueados y el backend solo permitirá nombre).

                // Check similitud (excluyendo el id actual)
                $.ajax({
                    url: URL_CHECK,
                    type: 'POST',
                    data: {
                        obligacion: $('#obligacion_mod').val(),
                        obligacion_id: $('#obligacion_id').val(),
                        _token: CSRF
                    }
                }).done(async function(resp) {
                    if (resp.similar && resp.similar.length > 0) {
                        const txt =
                            `Se encontraron registros similares:\n- ${resp.similar.join('\n- ')}\n\n¿Modificar de todas formas?`;
                        const {
                            isConfirmed
                        } = await Swal.fire({
                            target: document.getElementById('ModalModificarObligacion'),
                            title: 'Registros similares encontrados',
                            text: txt,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Modificar de todas formas',
                            cancelButtonText: 'Cancelar',
                            allowOutsideClick: false
                        });
                        if (!isConfirmed) return;
                    }
                    modificarObligacion();
                }).fail(function() {
                    Swal.fire({
                        target: document.getElementById('ModalModificarObligacion'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al verificar registros similares. Intente nuevamente.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                });
            });


            function modificarObligacion() {
                const formEl = document.getElementById(
                    'ModalModificarObligacion'
                ); // asegúrate que el id sea del <form>; si es el contenedor, cambia al id correcto del FORM
                const formData = new FormData(formEl);

                Swal.fire({
                    target: formEl,
                    title: 'Enviando datos para la modificación',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: URL_MODIFICAR,
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    cache: false,
                    contentType: false,
                    processData: false,
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    }
                }).done(function(res) {
                    Swal.fire({
                        target: formEl,
                        icon: 'success',
                        title: 'Éxito',
                        text: res.success || 'Obligación modificada correctamente',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        $('#ModalModificarObligacion').modal('hide');
                        table.ajax.reload(null, false);
                    });
                }).fail(function(xhr) {
                    Swal.close();

                    // Mensaje del backend si viene
                    let backendMsg = (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON
                            .message)) ||
                        (xhr.responseText || '').toString().trim();

                    let friendlyMsg;
                    switch (xhr.status) {
                        case 409: // cambios críticos cuando está en uso
                            friendlyMsg = backendMsg ||
                                'No se puede modificar Tiempo/Tipo de presentación porque la obligación ya está en uso.';
                            break;
                        case 422:
                            if (xhr.responseJSON && xhr.responseJSON.errors) {
                                const firstKey = Object.keys(xhr.responseJSON.errors)[0];
                                friendlyMsg = xhr.responseJSON.errors[firstKey][0];
                            } else {
                                friendlyMsg = backendMsg || 'Datos inválidos.';
                            }
                            break;
                        case 404:
                            friendlyMsg = backendMsg || 'La Obligación no existe.';
                            break;
                        case 403:
                            friendlyMsg = backendMsg ||
                                'No tienes permisos para modificar esta obligación.';
                            break;
                        default:
                            friendlyMsg = backendMsg || 'Ocurrió un error al modificar la obligación.';
                            break;
                    }

                    Swal.fire({
                        target: formEl,
                        icon: 'error',
                        title: 'Error',
                        text: friendlyMsg,
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });

                    console.error('UPDATE obligacion error:', {
                        status: xhr.status,
                        backendMsg,
                        xhr
                    });
                });
            }


            /* ========================
                Eliminar (DELETE)
               ======================== */
            $(document).on('click', '.delete-obligacion', async function() {
                const id = $(this).data('id');

                const {
                    isConfirmed
                } = await Swal.fire({
                    title: '¿Está seguro de eliminar este registro?',
                    text: 'Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false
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
                        url: urlWithId(URL_ELIMINAR_BASE, id),
                        type: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': CSRF
                        },
                        dataType: 'json' // <-- importante para parsear responseJSON
                    })
                    .done(function(res) {
                        const msg = (res && (res.message || res.success || res.msg)) ||
                            'Registro eliminado correctamente.';
                        Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: msg,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        }).then(() => {
                            table.ajax.reload(null, false);
                        });
                    })
                    .fail(function(xhr) {
                        // Intenta extraer mensaje del backend
                        let backendMsg =
                            (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON
                                .error)) ||
                            (xhr.responseText || '').toString().trim();

                        // Mensajes por código
                        let friendlyMsg;
                        switch (xhr.status) {
                            case 409: // Conflicto: está en uso
                                friendlyMsg = backendMsg ||
                                    'No se puede eliminar: la obligación está asignada o tiene registros asociados.';
                                break;
                            case 404:
                                friendlyMsg = backendMsg || 'Obligación no encontrada.';
                                break;
                            case 403:
                                friendlyMsg = backendMsg ||
                                    'No tienes permisos para realizar esta acción.';
                                break;
                            case 422:
                                // Opcional: muestra el primer error de validación si existe
                                if (xhr.responseJSON && xhr.responseJSON.errors) {
                                    const firstKey = Object.keys(xhr.responseJSON.errors)[0];
                                    friendlyMsg = xhr.responseJSON.errors[firstKey][0];
                                } else {
                                    friendlyMsg = backendMsg || 'Datos inválidos.';
                                }
                                break;
                            case 500:
                                friendlyMsg = backendMsg || 'Error interno del servidor.';
                                break;
                            default:
                                friendlyMsg = backendMsg ||
                                    'Hubo un problema al eliminar el registro.';
                                break;
                        }

                        console.error('DELETE obligacion error:', {
                            status: xhr.status,
                            backendMsg,
                            xhr
                        });
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: friendlyMsg,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    });
            });

            /* ========================
                    Más info (logs)
               ======================== */
            $('#btn-more-info').on('click', function() {
                const ins = obligacion_selected?.insert;
                const upd = obligacion_selected?.update;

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

                const createdAt = ins ? formatDate(ins.created_at) : 'N/A';
                const updatedAt = formatDate(lastItem?.created_at);

                Swal.fire({
                    target: document.getElementById('ModalModificarObligacion'),
                    title: 'Información adicional',
                    html: `
        <div class="container">
          <div class="row"><div class="col-12">
            <h5><strong>Creación</strong></h5>
            <p><strong>Usuario:</strong> ${ins?.user?.name ?? 'N/A'}</p>
            <p><strong>Fecha de creación:</strong> ${createdAt}</p>
          </div></div>
          <div class="row"><div class="col-12">
            <h5><strong>Última modificación</strong></h5>
            <p><strong>Usuario:</strong> ${lastItem?.user?.name ?? 'N/A'}</p>
            <p><strong>Fecha de modificación:</strong> ${updatedAt}</p>
          </div></div>
        </div>
      `,
                    showCloseButton: true,
                    showConfirmButton: true,
                    allowOutsideClick: false
                });
            });

            /* ========================
                Cerrar modal editar (botón)
               ======================== */
            $('#btn-close').on('click', function() {
                $('#ModalModificarObligacion').modal('hide');
            });

            $('#ModalModificarObligacion').on('hidden.bs.modal', function() {
                // Restablece a estado por defecto
                setLock($('#tiempo_presentacion_mod'), false);
                setLock($('#tipo_presentacion_mod'), true); // tu base inicia deshabilitado

                $('#tipo_presentacion_mod').val('-1').trigger('change.select2');
                $('#tpHelp_mod').text('Se habilitará cuando selecciones un tiempo de presentación.')
                    .removeClass('d-none');
                $('#badgeBloqueo').addClass('d-none').attr('title', '');
                $('#alertBloqueo').addClass('d-none').text('');

                obligacion_selected = null;
            });
        });
    </script>
@endsection
