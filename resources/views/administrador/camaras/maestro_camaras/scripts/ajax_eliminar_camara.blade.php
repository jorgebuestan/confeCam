<script>
    $(document).on('click', '.delete-camara', async function() {
        var button = $(this);
        var camaraId = button.data('id');

        const result = await Swal.fire({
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
                url: "{{ route('admin.eliminar_camara', ':id') }}".replace(':id', camaraId),
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    Swal.close();
                    Swal.fire({
                        icon: 'success',
                        title: 'Éxito',
                        text: 'Registro eliminado correctamente.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        location.reload();
                    });
                },
                error: function(xhr, status, error) {
                    console.error(xhr.responseText);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Hubo un problema al eliminar el Registro.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                }
            });
        } else {
            console.log('Eliminación cancelada por el usuario.');
        }
    });
</script>
