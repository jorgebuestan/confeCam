<script>
    $(document).ready(function() {
        // Establecer el idioma de forma global para todos los datepickers
        $.datepicker.regional['es'] = {
            closeText: 'Cerrar',
            prevText: '<Ant',
            nextText: 'Sig>',
            currentText: 'Hoy',
            monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto',
                'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
            ],
            monthNamesShort: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov',
                'Dic'
            ],
            dayNames: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
            dayNamesShort: ['Dom', 'Lun', 'Mar', 'Mié', 'Juv', 'Vie', 'Sáb'],
            dayNamesMin: ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá'],
            weekHeader: 'Sm',
            dateFormat: 'dd/mm/yy',
            firstDay: 1,
            isRTL: false,
            showMonthAfterYear: false,
            yearSuffix: ''
        };
        $.datepicker.setDefaults($.datepicker.regional['es']);

        $('#fecha_ingreso').datepicker('destroy').datepicker({
            format: 'dd/mm/yyyy', // Define el formato de fecha
            autoclose: true, // Cierra automáticamente al seleccionar
            todayHighlight: true, // Resalta la fecha actual
            language: 'es' // Asegúrate de establecer el idioma correcto
        });


        $('#fecha_registro').datepicker('destroy').datepicker({
            format: 'dd/mm/yyyy', // Define el formato de fecha
            autoclose: true, // Cierra automáticamente al seleccionar
        });


        $('#fecha_constitucion').datepicker('destroy').datepicker({
            format: 'dd/mm/yyyy', // Define el formato de fecha
            autoclose: true, // Cierra automáticamente al seleccionar
        });


        $('#fecha_ingreso_mod').datepicker('destroy').datepicker({
            format: 'dd/mm/yyyy', // Define el formato de fecha
            autoclose: true, // Cierra automáticamente al seleccionar
        });

        // Destruir el datepicker si ya está inicializado y volver a inicializarlo con formato adecuado
        $('#fecha_registro_mod').datepicker('destroy').datepicker({
            format: 'mm/dd/yyyy', // Define el formato de fecha
            autoclose: true // Cierra automáticamente al seleccionar
        });

        $('#fecha_constitucion_mod').datepicker('destroy').datepicker({
            format: 'mm/dd/yyyy', // Define el formato de fecha
            autoclose: true, // Cierra automáticamente al seleccionar
        });

        $('#swal-fecha').datepicker('destroy').datepicker({
            format: 'dd/mm/yyyy', // Define el formato de fecha
            autoclose: true, // Cierra automáticamente al seleccionar
            todayHighlight: true, // Resalta la fecha actual
            language: 'es' // Asegúrate de establecer el idioma correcto
        });

    });
</script>
