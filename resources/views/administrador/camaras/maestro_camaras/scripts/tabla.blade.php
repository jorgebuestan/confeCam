<script>
    $(document).ready(function() {
        let camara_selected = null;
        let camaras = [];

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
            processing: false,
            serverSide: true,
            ajax: {
                url: "{{ route('admin.obtener_listado_camaras') }}",
                type: "GET",
                data: function(d) {
                    d.start = d.start || 0;
                    d.length = d.length || 10;
                    d.estado = $('#estado_camara').val();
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
                    camaras = response.responseJSON.data;
                    Swal.close();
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

        $('#estado_camara').change(function() {
            Swal.fire({
                title: 'Cargando',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading()
                }
            });
            table.ajax.reload();
        });

        // Evento para recargar el DataTable cuando cambia el valor del select de localidad
        $('#localidad').on('change', function() {
            table.ajax.reload();
        });
    });
</script>
