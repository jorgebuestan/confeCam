<script>
    console.log('registro_validaciones cargado');

    $(document).ready(function() {
        $(document).on('click', '#btn-register-camara', function() {
            ejecutarValidacionesRegistroCamara(); // ahora se llama desde aquí
        });
    });

    async function ejecutarValidacionesRegistroCamara() {
        console.log("Click capturado");

        async function mostrarError(mensaje, tabSelector, inputSelector) {
            await Swal.fire({
                target: document.getElementById('ModalCamara'),
                icon: 'error',
                title: 'Error',
                text: mensaje,
                confirmButtonText: 'Aceptar',
                allowOutsideClick: false
            });
            $('.nav-tabs a[href="' + tabSelector + '"]').tab('show');
            $(inputSelector).focus();
        }

        const validaciones = [{
                cond: $('#fecha_ingreso').val() == "",
                msg: 'Debe ingresar la Fecha de Inscripción/Afiliación de la Cámara',
                tab: '#datos_generales',
                input: '#fecha_ingreso'
            },
            {
                cond: !/^\d{13}$/.test($('#ruc').val()),
                msg: 'El RUC debe tener 13 dígitos',
                tab: '#datos_generales',
                input: '#ruc'
            },
            {
                cond: $('#razon_social').val() == "",
                msg: 'Debe ingresar la Razón Social',
                tab: '#datos_generales',
                input: '#razon_social'
            },
            {
                cond: !/^\d{10}$/.test($('#cedula_representante_legal').val()),
                msg: 'La Cédula del Representante Legal debe tener 10 dígitos',
                tab: '#datos_generales',
                input: '#cedula_representante_legal'
            },
            {
                cond: $('#nombres_representante_legal').val() == "",
                msg: 'Debe ingresar los Nombres del Representante Legal',
                tab: '#datos_generales',
                input: '#nombres_representante_legal'
            },
            {
                cond: $('#apellidos_representante_legal').val() == "",
                msg: 'Debe ingresar los Apellidos del Representante Legal',
                tab: '#datos_generales',
                input: '#apellidos_representante_legal'
            },
            {
                cond: $('#telefono_representante_legal').val() == "",
                msg: 'Debe ingresar el Teléfono del Representante Legal',
                tab: '#datos_generales',
                input: '#telefono_representante_legal'
            },
            {
                cond: !/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test($('#correo_representante_legal')
                    .val()),
                msg: 'Debe registrar un correo con formato válido',
                tab: '#datos_generales',
                input: '#correo_representante_legal'
            },
            {
                cond: $('#cargo_representante_legal').val() == "",
                msg: 'Debe ingresar el Cargo del Representante Legal',
                tab: '#datos_generales',
                input: '#cargo_representante_legal'
            },
            {
                cond: $('#direccion_representante_legal').val() == "",
                msg: 'Debe ingresar la Dirección del Representante Legal',
                tab: '#datos_generales',
                input: '#direccion_representante_legal'
            },
            {
                cond: $('#tipo_regimen').val() == "-1",
                msg: 'Debe seleccionar un Tipo de Régimen',
                tab: '#datos_tributarios',
                input: '#tipo_regimen'
            },
            {
                cond: $('#fecha_registro').val() == "",
                msg: 'Debe ingresar la Fecha de Registro de la Cámara',
                tab: '#datos_tributarios',
                input: '#fecha_registro'
            },
            {
                cond: $('#fecha_constitucion').val() == "",
                msg: 'Debe ingresar la Fecha de Constitución de la Cámara',
                tab: '#datos_tributarios',
                input: '#fecha_constitucion'
            },
            {
                cond: $('#agente_retencion').val() == "-1",
                msg: 'Debe indicar si la Cámara es o no un Agente de Retención',
                tab: '#datos_tributarios',
                input: '#agente_retencion'
            },
            {
                cond: $('#contribuyente_especial').val() == "-1",
                msg: 'Debe indicar si la Cámara es o no un Contribuyente Especial',
                tab: '#datos_tributarios',
                input: '#contribuyente_especial'
            },
            {
                cond: $('#pais').val() == "-1",
                msg: 'Debe seleccionar el País',
                tab: '#datos_tributarios',
                input: '#pais'
            },
            {
                cond: $('#provincia').val() == "-1",
                msg: 'Debe seleccionar la Provincia',
                tab: '#datos_tributarios',
                input: '#provincia'
            },
            {
                cond: $('#canton').val() == "-1",
                msg: 'Debe seleccionar el Cantón',
                tab: '#datos_tributarios',
                input: '#canton'
            },
            {
                cond: $('#parroquia').val() == "-1",
                msg: 'Debe seleccionar la Parroquia',
                tab: '#datos_tributarios',
                input: '#parroquia'
            },
            {
                cond: $('#calle').val() == "",
                msg: 'Debe ingresar la Calle en la Dirección Tributaria',
                tab: '#datos_tributarios',
                input: '#calle'
            },
            {
                cond: $('#manzana').val() == "",
                msg: 'Debe ingresar la Manzana en la Dirección Tributaria',
                tab: '#datos_tributarios',
                input: '#manzana'
            },
            {
                cond: $('#numero').val() == "",
                msg: 'Debe ingresar el Número en la Dirección Tributaria',
                tab: '#datos_tributarios',
                input: '#numero'
            },
            {
                cond: $('#interseccion').val() == "",
                msg: 'Debe ingresar la Intersección en la Dirección Tributaria',
                tab: '#datos_tributarios',
                input: '#interseccion'
            },
            {
                cond: $('#referencia').val() == "",
                msg: 'Debe ingresar la Referencia en la Dirección Tributaria',
                tab: '#datos_tributarios',
                input: '#referencia'
            },
            {
                cond: $('#hiddenSelectedItems').val() == "",
                msg: 'Debe seleccionar al menos una Actividad Económica',
                tab: '#datos_tributarios',
                input: '#hiddenSelectedItems'
            }
        ];

        for (const v of validaciones) {
            if (v.cond) {
                await mostrarError(v.msg, v.tab, v.input);
                return;
            }
        }

        var fechaConstitucion = $('#fecha_constitucion').val();
        var fechaRegistro = $('#fecha_registro').val();

        if (fechaConstitucion && fechaRegistro) {
            var fechaConstitucionDate = convertirAFecha(fechaConstitucion);
            var fechaRegistroDate = convertirAFecha(fechaRegistro);

            if (!isNaN(fechaConstitucionDate.getTime()) && !isNaN(fechaRegistroDate.getTime())) {
                if (fechaConstitucionDate >= fechaRegistroDate) {
                    await Swal.fire({
                        target: document.getElementById('ModalCamara'),
                        icon: 'error',
                        title: 'Error',
                        text: 'La Fecha de Constitución debe ser menor a la Fecha de Registro',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#error-fecha-constitucion').show();
                    $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                    $('#fecha_constitucion').focus();
                    return;
                }
            }
        }

        console.log("Ejecutando enviarFormularioCamara");
        enviarFormularioCamara();
    }
</script>
