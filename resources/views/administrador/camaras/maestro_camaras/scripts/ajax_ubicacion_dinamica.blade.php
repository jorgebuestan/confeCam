{{-- resources/views/administrador/camaras/scripts/ajax_ubicacion_dinamica.blade.php --}}
<script>
    $(document).ready(function() {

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
