@extends('layouts.app')


@section('pagename')
    Maestro de Socios
@endsection
@section('content')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .rowborder {
            margin: 20px;
            padding: 10px;
            border: 2px solid #ccc;
            border-radius: 10px;
            box-sizing: border-box;
        }

        .selected-items {
            margin-top: 20px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #f9f9f9;
            max-height: 200px;
            overflow-y: auto;
        }

        .selected-items .badge {
            font-size: 12px;
            padding: 5px 10px;
            margin: 5px 5px 0 0;
            display: inline-block;
            background-color: #007bff;
            color: #fff;
            border-radius: 3px;
        }

        .selected-items .badge .remove-item {
            margin-left: 5px;
            color: #fff;
            font-weight: bold;
            cursor: pointer;
        }

        .selected-items .badge .remove-item:hover {
            color: #ff0000;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 5px;
        }

        .status-active {
            background-color: green;
            color: white;
        }

        .status-inactive {
            background-color: red;
            color: white;
        }

        /* Asegura que SweetAlert2 quede por encima de cualquier modal/backdrop */
        .swal2-container {
            z-index: 200000 !important;
            /* sube si tu template usa z-index altísimos */
        }

        #abiertos-count,
        #cerrados-count {
            margin-left: .25rem;
        }
    </style>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/i18n/datepicker-es.js"></script>

    <div class="container">
        <div class="row">
            <div class="col-lg-11 text-end">&nbsp;</div>
            <div class="col-lg-1">
                <a href="{{ route('dashboard') }}" id="videoLink">
                    <button type="button" class="mb-1 mt-1 me-1 btn btn-primary">Regresar</button>
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-12 text-end">&nbsp;</div>
        </div>

        <div class="row">
            <div class="col-lg-12">
                <section id="w3">
                    <header class="card-header">
                        <h2 class="card-title">Gestión de Socios</h2>
                    </header>

                    <div class="card-body">
                        <div class="row align-items-end mb-4">
                            <div class="col-md-6" id="selector-select2">
                                <label for="camara" class="form-label mb-1">Selecciona la Cámara:</label>
                                <select id="camara" name="camara" class="form-control populate"
                                    data-url-listado="{{ route('admin.obtener_listado_socios') }}">
                                    <option value=""></option>
                                    @foreach ($camaras as $id => $descripcion)
                                        <option value="{{ $id }}"
                                            {{ (string) $id === (string) $id_camara ? 'selected' : '' }}>
                                            {{ $descripcion }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 text-end">
                                <button id="btn_new_socio" class="btn btn-primary mb-3"
                                    {{ empty($id_camara) ? 'disabled' : '' }}>
                                    Agregar Nuevo Registro
                                </button>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col">
                                <section class="card">
                                    <header class="card-header">
                                        <h2 class="card-title">Listado de Socios Registrados</h2>
                                    </header>
                                    <div class="card-body overflow-x-auto max-w-full">
                                        <table class="table table-bordered table-striped mb-0 w-100" id="dataTable">
                                            <thead>
                                                <tr>
                                                    <th>FECHA DE INGRESO</th>
                                                    <th>CONSECUTIVO</th>
                                                    <th>IDENTIFICACIÓN</th>
                                                    <th>RAZÓN SOCIAL</th>
                                                    <th>TIPO DE PERSONERÍA</th>
                                                    <th>ESTADO</th>
                                                    <th>ACCIONES</th>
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

    <div class="container">
        <form enctype="multipart/form-data" class="modal fade" id="ModalSocio" tabindex="-1"
            aria-labelledby="ModalSocioLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalSocioLabel"></h5>
                        <button type="button" class="btn btn-warning" id="btn-more-info">
                            <i class="fas fa-info"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <input type="hidden" name="id_camara" id="id_camara_form" value="{{ $id_camara }}">
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="tabs">
                                        <ul class="nav nav-tabs">
                                            <li class="nav-item active">
                                                <a class="nav-link" data-bs-target="#datos_generales"
                                                    href="#datos_generales" data-bs-toggle="tab">Datos Generales</a>
                                            </li>
                                            <li id="tab_item_tributario" class="nav-item">
                                                <a class="nav-link" data-bs-target="#datos_tributarios"
                                                    href="#datos_tributarios" data-bs-toggle="tab">Datos Tributarios</a>
                                            </li>
                                        </ul>
                                        <div class="tab-content">
                                            <div id="datos_generales" class="tab-pane active">
                                                {{-- Encabezado --}}
                                                <div class="row mb-2">
                                                    <div class="col-md-12">
                                                        <h4 class="mb-1">Datos Generales</h4>
                                                        <hr class="my-2">
                                                    </div>
                                                </div>


                                                {{-- Fila: Fecha de ingreso --}}
                                                <div class="row mb-2">
                                                    <div class="col-md-6">
                                                        <label>Fecha de Ingreso de Solicitud</label>
                                                        <input type="text" data-plugin-datepicker class="form-control"
                                                            name="fecha_ingreso_solicitud" id="fecha_ingreso_solicitud"
                                                            placeholder="Fecha de Ingreso de Solicitud" />
                                                        <div id="error-fecha-ingreso-solicitud"
                                                            style="color: red; display: none;">
                                                            Ingrese un formato de fecha válido dd/mm/YYYY
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label>Fecha de Ingreso del Socio</label>
                                                        <input type="text" data-plugin-datepicker class="form-control"
                                                            name="fecha_ingreso" id="fecha_ingreso"
                                                            placeholder="Fecha de Ingreso" />
                                                        <div id="error-fecha-ingreso" style="color: red; display: none;">
                                                            Ingrese un formato de fecha válido dd/mm/YYYY
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- Tipo de Personeria --}}
                                                <div class="row mb-2">
                                                    <div class="col-md-6">
                                                        <label>Tipo de Personería</label>
                                                        <select id="tipo_personeria" name="tipo_personeria"
                                                            class="form-control populate">
                                                            <option value=-1>Seleccionar</option>
                                                            @foreach ($tiposPersoneria as $id => $descripcion)
                                                                <option value={{ $id }}>{{ $descripcion }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6">
                                                        &nbsp;
                                                    </div>
                                                </div>

                                                {{-- Identificación (unificada visualmente: selector + input) --}}
                                                <div class="row mb-2">
                                                    {{-- Para naturales sin RUC se mostrará este select (lo manejas con tu JS actual) --}}
                                                    <div id="id_sin_ruc" class="col-md-6">
                                                        <label>Tipo de Identificación</label>
                                                        <select id="tipo_identificacion" name="tipo_identificacion"
                                                            class="form-control populate">
                                                            <option value=-1 selected>Seleccionar</option>
                                                            @foreach ($tipo_identificacion as $id => $descripcion)
                                                                <option value={{ $id }}>{{ $descripcion }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    {{-- Input de identificación (usa ambos IDs que ya existían para no romper flujos) --}}
                                                    <div id="id_con_ruc" class="col-md-6">
                                                        <label>Identificación</label>
                                                        <input type="text" class="form-control" name="identificacion"
                                                            id="identificacion" placeholder="Identificación" />
                                                        <div id="error_identificacion" style="color: red; display: none;">
                                                        </div>
                                                    </div>
                                                    <div id="div_tipo_identificacion" class="col-md-6"
                                                        style="display:none">
                                                        &nbsp; {{-- Espaciador cuando aplique tu lógica actual --}}
                                                    </div>
                                                    <div class="col-md-6" id="wrap_identificacion_sin_ruc">
                                                        <label>Identificación</label>
                                                        <input type="text" class="form-control"
                                                            name="identificacion_sin_ruc" id="identificacion_sin_ruc"
                                                            placeholder="Identificación sin RUC" />
                                                        <div id="error_identificacion_sin_ruc"
                                                            style="color: red; display: none;"></div>
                                                    </div>
                                                </div>

                                                {{-- Nombre/Razón Social (tus dos variantes existentes) --}}
                                                <div id="sin_razon_social" class="row mb-2">
                                                    <div class="col-md-12">
                                                        <label>Nombre</label>
                                                        <input type="text" class="form-control"
                                                            name="razon_social_nombre" id="razon_social_nombre"
                                                            placeholder="Nombres y Apellidos" />
                                                    </div>
                                                </div>
                                                <div id="con_razon_social" class="row mb-2">
                                                    <div class="col-md-12">
                                                        <label>Razón Social</label>
                                                        <input type="text" class="form-control" name="razon_social"
                                                            id="razon_social"
                                                            placeholder="Razón Social (Nombres y Apellidos)" />
                                                    </div>
                                                </div>

                                                {{-- Datos de contacto (para natural con/sin RUC; los mantenemos como los tenías) --}}
                                                <div id="natural" class="row mb-2" style="display:none">
                                                    <div class="col-md-6">
                                                        <label>Correo</label>
                                                        <input type="email" class="form-control" name="correo"
                                                            id="correo" placeholder="Correo" />
                                                        <div id="error_correo" style="color: red; display: none;">Ingrese
                                                            un correo electrónico valido</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label>Teléfono</label>
                                                        <input type="text" class="form-control" name="telefono"
                                                            id="telefono" placeholder="Teléfono" />
                                                        <div id="error_telefono" style="color: red; display: none;"></div>
                                                    </div>
                                                </div>

                                                {{-- (JURIDICO) lo dejamos sin cambios/oculto en este paso --}}
                                                <div id="juridico" style="display: none">
                                                    <div class="row mb-2">
                                                        <div class="col-md-12">
                                                            <h4>Datos Representante Legal</h4>
                                                            <hr class="my-1">
                                                        </div>
                                                    </div>
                                                    <div class="row mb-2">
                                                        <div class="col-md-6 gap-1">
                                                            <label>Cédula Representante Legal</label>
                                                            <input type="text" class="form-control"
                                                                name="cedula_representante" id="cedula_representante"
                                                                placeholder="Cédula Representante Legal" maxlength="10">
                                                            <div id="error_cedula_representante"
                                                                style="color: red; display: none;"></div>
                                                        </div>
                                                    </div>
                                                    <div class="row mb-2">
                                                        <div class="col-md-6 gap-1">
                                                            <label>Nombre de Representante Legal</label>
                                                            <input type="text" class="form-control"
                                                                name="nombre_representante" id="nombre_representante"
                                                                placeholder="Nombre de Representante Legal">
                                                        </div>
                                                        <div class="col-md-6 gap-1">
                                                            <label>Apellido de Representante Legal</label>
                                                            <input type="text" class="form-control"
                                                                name="apellido_representante" id="apellido_representante"
                                                                placeholder="Apellido de Representante Legal">
                                                        </div>
                                                    </div>
                                                    <div class="row mb-2">
                                                        <div class="col-md-6 gap-1">
                                                            <label>Teléfono Representante Legal</label>
                                                            <input type="text" class="form-control"
                                                                name="telefono_representante" id="telefono_representante"
                                                                placeholder="Teléfono Representante Legal">
                                                            <div id="error_telefono_representante"
                                                                style="color: red; display: none;"></div>
                                                        </div>
                                                        <div class="col-md-6 gap-1">
                                                            <label>Correo Representante Legal</label>
                                                            <input type="email" class="form-control"
                                                                name="correo_representante" id="correo_representante"
                                                                placeholder="Correo Representante Legal">
                                                            <div id="error_correo_representante"
                                                                style="color: red; display: none;">Ingrese un correo
                                                                electrónico valido</div>
                                                        </div>
                                                    </div>
                                                    <div class="row mb-2">
                                                        <div class="col-md-6 gap-1">
                                                            <label>Fecha de Registro Mercantil</label>
                                                            <input type="text" data-plugin-datepicker
                                                                class="form-control" name="fecha_registro_mercantil"
                                                                id="fecha_registro_mercantil"
                                                                placeholder="Fecha Registro Mercantil">
                                                            <div id="error-fecha-registro-mercantil"
                                                                style="color: red; display: none;">Ingrese un formato
                                                                de fecha válido dd/mm/YYYY</div>
                                                        </div>
                                                        <div class="col-md-6 gap-1">
                                                            <label>Vencimiento de Nombramiento</label>
                                                            <input type="text" data-plugin-datepicker
                                                                class="form-control" name="vencimiento_nombramiento"
                                                                id="vencimiento_nombramiento"
                                                                placeholder="Vencimiento Nombramiento">
                                                            <div id="error-fecha-vencimiento-nombramiento"
                                                                style="color: red; display: none;">Ingrese un formato
                                                                de fecha válido dd/mm/YYYY</div>
                                                            <div id="error-fecha-vencimiento-nombramiento-mayor"
                                                                style="color: red; display: none;">La fecha de
                                                                vencimiento del nombramiento no puede ser menor o igual
                                                                a la fecha de ingreso.</div>
                                                        </div>
                                                    </div>
                                                    <div class="row mb-2">
                                                        <div class="col-md-6 gap-1">
                                                            <label>Años Nombramiento</label>
                                                            <input type="text" class="form-control"
                                                                name="anios_nombramiento" id="anios_nombramiento"
                                                                placeholder="Años Nombramiento" readonly>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- === NUEVO: Fecha de nacimiento y edad → AHORA EN GENERALES === --}}
                                                <div class="row mt-3">
                                                    <div class="col-md-12">
                                                        <h5 class="mb-1">Datos de Nacimiento</h5>
                                                        <hr class="my-2">
                                                    </div>
                                                </div>
                                                <div id="fecha_nac_block" class="row mb-2">
                                                    <div class="col-md-6">
                                                        <label>Fecha de Nacimiento</label>
                                                        <input type="text" data-plugin-datepicker class="form-control"
                                                            name="fecha_nacimiento" id="fecha_nacimiento"
                                                            placeholder="Fecha de Nacimiento">
                                                        <div id="error-fecha-fecha-nacimiento"
                                                            style="color: red; display: none;">
                                                            Ingrese un formato de fecha válido dd/mm/YYYY
                                                        </div>
                                                        <div id="error-fecha-fecha-nacimiento-mayor"
                                                            style="color: red; display: none;">
                                                            La fecha de nacimiento no puede ser mayor o igual a la fecha de
                                                            registro en el SRI.
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label>Años de Edad</label>
                                                        <input type="text" class="form-control" name="anios_edad"
                                                            id="anios_edad" placeholder="Años de Edad" disabled>
                                                    </div>
                                                </div>

                                                {{-- === NUEVO: Domicilio → AHORA EN GENERALES === --}}
                                                <div class="row mt-3">
                                                    <div class="col-md-12">
                                                        <h5 class="mb-1">Domicilio</h5>
                                                        <hr class="my-2">
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-md-6">
                                                        <label>País</label>
                                                        <select id="pais" name="pais"
                                                            class="form-control populate">
                                                            <option value=-1>Seleccionar</option>
                                                            @foreach ($paises as $id => $nombre)
                                                                <option value={{ $id }}
                                                                    {{ $id == 57 ? 'selected' : '' }}>{{ $nombre }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label>Provincia</label>
                                                        <select id="provincia" name="provincia"
                                                            class="form-control populate">
                                                            <option value=-1>Seleccionar</option>
                                                            @foreach ($provincias as $id => $nombre)
                                                                <option value={{ $id }}
                                                                    {{ $id == 2 ? 'selected' : '' }}>{{ $nombre }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-md-6">
                                                        <label>Cantón</label>
                                                        <select id="canton" name="canton"
                                                            class="form-control populate">
                                                            <option value=-1 selected>Seleccionar</option>
                                                            @foreach ($cantones as $id => $nombre)
                                                                <option value={{ $id }}
                                                                    {{ $id == 2 ? 'selected' : '' }}>{{ $nombre }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label>Parroquia</label>
                                                        <select id="parroquia" name="parroquia"
                                                            class="form-control populate">
                                                            <option value=-1>Seleccionar</option>
                                                            @foreach ($parroquias as $id => $nombre)
                                                                <option value={{ $id }}>{{ $nombre }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-md-6">
                                                        <label>Calle</label>
                                                        <input type="text" class="form-control" name="calle"
                                                            id="calle" placeholder="Calle" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label>Manzana</label>
                                                        <input type="text" class="form-control" name="manzana"
                                                            id="manzana" placeholder="Manzana" />
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-md-6">
                                                        <label>Número</label>
                                                        <input type="text" class="form-control" name="numero"
                                                            id="numero" placeholder="Número" />
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label>Intersección</label>
                                                        <input type="text" class="form-control" name="interseccion"
                                                            id="interseccion" placeholder="Intersección" />
                                                    </div>
                                                </div>
                                                <div class="row mb-4">
                                                    <div class="col-md-12">
                                                        <label>Referencia</label>
                                                        <input type="text" class="form-control" name="referencia"
                                                            id="referencia" placeholder="Referencia" />
                                                    </div>
                                                </div>

                                                {{-- === CONTENEDOR DE FOTO AL FINAL (estilo dropzone simple, manteniendo #fotoFile) === --}}
                                                <div class="row mt-3">
                                                    <div class="col-md-12">
                                                        <h5 class="mb-2">Logo</h5>
                                                        <div id="drop-area" class="p-4 text-center"
                                                            style="border:2px dashed #d3d7dc;border-radius:12px;background:#fafbfc;">
                                                            <div class="mb-2">
                                                                <i class="fas fa-cloud-upload-alt"
                                                                    style="font-size:36px;color:#1a73e8;"></i>
                                                            </div>
                                                            <div class="mb-1" style="font-weight:600;">Arrastra el logo
                                                                o
                                                                <label for="fotoFile"
                                                                    style="color:#1a73e8; cursor:pointer; text-decoration:underline;">
                                                                    haz clic aquí
                                                                </label>
                                                            </div>
                                                            <div class="text-muted" style="font-size:.9rem;">
                                                                Formatos permitidos: JPG, PNG, SVG. <br>
                                                                Tamaño máximo 10 MB.
                                                            </div>
                                                            <input type="file" id="fotoFile" name="file"
                                                                accept=".jpg,.jpeg,.png,.svg" style="display:none;" />
                                                            <input type="hidden" name="tipoDoc" value="1" />
                                                        </div>

                                                        {{-- Preview existente (se mantiene, pero ahora debajo del drop) --}}
                                                        <div class="mt-3" id="image-container">
                                                            <a id="image-link" href="#" data-lightbox="example"
                                                                target="_blank" style="display:none;">
                                                                <img id="image-preview" src="#"
                                                                    alt="Imagen reducida"
                                                                    style="max-width: 200px; height: auto; display: none;">
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- === PESTAÑA: Datos Tributarios === --}}
                                            <div id="datos_tributarios" class="tab-pane">
                                                <div class="row mb-2">
                                                    <div class="col-md-6 gap-1">
                                                        <label>Estado SRI</label>
                                                        <select class="form-control populate" name="estado_sri"
                                                            id="estado_sri">
                                                            <option value=-1>Seleccionar</option>
                                                            <option value=1>ACTIVO</option>
                                                            <option value=0>INACTIVO</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6 gap-1">
                                                        <label>Tipo Régimen</label>
                                                        <select id="tipo_regimen" name="tipo_regimen"
                                                            class="form-control populate">
                                                            <option value=-1>Seleccionar</option>
                                                            @foreach ($regimenes as $id => $descripcion)
                                                                <option value={{ $id }}>{{ $descripcion }}
                                                                </option>
                                                            @endForEach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-md-6 gap-1">
                                                        <label>Fecha Registro SRI</label>
                                                        <input type="text" data-plugin-datepicker class="form-control"
                                                            name="fecha_registro_sri" id="fecha_registro_sri"
                                                            placeholder="Fecha Registro SRI">
                                                        <div id="error-fecha-registro-sri"
                                                            style="color: red; display: none;">Ingrese un formato de fecha
                                                            válido dd/mm/YYYY</div>
                                                    </div>
                                                    <div class="col-md-6 gap-1">
                                                        <label>Fecha Actualización RUC</label>
                                                        <input type="text" data-plugin-datepicker class="form-control"
                                                            name="fecha_actualizacion_ruc" id="fecha_actualizacion_ruc"
                                                            placeholder="Fecha Actualización RUC">
                                                        <div id="error-fecha-actualizacion-ruc"
                                                            style="color: red; display: none;">Ingrese un formato de fecha
                                                            válido dd/mm/YYYY</div>
                                                    </div>
                                                </div>
                                                <div id="fechaconstitucion" style="display: none">
                                                    <div class="row mb-2">
                                                        <div class="col-md-6 gap-1">
                                                            <label>Fecha de Constitución</label>
                                                            <input type="text" data-plugin-datepicker
                                                                class="form-control" name="fecha_constitucion"
                                                                id="fecha_constitucion"
                                                                placeholder="Fecha de Constitución">
                                                            <div id="error-fecha-fecha-constitucion"
                                                                style="color: red; display: none;">Ingrese un formato de
                                                                fecha válido dd/mm/YYYY</div>
                                                            <div id="error-fecha-fecha-constitucion-mayor"
                                                                style="color: red; display: none;">La fecha de constitucion
                                                                debe ser menor que la fecha de registro al SRI.</div>
                                                        </div>
                                                        <div class="col-md-6 gap-1">
                                                            <label>Años de Creación</label>
                                                            <input type="text" class="form-control"
                                                                name="anios_creacion" id="anios_creacion" readonly />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-md-6 gap-1">
                                                        <label>Agente de Retención</label>
                                                        <select id="agente_retencion" name="agente_retencion"
                                                            class="form-control populate">
                                                            <option value=-1>Seleccionar</option>
                                                            <option value=1>SI</option>
                                                            <option value=0>NO</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6 gap-1">
                                                        <label>Contribuyente Especial</label>
                                                        <select id="contribuyente_especial" name="contribuyente_especial"
                                                            class="form-control populate">
                                                            <option value=-1>Seleccionar</option>
                                                            <option value=1>SI</option>
                                                            <option value=0>NO</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        &nbsp;
                                                    </div>
                                                </div>
                                                <div class="row my-2">
                                                    <div class="col-md-12">
                                                        <h2
                                                            class="card-title
                                                            ">
                                                            Actividades Económicas</h2>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        &nbsp;
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-md-12 gap-1">
                                                        <select name="actividad_economica[]" id="actividad_economica"
                                                            multiple>
                                                            @foreach ($actividadesEconomicas as $id => $descripcion)
                                                                <option value={{ $id }}>
                                                                    {{ $descripcion }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <input type="hidden" id="hiddenSelectedItems"
                                                            name="hiddenSelectedItems">
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-md-12 gap-1">
                                                        <div class="container-selected-items">
                                                            <div id="selectedItemsContainer" class="selected-items">
                                                                <strong>Seleccionados:</strong>
                                                                <div id="selectedList"></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary cerrar-modal">Cerrar</button>&nbsp;
                            <button type="button" class="btn btn-primary" id="btn_register_socio">Guardar</button>&nbsp;
                            <button type="button" class="btn btn-primary" style="display: none;"
                                id="btn_update_socio">Actualizar</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>


    <script>
        $(document).on('click', '.btn-archivos', function() {
            const id = $(this).data('id');
            const url = "{{ route('admin.documentos_socio', ['id' => '__ID__']) }}".replace('__ID__', id);
            window.location.href = url;
        });
    </script>

    <script>
        $(document).ready(function() {

            /*=============================================
                        BRIGDE PARA EL SELECTOR DE 
                        ACTIVIDADES ECONOMICAS
            ===============================================*/
            (function() {
                function wireConfecamSelect(selectId, placeholder, opts = {}) {
                    const settings = {
                        closeOnSelect: true,
                        ...opts
                    };
                    const $sel = $('#' + selectId);
                    if (!$sel.length || $sel.data('ms-wired')) return;
                    $sel.data('ms-wired', true);

                    // Oculta el select nativo (seguirá sincronizado)
                    $sel.addClass('ms-hidden');

                    // Construcción UI
                    const $wrap = $('<div class="ms"></div>');
                    const $control = $(`
                                        <div class="ms-control" tabindex="0">
                                            <input class="ms-input" type="text" placeholder="${placeholder || 'Buscar…'}" aria-label="Buscar">
                                        </div>
                                        `);
                    const $drop = $('<div class="ms-dropdown"></div>');
                    $sel.after($wrap.append($control, $drop));

                    const $input = $control.find('.ms-input');

                    // --- Render / Sync helpers ------------------------------
                    function renderDropdown() {
                        const html = $sel.find('option').map(function() {
                            const val = this.value,
                                label = $(this).text();
                            const checked = this.selected ? ' checked' : '';
                            return `<div class="ms-option${checked}" data-value="${val}" data-label="${label.toLowerCase()}"><span>${label}</span></div>`;
                        }).get().join('');
                        $drop.html(html);
                    }

                    function syncChecksFromSelect() {
                        $sel.find('option').each(function() {
                            const row = $drop.find(
                                `.ms-option[data-value="${CSS.escape(this.value)}"]`);
                            row.toggleClass('checked', this.selected);
                        });
                    }

                    function open() {
                        $drop.addClass('show');
                        $input.trigger('focus');
                    }

                    function close() {
                        $drop.removeClass('show');
                        $input.val('');
                        filter('');
                    }

                    function filter(q = '') {
                        const query = q.trim().toLowerCase();
                        $drop.children('.ms-option').each(function() {
                            const match = $(this).data('label').indexOf(query) !== -1;
                            this.style.display = match ? '' : 'none';
                        });
                    }

                    function rebuild() {
                        const wasOpen = $drop.hasClass('show');
                        const q = $input.val();
                        renderDropdown();
                        syncChecksFromSelect();
                        if (q) filter(q);
                        if (wasOpen) open();
                        else close();
                    }

                    // Render inicial
                    renderDropdown();

                    // --- API pública para tu código (rebuild/open/close) ----
                    $sel.data('msApi', {
                        rebuild,
                        open,
                        close
                    });
                    $sel.on('ms:rebuild', rebuild); // permite $('#id').trigger('ms:rebuild')

                    // --- Eventos UI -----------------------------------------
                    $control.on('click', open);
                    $(document).on('click', (e) => {
                        if (!$.contains($wrap[0], e.target)) close();
                    });
                    $input.on('input', () => filter($input.value || $input.val()));

                    // Selección / deselección → emite tus eventos select2:*
                    $drop.on('click', '.ms-option', function() {
                        const val = $(this).data('value') + '';
                        const opt = $sel.find(`option[value="${CSS.escape(val)}"]`)[0];
                        if (!opt) return;

                        const was = !!opt.selected;
                        opt.selected = !was;
                        $(this).toggleClass('checked', opt.selected);

                        if (opt.selected) {
                            $sel.trigger({
                                type: 'select2:select',
                                params: {
                                    data: {
                                        id: val,
                                        text: opt.text
                                    }
                                }
                            });
                            if (settings.closeOnSelect) close(); // <- CIERRA tras seleccionar
                        } else {
                            $sel.trigger({
                                type: 'select2:unselect',
                                params: {
                                    data: {
                                        id: val,
                                        text: opt.text
                                    }
                                }
                            });
                        }
                        $sel.trigger('change'); // por si alguien escucha
                    });

                    // Si tu lógica externa hace .val(...).trigger('change'), reflejamos checks
                    $sel.on('change', syncChecksFromSelect);
                }

                // Auto-init (ajusta si van en modal)
                $(function() {
                    wireConfecamSelect('actividad_economica', 'Busca actividades…', {
                        closeOnSelect: true
                    });
                    wireConfecamSelect('actividad_economica_mod', 'Busca actividades…', {
                        closeOnSelect: true
                    });
                });

                // En modales Bootstrap (por si el DOM nace allí)
                $('#ModalEstablecimiento').on('shown.bs.modal', () =>
                    wireConfecamSelect('actividad_economica', 'Busca actividades…', {
                        closeOnSelect: true
                    })
                );
                $('#ModalModificarEstablecimiento').on('shown.bs.modal', () =>
                    wireConfecamSelect('actividad_economica_mod', 'Busca actividades…', {
                        closeOnSelect: true
                    })
                );

                // Exponer por si lo quieres llamar a mano
                window.initConfecamSelect = (id, ph) => wireConfecamSelect(id, ph, {
                    closeOnSelect: true
                });
            })();

            /* =================== END BRIDGE ==================== */



            /* Default values and States*/

            $('#camara').select2({
                width: '100%',
                placeholder: 'Seleccionar',
                allowClear: true,
                dropdownParent: $('#selector-select2')
            });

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

            $('#identificacion').attr('maxlength', 13);
            $('#identificacion_sin_ruc').attr('maxlength', 15);

            var socioSelected = null;
            let socios = [];
            const $cam = $('#camara');
            const $btnNew = $('#btn_new_socio');
            /**
             * DataTable - Initial Load of Socios
             */
            let loadingSwal = Swal.fire({
                title: 'Cargando',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading()
                }
            });
            var table = $('#dataTable').DataTable({
                destroy: true,
                processing: false,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.obtener_listado_socios') }}",
                    type: "GET",
                    data: function(d) {
                        d.start = d.start || 0;
                        d.length = d.length || 10;
                        d.id_camara = String($cam.val() ?? '')
                            .trim(); // filtra por cámara seleccionada
                    },
                    error: function(error) {
                        loadingSwal.close();
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: error.responseJSON?.message || "Error al cargar los datos.",
                        }).then((result) => {
                            if (result.isConfirmed) {
                                console.error("Error al cargar los datos: ", error);
                            }
                        });
                        return;
                    },
                    complete: function(response) {
                        socios = response.responseJSON.data;
                        loadingSwal.close();
                    },
                },
                pageLength: 10,
                columns: [{
                        data: 'fecha_ingreso',
                        width: '5%'
                    },
                    {
                        data: 'consecutivo',
                        width: '3%'
                    },
                    {
                        data: 'identificacion',
                        width: '10%'
                    },
                    {
                        data: 'razon_social',
                        width: '25%'
                    },
                    {
                        data: 'tipo_personeria',
                        width: '12%'
                    },
                    {
                        data: 'estado_camara_badge',
                        width: '8%',
                        orderable: false,
                    },
                    {
                        data: 'btn',
                        width: '12%',
                        sortable: false,
                    }
                ],
                order: [
                    [0, "asc"]
                ],
                createdRow: function(row, data, dataIndex) {
                    var td = $(row).find(".truncate");
                    td.attr("title", td.text());

                    var td2 = $(row).find(".truncate2");
                    td2.attr("title", td2.text());
                }
            });

            // Después de inicializar la tabla, recarga al cambiar cámara
            $cam.on('change select2:select', function() {
                table.ajax.reload(null, true); // sin resetear paging
            });

            // (Opcional) si ya viene una cámara preseleccionada al cargar:
            if (String($cam.val() ?? '').trim()) {
                table.ajax.reload(null, true);
            }

            $('#sin_razon_social').hide();
            $('#con_razon_social').hide();
            $('#id_con_ruc').hide();
            $('#id_sin_ruc').hide();
            $('#div_tipo_identificacion').hide();
            $('#tab_item_tributario').hide();
            $('#datos_tributarios').removeClass('show active');


            function toggleNewBtn() {
                const hasCam = String($cam.val() ?? '').trim() !== '';
                $btnNew.prop('disabled', !hasCam);
                if (hasCam) {
                    // sincroniza el hidden del formulario (por si abres el modal luego)
                    $('#id_camara_form').val($cam.val());
                } else {
                    $('#id_camara_form').val('');
                }
            }

            // estado inicial
            toggleNewBtn();

            // cuando cambie la cámara (soporta select2 también)
            $cam.on('change select2:select', function() {
                toggleNewBtn();
            });

            // intercepta el clic: si no hay cámara, no abre el modal
            $btnNew.on('click', function(e) {
                const idCam = String($cam.val() ?? '').trim();
                if (!idCam) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Seleccione una Cámara',
                        text: 'Debe elegir una cámara antes de crear un socio.',
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }
                $('#id_camara_form').val(idCam);
            });


            /**
             * Event listeners
             */
            // Event listener for onClick of button cerrar-modal
            $(document).on('click', '.cerrar-modal', function() {
                $('#ModalSocio').modal('hide');
                limpiarFormulario();
            });
            // Event listener for onClick of button#btn_new_socio
            $(document).on('click', '#btn_new_socio', function() {
                limpiarFormulario();
                $('#ModalSocio').find('#btn_register_socio').show();
                $('#ModalSocioLabel').html('<b>Registro de Socio</b>');
                $('#btn-more-info').hide();
                $('#ModalSocio').find('#btn_update_socio').hide();
                $('#estado_sri').val(1);
                $('#estado_sri').prop('readonly', true);
                $('#ModalSocio').modal('show');
            });

            function toggleJuridico(active) {
                if (active) {
                    // Mostrar solo los elementos relacionados con "jurídico"
                    $('a[href="#datos_tributarios"]').show();
                    //$('#datos_tributarios').show();

                    $('#sin_razon_social').hide();
                    $('#id_con_ruc').show();
                    $('#id_sin_ruc').hide();
                    $('#con_razon_social').show();
                    $('#juridico').show();

                    // Ocultar los elementos relacionados con "natural"
                    $('#natural').hide();
                    $('#tributario_natural').hide();
                } else {
                    $('#juridico').hide();
                }
            }

            function toggleNaturalConRuc(active) {
                if (active) {
                    // Mostrar solo los elementos relacionados con "natural con RUC"
                    $('a[href="#datos_tributarios"]').show();
                    //$('#datos_tributarios').show();

                    $('#sin_razon_social').hide();
                    $('#id_con_ruc').show();
                    $('#id_sin_ruc').hide();
                    $('#con_razon_social').show();
                    $('#natural').show();
                    $('#tributario_natural').show();

                    // Ocultar los elementos relacionados con "jurídico"
                    $('#juridico').hide();
                } else {
                    $('#natural').hide();
                }
            }

            function toggleNaturalSinRuc(active) {
                if (active) {
                    $('a[href="#datos_tributarios"]').hide();
                    $('#datos_tributarios').hide();

                    $('#sin_razon_social').show();
                    $('#id_con_ruc').hide();
                    $('#id_sin_ruc').show();
                    $('#con_razon_social').hide();
                    $('#juridico').hide();
                    $('#natural').hide();
                    $('#tributario_natural').hide();
                } else {
                    $('#natural').hide();
                }
            }


            $('#tipo_personeria333').change(function() {
                var tipoPersoneria = $(this).val();

                // Ocultar siempre los tabs y resets generales
                $('a[href="#datos_tributarios"], #datos_tributarios, #sin_razon_social, #con_razon_social')
                    .hide();

                // Manejando cada tipo de personería
                switch (tipoPersoneria) {
                    case "1": // Natural sin RUC
                        toggleNaturalSinRuc(true);
                        toggleJuridico(false);
                        toggleNaturalConRuc(false);
                        break;
                    case "2": // Natural con RUC
                        toggleNaturalSinRuc(false);
                        toggleJuridico(false);
                        toggleNaturalConRuc(true);
                        break;
                    case "3": // Jurídico
                        toggleNaturalSinRuc(false);
                        toggleNaturalConRuc(false);
                        toggleJuridico(true);
                        break;
                    default:
                        toggleJuridico(false);
                        toggleNaturalConRuc(false);
                        toggleNaturalSinRuc(false);
                        break;
                }

                // Siempre enfocar en identificación
                $('#identificacion').focus();
            });

            $('#tipo_personeria').on('change', function() {
                const value = $(this).val();

                if (value === '1') {

                    $('#sin_razon_social').show();
                    $('#id_con_ruc').hide();
                    $('#id_sin_ruc').show();
                    $('#con_razon_social').hide();
                    $('#juridico').hide();
                    $('#natural').hide();
                    $('#fechaconstitucion').hide();
                    $('#tributario_natural').hide();
                    $('#div_tipo_identificacion').show();
                    $('#tipo_identificacion').val('-1');

                    // Ocultar el botón del tab y el contenido si está activo
                    $('#tab_item_tributario').hide();
                    $('#datos_tributarios').removeClass('show active');

                    // Volver a activar el tab "Datos Generales" si estaba en "Datos Tributarios"
                    if ($('.nav-link[href="#datos_tributarios"]').hasClass('active')) {
                        $('.nav-link[href="#datos_generales"]').addClass('active');
                        $('#datos_generales').addClass('show active');
                    }

                } else if (value === '2') {

                    $('#sin_razon_social').hide();
                    $('#id_con_ruc').show();
                    $('#id_sin_ruc').hide();
                    $('#con_razon_social').show();
                    $('#natural').show();
                    $('#tributario_natural').show();
                    $('#fechaconstitucion').hide();
                    $('#juridico').hide();
                    $('#div_tipo_identificacion').hide();

                    $('#tab_item_tributario').show();

                } else if (value === '3') {

                    $('#sin_razon_social').hide();
                    $('#id_con_ruc').show();
                    $('#id_sin_ruc').hide();
                    $('#con_razon_social').show();
                    $('#juridico').show();
                    $('#fechaconstitucion').show();
                    $('#div_tipo_identificacion').hide();

                    // Ocultar los elementos relacionados con "natural"
                    $('#natural').hide();
                    $('#tributario_natural').hide();

                    $('#tab_item_tributario').show();

                } else {
                    // Ocultar el botón del tab y el contenido si está activo
                    $('#tab_item_tributario').hide();
                    $('#datos_tributarios').removeClass('show active');

                    // Volver a activar el tab "Datos Generales" si estaba en "Datos Tributarios"
                    if ($('.nav-link[href="#datos_tributarios"]').hasClass('active')) {
                        $('.nav-link[href="#datos_generales"]').addClass('active');
                        $('#datos_generales').addClass('show active');
                    }
                }
            });

            // Event listener for onInput of input identificacion
            $('#identificacion').on('input', function() {
                var identificacion = $(this).val();
                var validRuc = /^\d{13}$/.test(identificacion);
                if (!validRuc) {
                    $('#error_identificacion').text('La identificación debe tener 13 dígitos.');
                    $('#error_identificacion').show();
                } else {
                    $('#error_identificacion').hide();
                }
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

            let selectedItems = [];

            // ===============================
            // Actividades Económicas (Socios)
            // Modal único: crear/editar
            // ===============================
            console.log('select2 actividades (Socios) cargado...');

            const MAX_ACTIVIDADES_SOCIO = 5; // <-- cambia el límite aquí

            // Estado único para el modal Socio
            window.socioAE = {
                selected: [],
                total: 0,
                max: MAX_ACTIVIDADES_SOCIO
            };

            function syncHiddenSocio() {
                $('#hiddenSelectedItems').val((window.socioAE.selected || []).join(','));
                console.log('[syncHiddenSocio]', window.socioAE.selected);
            }

            function recalcSocio() {
                const arr = $('#selectedList .selected-item').map((i, el) => parseInt($(el).data('id'))).get();
                window.socioAE.selected = arr;
                window.socioAE.total = arr.length;
                syncHiddenSocio();
                console.log('[recalcSocio] total:', window.socioAE.total, 'arr:', arr);
                return arr.length;
            }

            // Crea badges a partir de las opciones actualmente seleccionadas en el <select>
            function renderBadgesFromSelectSocio() {
                const $sel = $('#actividad_economica');
                const $list = $('#selectedList');

                // Evita duplicados: crea badge solo si no existe
                $sel.find('option:selected').each(function() {
                    const id = parseInt(this.value);
                    const text = $(this).text();
                    if ($list.find(`.selected-item[data-id="${id}"]`).length === 0) {
                        $list.append(`
                                        <span class="badge bg-info me-2 selected-item" data-id="${id}">
                                            ${text} <span class="remove-item" style="cursor:pointer;">&times;</span>
                                        </span>
                                    `);
                        console.log('[renderBadge]', {
                            id,
                            text
                        });
                    }
                });

                recalcSocio();
            }

            // Limpia TODO al cerrar modal o cuando se necesite resetear
            function resetSocioAE() {
                window.socioAE.selected = [];
                window.socioAE.total = 0;

                // Limpia UI
                $('#selectedList').empty();
                $('#actividad_economica option').prop('disabled', false).prop('selected', false);
                $('#actividad_economica').val(null).trigger('change');
                $('#hiddenSelectedItems').val('');

                console.log('[resetSocioAE] OK');
            }

            // Enlaza handlers (con namespace para evitar duplicados)
            function bindSocioAE() {
                const $sel = $('#actividad_economica');
                const $list = $('#selectedList');

                // Desenlaza cualquier handler previo
                $sel.off('.sociosAE');
                $list.off('.sociosAE');

                // Al seleccionar en Select2
                $sel.on('select2:select.sociosAE', function(e) {
                    const id = parseInt(e.params.data.id);
                    const text = e.params.data.text;

                    // Recalcular antes de validar límite (defensivo)
                    recalcSocio();

                    console.log('[select2:select][Socios]', {
                        id,
                        text,
                        total: window.socioAE.total,
                        max: window.socioAE.max
                    });

                    if (window.socioAE.total >= window.socioAE.max) {
                        console.warn('[LIMITE alcanzado Socios]', {
                            total: window.socioAE.total,
                            max: window.socioAE.max
                        });

                        Swal.fire({
                            icon: 'warning',
                            title: 'Límite alcanzado',
                            text: `Solo puedes seleccionar hasta ${window.socioAE.max} actividades económicas.`,
                            backdrop: true,
                            allowOutsideClick: false,
                            allowEscapeKey: true
                        });

                        // Revertir selección visual
                        const currentValues = ($(this).val() || []).filter(v => parseInt(v) !== id);
                        $(this).val(currentValues).trigger('change');
                        return;
                    }

                    // Crear badge si no existe
                    if ($list.find(`.selected-item[data-id="${id}"]`).length === 0) {
                        $list.append(`
                                        <span class="badge bg-info me-2 selected-item" data-id="${id}">
                                            ${text} <span class="remove-item" style="cursor:pointer;">&times;</span>
                                        </span>
                                    `);
                        console.log('[ADD badge Socios]', {
                            id,
                            text
                        });
                    } else {
                        console.log('[SKIP dup badge Socios]', {
                            id
                        });
                    }

                    // Modo búsqueda continua
                    $sel.val(null).trigger('change');

                    recalcSocio();
                });

                // Click en la X del badge
                $list.on('click.sociosAE', '.remove-item', function() {
                    const $badge = $(this).closest('.selected-item');
                    const id = parseInt($badge.data('id'));
                    $badge.remove();

                    // Rehabilitar en el select
                    const $opt = $sel.find(`option[value="${id}"]`);
                    $opt.prop('disabled', false).prop('selected', false);

                    console.log('[REMOVE badge Socios]', {
                        id
                    });
                    recalcSocio();
                });

                // Si deseleccionan desde el select2
                $sel.on('select2:unselect.sociosAE', function(e) {
                    const unselectedId = parseInt(e.params.data.id);
                    $list.find(`.selected-item[data-id="${unselectedId}"]`).remove();
                    console.log('[select2:unselect][Socios]', {
                        unselectedId
                    });
                    recalcSocio();
                });
            }

            // -----------------------
            // Hooks del modal único
            // -----------------------
            $('#ModalSocio')
                .on('shown.bs.modal', function() {
                    if (typeof initConfecamSelect === 'function') {
                        initConfecamSelect('actividad_economica',
                            'Seleccione actividades…'); // closeOnSelect activo por defecto
                    }
                    // Detecta "modo edición" por visibilidad del botón Actualizar (opcional)
                    const editMode = $('#btn_update_socio').is(':visible');
                    console.log('[ModalSocio shown] editMode =', editMode);

                    bindSocioAE();

                    // Si el backend ya marcó options seleccionadas (edición),
                    // dibujamos badges desde el select
                    $('#selectedList').empty();
                    renderBadgesFromSelectSocio(); // recalcula al final
                })
                .on('hidden.bs.modal', function() {
                    resetSocioAE();
                });

            // (Opcional) refresca la UI del bridge por si cambiaste <option> o selección
            $('#actividad_economica').trigger('ms:rebuild').val([]).trigger('change');

            // Si tu botón .cerrar-modal no cierra solo, fuerza el hide:
            $('.cerrar-modal').off('click.sociosAE').on('click.sociosAE', function() {
                $('#ModalSocio').modal('hide');
            });

            /*----------------------------------------------------------
                      PROCESO COMPLETO PARA EL REGISTRO DE UN NUEVO SOCIO
                     (VERIFICA ANTES SI EL REGISTRO YA EXISTE EN OTRA CAMARA)
                 -----------------------------------------------------------*/

            /* ========== Helpers reutilizables ========== */
            function showLoader(targetId) {
                Swal.fire({
                    target: targetId ? document.getElementById(targetId) : undefined,
                    title: 'Procesando...',
                    html: 'Por favor espere',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
            }

            function hideLoader() {
                Swal.close();
            }

            function postRegistrarSocio(fd) {
                return $.ajax({
                    url: "{{ route('admin.registrar_socio') }}",
                    type: "POST",
                    data: fd,
                    dataType: 'json',
                    cache: false,
                    processData: false,
                    contentType: false
                });
            }

            /* ========== Click Registrar ========== */
            $("#btn_register_socio").off('click.sociosCreate').on('click.sociosCreate', function() {
                if (!validarRegistro()) return;

                const idCamara = String($('#camara').val() ?? '').trim();
                if (!idCamara) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Selecciona una Cámara',
                        text: 'Debes seleccionar la cámara para registrar o vincular el socio.',
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }

                // Detectar identificación según personería
                const tipo_personeria = String($('#tipo_personeria').val() ?? '');
                const identificacion = (tipo_personeria === '1') ?
                    String($('#identificacion_sin_ruc').val() ?? '').trim() :
                    String($('#identificacion').val() ?? '').trim();

                if (!identificacion) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Falta identificación',
                        text: 'Ingresa la identificación del socio.',
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }

                // === Precheck (existe / cámara actual / otras cámaras) ===
                $.ajax({
                        url: "{{ route('admin.socios.precheck') }}",
                        type: "GET",
                        data: {
                            identificacion: identificacion,
                            id_camara: idCamara
                        },
                        dataType: 'json'
                    })
                    .done(function(res) {
                        if (!res.exists) {
                            enviarCreacion();
                            return;
                        }

                        // a) Ya activo en esta cámara
                        if (res.ya_en_camara === true) {
                            Swal.fire({
                                icon: 'info',
                                title: 'Ya afiliado',
                                text: 'El socio ya se encuentra afiliado y activo en esta cámara.',
                                confirmButtonText: 'Aceptar'
                            });
                            return;
                        }

                        // b) Existe pero INACTIVO en esta cámara -> reactivar directamente por "vincular_existente"
                        if (res.inactiva_en_camara === true) {
                            Swal.fire({
                                icon: 'question',
                                title: 'Socio inactivo',
                                text: 'El socio existe pero está inactivo en esta cámara. ¿Desea reactivarlo?',
                                showCancelButton: true,
                                confirmButtonText: 'Aceptar',
                                cancelButtonText: 'Cancelar',
                                reverseButtons: true
                            }).then(function(r) {
                                if (!r.isConfirmed) return;

                                const fd = new FormData();
                                fd.append('_token', '{{ csrf_token() }}');
                                fd.append('id_camara', idCamara);
                                fd.append('vincular_existente', '1');
                                fd.append('socio_id', res.socio_id);
                                fd.append('fecha_ingreso', $('#fecha_ingreso').val()); // d/m/Y

                                Swal.fire({
                                    title: 'Procesando...',
                                    allowOutsideClick: false,
                                    didOpen: () => Swal.showLoading()
                                });

                                $.ajax({
                                        url: "{{ route('admin.registrar_socio') }}",
                                        type: "POST",
                                        data: fd,
                                        dataType: 'json',
                                        cache: false,
                                        processData: false,
                                        contentType: false,
                                    })
                                    .done(async function(resp) {
                                        await Swal.fire({
                                            icon: 'success',
                                            title: 'Éxito',
                                            text: resp.message ||
                                                'Socio reactivado.',
                                            confirmButtonText: 'Aceptar'
                                        });
                                        $('#ModalSocio').modal('hide');
                                        table.ajax.reload(null, false);
                                    })
                                    .fail(function(err) {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Error',
                                            text: err.responseJSON?.message ||
                                                'No se pudo reactivar el socio.'
                                        });
                                        console.error(err);
                                    });
                            });
                            return;
                        }

                        // c) Existe en otras cámaras (no en la actual) -> tu confirmación de "usar datos"
                        const camTxt = (res.camaras_activas_texto || res.camaras_inactivas_texto ||
                            'otra cámara');
                        Swal.fire({
                            icon: 'question',
                            title: 'Socio ya existe',
                            html: `El socio se encuentra afiliado en: <b>${camTxt}</b>.<br><br>¿Desea usar los datos para esta cámara?`,
                            showCancelButton: true,
                            confirmButtonText: 'Aceptar',
                            cancelButtonText: 'Cancelar',
                            reverseButtons: true,
                        }).then(function(result) {
                            if (!result.isConfirmed) return;

                            const fd = new FormData();
                            fd.append('_token', '{{ csrf_token() }}');
                            fd.append('id_camara', idCamara);
                            fd.append('vincular_existente', '1');
                            fd.append('socio_id', res.socio_id);
                            fd.append('fecha_ingreso', $('#fecha_ingreso').val());

                            Swal.fire({
                                title: 'Procesando...',
                                allowOutsideClick: false,
                                didOpen: () => Swal.showLoading()
                            });

                            $.ajax({
                                    url: "{{ route('admin.registrar_socio') }}",
                                    type: "POST",
                                    data: fd,
                                    dataType: 'json',
                                    cache: false,
                                    processData: false,
                                    contentType: false,
                                })
                                .done(async function(resp) {
                                    await Swal.fire({
                                        icon: 'success',
                                        title: 'Éxito',
                                        text: resp.message ||
                                            'Socio vinculado correctamente.',
                                        confirmButtonText: 'Aceptar'
                                    });
                                    $('#ModalSocio').modal('hide');
                                    table.ajax.reload(null, false);
                                })
                                .fail(function(err) {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: err.responseJSON?.message ||
                                            'No se pudo vincular el socio.'
                                    });
                                    console.error(err);
                                });
                        });
                    })
                    .fail(function(error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: error.responseJSON?.message ||
                                'No se pudo validar la identificación.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    });


                /* ======= Envío de creación (normal) ======= */
                function enviarCreacion() {
                    const formData = new FormData();
                    const commonFields = [
                        'fecha_ingreso', 'tipo_identificacion', 'tipo_personeria', 'identificacion',
                        'identificacion_sin_ruc', 'fotoFile', 'razon_social', 'estado_sri',
                        'tipo_regimen',
                        'razon_social_nombre', 'fecha_registro_sri', 'fecha_actualizacion_ruc',
                        'fecha_constitucion', 'agente_retencion', 'contribuyente_especial', 'pais',
                        'provincia', 'canton', 'parroquia', 'calle', 'manzana', 'numero',
                        'interseccion', 'referencia', 'hiddenSelectedItems'
                    ];
                    const requiredFieldsJuridico = commonFields.concat([
                        'cedula_representante', 'nombre_representante', 'apellido_representante',
                        'telefono_representante', 'correo_representante',
                        'fecha_registro_mercantil', 'vencimiento_nombramiento'
                    ]);
                    const requiredFieldsNaturalRuc = commonFields.concat([
                        'correo', 'telefono', 'fecha_nacimiento'
                    ]);

                    const req = ($('#tipo_personeria').val() == 3) ? requiredFieldsJuridico :
                        requiredFieldsNaturalRuc;
                    req.forEach(f => formData.append(f, $(`#${f}`).val()));

                    if ($('#fotoFile')[0]?.files?.length > 0) {
                        formData.append('foto', $('#fotoFile')[0].files[0]);
                    }
                    formData.append('_token', '{{ csrf_token() }}');
                    formData.append('id_camara', idCamara);

                    showLoader('ModalSocio');
                    postRegistrarSocio(formData)
                        .done(async function(response) {
                            hideLoader();
                            await Swal.fire({
                                target: document.getElementById('ModalSocio'),
                                icon: 'success',
                                title: 'Éxito',
                                text: response.message,
                                confirmButtonText: 'Aceptar',
                                allowOutsideClick: false
                            });
                            $('#ModalSocio').modal('hide');
                            table.ajax.reload(null, false);
                        })
                        .fail(async function(error) {
                            hideLoader();
                            const j = error.responseJSON || {};

                            // A) Inactivo en esta cámara -> confirmar reactivación y reintentar
                            if (error.status === 409 && j.code === 'INACTIVE_IN_CAMARA') {
                                const r = await Swal.fire({
                                    target: document.getElementById('ModalSocio'),
                                    icon: 'question',
                                    title: 'Socio inactivo en esta cámara',
                                    text: j.message ||
                                        'El socio existe pero está inactivo en esta cámara. ¿Desea reactivarlo?',
                                    showCancelButton: true,
                                    confirmButtonText: 'Reactivar',
                                    cancelButtonText: 'Cancelar',
                                    allowOutsideClick: false
                                });
                                if (!r.isConfirmed) return;

                                formData.set('confirm_reactivate', '1');
                                if (j.socio_id) formData.set('socio_id', String(j.socio_id));

                                showLoader('ModalSocio');
                                postRegistrarSocio(formData)
                                    .done(async function(resp2) {
                                        hideLoader();
                                        await Swal.fire({
                                            target: document.getElementById(
                                                'ModalSocio'),
                                            icon: 'success',
                                            title: 'Éxito',
                                            text: resp2.message ||
                                                'Socio reactivado.',
                                            confirmButtonText: 'Aceptar',
                                            allowOutsideClick: false
                                        });
                                        $('#ModalSocio').modal('hide');
                                        table.ajax.reload(null, false);
                                    })
                                    .fail(function(err2) {
                                        hideLoader();
                                        Swal.fire({
                                            target: document.getElementById(
                                                'ModalSocio'),
                                            icon: 'error',
                                            title: 'Error',
                                            text: err2.responseJSON?.message ||
                                                'No se pudo reactivar el socio.',
                                            confirmButtonText: 'Aceptar',
                                            allowOutsideClick: false
                                        });
                                    });
                                return;
                            }

                            // B) Existe global pero no en esta cámara (por si no pasó por precheck)
                            if (error.status === 409 && j.code === 'EXISTS_GLOBAL') {
                                const r = await Swal.fire({
                                    target: document.getElementById('ModalSocio'),
                                    icon: 'question',
                                    title: 'Socio ya existe',
                                    text: j.message ||
                                        'El socio existe en el sistema. ¿Desea usar sus datos para esta cámara?',
                                    showCancelButton: true,
                                    confirmButtonText: 'Usar datos',
                                    cancelButtonText: 'Cancelar',
                                    allowOutsideClick: false
                                });
                                if (!r.isConfirmed) return;

                                const fd = new FormData();
                                fd.append('_token', '{{ csrf_token() }}');
                                fd.append('id_camara', idCamara);
                                fd.append('vincular_existente', '1');
                                fd.append('socio_id', String(j.socio_id));
                                fd.append('fecha_ingreso', $('#fecha_ingreso').val()); // d/m/Y

                                showLoader('ModalSocio');
                                postRegistrarSocio(fd)
                                    .done(async function(resp2) {
                                        hideLoader();
                                        await Swal.fire({
                                            target: document.getElementById(
                                                'ModalSocio'),
                                            icon: 'success',
                                            title: 'Éxito',
                                            text: resp2.message ||
                                                'Socio vinculado correctamente.',
                                            confirmButtonText: 'Aceptar',
                                            allowOutsideClick: false
                                        });
                                        $('#ModalSocio').modal('hide');
                                        table.ajax.reload(null, false);
                                    })
                                    .fail(function(err2) {
                                        hideLoader();
                                        Swal.fire({
                                            target: document.getElementById(
                                                'ModalSocio'),
                                            icon: 'error',
                                            title: 'Error',
                                            text: err2.responseJSON?.message ||
                                                'No se pudo vincular el socio.',
                                            confirmButtonText: 'Aceptar',
                                            allowOutsideClick: false
                                        });
                                    });
                                return;
                            }

                            // C) Error genérico
                            Swal.fire({
                                target: document.getElementById('ModalSocio'),
                                icon: 'error',
                                title: 'Error',
                                text: j.message || "Error al registrar el socio.",
                                confirmButtonText: 'Aceptar',
                                allowOutsideClick: false
                            });
                            console.error("Error al registrar el socio: ", error);
                        });
                }
            });
            /*----------------------------------------------------
             FLUJO DE EDICION DE SOCIOS (INCLUYE LLENADO DEL MODAL)
            ----------------------------------------------------*/

            $(document).on('click', '.edit-modal', async function() {
                let button = $(this);
                socioSelected = button.data('id');
                limpiarFormulario();
                $('#ModalSocioLabel').html('<b>Actualizar Socio</b>');
                $('#estado_sri').prop('readonly', false);
                $('#btn-more-info').show();

                $('.nav-tabs a[href="#datos_generales"]').tab('show');

                let data = socios.find(socio => socio.id == socioSelected);

                // Logo (preview + no-cache)
                if (data.logo) {
                    var logoFullPath = "{{ asset('storage') }}/" + data.logo;
                    $('#image-link').attr('href', logoFullPath).show();
                    $('#image-preview').attr('src', logoFullPath).show();
                    const imageElement = document.getElementById('image-preview');
                    const currentSrc = imageElement.src;
                    imageElement.src = currentSrc.split('?')[0] + '?noCache=' + new Date().getTime();
                } else {
                    $('#image-link').hide();
                    $('#image-preview').hide();
                }

                // Campos generales
                $('#ModalSocio').find('#fecha_ingreso').val(data.fecha_ingreso);
                $('#ModalSocio').find('#tipo_personeria').val(data.id_tipo_personeria).trigger(
                    'change');
                $('#ModalSocio').find('#identificacion').val(data.identificacion);
                $('#ModalSocio').find('#identificacion_sin_ruc').val(data.identificacion);
                $('#ModalSocio').find('#tipo_identificacion').val(data.id_tipo_identificacion);
                $('#ModalSocio').find('#razon_social').val(data.razon_social);
                $('#ModalSocio').find('#razon_social_nombre').val(data.razon_social);

                if (data.id_tipo_personeria == 2) {
                    $('#ModalSocio').find('#telefono').val(data.telefono);
                    $('#ModalSocio').find('#correo').val(data.correo);
                    $('#ModalSocio').find('#fecha_nacimiento').val(data.fecha_nacimiento).trigger(
                        'change');
                } else if (data.id_tipo_personeria == 3) {
                    $('#ModalSocio').find('#cedula_representante').val(data.cedula_representante_legal);
                    $('#ModalSocio').find('#nombre_representante').val(data
                        .nombres_representante_legal);
                    $('#ModalSocio').find('#apellido_representante').val(data
                        .apellidos_representante_legal);
                    $('#ModalSocio').find('#telefono_representante').val(data
                        .telefono_representante_legal);
                    $('#ModalSocio').find('#correo_representante').val(data.correo_representante_legal);
                    $('#ModalSocio').find('#fecha_registro_mercantil').val(data
                        .fecha_registro_mercantil);
                    $('#ModalSocio').find('#vencimiento_nombramiento').val(data
                        .fecha_vencimiento_nombramiento).trigger('change');
                }

                $('#ModalSocio').find('#estado_sri').val(data.estado_sri);
                $('#ModalSocio').find('#fecha_registro_sri').val(data.fecha_registro_sri).trigger(
                    'change');
                $('#ModalSocio').find('#fecha_actualizacion_ruc').val(data.fecha_actualizacion_ruc);

                $('#ModalSocio').find('#tipo_regimen').val(data.tipo_regimen);
                $('#ModalSocio').find('#agente_retencion').val(data.agente_retencion);
                $('#ModalSocio').find('#contribuyente_especial').val(data.contribuyente_especial);

                // País/Provincia/Cantón/Parroquia
                $('#ModalSocio').find('#pais').val(data.id_pais ?? -1).trigger('change');
                if (data.id_tipo_personeria == 3) {
                    $('#ModalSocio').find('#fecha_constitucion').val(data.fecha_constitucion).trigger(
                        'change');
                }

                // Cargar ubicaciones en cascada
                await cargarProvincias(data.id_pais ?? -1);
                $('#provincia').val(data.id_provincia ?? -1).trigger('change');
                await cargarCantones(data.id_pais, data.id_provincia);
                $('#canton').val(data.id_canton ?? -1).trigger('change');
                await cargarParroquias(data.id_pais, data.id_provincia, data.id_canton);
                $('#parroquia').val(data.id_parroquia ?? -1);

                // Dirección
                $('#ModalSocio').find('#calle').val(data.calle);
                $('#ModalSocio').find('#manzana').val(data.manzana);
                $('#ModalSocio').find('#numero').val(data.numero);
                $('#ModalSocio').find('#interseccion').val(data.interseccion);
                $('#ModalSocio').find('#referencia').val(data.referencia);

                // Totales de establecimientos
                $('#abiertos-count').text(data.establecimientos?.estado_1 || 0);
                $('#cerrados-count').text(data.establecimientos?.estado_2 || 0);

                // === Actividades económicas (aplicar selección existente) ===
                (function aplicarActividadesDesdeFila() {
                    let acts = [];
                    try {
                        // puede venir como string JSON o como array
                        if (typeof data.actividades_economicas === 'string' && data
                            .actividades_economicas.length) {
                            acts = JSON.parse(data.actividades_economicas);
                        } else if (Array.isArray(data.actividades_economicas)) {
                            acts = data.actividades_economicas;
                        }
                    } catch (e) {
                        acts = [];
                    }

                    // Si tienes un helper global ya hecho, úsalo:
                    if (typeof window.aplicarActividadesEconomicas === 'function') {
                        window.aplicarActividadesEconomicas(acts);
                    } else if ($('#actividadesEconomicas').length) {
                        // fallback: multiselect con id #actividadesEconomicas
                        $('#actividadesEconomicas').val(acts).trigger('change');
                    }
                    // mantener sincronizado el hidden
                    $('#hiddenSelectedItems').val(Array.isArray(acts) ? acts.join(',') : '');
                })();

                // Botones del modal
                $('#ModalSocio').find('#btn_register_socio').hide();
                $('#ModalSocio').find('#btn_update_socio').show();
                $('#btn_register_socio').hide();
                $('#btn_update_socio').show();


                // === ACTIVIDADES ECONÓMICAS: hidratar selección para edición ===
                (function hydrateAEFromRow() {
                    // Puede venir en data.datos_tributarios.actividades_economicas (JSON string) o en data.actividades_economicas
                    let raw = (data.datos_tributarios && data.datos_tributarios
                            .actividades_economicas) ?
                        data.datos_tributarios.actividades_economicas :
                        (data.actividades_economicas || '[]');

                    let ids = [];
                    try {
                        ids = Array.isArray(raw) ? raw : JSON.parse(raw || '[]');
                    } catch (e) {
                        ids = [];
                    }

                    const $sel = $('#actividad_economica');

                    // Limpia selección previa y marca las opciones existentes
                    $sel.val(null).trigger('change');
                    ids.forEach(id => {
                        $sel.find(`option[value="${id}"]`).prop('selected', true);
                    });

                    // IMPORTANTE: el bind y el render de badges ya los haces en el hook 'shown.bs.modal'
                    // (#ModalSocio.on('shown.bs.modal', ...) -> bindSocioAE() + renderBadgesFromSelectSocio())
                    // Así que aquí solo aseguramos que las options queden 'selected' antes de abrir el modal.
                })();


                $('#ModalSocio').modal('show');
            });


            $('#btn_update_socio').off('click.socioUpdate').on('click.socioUpdate', function(e) {
                e.preventDefault();

                // 1) Validación
                const tipo = String($('#tipo_personeria').val() ?? '');
                let ok = true;
                if (typeof validarRegistro === 'function') {
                    try {
                        ok = !!validarRegistro();
                    } catch (err) {
                        ok = false;
                    }
                }
                if (!ok) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Campos obligatorios incompletos',
                        text: (tipo === '3') ?
                            'Completa representante legal, fechas mercantiles y datos de contacto.' :
                            (tipo === '2' ? 'Completa correo, teléfono y fecha de nacimiento.' :
                                'Revisa los campos requeridos.'),
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    return;
                }

                // 2) Sincroniza actividades económicas al hidden
                (function syncHiddenBeforeSubmit() {
                    const badges = $('#selectedList .selected-item');
                    let ids = badges.map((i, el) => {
                        const raw = (el && el.dataset && el.dataset.id) ? el.dataset.id : ($(el)
                            .attr('data-id') ?? $(el).data('id'));
                        const n = parseInt(raw, 10);
                        return Number.isFinite(n) ? n : null;
                    }).get().filter(n => n !== null);
                    if (!ids.length && $('#actividad_economica').length) {
                        ids = ($('#actividad_economica').val() || []).map(v => parseInt(v, 10)).filter(
                            Number.isFinite);
                    }
                    $('#hiddenSelectedItems').val(ids.join(','));
                })();

                // 3) Arma FormData (todo en scope local — NO global)
                const formData = new FormData();

                const commonFields = [
                    'fecha_ingreso', 'tipo_personeria',
                    // Identificación/razón social (se filtran abajo):
                    'identificacion', 'identificacion_sin_ruc', 'razon_social', 'razon_social_nombre',
                    // Comunes
                    'fotoFile', 'estado_sri', 'tipo_regimen',
                    'fecha_registro_sri', 'fecha_actualizacion_ruc', 'fecha_constitucion',
                    'agente_retencion', 'contribuyente_especial',
                    'pais', 'provincia', 'canton', 'parroquia', 'calle', 'manzana', 'numero',
                    'interseccion', 'referencia', 'hiddenSelectedItems'
                ];

                const requiredFieldsJuridico = commonFields.concat([
                    'cedula_representante', 'nombre_representante', 'apellido_representante',
                    'telefono_representante', 'correo_representante', 'fecha_registro_mercantil',
                    'vencimiento_nombramiento'
                ]);

                const requiredFieldsNaturalRuc = commonFields.concat([
                    'correo', 'telefono', 'fecha_nacimiento'
                ]);

                const requiredFieldsNaturalSinRuc = commonFields.concat([
                    'tipo_identificacion', 'identificacion_sin_ruc', 'razon_social_nombre'
                ]);

                let requiredFields = [];
                if (tipo === '1') {
                    requiredFields = requiredFieldsNaturalSinRuc;
                } else if (tipo === '3') {
                    requiredFields = requiredFieldsJuridico.concat(['identificacion', 'razon_social']);
                } else {
                    // tipo === '2'
                    requiredFields = requiredFieldsNaturalRuc.concat(['identificacion', 'razon_social']);
                }

                requiredFields.forEach(field => {
                    // Filtros por tipo (evita mandar campos que no aplican)
                    if (tipo !== '1' && field === 'tipo_identificacion') return;
                    if (tipo === '1' && field === 'identificacion') return;
                    if (tipo !== '1' && field === 'identificacion_sin_ruc') return;
                    if (tipo === '1' && field === 'razon_social') return;
                    if (tipo !== '1' && field === 'razon_social_nombre') return;

                    const $el = $('#' + field);
                    if (!$el.length) return;
                    const value = $el.val();
                    if (value !== undefined && value !== null && String(value).trim() !== '') {
                        formData.append(field, value);
                    }
                });

                if ($('#fotoFile')[0] && $('#fotoFile')[0].files.length > 0) {
                    formData.append('foto', $('#fotoFile')[0].files[0]);
                }

                formData.append('_token', '{{ csrf_token() }}');
                formData.append('socio_id', socioSelected);

                const loadingSwal = Swal.fire({
                    target: document.getElementById('ModalSocio'),
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: "{{ route('admin.actualizar_socio') }}",
                        type: "POST",
                        data: formData,
                        processData: false,
                        contentType: false,
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    })
                    .done(async (res) => {
                        loadingSwal.close();
                        await Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'success',
                            title: 'Éxito',
                            text: res.message,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        table.ajax.reload(null, false);
                        const img = document.getElementById('image-preview');
                        if (img && img.src) img.src = img.src.split('?')[0] + '?noCache=' + Date
                            .now();
                        $('#ModalSocio').modal('hide');
                    })
                    .fail((xhr) => {
                        loadingSwal.close();
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message || 'Error al actualizar el socio.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        console.error('update error:', xhr);
                    });
            });


            /*----------------------------------------------------
              FLUJO DE ELIMINACION DE SOCIOS (SOFT DELETE)
             ----------------------------------------------------*/


            // Eliminar socio (solo en la cámara seleccionada)
            $(document).on('click', '.delete-socio', async function() {
                const $btn = $(this);
                const socioId = $btn.data('id');
                const idCamara = $('#camara').val(); // <-- el <select> de cámaras del listado

                if (!idCamara) {
                    await Swal.fire({
                        icon: 'info',
                        title: 'Seleccione una cámara',
                        text: 'Para eliminar por cámara, primero elija una.',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }

                const {
                    value: motivoRaw,
                    isConfirmed
                } = await Swal.fire({
                    title: '¿Está seguro de eliminar el socio en esta cámara?',
                    text: 'Indíquenos el motivo de la eliminación',
                    input: 'textarea',
                    inputAttributes: {
                        maxlength: '140',
                        inputAutoTrim: true,
                        inputAutoFocus: true,
                        style: 'text-transform: uppercase;'
                    },
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false
                });

                if (!isConfirmed) return;

                const motivo = (motivoRaw || '').trim();
                if (motivo.length < 3) {
                    await Swal.fire({
                        icon: 'info',
                        title: 'Motivo requerido',
                        text: 'El motivo debe tener al menos 3 caracteres.',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar'
                    });
                    return;
                }

                $btn.prop('disabled', true);

                let loadingSwal = Swal.fire({
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: "{{ route('admin.eliminar_socio') }}",
                        type: "POST",
                        data: {
                            socio_id: socioId,
                            motivo: motivo.toUpperCase(),
                            id_camara: idCamara,
                            _token: '{{ csrf_token() }}'
                        }
                    })
                    .done(async function(response) {
                        loadingSwal.close();
                        await Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: response.message ||
                                'Socio eliminado de la cámara correctamente.',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar'
                        });
                        // Recarga con timestamp para evitar cache
                        window.location.href = window.location.href.split('?')[0] +
                            '?noCache=' + new Date().getTime();

                    })
                    .fail(function(error) {
                        loadingSwal.close();
                        const msg = error?.responseJSON?.message ||
                            "Error al eliminar el socio de la cámara.";
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg,
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar'
                        });
                        console.error('Error al eliminar:', error);
                    })
                    .always(function() {
                        $btn.prop('disabled', false);
                    });
            });


            $('#btn-more-info').on('click', function() {
                let socio = socios.find(socio => socio.id == socioSelected);
                let socioLogInsert = socio.logs.insert ?? [];
                let socioLogUpdate = socio.logs.update ?? [];

                if (Array.isArray(socioLogInsert) && socioLogInsert.length > 0) {
                    socioLogInsert = socioLogInsert[0];
                } else {
                    Swal.fire({
                        target: document.getElementById('ModalSocio'),
                        icon: 'info',
                        title: 'Información adicional',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                        text: 'No hay información adicional para mostrar.',
                    });
                }
                let lastItem = null;
                if (Array.isArray(socioLogUpdate) && socioLogUpdate.length > 0) {
                    lastItem = socioLogUpdate[socioLogUpdate.length - 1];
                } else {
                    lastItem = {
                        created_at: 'No hay modificaciones',
                        user: {
                            name: 'N/A'
                        }
                    };
                }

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
                const formattedCreatedAt = formatDate(socioLogInsert.created_at);
                const formattedUpdatedAt = formatDate(lastItem?.created_at);

                // Mostrar el modal con SweetAlert2
                const swalInfo = Swal.fire({
                    target: document.getElementById('ModalSocio'),
                    title: 'Información adicional',
                    html: `
                    <div class="container">
                        <div class="row">
                            <div class="col-12">
                                <h5><strong>Creación</strong></h5>
                                <p><strong>Usuario:</strong> ${socioLogInsert.user.name}</p>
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

            /**
             * Functions
             */
            function limpiarFormulario() {
                selectedItems = [];
                $('#selectedList').empty();
                $('#ModalSocio').find('input, select, textarea').val('');
                $('#ModalSocio').find(
                        '#tipo_personeria, #tipo_regimen, #agente_retencion, #contribuyente_especial, #pais, #provincia, #canton, #parroquia'
                    )
                    .val(-1);
                $('a[href="#datos_generales"]').tab('show');
            }

            function validarRegistro() { //jbuestan  Para validacion de Registro
                if ($('#fecha_ingreso').val() == "") {
                    Swal.fire({
                        target: document.getElementById('ModalSocio'),
                        icon: 'error',
                        title: 'Error',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                        text: 'Por favor, ingrese la fecha de ingreso.',
                    });
                    $('.nav-tabs a[href="#datos_generales"]').tab('show');
                    return false;
                }
                if ($('#tipo_personeria').val() == -1) {
                    Swal.fire({
                        target: document.getElementById('ModalSocio'),
                        icon: 'error',
                        title: 'Error',
                        showConfirmButton: true,
                        allowOutsideClick: false,
                        confirmButtonText: 'Aceptar',
                        text: 'Por favor, seleccione el tipo de personería.',
                    });
                    $('.nav-tabs a[href="#datos_generales"]').tab('show');
                    $('#tipo_personeria').focus();
                    return false;
                }

                if ($('#tipo_personeria').val() == 1) {
                    if ($('#identificacion_sin_ruc').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la identificación.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#identificacion_sin_ruc').focus();
                        return false;
                    }

                    if ($('#razon_social_nombre').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese el nombre del Socio.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#razon_social').focus();
                        return false;
                    }

                    //alert('aqui'); 
                    //alert($('#tipo_identificacion').val());
                    //return;

                    if ($('#tipo_identificacion').val() == "-1") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Debe Seleccionar el tipo de identificación.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#tipo_identificacion').focus();
                        return false;
                    }


                }

                if ($('#tipo_personeria').val() == 2 || $('#tipo_personeria').val() == 3) {

                    if ($('#identificacion').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la identificación.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#identificacion').focus();
                        return false;
                    }

                    if ($('#razon_social').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la razón social.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#razon_social').focus();
                        return false;
                    }

                    if (!/^\d{13}$/.test($('#identificacion').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'El RUC debe tener 13 dígitos.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#identificacion').focus();
                        return false;
                    }

                }




                if ($('#tipo_personeria').val() == 3) {
                    if ($('#nombre_representante').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese el nombre del representante legal.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#nombre_representante').focus();
                        return false;
                    }
                    if ($('#apellido_representante').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese el apellido del representante legal.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#apellido_representante').focus();
                        return false;
                    }
                    if ($('#fecha_registro_mercantil').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la fecha de registro mercantil.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        return false;
                    }
                    if ($('#vencimiento_nombramiento').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la fecha de vencimiento del nombramiento.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        return false;
                    }
                    if (!/^\d{10}$/.test($('#cedula_representante').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'La cédula del representante legal debe tener 10 dígitos.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#cedula_representante').focus();
                        return false;
                    }
                    if (!/^\+?\d{1,14}$/.test($('#telefono_representante').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'El teléfono del representante legal no tiene el formato adecuado.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#telefono_representante').focus();
                        return false;
                    }
                    if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test($('#correo_representante')
                            .val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'El correo del representante legal no tiene el formato adecuado.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#correo_representante').focus();
                        return false;
                    }
                    if (!esFechaValida($('#fecha_registro_mercantil').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#fecha_registro_mercantil').focus();
                        return false;
                    }
                    if (!esFechaValida($('#vencimiento_nombramiento').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#vencimiento_nombramiento').focus();
                        return false;
                    }
                } else if ($('#tipo_personeria').val() == 2) {
                    if (!/^\+?\d{1,14}$/.test($('#telefono').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'El teléfono no tiene el formato adecuado o se encuentra vacio.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#telefono').focus();
                        return false;
                    }
                    if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test($('#correo')
                            .val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'El correo no tiene el formato adecuado o se encuentra vacio.',
                        });
                        $('.nav-tabs a[href="#datos_generales"]').tab('show');
                        $('#correo').focus();
                        return false;
                    }
                    if ($('#fecha_nacimiento').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la fecha de nacimiento.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        return false;
                    }
                    if (!esFechaValida($('#fecha_nacimiento').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_nacimiento').focus();
                        return false;
                    }
                }

                if ($('#tipo_personeria').val() == 2 || $('#tipo_personeria').val() == 3) {

                    if ($('#estado_sri').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione el estado del SRI.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#estado_sri').focus();
                        return false;
                    }
                    if ($('#tipo_regimen').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione el tipo de régimen.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#tipo_regimen').focus();
                        return false;
                    }
                    if ($('#fecha_registro_sri').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la fecha de registro en el SRI.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_registro_sri').focus();
                        return false;
                    }
                    if (!esFechaValida($('#fecha_registro_sri').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_registro_sri').focus();
                        return false;
                    }
                    if ($('#fecha_actualizacion_ruc').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la fecha de actualización del RUC.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_actualizacion_ruc').focus();
                        return false;
                    }
                    if (!esFechaValida($('#fecha_actualizacion_ruc').val())) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#fecha_actualizacion_ruc').focus();
                        return false;
                    }
                    if ($('#tipo_personeria').val() == 3) {
                        if ($('#fecha_constitucion').val() == "") {
                            Swal.fire({
                                target: document.getElementById('ModalSocio'),
                                icon: 'error',
                                title: 'Error',
                                showConfirmButton: true,
                                allowOutsideClick: false,
                                confirmButtonText: 'Aceptar',
                                text: 'Por favor, ingrese la fecha de constitución.',
                            });
                            $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                            $('#fecha_constitucion').focus();
                            return false;
                        }
                        if (!esFechaValida($('#fecha_constitucion').val())) {
                            Swal.fire({
                                target: document.getElementById('ModalSocio'),
                                icon: 'error',
                                title: 'Error',
                                showConfirmButton: true,
                                allowOutsideClick: false,
                                confirmButtonText: 'Aceptar',
                                text: 'Por favor, ingrese una fecha válida en el formato dd/mm/yyyy.',
                            });
                            $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                            $('#fecha_constitucion').focus();
                            return false;
                        }
                    }

                    if ($('#agente_retencion').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione si es agente de retención.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#agente_retencion').focus();
                        return false;
                    }
                    if ($('#contribuyente_especial').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione si es contribuyente especial.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#contribuyente_especial').focus();
                        return false;
                    }
                    if ($('#pais').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione el país.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#pais').focus();
                        return false;
                    }
                    if ($('#provincia').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione la provincia.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#provincia').focus();
                        return false;
                    }
                    if ($('#canton').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione el cantón.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#canton').focus();
                        return false;
                    }
                    if ($('#parroquia').val() == -1) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, seleccione la parroquia.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#parroquia').focus();
                        return false;
                    }
                    if ($('#calle').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la calle.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#calle').focus();
                        return false;
                    }
                    if ($('#numero').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese el número.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#numero').focus();
                        return false;
                    }
                    if ($('#interseccion').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la intersección.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#interseccion').focus();
                        return false;
                    }
                    if ($('#referencia').val() == "") {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                            text: 'Por favor, ingrese la referencia.',
                        });
                        $('.nav-tabs a[href="#datos_tributarios"]').tab('show');
                        $('#referencia').focus();
                        return false;
                    }

                    if ($('#hiddenSelectedItems').val() == "") {
                        //alert('Debe seleccionar al menos una Actividad Económica');
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Debe seleccionar al menos una Actividad Económica',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        $('.nav-tabs a[href="#datos_tributarios_mod"]').tab('show');
                        $('#hiddenSelectedItems').focus();
                        return;
                    }

                }

                return true;
            }

            function setupDatePicker() {

                $('#fecha_ingreso').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                    todayHighlight: true,
                    language: 'es'
                });
                $('#fecha_registro_mercantil').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
                $('#vencimiento_nombramiento').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
                $('#fecha_registro_sri').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
                $('#fecha_actualizacion_ruc').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
                $('#fecha_constitucion').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
                $('#fecha_nacimiento').datepicker('destroy').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                });
            }

            function esFechaValida(fecha) {
                var regex = /^(0[1-9]|[12][0-9]|3[01])\/(0[1-9]|1[0-2])\/\d{4}$/;

                if (!regex.test(fecha)) {
                    return false;
                }

                var partes = fecha.split('/');
                var dia = parseInt(partes[0], 10);
                var mes = parseInt(partes[1], 10) - 1;
                var anio = parseInt(partes[2], 10);

                var fechaObj = new Date(anio, mes, dia);
                return (
                    fechaObj.getDate() === dia &&
                    fechaObj.getMonth() === mes &&
                    fechaObj.getFullYear() === anio
                );
            }

            function validarFechaOnBlur(idCampoFecha, error) {
                let fecha = $('#' + idCampoFecha);
                fecha.on('blur', function() {
                    let value = $(this).val();

                    if (value && !esFechaValida(value)) {
                        $('#' + error).show();
                    } else {
                        $('#' + error).hide();
                    }
                });
            }

            function validarCorreo(idCorreo, idError) {
                let correo = $("#" + idCorreo)
                let error = $("#" + idError)
                let regexCorreo = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
                correo.on('input', function() {
                    if (regexCorreo.test(correo.val())) {
                        error.hide();
                    } else {
                        error.show();
                    }
                });
            }

            function validarCedula(idCedula, idError) {
                let cedula = $('#' + idCedula);
                let error = $('#' + idError);
                let validCedula = /^\d{10}$/;
                cedula.on('input', function() {
                    if (!validCedula.test(cedula.val())) {
                        error.text('La cédula debe tener 10 dígitos.');
                        error.show();
                    } else {
                        error.hide();
                    }
                });
            }

            function validarTelefono(idTelefono, idError) {
                let telefono = $('#' + idTelefono);
                let error = $('#' + idError);
                let validTelefono = /^\+?\d{1,14}$/;
                telefono.on('input', function() {
                    if (!validTelefono.test(telefono.val())) {
                        error.text('El teléfono no tiene el formato adecuado.');
                        error.show();
                    } else {
                        error.hide();
                    }
                });
            }

            function onInputUppercase(idCampo) {
                let campo = $('#' + idCampo);
                campo.on('input', function() {
                    campo.val(campo.val().toUpperCase());
                });
            }

            $('#fecha_nacimiento').on('change', function() {
                let fechaNacimiento = $(this).val();
                let fechaRegistro = $('#fecha_registro_sri').val();

                function parseDate(str) {
                    let mdy = str.split('/');
                    return new Date(mdy[2], mdy[1] - 1, mdy[0]);
                }
                if (fechaRegistro && fechaNacimiento) {
                    let fechaInicio = parseDate(fechaRegistro);
                    let fechaFin = parseDate(fechaNacimiento);

                    if (fechaFin >= fechaInicio) {
                        Swal.fire({
                            target: document.getElementById('ModalSocio'),
                            icon: 'error',
                            title: 'Error',
                            text: 'La fecha de nacimiento no puede ser mayor o igual a la fecha de registro en el SRI.',
                            showConfirmButton: true,
                            allowOutsideClick: false,
                            confirmButtonText: 'Aceptar',
                        });
                        $(this).val('');
                        return;
                    }
                }
            });

            function aniosVencimiento(id_fecha_ingreso, id_fecha_vencimiento, id_resultado) {
                $('#' + id_fecha_ingreso + ', #' + id_fecha_vencimiento).on('change', function() {
                    let fechaIngreso = $('#' + id_fecha_ingreso).val()
                    let vencimiento = $('#' + id_fecha_vencimiento).val();

                    function parseDate(str) {
                        let mdy = str.split('/');
                        return new Date(parseInt(mdy[2], 10), parseInt(mdy[1], 10) - 1, parseInt(mdy[0],
                            10));
                    }
                    if (fechaIngreso && vencimiento) {
                        let fechaInicio = parseDate(fechaIngreso);
                        let fechaFin = parseDate(vencimiento);

                        if (fechaFin <= fechaInicio) {
                            Swal.fire({
                                target: document.getElementById('ModalSocio'),
                                icon: 'error',
                                title: 'Error',
                                text: 'La fecha de vencimiento del nombramiento no puede ser menor o igual a la fecha de ingreso.',
                                showConfirmButton: true,
                                allowOutsideClick: false,
                                confirmButtonText: 'Aceptar',
                            });
                            $('#' + id_fecha_vencimiento).val('');
                            return;
                        }
                    }
                    if (vencimiento) {
                        let today = new Date();
                        let fechaFin = parseDate(vencimiento);
                        let years = fechaFin.getFullYear() - today.getFullYear();
                        let months = fechaFin.getMonth() - today.getMonth();
                        let days = fechaFin.getDate() - today.getDate();

                        if (days < 0) {
                            months--;
                            const monthDays = new Date(fechaFin.getFullYear(), fechaFin.getMonth(), 0)
                                .getDate();
                            days += monthDays;
                        }
                        if (months < 0) {
                            years--;
                            months += 12;
                        }

                        if (fechaFin <= today) {
                            $('#' + id_resultado).val('0 años 0 meses. Vencido');
                            return;
                        }
                        $('#' + id_resultado).val(years + ' años ' + months + ' meses');
                    }
                });
            }

            function calcularDuracion(id_inicio, id_fin, alertText, id_resultado) {
                $('#' + id_inicio + ', #' + id_fin).on('change', function() {
                    let fechaIngreso = $('#' + id_inicio).val()
                    let vencimiento = $('#' + id_fin).val();

                    function parseDate(str) {
                        let mdy = str.split('/');
                        return new Date(mdy[2], mdy[1] - 1, mdy[0]);
                    }
                    if (fechaIngreso && vencimiento) {
                        let fechaInicio = parseDate(fechaIngreso);
                        let fechaFin = parseDate(vencimiento);

                        if (fechaFin >= fechaInicio) {
                            $('#' + id_fin).val('');
                            $('#' + alertText).show();
                            return;
                        } else {
                            $('#' + alertText).hide();
                        }


                    }

                    if (vencimiento) {
                        let today = new Date();
                        let fechaFin = parseDate(vencimiento);
                        let years = today.getFullYear() - fechaFin.getFullYear();
                        let months = today.getMonth() - fechaFin.getMonth();

                        if (months < 0) {
                            years--;
                            months += 12;
                        }

                        $('#' + id_resultado).val(years + ' años ' + months + ' meses');
                    }
                });
            }

            /**
             * Call to functions
             */
            setupDatePicker();
            validarFechaOnBlur('fecha_ingreso', 'error-fecha-ingreso');
            validarFechaOnBlur('fecha_registro_mercantil', 'error-fecha-registro-mercantil');
            validarFechaOnBlur('vencimiento_nombramiento', 'error-fecha-vencimiento-nombramiento');
            validarFechaOnBlur('fecha_registro_sri', 'error-fecha-registro-sri');
            validarFechaOnBlur('fecha_actualizacion_ruc', 'error-fecha-actualizacion-ruc');
            validarFechaOnBlur('fecha_constitucion', 'error-fecha-fecha-constitucion');
            validarFechaOnBlur('fecha_nacimiento', 'error-fecha-fecha-nacimiento');

            onInputUppercase('razon_social');
            onInputUppercase('razon_social_nombre');
            onInputUppercase('identificacion');
            onInputUppercase('correo');
            onInputUppercase('correo');
            onInputUppercase(
                'nombre_representante');
            onInputUppercase('apellido_representante');
            onInputUppercase(
                'correo_representante');
            onInputUppercase('calle');
            onInputUppercase('manzana');
            onInputUppercase(
                'numero');
            onInputUppercase('interseccion');
            onInputUppercase('referencia');


            validarCorreo('correo', 'error_correo');
            validarCorreo('correo_representante',
                'error_correo_representante');
            validarCorreo('correo', 'error_correo');

            validarCedula('cedula_representante', 'error_cedula_representante');
            validarTelefono('telefono',
                'error_telefono');
            validarTelefono('telefono', 'error_telefono');
            validarTelefono(
                'telefono_representante', 'error_telefono_representante');

            aniosVencimiento('fecha_ingreso', 'vencimiento_nombramiento',
                'anios_nombramiento');

            calcularDuracion('fecha_registro_sri', 'fecha_constitucion',
                'error-fecha-fecha-constitucion-mayor', 'anios_creacion'
            );

            calcularDuracion('fecha_registro_sri', 'fecha_nacimiento',
                'error-fecha-fecha-nacimiento-mayor', 'anios_edad'
            );

            /* ==========================================================
                UI Socios (personería 1/2) – disposición y toggles
            ========================================================== */

            // 1) Reubicar/renombrar sección: “Datos de Nacimiento” → “Datos Personales”
            //    y colocar Nombre/Razón Social/Contacto ANTES del bloque de fecha_nac.
            function ensureDatosPersonalesLayout() {
                try {
                    // Renombrar el título (busca el h5 previo al bloque de nacimiento)
                    const $titleRow = $('#fecha_nac_block').prevAll('.row').has('h5').first();
                    $titleRow.find('h5').text('Datos Personales');

                    // Mover bloques al inicio de la sección “Datos Personales”
                    // (quedarán antes de fecha_nac_block)
                    $('#sin_razon_social, #con_razon_social, #natural').each(function() {
                        const $el = $(this);
                        if ($el.length) $el.insertBefore('#fecha_nac_block');
                    });
                } catch (e) {
                    console.warn('[ensureDatosPersonalesLayout] no se pudo reordenar:', e);
                }
            }

            // 2) Función única para aplicar el UI según personería
            function applyPersoneriaUI(tipo) {
                // Oculta todo lo que no sea común
                $('#id_con_ruc').hide(); // Identificación RUC (13 dígitos)
                $('#id_sin_ruc').hide(); // Select Tipo Identificación
                $('#wrap_identificacion_sin_ruc').hide(); // Input Identificación sin RUC

                // Nombre/Razón Social y Contacto
                $('#sin_razon_social').hide(); // “Nombre” (naturales sin RUC)
                $('#con_razon_social').hide(); // “Razón social” (naturales con RUC)
                $('#natural').hide(); // Correo/Teléfono

                // Pestaña Tributaria
                $('#tab_item_tributario').hide();
                $('#datos_tributarios').removeClass('show active');

                // Aplicar por tipo
                if (tipo === '1') {
                    // Natural SIN RUC
                    $('#id_sin_ruc').show(); // Tipo de identificación
                    $('#wrap_identificacion_sin_ruc').show(); // Identificación (sin RUC)
                    $('#sin_razon_social').show(); // Nombre (Nombres y Apellidos)
                    $('#natural').show(); // Correo/Teléfono
                    // Mantener solo “Datos Generales” visible
                    $('.nav-link[href="#datos_generales"]').tab('show');
                } else if (tipo === '2') {
                    // Natural CON RUC
                    $('#id_con_ruc').show(); // Identificación (RUC)
                    $('#con_razon_social').show(); // Razón social
                    $('#natural').show(); // Correo/Teléfono
                    // Mostrar pestaña tributaria
                    $('#tab_item_tributario').show();
                } else {
                    // Sin selección válida
                    $('.nav-link[href="#datos_generales"]').tab('show');
                }
            }

            // 3) Estados iniciales al abrir “Agregar Nuevo Registro”
            function initNuevoSocioUI() {
                ensureDatosPersonalesLayout();

                // Al abrir modal nuevo, no mostrar identificaciones hasta escoger personería
                $('#id_con_ruc').hide();
                $('#id_sin_ruc').hide();
                $('#wrap_identificacion_sin_ruc').hide();

                // Ocultar ambos nombres/razón social y contacto hasta elegir personería
                $('#sin_razon_social').hide();
                $('#con_razon_social').hide();
                $('#natural').hide();

                // Ocultar tributarios
                $('#tab_item_tributario').hide();
                $('#datos_tributarios').removeClass('show active');

                // Reset de selects/inputs de identificación
                $('#tipo_identificacion').val('-1');
                $('#identificacion').val('');
                $('#identificacion_sin_ruc').val('');
            }

            // Hook: cuando se abre el modal de “Nuevo”
            $(document).on('click', '#btn_new_socio', function() {
                // tras tus resets actuales:
                setTimeout(() => {
                    initNuevoSocioUI();
                }, 0);
            });

            // Hook: cuando cambia el tipo de personería (aplica UI)
            $('#tipo_personeria').off('change.personeriaUI').on('change.personeriaUI', function() {
                ensureDatosPersonalesLayout();
                applyPersoneriaUI(String($(this).val() || ''));
            });

            // Hook: al mostrar el modal, asegurar layout (edición/alta)
            $('#ModalSocio').on('shown.bs.modal', function() {
                ensureDatosPersonalesLayout();
                // Si ya viene seteado el tipo (edición), aplicar UI
                const val = String($('#tipo_personeria').val() || '');
                if (val && val !== '-1') applyPersoneriaUI(val);
            });

            // Guarda el padre original de #juridico para poder regresarlo si cambias de personería
            var $juridico = $('#juridico');
            var $juridicoOriginalParent = $juridico.parent();

            // Asegura que "Identificación sin RUC" esté en la misma fila que "Tipo de identificación"
            function ensureSinRucInline() {
                // Forzar que ambos sean col-md-6 y estén contiguos
                $('#id_sin_ruc').removeClass('col-md-12').addClass('col-md-6');
                $('#wrap_identificacion_sin_ruc').removeClass('col-md-12').addClass('col-md-6');

                // Insertar el input al lado del select (justo después)
                if ($('#wrap_identificacion_sin_ruc').prev()[0] !== $('#id_sin_ruc')[0]) {
                    $('#wrap_identificacion_sin_ruc').insertAfter('#id_sin_ruc');
                }

                // Ocultar cualquier espaciador heredado
                $('#div_tipo_identificacion').hide();
            }

            // Mueve el bloque de Representante Legal al tab de Datos Tributarios, o lo devuelve
            function placeJuridico(inTributarios) {
                if (!$juridico.length) return;
                if (inTributarios) {
                    // Mostrar tab tributario y mover bloque
                    $('#tab_item_tributario').show();
                    if (!$juridico.parent().is('#datos_tributarios')) {
                        // Lo ponemos al inicio del tab tributario
                        $('#datos_tributarios').prepend($juridico);
                    }
                    $juridico.show();
                } else {
                    // Ocultar/retirar de tributario y devolver a su padre original
                    $juridico.hide();
                    if ($juridicoOriginalParent && !$juridico.parent().is($juridicoOriginalParent)) {
                        $juridico.appendTo($juridicoOriginalParent);
                    }
                }
            }

            // Refuerza la lógica de UI por personería (extiende tu applyPersoneriaUI si ya existe)
            function applyPersoneriaUI_Ext(tipo) {
                // Siempre aseguramos inline para SIN RUC
                ensureSinRucInline();

                if (tipo === '1') {
                    // NATURAL SIN RUC
                    $('#id_sin_ruc').show();
                    $('#wrap_identificacion_sin_ruc').show();

                    $('#id_con_ruc').hide(); // No mostrar identificación RUC
                    $('#con_razon_social').hide(); // No razón social
                    $('#sin_razon_social').show(); // Sí nombre
                    $('#natural').show(); // contacto

                    // Oculta tributarios
                    $('#tab_item_tributario').hide();
                    $('#datos_tributarios').removeClass('show active');
                    $('.nav-link[href="#datos_generales"]').tab('show');

                    // Representante legal no aplica
                    placeJuridico(false);
                } else if (tipo === '2') {
                    // NATURAL CON RUC
                    $('#id_con_ruc').show(); // Identificación RUC
                    $('#con_razon_social').show();
                    $('#natural').show();

                    // Oculta componentes SIN RUC
                    $('#id_sin_ruc').hide();
                    $('#wrap_identificacion_sin_ruc').hide();
                    $('#sin_razon_social').hide();

                    // Mostrar tributarios
                    $('#tab_item_tributario').show();

                    // Representante legal no aplica
                    placeJuridico(false);
                } else if (tipo === '3') {
                    // JURÍDICA
                    $('#id_con_ruc').show(); // Mantén RUC visible para jurídicas
                    $('#con_razon_social').show();
                    $('#natural').hide(); // Contacto de representante está en #juridico

                    // Oculta SIN RUC
                    $('#id_sin_ruc').hide();
                    $('#wrap_identificacion_sin_ruc').hide();
                    $('#sin_razon_social').hide();

                    // Mostrar tributarios y mover representante legal ahí
                    $('#tab_item_tributario').show();
                    placeJuridico(true);

                    // Opcional: activar tab tributario al elegir jurídica
                    // $('.nav-link[href="#datos_tributarios"]').tab('show');
                } else {
                    // Reset neutro
                    $('#id_con_ruc, #id_sin_ruc, #wrap_identificacion_sin_ruc').hide();
                    $('#sin_razon_social, #con_razon_social, #natural').hide();
                    $('#tab_item_tributario').hide();
                    $('#datos_tributarios').removeClass('show active');
                    placeJuridico(false);
                    $('.nav-link[href="#datos_generales"]').tab('show');
                }
            }

            /* Hooks */
            $('#tipo_personeria').off('change.personeriaExt').on('change.personeriaExt', function() {
                const tipo = String($(this).val() || '');
                applyPersoneriaUI_Ext(tipo);
            });

            // Al abrir "Nuevo" o "Editar", normalizar layout y aplicar estado
            $('#ModalSocio').on('shown.bs.modal', function() {
                ensureSinRucInline();
                const tipo = String($('#tipo_personeria').val() || '');
                if (tipo && tipo !== '-1') applyPersoneriaUI_Ext(tipo);
            });

            /* ==========================================
       PREVIEW de imagen en el drop-area (#fotoFile)
       ========================================== */
            (function initLogoDropzone() {
                const $drop = $('#drop-area');
                const $input = $('#fotoFile'); // tu input real
                const $link = $('#image-link'); // ya existente
                const $img = $('#image-preview'); // ya existente

                // Crea un contenedor de preview “in-place” dentro del drop (si no existe)
                let $dzPreview = $('#dz-preview');
                if (!$dzPreview.length) {
                    $dzPreview = $('<div id="dz-preview" class="mt-2"></div>');
                    $drop.append($dzPreview);
                }

                const MAX_BYTES = 10 * 1024 * 1024; // 10MB
                const ACCEPTED = ['image/jpeg', 'image/png', 'image/svg+xml'];

                // Helpers
                function resetPreview() {
                    $img.hide().attr('src', '#');
                    $link.hide().attr('href', '#');
                    $dzPreview.empty();
                }

                function renderPreview(file, dataUrl) {
                    // Muestra preview pequeño en el drop
                    const name = $('<div class="text-muted" style="font-size:.9rem;"></div>').text(file.name);
                    const thumb = $(
                        '<img alt="preview" style="max-width:180px; max-height:120px; border-radius:8px; display:block; margin:6px auto 4px;" />'
                    ).attr('src', dataUrl);

                    $dzPreview.empty().append(thumb, name);

                    // Mantén también tu preview/link inferior (para edición)
                    $img.attr('src', dataUrl).show();
                    $link.attr('href', dataUrl).show();
                }

                function handleFile(file) {
                    if (!file) return;

                    if (!ACCEPTED.includes(file.type)) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Formato no permitido',
                            text: 'Solo JPG, PNG o SVG.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        $input.val('');
                        resetPreview();
                        return;
                    }
                    if (file.size > MAX_BYTES) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Archivo muy grande',
                            text: 'Tamaño máximo 10 MB.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        $input.val('');
                        resetPreview();
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = (e) => renderPreview(file, e.target.result);
                    reader.readAsDataURL(file);
                }

                // Click (ya lo manejas con el <label>, pero por si se hace drop)
                $drop.on('dragenter dragover', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    $(this).css('background', '#f4f6f8');
                });
                $drop.on('dragleave dragend drop', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    $(this).css('background', '#fafbfc');
                });
                $drop.on('drop', function(e) {
                    const dt = e.originalEvent.dataTransfer;
                    if (!dt || !dt.files || !dt.files.length) return;
                    const file = dt.files[0];

                    // Setearlo en el input real (para que viaje en FormData)
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);
                    $input[0].files = dataTransfer.files;

                    handleFile(file);
                });

                // Cambio por click
                $input.on('change', function() {
                    const file = this.files && this.files[0];
                    handleFile(file);
                });

                // Limpiar al cerrar modal
                $('#ModalSocio').on('hidden.bs.modal', function() {
                    // Si quieres preservar cuando editas, comenta el reset:
                    // $input.val('');
                    // resetPreview();
                });
            })();



        });
    </script>
@endsection
