<script>
    $(document).ready(function() {

        /***********************************************************************************
         *                                                                                 *
         *                   CARGA DE DATOS EN EL MODAL DE EDICION                         *
         *                                                                                 *
         * *********************************************************************************/


        $(document).on('click', '.open-modal', function() {
            console.log('Click en botón editar capturado');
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

            // Limpiar visuales y datos anteriores
            $('#selectedList_mod').empty();
            $('#actividad_economica_mod').val(null).trigger('change');
            $('#hiddenSelectedItemsMod').val('');
            window.selectedItemsMod = [];
            window.totalSeleccionadosMod = 0;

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

                    // Establecer fechas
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

                    // Cargar ubicación
                    const paisId = response.dato_tributario.id_pais;
                    const provinciaId = response.dato_tributario.id_provincia;
                    const cantonId = response.dato_tributario.id_canton;
                    const parroquiaId = response.dato_tributario.id_parroquia;

                    $.ajax({
                        url: "{{ route('funciones_generales.get_provincias') }}",
                        method: 'GET',
                        data: {
                            id_pais: paisId
                        },
                        success: function(respProv) {
                            const $provincia = $('#provincia_mod');
                            $provincia.empty().append(
                                '<option value="-1">Seleccionar</option>');
                            respProv.provincias.forEach(p => {
                                $provincia.append(
                                    `<option value="${p.id}">${p.nombre}</option>`
                                );
                            });
                            $provincia.val(provinciaId).trigger('change');

                            $.ajax({
                                url: "{{ route('funciones_generales.get_cantones') }}",
                                method: 'GET',
                                data: {
                                    id_pais: paisId,
                                    id_provincia: provinciaId
                                },
                                success: function(respCanton) {
                                    const $canton = $(
                                        '#canton_mod');
                                    $canton.empty().append(
                                        '<option value="-1">Seleccionar</option>'
                                    );
                                    respCanton.cantones.forEach(
                                        c => {
                                            $canton.append(
                                                `<option value="${c.id}">${c.nombre}</option>`
                                            );
                                        });
                                    $canton.val(cantonId).trigger(
                                        'change');

                                    $.ajax({
                                        url: "{{ route('funciones_generales.get_parroquias') }}",
                                        method: 'GET',
                                        data: {
                                            id_pais: paisId,
                                            id_provincia: provinciaId,
                                            id_canton: cantonId
                                        },
                                        success: function(
                                            respParroquia
                                        ) {
                                            const
                                                $parroquia =
                                                $(
                                                    '#parroquia_mod'
                                                );
                                            $parroquia
                                                .empty()
                                                .append(
                                                    '<option value="-1">Seleccionar</option>'
                                                );
                                            respParroquia
                                                .parroquias
                                                .forEach(
                                                    parroquia => {
                                                        $parroquia
                                                            .append(
                                                                `<option value="${parroquia.id}">${parroquia.nombre}</option>`
                                                            );
                                                    });
                                            $parroquia
                                                .val(
                                                    parroquiaId
                                                );
                                        }
                                    });
                                }
                            });
                        }
                    });

                    // Dirección
                    $('#calle_mod').val(response.dato_tributario.calle);
                    $('#manzana_mod').val(response.dato_tributario.manzana);
                    $('#numero_mod').val(response.dato_tributario.numero);
                    $('#interseccion_mod').val(response.dato_tributario.interseccion);
                    $('#referencia_mod').val(response.dato_tributario.referencia);

                    // Logo
                    const logoFullPath = "{{ asset('storage') }}/" + response.logo;
                    $('#image-link').attr('href', logoFullPath);
                    $('#image-preview').attr('src', logoFullPath);

                    // ACTIVIDADES ECONÓMICAS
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
                                `#actividad_economica_mod option[value="${id}"]`
                            ).text();

                            if (!selectedItemsMod.includes(id)) {
                                selectedItemsMod.push(id);
                                window.totalSeleccionadosMod++;
                            }

                            $('#selectedList_mod').append(`
                        <span class="badge bg-primary me-2 selected-item" data-id="${id}">
                            ${optionText} <span class="remove-item" style="cursor: pointer;">&times;</span>
                        </span>
                    `);

                            $(`#actividad_economica_mod option[value="${id}"]`)
                                .prop('selected', true);
                        });

                        syncHiddenInput('mod');
                        $('#actividad_economica_mod').val(null).trigger('change');
                    }

                    // Documentos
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
                                    <div class="row"><div class="col-md-12">&nbsp;</div></div>
                                `);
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



        /***********************************************************************************
         *                                                                                 *
         *                         VALIDACION Y ENVIO DE DATOS                             *
         *                         PARA LA EDICION DE LA CAMARA                            *
         *                                                                                 *
         * *********************************************************************************/


        $('#btn-modificar-camara').on('click', async function(e) {
            e.preventDefault();

            if ($('#fecha_ingreso_mod').val() == "") {
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Fecha de Inscripción/Afiliación de la Cámara',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#fecha_ingreso_mod').focus();
                return;
            }

            if (!/^\d{13}$/.test($('#ruc_mod').val())) {
                $("#error-ruc-mod").show();
                //alert('El RUC debe tener 13 dígitos');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'El RUC debe tener 13 dígitos',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#ruc_mod').focus();
                return;
            }

            if ($('#razon_social_mod').val() == "") {
                //alert('Debe ingresar la Razón Social');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Razón Social',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#razon_social_mod').focus();
                return;
            }

            if (!/^\d{10}$/.test($('#cedula_representante_legal_mod').val())) {
                $("#error-cedula-mod").show();
                //alert('La Cédula del Representante Legal debe tener 10 dígitos');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'La Cédula del Representante Legal debe tener 10 dígitos',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#cedula_representante_legal_mod').focus();
                return;
            }

            if ($('#nombres_representante_legal_mod').val() == "") {
                //alert('Debe ingresar los Nombres del Representante Legal');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar los Nombres del Representante Legal',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#nombres_representante_legal_mod').focus();
                return;
            }

            if ($('#apellidos_representante_legal_mod').val() == "") {
                //alert('Debe ingresar los Apellidos del Representante Legal');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar los Apellidos del Representante Legal',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#apellidos_representante_legal_mod').focus();
                return;
            }

            if ($('#telefono_representante_legal_mod').val() == "") {
                //alert('Debe ingresar el Teléfono del Representante Legal');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar el Teléfono del Representante Legal',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#telefono_representante_legal_mod').focus();
                return;
            }


            if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test($(
                    '#correo_representante_legal_mod').val())) {
                $("#error-correo-mod").show();
                //alert('Debe registrar un correo con formato válido');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe registrar un correo con formato válido',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#correo_representante_legal_mod').focus();
                return;
            }

            if ($('#cargo_representante_legal_mod').val() == "") {
                //alert('Debe ingresar el Cargo del Representante Legal');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar el Cargo del Representante Legal',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#cargo_representante_legal_mod').focus();
                return;
            }

            if ($('#direccion_representante_legal_mod').val() == "") {
                //alert('Debe ingresar la Dirección del Representante Legal');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Dirección del Representante Legal',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_generales_mod"]').tab('show');
                $('#direccion_representante_legal_mod').focus();
                return;
            }

            if ($('#tipo_regimen_mod').val() == "-1") {
                //alert('Debe seleccionar un Tipo de Régimen');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar un Tipo de Régimen',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#tipo_regimen_mod').focus();
                return;
            }

            if ($('#fecha_registro_mod').val() == "") {
                //alert('Debe ingresar la Fecha de Registro de la Cámara');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Fecha de Registro de la Cámara',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#fecha_registro_mod').focus();
                return;
            }

            if ($('#fecha_constitucion_mod').val() == "") {
                //alert('Debe ingresar la Fecha de Constitución de la Cámara');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Fecha de Constitución de la Cámara',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#fecha_constitucion_mod').focus();
                return;
            }

            // Validación de que la Fecha de Constitución sea menor a la Fecha de Registro
            var fechaConstitucion = $('#fecha_constitucion_mod').val();
            var fechaRegistro = $('#fecha_registro_mod').val();

            if (fechaConstitucion && fechaRegistro) {
                // Convertir las fechas al formato correcto
                var fechaConstitucionDate = convertirAFecha(fechaConstitucion);
                var fechaRegistroDate = convertirAFecha(fechaRegistro);


                // Validar si las fechas son válidas
                if (!isNaN(fechaConstitucionDate.getTime()) && !isNaN(fechaRegistroDate
                        .getTime())) {
                    if (fechaConstitucionDate >= fechaRegistroDate) {
                        //alert('La Fecha de Constitución debe ser menor a la Fecha de Registro');
                        await Swal.fire({
                            target: document.getElementById('ModalModificarCamara'),
                            icon: 'error',
                            title: 'Error',
                            text: 'La Fecha de Constitución debe ser menor a la Fecha de Registro',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        $('#error-fecha-constitucion-mod').show();
                        $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                        $('#fecha_constitucion_mod').focus();
                        return;
                    }
                }
            }

            if ($('#agente_retencion_mod').val() == "-1") {
                //alert('Debe indicar si la Cámara es o no un Agente de Retención');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe indicar si la Cámara es o no un Agente de Retención',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#agente_retencion_mod').focus();
                return;
            }

            if ($('#contribuyente_especial_mod').val() == "-1") {
                //alert('Debe indicar si la Cámara es o no un Contribuyente Especial');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe indicar si la Cámara es o no un Contribuyente Especial',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#contribuyente_especial_mod').focus();
                return;
            }

            if ($('#pais_mod').val() == "-1") {
                //alert('Debe seleccionar el País');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar el País',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#pais_mod').focus();
                return;
            }

            if ($('#provincia_mod').val() == "-1") {
                //alert('Debe seleccionar la Provincia');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar la Provincia',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#provincia_mod').focus();
                return;
            }

            if ($('#canton_mod').val() == "-1") {
                //alert('Debe seleccionar el Cantón');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar el Cantón',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#canton_mod').focus();
                return;
            }

            if ($('#parroquia_mod').val() == "-1") {
                //alert('Debe seleccionar la Parroquia');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar la Parroquia',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#parroquia_mod').focus();
                return;
            }

            if ($('#calle_mod').val() == "") {
                //alert('Debe ingresar la Calle en la Dirección Tributaria');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Calle en la Dirección Tributaria',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#calle_mod').focus();
                return;
            }

            if ($('#manzana_mod').val() == "") {
                //alert('Debe ingresar la Manzana en la Dirección Tributaria');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Manzana en la Dirección Tributaria',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#manzana_mod').focus();
                return;
            }

            if ($('#numero_mod').val() == "") {
                //alert('Debe ingresar el Número en la Dirección Tributaria');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar el Número en la Dirección Tributaria',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#numero_mod').focus();
                return;
            }

            if ($('#interseccion_mod').val() == "") {
                //alert('Debe ingresar la Intersección en la Dirección Tributaria');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Intersección en la Dirección Tributaria',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#interseccion_mod').focus();
                return;
            }

            if ($('#referencia_mod').val() == "") {
                //alert('Debe ingresar la Referencia en la Dirección Tributaria');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe ingresar la Referencia en la Dirección Tributaria',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#referencia_mod').focus();
                return;
            }

            // === VALIDACIÓN de Actividades Económicas directo del select ===
            const seleccionadas = $('#selectedList_mod .selected-item')
                .map((i, el) => String($(el).data('id')))
                .get();

            // Validación
            if (seleccionadas.length === 0) {
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar al menos una Actividad Económica',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                return;
            }


            $('#hiddenSelectedItemsMod').val(seleccionadas.join(','));

            const formData = new FormData(document.getElementById('ModalModificarCamara'));
            formData.delete('actividad_economica_mod[]');
            seleccionadas.forEach(id => formData.append('actividad_economica_mod[]', id));

            console.log('IDs desde badges:', seleccionadas);
            console.log('FormData:', Array.from(formData.entries()));

            Swal.fire({
                target: document.getElementById('ModalModificarCamara'),
                title: 'Enviando datos para modificación de Cámara',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                    url: "{{ route('admin.modificar_camara') }}",
                    type: "POST",
                    dataType: "json", // esperamos JSON
                    data: formData,
                    cache: false,
                    contentType: false,
                    processData: false,
                    timeout: 20000, // 20s por si acaso
                    headers: {
                        'X-CSRF-TOKEN': $('input[name="_token"]').val() || $(
                            'meta[name="csrf-token"]').attr('content')
                    }
                })
                .done(async function(res) {
                    Swal.close();
                    // Si por alguna razón vino texto, intenta parsear
                    if (typeof res === 'string') {
                        try {
                            res = JSON.parse(res);
                        } catch (e) {
                            res = {
                                success: false,
                                message: res
                            };
                        }
                    }

                    const ok = !!res.success;
                    await Swal.fire({
                        icon: ok ? 'success' : 'warning',
                        title: ok ? 'Éxito' : 'Atención',
                        text: res.message || (ok ? 'Operación completada.' :
                            'No se pudo completar la operación.'),
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    window.location.href = window.location.href.split('?')[0] +
                        '?noCache=' + new Date().getTime();
                })
                .fail(async function(xhr) {
                    Swal.close();
                    let msg = 'Ocurrió un error inesperado.';
                    if (xhr.status === 419) msg =
                        'Sesión expirada (419). Recarga la página.';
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
                });

        });


        /***********************************************************************************
         *                                                                                 *
         *                         EVENTO PARA LA DESAFILIACION                            *
         *                                 DE UNA CAMARA                                   *
         *                                                                                 *
         * *********************************************************************************/

        $(document).on('click', '.desafiliar-camara', async function() {
            var button = $(this);
            var camaraId = button.data('id');

            const {
                value: {
                    motivo,
                    fechaDesafiliacion
                }
            } = await Swal.fire({
                title: '¿Está seguro de desafiliar la Cámara?',
                text: "Indíquenos el motivo de la desafiliación y la fecha",
                html: ` 
                        <div class="row">
                            <div class="col-6"> 
                                <b>Fecha Desafiliación: </b>
                            </div>
                            <div class="col-6"> 
                                <input type="text" class="form-control" name="swal-fecha" id="swal-fecha" placeholder="Fecha de Desafiliación">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                &nbsp;
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12"> 
                                <textarea id="swal-motivo" class="form-control" rows="3" data-plugin-maxlength maxlength="140" placeholder="Motivo de la desafiliación" style="text-transform: uppercase;"></textarea>
                            </div>
                        </div>
                    `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Aceptar',
                cancelButtonText: 'Cancelar',
                allowOutsideClick: false,
                didOpen: () => {
                    // Inicializar el datepicker después de que se ha abierto el modal de SweetAlert
                    $('#swal-fecha').datepicker({
                        format: 'yyyy-mm-dd', // Formato de fecha
                        autoclose: true, // Cerrar el picker después de seleccionar una fecha
                        todayHighlight: true // Resaltar el día de hoy
                    });
                },
                preConfirm: () => {
                    const motivo = document.getElementById('swal-motivo').value;
                    const fechaDesafiliacion = document.getElementById('swal-fecha')
                        .value;
                    return {
                        motivo,
                        fechaDesafiliacion
                    };
                }
            });

            if (motivo && fechaDesafiliacion) {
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
                    url: "{{ route('admin.desafiliar_camara') }}",
                    type: "POST",
                    data: {
                        camara_id: camaraId,
                        motivo: motivo.toUpperCase(),
                        fecha_desafiliacion: fechaDesafiliacion.toUpperCase(),
                        _token: '{{ csrf_token() }}'
                    },
                }).done(async function(response) {
                    Swal.close();
                    await Swal.fire({
                        icon: 'success',
                        title: 'Éxito',
                        text: response.message,
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                    });
                    table.ajax.reload(null, false);
                }).fail(function(error) {
                    Swal.close();
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                        text: error.responseJSON?.message ||
                            "Error al eliminar el socio.",
                    }).then((result) => {
                        if (result.isConfirmed) {
                            console.error("Error al cargar los datos: ", error);
                        }
                    });
                    return;
                });
            } else {
                // El usuario canceló la eliminación
                console.log('Eliminación cancelada por el usuario.');
                if (!motivo) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Motivo requerido',
                        text: 'Por favor, ingrese un motivo para la desafiliación.',
                        confirmButtonText: 'Aceptar'
                    });
                }
                if (!fechaDesafiliacion) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Fecha requerida',
                        text: 'Por favor, ingrese una fecha de desafiliación.',
                        confirmButtonText: 'Aceptar'
                    });
                }
            }
        });


        /**********************************************************************************
         *                                                                                 *
         *                         EVENTO PARA LA RE-AFILIACION                            *
         *                                 DE UNA CAMARA                                   *
         *                                                                                 *
         * *********************************************************************************/


        $(document).on('click', '.reafiliar-camara', async function() {
            var button = $(this);
            var camaraId = button.data('id');

            var result = await Swal.fire({
                title: '¿Está seguro de reafiliar al Socio?',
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
                    url: "{{ route('admin.reafiliar_camara') }}",
                    type: "POST",
                    data: {
                        camara_id: camaraId,
                        _token: '{{ csrf_token() }}'
                    },
                }).done(async function(response) {
                    Swal.close();
                    await Swal.fire({
                        icon: 'success',
                        title: 'Éxito',
                        text: response.message,
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                    });
                    table.ajax.reload(null, false);
                }).fail(function(error) {
                    Swal.close();
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                        text: error.responseJSON?.message ||
                            "Error al reafiliar la cámara.",
                    }).then((result) => {
                        if (result.isConfirmed) {
                            console.error("Error al cargar los datos: ", error);
                        }
                    });
                    return;
                });
            } else {
                // El usuario canceló la eliminación
                console.log('Eliminación cancelada por el usuario.');
            }
        });


        /**********************************************************************************
         *                                                                                 *
         *                         EVENTOS PARA LOS SELECTORES                             *
         *                         DE UBICACION EN LOS MODALES DE CAMARA                   *
         *                                                                                 *
         * *********************************************************************************/

        // ========== FORMULARIO CREAR ==========
        $('#pais').change(function() {
            let paisId = $(this).val();
            if (paisId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_provincias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId
                    },
                    success: function(response) {
                        let $provinciaSelect = $('#provincia');
                        let $cantonSelect = $('#canton');
                        let $parroquiaSelect = $('#parroquia');
                        $provinciaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $cantonSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.provincias.forEach(provincia => {
                            $provinciaSelect.append(
                                `<option value=${provincia.id}>${provincia.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar las provincias.');
                    }
                });
            }
        });

        $('#provincia').change(function() {
            let paisId = $('#pais').val();
            let provinciaId = $(this).val();
            if (paisId != -1 && provinciaId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_cantones') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId
                    },
                    success: function(response) {
                        let $cantonSelect = $('#canton');
                        let $parroquiaSelect = $('#parroquia');
                        $cantonSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.cantones.forEach(canton => {
                            $cantonSelect.append(
                                `<option value=${canton.id}>${canton.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar los cantones.');
                    }
                });
            }
        });

        $('#canton').change(function() {
            let paisId = $('#pais').val();
            let provinciaId = $('#provincia').val();
            let cantonId = $(this).val();
            if (paisId != -1 && provinciaId != -1 && cantonId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_parroquias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId,
                        id_canton: cantonId
                    },
                    success: function(response) {
                        let $parroquiaSelect = $('#parroquia');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.parroquias.forEach(parroquia => {
                            $parroquiaSelect.append(
                                `<option value=${parroquia.id}>${parroquia.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar las parroquias.');
                    }
                });
            }
        });


        // ========== FORMULARIO MODIFICAR ==========
        $('#pais_mod').change(function() {
            let paisId = $(this).val();
            if (paisId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_provincias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId
                    },
                    success: function(response) {
                        let $provinciaSelect = $('#provincia_mod');
                        let $cantonSelect = $('#canton_mod');
                        let $parroquiaSelect = $('#parroquia_mod');
                        $provinciaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $cantonSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.provincias.forEach(provincia => {
                            $provinciaSelect.append(
                                `<option value=${provincia.id}>${provincia.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar las provincias.');
                    }
                });
            }
        });

        $('#provincia_mod').change(function() {
            let paisId = $('#pais_mod').val();
            let provinciaId = $(this).val();
            if (paisId != -1 && provinciaId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_cantones') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId
                    },
                    success: function(response) {
                        let $cantonSelect = $('#canton_mod');
                        let $parroquiaSelect = $('#parroquia_mod');
                        $cantonSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.cantones.forEach(canton => {
                            $cantonSelect.append(
                                `<option value=${canton.id}>${canton.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar los cantones.');
                    }
                });
            }
        });

        $('#canton_mod').change(function() {
            let paisId = $('#pais_mod').val();
            let provinciaId = $('#provincia_mod').val();
            let cantonId = $(this).val();
            if (paisId != -1 && provinciaId != -1 && cantonId != -1) {
                $.ajax({
                    url: "{{ route('funciones_generales.get_parroquias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId,
                        id_canton: cantonId
                    },
                    success: function(response) {
                        let $parroquiaSelect = $('#parroquia_mod');
                        $parroquiaSelect.empty().append(
                            '<option value=-1>Seleccionar</option>');
                        response.parroquias.forEach(parroquia => {
                            $parroquiaSelect.append(
                                `<option value=${parroquia.id}>${parroquia.nombre}</option>`
                            );
                        });
                    },
                    error: function() {
                        alert('Hubo un error al cargar las parroquias.');
                    }
                });
            }
        });

    });
</script>


<script>
    /*----------------------------------------------------
                 EVENTO AJAX PARA ELIMINAR UNA CAMARA
                 ACTUALMENTE NO ESTA OPERATIVO YA QUE
                 NO TENEMOS BOTON DE ELIMINAR EN EL FRONT
        ----------------------------------------------------*/
    $(function() {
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
                    url: "#".replace(':id', id),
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
