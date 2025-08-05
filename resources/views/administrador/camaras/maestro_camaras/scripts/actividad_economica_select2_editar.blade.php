<!-- Bloque de código que controla el Select2 de actividad económica (modo edición) -->

<script>
    $(document).ready(function() {
        $('#actividad_economica_mod').select2({
            placeholder: "Selecciona una o más opciones",
            width: '100%',
            allowClear: true
        });

        // Variable global para actividades económicas seleccionadas en modo edición
        window.selectedItemsMod = [];

        // Manejar selección de elementos
        $('#actividad_economica_mod').on('select2:select', function(e) {
            const selectedId = parseInt(e.params.data.id);
            const selectedText = e.params.data.text;

            if (!window.selectedItemsMod.includes(selectedId)) {
                window.selectedItemsMod.push(selectedId);

                $('#selectedList_mod').append(`
                    <span class="badge bg-primary me-2 selected-item" data-id=${selectedId}>
                        ${selectedText} <span class="remove-item" style="cursor: pointer;">&times;</span>
                    </span>
                `);

                syncHiddenInput('mod'); // Usa función global
            }

            $(this).val([]).trigger('change');
        });

        // Manejar eliminación de elementos seleccionados (badge)
        $('#selectedList_mod').on('click', '.remove-item', function() {
            const badge = $(this).closest('.selected-item');
            const id = parseInt(badge.data('id'));

            window.selectedItemsMod = window.selectedItemsMod.filter(item => item !== id);
            console.log(
                `Eliminado del array Mod: ${id}, Nuevo contenido Mod: ${window.selectedItemsMod}`);

            badge.remove();

            const optionElement = $(`#actividad_economica_mod option[value=${id}]`);
            optionElement.prop('disabled', false).prop('selected', false);

            syncHiddenInput('mod'); // Usa función global
        });

        // Sincronizar al quitar desde el dropdown
        $('#actividad_economica_mod').on('select2:unselect', function(e) {
            const unselectedId = parseInt(e.params.data.id);

            $(`#selectedList_mod .selected-item[data-id=${unselectedId}]`).remove();

            window.selectedItemsMod = window.selectedItemsMod.filter(item => item !== unselectedId);
            console.log(
                `Eliminado desde dropdown Mod: ${unselectedId}, Nuevo contenido Mod: ${window.selectedItemsMod}`
                );

            syncHiddenInput('mod'); // Usa función global
        });
    });
</script>
