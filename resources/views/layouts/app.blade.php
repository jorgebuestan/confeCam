<!doctype html>
<html class="fixed">

<head>

    <!-- Basic -->
    <meta charset="UTF-8">

    <title>Cámara de Comercio</title>
    <meta name="keywords" content="HTML5 Admin Template" />
    <meta name="description" content="Porto Admin - Responsive HTML5 Template">
    <meta name="author" content="okler.net">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Mobile Metas -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

    @include('layouts.partials.styles')

    <!-- Especific Styles -->
    @stack('styles')

    <link rel="stylesheet" href="{{ asset('css/confecam-overrides.css') }}?v={{ time() }}">

</head>

<body>


    <section class="body">

        <!-- start: header -->
        @include('layouts.partials.header')

        <!--<div class="inner-wrapper"> -->
        <div class="inner-wrapper !flex !min-h-[calc(100vh-60px)] !h-full !w-full !pt-[60px]">
            <!-- start: sidebar -->
            @include('layouts.partials.sidebar')
            <!-- end: sidebar -->

            <!-- Main Content -->
            <section role="main" id="content-body"
                class="content-body !flex-grow !flex !flex-col !w-screen !px-0 !pt-0 md:!ml-64 ml-0 !overflow-y-auto !h-[calc(100vh-60px)]">
                {{-- <header class="py-3 px-4 flex items-center gap-4 content-header text-white">
                    <h4 class="font-bold">@yield('pagename', 'Dashboard')</h4>
                </header> --}}
                <main class="p-2 w-full !max-w-full">
                    @hasSection('content')
                        @yield('content')
                    @else
                        <div class="container mt-5">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h3>Bienvenido al Dashboard</h3>
                                        </div>
                                        <div class="card-body">
                                            <p>Esta es la página principal del sistema de la Cámara de Comercio. Utilice
                                                el
                                                menú de la izquierda para navegar por las diferentes secciones.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </main>
                @if (session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif
            </section>
        </div>
        <!-- end: page -->
    </section>
    @if (session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                let error = Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: '{{ session('error') }}',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false,
                }).then((result) => {
                    if (result.isConfirmed) {
                        console.error('Error' + ' - {{ session('error') }}');
                    }
                });
                return;
            });
        </script>
    @endif
    <!--Scripts globales -->
    @include('layouts.partials.scripts')

    <!-- Scripts específicos de la página -->
    @stack('scripts')

</body>

</html>
