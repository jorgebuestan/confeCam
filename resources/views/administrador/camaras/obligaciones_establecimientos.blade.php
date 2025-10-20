@extends('layouts.app')


@section('pagename')
    Obligaciones por Cámara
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
        .container-selected-items {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5em;
            max-width: 100%;
            max-height: 90px;
            overflow-x: hidden;
            align-items: flex-start;
        }

        .selected-item {
            display: inline-block;
            word-wrap: break-word;
            word-break: break-word;
            white-space: normal;
            max-width: 100%;
            /* Adjust if container size is fixed */
            overflow-wrap: break-word;
            padding: 0.5em;
            background-color: #f9f9f9;
            border: 1px solid #ccc;
            color: white;
            border-radius: 0.25em;
            box-sizing: border-box;
        }

        .selected-items .badge {
            font-size: 12px;
            padding: 8px 15px;
            margin: 5px 5px 0 0;
            display: inline-block;
            background-color: #007bff;
            color: #fff;
            border-radius: 3px;
        }

        .selected-items .badge .remove-item {
            margin-left: 5px;
            display: inline;
            color: #fff;
            font-weight: bold;
            cursor: pointer;
        }

        .selected-items .badge .remove-item:hover {
            color: #ff0000;
        }

        input:where(:not([type])):focus,
        [multiple]:focus,
        [type='search']:focus,
        select:focus {
            outline: 2px solid transparent;
            outline-offset: 2px;
            --tw-ring-inset: var(--tw-empty,
                    /*!*/
                    /*!*/
                );
            --tw-ring-offset-width: 0px;
            --tw-ring-offset-color: #fff;
            /* --tw-ring-color: #2563eb; */
            --tw-ring-offset-shadow: var(--tw-ring-inset) 0 0 0 var(--tw-ring-offset-width) transparent !important;
            --tw-ring-shadow: var(--tw-ring-inset) 0 0 0 calc(1px + var(--tw-ring-offset-width)) transparent !important;
            /* box-shadow: var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow); */
            border-color: transparent !important;
        }
    </style>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/i18n/datepicker-es.js"></script>


    <div class="container">
        <div class="row">
            <div class="col-lg-11 text-end">
                &nbsp;
            </div>
            <div class="col-lg-1 text-end">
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
                @can('Camaras - Obligaciones - Ver')
                    <section class="card" id="w3">
                        <header class="card-header">
                            <h2 class="card-title">Gestión de Obligaciones por Establecimientos de Cámara</h2>
                        </header>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="row">
                                        <div class="col-md-12">
                                            @can('Camaras - Obligaciones - Crear')
                                                <button type="button" class="btn btn-primary" data-target="#ModalObligacion"
                                                    id="abrirModal">
                                                    Agregar Nueva Obligación
                                                </button>
                                            @endcan
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="row mb-3">
                                        <div class="col-md-12">
                                            <select id="camara" name="camara" data-plugin-selectTwo
                                                class="form-control  populate"
                                                data-plugin-options='{"placeholder": "Seleccionar una Cámara", "allowClear": true}'>
                                                <option value=""></option>
                                                @foreach ($camarasSelect as $id => $descripcion)
                                                    <option value="{{ $id }}">{{ $descripcion }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col">
                                    <section class="card">
                                        <header class="card-header">
                                            <h2 class="card-title">Listado de Obligaciones de Establecimientos registrados por
                                                Cámara</h2>
                                        </header>
                                        <div class="card-body overflow-x-auto max-w-full">
                                            <table class="table table-bordered table-striped mb-0 " id="dataTable">
                                                <thead>
                                                    <tr>
                                                        <th>Establecimiento</th>
                                                        <th>Entidad</th>
                                                        <th>Obligación</th>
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
                @endcan
            </div>
        </div>
    </div>


    <div class="container">
        <!-- Modal -->
        <div class="modal fade" id="ModalObligacion" tabindex="-1" aria-labelledby="ModalObligacionLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <form enctype="multipart/form-data" id="formObligacion">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="ModalObligacionLabel"><b>Agregar una nueva Obligación</b></h5>
                        </div>
                        <div class="modal-body">
                            <div class="form-group">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <p><strong>Cámara Seleccionada:</strong>&nbsp;<span
                                                id="nombreCamaraSeleccionada"></span></p>
                                        <input type="hidden" id="id_camara" name="id_camara" value="">
                                    </div>
                                    <div class="col-lg-2">
                                        <p><strong>Establecimiento:</strong></p>
                                    </div>
                                    <div class="col-lg-4">
                                        <select id="establecimiento" name="establecimiento" class="form-control populate">
                                        </select>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-lg-12">
                                        <label for="entidad"><b>Entidad</b></label>
                                        <select id="entidad" name="entidad" class="form-control populate">
                                        </select>
                                    </div>
                                </div>
                                <div class="row">
                                    &nbsp;
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <label for="obligacion">Obligación</label>
                                        <input type="text" class="form-control" id="obligacion" name="obligacion"
                                            readonly />
                                        <input type="hidden" id="id_obligacion" name="id_obligacion" value="">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <label for="tiempo_presentacion">Tiempo de Presentación</label>
                                        <input type="text" class="form-control" id="tiempo_presentacion"
                                            name="tiempo_presentacion" readonly />
                                    </div>
                                    <div class="col-md-6">
                                        <label for="fecha_presentacion">Fecha de Presentación</label>
                                        <input type="text" data-plugin-datepicker class="form-control" disabled
                                            name="fecha_presentacion" id="fecha_presentacion"
                                            placeholder="Fecha de Presentación" />
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <label for="tipo_presentacion">Tipo de Presentación</label>
                                        <input type="text" class="form-control" id="tipo_presentacion"
                                            name="tipo_presentacion" readonly />
                                    </div>
                                    <div class="col-md-6">
                                        <label for="fecha_inicio">Fecha de Inicio</label>
                                        <input type="text" data-plugin-datepicker class="form-control" disabled
                                            name="fecha_inicio" id="fecha_inicio" placeholder="Fecha de Inicio" />
                                    </div>
                                </div>
                                <div class="row">
                                    &nbsp;
                                </div>
                                <div class="row">
                                    <div class="col">
                                        <section class="card">
                                            <header class="card-header">
                                                <h2 class="card-title">Listado de Obligaciones por Entidad</h2>
                                            </header>
                                            <div class="card-body overflow-x-auto max-w-full">
                                                <table class="table table-bordered table-striped mb-0 "
                                                    id="dataTableObligaciones">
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
                                <div class="row">
                                    &nbsp;
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-danger cerrar-modal">Cerrar</button>&nbsp;
                            <button type="button" class="btn btn-primary" id="agregarObligacion">Agregar
                                Obligación</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>



        <!-- MODAL DE MODIFICACION DE OBLIGACION -->
        <script>
            const DETALLE_URL_TMPL = "{{ route('admin.detalle_obligacion_establecimiento', ['id' => '__ID__']) }}";
        </script>

        <!-- Modal EDITAR -->
        <div class="modal fade" id="ModalModificarObligacion" tabindex="-1"
            aria-labelledby="ModalModificarObligacionLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form id="formEditarObligacion">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="ModalModificarObligacionLabel"><b>Editar obligación</b></h5>
                            <button type="button" class="btn btn-warning" id="btn-more-info">
                                <i class="fas fa-info"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="id_mod" name="id">
                            <input type="hidden" id="obligacion_id">

                            <div class="row mb-2">
                                <div class="col-md-6">
                                    <label class="form-label mb-0">Cámara</label>
                                    <input type="text" id="camara_mod" class="form-control" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label mb-0">Establecimiento</label>
                                    <input type="text" id="establecimiento_mod" class="form-control" readonly>
                                </div>
                            </div>

                            <div class="row mb-2">
                                <div class="col-md-6">
                                    <label class="form-label mb-0">Entidad</label>
                                    <input type="text" id="entidad_mod" class="form-control" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label mb-0">Obligación</label>
                                    <input type="text" id="obligacion_mod" class="form-control" readonly>
                                </div>
                            </div>

                            <div class="row mb-2">
                                <div class="col-md-6">
                                    <label class="form-label mb-0">Tiempo de presentación</label>
                                    <input type="text" id="tiempo_presentacion_mod" class="form-control" readonly>
                                    <input type="hidden" id="id_tiempo_presentacion_mod">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label mb-0">Tipo de presentación</label>
                                    <input type="text" id="tipo_presentacion_mod" class="form-control" readonly>
                                    <input type="hidden" id="id_tipo_presentacion_mod">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <label for="fecha_presentacion_mod">Fecha de Presentación</label>
                                    <input type="text" data-plugin-datepicker class="form-control"
                                        id="fecha_presentacion_mod" name="fecha_presentacion" placeholder="dd/mm/aaaa"
                                        disabled>
                                </div>
                                <div class="col-md-6">
                                    <label for="fecha_inicio_mod">Fecha de Inicio</label>
                                    <input type="text" data-plugin-datepicker class="form-control"
                                        id="fecha_inicio_mod" name="fecha_inicio" placeholder="dd/mm/aaaa" disabled>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-danger cerrar-modal-mod">Cerrar</button>
                            <button type="button" class="btn btn-primary" id="actualizarObligacion">Guardar
                                cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>

    <div id="carga"
        style="display: none; text-align: center; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 9999;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
            <img src="{{ asset('storage/loading/loading_256.gif') }}" alt="Cargando..."
                style="width: 50px; height: 50px;">
            <p style="color: white;">Procesando petición, por favor espera...</p>
        </div>
    </div>



    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        window.entidadesOptions = @json($entidadesSelect); // { id: "Entidad", ... }
    </script>

    <script>
        $(document).ready(function() {
            let establecimiento_camara_selected = null;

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


            $('#fecha_presentacion').datepicker('destroy').datepicker({
                format: 'dd/mm/yyyy', // Define el formato de fecha
                autoclose: true, // Cierra automáticamente al seleccionar
            });


            $('#fecha_inicio').datepicker('destroy').datepicker({
                format: 'dd/mm/yyyy', // Define el formato de fecha
                autoclose: true, // Cierra automáticamente al seleccionar
            });

            $('#fecha_presentacion_mod').datepicker('destroy').datepicker({
                format: 'dd/mm/yyyy', // Define el formato de fecha
                autoclose: true, // Cierra automáticamente al seleccionar
            });


            $('#fecha_inicio_mod').datepicker('destroy').datepicker({
                format: 'dd/mm/yyyy', // Define el formato de fecha
                autoclose: true, // Cierra automáticamente al seleccionar
            });



            Swal.fire({
                title: 'Cargando',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading()
                }
            });

            var table = $('#dataTable').DataTable({
                destroy: true,
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.obtener_listado_obligaciones_establecimientos') }}",
                    type: "GET",
                    data: function(d) {
                        d.start = d.start || 0;
                        d.length = d.length || 10;
                        d.id_camara = $('#camara').val(); // Enviar el valor de localidad seleccionada
                    },
                    error: function(error) {
                        console.error("Error al cargar los datos: ", error);
                    },
                    complete: function(response) {
                        Swal.close();
                    },
                },
                pageLength: 10, // Establece el número de registros por página
                columns: [{
                        data: 'establecimiento',
                        width: '10%'
                    },
                    {
                        data: 'entidad',
                        width: '35%'
                    },
                    {
                        data: 'obligacion',
                        width: '35%'
                    },
                    {
                        data: 'btn',
                        width: '5%'
                    }
                ],
                order: [
                    [0, "asc"]
                ],
                createdRow: function(row, data, dataIndex) {
                    var td = $(row).find(".truncate");
                    td.attr("title", td.text());

                    var td2 = $(row).find(".truncate2");
                    td2.attr("title", td2.text());
                }
            });


            // Inicializar vacío, sin serverSide
            var tableObligaciones = $('#dataTableObligaciones').DataTable({
                destroy: true,
                processing: false,
                serverSide: false,
                paging: true,
                searching: false,
                info: false,
                data: [],
                columns: [{
                        data: 'obligacion',
                        width: '50%'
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
                        width: '20%'
                    }
                ],
                order: [
                    [0, 'asc']
                ]
            });


            $('#entidad').change(function() {
                const entId = $(this).val();

                // limpia campos centrales
                $('#obligacion, #id_obligacion, #tiempo_presentacion, #tipo_presentacion').val('');
                $('#fecha_presentacion').val('').prop('disabled', true);
                $('#fecha_inicio').val('').prop('disabled', true);

                if (!entId) {
                    tableObligaciones.clear().draw();
                    return;
                }

                Swal.fire({
                    target: document.getElementById('ModalObligacion'),
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                const url = "{{ route('admin.entidades.obligaciones', ['id' => '__ID__']) }}".replace(
                    '__ID__', entId);

                $.getJSON(url)
                    .done(function(res) {
                        console.log('Respuesta del backend:', res);

                        const rows = (res.items || []).map(it => {
                            console.log('Item:', it); // <--- AQUÍ
                            return {
                                obligacion: it.obligacion,
                                tiempo_presentacion: it.tiempo_presentacion,
                                tipo_presentacion: it.tipo_presentacion,
                                btn: `<button type="button" 
                         class="btn btn-sm btn-success pick-oblig"
                         data-id="${it.id}"
                         data-obl="${$('<div>').text(it.obligacion||'').html()}"
                         data-tiempo-id="${it.id_tiempo_presentacion}"
                         data-tipo-id="${it.id_tipo_presentacion}">
                        Elegir
                      </button>`
                            };
                        });
                        tableObligaciones.clear().rows.add(rows).draw();
                    })
                    .fail(() => Swal.fire('Error', 'No se pudieron cargar las obligaciones.', 'error'))
                    .always(() => Swal.close());

            });



            // Escuchar el evento change del select de cámaras
            $('#camara').change(function() {
                let selectedCamera = $(this).val();
                if (selectedCamera === '-1') {
                    //alert('Por favor selecciona una cámara válida.');
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Por favor selecciona una cámara válida.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    table.ajax.reload();
                } else {
                    Swal.fire({
                        title: 'Cargando',
                        text: 'Por favor espere',
                        icon: 'info',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading()
                        }
                    });
                    table.ajax.reload(); // Recargar la tabla con la cámara seleccionada
                }
            });


            $('#abrirModal').click(function(e) {
                e.preventDefault();

                // cámara efectiva (si está bloqueado, toma el hidden)
                const camaraSeleccionada = $('#id_camara_hidden').val() || $('#camara').val();
                const nombreCamaraSeleccionada = $('#camara option[value="' + camaraSeleccionada + '"]')
                    .text();

                // limpiar entidad y tabla
                $('#entidad').val('').trigger('change');
                tableObligaciones.clear().draw();

                if (!camaraSeleccionada) {
                    return Swal.fire({
                        icon: 'error',
                        title: 'Selecciona una cámara',
                        text: 'Debes elegir una cámara antes de agregar obligaciones.',
                        allowOutsideClick: false
                    });
                }

                $('#nombreCamaraSeleccionada').text(nombreCamaraSeleccionada || '—');
                $('#id_camara').val(camaraSeleccionada);

                // ② Cargar Establecimientos para la cámara (nuevo método)
                $.ajax({
                    url: "{{ route('admin.establecimientos.opciones') }}",
                    method: 'GET',
                    data: {
                        id_camara: camaraSeleccionada
                    }
                }).done(function(res) {
                    const $sel = $('#establecimiento');
                    $sel.empty().append('<option value="">Seleccionar</option>');
                    (res.items || []).forEach(it => {
                        // asumo it.label = "001 - NOMBRE COMERCIAL"
                        $sel.append(`<option value="${it.id}">${it.label}</option>`);
                    });

                    // ③ Llenar ENTIDAD desde el dataset ya expuesto en window.entidadesOptions
                    const $ent = $('#entidad');
                    $ent.empty().append('<option value="">Seleccionar</option>');
                    if (window.entidadesOptions) {
                        Object.entries(window.entidadesOptions).forEach(([id, nombre]) => {
                            $ent.append(`<option value="${id}">${nombre}</option>`);
                        });
                    }

                    $('#ModalObligacion').modal('show');
                }).fail(function() {
                    Swal.fire('Error', 'Hubo un error al cargar los establecimientos.', 'error');
                });
            });


            // Asegura variables globales (evita ReferenceError)
            let obligacionSelected = null;
            let filteredObligaciones = [];

            // 1) Función para limpiar campos "centrales"
            function resetObligacionFields() {
                obligacionSelected = null;
                $('#obligacion').val('');
                $('#id_obligacion').val('');
                $('#tiempo_presentacion').val('');
                $('#tipo_presentacion').val('');
                $('#fecha_presentacion').val('').prop('disabled', true);
                $('#fecha_inicio').val('').prop('disabled', true);
            }

            // 2) Limpieza completa del modal de CREACIÓN
            function resetCrearObligacionModal() {
                filteredObligaciones = [];
                // deja el select de entidad en "Seleccionar" y dispara change para que limpie la tabla
                $('#entidad').val('-1').trigger('change'); // <- usa string '-1'
                // por si acaso el change no está enganchado, también limpia la tabla
                if (window.tableObligaciones) {
                    tableObligaciones.clear().draw();
                }
                $('#dataTableObligaciones tr').removeClass('selected');

                // limpia campos centrales
                resetObligacionFields();
            }

            // 3) Eventos de cierre 
            $('.cerrar-modal').on('click', function() {
                $('#ModalObligacion').modal('hide');
            });

            // Cuando el modal terminó de ocultarse: limpia
            $('#ModalObligacion').on('hidden.bs.modal', function() {
                resetCrearObligacionModal();
                // por si quedara un backdrop colgado:
                $('body').removeClass('modal-open');
                $('.modal-backdrop').remove();
            });

            $('.cerrar-modal-mod').on('click', function() {
                $('#ModalModificarObligacion').modal('hide');
            });

            // Al ocultar el modal de edición: sólo limpieza básica (si la necesitas)
            $('#ModalModificarObligacion').on('hidden.bs.modal', function() {
                $('#formEditarObligacion')[0].reset();
            });




            function tipoPresentacionNombre(id) {
                switch (+id) {
                    case 1:
                        return 'Mensual';
                    case 2:
                        return 'Bimensual';
                    case 3:
                        return 'Trimestral';
                    case 4:
                        return 'Semestral';
                    case 5:
                        return 'Anual';
                    default:
                        return '';
                }
            }

            $(document).on('click', '.pick-oblig', function() {
                const $b = $(this);
                const tiempoId = +$b.data('tiempo-id');
                const tipoId = +$b.data('tipo-id');
                const id = +$b.data('id');
                const obl = $b.data('obl');

                // Log de los valores que llegan
                console.log('Datos recibidos:');
                console.log('tiempoId:', tiempoId);
                console.log('tipoId:', tipoId);
                console.log('id:', id);
                console.log('obl:', obl);


                $('#id_obligacion').val($b.data('id'));
                $('#obligacion').val($b.data('obl'));
                $('#tipo_presentacion').val(tipoPresentacionNombre(tipoId));

                if (tiempoId === 1) { // Única vez
                    $('#tiempo_presentacion').val('Única vez');
                    $('#fecha_presentacion').prop('disabled', false);
                    $('#fecha_inicio').prop('disabled', true).val('');
                } else { // Consecutiva (u otros)
                    $('#tiempo_presentacion').val('Consecutiva');
                    $('#fecha_presentacion').prop('disabled', true).val('');
                    $('#fecha_inicio').prop('disabled', false);
                }
            });

            function validarRegistro() {
                const entidad = $('#entidad').val();
                //alert(entidad);
                if (entidad === '-1' || entidad === null) {
                    Swal.fire({
                        target: document.getElementById('ModalObligacion'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Por favor, selecciona una Entidad para poder registrar una Obligación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    return false;
                }

                const obligacion = $('#id_obligacion').val();
                //alert(obligacion);
                if (obligacion === '') {
                    Swal.fire({
                        target: document.getElementById('ModalObligacion'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Por favor, selecciona al menos una obligación para agregar al Establecimiento',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    return false;
                }
                const tiempo = $('#tiempo_presentacion').val();
                //alert(tiempo);

                if (tiempo === 'Única vez') {
                    if ($('#fecha_presentacion').val() === '') {
                        Swal.fire({
                            target: document.getElementById('ModalObligacion'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Por favor, debe registrar una Fecha de Presentación para el registro',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        return false;
                    }
                }

                if (tiempo === 'Consecutiva') {
                    if ($('#fecha_inicio').val() === '') {
                        Swal.fire({
                            target: document.getElementById('ModalObligacion'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Por favor, debe registrar una Fecha de Inicio para el registro',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        return false;
                    }
                }

                return true;
            }


            $("#agregarObligacion").click(async function() {
                if (!validarRegistro()) {
                    return;
                }

                let formData = new FormData();
                formData.append("id_entidad", $("#entidad").val());
                formData.append("id_obligacion", $("#id_obligacion").val());
                formData.append("id_camara", $("#id_camara").val());
                formData.append("id_establecimiento", $("#establecimiento").val());
                formData.append("fecha_presentacion", $("#fecha_presentacion").val());
                formData.append("fecha_inicio", $("#fecha_inicio").val());

                const registro = await Swal.fire({
                    target: document.getElementById("ModalObligacion"),
                    title: "Agregar Obligaciones",
                    text: "¿Está seguro de que desea agregar la Obligación seleccionada al Establecimiento?",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Aceptar",
                    cancelButtonText: "Cancelar",
                    allowOutsideClick: false,
                });

                if (registro.isConfirmed) {
                    $.ajax({
                            url: "{{ route('admin.registrar_obligacion_establecimiento') }}",
                            type: "POST",
                            data: formData,
                            cache: false,
                            contentType: false,
                            processData: false,
                            headers: {
                                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
                            },
                        })
                        .done(function(res) {
                            Swal.fire({
                                target: document.getElementById("ModalObligacion"),
                                icon: "success",
                                title: "Éxito",
                                text: res.message,
                                confirmButtonText: "Aceptar",
                            }).then(() => {
                                $("#ModalObligacion").modal("hide");
                                table.ajax.reload(null, false);
                            });
                        })
                        .fail(function(res) {
                            console.error(res.responseText);

                            let mensaje = "Ocurrió un error al registrar la obligación.";

                            // Extraer mensaje si Laravel lo envió
                            if (res.responseJSON && res.responseJSON.message) {
                                mensaje = res.responseJSON.message;
                            }

                            if (res.status === 400 || res.status === 422) {
                                // Si hay errores de validación detallados
                                if (res.responseJSON && res.responseJSON.errors) {
                                    let errors = res.responseJSON.errors;
                                    let errorMessages = Object.values(errors).flat().join("\n");
                                    Swal.fire({
                                        target: document.getElementById("ModalObligacion"),
                                        icon: "error",
                                        title: "Error de validación",
                                        text: errorMessages,
                                        confirmButtonText: "Aceptar",
                                    });
                                } else {
                                    Swal.fire({
                                        target: document.getElementById("ModalObligacion"),
                                        icon: "warning",
                                        title: "Aviso",
                                        text: mensaje,
                                        confirmButtonText: "Aceptar",
                                    });
                                }
                            } else if (res.status === 409) {
                                Swal.fire({
                                    target: document.getElementById("ModalObligacion"),
                                    icon: "error",
                                    title: "Conflicto",
                                    text: mensaje,
                                    confirmButtonText: "Aceptar",
                                });
                            } else {
                                Swal.fire({
                                    target: document.getElementById("ModalObligacion"),
                                    icon: "error",
                                    title: "Error inesperado",
                                    text: mensaje,
                                    confirmButtonText: "Aceptar",
                                });
                            }
                        });
                }
            });


            // Helper: ISO o YYYY-MM-DD -> dd/mm/yyyy
            function isoToDMY(iso) {
                if (!iso) return '';
                const [y, m, d] = iso.split('T')[0].split('-'); // soporta "YYYY-MM-DD" y "YYYY-MM-DDTHH..."
                return `${d}/${m}/${y}`;
            }


            $(document).on('click', '.edit-modal', function() {
                const id = $(this).data('id');
                const url = DETALLE_URL_TMPL.replace('__ID__', id);

                Swal.fire({
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: url,
                        method: 'GET',
                        dataType: 'json'
                    })
                    .done(function(resp) {
                        console.log('Detalle obligación (resp):', resp);


                        // Validación mínima
                        if (!resp || !resp.id) {
                            throw new Error('Respuesta inválida del servidor (sin ID).');
                        }

                        $('#obligacion_id').val(resp.id);
                        window.establecimiento_camara_selected = resp.camara_log || {};



                        // === PINTAR CAMPOS DEL MODAL (ajusta los IDs si los tuyos difieren) ===
                        $('#id_mod').val(resp.id); // hidden del registro
                        $('#camara_mod').val(resp.camara); // hidden cámara

                        // Select establecimiento (si no está cargado, inyectamos la opción para poder seleccionarla)
                        if ($('#establecimiento_mod option[value="' + resp.establecimiento + '"]')
                            .length === 0) {
                            $('#establecimiento_mod').append(
                                new Option(resp.establecimiento ?? ('Establecimiento #' + resp
                                        .establecimiento),
                                    resp.establecimiento, true, true)
                            );
                        }
                        $('#establecimiento_mod').val(resp.establecimiento).trigger('change');

                        // Select entidad
                        if ($('#entidad_mod option[value="' + resp.entidad + '"]').length === 0) {
                            $('#entidad_mod').append(
                                new Option(resp.entidad ?? ('Entidad #' + resp.entidad),
                                    resp.entidad, true, true)
                            );
                        }
                        $('#entidad_mod').val(resp.entidad).trigger('change');

                        // Campos informativos
                        $('#obligacion_mod').val(resp.obligacion || '');
                        $('#tiempo_presentacion_mod').val(resp.tiempo_presentacion || '');
                        $('#tipo_presentacion_mod').val(resp.tipo_presentacion || '');

                        $('#fecha_presentacion_mod').val(isoToDMY(resp.fecha_presentacion));
                        $('#fecha_inicio_mod').val(isoToDMY(resp.fecha_inicio));


                        // Reglas de habilitación (por si las usas)
                        const idTiempo = resp
                            .id_tiempo_presentacion; // 1=Única, 2=Consecutiva (según tu lógica)
                        const idTipo = resp.id_tipo_presentacion; // mensual, anual, etc.

                        if (idTiempo === 1) { // Única vez
                            $('#fecha_presentacion_mod').prop('disabled', false);
                            $('#fecha_inicio_mod').prop('disabled', true).val('');
                        } else if (idTiempo === 2) { // Consecutiva
                            $('#fecha_presentacion_mod').prop('disabled', true).val('');
                            $('#fecha_inicio_mod').prop('disabled', false);
                        } else {
                            // fallback: ambas habilitadas
                            $('#fecha_presentacion_mod').prop('disabled', false);
                            $('#fecha_inicio_mod').prop('disabled', false);
                        }

                        // Si usas datepicker, refresca
                        $('#fecha_inicio_mod').trigger('change');
                        $('#fecha_presentacion_mod').trigger('change');

                        // Mostrar el modal
                        $('#ModalModificarObligacion').modal('show');

                    })
                    .fail(function(xhr) {
                        console.error('Detalle obligación error:', xhr);
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON
                            .message :
                            (xhr.status === 403 ? 'No autorizado.' : 'Error al cargar el detalle.');
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg
                        });
                    })
                    .always(function() {
                        // Pase lo que pase, cerramos el loader
                        Swal.close();
                    });
            });

            // Cerrar y limpiar
            $('.cerrar-modal-mod').on('click', function() {
                $('#formEditarObligacion')[0].reset();
                $('#ModalModificarObligacion').modal('hide');
            });

            // Guardar cambios
            const updateUrlTmpl = "{{ route('admin.modificar_obligacion_establecimiento', ['id' => '__ID__']) }}";

            $('#actualizarObligacion').on('click', async function() {
                const id = $('#id_mod').val();

                // Solo manda valores si los campos están habilitados
                const fechaPresentacion = $('#fecha_presentacion_mod').prop('disabled') ? '' : $(
                    '#fecha_presentacion_mod').val();
                const fechaInicio = $('#fecha_inicio_mod').prop('disabled') ? '' : $(
                    '#fecha_inicio_mod').val();

                const confirm = await Swal.fire({
                    target: document.getElementById('ModalModificarObligacion'),
                    title: 'Guardar cambios',
                    text: '¿Desea actualizar esta obligación?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, actualizar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false
                });
                if (!confirm.isConfirmed) return;

                $.ajax({
                        url: updateUrlTmpl.replace('__ID__', id),
                        type: 'PUT',
                        data: {
                            id: id,
                            fecha_presentacion: fechaPresentacion,
                            fecha_inicio: fechaInicio
                        },
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        beforeSend: function() {
                            Swal.fire({
                                target: document.getElementById(
                                    'ModalModificarObligacion'),
                                title: 'Actualizando…',
                                text: 'Por favor espere',
                                icon: 'info',
                                allowOutsideClick: false,
                                showConfirmButton: false,
                                didOpen: () => Swal.showLoading()
                            });
                        }
                    })
                    .done(function(res) {
                        Swal.fire({
                            target: document.getElementById('ModalModificarObligacion'),
                            icon: 'success',
                            title: 'Éxito',
                            text: res.message || 'Actualizado correctamente',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        }).then(() => {
                            $('#ModalModificarObligacion').modal('hide');
                            if (typeof table !== 'undefined') {
                                table.ajax.reload(null,
                                    false
                                ); // refresca la grilla principal sin resetear paginación
                            }
                        });
                    })
                    .fail(function(xhr) {
                        const json = xhr.responseJSON || {};
                        Swal.fire({
                            target: document.getElementById('ModalModificarObligacion'),
                            icon: 'error',
                            title: 'Error',
                            text: (json.message || 'No se pudo actualizar la obligación'),
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    });
            });


            // URL plantilla (evita el ':id' crudo)
            const delUrlTmpl = "{{ route('admin.eliminar_obligacion_establecimiento', ['id' => '__ID__']) }}";

            $(document).on('click', '.delete-obligacion', async function() {
                const id = $(this).data('id');
                const go = await Swal.fire({
                    title: '¿Eliminar obligación?',
                    text: 'Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false,
                });
                if (!go.isConfirmed) return;

                Swal.fire({
                    title: 'Eliminando...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: delUrlTmpl.replace('__ID__', id),
                        type: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                    })
                    .done((res) => {
                        Swal.close();
                        Swal.fire({
                            icon: 'success',
                            title: 'Listo',
                            text: res.message,
                            timer: 1400,
                            showConfirmButton: false
                        });

                        // ✅ SOLO recarga la tabla principal si es server-side
                        if (window.table && typeof table.ajax === 'function') {
                            table.ajax.reload(null, false);
                        }

                        // ♻️ Si el modal está abierto, re-carga su listado pero SIN ajax.reload()
                        if ($('#ModalObligacion').is(':visible')) {
                            const entId = $('#entidad').val();
                            if (entId && entId !== '-1') {
                                const url =
                                    "{{ route('admin.entidades.obligaciones', ['id' => '__ID__']) }}"
                                    .replace('__ID__', entId);
                                $.getJSON(url).done(function(res2) {
                                    const rows = (res2.items || []).map(it => ({
                                        obligacion: it.obligacion,
                                        tiempo_presentacion: it
                                            .tiempo_presentacion,
                                        tipo_presentacion: it.tipo_presentacion,
                                        btn: `<button type="button" class="btn btn-sm btn-success pick-oblig"
                                                  data-id="${it.id}"
                                                  data-obl="${$('<div>').text(it.obligacion||'').html()}"
                                                  data-tiempo-id="${it.id_tiempo_presentacion}"
                                                  data-tipo-id="${it.id_tipo_presentacion}">
                                                  Elegir
                                             </button>`
                                    }));
                                    tableObligaciones.clear().rows.add(rows)
                                        .draw(); // ← sin ajax.reload()
                                });
                            } else {
                                tableObligaciones.clear().draw();
                            }
                        }
                        // Recarga con timestamp para evitar cache
                        window.location.href = window.location.href.split('?')[0] +
                            '?noCache=' + new Date().getTime();
                    })
                    .fail((xhr) => {
                        Swal.close();
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr
                            .responseJSON.message : 'No se pudo eliminar.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg
                        });
                    });
            });



            // Mostrar info (robusto, con normalización de fechas y fallbacks)
            $(document).on('click', '#btn-more-info', function() {
                // Fuente de datos con fallback y parseo si viniera como string JSON
                let data = window.establecimiento_camara_selected || {};
                try {
                    if (typeof data === 'string' && (data.trim().startsWith('{') || data.trim().startsWith(
                            '['))) {
                        data = JSON.parse(data);
                    }
                } catch (e) {
                    console.warn('No se pudo parsear establecimiento_camara_selected como JSON:', e);
                    data = {};
                }

                const camaraLogInsert = (data && typeof data === 'object' && data.insert) || {};
                const camaraLogUpdate = Array.isArray(data && data.update) ? data.update : [];

                // Último update o defaults
                const lastItem = camaraLogUpdate.length ?
                    camaraLogUpdate[camaraLogUpdate.length - 1] : {
                        created_at: null,
                        user: {
                            name: 'N/A'
                        }
                    };

                // Normaliza "YYYY-MM-DD HH:mm:ss" -> "YYYY-MM-DDTHH:mm:ss"
                const normalizeDate = (value) => {
                    if (!value) return value;
                    if (value instanceof Date) return value;
                    if (typeof value === 'string') return value.includes('T') ? value : value.replace(
                        ' ', 'T');
                    return value;
                };

                // Formato de fechas (es-EC, America/Guayaquil)
                const formatDateTime = (value) => {
                    if (!value) return 'No hay modificaciones';
                    const v = normalizeDate(value);
                    const d = (v instanceof Date) ? v : new Date(v);
                    if (isNaN(d.getTime())) return 'Fecha inválida';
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

                const formattedCreatedAt = formatDateTime(camaraLogInsert.created_at);
                const formattedUpdatedAt = formatDateTime(lastItem.created_at);

                const insertUserName = camaraLogInsert?.user?.name ?? 'N/A';
                const updateUserName = lastItem?.user?.name ?? (formattedUpdatedAt ===
                    'No hay modificaciones' ? 'N/A' : 'N/A');

                Swal.fire({
                    title: 'Información adicional',
                    html: `
      <div class="container">
        <div class="row">
          <div class="col-12">
            <h5><strong>Creación</strong></h5>
            <p><strong>Usuario:</strong> ${insertUserName}</p>
            <p><strong>Fecha de creación:</strong> ${formattedCreatedAt}</p>
          </div>
        </div>
        <div class="row mt-2">
          <div class="col-12">
            <h5><strong>Última modificación</strong></h5>
            <p><strong>Usuario:</strong> ${updateUserName}</p>
            <p><strong>Fecha de modificación:</strong> ${formattedUpdatedAt}</p>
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


        });
    </script>
@endsection
