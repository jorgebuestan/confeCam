<script>
    $(document).ready(function() {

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

    });
</script>
