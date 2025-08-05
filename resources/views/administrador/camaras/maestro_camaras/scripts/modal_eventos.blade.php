<script>
    $(document).ready(function() {
        $('#ModalCamara').on('show.bs.modal', function() {
            selectedItems = [];
            $('#selectedList').empty();
            $('#hiddenSelectedItems').val('');
            $('#actividad_economica').val([]).trigger('change');
            $('#actividad_economica option:selected').prop('selected', false);
            console.log('Modal abierto, campos limpios');
        });

        $('#ModalCamara').on('hidden.bs.modal', function() {
            selectedItems = [];
            $('#selectedList').empty();
            $('#hiddenSelectedItems').val('');
            $('#actividad_economica').val([]).trigger('change');
            $('#actividad_economica option:selected').prop('selected', false);
            console.log('Modal cerrado, campos limpios');
        });
    });
</script>
