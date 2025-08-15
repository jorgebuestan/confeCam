<script>
    $(document).ready(function() {


        /***********************************************************************************
         *                                                                                 *
         *    En este bloque se definen los eventos para validar las fechas                *
         *    de los campos de entrada y asegurarse de que estén en el formato correcto    *
         *                                                                                 *
         * *********************************************************************************/


        // Evento para validar la fecha al salir del campo
        $('#fecha_ingreso').on('blur', function() {
            var fecha = $(this).val();

            if (fecha && !esFechaValida(fecha)) {
                alert('Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.');
                $(this).val(''); // Limpia el campo de entrada

                // Retrasa el enfoque al campo para evitar el bucle infinito
                setTimeout(() => {
                    $(this).focus();
                }, 0);
            }
        });

        // Evento para validar la fecha al salir del campo
        $('#fecha_registro').on('blur', function() {
            var fecha = $(this).val();

            if (fecha && !esFechaValida(fecha)) {
                alert('Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.');
                $(this).val(''); // Limpia el campo de entrada

                // Retrasa el enfoque al campo para evitar el bucle infinito
                setTimeout(() => {
                    $(this).focus();
                }, 0);
            }
        });

        // Evento para validar la fecha al salir del campo
        $('#fecha_constitucion').on('blur', function() {
            var fecha = $(this).val();

            if (fecha && !esFechaValida(fecha)) {
                alert('Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.');
                $(this).val(''); // Limpia el campo de entrada

                // Retrasa el enfoque al campo para evitar el bucle infinito
                setTimeout(() => {
                    $(this).focus();
                }, 0);
            }
        });

        // Evento para validar la fecha al salir del campo
        $('#fecha_ingreso_mod').on('blur', function() {
            var fecha = $(this).val();

            if (fecha && !esFechaValida(fecha)) {
                alert('Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.');
                $(this).val(''); // Limpia el campo de entrada

                // Retrasa el enfoque al campo para evitar el bucle infinito
                setTimeout(() => {
                    $(this).focus();
                }, 0);
            }
        });

        // Evento para validar la fecha al salir del campo
        $('#fecha_registro_mod').on('blur', function() {
            var fecha = $(this).val();

            if (fecha && !esFechaValida(fecha)) {
                alert('Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.');
                $(this).val(''); // Limpia el campo de entrada

                // Retrasa el enfoque al campo para evitar el bucle infinito
                setTimeout(() => {
                    $(this).focus();
                }, 0);
            }
        });

        // Evento para validar la fecha al salir del campo
        $('#fecha_constitucion_mod').on('blur', function() {
            var fecha = $(this).val();

            if (fecha && !esFechaValida(fecha)) {
                alert('Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.');
                $(this).val(''); // Limpia el campo de entrada

                // Retrasa el enfoque al campo para evitar el bucle infinito
                setTimeout(() => {
                    $(this).focus();
                }, 0);
            }
        });

        // Validación cruzada: Fecha de Constitución debe ser menor que Fecha de Registro
        // Se hace la llamada a la función de validación de fechas
        // para que se ejecute al cambiar las fechas de constitución y registro

        // Para formulario de creación
        $('#fecha_constitucion, #fecha_registro').on('change', function() {
            validarFechasYAntiguedad(
                '#fecha_constitucion',
                '#fecha_registro',
                '#error-fecha-constitucion',
                '#anios_creacion'
            );
        });

        // Para formulario de modificación
        $('#fecha_constitucion_mod, #fecha_registro_mod').on('change', function() {
            validarFechasYAntiguedad(
                '#fecha_constitucion_mod',
                '#fecha_registro_mod',
                '#error-fecha-constitucion-mod',
                '#anios_creacion_mod'
            );
        });


        /***********************************************************************************
         *                                                                                 *
         *    Este bloque contiene los eventos para validar los campos de entrada          *
         *    incluyendo RUC, cédula, correo y teléfono, tanto en el formulario            *
         *    de creación como en el de modificación.                                      *
         *                                                                                 *
         * *********************************************************************************/


        $('#telefono_representante_legal').on('input', function() {
            let value = $(this).val();
            value = value.replace(/[^0-9]/g, '');
            if (value.length > 11) {
                value = value.slice(0, 11);
            }
            $(this).val(value);
        });

        $('#telefono_representante_legal_mod').on('input', function() {
            let value = $(this).val();
            value = value.replace(/[^0-9]/g, '');
            if (value.length > 11) {
                value = value.slice(0, 11);
            }
            $(this).val(value);
        });


        // Validar campo RUC
        $("#ruc").on("input", function() {
            var ruc = $(this).val();
            if (/^\d{13}$/.test(ruc)) { // Si tiene exactamente 13 dígitos
                $("#error-ruc").hide(); // Ocultar error
            } else {
                $("#error-ruc").show(); // Mostrar error
            }
        });

        $("#ruc_mod").on("input", function() {
            var ruc = $(this).val();
            if (/^\d{13}$/.test(ruc)) { // Si tiene exactamente 13 dígitos
                $("#error-ruc-mod").hide(); // Ocultar error
            } else {
                $("#error-ruc-mod").show(); // Mostrar error
            }
        });

        $("#cedula_representante_legal").on("input", function() {
            var cedula = $(this).val();
            if (/^\d{10}$/.test(cedula)) { // Si tiene exactamente 13 dígitos
                $("#error-cedula").hide(); // Ocultar error
            } else {
                $("#error-cedula").show(); // Mostrar error
            }
        });

        $("#cedula_representante_legal_mod").on("input", function() {
            var cedula = $(this).val();
            if (/^\d{10}$/.test(cedula)) { // Si tiene exactamente 13 dígitos
                $("#error-cedula-mod").hide(); // Ocultar error
            } else {
                $("#error-cedula-mod").show(); // Mostrar error
            }
        });

        // Validar campo Correo
        $("#correo_representante_legal").on("input", function() {
            $(this).val($(this).val().toLowerCase());
            var correo = $(this).val();
            var regexCorreo =
                /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/; // Regex para correo válido
            if (regexCorreo.test(correo)) { // Si es un correo válido
                $("#error-correo").hide(); // Ocultar error
            } else {
                $("#error-correo").show(); // Mostrar error
            }
        });

        $("#correo_representante_legal_mod").on("input", function() {
            $(this).val($(this).val().toLowerCase());
            var correo = $(this).val();
            var regexCorreo =
                /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/; // Regex para correo válido
            if (regexCorreo.test(correo)) { // Si es un correo válido
                $("#error-correo-mod").hide(); // Ocultar error
            } else {
                $("#error-correo-mod").show(); // Mostrar error
            }
        });

        /***********************************************************************************
         *                                                                                 *
         *    En este bloque se realiza la transformacion de los campos de tipo texto      *
         *    de los formularios de creacion y edicion, a mayúsculas                       *
         *                                                                                 *
         *                                                                                 *
         * *********************************************************************************/


        const camposMayusculas = [
            // Campos del formulario de creación
            '#razon_social',
            '#nombres_representante_legal',
            '#apellidos_representante_legal',
            '#cargo_representante_legal',
            '#direccion_representante_legal',
            '#calle',
            '#manzana',
            '#numero',
            '#interseccion',
            '#referencia',

            // Campos del formulario de edición
            '#razon_social_mod',
            '#nombres_representante_legal_mod',
            '#apellidos_representante_legal_mod',
            '#cargo_representante_legal_mod',
            '#direccion_representante_legal_mod',
            '#calle_mod',
            '#manzana_mod',
            '#numero_mod',
            '#interseccion_mod',
            '#referencia_mod'
        ];

        camposMayusculas.forEach(function(selector) {
            $(selector).on('input', function() {
                $(this).val($(this).val().toUpperCase());
            });
        });
        
    });
</script>
