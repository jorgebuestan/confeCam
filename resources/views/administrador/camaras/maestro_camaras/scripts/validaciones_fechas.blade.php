<script>
    $(document).ready(function() {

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

    });
</script>
