<script>
    console.log('utils.js cargado... Contiene funciones comunes.');

    window.logoDropzones = window.logoDropzones || {};

    function attachLogoDropzone(selector) {
        const $zone = $(selector);
        if (!$zone.length) {
            return null;
        }

        const $input = $zone.find('input[type="file"]');
        const $placeholder = $zone.find('.logo-placeholder');
        const $previewLink = $zone.find('.logo-preview-link');
        const $previewImage = $zone.find('.logo-preview');

        function setPreview(src, options = {}) {
            const preserveInput = Boolean(options.preserveInput);
            if (!src) {
                $zone.removeClass('has-preview');
                $placeholder.removeClass('d-none');
                $previewLink.addClass('d-none').attr('href', '#');
                $previewImage.attr('src', '');
                if (!options.keepInputValue && $input.length) {
                    $input.val('');
                }
                return;
            }

            $zone.addClass('has-preview');
            $placeholder.addClass('d-none');
            $previewImage.attr('src', src);
            $previewLink.attr('href', src).removeClass('d-none');
            if (!preserveInput && $input.length) {
                $input.val('');
            }
        }

        function reset(options = {}) {
            setPreview(null, {
                keepInputValue: Boolean(options.keepInputValue)
            });
        }

        function handleSelectedFiles(files) {
            if (!files || !files.length) {
                reset();
                return;
            }

            const file = files[0];
            if (!file || (file.type && !file.type.startsWith('image/'))) {
                reset();
                return;
            }

            const reader = new FileReader();
            reader.onload = function(event) {
                setPreview(event.target?.result || '', {
                    preserveInput: true
                });
            };
            reader.readAsDataURL(file);
        }

        $input.on('change', function() {
            handleSelectedFiles(this.files);
        });

        $zone.on('drag dragstart dragend dragover dragenter dragleave drop', function(e) {
            e.preventDefault();
            e.stopPropagation();
        });

        $zone.on('dragover dragenter', function() {
            $zone.addClass('is-dragover');
        });

        $zone.on('dragleave dragend drop', function() {
            $zone.removeClass('is-dragover');
        });

        $zone.on('drop', function(e) {
            const files = e.originalEvent?.dataTransfer?.files;
            if (files && files.length && $input.length) {
                if (window.DataTransfer) {
                    const dt = new DataTransfer();
                    dt.items.add(files[0]);
                    $input[0].files = dt.files;
                    handleSelectedFiles($input[0].files);
                } else {
                    handleSelectedFiles(files);
                }
            }
        });

        $zone.on('click', function(e) {
            const isInput = $(e.target).is('input[type="file"]');
            if (!isInput) {
                $input.trigger('click');
            }
        });

        const api = {
            setPreview,
            reset,
            input: $input[0] || null
        };

        window.logoDropzones[selector] = api;
        return api;
    }

    const logoDropzoneCreate = attachLogoDropzone('#logo-dropzone');
    const logoDropzoneEdit = attachLogoDropzone('#logo-dropzone-mod');

    $('#ModalCamara').on('hidden.bs.modal', function() {
        if (logoDropzoneCreate) {
            logoDropzoneCreate.reset();
        }
        const $ministerio = $('#ministerio_emisor_resolucion');
        if ($ministerio.length) {
            $ministerio.val('').trigger('change');
            const api = $ministerio.data('msApi');
            if (api && typeof api.rebuild === 'function') {
                api.rebuild();
            }
        }
    }).on('shown.bs.modal', function() {
        const now = new Date();
        const dia = String(now.getDate()).padStart(2, '0');
        const mes = String(now.getMonth() + 1).padStart(2, '0');
        const anio = now.getFullYear();
        const hora = String(now.getHours()).padStart(2, '0');
        const minuto = String(now.getMinutes()).padStart(2, '0');
        $('#fecha_registro_camara').val(`${dia}/${mes}/${anio} ${hora}:${minuto}`);
    });

    $('#ModalModificarCamara').on('hidden.bs.modal', function() {
        if (logoDropzoneEdit) {
            logoDropzoneEdit.reset();
        }
        $('#fecha_registro_camara_mod').val('');
        const $ministerioMod = $('#ministerio_emisor_resolucion_mod');
        if ($ministerioMod.length) {
            $ministerioMod.val('').trigger('change');
            const api = $ministerioMod.data('msApi');
            if (api && typeof api.rebuild === 'function') {
                api.rebuild();
            }
        }
    });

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


        /*=============================================================
           FUNCIONAMIENTO VISUAL Y OPERATIVO DEL SELECT2 
           PARA LAS ACTIVIDADES ECONOMICAS
           ============================================================*/

        (function() {
            function wireConfecamSelect(selectId, placeholder, opts = {}) {
                const settings = {
                    closeOnSelect: true,
                    single: false,
                    ...opts
                };
                const isSingle = Boolean(settings.single);

                const $sel = $('#' + selectId);
                if (!$sel.length || $sel.data('ms-wired')) {
                    return;
                }

                $sel.data('ms-wired', true);
                $sel.addClass('ms-hidden');

                const $wrap = $('<div class="ms"></div>');
                if (isSingle) {
                    $wrap.addClass('ms-single');
                }
                const $control = $(`
      <div class="ms-control" tabindex="0" role="combobox" aria-haspopup="listbox" aria-expanded="false">
        <input class="ms-input" type="text" placeholder="${placeholder || 'Buscar…'}" aria-label="Buscar">
      </div>
    `);
                const $drop = $('<div class="ms-dropdown" role="listbox"></div>');

                $sel.after($wrap.append($control, $drop));
                const $input = $control.find('.ms-input');

                function syncInputWithSelection() {
                    if (!isSingle) return;
                    const selectedOption = $sel.find('option:selected').first();
                    const text = selectedOption.length ? (selectedOption.text() || '').trim() : '';
                    $input.val(text);
                    $control.toggleClass('ms-has-value', text.length > 0);
                }

                function renderDropdown() {
                    const html = $sel.find('option').map(function() {
                        if (this.disabled || $(this).hasClass('d-none')) {
                            return '';
                        }
                        const val = this.value;
                        const label = ($(this).text() || '').trim();
                        const checked = this.selected ? ' checked' : '';
                        return `
          <div class="ms-option${checked}" data-value="${val}" data-label="${label.toLowerCase()}">
            <span>${label}</span>
          </div>`;
                    }).get().join('');

                    $drop.html(html || `
          <div class="ms-option ms-empty" data-value="">
            <span>Sin opciones disponibles</span>
          </div>`);

                    if (isSingle) {
                        syncInputWithSelection();
                    }
                }

                function syncChecksFromSelect() {
                    $sel.find('option').each(function() {
                        const value = this.value;
                        const $option = $drop.find(`.ms-option[data-value="${CSS.escape(value)}"]`);
                        $option.toggleClass('checked', this.selected);
                    });
                }

                function filter(q = '') {
                    const query = (q || '').toString().trim().toLowerCase();
                    $drop.children('.ms-option').each(function() {
                        if ($(this).hasClass('ms-empty')) {
                            this.style.display = query ? 'none' : '';
                            return;
                        }
                        const match = $(this).data('label')?.indexOf(query) !== -1;
                        this.style.display = match ? '' : 'none';
                    });
                }

                function open() {
                    $drop.addClass('show');
                    $control.attr('aria-expanded', 'true');
                    if (isSingle) {
                        $input.val('');
                        filter('');
                    }
                    $input.trigger('focus');
                }

                function close() {
                    $drop.removeClass('show');
                    $control.attr('aria-expanded', 'false');
                    if (isSingle) {
                        syncInputWithSelection();
                    } else {
                        $input.val('');
                        filter('');
                    }
                }

                function rebuild() {
                    const wasOpen = $drop.hasClass('show');
                    const currentQuery = $input.val();
                    renderDropdown();
                    syncChecksFromSelect();
                    if (currentQuery) {
                        filter(currentQuery);
                    }
                    if (wasOpen) {
                        open();
                    } else {
                        close();
                    }
                    if (isSingle && !wasOpen) {
                        syncInputWithSelection();
                    }
                }

                renderDropdown();
                syncChecksFromSelect();
                syncInputWithSelection();

                $sel.data('msApi', {
                    rebuild,
                    open,
                    close
                });
                $sel.on('ms:rebuild', rebuild);

                $control.on('click', function() {
                    if ($drop.hasClass('show')) {
                        close();
                    } else {
                        open();
                    }
                });

                $(document).on('click.confecam-ms-' + selectId, function(e) {
                    if (!$.contains($wrap[0], e.target)) {
                        close();
                    }
                });

                $input.on('input', function() {
                    filter($(this).val());
                });
                if (isSingle) {
                    $input.on('focus', function() {
                        this.select();
                    });
                }

                $drop.on('click', '.ms-option', function() {
                    if ($(this).hasClass('ms-empty')) {
                        return;
                    }
                    const val = $(this).data('value') + '';
                    const opt = $sel.find(`option[value="${CSS.escape(val)}"]`)[0];
                    if (!opt) {
                        return;
                    }

                    if (isSingle) {
                        if (opt.disabled) {
                            return;
                        }

                        $sel.val(val);
                        $sel.find('option').each(function() {
                            this.selected = this.value === val;
                        });
                        $drop.children('.ms-option').removeClass('checked');
                        $(this).addClass('checked');

                        $sel.trigger({
                            type: 'select2:select',
                            params: {
                                data: {
                                    id: val,
                                    text: opt.text
                                }
                            }
                        });

                        $sel.trigger('change');

                        if (settings.closeOnSelect) {
                            close();
                        }
                        return;
                    }

                    const wasSelected = !!opt.selected;
                    opt.selected = !wasSelected;
                    $(this).toggleClass('checked', opt.selected);

                    $sel.trigger({
                        type: opt.selected ? 'select2:select' : 'select2:unselect',
                        params: {
                            data: {
                                id: val,
                                text: opt.text
                            }
                        }
                    });

                    if (opt.selected && settings.closeOnSelect) {
                        close();
                    }

                    $sel.trigger('change');
                });

                $sel.on('change', syncChecksFromSelect);
                if (isSingle) {
                    $sel.on('change', syncInputWithSelection);
                }
            }

            function initMultiSelects() {
                wireConfecamSelect('actividad_economica', 'Busca actividades…', {
                    closeOnSelect: true
                });
                wireConfecamSelect('actividad_economica_mod', 'Busca actividades…', {
                    closeOnSelect: true
                });
                wireConfecamSelect('actividad_economica_est', 'Busca actividades…', {
                    closeOnSelect: false
                });
                wireConfecamSelect('ministerio_emisor_resolucion', 'Busca ministerio…', {
                    closeOnSelect: true,
                    single: true
                });
                wireConfecamSelect('ministerio_emisor_resolucion_mod', 'Busca ministerio…', {
                    closeOnSelect: true,
                    single: true
                });
            }

            $(initMultiSelects);

            $('#ModalCrearCamara').on('shown.bs.modal', initMultiSelects);
            $('#ModalModificarCamara').on('shown.bs.modal', initMultiSelects);

            window.initConfecamSelect = wireConfecamSelect;
        })();

        console.log('configuracion_validaciones.js cargado... Contiene validaciones de campos.');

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
            '#representante_legal',
            '#cargo_representante_legal',
            '#direccion_representante_legal',
            '#calle',
            '#manzana',
            '#numero',
            '#interseccion',
            '#referencia',

            // Campos del formulario de edición
            '#razon_social_mod',
            '#representante_legal_mod',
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


<script>
    /***********************************************************************************
     *                                                                                 *
     *    En este bloque se definen las validaciones para el registro de una cámara    *
     *                                                                                 *
     * *********************************************************************************/
    console.log('registro_validaciones cargado');

    $(document).ready(function() {
        $(document).on('click', '#btn-register-camara', function() {
            ejecutarValidacionesRegistroCamara(); // ahora se llama desde aquí
        });
    });

    async function ejecutarValidacionesRegistroCamara() {
        console.log("Click capturado");

        async function mostrarError(mensaje, tabSelector, inputSelector) {
            await Swal.fire({
                target: document.getElementById('ModalCamara'),
                icon: 'error',
                title: 'Error',
                text: mensaje,
                confirmButtonText: 'Aceptar',
                allowOutsideClick: false
            });
            $('.nav-tabs a[href="' + tabSelector + '"]').tab('show');
            $(inputSelector).focus();
        }

        const validaciones = [{
                cond: $('#fecha_ingreso').val() == "",
                msg: 'Debe ingresar la Fecha de Inscripción/Afiliación de la Cámara',
                tab: '#datos_generales',
                input: '#fecha_ingreso'
            },
            {
                cond: !/^\d{13}$/.test($('#ruc').val()),
                msg: 'El RUC debe tener 13 dígitos',
                tab: '#datos_generales',
                input: '#ruc'
            },
            {
                cond: $('#razon_social').val() == "",
                msg: 'Debe ingresar la Razón Social',
                tab: '#datos_generales',
                input: '#razon_social'
            },
            {
                cond: !/^\d{10}$/.test($('#cedula_representante_legal').val()),
                msg: 'La Cédula del Representante Legal debe tener 10 dígitos',
                tab: '#datos_generales',
                input: '#cedula_representante_legal'
            },
            {
                cond: $('#representante_legal').val() == "",
                msg: 'Debe ingresar el Nombre completo del Representante Legal',
                tab: '#datos_generales',
                input: '#representante_legal'
            },
            {
                cond: $('#telefono_representante_legal').val() == "",
                msg: 'Debe ingresar el Teléfono del Representante Legal',
                tab: '#datos_generales',
                input: '#telefono_representante_legal'
            },
            {
                cond: !/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test($('#correo_representante_legal')
                    .val()),
                msg: 'Debe registrar un correo con formato válido',
                tab: '#datos_generales',
                input: '#correo_representante_legal'
            },
            {
                cond: $('#cargo_representante_legal').val() == "",
                msg: 'Debe ingresar el Cargo del Representante Legal',
                tab: '#datos_generales',
                input: '#cargo_representante_legal'
            },
            {
                cond: $('#direccion_representante_legal').val() == "",
                msg: 'Debe ingresar la Dirección del Representante Legal',
                tab: '#datos_generales',
                input: '#direccion_representante_legal'
            },
            {
                cond: $('#tipo_regimen').val() == "-1",
                msg: 'Debe seleccionar un Tipo de Régimen',
                tab: '#datos_tributarios',
                input: '#tipo_regimen'
            },
            {
                cond: $('#fecha_registro').val() == "",
                msg: 'Debe ingresar la Fecha de Registro de la Cámara',
                tab: '#datos_tributarios',
                input: '#fecha_registro'
            },
            {
                cond: $('#fecha_constitucion').val() == "",
                msg: 'Debe ingresar la Fecha de Constitución de la Cámara',
                tab: '#datos_tributarios',
                input: '#fecha_constitucion'
            },
            {
                cond: $('#agente_retencion').val() == "-1",
                msg: 'Debe indicar si la Cámara es o no un Agente de Retención',
                tab: '#datos_tributarios',
                input: '#agente_retencion'
            },
            {
                cond: $('#contribuyente_especial').val() == "-1",
                msg: 'Debe indicar si la Cámara es o no un Contribuyente Especial',
                tab: '#datos_tributarios',
                input: '#contribuyente_especial'
            },
            {
                cond: $('#pais').val() == "-1",
                msg: 'Debe seleccionar el País',
                tab: '#datos_tributarios',
                input: '#pais'
            },
            {
                cond: $('#provincia').val() == "-1",
                msg: 'Debe seleccionar la Provincia',
                tab: '#datos_tributarios',
                input: '#provincia'
            },
            {
                cond: $('#canton').val() == "-1",
                msg: 'Debe seleccionar el Cantón',
                tab: '#datos_tributarios',
                input: '#canton'
            },
            {
                cond: $('#parroquia').val() == "-1",
                msg: 'Debe seleccionar la Parroquia',
                tab: '#datos_tributarios',
                input: '#parroquia'
            },
            {
                cond: $('#calle').val() == "",
                msg: 'Debe ingresar la Calle en la Dirección Tributaria',
                tab: '#datos_tributarios',
                input: '#calle'
            },
            {
                cond: $('#manzana').val() == "",
                msg: 'Debe ingresar la Manzana en la Dirección Tributaria',
                tab: '#datos_tributarios',
                input: '#manzana'
            },
            {
                cond: $('#numero').val() == "",
                msg: 'Debe ingresar el Número en la Dirección Tributaria',
                tab: '#datos_tributarios',
                input: '#numero'
            },
            {
                cond: $('#interseccion').val() == "",
                msg: 'Debe ingresar la Intersección en la Dirección Tributaria',
                tab: '#datos_tributarios',
                input: '#interseccion'
            },
            {
                cond: $('#referencia').val() == "",
                msg: 'Debe ingresar la Referencia en la Dirección Tributaria',
                tab: '#datos_tributarios',
                input: '#referencia'
            },
            {
                cond: $('#hiddenSelectedItems').val() == "",
                msg: 'Debe seleccionar al menos una Actividad Económica',
                tab: '#datos_tributarios',
                input: '#hiddenSelectedItems'
            }
        ];

        for (const v of validaciones) {
            if (v.cond) {
                await mostrarError(v.msg, v.tab, v.input);
                return;
            }
        }

        var fechaConstitucion = $('#fecha_constitucion').val();
        var fechaRegistro = $('#fecha_registro').val();

        if (fechaConstitucion && fechaRegistro) {
            var fechaConstitucionDate = convertirAFecha(fechaConstitucion);
            var fechaRegistroDate = convertirAFecha(fechaRegistro);

            if (!isNaN(fechaConstitucionDate.getTime()) && !isNaN(fechaRegistroDate.getTime())) {
                if (fechaConstitucionDate >= fechaRegistroDate) {
                    await Swal.fire({
                        target: document.getElementById('ModalCamara'),
                        icon: 'error',
                        title: 'Error',
                        text: 'La Fecha de Constitución debe ser menor a la Fecha de Registro',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#error-fecha-constitucion').show();
                    $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                    $('#fecha_constitucion').focus();
                    return;
                }
            }
        }

        console.log("Ejecutando enviarFormularioCamara");
        enviarFormularioCamara();
    }
</script>
