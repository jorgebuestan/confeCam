<script>
    $(document).ready(function() {
        // Estado global mínimo
        window.selectedItems = [];
        window.selectedItemsMod = [];
        window.totalSeleccionados = 0;
        window.totalSeleccionadosMod = 0;

        function syncHiddenInput(tipo = '') {
            const arr = (tipo === 'mod') ? window.selectedItemsMod : window.selectedItems;
            const hidden = (tipo === 'mod') ? '#hiddenSelectedItemsMod' : '#hiddenSelectedItems';
            $(hidden).val((arr || []).join(','));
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

                // Recalcular estado
                recalcState(listaId, modo);
            });

            // Si por alguna razón el usuario deselecciona desde el select2
            $(`#${selectId}`).on('select2:unselect', function(e) {
                const unselectedId = parseInt(e.params.data.id);
                $(`#${listaId} .selected-item[data-id="${unselectedId}"]`).remove();
                recalcState(listaId, modo);
            });
        }

        // === Crear ===
        configurarSelect2Actividades({
            selectId: 'actividad_economica',
            listaId: 'selectedList',
            modo: ''
        });

        // === Editar (modal) ===
        configurarSelect2Actividades({
            selectId: 'actividad_economica_mod',
            listaId: 'selectedList_mod',
            modo: 'mod'
        });

        // Cuando cierres el modal, deja todo limpio
        $('#ModalModificarCamara').on('hidden.bs.modal', function() {
            window.selectedItemsMod = [];
            window.totalSeleccionadosMod = 0;
            $('#actividad_economica_mod option').prop('disabled', false);
            $('#selectedList_mod').empty();
            $('#actividad_economica_mod').val(null).trigger('change');
            $('#hiddenSelectedItemsMod').val('');
        });

    });
</script>
