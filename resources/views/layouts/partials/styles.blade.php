<!-- Fuentes (opcional) -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Shadows+Into+Light&display=swap" rel="stylesheet">

<!-- Tu CSS y JS con Vite (si lo necesitas en esta vista) -->
@vite(['resources/css/app.css', 'resources/js/app.js'])

<!-- Bootstrap 5 (CSS) -->
<link rel="stylesheet" href="{{ URL::asset('porto/vendor/bootstrap/css/bootstrap.css') }}" />

<!-- Iconografía (elige las que uses) -->
<link rel="stylesheet" href="{{ URL::asset('porto/vendor/font-awesome/css/all.min.css') }}" />
{{-- <link rel="stylesheet" href="{{ URL::asset('porto/vendor/boxicons/css/boxicons.min.css') }}" /> --}}
{{-- <link rel="stylesheet" href="{{ URL::asset('porto/vendor/elusive-icons/css/elusive-icons.css') }}" /> --}}

<!-- jQuery UI (solo si lo usas) –– elige UNA fuente, local o CDN (no ambas) -->
{{-- LOCAL: --}}
{{-- <link rel="stylesheet" href="{{ URL::asset('porto/vendor/jquery-ui/jquery-ui.css') }}" /> --}}
{{-- O CDN: --}}
<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">

<!-- Select2 -->
<link rel="stylesheet" href="{{ URL::asset('porto/vendor/select2/css/select2.css') }}" />
<link rel="stylesheet" href="{{ URL::asset('porto/vendor/select2-bootstrap-theme/select2-bootstrap.min.css') }}" />

<!-- DataTables Bootstrap 5 -->
<link rel="stylesheet" href="{{ URL::asset('porto/vendor/datatables/media/css/dataTables.bootstrap5.css') }}" />

<!-- Plugins que NO necesitas para este módulo, mejor NO cargarlos -->
<link rel="stylesheet" href="{{ URL::asset('porto/vendor/magnific-popup/magnific-popup.css') }}" />
<link rel="stylesheet" href="{{ URL::asset('porto/vendor/pnotify/pnotify.custom.css') }}" />
<link rel="stylesheet" href="{{ URL::asset('porto/vendor/morris/morris.css') }}" />
<link rel="stylesheet" href="{{ URL::asset('porto/vendor/bootstrap-multiselect/css/bootstrap-multiselect.css') }}" />

<!-- Lightbox: SOLO CSS si lo usas; el JS va en el bloque de scripts, no aquí -->
{{-- <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet"> --}}

<style>
    .dashed-line {
        border-left: 1px dashed #000;
        border-right: 1px dashed #000;
    }

    .dashed-line-left {
        border-left: 1px dashed #000;
    }

    .m-btn {
        background-color: #264025;
        /* Cambia el color de fondo */
        color: white;
        /* Cambia el color del texto */
    }

    .r-btn {
        background-color: #4C804A;
        /* Cambia el color de fondo */
        color: white;
        /* Cambia el color del texto */
    }

    .b-btn {
        background-color: #73C070;
        /* Cambia el color de fondo */
        color: white;
        /* Cambia el color del texto */
    }

    .mb-btn {
        background-color: #79CC76;
        /* Cambia el color de fondo */
        color: white;
        /* Cambia el color del texto */
    }

    .content-header {
        background: linear-gradient(to right, #0399E3, #42AFA2, #73C070);
        /* jbuestan */
        box-shadow: 1px 3px 0 1px #CCCCCC;
    }


    #dataTable tbody tr {
        height: 30px !important;
        /* Establece una altura fija más pequeña */
    }

    #dataTable tbody td {
        padding: 5px 8px;
        /* Ajusta el relleno */
        font-size: 12px;
        /* Tamaño de la letra */
        vertical-align: middle;
        /* Centra el contenido verticalmente */
        line-height: 1.2;
        /* Altura de línea controlada */
    }

    #dataTable thead th {
        padding: 5px 8px;
        /* Ajusta el relleno de los encabezados */
        font-size: 10px;
        /* Tamaño de la letra */
        vertical-align: middle;
        /* Centra verticalmente el texto */
        line-height: 1.2;
        /* Altura de línea controlada */
    }

    .d-flex {
        align-items: center !important;
        /* Asegura que los elementos estén centrados verticalmente */
    }

    .btn {
        margin: 0 !important;
        /* Remueve márgenes que puedan causar desplazamientos */
        line-height: 1 !important;
        /* Ajusta la altura de línea */
        display: flex;
        /* Asegura que el contenido del botón esté centrado */
        align-items: center;
        justify-content: center;
    }

    .btn-sm {
        height: auto !important;
        /* Asegura que no haya alturas fijas que desalineen */
        padding: 5px 10px !important;
        /* Aplica un relleno uniforme */
    }

    .boton-container {
        position: relative;
        border-radius: 10px;
        padding: 10px;
        display: flex;
        align-items: flex-end;
        justify-content: center;
        min-height: 100px;
        overflow: hidden;
    }

    /* Fondo de Cédula */
    .boton-cedula::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image: url('{{ asset('storage/fondos/cedula.jpg') }}');
        background-size: cover;
        background-repeat: no-repeat;
        background-position: center;
        filter: grayscale(100%);
        z-index: 1;
        border-radius: 10px;
    }

    /* Fondo de Foto */
    .boton-foto::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image: url('{{ asset('storage/fondos/foto.jpg') }}');
        background-size: cover;
        background-repeat: no-repeat;
        background-position: center;
        filter: grayscale(100%);
        z-index: 1;
        border-radius: 10px;
    }

    /* Fondo de Nombramiento */
    .boton-nombramiento::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image: url('{{ asset('storage/fondos/nombramientos.jpg') }}');
        background-size: cover;
        background-repeat: no-repeat;
        background-position: center;
        filter: grayscale(100%);
        z-index: 1;
        border-radius: 10px;
    }

    /* Fondo de RUC */
    .boton-ruc::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image: url('{{ asset('storage/fondos/ruc.png') }}');
        background-size: cover;
        background-repeat: no-repeat;
        background-position: center;
        filter: grayscale(100%);
        z-index: 1;
        border-radius: 10px;
    }

    /* Fondo de Varios */
    .boton-varios::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image: url('{{ asset('storage/fondos/documentos.jpg') }}');
        background-size: cover;
        /* background-size: 100% 100%;  Se ajusta completamente al div */
        background-repeat: no-repeat;
        background-position: center;
        filter: grayscale(100%);
        z-index: 1;
        border-radius: 10px;
    }

    /* Fondo de Paper */
    .boton-paper::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image: url('{{ asset('storage/fondos/escrituras.jpeg') }}');
        background-size: cover;
        /* background-size: 100% 100%;  Se ajusta completamente al div */
        background-repeat: no-repeat;
        background-position: center;
        filter: grayscale(100%);
        z-index: 1;
        border-radius: 10px;
    }

    .boton-estatutos::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image: url('{{ asset('storage/fondos/estatutos.png') }}');
        background-size: cover;
        /* background-size: 100% 100%;  Se ajusta completamente al div */
        background-repeat: no-repeat;
        background-position: center;
        filter: grayscale(100%);
        z-index: 1;
        border-radius: 10px;
    }

    /* Para asegurarse de que el botón se vea correctamente */
    .boton-container button {
        position: relative;
        z-index: 2;
        margin-bottom: 10px;
    }

    .row-background {
        background-image: url('{{ asset('storage/fondos/documentos_gris.jpg') }}');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        padding: 20px 0;
        border-radius: 15px;
        /* Esquinas redondeadas */
        position: relative;
    }

    /* Deshabilitar la escala de grises específicamente para los botones */
    .row-background .btn,
    /* Aplica a botones con clase 'btn' */
    .row-background button {
        /* Aplica a todos los botones */
        filter: none !important;
        /* Usa !important para asegurarnos de que no se sobrescriba */
        position: relative;
        z-index: 1;
        /* Asegura que los botones estén por encima de la imagen */
    }

    .rowborder {
        margin: 0;
        /* Establece el margen deseado */
        padding: 10px;
        /* Añade un relleno interno para separar el contenido del margen */
        border: 2px solid #ccc;
        /* Añade un borde para crear el efecto rectangular */
        border-radius: 10px;
        /* Agrega bordes circulares en las esquinas */
        box-sizing: border-box;
        /* Incluye el borde y el relleno en el tamaño total del elemento */
    }
</style>

<!-- Theme CSS -->
<link rel="stylesheet" href="{{ URL::asset('porto/css/theme.css') }}" />

<!-- Skin CSS -->
<link rel="stylesheet" href="{{ URL::asset('porto/css/skins/default.css') }}" />

<!-- Theme Custom CSS -->
<link rel="stylesheet" href="{{ URL::asset('porto/css/custom.css') }}">

<!-- Head Libs -->
<script src="{{ URL::asset('porto/vendor/modernizr/modernizr.js') }}"></script>

<!-- jbuestan -->
{{-- <link rel="stylesheet" href="{{ URL::asset('css/landing.css') }}"> --}}


<style>
    .url-container {
        text-align: center;
    }

    .url-container a {
        color: #242B4E;
        /* Cambia el color del texto del enlace dentro del contenedor */
        /* Otros estilos para el enlace si es necesario */
        font-family: 'Kanit';
    }

    .header {
        position: relative;
        z-index: 10;
    }

    .header #user-dropdown {
        position: absolute;
        z-index: 9999;
    }

    #user-dropdown {
        position: absolute;
        top: 100%;
        right: 0;
        min-width: 200px;
        max-width: 300px;
        /* Limit the maximum width */
        max-height: 300px;
        /* Set max height for scrollable content */
        overflow-y: auto;
        /* Add vertical scroll if content exceeds max height */
        margin-top: 0.5rem;
        background-color: white;
        border: 1px solid #ccc;
        border-radius: 0.5rem;
        z-index: 9999;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    #user-dropdown span {
        word-wrap: break-word;
        /* Ensure long text wraps to the next line */
        white-space: normal;
        /* Prevent text from overflowing */
    }
</style>
