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

    $('#editModal').on('show.bs.modal', function(event) {
        const button = $(event.relatedTarget);
        const modal = $(this);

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
    $('#editUserForm').on('submit', function(e) {
        e.preventDefault();

        const form = $(this);
        const userId = $('#editUserId').val();
        const formData = form.serialize() + '&_method=PUT';

        // Oculta el modal antes de mostrar la confirmación
        $('#editModal').modal('hide');

        // Espera a que se oculte completamente el modal (animación)
        setTimeout(() => {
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
                    })
                }
            });
        }, 300); // espera que termine animación del modal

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

    // Inicializar DataTable
    $(document).ready(function() {
        const $sel = $('#camara_id');
        const params = new URLSearchParams(location.search);
        const camParam = params.get('camara_id'); // puede ser null
        // Vacía al inicio si existe selector y NO hay camara elegida o es -1
        const startEmpty = $sel.length && (camParam === null || camParam === '' || camParam === '-1');
        console.log('[usuarios] startEmpty=', startEmpty, ' camara_id=', camParam);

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
            // Si hay selector con placeholder, NO se guarda estado (evita que se “reclonen” filas previas)
            stateSave: !startEmpty,
            stateDuration: 60 * 60
        });

        // Si el selector está en “Seleccione…”, mostramos la tabla VACÍA
        if (startEmpty) {
            dt.clear().draw();
            $('#usuarios-table tbody').html(
                '<tr><td colspan="99" class="text-center text-muted">Seleccione una cámara para cargar usuarios</td></tr>'
            );
        }

        // Si más adelante cambias a carga por AJAX, aquí recargarías:
        // $sel.on('change', () => dt.ajax.reload());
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
