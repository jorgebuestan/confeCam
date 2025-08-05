<script>
    $(document).ready(function() {
        $('#btn-modificar-camara').on('click', async function() {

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
                /*$("#error-ruc").show();
                isValid = false;*/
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
                /*$("#error-ruc").show();
                isValid = false;*/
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
                /*$("#error-correo").show();
                isValid = false;*/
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

            if ($('#hiddenSelectedItemsMod').val() == "") {
                //alert('Debe seleccionar al menos una Actividad Económica');
                await Swal.fire({
                    target: document.getElementById('ModalModificarCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Debe seleccionar al menos una Actividad Económica',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                $('#hiddenSelectedItemsMod').focus();
                return;
            }


            Swal.fire({
                target: document.getElementById('ModalModificarCamara'),
                title: 'Enviando datos para modificación de Cámara',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading()
                }
            });

            // Aquí puedes añadir la lógica para enviar el formulario modificado
            var formData = new FormData(document.getElementById("ModalModificarCamara"));
            $.ajax({
                url: "{{ route('admin.modificar_camara') }}",
                type: "post",
                dataType: "html",
                data: formData,
                cache: false,
                contentType: false,
                processData: false
            }).done(function(res) {
                msg = JSON.parse(res).response.msg
                Swal.close();
                Swal.fire({
                    icon: 'success', // Cambiado a 'success' para mostrar un mensaje positivo
                    title: 'Éxito',
                    text: res.success,
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
                window.location.href = window.location.href.split('?')[0] + '?noCache=' +
                    new Date().getTime();
                $('#carga').hide();
            }).fail(function(res) {
                let errorMessage = 'Ocurrió un error inesperado.';

                // Verifica si la respuesta contiene JSON válido y el campo "error"
                if (res.responseJSON && res.responseJSON.error) {
                    errorMessage = res.responseJSON.error; // Solo el mensaje de error
                } else if (res.responseText) {
                    try {
                        const response = JSON.parse(res.responseText);
                        errorMessage = response.error ||
                            errorMessage; // Si existe, muestra el campo "error"
                    } catch (e) {
                        errorMessage = res.responseText; // Texto plano de la respuesta
                    }
                }

                // Muestra el mensaje de error en SweetAlert
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: errorMessage,
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
            });
            Swal.close();
            $('#ModalModificarCamara').modal('hide'); // Cerrar el modal después de guardar
        });
    });
</script>
