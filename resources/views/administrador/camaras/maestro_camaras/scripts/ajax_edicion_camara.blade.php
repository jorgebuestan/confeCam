<script>
    $(document).ready(function() {
        $(document).on('click', '.open-modal', function() {
            console.log('Click en botón editar capturado'); // <- debe aparecer en consola
            console.log('Botón clicado...');
            var button = $(this);
            var camaraId = button.data('id');

            console.log('Cargo ID:', camaraId);

            Swal.fire({
                title: 'Cargando información de Cámara',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            // Limpiar select y datos anteriores
            selectedItemsMod = [];
            $('#selectedList_mod').empty();
            $('#actividad_economica_mod').val([]).trigger('change');
            $('#hiddenSelectedItemsMod').val('');

            $.ajax({
                url: "{{ route('admin.detalle_camara', ':id') }}".replace(':id', camaraId),
                method: 'GET',
                success: async function(response) {
                    camara_selected = response;
                    console.log('Datos recibidos:', response);

                    // Cargar datos en campos
                    $('#camara_id').val(response.id);
                    $('#fecha_ingreso_mod').val(response.fecha_ingreso.split('-').reverse()
                        .join('/'));
                    $('#ruc_mod').val(response.ruc);
                    $('#razon_social_mod').val(response.razon_social);
                    $('#cedula_representante_legal_mod').val(response
                        .cedula_representante_legal);
                    $('#nombres_representante_legal_mod').val(response
                        .nombres_representante_legal);
                    $('#apellidos_representante_legal_mod').val(response
                        .apellidos_representante_legal);
                    $('#telefono_representante_legal_mod').val(response
                        .telefono_representante_legal);
                    $('#correo_representante_legal_mod').val(response
                        .correo_representante_legal.toLowerCase());
                    $('#cargo_representante_legal_mod').val(response
                        .cargo_representante_legal);
                    $('#direccion_representante_legal_mod').val(response
                        .direccion_representante_legal);

                    $('#tipo_regimen_mod').val(response.dato_tributario.tipo_regimen);
                    $('#agente_retencion_mod').val(response.dato_tributario
                        .agente_retencion);
                    $('#contribuyente_especial_mod').val(response.dato_tributario
                        .contribuyente_especial);
                    $('#pais_mod').val(response.dato_tributario.id_pais).trigger('change');

                    // Establecer fechas vía datepicker
                    $('#fecha_registro_mod').datepicker('setDate', convertirAFecha(response
                        .dato_tributario.fecha_registro_sri));
                    $('#fecha_constitucion_mod').datepicker('setDate', convertirAFecha(
                        response.dato_tributario.fecha_constitucion));


                    // Calcular antigüedad
                    var hoy = new Date();
                    const fechaConstitucionDate = convertirAFecha($(
                        '#fecha_constitucion_mod').val());
                    if (!isNaN(fechaConstitucionDate.getTime())) {
                        var years = hoy.getFullYear() - fechaConstitucionDate.getFullYear();
                        var months = hoy.getMonth() - fechaConstitucionDate.getMonth();
                        if (months < 0) {
                            years--;
                            months += 12;
                        }
                        $('#anios_creacion_mod').val(`${years} años, ${months} meses`);
                    }

                    // Cargar dirección
                    $('#provincia_mod').val(response.dato_tributario.id_provincia).trigger(
                        'change');
                    $('#canton_mod').val(response.dato_tributario.id_canton).trigger(
                        'change');
                    $('#parroquia_mod').val(response.dato_tributario.id_parroquia).trigger(
                        'change');
                    $('#calle_mod').val(response.dato_tributario.calle);
                    $('#manzana_mod').val(response.dato_tributario.manzana);
                    $('#numero_mod').val(response.dato_tributario.numero);
                    $('#interseccion_mod').val(response.dato_tributario.interseccion);
                    $('#referencia_mod').val(response.dato_tributario.referencia);

                    // Cargar logo
                    const logoFullPath = "{{ asset('storage') }}/" + response.logo;
                    $('#image-link').attr('href', logoFullPath);
                    $('#image-preview').attr('src', logoFullPath);

                    // Cargar actividades económicas
                    let actividadesEconomicas = response.dato_tributario
                        .actividades_economicas;
                    if (typeof actividadesEconomicas === 'string') {
                        try {
                            actividadesEconomicas = JSON.parse(actividadesEconomicas);
                        } catch (e) {
                            actividadesEconomicas = [];
                        }
                    }

                    if (Array.isArray(actividadesEconomicas)) {
                        actividadesEconomicas.forEach(function(id) {
                            id = parseInt(id);
                            const optionText = $(
                                    `#actividad_economica_mod option[value=${id}]`)
                                .text();
                            selectedItemsMod.push(id);
                            $('#selectedList_mod').append(`
                            <span class="badge bg-primary me-2 selected-item" data-id=${id}>
                                ${optionText} <span class="remove-item" style="cursor: pointer;">&times;</span>
                            </span>`);
                            $(`#actividad_economica_mod option[value=${id}]`).prop(
                                'selected', true);
                        });
                        syncHiddenInput('mod');
                        $('#actividad_economica_mod').val(null).trigger('change');
                    }

                    // Cargar contenedores de documentos
                    const endpoints = {
                        'escritura-container': "{{ route('admin.get_escrituras_camara') }}",
                        'estatuto-container': "{{ route('admin.get_estatutos_camara') }}",
                        'nombramiento-container': "{{ route('admin.get_nombramientos_camara') }}",
                        'ruc-container': "{{ route('admin.get_ruc_camara') }}",
                        'varios-container': "{{ route('admin.get_varios_camara') }}"
                    };

                    for (let [containerId, url] of Object.entries(endpoints)) {
                        $.ajax({
                            url: url,
                            type: "GET",
                            data: {
                                camara_id: camaraId
                            },
                            success: function(response) {
                                let container = $(`#${containerId}`);
                                container.empty();
                                if (!response.length) {
                                    container.append(
                                        `<div class="row"><div class="col-md-12">No hay Documentos cargados</div></div><div class="row"><div class="col-md-12">&nbsp;</div></div>`
                                    );
                                } else {
                                    response.forEach(item => {
                                        container.append(`
                                        <div class="row"><div class="col-md-12">${item.titulo}</div></div>
                                        <div class="row">
                                            <div class="col-md-3">&nbsp;</div>
                                            <div class="col-md-6 boton-container"><button type="button" class="btn btn-info" onclick="showFile('${item.id}')">Ver</button></div>
                                            <div class="col-md-4">&nbsp;</div>
                                        </div>
                                        <div class="row"><div class="col-md-12">&nbsp;</div></div>`);
                                    });
                                }
                            }
                        });
                    }

                    Swal.close();
                    $('#ModalModificarCamara').modal('show');
                },
                error: function(xhr) {
                    console.error(xhr.responseText);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al momento de Cargar la Cámara',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                }
            });
        });
    });
</script>
