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

    /* -----------------------------------------------------
       Funciones para el tab de Archivos del modal de crear
       ----------------------------------------------------- */

    $(function() {
        /* ========= 0) Helper: obtener ID de cámara de la página ========= */
        const getCamaraId = () =>
            $('#page_camara_id').val() ||
            $('meta[name="camara-id"]').attr('content') || '';

        /* ========= 1) DataTable con buscador y responsive ========= */
        $('#tabla-obligaciones').DataTable({
            paging: false,
            info: false,
            ordering: false,
            responsive: true
        });

        /* ========= 2) Habilitar/Deshabilitar botón y file por checkbox ========= */
        // Habilitar/Deshabilitar solo por checkbox
        $(document).on('change', '.ck-tipo-doc', function() {
            const id = $(this).data('id');
            const checked = this.checked;

            const $btn = $(`.btn-agregar-archivo[data-id="${id}"]`);
            const $inpF = $(`.inp-archivo[data-id="${id}"]`);
            const $tit = $(`.inp-titulo[data-id="${id}"]`);
            const $tag = $(`.nombre-archivo[data-id="${id}"]`);

            $btn.prop('disabled', !checked); // ← quitar filtro por camaraId
            $inpF.prop('disabled', !checked);

            if (!checked) {
                $inpF.val('');
                $tit.val('');
                $tag.text('').removeClass('bg-success').addClass('bg-secondary');
            }
        });

        /* ========= 3) Abrir modal único desde cualquier "Agregar" ========= */
        $(document).on('click', '.btn-agregar-archivo', function() {
            const tipoId = $(this).data('id');
            const $row = $(this).closest('tr');
            const oblig = ($row.find('td:first').data('name') || $row.find('td:first').text()).trim();
            const tituloActual = $(`.inp-titulo[data-id="${tipoId}"]`).val() || '';

            // Inyecta datos en el modal
            $('#md_tipoDoc').val(tipoId);
            $('#md_nombreArchivo').val(tituloActual);
            $('#md_file').val('');
            $('#md_titulo_modal').text(`Subir documento: ${oblig}`);
            $('#md_obligacion_nombre').text(oblig);

            new bootstrap.Modal(document.getElementById('ModalDocumentoCamara')).show();
        });

        /* ========= 4) Guardar desde el modal único (subir por AJAX) ========= */
        $('#md_btn_guardar').on('click', async function() {
            const camaraId = $('#page_camara_id').val() || $('meta[name="camara-id"]').attr(
                'content') || '';
            const tipoDoc = $('#md_tipoDoc').val();
            const nombre = $('#md_nombreArchivo').val().trim();
            const file = $('#md_file')[0].files[0];

            if (!nombre) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Falta el nombre',
                    text: 'Ingrese el nombre del archivo.'
                });
                return;
            }
            if (!file) {
                await Swal.fire({
                    icon: 'warning',
                    title: 'Falta el archivo',
                    text: 'Seleccione un archivo.'
                });
                return;
            }

            // === MODO CREACIÓN (sin camaraId): NO llamamos backend, solo reflejamos en la tabla ===
            if (!camaraId) {
                // Guardar el título en el hidden de la fila
                $(`.inp-titulo[data-id="${tipoDoc}"]`).val(nombre);

                // Copiar el archivo al input file oculto de la fila
                const $inpFila = $(`.inp-archivo[data-id="${tipoDoc}"]`)[0];
                if ($inpFila) {
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    $inpFila.files = dt.files;
                }

                // Actualizar badge con el nombre del archivo
                const $badge = $(`.nombre-archivo[data-id="${tipoDoc}"]`);
                $badge.text(file.name).removeClass('bg-secondary').addClass('bg-success');

                await Swal.fire({
                    icon: 'success',
                    title: 'Listo',
                    text: 'El archivo se adjuntará al guardar la Cámara.'
                });
                bootstrap.Modal.getInstance(document.getElementById('ModalDocumentoCamara'))
                    ?.hide();
                return;
            }

            // === MODO EDICIÓN (con camaraId): Subimos por AJAX ===
           const fd = new FormData();
           fd.append('_token', $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val());
           fd.append('id_camara', camaraId);
           fd.append('tipoDoc',   tipoDoc);
           fd.append('nombreArchivo', nombre);
           fd.append('file', file);

            await Swal.fire({
                title: 'Subiendo archivo',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                    url: "{{ route('admin.registrar_documento_camara') }}",
                    type: "POST",
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: "json"
                })
                .done(async function(res) {
                    Swal.close();

                    if (typeof res === 'string') {
                        try {
                            res = JSON.parse(res);
                        } catch {
                            res = {
                                success: true,
                                response: {
                                    msg: res
                                }
                            };
                        }
                    }
                    const msg = res.message || res?.response?.msg ||
                        'Documento guardado correctamente.';

                    // Reflejar en la fila
                    $(`.inp-titulo[data-id="${tipoDoc}"]`).val(nombre);
                    const $inpFila = $(`.inp-archivo[data-id="${tipoDoc}"]`)[0];
                    if ($inpFila) {
                        const dt = new DataTransfer();
                        dt.items.add(file);
                        $inpFila.files = dt.files;
                    }
                    const $badge = $(`.nombre-archivo[data-id="${tipoDoc}"]`);
                    $badge.text(file.name).removeClass('bg-secondary').addClass(
                        'bg-success');

                    await Swal.fire({
                        icon: res.success === false ? 'warning' : 'success',
                        title: res.success === false ? 'Atención' : '¡Éxito!',
                        text: msg,
                        allowOutsideClick: false
                    });
                    bootstrap.Modal.getInstance(document.getElementById(
                        'ModalDocumentoCamara'))?.hide();
                })
                .fail(async function(xhr) {
                    Swal.close();
                    let msg = 'Ocurrió un error al subir el archivo.';
                    if (xhr.status === 419) msg =
                        'Sesión expirada (419). Recarga la página.';
                    else if (xhr.responseJSON?.error) msg = xhr.responseJSON.error;
                    else if (xhr.responseText) {
                        try {
                            msg = JSON.parse(xhr.responseText).error || xhr.responseText;
                        } catch {}
                    }
                    await Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: msg
                    });
                });
        });

        /* ========= 5) Utilidades existentes (ver/eliminar) ========= */
        window.showFile = function(id) {
            $.ajax({
                url: "{{ asset('/administrador/camara/file/ver/') }}/" + id,
                type: "GET",
                dataType: "html"
            }).done(function(res) {
                try {
                    const data = JSON.parse(res);
                    const url = data?.response?.url;
                    if (url) window.open("{{ env('APP_URL') }}/storage/" + url, '_blank');
                    else Swal.fire({
                        icon: 'warning',
                        title: 'Sin archivo',
                        text: 'No se encontró la URL del documento.'
                    });
                } catch {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Respuesta inválida del servidor.'
                    });
                }
            }).fail(function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo obtener el archivo.'
                });
            });
        };

        window.deleteArchivo = function(id) {
            Swal.fire({
                title: '¿Estás seguro?',
                text: '¡No podrás recuperar el archivo una vez eliminado!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                allowOutsideClick: false
            }).then((r) => {
                if (!r.isConfirmed) return;
                $.ajax({
                    url: "{{ asset('/administrador/camara/file/eliminar/') }}/" + id,
                    type: "GET",
                    dataType: "html"
                }).done(function(res) {
                    let msg = 'El archivo ha sido eliminado.';
                    try {
                        msg = JSON.parse(res).response?.msg || msg;
                    } catch {}
                    Swal.fire({
                        icon: 'success',
                        title: 'Eliminado',
                        text: msg
                    }).then(() => location.reload());
                }).fail(function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Hubo un problema al intentar eliminar el archivo.'
                    });
                });
            });
        };
    });









    /* 
    ---------------------------------------------------------------
                    Eventos de los modales al crear
    --------------------------------------------------------------- */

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
