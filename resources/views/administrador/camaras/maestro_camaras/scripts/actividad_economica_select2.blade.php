<!-- Bloque de código que controla el Select2 de actividad económica -->

<script>
    $(document).ready(function() {
        // Declarar variable global para que pueda ser accedida por syncHiddenInput()
        window.selectedItems = [];

        $('#actividad_economica').on('select2:select', function(e) {
            const selectedId = parseInt(e.params.data.id);
            const selectedText = e.params.data.text;

            if (window.selectedItems.length >= 5) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Límite alcanzado',
                    text: 'Solo puedes seleccionar hasta 5 actividades económicas.',
                    backdrop: true,
                    allowOutsideClick: false,
                    allowEscapeKey: true
                });

                let currentValues = $(this).val();
                currentValues = currentValues.filter(val => parseInt(val) !== selectedId);
                $(this).val(currentValues).trigger('change');
                return;
            }

            if (!window.selectedItems.includes(selectedId)) {
                window.selectedItems.push(selectedId);
                $('#selectedList').append(`
                    <span class="badge bg-success me-2 selected-item" data-id="${selectedId}">
                        ${selectedText} <span class="remove-item" style="cursor: pointer;">&times;</span>
                    </span>
                `);
                syncHiddenInput(); // Llama a la función global
            }

            $(this).val([]).trigger('change');
        });

        $('#selectedList').on('click', '.remove-item', function() {
            const badge = $(this).closest('.selected-item');
            const id = parseInt(badge.data('id'));

            window.selectedItems = window.selectedItems.filter(item => item !== id);
            console.log(`Eliminado del array: ${id}, Nuevo contenido: ${window.selectedItems}`);

            badge.remove();

            const optionElement = $(`#actividad_economica option[value="${id}"]`);
            optionElement.prop('disabled', false).prop('selected', false);

            syncHiddenInput(); // Llama a la función global
        });

        $('#actividad_economica').on('select2:unselect', function(e) {
            const unselectedId = parseInt(e.params.data.id);

            $(`#selectedList .selected-item[data-id="${unselectedId}"]`).remove();
            window.selectedItems = window.selectedItems.filter(item => item !== unselectedId);
            console.log(
                `Eliminado desde dropdown: ${unselectedId}, Nuevo contenido: ${window.selectedItems}`
                );

            syncHiddenInput(); // Llama a la función global
        });
    });
</script>
