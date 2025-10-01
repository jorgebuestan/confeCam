@extends('dashboard')

@section('pagename')
    Establecimientos por Socio
@endsection

@section('content')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .rowborder {
            margin: 20px;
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

        /* Contenedor de elementos seleccionados */
        .container-selected-items {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5em;
            max-width: 100%;
            max-height: 90px;
            overflow-x: hidden;
            align-items: flex-start;
        }

        .selected-item {
            display: inline-block;
            word-wrap: break-word;
            word-break: break-word;
            white-space: normal;
            max-width: 100%;
            /* Adjust if container size is fixed */
            overflow-wrap: break-word;
            padding: 0.5em;
            background-color: #f9f9f9;
            border: 1px solid #ccc;
            color: white;
            border-radius: 0.25em;
            box-sizing: border-box;
        }

        .selected-items .badge {
            font-size: 12px;
            padding: 8px 15px;
            margin: 5px 5px 0 0;
            display: inline-block;
            background-color: #007bff;
            color: #fff;
            border-radius: 3px;
        }

        .selected-items .badge .remove-item {
            margin-left: 5px;
            display: inline;
            color: #fff;
            font-weight: bold;
            cursor: pointer;
        }

        .selected-items .badge .remove-item:hover {
            color: #ff0000;
        }

        input:where(:not([type])):focus,
        [multiple]:focus,
        [type='search']:focus,
        select:focus {
            outline: 2px solid transparent;
            outline-offset: 2px;
            --tw-ring-inset: var(--tw-empty,
                    /*!*/
                    /*!*/
                );
            --tw-ring-offset-width: 0px;
            --tw-ring-offset-color: #fff;
            /* --tw-ring-color: #2563eb; */
            --tw-ring-offset-shadow: var(--tw-ring-inset) 0 0 0 var(--tw-ring-offset-width) transparent !important;
            --tw-ring-shadow: var(--tw-ring-inset) 0 0 0 calc(1px + var(--tw-ring-offset-width)) transparent !important;
            /* box-shadow: var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow); */
            border-color: transparent !important;
        }
    </style>



    <div class="container">
        <div class="row">
            <div class="col-lg-11 text-end">
                &nbsp;
            </div>
            <div class="col-lg-1">
                <a href="{{ route('dashboard') }}" id="videoLink">
                    <button type="button" class="mb-1 mt-1 me-1 btn btn-primary">Regresar</button>
                </a>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12 text-end">
                &nbsp;
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <section class="card" id="w3">
                    <header class="card-header">
                        <h2 class="card-title">Gestión de Establecimientos por Socio</h2>
                    </header>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-12">
                                        @can('Socios - Establecimientos - Crear')
                                            <button id="abrirModal" class="btn btn-primary mb-3">Agregar Nuevo Registro</button>
                                        @endcan
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                @if (!$puedeVerTodas)
                                                    <span class="badge bg-info">
                                                        Cámara: {{ optional($user->camara)->razon_social ?? '—' }}
                                                    </span>
                                                @else
                                                    <label class="form-label">Cámara</label>
                                                    <select id="camara_id" class="form-control" data-plugin-selectTwo>
                                                        {{-- Valor vacío = "Todas" (el backend no filtra por cámara cuando está vacío) --}}
                                                        <option value="">Todas</option>
                                                        @foreach ($camarasOptions as $id => $nombre)
                                                            <option value="{{ $id }}">{{ $nombre }}</option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label">Estado</label>
                                                <select id="estado" class="form-control" data-plugin-selectTwo>
                                                    <option value="">Todos</option>
                                                    <option value="1">Abierto</option>
                                                    <option value="2">Cerrado</option>
                                                </select>
                                            </div>
                                        </div>

                                        <label class="form-label">Socio</label>
                                        <select id="socio" name="socio" class="form-control" data-plugin-selectTwo>
                                            @if ($puedeVerTodas)
                                                <option value="-1">Seleccionar un socio</option>
                                                <option value="all">Todos</option>
                                            @else
                                                {{-- Usuarios sin permiso: sí pre-cargamos sus socios (filtrados por su cámara desde el controlador) --}}
                                                <option value="-1">Seleccionar un socio</option>
                                                <option value="all">Todos</option>
                                                @foreach ($sociosSelect as $id => $descripcion)
                                                    <option value="{{ $id }}">{{ $descripcion }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>

                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col">
                                <section class="card">
                                    <header class="card-header">
                                        <h2 class="card-title">Listado de Establecimientos Registrados por Socio</h2>
                                    </header>
                                    <div class="card-body overflow-x-auto max-w-full">
                                        <table class="table table-bordered table-striped mb-0" id="dataTable">
                                            <thead>
                                                <tr>
                                                    <th>Fecha de Inicio de Actividades</th>
                                                    <th>Secuencial</th>
                                                    <th>Nombre Comercial</th>
                                                    <th>Dirección</th>
                                                    <th>Correo</th>
                                                    <th>Estado</th>
                                                    <th>Acciones</th>
                                                </tr>
                                            </thead>
                                        </table>
                                    </div>
                                </section>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="container">
        <form enctype="multipart/form-data" class="modal fade" id="ModalEstablecimiento" tabindex="-1"
            aria-labelledby="ModalEstablecimientoLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalEstablecimientoLabel"><b>Agregar un nuevo Establecimiento</b></h5>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <div class="row">
                                <div class="col-lg-12">
                                    <p><strong>Socio Seleccionada:</strong> <span id="nombresocioSeleccionado"></span></p>

                                    <!-- Campo oculto para enviar el valor de la cámara -->
                                    <input type="hidden" id="socioHidden" name="socioHidden" value="">
                                </div>
                            </div>

                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    País
                                </div>
                                <div class="col-md-4">
                                    <select id="pais" name="pais" class="form-control populate">
                                        <option value=-1>Seleccionar</option>
                                        @foreach ($paises as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 57 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    Provincia
                                </div>
                                <div class="col-md-4">
                                    <select id="provincia" name="provincia" class="form-control populate">
                                        <option value=-1>Seleccionar</option>
                                        @foreach ($provincias as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Cantón
                                </div>
                                <div class="col-md-4">
                                    <select id="canton" name="canton" class="form-control populate">
                                        <option value=-1 selected>Seleccionar</option>
                                        @foreach ($cantones as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    Parroquia
                                </div>
                                <div class="col-md-4">
                                    <select id="parroquia" name="parroquia" class="form-control populate">
                                        <option value=-1>Seleccionar</option>
                                        @foreach ($parroquias as $id => $nombre)
                                            <option value={{ $id }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Nombre Comercial
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="nombre_comercial"
                                        id="nombre_comercial" placeholder="Calle">
                                </div>
                                <div class="col-md-2">
                                    Fecha de inicio de actividades
                                </div>
                                <div class="col-md-4">
                                    <input type="text" data-plugin-datepicker class="form-control"
                                        name="fecha_inicio_actividades" id="fecha_inicio_actividades"
                                        placeholder="Fecha de Inicio de Actividades">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Calle
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="calle" id="calle"
                                        placeholder="Calle">
                                </div>
                                <div class="col-md-2">
                                    Manzana
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="manzana" id="manzana"
                                        placeholder="Manzana">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Número
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="numero" id="numero"
                                        placeholder="Número">
                                </div>
                                <div class="col-md-2">
                                    Intersección
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="interseccion" id="interseccion"
                                        placeholder="Intersección">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Referencia Ubicación
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="referencia" id="referencia"
                                        placeholder="Referencia Ubicación">
                                </div>
                                <div class="col-md-2">
                                    Correo
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="correo" id="correo"
                                        placeholder="Correo Representante Legal">
                                    <div id="error-correo" style="color: red; display: none;">Ingrese un correo
                                        electrónico válido.</div>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Teléfono 1
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono1" id="telefono1"
                                        placeholder="Teléfono">
                                </div>
                                <div class="col-md-2">
                                    Teléfono 2
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono2" id="telefono2"
                                        placeholder="Teléfono">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Teléfono 3
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono3" id="telefono3"
                                        placeholder="Teléfono">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <b>Información de Contacto</b>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Nombres
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="nombres_contacto"
                                        id="nombres_contacto" placeholder="nombres del Conctacto">
                                </div>
                                <div class="col-md-2">
                                    Apellidos
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="apellidos_contacto"
                                        id="apellidos_contacto" placeholder="Apellidos del Contacto">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Teléfono
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono_contacto"
                                        id="telefono_contacto" placeholder="Teléfono del Contacto">
                                </div>
                                <div class="col-md-2">
                                    Email
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="email_contacto" id="email_contacto"
                                        placeholder="Email del Contacto">
                                    <div id="error-correo-contacto" style="color: red; display: none;">Ingrese un correo
                                        electrónico válido.</div>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <h2 class="card-title">Actividades Económicas</h2>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <select name="actividad_economica[]" id="actividad_economica" multiple
                                        data-plugin-selectTwo>
                                    </select>
                                    <input type="hidden" id="hiddenSelectedItems"
                                        name="actividad_economica_seleccionados">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    &nbsp;
                                </div>
                                <div class="col-md-4">
                                    &nbsp;
                                </div>
                                <div class="col-md-2">
                                    &nbsp;
                                </div>
                                <div class="container-selected-items">
                                    <div id="selectedItemsContainer" class="selected-items">
                                        <strong>Seleccionados:</strong>
                                        <div id="selectedList"></div>
                                    </div>
                                </div>
                                <div class="row">
                                    &nbsp;
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <!-- <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button> -->
                        <button type="button" class="btn btn-secondary cerrar-modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-register-establecimiento">Guardar</button>
                    </div>
                </div>
            </div>
        </form>


        <form enctype="multipart/form-data" class="modal fade" id="ModalModificarEstablecimiento" tabindex="-1"
            aria-labelledby="ModalModificarEstablecimientoLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalModificarEstablecimientoLabel"><b>Modificar Establecimiento</b>
                        </h5>
                        <button type="button" class="btn btn-warning" id="btn-more-info">
                            <i class="fas fa-info"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <div class="row">
                                <div class="col-lg-12">
                                    <p><strong>Cámara Seleccionada:</strong> <span id="nombresocioSeleccionadoMod"></span>
                                    </p>
                                    <!-- Campo oculto para enviar el valor de la cámara -->
                                    <input type="hidden" id="socioHiddenMod" name="socioHiddenMod" value="">
                                    <input type="hidden" id="establecimiento_id" name="establecimiento_id"
                                        value="">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Secuencial
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="secuencial_mod" id="secuencial_mod"
                                        placeholder="Secuencial" disabled>
                                </div>
                                <div class="col-md-2">
                                    Estado
                                </div>
                                <div class="col-md-4">
                                    <select id="estado_mod" name="estado_mod" class="form-control populate">
                                        <option value=-1>SELECCIONAR</option>
                                        <option value=1>ABIERTO</option>
                                        <option value=2>CERRADO</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Nombre Comercial
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="nombre_comercial_mod"
                                        id="nombre_comercial_mod" placeholder="Nombre Comercial">
                                </div>
                                <div class="col-md-2">
                                    Fecha de inicio de actividades
                                </div>
                                <div class="col-md-4">
                                    <input type="text" data-plugin-datepicker class="form-control"
                                        name="fecha_inicio_actividades_mod" id="fecha_inicio_actividades_mod"
                                        placeholder="Fecha de Inicio de Actividades">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Fecha de Cese Actividades
                                </div>
                                <div class="col-md-4">
                                    <input type="text" data-plugin-datepicker class="form-control"
                                        name="fecha_cese_actividades_mod" id="fecha_cese_actividades_mod"
                                        placeholder="Fecha de Reinicio de Actividades" disabled>
                                </div>
                                <div class="col-md-2">
                                    Fecha de Reinicio de actividades
                                </div>
                                <div class="col-md-4">
                                    <input type="text" data-plugin-datepicker class="form-control"
                                        name="fecha_reinicio_actividades_mod" id="fecha_reinicio_actividades_mod"
                                        placeholder="Fecha de Cese de Actividades" disabled>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <hr>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <b>Dirección</b>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    País
                                </div>
                                <div class="col-md-4">
                                    <select id="pais_mod" name="pais_mod" class="form-control populate">
                                        <option value=-1>Seleccionar</option>
                                        @foreach ($paises as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 57 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    Provincia
                                </div>
                                <div class="col-md-4">
                                    <select id="provincia_mod" name="provincia_mod" class="form-control populate">
                                        <option value=-1>Seleccionar</option>
                                        @foreach ($provincias as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Cantón
                                </div>
                                <div class="col-md-4">
                                    <select id="canton_mod" name="canton_mod" class="form-control populate">
                                        <option value=-1 selected>Seleccionar</option>
                                        @foreach ($cantones as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    Parroquia
                                </div>
                                <div class="col-md-4">
                                    <select id="parroquia_mod" name="parroquia_mod" class="form-control populate">
                                        <option value=-1>Seleccionar</option>
                                        @foreach ($parroquias as $id => $nombre)
                                            <option value={{ $id }}>
                                                {{ $nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Calle
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="calle_mod" id="calle_mod"
                                        placeholder="Calle">
                                </div>
                                <div class="col-md-2">
                                    Manzana
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="manzana_mod" id="manzana_mod"
                                        placeholder="Manzana">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Número
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="numero_mod" id="numero_mod"
                                        placeholder="Número">
                                </div>
                                <div class="col-md-2">
                                    Intersección
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="interseccion_mod"
                                        id="interseccion_mod" placeholder="Intersección">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Referencia Ubicación
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="referencia_mod" id="referencia_mod"
                                        placeholder="Referencia Ubicación">
                                </div>
                                <div class="col-md-2">
                                    Correo
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="correo_mod" id="correo_mod"
                                        placeholder="Correo Representante Legal">
                                    <div id="error-correo-mod" style="color: red; display: none;">Ingrese un correo
                                        electrónico válido.</div>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Teléfono 1
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono1_mod" id="telefono1_mod"
                                        placeholder="Teléfono">
                                </div>
                                <div class="col-md-2">
                                    Teléfono 2
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono2_mod" id="telefono2_mod"
                                        placeholder="Teléfono">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Teléfono 3
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono3_mod" id="telefono3_mod"
                                        placeholder="Teléfono">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <b>Información de Contacto</b>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Nombres
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="nombres_contacto_mod"
                                        id="nombres_contacto_mod" placeholder="Nombres del Contacto">
                                </div>
                                <div class="col-md-2">
                                    Apellidos
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="apellidos_contacto_mod"
                                        id="apellidos_contacto_mod" placeholder="Apellidos del Contacto">
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    Teléfono
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono_contacto_mod"
                                        id="telefono_contacto_mod" placeholder="Teléfono del Contacto">
                                </div>
                                <div class="col-md-2">
                                    Email
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="email_contacto_mod"
                                        id="email_contacto_mod" placeholder="Email del Contacto">
                                    <div id="error-correo-contacto-mod" style="color: red; display: none;">Ingrese un
                                        correo
                                        electrónico válido.</div>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <h2 class="card-title">Actividades Económicas</h2>
                                </div>
                            </div>
                            <div class="row">
                                &nbsp;
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <select name="actividad_economica_mod" id="actividad_economica_mod" multiple
                                        data-plugin-selectTwo>
                                    </select>
                                    <input type="hidden" id="hiddenSelectedItemsMod"
                                        name="actividad_economica_seleccionados_mod">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    &nbsp;
                                </div>
                                <div class="col-md-4">
                                    &nbsp;
                                </div>
                                <div class="col-md-2">
                                    &nbsp;
                                </div>
                                <div class="container-selected-items">
                                    <div id="selectedItemsContainer_mod" class="selected-items">
                                        <strong>Seleccionados:</strong>
                                        <div id="selectedList_mod"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" id="btn-close"
                            data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-modificar-establecimiento">Guardar
                            Cambios</button>
                    </div>
                </div>
            </div>
        </form>

    </div>

    <div id="carga"
        style="display: none; text-align: center; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 9999;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
            <img src="{{ asset('storage/loading/loading_256.gif') }}" alt="Cargando..."
                style="width: 50px; height: 50px;">
            <p style="color: white;">Procesando petición, por favor espera...</p>
        </div>
    </div>

    <!-- jQuery (una sola vez y versión completa) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- SweetAlert2 (está bien así) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            var actividadesEconomicas = @json($actividadesEconomicas);
            let establecimientoSocioSelected = null;
            let actividadesDisponibles = null;

            var FechaInicioActividades = $('#fecha_inicio_actividades_mod');
            var FechaCeseActividades = $('#fecha_cese_actividades_mod');
            var FechaReinicioActividades = $('#fecha_reinicio_actividades_mod');
            var Estado = $('#estado_mod');

            // Inicializa DataTable
            const hasCamaraSelector = $('#camara_id').length > 0;

            // Deshabilitar el botón “Agregar Nuevo Registro” al inicio
            $('#abrirModal').prop('disabled', true);

            // Si el select de cámaras existe, inicia #socio vacío y la tabla vacía
            if (hasCamaraSelector) {
                $('#socio').empty()
                    .append('<option value="-1">Seleccionar un socio</option>')
                    .append('<option value="all">Todos</option>')
                    .val('-1')
                    .trigger('change');
            }

            var dtOpts = {
                destroy: true,
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.obtener_listado_establecimientos_socio') }}",
                    type: "GET",
                    data: function(d) {
                        d.start = d.start || 0;
                        d.length = d.length || 10;

                        d.estado = $('#estado').val();

                        const socioVal = $('#socio').val();
                        if (socioVal === '-1' || !socioVal) {
                            d.id_socio = -1; // vacío
                        } else if (socioVal === 'all') {
                            d.id_socio = ''; // sin filtro de socio (controlador no aplica where)
                        } else {
                            d.id_socio = socioVal; // filtra por socio
                        }

                        if (hasCamaraSelector) {
                            const camVal = $('#camara_id').val();
                            d.camara_id = (camVal !== undefined && camVal !== null) ? camVal : '';
                        }
                    },
                    beforeSend: function() {
                        Swal.fire({
                            title: 'Cargando',
                            text: 'Por favor espere',
                            icon: 'info',
                            allowOutsideClick: false,
                            didOpen: () => Swal.showLoading()
                        });
                    },
                    complete: function() {
                        Swal.close();
                    },
                    error: function(err) {
                        console.error('Error DataTable:', err);
                    }
                },
                pageLength: 10,
                columns: [{
                        data: 'fecha_inicio_actividades',
                        width: '15%'
                    },
                    {
                        data: 'secuencial',
                        width: '10%'
                    },
                    {
                        data: 'nombre_comercial',
                        width: '20%'
                    },
                    {
                        data: 'direccion',
                        width: '20%'
                    },
                    {
                        data: 'correo',
                        width: '15%'
                    },
                    {
                        data: 'estado',
                        width: '5%'
                    },
                    {
                        data: 'btn',
                        width: '10%'
                    }
                ],
                order: [
                    [0, "asc"]
                ]
                // createdRow: function(row) {
                //     $(row).find(".truncate").attr("title", $(row).find(".truncate").text());
                //     $(row).find(".truncate2").attr("title", $(row).find(".truncate2").text());
                // }
            };

            // Si hay selector de cámara, arranca sin pedir datos
            if (hasCamaraSelector) {
                dtOpts.deferLoading = 0; // ← tabla vacía hasta elegir socio
            }

            var table = $('#dataTable').DataTable(dtOpts);


            // Si hay select de cámara (solo Superadmin/"Ver Todas")
            if ($('#camara_id').length) {
                $('#camara_id').select2({
                    placeholder: 'Seleccionar',
                    width: '100%',
                    allowClear: true
                });
                $('#camara_id').on('change', function() {
                    const camaraId = $(this).val() || '';
                    const $soc = $('#socio');
                    $soc.empty().append('<option value="-1">Seleccionar un socio</option>')
                        .append('<option value="all">Todos</option>')
                        .val('-1').trigger('change');
                    //$('#abrirModal').prop('disabled', true); // bloquear “Agregar” hasta elegir socio

                    $.get("{{ route('admin.options.socios') }}", {
                        camara_id: camaraId
                    }).done(list => {
                        console.log('LISTA RECIBIDA:', list);
                        list.forEach(s => $soc.append(
                            `<option value="${s.id}">${s.text}</option>`));
                        // No se dispa el change aquí; se espera a que el usuario elija.
                    });

                    // Mantén la tabla vacía hasta que elijan socio
                    table.clear().draw();
                    $('#abrirModal').prop('disabled', true);
                });
            }

            // Select socio y estado
            $('#estado').select2({
                    placeholder: 'Todos',
                    width: '100%',
                    allowClear: true
                })
                .on('change', () => table.ajax.reload());


            $('#socio').select2({
                placeholder: 'Seleccionar un socio de la lista',
                width: '100%',
                allowClear: true
            });

            $('#socio').on('change', function() {
                const socioVal = $(this).val();
                const socioOk = (socioVal && socioVal !== '' && socioVal !== '-1' && socioVal !== 'all');

                // Habilitar/Deshabilitar “Agregar”
                $('#abrirModal').prop('disabled', !socioOk);

                if (socioVal === '-1' || !socioVal) {
                    table.clear().draw(); // vacío
                } else {
                    table.ajax.reload(null, false); // 'all' o ID ⇒ cargar
                }
            });





            $('#abrirModal').click(function(e) {
                e.preventDefault(); // Evita el comportamiento predeterminado del botón

                // Verificar si se seleccionó una opción válida en el select
                var socioSeleccionado = $('#socio').val();
                var nombresocioSeleccionado = $('#socio option:selected').text();

                if (!socioSeleccionado || socioSeleccionado === '-1' || socioSeleccionado === 'all') {
                    //alert('Por favor, selecciona un Socio para poder registrar un Establecimiento');
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Por favor, selecciona un Socio para poder registrar un Establecimiento',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                } else {
                    // Mostrar el nombre de la cámara seleccionada en el modal
                    $('#nombresocioSeleccionado').text(nombresocioSeleccionado);

                    // Cargar el valor de la cámara en el campo oculto
                    $('#socioHidden').val(socioSeleccionado);

                    // Abrir el modal
                    $('#ModalEstablecimiento').modal('show');
                }
            });

            // Cerrar el modal manualmente
            $('.cerrar-modal').click(function() {
                $('#ModalEstablecimiento').modal('hide'); // Cerrar el modal
            });

            // Escuchar el evento change del select de socio
            $('#socio').on('change', async function() {
                try {
                    const selectedSocio = $(this).val();
                    const $sel = $('#actividad_economica');
                    const $selMod = $('#actividad_economica_mod');

                    // Limpia opciones actuales de ambos selects
                    $sel.empty().append('<option value="-1">Seleccionar</option>');
                    $selMod.empty().append('<option value="-1">Seleccionar</option>');
                    actividadesDisponibles = null;

                    // Si no hay socio válido, no hacemos nada más (NO sweetalert, NO reload de tabla)
                    if (!selectedSocio || selectedSocio === '-1') return;

                    // (Opcional) bloquea selects mientras carga
                    $sel.prop('disabled', true);
                    $selMod.prop('disabled', true);

                    // Cargar actividades definidas por el socio (flujo actual)
                    const resp = await $.get(
                        "{{ route('funciones_generales.get_actividades_economicas_por_socio') }}", {
                            id_socio: selectedSocio
                        }
                    );

                    const list = Array.isArray(resp.actividades_economicas) ?
                        resp.actividades_economicas : [];

                    // Guarda en la global para que el modal de edición pueda filtrar si lo necesita
                    actividadesDisponibles = list.map(a => ({
                        id: parseInt(a.id),
                        descripcion: a.descripcion
                    }));

                    // Poblar ambos selects
                    for (const a of actividadesDisponibles) {
                        const opt = `<option value="${a.id}">${a.descripcion}</option>`;
                        $sel.append(opt);
                        $selMod.append(opt);
                    }

                    // Rehabilita y refresca Select2 (sin disparar tu lógica de selección)
                    $sel.prop('disabled', false).trigger('change.select2');
                    $selMod.prop('disabled', false).trigger('change.select2');

                    // Nota: NO sincronizamos los hidden aquí; eso ocurre cuando el usuario selecciona opciones

                } catch (e) {
                    console.error('Error cargando actividades por socio:', e);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudieron cargar las actividades económicas.',
                        allowOutsideClick: false
                    });
                }
            });


            // Inicializar Select2
            $('#actividad_economica').select2({
                placeholder: "Selecciona una o más opciones",
                width: '100%',
                allowClear: true
            });

            function syncHiddenInput() {
                $('#hiddenSelectedItems').val(selectedItems.join(',')); // Actualizar el campo oculto
                console.log('Contenido actualizado de selectedItems:', selectedItems);
            }

            let selectedItems = [];

            // Manejar selección de elementos
            $('#actividad_economica').on('select2:select', function(e) {
                const selectedId = parseInt(e.params.data.id); // Convertir a cadena
                const selectedText = e.params.data.text;

                if (!selectedItems.includes(selectedId)) {
                    selectedItems.push(selectedId); // Agregar al array como cadena
                    $('#selectedList').append(`
                <span class="badge bg-primary me-2 selected-item" data-id="${selectedId}">
                    ${selectedText} <span class="remove-item" style="cursor: pointer;">&times;</span>
                </span>
            `);
                    syncHiddenInput(); // Sincronizar el campo oculto
                }

                $(this).val(null).trigger('change'); // Resetear el dropdown
            });

            // Manejar eliminación de elementos seleccionados (badge)
            $('#selectedList').on('click', '.remove-item', function() {
                const badge = $(this).closest('.selected-item');
                const id = parseInt(badge.data('id')); // Convertir a cadena

                // Eliminar el ID del array
                selectedItems = selectedItems.filter(item => item !== id);
                console.log(`Eliminado del array: ${id}, Nuevo contenido: ${selectedItems}`); // Depuración

                // Eliminar visualmente el badge
                badge.remove();

                // Restaurar la opción en el dropdown
                const optionElement = $(`#actividad_economica option[value=${id}]`);
                optionElement.prop('disabled', false).prop('selected', false);

                syncHiddenInput(); // Sincronizar el campo oculto
            });

            // Sincronizar al quitar desde el dropdown
            $('#actividad_economica').on('select2:unselect', function(e) {
                const unselectedId = parseInt(e.params.data.id); // Convertir a cadena

                // Eliminar visualmente el badge
                $(`#selectedList .selected-item[data-id="${unselectedId}"]`).remove();

                // Eliminar el ID del array
                selectedItems = selectedItems.filter(item => item !== unselectedId);
                console.log(
                    `Eliminado desde dropdown: ${unselectedId}, Nuevo contenido: ${selectedItems}`
                ); // Depuración

                syncHiddenInput(); // Sincronizar el campo oculto
            });

            $('#actividad_economica_mod').select2({
                placeholder: "Selecciona una o más opciones",
                width: '100%',
                allowClear: true
            });

            function syncHiddenInputMod() {
                $('#hiddenSelectedItemsMod').val(selectedItemsMod.join(',')); // Actualizar el campo oculto
                console.log('Contenido actualizado de selectedItemsMod:', selectedItemsMod);
            }

            let selectedItemsMod = [];

            // Manejar selección de elementos
            $('#actividad_economica_mod').on('select2:select', function(e) {
                const selectedId = parseInt(e.params.data.id); // Convertir a cadena
                const selectedText = e.params.data.text;

                if (!selectedItemsMod.includes(selectedId)) {
                    selectedItemsMod.push(selectedId); // Agregar el ID al array
                    $('#selectedList_mod').append(`
                <span class="badge bg-primary me-2 selected-item" data-id="${selectedId}">
                    ${selectedText} <span class="remove-item" style="cursor: pointer;">&times;</span>
                </span>
            `);

                    syncHiddenInputMod(); // Sincronizar el campo oculto
                }

                $(this).val(null).trigger('change'); // Resetear el dropdown
            });

            // Manejar eliminación de elementos seleccionados (badge)
            $('#selectedList_mod').on('click', '.remove-item', function() {
                const badge = $(this).closest('.selected-item');
                const id = parseInt(badge.data('id')); // Convertir a cadena

                // Eliminar el ID del array
                selectedItemsMod = selectedItemsMod.filter(item => item !== id);
                console.log(
                    `Eliminado del array Mod: ${id}, Nuevo contenido Mod: ${selectedItemsMod}`
                ); // Depuración

                // Eliminar visualmente el badge
                badge.remove();

                // Restaurar la opción en el dropdown
                const optionElement = $(`#actividad_economica_mod option[value=${id}]`);
                optionElement.prop('disabled', false).prop('selected', false);

                syncHiddenInputMod(); // Sincronizar el campo oculto
            });

            // Sincronizar al quitar desde el dropdown
            $('#actividad_economica_mod').on('select2:unselect', function(e) {
                const unselectedId = parseInt(e.params.data.id); // Convertir a cadena

                // Eliminar visualmente el badge
                $(`#selectedList_mod .selected-item[data-id="${unselectedId}"]`).remove();

                // Eliminar el ID del array
                selectedItemsMod = selectedItemsMod.filter(item => item !== unselectedId);
                console.log(
                    `Eliminado desde dropdown Mod: ${unselectedId}, Nuevo contenido Mod: ${selectedItemsMod}`
                ); // Depuración

                syncHiddenInputMod(); // Sincronizar el campo oculto
            });


            $('#ModalEstablecimiento').on('show.bs.modal', function() {
                // Reiniciar el array de ítems seleccionados
                selectedItems = [];

                // Limpiar lista de badges y el campo oculto
                $('#selectedList').empty();
                $('#hiddenSelectedItems').val('');

                // Limpiar completamente el select, establecer en blanco
                $('#actividad_economica').val([]).trigger('change'); // Para select2 u otros plugins
                $('#actividad_economica option:selected').prop('selected', false); // Fuerza la deselección
                console.log('Modal abierto, campos limpios');
            });

            $('#ModalEstablecimiento').on('hidden.bs.modal', function() {
                selectedItems = [];

                // Limpiar lista de badges y el campo oculto
                $('#selectedList').empty();
                $('#hiddenSelectedItems').val('');

                // Limpiar completamente el select, establecer en blanco
                $('#actividad_economica').val([]).trigger('change'); // Para select2 u otros plugins
                $('#actividad_economica option:selected').prop('selected', false); // Fuerza la deselección
                console.log('Modal abierto, campos limpios');
            });


            //Manejo de Fechas
            // Función para validar el formato dd/mm/yyyy
            function esFechaValida(fecha) {
                // Expresión regular para validar el formato dd/mm/yyyy
                var regex = /^(0[1-9]|[12][0-9]|3[01])\/(0[1-9]|1[0-2])\/\d{4}$/;

                if (!regex.test(fecha)) {
                    return false; // No cumple con el formato
                }

                // Validación adicional para asegurar que la fecha sea válida en el calendario
                var partes = fecha.split('/'); // Divide la fecha por '/'
                var dia = parseInt(partes[0], 10);
                var mes = parseInt(partes[1], 10) - 1; // Mes en JavaScript es 0-indexado
                var anio = parseInt(partes[2], 10);

                var fechaObj = new Date(anio, mes, dia);

                return (
                    fechaObj.getDate() === dia &&
                    fechaObj.getMonth() === mes &&
                    fechaObj.getFullYear() === anio
                );
            }

            // Evento para validar la fecha al salir del campo
            $('#fecha_inicio_actividades').on('blur', function() {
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

            $("#correo").on("input", function() {
                $(this).val($(this).val().toUpperCase());
                var correo = $(this).val();
                var regexCorreo =
                    /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/; // Regex para correo válido
                if (regexCorreo.test(correo)) { // Si es un correo válido
                    $("#error-correo").hide(); // Ocultar error
                } else {
                    $("#error-correo").show(); // Mostrar error
                }
            });

            $("#email_contacto").on("input", function() {
                $(this).val($(this).val().toLowerCase());
                var correo = $(this).val();
                var regexCorreo =
                    /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/; // Regex para correo válido
                if (regexCorreo.test(correo)) { // Si es un correo válido
                    $("#error-correo-contacto").hide(); // Ocultar error
                } else {
                    $("#error-correo-contacto").show(); // Mostrar error
                }
            });

            // Evento para validar la fecha al salir del campo
            $('#fecha_inicio_actividades_mod').on('blur', function() {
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

            $("#correo_mod").on("input", function() {
                $(this).val($(this).val().toUpperCase());
                var correo = $(this).val();
                var regexCorreo =
                    /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/; // Regex para correo válido
                if (regexCorreo.test(correo)) { // Si es un correo válido
                    $("#error-correo-mod").hide(); // Ocultar error
                } else {
                    $("#error-correo-mod").show(); // Mostrar error
                }
            });

            //Manejo de Uppercase
            $('#nombre_comercial').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#calle').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#manzana').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#numero').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#interseccion').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#referencia').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });


            $('#telefono1').on('input', function() {
                let value = $(this).val();
                // Eliminar todos los caracteres no numéricos excepto el guion
                value = value.replace(/[^0-9]/g, '');

                // Limitar el campo a un máximo de 11 caracteres (10 dígitos + 1 guion)
                if (value.length > 11) {
                    value = value.slice(0, 11);
                }
                $(this).val(value);
            });


            $('#telefono2').on('input', function() {
                let value = $(this).val();
                // Eliminar todos los caracteres no numéricos excepto el guion
                value = value.replace(/[^0-9]/g, '');

                // Limitar el campo a un máximo de 11 caracteres (10 dígitos + 1 guion)
                if (value.length > 11) {
                    value = value.slice(0, 11);
                }
                $(this).val(value);
            });



            $('#telefono3').on('input', function() {
                let value = $(this).val();
                // Eliminar todos los caracteres no numéricos excepto el guion
                value = value.replace(/[^0-9]/g, '');

                // Limitar el campo a un máximo de 11 caracteres (10 dígitos + 1 guion)
                if (value.length > 11) {
                    value = value.slice(0, 11);
                }
                $(this).val(value);
            });

            $('#telefono_contacto').on('input', function() {
                let value = $(this).val();
                // Eliminar todos los caracteres no numéricos excepto el guion
                value = value.replace(/[^0-9]/g, '');

                // Limitar el campo a un máximo de 11 caracteres (10 dígitos + 1 guion)
                if (value.length > 11) {
                    value = value.slice(0, 11);
                }
                $(this).val(value);
            });

            $('#nombres_contacto').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#apellidos_contacto').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            //Manejo de Uppercase
            $('#nombre_comercial_mod').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#calle_mod').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#manzana_mod').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#numero_mod').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#interseccion_mod').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#referencia_mod').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#nombres_contacto_mod').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $('#apellidos_contacto_mod').on('input', function() {
                // Convierte el valor del campo a mayúsculas
                $(this).val($(this).val().toUpperCase());
            });

            $("#email_contacto_mod").on("input", function() {
                $(this).val($(this).val().toLowerCase());
                var correo = $(this).val();
                var regexCorreo =
                    /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/; // Regex para correo válido
                if (regexCorreo.test(correo)) { // Si es un correo válido
                    $("#error-correo-contacto-mod").hide(); // Ocultar error
                } else {
                    $("#error-correo-contacto-mod").show(); // Mostrar error
                }
            });


            $('#telefono1_mod').on('input', function() {
                let value = $(this).val();
                // Eliminar todos los caracteres no numéricos excepto el guion
                value = value.replace(/[^0-9]/g, '');

                // Limitar el campo a un máximo de 11 caracteres (10 dígitos + 1 guion)
                if (value.length > 11) {
                    value = value.slice(0, 11);
                }
                $(this).val(value);
            });


            $('#telefono2_mod').on('input', function() {
                let value = $(this).val();
                // Eliminar todos los caracteres no numéricos excepto el guion
                value = value.replace(/[^0-9]/g, '');

                // Limitar el campo a un máximo de 11 caracteres (10 dígitos + 1 guion)
                if (value.length > 11) {
                    value = value.slice(0, 11);
                }
                $(this).val(value);
            });


            $('#telefono3_mod').on('input', function() {
                let value = $(this).val();
                // Eliminar todos los caracteres no numéricos excepto el guion
                value = value.replace(/[^0-9]/g, '');

                // Limitar el campo a un máximo de 11 caracteres (10 dígitos + 1 guion)
                if (value.length > 11) {
                    value = value.slice(0, 11);
                }
                $(this).val(value);
            });

            $('#telefono_contacto_mod').on('input', function() {
                let value = $(this).val();
                // Eliminar todos los caracteres no numéricos excepto el guion
                value = value.replace(/[^0-9]/g, '');

                // Limitar el campo a un máximo de 11 caracteres (10 dígitos + 1 guion)
                if (value.length > 11) {
                    value = value.slice(0, 11);
                }
                $(this).val(value);
            });

            // Función de validación unificada
            function isEmail(str) {
                return /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test((str || '').trim());
            }

            function required(v) {
                return v !== undefined && v !== null && String(v).trim() !== '' && String(v) !== '-1';
            }

            async function validarEstablecimiento(scope) { // '' (crear) | '_mod' (editar)
                const get = id => $(`#${id}${scope}`).val();
                const modal = document.getElementById(scope === '' ? 'ModalEstablecimiento' :
                    'ModalModificarEstablecimiento');

                const checks = [
                    ['nombre_comercial', 'Debe ingresar el Nombre Comercial'],
                    ['fecha_inicio_actividades', 'Debe ingresar la Fecha de inicio de actividades'],
                    ['pais', 'Debe seleccionar el País'],
                    ['provincia', 'Debe seleccionar la Provincia'],
                    ['canton', 'Debe seleccionar el Cantón'],
                    ['parroquia', 'Debe seleccionar la Parroquia'],
                    ['calle', 'Debe ingresar la Calle'],
                    ['manzana', 'Debe ingresar la Manzana'],
                    ['numero', 'Debe ingresar el Número'],
                    ['interseccion', 'Debe ingresar la Intersección'],
                    ['referencia', 'Debe ingresar la Referencia'],
                ];
                for (const [id, msg] of checks) {
                    if (!required(get(id))) {
                        await Swal.fire({
                            target: modal,
                            icon: 'error',
                            title: 'Error',
                            text: msg,
                            allowOutsideClick: false
                        });
                        $(`#${id}${scope}`).focus();
                        return false;
                    }
                }

                if (!isEmail(get('correo'))) {
                    await Swal.fire({
                        target: modal,
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe registrar un correo con formato válido'
                    });
                    $(`#correo${scope}`).focus();
                    return false;
                }

                if (!required(get('telefono1'))) {
                    await Swal.fire({
                        target: modal,
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar al menos 1 número de Teléfono'
                    });
                    $(`#telefono1${scope}`).focus();
                    return false;
                }

                if (!isEmail(get('email_contacto'))) {
                    await Swal.fire({
                        target: modal,
                        icon: 'error',
                        title: 'Error',
                        text: 'Email de contacto inválido'
                    });
                    $(`#email_contacto${scope}`).focus();
                    return false;
                }

                if (!required(get('nombres_contacto'))) {
                    await Swal.fire({
                        target: modal,
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar los Nombres del Contacto'
                    });
                    $(`#nombres_contacto${scope}`).focus();
                    return false;
                }
                if (!required(get('apellidos_contacto'))) {
                    await Swal.fire({
                        target: modal,
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar los Apellidos del Contacto'
                    });
                    $(`#apellidos_contacto${scope}`).focus();
                    return false;
                }
                if (!required(get('telefono_contacto'))) {
                    await Swal.fire({
                        target: modal,
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el Teléfono del Contacto'
                    });
                    $(`#telefono_contacto${scope}`).focus();
                    return false;
                }

                // Hidden con actividades seleccionadas (tu flujo actual)
                const hidden = scope === '_mod' ? '#hiddenSelectedItemsMod' : '#hiddenSelectedItems';
                if (!required($(hidden).val())) {
                    await Swal.fire({
                        target: modal,
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar al menos una Actividad Económica'
                    });
                    return false;
                }

                return true;
            }



            $("#btn-register-establecimiento").click(async function() {
                // Validación unificada
                if (!(await validarEstablecimiento(''))) return;

                const modalEl = document.getElementById('ModalEstablecimiento');
                const formData = new FormData(document.getElementById("ModalEstablecimiento"));

                Swal.fire({
                    target: modalEl,
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: "{{ route('admin.registrar_establecimiento_socio') }}",
                        type: "POST",
                        data: formData,
                        dataType: "json",
                        cache: false,
                        contentType: false,
                        processData: false
                    })
                    .done(function(res) {
                        Swal.close();
                        Swal.fire({
                            target: modalEl,
                            icon: 'success',
                            title: 'Éxito',
                            text: res.success || 'Establecimiento registrado correctamente',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        }).then(() => location.reload());
                    })
                    .fail(function(res) {
                        Swal.close();
                        if (res.status === 400) {
                            const msg = (res.responseJSON && res.responseJSON.error) ? res
                                .responseJSON.error : 'Error de validación';
                            Swal.fire({
                                target: modalEl,
                                icon: 'error',
                                title: 'Error',
                                text: msg,
                                allowOutsideClick: false
                            });
                            return;
                        }
                        if (res.status === 422) {
                            const msg = (res.responseJSON && res.responseJSON.error) ? res
                                .responseJSON.error : 'Datos inválidos';
                            Swal.fire({
                                target: modalEl,
                                icon: 'error',
                                title: 'Error',
                                text: msg,
                                allowOutsideClick: false
                            });
                            return;
                        }
                        Swal.fire({
                            target: modalEl,
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error al registrar el Establecimiento.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    })
            });

            // Establecer el idioma de forma global para todos los datepickers
            $.datepicker.regional['es'] = {
                closeText: 'Cerrar',
                prevText: '<Ant',
                nextText: 'Sig>',
                currentText: 'Hoy',
                monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto',
                    'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
                ],
                monthNamesShort: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov',
                    'Dic'
                ],
                dayNames: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
                dayNamesShort: ['Dom', 'Lun', 'Mar', 'Mié', 'Juv', 'Vie', 'Sáb'],
                dayNamesMin: ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá'],
                weekHeader: 'Sm',
                dateFormat: 'dd/mm/yy',
                firstDay: 1,
                isRTL: false,
                showMonthAfterYear: false,
                yearSuffix: ''
            };
            $.datepicker.setDefaults($.datepicker.regional['es']);

            $('#fecha_inicio_actividades').datepicker('destroy').datepicker({
                format: 'dd/mm/yyyy', // Define el formato de fecha
                autoclose: true, // Cierra automáticamente al seleccionar
                todayHighlight: true, // Resalta la fecha actual
                language: 'es' // Asegúrate de establecer el idioma correcto
            });

            $('#fecha_inicio_actividades_mod').datepicker('destroy').datepicker({
                format: 'dd/mm/yyyy', // Define el formato de fecha
                autoclose: true, // Cierra automáticamente al seleccionar
                todayHighlight: true, // Resalta la fecha actual
                language: 'es' // Asegúrate de establecer el idioma correcto
            });

            $('#fecha_cese_actividades_mod').datepicker('destroy').datepicker({
                format: 'dd/mm/yyyy', // Define el formato de fecha
                autoclose: true, // Cierra automáticamente al seleccionar
                todayHighlight: true, // Resalta la fecha actual
                language: 'es' // Asegúrate de establecer el idioma correcto
            });

            $('#fecha_reinicio_actividades_mod').datepicker('destroy').datepicker({
                format: 'dd/mm/yyyy', // Define el formato de fecha
                autoclose: true, // Cierra automáticamente al seleccionar
                todayHighlight: true, // Resalta la fecha actual
                language: 'es' // Asegúrate de establecer el idioma correcto
            });

            function convertirFecha(fechaISO) {
                if (!fechaISO) return ''; // Maneja casos nulos o indefinidos
                const partes = fechaISO.split('-'); // Divide por guión
                return `${partes[2]}/${partes[1]}/${partes[0]}`; // Formato DD/MM/YYYY
            }

            // Convertir fecha de dd/mm/yyyy a yyyy-mm-dd
            function convertirFechaInv(fecha) {
                if (!fecha) return null;
                var partes = fecha.split('/');
                return new Date(partes[2], partes[1] - 1, partes[0]);
            }

            // Función para validar fechas
            function validarFechasCese() {
                var fechaInicio = convertirFechaInv(FechaInicioActividades.val());
                var fechaCese = convertirFechaInv(FechaCeseActividades.val());
                var fechaReinicio = convertirFechaInv(FechaReinicioActividades.val());

                // Validación para fecha de cese
                if (fechaCese) {
                    if (fechaReinicio && fechaCese < fechaReinicio) {
                        //alert("La fecha de cese no puede ser menor que la fecha de reinicio.");
                        Swal.fire({
                            target: document.getElementById('ModalModificarEstablecimiento'),
                            icon: 'error',
                            title: 'Error',
                            text: 'La fecha de cese no puede ser menor que la fecha de reinicio',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        FechaCeseActividades.val('');
                        return false;
                    }
                    if (fechaCese < fechaInicio) {
                        //alert("La fecha de cese no puede ser menor que la fecha de inicio.");
                        Swal.fire({
                            target: document.getElementById('ModalModificarEstablecimiento'),
                            icon: 'error',
                            title: 'Error',
                            text: 'La fecha de cese no puede ser menor que la fecha de inicio',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        FechaCeseActividades.val('');
                        return false;
                    }
                }

                return true;
            }

            function validarFechasReinicio() {
                var fechaInicio = convertirFechaInv(FechaInicioActividades.val());
                var fechaCese = convertirFechaInv(FechaCeseActividades.val());
                var fechaReinicio = convertirFechaInv(FechaReinicioActividades.val());


                // Validación para fecha de reinicio
                if (fechaReinicio) {
                    if (fechaReinicio < fechaInicio) {
                        //alert("La fecha de reinicio no puede ser menor que la fecha de inicio.");
                        Swal.fire({
                            target: document.getElementById('ModalModificarEstablecimiento'),
                            icon: 'error',
                            title: 'Error',
                            text: 'La fecha de reinicio no puede ser menor que la fecha de inicio.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        FechaReinicioActividades.val('');
                        return false;
                    }
                    if (fechaCese && fechaReinicio < fechaCese) {
                        //alert("La fecha de reinicio no puede ser menor que la fecha de cese.");
                        Swal.fire({
                            target: document.getElementById('ModalModificarEstablecimiento'),
                            icon: 'error',
                            title: 'Error',
                            text: 'La fecha de reinicio no puede ser menor que la fecha de cese.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        FechaReinicioActividades.val('');
                        return false;
                    }
                }

                return true;
            }

            // Función para habilitar/deshabilitar campos según el estado
            function actualizarEstadoCampos() {
                var estado = Estado.val();

                if (estado == 1) { // Abierto
                    FechaCeseActividades.prop('disabled', true);

                    // Verificar si FechaCeseActividades tiene algún valor
                    if (FechaCeseActividades.val() !== null && FechaCeseActividades.val().trim() !== "") {
                        FechaReinicioActividades.prop('disabled', false); // Habilitar si tiene valor
                    } else {
                        FechaReinicioActividades.prop('disabled', true); // Deshabilitar si no tiene valor
                    }
                } else if (estado == 2) { // Cerrado
                    FechaCeseActividades.prop('disabled', false);
                    FechaReinicioActividades.prop('disabled', true);
                }
            }

            Estado.change(function() {
                actualizarEstadoCampos();
            });

            // Escuchar cambios en las fechas para validación en tiempo real
            FechaCeseActividades.change(function() {
                validarFechasCese();
            });

            FechaReinicioActividades.change(function() {
                validarFechasReinicio();
            });


            // Delegar el evento de clic al documento para asegurar que funcione con elementos dinámicos
            $(document).on('click', '.open-modal', function() {
                console.log('Botón clicado...');
                var button = $(this);
                var establecimientoId = button.data('id');

                console.log('Cargo ID:', establecimientoId);

                //$('#carga').show();
                Swal.fire({
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading()
                    }
                });

                // **LIMPIAR EL SELECT Y EL INPUT HIDDEN ANTES DE CARGAR DATOS**
                selectedItemsMod = []; // Vaciar el array de actividades económicas seleccionadas
                //$('#selectedList_mod').empty(); // Vaciar la lista de badges visuales
                $('#actividad_economica_mod').val(null).trigger(
                    'change'); // Limpiar y deseleccionar el select2
                $('#hiddenSelectedItemsMod').val(''); // Limpiar el input hidden


                $.ajax({
                    url: "{{ route('admin.detalle_establecimiento_socio', ':id') }}".replace(':id',
                        establecimientoId),
                    method: 'GET',
                    success: function(response) {
                        establecimientoSocioSelected = response;
                        Swal.close();
                        console.log('Datos recibidos:', response);

                        var establecimientoId = $('#establecimiento_id');

                        var Pais = $('#pais_mod');
                        var Secuencial = $('#secuencial_mod');
                        var Provincia = $('#provincia_mod');
                        var Canton = $('#canton_mod');
                        var Parroquia = $('#parroquia_mod');
                        var NombreComercial = $('#nombre_comercial_mod');
                        var Calle = $('#calle_mod');
                        var Manzana = $('#manzana_mod');
                        var Numero = $('#numero_mod');
                        var Interseccion = $('#interseccion_mod');
                        var Referencia = $('#referencia_mod');
                        var Correo = $('#correo_mod');
                        var Telefono1 = $('#telefono1_mod');
                        var Telefono2 = $('#telefono2_mod');
                        var Telefono3 = $('#telefono3_mod');
                        var NombresContacto = $('#nombres_contacto_mod');
                        var ApellidosContacto = $('#apellidos_contacto_mod');
                        var TelefonoContacto = $('#telefono_contacto_mod');
                        var EmailContacto = $('#email_contacto_mod');
                        var ActividadEconomica = $('#actividad_economica_mod');
                        var HiddenSelectedItemsMod = $('#hiddenSelectedItemsMod');


                        establecimientoId.val(response.id);
                        Secuencial.val(response.secuencial);
                        FechaInicioActividades.val(convertirFecha(response
                            .fecha_inicio_actividades));
                        if (response.fecha_cese_actividades !== null) {
                            FechaCeseActividades.val(convertirFecha(response
                                .fecha_cese_actividades));
                        }
                        if (response.fecha_reinicio_actividades !== null) {
                            FechaReinicioActividades.val(convertirFecha(response
                                .fecha_reinicio_actividades));
                        }
                        Pais.val(response.id_pais);
                        Provincia.val(response.id_provincia);
                        Canton.val(response.id_canton);
                        Parroquia.val(response.id_parroquia);
                        Estado.val(response.estado);

                        $('#nombresocioSeleccionadoMod').text(response.socio.razon_social);

                        // Asignar país y disparar cambio para cargar provincias
                        $('#pais_mod').val(response.id_pais).trigger('change');

                        // Cargar provincias y asignar provincia
                        cargarProvincias(response.id_pais).then(() => {
                            $('#provincia_mod').val(response.id_provincia).trigger(
                                'change');

                            // Cargar cantones y asignar cantón
                            cargarCantones(response.id_pais, response.id_provincia)
                                .then(() => {
                                    $('#canton_mod').val(response.id_canton)
                                        .trigger('change');

                                    // Cargar parroquias y asignar parroquia
                                    cargarParroquias(
                                        response.id_pais,
                                        response.id_provincia,
                                        response.id_canton
                                    ).then(() => {
                                        $('#parroquia_mod').val(response
                                            .id_parroquia);
                                    });
                                });
                        });

                        NombreComercial.val(response.nombre_comercial);
                        Calle.val(response.calle);
                        Manzana.val(response.manzana);
                        Numero.val(response.numero);
                        Interseccion.val(response.interseccion);
                        Referencia.val(response.referencia);
                        //Correo.val(response.correo);
                        Correo.val((response.correo ?? "").toLowerCase());
                        Telefono1.val(response.telefono1);
                        Telefono2.val(response.telefono2);
                        Telefono3.val(response.telefono3);
                        NombresContacto.val(response.nombres_contacto);
                        ApellidosContacto.val(response.apellidos_contacto);
                        TelefonoContacto.val(response.telefono_contacto);
                        EmailContacto.val((response.email_contacto ?? "").toLowerCase());

                        // Limpia la lista visual y el array
                        actualizarEstadoCampos();
                        selectedItemsMod = [];
                        $('#selectedList_mod').empty();

                        console.log('actJB:', response
                            .actividades_economicas); // Muestra lo que realmente llega

                        // Verifica si response.dato_tributario y response.dato_tributario.actividades_economicas tienen valores
                        if (response.actividades_economicas) {
                            // Decodifica el JSON si es necesario
                            let actividadesEstablecimiento = response.actividades_economicas;

                            // Verifica si es un string y necesita ser decodificado
                            if (typeof actividadesEstablecimiento === 'string') {
                                try {
                                    actividadesEstablecimiento = JSON.parse(
                                        actividadesEstablecimiento);
                                } catch (error) {
                                    console.error(
                                        "Error al decodificar actividades_economicas:",
                                        error);
                                    actividadesEstablecimiento = [];
                                }
                            }

                            // Asegúrate de que ahora sea un array
                            if (Array.isArray(actividadesEstablecimiento) &&
                                actividadesEstablecimiento
                                .length > 0) {

                                actividadesEstablecimiento = actividadesEstablecimiento
                                    .filter(id => actividadesDisponibles.some(actividad =>
                                        parseInt(actividad.id) === parseInt(id)));
                                actividadesEstablecimiento.forEach(function(id) {
                                    id = parseInt(id);
                                    // Obtener el texto de la opción seleccionada
                                    var optionText = $(
                                        `#actividad_economica_mod option[value=${id}]`
                                    ).text();

                                    // Añadir ID al array de elementos seleccionados
                                    selectedItemsMod.push(id);

                                    // Añadir el badge visualmente en la lista
                                    $('#selectedList_mod').append(`
                                            <span class="badge bg-primary me-2 selected-item" data-id=${id}>
                                                ${optionText} <span class="remove-item" style="cursor: pointer;">&times;</span>
                                            </span>
                                        `);

                                    // Marcar la opción como seleccionada
                                    $(`#actividad_economica_mod option[value=${id}]`)
                                        .prop('selected', true);
                                });
                                // Actualiza el input oculto para sincronizar
                                syncHiddenInputMod();

                                // Activa Select2 y muestra los valores seleccionados
                                $('#actividad_economica_mod').val(null).trigger('change');
                            } else {
                                console.warn(
                                    "No se recibieron actividades económicas o el array está vacío."
                                );
                            }
                        } else {
                            console.warn(
                                "No se encontraron actividades económicas en dato_tributario."
                            );
                        }


                        //$('#carga').hide();
                        $('#ModalModificarEstablecimiento').modal('show');
                    },
                    error: function(xhr, status, error) {
                        console.error(xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Hubo un problema al cargar el Establecimiento.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                });
            });

            $('#btn-close').on('click', function() {
                // Aquí puedes añadir la lógica para enviar el formulario modificado
                $('#ModalModificarEstablecimiento').modal('hide'); // Cerrar el modal después de guardar
            });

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


            $('#btn-modificar-establecimiento').on('click', async function() {
                const modalEl = document.getElementById('ModalModificarEstablecimiento');

                // Validación unificada (campos base)
                if (!(await validarEstablecimiento('_mod'))) return;

                // Validaciones específicas de EDICIÓN
                if ($('#estado_mod').val() == "-1") {
                    await Swal.fire({
                        target: modalEl,
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar el Estado del Establecimiento',
                        allowOutsideClick: false
                    });
                    $('#estado_mod').focus();
                    return;
                }

                // Reglas de estado/fechas (las que ya tenías)
                if ($('#estado_mod').val() == 1) { // Abierto
                    if ($('#fecha_cese_actividades_mod').val() != "" && $(
                            '#fecha_reinicio_actividades_mod').val() == "") {
                        await Swal.fire({
                            target: modalEl,
                            icon: 'error',
                            title: 'Error',
                            text: 'Debe registrar una fecha de Reinicio de Actividades',
                            allowOutsideClick: false
                        });
                        $('#fecha_reinicio_actividades_mod').focus();
                        return;
                    }
                }
                if ($('#estado_mod').val() == 2) { // Cerrado
                    if ($('#fecha_cese_actividades_mod').val() == "") {
                        await Swal.fire({
                            target: modalEl,
                            icon: 'error',
                            title: 'Error',
                            text: 'Debe registrar una fecha de Cese de Actividades',
                            allowOutsideClick: false
                        });
                        $('#fecha_cese_actividades_mod').focus();
                        return;
                    }
                }

                Swal.fire({
                    target: modalEl,
                    title: 'Enviando datos para modificación de Establecimiento',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                const formData = new FormData(document.getElementById("ModalModificarEstablecimiento"));

                $.ajax({
                        url: "{{ route('admin.modificar_establecimiento_socio') }}",
                        type: "POST",
                        dataType: "html",
                        data: formData,
                        cache: false,
                        contentType: false,
                        processData: false
                    })
                    .done(function(res) {
                        Swal.close();
                        const msg = JSON.parse(res).response?.msg || 'Registro modificado';
                        Swal.fire({
                            target: modalEl,
                            icon: 'success',
                            title: 'Éxito',
                            text: msg,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        }).then(() => location.reload());
                    })
                    .fail(function() {
                        Swal.close();
                        Swal.fire({
                            target: modalEl,
                            icon: 'error',
                            title: 'Error',
                            text: 'Hubo un problema al modificar el Registro.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    });

                // (Opcional) cerrar modal tras enviar
                // $('#ModalModificarEstablecimiento').modal('hide');
            });

            // Eliminar Establecimiento (DELETE)
            $(document).on('click', '.delete-establecimiento', async function() {
                const $btn = $(this);
                const establecimientoId = $btn.data('id');
                console.log('Eliminar Establecimiento ID:', establecimientoId);

                const {
                    isConfirmed
                } = await Swal.fire({
                    title: '¿Está seguro de eliminar el Establecimiento del Socio?',
                    text: 'Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false,
                });

                if (!isConfirmed) return;

                // Deshabilitar botón para evitar doble clic
                $btn.prop('disabled', true);

                // Mostrar loader (¡sin await!)
                Swal.fire({
                    title: 'Eliminando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: "{{ route('admin.eliminar_establecimiento_socio', ':id') }}".replace(
                            ':id', establecimientoId),
                        type: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    })
                    .done(function(res) {
                        Swal.close();
                        Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: (res && res.success) ? res.success :
                                'Registro eliminado correctamente.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        }).then(() => {
                            if (typeof table !== 'undefined' && table.ajax) {
                                table.ajax.reload(null,
                                    false); // mantiene la página/paginación
                            } else {
                                location.reload();
                            }
                        });
                    })
                    .fail(function(xhr) {
                        Swal.close();
                        const msg = (xhr.responseJSON && xhr.responseJSON.error) ?
                            xhr.responseJSON.error :
                            'Hubo un problema al eliminar el Registro.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        console.error('Eliminar fallo:', xhr.responseText || xhr.statusText);
                    })
                    .always(function() {
                        // Rehabilitar el botón pase lo que pase
                        $btn.prop('disabled', false);
                    });
            });
            // Selects dependientes para país, provincia, cantón y parroquia (crear y modificar)

            $('#pais').change(function() {
                let paisId = $(this).val();

                if (paisId != -1) {
                    $.ajax({
                        url: "{{ route('funciones_generales.get_provincias') }}", // Ruta para obtener las provincias
                        method: 'GET',
                        data: {
                            id_pais: paisId
                        },
                        success: function(response) {
                            let provincias = response.provincias;
                            let $provinciaSelect = $('#provincia');
                            let $cantonSelect = $('#canton');
                            let $parroquiaSelect = $('#parroquia');

                            $provinciaSelect.empty(); // Limpiamos el select de provincias
                            $provinciaSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            $cantonSelect.empty(); // Limpiamos el select de provincias
                            $cantonSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            $parroquiaSelect.empty(); // Limpiamos el select de provincias
                            $parroquiaSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            // Agregamos las provincias al select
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
                } else {
                    $('#provincia').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de cantones
                    $('#canton').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de cantones
                    $('#parroquia').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de parroquias
                }
            });

            $('#provincia').change(function() {
                let paisId = $('#pais').val(); // ID del país seleccionado
                let provinciaId = $(this).val(); // ID de la provincia seleccionada

                if (paisId != -1 && provinciaId != -1) {
                    $.ajax({
                        url: "{{ route('funciones_generales.get_cantones') }}", // Ruta para obtener los cantones
                        method: 'GET',
                        data: {
                            id_pais: paisId, // Enviamos el ID del país
                            id_provincia: provinciaId // Enviamos el ID de la provincia
                        },
                        success: function(response) {
                            let cantones = response.cantones;
                            let $cantonSelect = $('#canton'); // Select de cantones
                            let $parroquiaSelect = $('#parroquia'); // Select de parroquias

                            $cantonSelect.empty(); // Limpiamos el select de cantones
                            $parroquiaSelect.empty().append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Limpiamos parroquias

                            $cantonSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            // Agregamos los cantones al select
                            cantones.forEach(function(canton) {
                                $cantonSelect.append(
                                    `<option value=${canton.id}>${canton.nombre}</option>`
                                );
                            });
                        },
                        error: function() {
                            alert('Hubo un error al cargar los cantones.');
                        }
                    });
                } else {
                    $('#canton').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de cantones
                    $('#parroquia').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de parroquias
                }
            });

            $('#canton').change(function() {
                let paisId = $('#pais').val(); // ID del país seleccionado
                let provinciaId = $('#provincia').val(); // ID de la provincia seleccionada
                let cantonId = $(this).val(); // ID del cantón seleccionado

                if (paisId != -1 && provinciaId != -1 && cantonId != -1) {
                    $.ajax({
                        url: "{{ route('funciones_generales.get_parroquias') }}", // Ruta para obtener las parroquias
                        method: 'GET',
                        data: {
                            id_pais: paisId, // Enviamos el ID del país
                            id_provincia: provinciaId, // Enviamos el ID de la provincia
                            id_canton: cantonId // Enviamos el ID del cantón
                        },
                        success: function(response) {
                            let parroquias = response
                                .parroquias; // Asegúrate de usar el nombre correcto en el JSON de respuesta
                            let $parroquiaSelect = $('#parroquia'); // Select de parroquias

                            $parroquiaSelect.empty(); // Limpiamos el select de parroquias
                            $parroquiaSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            // Agregamos las parroquias al select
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
                } else {
                    $('#parroquia').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de parroquias
                }
            });

            $('#pais_mod').change(function() {
                let paisId = $(this).val();

                if (paisId != -1) {
                    $.ajax({
                        url: "{{ route('funciones_generales.get_provincias') }}", // Ruta para obtener las provincias
                        method: 'GET',
                        data: {
                            id_pais: paisId
                        },
                        success: function(response) {
                            let provincias = response.provincias;
                            let $provinciaSelect = $('#provincia_mod');
                            let $cantonSelect = $('#canton_mod');
                            let $parroquiaSelect = $('#parroquia_mod');

                            $provinciaSelect.empty(); // Limpiamos el select de provincias
                            $provinciaSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            $cantonSelect.empty(); // Limpiamos el select de provincias
                            $cantonSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            $parroquiaSelect.empty(); // Limpiamos el select de provincias
                            $parroquiaSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            // Agregamos las provincias al select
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
                } else {
                    $('#provincia_mod').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de cantones
                    $('#canton_mod').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de cantones
                    $('#parroquia_mod').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de parroquias
                }
            });

            $('#provincia_mod').change(function() {
                let paisId = $('#pais_mod').val(); // ID del país seleccionado
                let provinciaId = $(this).val(); // ID de la provincia seleccionada

                if (paisId != -1 && provinciaId != -1) {
                    $.ajax({
                        url: "{{ route('funciones_generales.get_cantones') }}", // Ruta para obtener los cantones
                        method: 'GET',
                        data: {
                            id_pais: paisId, // Enviamos el ID del país
                            id_provincia: provinciaId // Enviamos el ID de la provincia
                        },
                        success: function(response) {
                            let cantones = response.cantones;
                            let $cantonSelect = $('#canton_mod'); // Select de cantones
                            let $parroquiaSelect = $('#parroquia_mod'); // Select de parroquias

                            $cantonSelect.empty(); // Limpiamos el select de cantones
                            $parroquiaSelect.empty().append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Limpiamos parroquias

                            $cantonSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            // Agregamos los cantones al select
                            cantones.forEach(function(canton) {
                                $cantonSelect.append(
                                    `<option value=${canton.id}>${canton.nombre}</option>`
                                );
                            });
                        },
                        error: function() {
                            alert('Hubo un error al cargar los cantones.');
                        }
                    });
                } else {
                    $('#canton_mod').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de cantones
                    $('#parroquia_mod').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de parroquias
                }
            });

            $('#canton_mod').change(function() {
                let paisId = $('#pais_mod').val(); // ID del país seleccionado
                let provinciaId = $('#provincia_mod').val(); // ID de la provincia seleccionada
                let cantonId = $(this).val(); // ID del cantón seleccionado

                if (paisId != -1 && provinciaId != -1 && cantonId != -1) {
                    $.ajax({
                        url: "{{ route('funciones_generales.get_parroquias') }}", // Ruta para obtener las parroquias
                        method: 'GET',
                        data: {
                            id_pais: paisId, // Enviamos el ID del país
                            id_provincia: provinciaId, // Enviamos el ID de la provincia
                            id_canton: cantonId // Enviamos el ID del cantón
                        },
                        success: function(response) {
                            let parroquias = response
                                .parroquias; // Asegúrate de usar el nombre correcto en el JSON de respuesta
                            let $parroquiaSelect = $('#parroquia_mod'); // Select de parroquias

                            $parroquiaSelect.empty(); // Limpiamos el select de parroquias
                            $parroquiaSelect.append(
                                '<option value=-1>Seleccionar</option>'
                            ); // Opción por defecto

                            // Agregamos las parroquias al select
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
                } else {
                    $('#parroquia_mod').empty().append(
                        '<option value=-1>Seleccionar</option>'); // Limpiar select de parroquias
                }
            });

            $('#btn-more-info').on('click', function() {
                let establecimientoSocioLogInsert = establecimientoSocioSelected.insert;
                let establecimientoSocioLogUpdate = establecimientoSocioSelected.update;

                // Manejo del caso cuando establecimientoSocioLogUpdate es vacío
                let lastItem = null;
                if (Array.isArray(establecimientoSocioLogUpdate) && establecimientoSocioLogUpdate.length >
                    0) {
                    lastItem = establecimientoSocioLogUpdate[establecimientoSocioLogUpdate.length - 1];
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
                const formattedCreatedAt = formatDate(establecimientoSocioLogInsert.created_at);
                const formattedUpdatedAt = formatDate(lastItem?.created_at);

                // Mostrar el modal con SweetAlert2
                const swalInfo = Swal.fire({
                    target: document.getElementById('ModalModificarEstablecimiento'),
                    title: 'Información adicional',
                    html: `
                    <div class="container">
                        <div class="row">
                            <div class="col-12">
                                <h5><strong>Creación</strong></h5>
                                <p><strong>Usuario:</strong> ${establecimientoSocioLogInsert.user.name}</p>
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
    </script>
@endsection
