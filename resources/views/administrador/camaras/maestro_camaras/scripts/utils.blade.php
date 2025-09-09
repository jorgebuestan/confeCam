<script>
    console.log('utils.js cargado... Contiene funciones comunes.');

    /***********************************************************************************
     *                                                                                 *
     *              FUNCIONES UTILIZADAS PARA LOS SELECTORES DE FECHA                  *
     *                                                                                 *
     * *********************************************************************************/


    // Esta función convierte una cadena de fecha en un objeto Date.
    // Acepta los formatos "dd/mm/yyyy" y "yyyy-mm-dd".
    function convertirAFecha(fechaStr) {
        if (!fechaStr || typeof fechaStr !== 'string') return new Date('Invalid Date');
        const s = fechaStr.trim();

        // ISO: yyyy-mm-dd
        if (s.includes('-')) {
            const [Y, M, D] = s.split('-').map(n => parseInt(n, 10));
            return _validarPartesAFecha(D, M, Y);
        }

        // DMY: dd/mm/yyyy (estricto)
        const m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(s);
        if (!m) return new Date('Invalid Date');
        const d = parseInt(m[1], 10),
            M = parseInt(m[2], 10),
            Y = parseInt(m[3], 10);
        return _validarPartesAFecha(d, M, Y);

        // Valida partes y crea Date (estricto)
        function _validarPartesAFecha(d, m, y) {
            if (!Number.isInteger(d) || !Number.isInteger(m) || !Number.isInteger(y)) return new Date('Invalid Date');
            if (y < 1000 || m < 1 || m > 12 || d < 1 || d > 31) return new Date('Invalid Date');
            const dt = new Date(y, m - 1, d);
            // estricta: evita 31/02, etc.
            return (dt.getFullYear() === y && dt.getMonth() === m - 1 && dt.getDate() === d) ? dt : new Date(
                'Invalid Date');
        }
    }

    // Diferencia en años y meses desde fecha DMY hasta hoy (o fecha de referencia)
    function _diffAniosMesesDesde(fechaStr, hasta = new Date()) {
        const d = convertirAFecha(fechaStr);
        if (isNaN(d)) return null;

        let years = hasta.getFullYear() - d.getFullYear();
        let months = hasta.getMonth() - d.getMonth();

        // Si el día del mes aún no se ha cumplido, restamos 1 mes
        if (hasta.getDate() < d.getDate()) months -= 1;

        // Normalizar meses negativos
        if (months < 0) {
            years -= 1;
            months += 12;
        }

        return {
            years: Math.max(years, 0),
            months: Math.max(months, 0)
        };
    }

    // Formatea el objeto {years, months} a string "X años y Y meses" | "N meses" | "N años"
    function _formatearAniosMeses(diff) {
        if (!diff) return '';
        const y = diff.years,
            m = diff.months;
        const pY = (y === 1) ? 'año' : 'años';
        const pM = (m === 1) ? 'mes' : 'meses';

        if (y === 0 && m >= 0) return `${m} ${pM}`; // Solo meses (evita "0 años")
        if (m === 0) return `${y} ${pY}`; // Solo años
        return `${y} ${pY} y ${m} ${pM}`; // Años y meses
    }

    // Alias por compatibilidad: si en algún lugar llaman convertirFecha(...)
    function convertirFecha(fechaStr) {
        return convertirAFecha(fechaStr);
    }

    // Valida string "dd/mm/yyyy" (o "yyyy-mm-dd")
    function esFechaValida(fechaStr) {
        const dt = convertirAFecha(fechaStr);
        return !isNaN(dt.getTime());
    }

    // Años completos desde fecha DMY hasta hoy (o fecha de referencia)
    function calcularAntiguedadDesde(fechaStr, hasta = new Date()) {
        const f = convertirAFecha(fechaStr);
        if (isNaN(f)) return null;
        let y = hasta.getFullYear() - f.getFullYear();
        const m = hasta.getMonth() - f.getMonth();
        if (m < 0 || (m === 0 && hasta.getDate() < f.getDate())) y--;
        return Math.max(y, 0);
    }

    // Valida que la fecha de inicio sea mayor que la fecha de constitución
    // Si permitirIgual es true, permite que sean iguales (<= en vez de <)
    // Además, actualiza el campo de "Años de Creación" basado en la fecha de constitución
    function validarFechasYAntiguedad(selectorInicio, selectorFin, selectorError, selectorResultado, permitirIgual =
        false) {
        const vInicio = $(selectorInicio).val(); // Fecha de Constitución
        const vFin = $(selectorFin).val(); // Fecha de Inicio de Actividades

        // --- Validación cruzada: constitución < inicio ---
        if (vInicio && vFin) {
            const dInicio = convertirAFecha(vInicio);
            const dFin = convertirAFecha(vFin);

            if (isNaN(dInicio) || isNaN(dFin)) {
                $(selectorError).show(); // formato inválido
            } else {
                const a = dInicio.getTime(),
                    b = dFin.getTime();
                const ok = permitirIgual ? (a <= b) : (a < b);
                $(selectorError).toggle(!ok);
            }
        } else {
            $(selectorError).hide();
        }

        // --- Actualiza "Años de Creación" ---
        if (vInicio) {
            const diff = _diffAniosMesesDesde(vInicio); // {years, months}
            const texto = _formatearAniosMeses(diff); // "X años y Y meses" | "N meses" | "N años"
            $(selectorResultado).val(texto);
        } else {
            $(selectorResultado).val('');
        }
    }


    /***********************************************************************************
     *                                                                                 *
     *              FUNCIONES UTILIZADAS PARA CARGAR PROVINCIAS,                       *
     *                         CANTONES Y PARROQUIAS                                   *
     *                                                                                 *
     * *********************************************************************************/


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

    //ESTA FUNCION AYUDA EN LA GENERACION
    //DEL ARRAY DE LOS ITEMS SELECCIONADOS
    //EN ACTIVIDAD ECONOMICA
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

<script>
    $(document).ready(function() {

        console.log('archivo configuracion_datepicker.js cargado... Contiene configuración del datepicker.');


        /***********************************************************************************
         *                                                                                 *
         *                          CONFIGURACION DEL DATEPICKER                           *
         *                                                                                 *
         * *********************************************************************************/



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




        /***********************************************************************************
         *                                                                                 *
         *               CONFIGURACION DEL SELECT2 ACTIVIDADES ECONOMICAS                  *
         *                                                                                 *
         * *********************************************************************************/


        console.log(
            'configuracion_select2_actividades.js cargado... Contiene configuración del select2 para actividades económicas.'
        );

        // Estado global mínimo
        window.selectedItems = [];
        window.selectedItemsMod = [];
        window.totalSeleccionados = 0;
        window.totalSeleccionadosMod = 0;

        function syncHiddenInput(tipo = '') {
            const arr = (tipo === 'mod') ? window.selectedItemsMod : window.selectedItems;
            const hidden = (tipo === 'mod') ? '#hiddenSelectedItemsMod' : '#hiddenSelectedItems';
            $(hidden).val((arr || []).join(','));
            console.log('[syncHiddenInput]', {
                tipo,
                arr
            });
        }

        // Recalcula array + contador tomando la verdad desde los badges en pantalla
        function recalcState(listaId, modo) {
            const arr = $(`#${listaId} .selected-item`).map((i, el) => parseInt($(el).data('id'))).get();
            if (modo === 'mod') {
                window.selectedItemsMod = arr;
                window.totalSeleccionadosMod = arr.length;
            } else {
                window.selectedItems = arr;
                window.totalSeleccionados = arr.length;
            }
            syncHiddenInput(modo);
            return arr.length;
        }


        // Limpia TODO para el modal indicado
        function resetSelect2Actividades({
            modo,
            selectId,
            listaId,
            hiddenId
        }) {
            if (modo === 'mod') {
                window.selectedItemsMod = [];
                window.totalSeleccionadosMod = 0;
            } else {
                window.selectedItems = [];
                window.totalSeleccionados = 0;
            }
            $(`#${selectId} option`).prop('disabled', false).prop('selected', false);
            $(`#${listaId}`).empty();
            $(`#${selectId}`).val(null).trigger('change');
            $(`#${hiddenId}`).val('');
            console.log('[resetSelect2Actividades]', {
                modo,
                selectId,
                listaId,
                hiddenId
            });
        }

        function configurarSelect2Actividades({
            selectId,
            listaId,
            maxItems = 5,
            modo
        }) {
            const totalKey = (modo === 'mod') ? 'totalSeleccionadosMod' : 'totalSeleccionados';

            // Selección
            $(`#${selectId}`).on('select2:select', function(e) {
                const selectedId = parseInt(e.params.data.id);
                const selectedText = e.params.data.text;

                // --- DEFENSIVO: sincroniza estado antes de validar límite ---
                const actual = recalcState(listaId, modo);
                console.log('[select2:select] antes del límite', {
                    modo,
                    selectedId,
                    selectedText,
                    actual,
                    maxItems
                });


                // Límite contando lo ya precargado
                if (window[totalKey] >= maxItems) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Límite alcanzado',
                        text: `Solo puedes seleccionar hasta ${maxItems} actividades económicas.`,
                        backdrop: true,
                        allowOutsideClick: false,
                        allowEscapeKey: true
                    });

                    // Revertir selección visual (si select2 marcó algo)
                    const currentValues = ($(this).val() || []).filter(v => parseInt(v) !== selectedId);
                    $(this).val(currentValues).trigger('change');
                    return;
                }

                // Evitar duplicados: si ya existe badge, no lo vuelvas a añadir
                if ($(`#${listaId} .selected-item[data-id="${selectedId}"]`).length === 0) {
                    $(`#${listaId}`).append(`
          <span class="badge bg-${modo === 'mod' ? 'primary' : 'success'} me-2 selected-item" data-id="${selectedId}">
            ${selectedText} <span class="remove-item" style="cursor: pointer;">&times;</span>
          </span>
        `);
                    console.log('[ADD badge]', {
                        modo,
                        selectedId,
                        selectedText
                    });
                } else {
                    console.log('[SKIP dup badge]', {
                        modo,
                        selectedId
                    });
                }

                // Limpiar el select2 para siguiente búsqueda (modo "tagging")
                $(this).val(null).trigger('change');

                // Recalcular estado desde DOM (a prueba de desincronización)
                recalcState(listaId, modo);
            });

            // Quitar badge (X)
            $(`#${listaId}`).on('click', '.remove-item', function() {
                const badge = $(this).closest('.selected-item');
                const id = parseInt(badge.data('id'));
                badge.remove();

                // Rehabilitar opción en el select
                const $opt = $(`#${selectId} option[value="${id}"]`);
                $opt.prop('disabled', false).prop('selected', false);
                console.log('[REMOVE badge]', {
                    modo,
                    id
                });

                // Recalcular estado
                recalcState(listaId, modo);
            });

            // Si por alguna razón el usuario deselecciona desde el select2
            $(`#${selectId}`).on('select2:unselect', function(e) {
                const unselectedId = parseInt(e.params.data.id);
                $(`#${listaId} .selected-item[data-id="${unselectedId}"]`).remove();
                console.log('[select2:unselect]', {
                    modo,
                    unselectedId
                });
                recalcState(listaId, modo);
            });
        }

        // === Crear ===
        configurarSelect2Actividades({
            selectId: 'actividad_economica',
            listaId: 'selectedList',
            maxItems: 5,
            modo: ''
        });

        // === Editar (modal) ===
        configurarSelect2Actividades({
            selectId: 'actividad_economica_mod',
            listaId: 'selectedList_mod',
            maxItems: 5,
            modo: 'mod'
        });

        /* -----------------------
            Hooks de ciclo de vida
        ----------------------- */

        // Al CERRAR modales: limpiar estado y UI
        $('#ModalCrearCamara').on('hidden.bs.modal', function() {
            resetSelect2Actividades({
                modo: '',
                selectId: 'actividad_economica',
                listaId: 'selectedList',
                hiddenId: 'hiddenSelectedItems'
            });
        });

        $('#ModalModificarCamara').on('hidden.bs.modal', function() {
            resetSelect2Actividades({
                modo: 'mod',
                selectId: 'actividad_economica_mod',
                listaId: 'selectedList_mod',
                hiddenId: 'hiddenSelectedItemsMod'
            });
        });

        // Al ABRIR modales: recalc (por si traen precargas)
        $('#ModalCrearCamara').on('shown.bs.modal', function() {
            const len = recalcState('selectedList', '');
            console.log('[shown Crear] recalc len:', len);
        });

        $('#ModalModificarCamara').on('shown.bs.modal', function() {
            const len = recalcState('selectedList_mod', 'mod');
            console.log('[shown Editar] recalc len:', len);
        });

    });
</script>
