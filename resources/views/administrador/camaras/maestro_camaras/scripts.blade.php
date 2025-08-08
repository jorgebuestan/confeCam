{{-- Solo si quieres usar alguna función personalizada de datepicker en español (y no está ya desde Porto) --}}
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/i18n/datepicker-es.js"></script>


<script>
    function showFile(id) {
        $.ajax({
            url: "{{ url('/administrador/camara/file/ver/') }}/" + id,
            type: "GET",
            dataType: "html",
            contentType: false,
            processData: false
        }).done(function(res) {
            console.log("Respuesta AJAX:", res);

            try {
                let response = JSON.parse(res);
                console.log("Objeto parseado:", response);

                if (response.response && response.response.url) {
                    let fileUrl = "{{ env('APP_URL') }}/storage/" + response.response.url;
                    console.log("Abriendo archivo en:", fileUrl);
                    window.open(fileUrl, '_blank');
                } else {
                    alert("No se pudo cargar el archivo.");
                }
            } catch (e) {
                console.error("Error al parsear JSON:", e, res);
                alert("Error en la respuesta del servidor.");
            }
        }).fail(function(res) {
            console.error("Error en la petición AJAX:", res);
            alert("Error al obtener el archivo.");
        });
    }

    function convertirFecha(fechaISO) {
        if (!fechaISO) return ''; // Maneja casos nulos o indefinidos
        const partes = fechaISO.split('-'); // Divide por guión
        return `${partes[2]}/${partes[1]}/${partes[0]}`; // Formato DD/MM/YYYY
    }

    function showFileDocumentoCargo(id) {
        $.ajax({
            url: "{{ asset('/documentosCargo/file/') }}/" + id,
            type: "get",
            dataType: "html",
            contentType: false,
            processData: false
        }).done(function(res) {
            url = JSON.parse(res).response.url
            //http://miexperienciaune.test/colaborador/
            //window.open('storage/'+url,'_blank');
            var rutaRaiz = window.location.origin;
            window.open(rutaRaiz + '/storage/' + url, '_blank');
        }).fail(function(res) {
            console.log(res)
        });
    }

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

        $('#btn-close').on('click', function() {
            $('#ModalModificarCamara').modal('hide');
        });

        $('#btn-more-info').on('click', function() {
            let camaraLogInsert = camara_selected.insert;
            let camaraLogUpdate = camara_selected.update;

            // Manejo del caso cuando camaraLogUpdate es vacío
            let lastItem = null;
            if (Array.isArray(camaraLogUpdate) && camaraLogUpdate.length > 0) {
                lastItem = camaraLogUpdate[camaraLogUpdate.length - 1];
            } else {
                lastItem = {
                    created_at: 'No hay modificaciones',
                    user: {
                        name: 'N/A'
                    }
                };
            }

            // Función para formatear fechas
            const formatDate = (dateString) => {
                if (dateString === 'No hay modificaciones') {
                    return dateString;
                }
                const options = {
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false, // Para formato 24 horas
                };
                return new Date(dateString).toLocaleDateString('es-ES', options);
            };

            // Formatear las fechas
            const formattedCreatedAt = formatDate(camaraLogInsert.created_at);
            const formattedUpdatedAt = formatDate(lastItem?.created_at);

            // Mostrar el modal con SweetAlert2
            const swalInfo = Swal.fire({
                target: document.getElementById('ModalModificarCamara'),
                title: 'Información adicional',
                html: `
                    <div class="container">
                        <div class="row">
                            <div class="col-12">
                                <h5><strong>Creación</strong></h5>
                                <p><strong>Usuario:</strong> ${camaraLogInsert.user.name}</p>
                                <p><strong>Fecha de creación:</strong> ${formattedCreatedAt}</p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <h5><strong>Última modificación</strong></h5>
                                <p><strong>Usuario:</strong> ${lastItem?.user?.name}</p>
                                <p><strong>Fecha de modificación:</strong> ${formattedUpdatedAt}</p>
                            </div>
                        </div>
                    </div>
                    `,
                showCloseButton: true,
                showConfirmButton: true,
                allowOutsideClick: false,
            });
        });

    });
    console.log("✅ Scripts maestro_camaras cargados correctamente");
</script>
