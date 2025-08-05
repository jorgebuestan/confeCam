<script>
    // Función para cargar provincias
    function cargarProvincias(paisId) {
        return $.ajax({
            url: "{{ route('funciones_generales.get_provincias') }}",
            method: 'GET',
            data: {
                id_pais: paisId
            },
            success: function(response) {
                let provincias = response.provincias;
                let $provinciaSelect = $('#provincia_mod');
                $provinciaSelect.empty().append('<option value=-1>Seleccionar</option>');

                provincias.forEach(function(provincia) {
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

    // Función para cargar cantones
    function cargarCantones(paisId, provinciaId) {
        return $.ajax({
            url: "{{ route('funciones_generales.get_cantones') }}",
            method: 'GET',
            data: {
                id_pais: paisId,
                id_provincia: provinciaId
            },
            success: function(response) {
                let cantones = response.cantones;
                let $cantonSelect = $('#canton_mod');
                $cantonSelect.empty().append('<option value=-1>Seleccionar</option>');

                cantones.forEach(function(canton) {
                    $cantonSelect.append(
                        `<option value=${canton.id}>${canton.nombre}</option>`);
                });
            },
            error: function() {
                alert('Hubo un error al cargar los cantones.');
            }
        });
    }

    // Función para cargar parroquias
    function cargarParroquias(paisId, provinciaId, cantonId) {
        return $.ajax({
            url: "{{ route('funciones_generales.get_parroquias') }}",
            method: 'GET',
            data: {
                id_pais: paisId,
                id_provincia: provinciaId,
                id_canton: cantonId
            },
            success: function(response) {
                let parroquias = response.parroquias;
                let $parroquiaSelect = $('#parroquia_mod');
                $parroquiaSelect.empty().append('<option value=-1>Seleccionar</option>');

                parroquias.forEach(function(parroquia) {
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
</script>
