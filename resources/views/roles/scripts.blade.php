<script>
    // Configurar CSRF token para todas las peticiones AJAX
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    // Crear rol
    $('#formCrearRol').submit(function(e) {
        e.preventDefault();

        let data = {
            nombre: $('#nombreCrear').val()
        };

        $.post("{{ route('roles.store') }}", data)
            .done(function(response) {
                Swal.fire('Éxito', 'Rol creado correctamente', 'success')
                    .then(() => location.reload());
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Error al crear rol', 'error');
            });
    });

    // Abrir modal editar con datos
    $('.btn-editar').click(function() {
        const id = $(this).data('id');
        const nombre = $(this).data('nombre');
        $('#editId').val(id);
        $('#nombreEditar').val(nombre);
        $('#editModal').modal('show');
    });

    // Editar rol
    $('#formEditarRol').submit(function(e) {
        e.preventDefault();

        const id = $('#editId').val();
        const data = {
            nombre: $('#nombreEditar').val(),
            _method: 'PUT'
        };

        $.ajax({
            url: `/roles/${id}`,
            type: 'POST',
            data: data,
            success: function() {
                Swal.fire('Éxito', 'Rol actualizado correctamente', 'success')
                    .then(() => location.reload());
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Error al actualizar rol', 'error');
            }
        });
    });

    // Eliminar rol
    $('.btn-eliminar').click(function() {
        const id = $(this).data('id');

        Swal.fire({
            title: '¿Estás seguro?',
            text: "Esta acción no se puede deshacer.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/roles/${id}`,
                    type: 'POST',
                    data: {
                        _method: 'DELETE'
                    },
                    success: function() {
                        Swal.fire('Eliminado', 'Rol eliminado correctamente', 'success')
                            .then(() => location.reload());
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message ||
                            'No se pudo eliminar el rol', 'error');
                    }
                });
            }
        });
    });

    // Asignar permisos
    $('.permiso-checkbox').change(function() {
        const rolId = $(this).data('rol-id');
        const permiso = $(this).data('permiso');

        $.post(`/roles/${rolId}/asignar-permisos`, {
                permiso: permiso,
                asignado: $(this).is(':checked')
            })
            .done(function() {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Permiso actualizado',
                    showConfirmButton: false,
                    timer: 1500
                });
            })
            .fail(function() {
                Swal.fire('Error', 'No se pudo actualizar el permiso', 'error');
            });
    });
</script>
