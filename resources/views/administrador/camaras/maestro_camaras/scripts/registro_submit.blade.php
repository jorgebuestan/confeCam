<script>
    console.log("Inicio de función enviarFormularioCamara");
    function enviarFormularioCamara() {
        const formData = new FormData(document.getElementById("ModalCamara"));

        Swal.fire({
            target: document.getElementById('ModalCamara'),
            title: 'Enviando datos para registro de Cámara',
            text: 'Por favor espere',
            icon: 'info',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading()
            }
        });

        $.ajax({
            url: "{{ route('admin.registrar_camara') }}",
            type: "POST",
            data: formData,
            dataType: "json",
            cache: false,
            contentType: false,
            processData: false
        }).done(function(res) {
            Swal.close();
            Swal.fire({
                target: document.getElementById('ModalCamara'),
                icon: 'success',
                title: 'Éxito',
                text: res.message,
                confirmButtonText: 'Aceptar'
            }).then(() => {
                            $('#ModalCamara').modal('hide');
                            $('#ModalCamara form')[0].reset();  // Resetea el formulario dentro del modal
                            location.reload(); // si quieres refrescar la página
                        });

            // Recarga con timestamp para evitar cache
            window.location.href = window.location.href.split('?')[0] + '?noCache=' + new Date().getTime();
        }).fail(function(res) {
            Swal.close();
            if (res.status === 422 && res.responseJSON?.error) {
                Swal.fire({
                    target: document.getElementById('ModalCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: res.responseJSON.error,
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
            } else {
                Swal.fire({
                    target: document.getElementById('ModalCamara'),
                    icon: 'error',
                    title: 'Error',
                    text: 'Ocurrió un error al registrar la cámara.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false
                });
            }
            console.error(res.responseText);
        });
    }
</script>
