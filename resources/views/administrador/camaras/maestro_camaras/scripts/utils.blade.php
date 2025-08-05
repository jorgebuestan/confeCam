<script>
    console.log('utils.js cargado');

    function convertirAFecha(fecha) {
        if (!fecha || typeof fecha !== 'string') return new Date('Invalid Date');

        if (fecha.includes('/')) {
            // Formato dd/mm/yyyy
            const [dia, mes, anio] = fecha.split('/');
            return new Date(anio, mes - 1, dia);
        } else if (fecha.includes('-')) {
            // Formato yyyy-mm-dd
            const [anio, mes, dia] = fecha.split('-');
            return new Date(anio, mes - 1, dia);
        }

        return new Date('Invalid Date');
    }

    function esFechaValida(fecha) {
        const regex = /^(0[1-9]|[12][0-9]|3[01])\/(0[1-9]|1[0-2])\/\d{4}$/;
        if (!regex.test(fecha)) return false;

        const [dia, mes, anio] = fecha.split('/').map(num => parseInt(num, 10));
        const fechaObj = new Date(anio, mes - 1, dia);
        return (
            fechaObj.getFullYear() === anio &&
            fechaObj.getMonth() === mes - 1 &&
            fechaObj.getDate() === dia
        );
    }


    /**
     * Valida que fechaInicio < fechaFin y calcula antigüedad desde fechaInicio
     * @param {string} selectorInicio - Selector del input de fecha inicial
     * @param {string} selectorFin - Selector del input de fecha final
     * @param {string} selectorError - Selector del contenedor de error
     * @param {string} selectorResultado - Selector del input donde se muestra la antigüedad
     */
    function validarFechasYAntiguedad(selectorInicio, selectorFin, selectorError, selectorResultado) {
        const fechaInicio = $(selectorInicio).val();
        const fechaFin = $(selectorFin).val();

        if (fechaInicio && fechaFin) {
            const inicioDate = convertirFecha(fechaInicio);
            const finDate = convertirFecha(fechaFin);

            if (inicioDate >= finDate) {
                $(selectorError).show();
            } else {
                $(selectorError).hide();
            }
        }

        if (fechaInicio) {
            const antiguedad = calcularAntiguedadDesde(fechaInicio);
            $(selectorResultado).val(antiguedad);
        }
    }

    function syncHiddenInput(tipo = '') {
        let selectedItems;
        let hiddenInputId;

        if (tipo === 'mod') {
            selectedItems = window.selectedItemsMod || [];
            hiddenInputId = '#hiddenSelectedItemsMod';
        } else {
            selectedItems = window.selectedItems || [];
            hiddenInputId = '#hiddenSelectedItems';
        }

        $(hiddenInputId).val(selectedItems.join(','));
        console.log(`syncHiddenInput("${tipo}") ejecutado. selectedItems:`, selectedItems);
    }
</script>
