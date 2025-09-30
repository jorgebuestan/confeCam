<script>
    $(document).ready(function() {
        // CSRF para todas las peticiones
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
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

    $(document).on('click', '[data-bs-target="#editModal"]', function(event) {
        const button = $(this);
        const modal = $('#editModal');

        const userId = button.data('id');
        const userName = button.data('name');
        const userEmail = button.data('email');
        const userUsername = button.data('username');
        const userRole = button.data('role');
        const isSelf = button.data('is-self') === 1 || button.data('is-self') === '1';

        modal.find('#editUserId').val(userId);
        modal.find('#editName').val(userName);
        modal.find('#editEmail').val(userEmail);
        modal.find('#editUsername').val(userUsername);

        const roleSelect = modal.find('#editRole');
        const hiddenRoleInput = modal.find('#editHiddenRole');

        // Limpiar select antes de rellenar
        roleSelect.empty();

        if (isSelf) {
            // Si se edita a sí mismo, solo mostrar su rol y desactivar el select
            roleSelect.append(new Option(userRole, userRole, true, true));
            roleSelect.prop('disabled', true);

            // Asegurar que el valor se envíe
            if (hiddenRoleInput.length === 0) {
                modal.find('form').append(
                    `<input type="hidden" id="editHiddenRole" name="rol" value="${userRole}">`);
            } else {
                hiddenRoleInput.val(userRole);
            }
        } else {
            // Si se edita a otro usuario, cargar todos los roles disponibles
            const availableRoles = window.availableRoles || [];

            availableRoles.forEach(role => {
                const isSelected = (role === userRole);
                roleSelect.append(new Option(role, role, isSelected, isSelected));
            });

            roleSelect.prop('disabled', false);

            // Eliminar campo oculto si existe
            if (hiddenRoleInput.length > 0) {
                hiddenRoleInput.remove();
            }
        }
    });

    // EDITAR USUARIO
    // EDITAR USUARIO
    $('#editUserForm').on('submit', function(e) {
        e.preventDefault();

        const form = $(this);
        const userId = $('#editUserId').val();
        const formData = form.serialize() + '&_method=PUT';

        // Escuchar cuando el modal haya terminado de cerrarse
        $('#editModal').one('hidden.bs.modal', function() {
            Swal.fire({
                title: '¿Deseas guardar los cambios?',
                text: 'Se actualizará la información del usuario.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, guardar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    enviarFormulario();
                } else {
                    Swal.fire({
                        title: 'Cambios descartados',
                        text: 'No se guardaron los cambios realizados.',
                        icon: 'info',
                        confirmButtonText: 'Aceptar'
                    });
                }
            });
        });

        // Ocultar el modal (esto dispara el evento `hidden.bs.modal`)
        $('#editModal').modal('hide');

        // AJAX aquí dentro se mantiene igual
        function enviarFormulario() {
            $.ajax({
                url: `/usuarios/${userId}`,
                method: 'POST',
                data: formData,
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Usuario actualizado',
                        text: response.message,
                        confirmButtonText: 'Aceptar'
                    }).then(() => location.reload());
                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                    const errors = xhr.responseJSON?.errors;

                    if (xhr.status === 403 && xhr.responseJSON?.message) {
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
    $(document).on('click', '.delete-user', function() {
        const userId = $(this).data('id');

        // Oculta cualquier modal abierto (por si el botón está en uno)
        $('.modal').modal('hide');

        setTimeout(() => {
            Swal.fire({
                title: '¿Estás seguro?',
                text: 'Esta acción no se puede deshacer.',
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
        }, 300); // Espera a que se oculte el modal (si hay alguno)
    });

    // Inicializar DataTable y select2
    $(document).ready(function() {
        const $sel = $('#camara_id');
        const hasSelector = $sel.length > 0;
        const params = new URLSearchParams(location.search);
        const camParam = params.get('camara_id'); // puede ser null o ''
        const startEmpty = camParam === null || camParam === '';
        console.log('[usuarios] startEmpty=', startEmpty, ' camara_id=', camParam);
        console.log('[usuarios] hasSelector=', hasSelector, 'startEmpty=', startEmpty);

        // Inicializa Select2 solo si el selector existe
        if (hasSelector) {
            $sel.select2({
                placeholder: 'Seleccione una cámara',
                allowClear: true,
                width: 'resolve'
            });
        }

        if (startEmpty && hasSelector) {
            console.warn('[DataTable] No se inicializa porque no se ha seleccionado cámara.');
            return;
        }

        const dt = $('#usuarios-table').DataTable({
            language: {
                lengthMenu: 'Mostrar _MENU_ registros',
                zeroRecords: 'No se encontraron resultados',
                info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                infoEmpty: 'Mostrando 0 a 0 de 0 registros',
                infoFiltered: '(filtrado de _MAX_ registros)',
                search: 'Buscar:',
                paginate: {
                    first: 'Primero',
                    last: 'Último',
                    next: 'Siguiente',
                    previous: 'Anterior'
                },
                processing: 'Procesando...'
            },
            pageLength: 10,
            lengthMenu: [5, 10, 25, 50],
            responsive: true,
            order: [
                [0, 'asc']
            ],
            columnDefs: [{
                orderable: false,
                targets: -1
            }],
            stateSave: hasSelector && !startEmpty,
            stateDuration: 60 * 60
        });

        // Solo ejecuta la limpieza de tabla si hay selector y está vacío
        if (hasSelector && startEmpty) {
            // Eliminar listener antiguo (opcional)
            $sel.off('change');

            // Resetear el select y volver a activar el envío automático
            $sel.val('').trigger('change');

            $sel.on('change', function() {
                this.form.submit();
            });

            // Limpia la tabla
            dt.clear().draw();
            $('#usuarios-table tbody').html(
                '<tr><td colspan="5" class="text-center text-muted">Seleccione una cámara para cargar usuarios</td></tr>'
            );
        }
    });

    // Validación del RUC en el campo de username
    // En el modal de creación
    console.log('[usuarios] scripts cargados');

    $(document).on('shown.bs.modal', '#createModal', function() {
        console.log('[createModal] shown');
        const $i = $('#createUsername');
        $i.trigger('input').trigger('focus');
    });

    $(document).on('input', '#createUsername', function() {
        console.log('[createUsername] input:', this.value);

        const limpio = this.value.replace(/\D/g, '').slice(0, 10);
        if (this.value !== limpio) this.value = limpio;

        const ok = /^\d{10}$/.test(this.value);
        $('#createUsernameError').toggle(!ok);
        this.classList.toggle('is-invalid', !ok && this.value.length > 0);
    });

    //Validación del RUC en el campo de username
    // En el modal de edición
    // Al abrir el modal de edición, valida estado inicial y enfoca
    $(document).on('shown.bs.modal', '#editModal', function() {
        const $i = $('#editUsername');
        $i.trigger('input').trigger('focus');
    });

    // Mientras escribe en el username (editar)
    $(document).on('input', '#editUsername', function() {
        const limpio = this.value.replace(/\D/g, '').slice(0, 10);
        if (this.value !== limpio) this.value = limpio;

        const ok = /^\d{10}$/.test(this.value);
        $('#editUsernameError').toggleClass('d-none', ok);
        this.classList.toggle('is-invalid', !ok && this.value.length > 0);
    });

    // Lógica para hacer que el campo Cámara sea obligatorio o no según el rol
    // Solo si el usuario actual es Superadmin y el rol es Consultor, no es obligatorio
    document.addEventListener('DOMContentLoaded', function() {
        const isSuper = {!! $isSuper ? 'true' : 'false' !!};
        const $role = document.getElementById('createRole');
        const $camara = document.getElementById('createCamara');

        function toggleCamaraRequired() {
            const rol = ($role.value || '').toLowerCase();
            const relax = isSuper && rol === 'consultor'; // único caso en el que NO es obligatoria
            if ($camara) {
                $camara.required = !relax;
            }
            console.log(
                `[createUser] toggleCamaraRequired: rol='${rol}' relax=${relax} required=${$camara?.required}`
            );
        }

        // Al cargar y cada vez que cambia el rol
        toggleCamaraRequired();
        $role.addEventListener('change', toggleCamaraRequired);
    });
</script>
