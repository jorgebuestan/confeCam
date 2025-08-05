<script>
    $(document).ready(function() {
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
