<script>
    $(function() {

        /*----------------------------------------------------
                 EVENTO AJAX PARA ELIMINAR UNA CAMARA
                 ACTUALMENTE NO ESTA OPERATIVO YA QUE
                 NO TENEMOS BOTON DE ELIMINAR EN EL FRONT
        ----------------------------------------------------*/

        // Instancia del DataTable
        const dt = $('#dataTable').DataTable();

        // Delegación: el contenido se dibuja dinámicamente
        $(document).on('click', '.btn-eliminar', async function() {
            const $btn = $(this);
            const id = $btn.data('id');

            // Confirmación
            const {
                isConfirmed
            } = await Swal.fire({
                icon: 'warning',
                title: 'Eliminar registro',
                html: 'Esta acción no se puede deshacer. ¿Deseas continuar?',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                focusCancel: true,
                allowOutsideClick: false
            });
            if (!isConfirmed) return;

            // Bloquear botón para evitar doble click
            $btn.prop('disabled', true);

            // Loader (sin await)
            Swal.fire({
                title: 'Eliminando...',
                text: 'Por favor espere',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                    url: "{{ route('admin.eliminar_camara', ':id') }}".replace(':id', id),
                    type: "POST",
                    dataType: "json",
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    timeout: 20000
                })
                .done(async function(res) {
                    Swal.close();

                    // Normaliza respuesta
                    if (typeof res === 'string') {
                        try {
                            res = JSON.parse(res);
                        } catch {
                            res = {
                                success: false,
                                message: res
                            };
                        }
                    }

                    const ok = !!res.success;
                    await Swal.fire({
                        icon: ok ? 'success' : 'warning',
                        title: ok ? 'Eliminado' : 'Atención',
                        text: res.message || (ok ? 'Registro eliminado.' :
                            'No se pudo eliminar.'),
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });

                    if (ok) {
                        // Recarga DataTable sin resetear paginación
                        dt.ajax.reload(null, false);
                    }
                })
                .fail(async function(xhr) {
                    Swal.close();
                    let msg = 'Error eliminando el registro.';
                    if (xhr.status === 404) msg = xhr.responseJSON?.error ||
                        'Cámara no encontrada.';
                    else if (xhr.status === 409) msg = xhr.responseJSON?.error ||
                        'No se puede eliminar por dependencias.';
                    else if (xhr.responseJSON?.error) msg = xhr.responseJSON.error;
                    else if (xhr.responseText) {
                        try {
                            msg = JSON.parse(xhr.responseText).error || xhr.responseText;
                        } catch {
                            msg = xhr.responseText;
                        }
                    }

                    await Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                })
                .always(function() {
                    $btn.prop('disabled', false);
                });
        });
    });
</script>
