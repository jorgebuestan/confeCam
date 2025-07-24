<script>
    // Agregar token CSRF a todas las peticiones AJAX
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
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
                let errors = xhr.responseJSON?.errors;
                if (errors) {
                    let messages = Object.values(errors).flat().join('<br>');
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
        let button = $(event.relatedTarget);
        let modal = $(this);

        modal.find('#editUserId').val(button.data('id'));
        modal.find('#editName').val(button.data('name'));
        modal.find('#editEmail').val(button.data('email'));
        modal.find('#editUsername').val(button.data('username'));

        // ✅ Establecer el valor del select del rol
        modal.find('#editRole').val(button.data('role'));
    });

    // ACTUALIZAR USUARIO
    $('#editUserForm').on('submit', function(e) {
        e.preventDefault();
        let userId = $('#editUserId').val();

        $.ajax({
            url: '/usuarios/' + userId,
            method: 'POST',
            data: $(this).serialize() + '&_method=PUT',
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
                let errors = xhr.responseJSON?.errors;
                if (errors) {
                    let messages = Object.values(errors).flat().join('<br>');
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
    });

    // ELIMINAR USUARIO
    $('.delete-user').on('click', function() {
        let userId = $(this).data('id');

        Swal.fire({
            title: '¿Estás seguro?',
            text: "Esta acción no se puede deshacer",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/usuarios/' + userId,
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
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
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'No se pudo eliminar el usuario.'
                        });
                    }
                });
            }
        });
    });
</script>
