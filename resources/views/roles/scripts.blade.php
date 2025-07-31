<script>
    $(document).ready(function() {

        // ABRIR MODAL DE CREACIÓN
        $('#createRoleForm').on('submit', function(e) {
            e.preventDefault();

            const form = $(this);
            const url = form.attr('action');
            const data = form.serialize();

            $.ajax({
                type: 'POST',
                url: url,
                data: data,
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Rol creado',
                        text: 'El nuevo rol ha sido creado correctamente.',
                        timer: 2000,
                        showConfirmButton: false
                    });

                    $('#createRoleModal').modal('hide');
                    form.trigger('reset');

                    setTimeout(() => location.reload(), 1000);
                },
                error: function(xhr) {
                    const errores = xhr.responseJSON?.errors;

                    if (errores) {
                        const mensaje = Object.values(errores).map(e => `<li>${e}</li>`)
                            .join('');
                        Swal.fire({
                            icon: 'error',
                            title: 'Error de validación',
                            html: `<ul>${mensaje}</ul>`
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error al crear el rol',
                            text: xhr.responseJSON?.message ||
                                'Ha ocurrido un error inesperado.'
                        });
                    }
                }
            });
        });

        // ABRIR MODAL DE EDICIÓN
        $(document).on('click', '.edit-role-btn', function() {
            const roleId = $(this).data('id');
            const roleName = $(this).data('name');
            const permisos = $(this).data('permisos'); // array de nombres

            const form = $('#editRoleForm');
            form.find('input[name="id"]').val(roleId);
            form.find('input[name="nombre"]').val(roleName);
            form.find('input[type="checkbox"]').prop('checked', false);

            permisos.forEach(function(permiso) {
                form.find('input[type="checkbox"][value="' + permiso + '"]').prop('checked',
                    true);
            });

            form.attr('action', '{{ route('roles.update', ':id') }}'.replace(':id', roleId));
        });

        // GUARDAR CAMBIOS EN ROL
        $('#editRoleForm').on('submit', function(e) {
            e.preventDefault();

            const form = $(this);
            const roleId = form.find('input[name="id"]').val();
            const nombre = form.find('input[name="nombre"]').val();
            const permisosSeleccionados = [];

            form.find('input[name="permisos[]"]:checked').each(function() {
                permisosSeleccionados.push($(this).val());
            });

            // 1. ACTUALIZAR NOMBRE
            $.ajax({
                type: 'PUT',
                url: '{{ route('roles.update', ':id') }}'.replace(':id', roleId),
                data: {
                    _token: '{{ csrf_token() }}',
                    nombre: nombre
                },
                success: function() {
                    // 2. ACTUALIZAR PERMISOS
                    $.ajax({
                        type: 'POST',
                        url: '{{ route('roles.asignar_permisos', ':id') }}'.replace(
                            ':id', roleId),
                        data: {
                            _token: '{{ csrf_token() }}',
                            permisos: permisosSeleccionados
                        },
                        success: function() {
                            Swal.fire({
                                icon: 'success',
                                title: 'Rol actualizado',
                                text: 'Los cambios se guardaron correctamente.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                            $('#editRoleModal').modal('hide');
                            setTimeout(() => location.reload(), 1000);
                        },
                        error: function() {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error al asignar permisos',
                                text: 'Verifica los permisos enviados.'
                            });
                        }
                    });
                },
                error: function(xhr) {
                    let errores = xhr.responseJSON?.errors;
                    let mensaje = errores ?
                        Object.values(errores).map(e => `<li>${e}</li>`).join('') :
                        'Error inesperado al actualizar el nombre del rol.';

                    Swal.fire({
                        icon: 'error',
                        title: 'Error de validación',
                        html: `<ul>${mensaje}</ul>`
                    });
                }
            });
        });

        // ELIMINAR ROL
        $(document).on('click', '.delete-role-btn', function() {
            let roleId = $(this).data('id');

            Swal.fire({
                title: '¿Estás seguro?',
                text: 'Esta acción eliminará el rol de forma permanente.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: 'DELETE',
                        url: `/roles/${roleId}`,
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Rol eliminado',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            });

                            setTimeout(() => location.reload(), 1000);
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error al eliminar',
                                text: xhr.responseJSON?.message ||
                                    'Ha ocurrido un error inesperado.'
                            });
                        }
                    });
                }
            });
        });


    });

    const tarjetas = Array.from(document.querySelectorAll('.rol-card'));
    const contenedor = document.getElementById('contenedorRoles');
    const paginacion = document.getElementById('paginacionRoles');
    const buscador = document.getElementById('buscadorRoles');
    const selector = document.getElementById('selectPorPagina');

    let tarjetasPorPagina = parseInt(selector.value);
    let paginaActual = 1;

    function filtrarTarjetas() {
        const filtro = buscador.value.toLowerCase();
        return tarjetas.filter(card => {
            const contenido = card.innerText.toLowerCase();
            return contenido.includes(filtro);
        });
    }

    function mostrarPagina(pagina, tarjetasFiltradas) {
        const inicio = (pagina - 1) * tarjetasPorPagina;
        const fin = inicio + tarjetasPorPagina;

        tarjetas.forEach(t => t.style.display = 'none');
        tarjetasFiltradas.forEach((card, index) => {
            card.style.display = (index >= inicio && index < fin) ? 'block' : 'none';
        });

        generarControlesPaginacion(pagina, tarjetasFiltradas.length);
    }

    function generarControlesPaginacion(pagina, totalItems) {
        const totalPaginas = Math.ceil(totalItems / tarjetasPorPagina);
        paginacion.innerHTML = '';

        for (let i = 1; i <= totalPaginas; i++) {
            const li = document.createElement('li');
            li.classList.add('page-item');
            if (i === pagina) li.classList.add('active');

            const btn = document.createElement('button');
            btn.classList.add('page-link');
            btn.textContent = i;
            btn.onclick = () => {
                paginaActual = i;
                mostrarPagina(paginaActual, filtrarTarjetas());
            };

            li.appendChild(btn);
            paginacion.appendChild(li);
        }
    }

    // Eventos
    buscador.addEventListener('input', () => {
        paginaActual = 1;
        mostrarPagina(paginaActual, filtrarTarjetas());
    });

    selector.addEventListener('change', () => {
        tarjetasPorPagina = parseInt(selector.value);
        paginaActual = 1;
        mostrarPagina(paginaActual, filtrarTarjetas());
    });

    // Inicializar
    mostrarPagina(paginaActual, filtrarTarjetas());
</script>
