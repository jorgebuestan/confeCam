<script>
    $(document).ready(function() {

        if ($.datepicker?.regional?.es) {
            $.datepicker.setDefaults($.datepicker.regional.es);
        } else {
            // Fallback rápido en ES
            $.datepicker.setDefaults({
                closeText: 'Cerrar',
                prevText: '<Ant',
                nextText: 'Sig>',
                currentText: 'Hoy',
                monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto',
                    'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
                ],
                monthNamesShort: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct',
                    'Nov', 'Dic'
                ],
                dayNames: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
                dayNamesShort: ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'],
                dayNamesMin: ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá'],
                weekHeader: 'Sm',
                firstDay: 1,
                dateFormat: 'dd/mm/yy'
            });
        }

        const opts = {
            dateFormat: 'dd/mm/yy', // <-- D/M/Y (jQuery UI usa 'yy' para AÑO 4 dígitos)
            changeMonth: true,
            changeYear: true,
            showButtonPanel: true,
            yearRange: '1900:+10'
        };

        // Si algún script dejó Bootstrap Datepicker inicializado, destrúyelo y pon jQuery UI
        const campos = [
            '#fecha_ingreso',
            '#fecha_registro',
            '#fecha_constitucion',
            '#fecha_ingreso_mod',
            '#fecha_registro_mod',
            '#fecha_constitucion_mod',
            '#swal-fecha'
        ];

        campos.forEach(sel => {
            try {
                $(sel).datepicker('destroy');
            } catch (e) {} // destruye instancia previa (cualquiera)
            $(sel).datepicker(opts);
        });

        // (Opcional) Si usas modales y el calendario queda por detrás
        $('#ui-datepicker-div').css('z-index', 1055); // > z-index modal Bootstrap (1050)
    });
</script>
