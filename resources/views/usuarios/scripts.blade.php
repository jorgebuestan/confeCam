<script>
    // CSRF para todas las peticiones
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    // CREAR USUARIO
    $('#createUserForm').on('submit', function(e) {
        e.preventDefault();

        $.ajax({
            url: '{{ route('usuarios.store') }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                $('#createModal').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Usuario creado',
                    text: response.message,
                    confirmButtonText: 'Aceptar'
                }).then(() => location.reload());
            },
            error: function(xhr) {
                const errors = xhr.responseJSON?.errors;
                if (errors) {
                    const messages = Object.values(errors).flat().join('<br>');
                    Swal.fire({
                        icon: 'error',
                        title: 'Errores de validación',
                        html: messages
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo crear el usuario.'
                    });
                }
            }
        });
    });

    // CARGAR DATOS EN MODAL DE EDICIÓN
    $('#editModal').on('show.bs.modal', function(event) {
        const button = $(event.relatedTarget);
        $(this).find('#editUserId').val(button.data('id'));
        $(this).find('#editName').val(button.data('name'));
        $(this).find('#editEmail').val(button.data('email'));
        $(this).find('#editUsername').val(button.data('username'));
        $(this).find('#editRole').val(button.data('role'));
    });

    // EDITAR USUARIO
    $('#editUserForm').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const userId = $('#editUserId').val();
        const selectedRole = $('#editRol').val(); // Asegúrate que tu select de rol tenga id="editRol"
        const originalRole = $('#editRol option:selected').data('original'); // opcional si usas esta lógica

        const formData = form.serialize() + '&_method=PUT';

        // Si el usuario está editando su propio rol, confirmamos primero
        if (parseInt(userId) === AUTENTICATED_USER_ID) {
            $('#editModal').modal('hide');
            Swal.fire({
                title: '¿Estás seguro?',
                text: 'Estás a punto de cambiar tu propio rol. Esto puede afectar tus permisos de inmediato.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, cambiar rol',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    enviarFormulario();
                }
            });
        } else {
            // No es el mismo usuario, continúa sin confirmar
            enviarFormulario();
        }

        function enviarFormulario() {
            $.ajax({
                url: `/usuarios/${userId}`,
                method: 'POST',
                data: formData,
                success: function(response) {
                    $('#editModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Usuario actualizado',
                        text: response.message,
                        confirmButtonText: 'Aceptar'
                    }).then(() => location.reload());
                },
                error: function(xhr) {
                    const errors = xhr.responseJSON?.errors;

                    if (xhr.status === 403 && xhr.responseJSON?.message) {
                        $('#editModal').modal('hide');
                        Swal.fire({
                            icon: 'warning',
                            title: 'Acción no permitida',
                            text: xhr.responseJSON.message
                        });
                    } else if (errors) {
                        const messages = Object.values(errors).flat().join('<br>');
                        Swal.fire({
                            icon: 'error',
                            title: 'Errores de validación',
                            html: messages
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'No se pudo actualizar el usuario.'
                        });
                    }
                }
            });
        }
    });


    // ELIMINAR USUARIO
    // ELIMINAR USUARIO
    $(document).on('click', '.delete-user', function() {
        const userId = $(this).data('id');

        // Mensaje adicional si el usuario intenta eliminarse a sí mismo
        const mensajeExtra = (userId == currentUserId) ?
            '\n\nEstás intentando eliminar tu propio usuario. Serás desconectado si lo haces.' :
            '';

        Swal.fire({
            title: '¿Estás seguro?',
            text: 'Esta acción no se puede deshacer.' + mensajeExtra,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/usuarios/${userId}`,
                    method: 'POST',
                    data: {
                        _method: 'DELETE'
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Usuario eliminado',
                            text: response.message,
                            confirmButtonText: 'Aceptar'
                        }).then(() => location.reload());
                    },
                    error: function(xhr) {
                        if (xhr.status === 403) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Acción no permitida',
                                text: xhr.responseJSON.message
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'No se pudo eliminar el usuario.'
                            });
                        }
                    }
                });
            }
        });
    });
</script>
