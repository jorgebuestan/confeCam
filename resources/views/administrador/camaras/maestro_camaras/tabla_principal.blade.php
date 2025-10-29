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
        @can('Camaras - Mantenimientos - Ver')
            <div class="col-lg-12">
                <section class="card" id="w3">
                    <header class="card-header">
                        <h2 class="card-title">Gestión de Cámaras</h2>
                    </header>
                    <div class="card-body">
                        @php
                            $u = auth()->user();

                            // Calcula localmente (aunque el controlador no envíe la bandera)
                            $canSeeAllLocal = isset($canSeeAll)
                                ? (bool) $canSeeAll
                                : $u->hasRole('Superadministrador') || $u->can('Camaras - Modulo - Ver Todas');

                            $selectedCamaraId = $selectedCamaraId ?? 0;

                            // Nombre de la cámara del usuario (si no puede ver todas)
                            $camaraNombre = optional($u->camara)->razon_social ?? 'N/D';
                        @endphp

                        <div class="row g-3 align-items-end mb-3">
                            {{-- Botón Agregar --}}
                            <div class="col-auto">
                                @can('Camaras - Mantenimientos - Crear')
                                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ModalCamara">
                                        Agregar Nuevo Registro
                                    </button>
                                @endcan
                            </div>

                            @if ($canSeeAllLocal)
                                {{-- Selector de Cámara (solo Super/Ver Todas) --}}
                                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                    <label for="id_camara" class="form-label mb-1">Tipo de Institución</label>
                                    <select id="id_camara" name="id_camara" class="form-select">
                                        <option value="0" @selected((int) $selectedCamaraId === 0)>Todas</option>
                                        @foreach ($camarasSelect ?? [] as $id => $label)
                                            <option value="{{ $id }}" @selected((int) $selectedCamaraId === (int) $id)>
                                                {{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Selector de Estado (solo cuando puede ver todas) --}}
                                <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                                    <label for="estado_camara" class="form-label mb-1">Estado</label>
                                    <select id="estado_camara" name="estado_camara" class="form-select">
                                        <option value="all01" selected>Todos</option>
                                        <option value="only1">Afiliados</option>
                                        <option value="only0">Desafiliados</option>
                                    </select>
                                </div>
                            @else
                                {{-- Badge de cámara (cuando NO puede ver todas) --}}
                                <div class="col-12 col-md-auto">
                                    <span class="badge rounded-pill bg-warning text-dark px-3 py-2 fs-6 badge-camara">
                                        Cámara: {{ $camaraNombre }}
                                    </span>
                                </div>
                            @endif
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                &nbsp;
                            </div>
                        </div>
                        <div class="row">
                            <div class="col">
                                <section class="card">
                                    <header class="card-header">
                                        <h2 class="card-title">Listado de Cámaras Registradas</h2>
                                    </header>
                                    <div class="card-body overflow-x-auto max-w-full">
                                        <table class="table table-bordered table-striped mb-0" id="dataTable">
                                            <thead>
                                                <tr>
                                                    <th>FECHA DE INSCRIPCIÓN/AFILIACIÓN</th>
                                                    <th>RUC</th>
                                                    <th>RAZÓN SOCIAL</th>
                                                    <th>REPRESENTANTE LEGAL</th>
                                                    <th>CÉDULA REP. LEGAL</th>
                                                    <th>ESTADO</th>
                                                    <th>FECHA DESAFILIACIÓN</th>
                                                    <th>MOTIVO DESAFILIACIÓN</th>
                                                    <th>ACCIONES</th>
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
        @endcan
    </div>
</div>

@push('styles')
    <style>
        .badge-camara {
            font-size: 1rem;
            /* un poco más grande */
            padding: .55rem .85rem;
            /* más área */
        }
    </style>
@endpush

@push('scripts')
    <script>
        /*---------------------------------------*
         *                                        *
         *                                        *
         *      CARGA Y GESTIÓN DE DATATABLE      *
         *                                        *
         *                                        *
         *----------------------------------------*/
        $(document).ready(function() {
            let camara_selected = null;
            let camaras = [];

            const showLoading = () => {
                Swal.fire({
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading()
                    }
                });
            };
            const hideLoading = () => Swal.close();

            showLoading();

            var table = $('#dataTable').DataTable({
                destroy: true,
                processing: false, // usa el propio loader (Swal)
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.obtener_listado_camaras') }}",
                    type: "GET",
                    data: function(d) {
                        d.start = d.start || 0;
                        d.length = d.length || 10;
                        d.estado = $('#estado_camara').val();
                        // Filtro por cámara (si el select no existe, va 0)
                        d.id_camara = $('#id_camara').val() || 0;
                    },
                    error: function(error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: error.responseJSON?.error || "Error al cargar los datos.",
                        });
                        console.error("Error al cargar los datos: ", error);
                    },
                    complete: function(response) {
                        camaras = response.responseJSON?.data || [];
                        hideLoading();
                    },
                },
                pageLength: 10,
                columns: [{
                        data: 'fecha_ingreso',
                        width: '3%'
                    },
                    {
                        data: 'ruc',
                        width: '5%'
                    },
                    {
                        data: 'razon_social',
                        width: '30%'
                    },
                    {
                        data: 'representante_legal',
                        width: '25%'
                    },
                    {
                        data: 'cedula_representante_legal',
                        width: '15%'
                    },
                    {
                        data: 'estado',
                        width: '4%'
                    },
                    {
                        data: 'fecha_desafiliacion',
                        width: '3%'
                    },
                    {
                        data: 'motivo_desafiliacion',
                        width: '10%'
                    },
                    {
                        data: 'btn',
                        width: '10%'
                    }
                ],
                order: [
                    [0, "asc"]
                ],
                createdRow: function(row, data, dataIndex) {
                    $(row).find(".truncate").attr("title", $(row).find(".truncate").text());
                    $(row).find(".truncate2").attr("title", $(row).find(".truncate2").text());
                }
            });

            // Filtro: Estado
            $('#estado_camara').on('change', function() {
                showLoading();
                table.ajax.reload();
            });

            // Filtro: Cámara (selector visible solo para Superadmin / “Ver Todas”)
            // Aunque no exista el select, este listener no rompe nada.
            $('#id_camara').on('change', function() {
                showLoading();
                table.ajax.reload();
            });
        });
    </script>


    <script>
        /*---------------------------------------*
         *                                        *
         *                                        *
         *          FLUJO DE AFILIACION Y         *
         *         DESAFILIACION DE CAMARA        *
         *                                        *
         *                                        *
         *----------------------------------------*/


        $(document).ready(function() {

            $(document).on('click', '.desafiliar-camara', async function() {
                var button = $(this);
                var camaraId = button.data('id');

                const {
                    value: {
                        motivo,
                        fechaDesafiliacion
                    }
                } = await Swal.fire({
                    title: '¿Está seguro de desafiliar la Cámara?',
                    text: "Indíquenos el motivo de la desafiliación y la fecha",
                    html: ` 
                        <div class="row">
                            <div class="col-6"> 
                                <b>Fecha Desafiliación: </b>
                            </div>
                            <div class="col-6"> 
                                <input type="text" class="form-control" name="swal-fecha" id="swal-fecha" placeholder="Fecha de Desafiliación">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                &nbsp;
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12"> 
                                <textarea id="swal-motivo" class="form-control" rows="3" data-plugin-maxlength maxlength="140" placeholder="Motivo de la desafiliación" style="text-transform: uppercase;"></textarea>
                            </div>
                        </div>
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false,
                    didOpen: () => {
                        // Inicializar el datepicker después de que se ha abierto el modal de SweetAlert
                        $('#swal-fecha').datepicker({
                            format: 'yyyy-mm-dd', // Formato de fecha
                            autoclose: true, // Cerrar el picker después de seleccionar una fecha
                            todayHighlight: true // Resaltar el día de hoy
                        });
                    },
                    preConfirm: () => {
                        const motivo = document.getElementById('swal-motivo').value;
                        const fechaDesafiliacion = document.getElementById('swal-fecha')
                            .value;
                        return {
                            motivo,
                            fechaDesafiliacion
                        };
                    }
                });

                if (motivo && fechaDesafiliacion) {
                    Swal.fire({
                        title: 'Cargando',
                        text: 'Por favor espere',
                        icon: 'info',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading()
                        }
                    });
                    $.ajax({
                        url: "{{ route('admin.desafiliar_camara') }}",
                        type: "POST",
                        data: {
                            camara_id: camaraId,
                            motivo: motivo.toUpperCase(),
                            fecha_desafiliacion: fechaDesafiliacion.toUpperCase(),
                            _token: '{{ csrf_token() }}'
                        },
                    }).done(async function(response) {
                        Swal.close();
                        await Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: response.message,
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                        });
                        // Recarga con timestamp para evitar cache
                        window.location.href = window.location.href.split('?')[0] +
                            '?noCache=' + new Date().getTime();
                    }).fail(function(error) {
                        Swal.close();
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
                } else {
                    // El usuario canceló la eliminación
                    console.log('Eliminación cancelada por el usuario.');
                    if (!motivo) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Motivo requerido',
                            text: 'Por favor, ingrese un motivo para la desafiliación.',
                            confirmButtonText: 'Aceptar'
                        });
                    }
                    if (!fechaDesafiliacion) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Fecha requerida',
                            text: 'Por favor, ingrese una fecha de desafiliación.',
                            confirmButtonText: 'Aceptar'
                        });
                    }
                }
            });

            $(document).on('click', '.reafiliar-camara', async function() {
                var button = $(this);
                var camaraId = button.data('id');

                var result = await Swal.fire({
                    title: '¿Está seguro de reafiliar al Socio?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false,
                });

                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Cargando',
                        text: 'Por favor espere',
                        icon: 'info',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading()
                        }
                    });
                    $.ajax({
                        url: "{{ route('admin.reafiliar_camara') }}",
                        type: "POST",
                        data: {
                            camara_id: camaraId,
                            _token: '{{ csrf_token() }}'
                        },
                    }).done(async function(response) {
                        Swal.close();
                        await Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: response.message,
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                        });
                        // Recarga con timestamp para evitar cache
                        window.location.href = window.location.href.split('?')[0] +
                            '?noCache=' + new Date().getTime();
                    }).fail(function(error) {
                        Swal.close();
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: error.responseJSON?.message ||
                                "Error al reafiliar la cámara.",
                        }).then((result) => {
                            if (result.isConfirmed) {
                                console.error("Error al cargar los datos: ", error);
                            }
                        });
                        return;
                    });
                } else {
                    // El usuario canceló la eliminación
                    console.log('Eliminación cancelada por el usuario.');
                }
            });


        });
    </script>
@endpush
