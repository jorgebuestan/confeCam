<script>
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
                    table.ajax.reload(null, false);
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
                    table.ajax.reload(null, false);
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
