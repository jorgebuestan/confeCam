@extends('layouts.app')

@section('pagename')
    Maestro de Entidades y Obligaciones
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

        .no-pointer {
            pointer-events: none;
            cursor: not-allowed;
            background-color: #eee !important;
        }

        .swal2-container {
            z-index: 20000 !important;
        }

        #tablaEntidades tbody td,
        #tablaObligaciones tbody td,
        #tablaObligacionesMto tbody td {
            padding: 5px 8px;
            font-size: 12px;
            vertical-align: middle;
            line-height: 1.2;
        }

        #tablaEntidades thead th,
        #tablaObligaciones thead th,
        #tablaObligacionesMto thead th {
            padding: 5px 8px;
            font-size: 11px;
            vertical-align: middle;
            line-height: 1.2;
        }

        .btn-circle {
            aspect-ratio: 1 / 1;
            /* Mantiene ancho = alto */
            min-width: 40px;
            /* Tamaño mínimo */
            padding: 0;
            /* Sin padding extra */
            display: flex;
            justify-content: center;
            align-items: center;
        }
    </style>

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
                <section class="card" id="w3">
                    <header class="card-header">
                        <ul class="nav nav-tabs card-header-tabs mt-2" role="tablist">
                            @if ($canViewEntidades)
                                <li class="nav-item">
                                    <a class="nav-link {{ $activeTab === 'entidades' ? 'active' : '' }}" id="tab-entidades"
                                        data-toggle="tab" href="#pane-entidades" role="tab"
                                        aria-controls="pane-entidades"
                                        aria-selected="{{ $activeTab === 'entidades' ? 'true' : 'false' }}">
                                        Gestión de Entidades
                                    </a>
                                </li>
                            @endif

                            @if ($canViewObligacionesMto ?? false)
                                <li class="nav-item">
                                    <a class="nav-link {{ $activeTab === 'obligaciones_mto' ? 'active' : '' }}"
                                        id="tab-obligaciones-mto" data-toggle="tab" href="#pane-obligaciones-mto"
                                        role="tab" aria-controls="pane-obligaciones-mto"
                                        aria-selected="{{ $activeTab === 'obligaciones_mto' ? 'true' : 'false' }}">
                                        Obligaciones
                                    </a>
                                </li>
                            @endif

                            @if ($canViewObligaciones)
                                <li class="nav-item">
                                    <a class="nav-link {{ $activeTab === 'obligaciones' ? 'active' : '' }}"
                                        id="tab-obligaciones" data-toggle="tab" href="#pane-obligaciones" role="tab"
                                        aria-controls="pane-obligaciones"
                                        aria-selected="{{ $activeTab === 'obligaciones' ? 'true' : 'false' }}">
                                        Obligaciones por Entidad
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </header>

                    <div class="card-body">
                        <div class="tab-content">

                            {{-- ================= TAB 1: ENTIDADES ================= --}}
                            <div class="tab-pane fade {{ $activeTab === 'entidades' ? 'show active' : '' }}"
                                id="pane-entidades" role="tabpanel" aria-labelledby="tab-entidades">

                                @if ($canViewEntidades)
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="row">
                                                <div class="col-md-12">
                                                    @can('Obligaciones Legales - Entidades - Crear')
                                                        <button class="btn btn-primary mb-3" data-toggle="modal"
                                                            data-target="#ModalEntidad">
                                                            Agregar Nuevo Registro
                                                        </button>
                                                    @endcan
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6"></div>
                                    </div>

                                    <div class="row">
                                        <div class="col">
                                            <section class="card">
                                                <header class="card-header">
                                                    <h2 class="card-title">Listado de Entidades creadas</h2>
                                                </header>
                                                <div class="card-body overflow-x-auto max-w-full">
                                                    <table class="table table-bordered table-striped mb-0"
                                                        id="tablaEntidades"
                                                        data-url-rows="{{ route('admin.entidades.rows') }}"
                                                        data-url-detalle-base="{{ route('admin.entidades.detalle', ['id' => '__ID__']) }}"
                                                        data-url-eliminar-base="{{ route('admin.entidades.eliminar', ['id' => '__ID__']) }}"
                                                        data-url-registrar="{{ route('admin.entidades.registrar') }}"
                                                        data-url-modificar="{{ route('admin.entidades.modificar') }}">
                                                        <thead>
                                                            <tr>
                                                                <th>Fecha de Ingreso</th>
                                                                <th>Nombre</th>
                                                                <th>Tipo</th>
                                                                <th>Dirección</th>
                                                                <th>Representante Legal</th>
                                                                <th>Acciones</th>
                                                            </tr>
                                                        </thead>
                                                    </table>
                                                </div>
                                            </section>
                                        </div>
                                    </div>
                                @else
                                    {{-- 404 local del tab ENTIDADES --}}
                                    <div class="card mt-3">
                                        <div class="card-body">
                                            <h5 class="card-title">404</h5>
                                            <p class="card-text mb-0">No tienes permiso para ver este contenido.</p>
                                        </div>
                                    </div>
                                @endif
                            </div>


                            {{-- ============ TAB 2: OBLIGACIONES (MANTENIMIENTO) ============ --}}
                            <div class="tab-pane fade {{ $activeTab === 'obligaciones_mto' ? 'show active' : '' }}"
                                id="pane-obligaciones-mto" role="tabpanel" aria-labelledby="tab-obligaciones-mto">
                                @if ($canViewObligacionesMto ?? false)
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="row mb-4">
                                                <div class="col-md-12">
                                                    @can('Obligaciones Legales - Obligaciones - Crear')
                                                        <button class="btn btn-primary mb-3" id="btn-agregar-mto"
                                                            data-toggle="modal" data-target="#ModalObligacionMto">
                                                            Agregar Nuevo Registro
                                                        </button>
                                                    @endcan
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col">
                                            <section class="card">
                                                <header class="card-header">
                                                    <h2 class="card-title">Listado de Obligaciones creadas</h2>
                                                </header>

                                                <div class="card-body overflow-x-auto max-w-full">
                                                    <table class="table table-bordered table-striped mb-0"
                                                        id="tablaObligacionesMto"
                                                        data-url-tabla-principal="{{ route('admin.obtener_listado_obligaciones') }}"
                                                        data-url-detalle-obligacion="{{ route('admin.detalle_obligacion', ['id' => '__ID__']) }}"
                                                        data-url-eliminar-obligacion="{{ route('admin.eliminar_obligacion', ['id' => '__ID__']) }}"
                                                        data-url-registrar-obligacion="{{ route('admin.registrar_obligacion') }}"
                                                        data-url-modificar-obligacion="{{ route('admin.modificar_obligacion') }}">
                                                        <thead>
                                                            <tr>
                                                                <th>Obligación</th>
                                                                <th>Tiempo de Presentación</th>
                                                                <th>Tipo de Presentación</th>
                                                                <th>Acciones</th>
                                                            </tr>
                                                        </thead>
                                                    </table>
                                                </div>
                                            </section>
                                        </div>
                                    </div>
                                @else
                                    <div class="card mt-3">
                                        <div class="card-body">
                                            <h5 class="card-title">404</h5>
                                            <p class="card-text mb-0">No tienes permiso para ver este contenido.</p>
                                        </div>
                                    </div>
                                @endif
                            </div>


                            {{-- ============ TAB 3: OBLIGACIONES POR ENTIDAD ============ --}}
                            <div class="tab-pane fade {{ $activeTab === 'obligaciones' ? 'show active' : '' }}"
                                id="pane-obligaciones" role="tabpanel" aria-labelledby="tab-obligaciones">

                                @if ($canViewObligaciones)
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <select id="entidad" name="entidad" class="form-control populate">
                                                        <option value="-1">Seleccionar Entidad</option>
                                                        {{-- Las opciones se cargan dinámicamente --}}
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="row">
                                                <div class="col-md-12">
                                                    @can('Obligaciones Legales - Obligaciones por Entidad - Crear')
                                                        <button id="abrirModal" class="btn btn-primary mb-3">
                                                            Agregar Registro
                                                        </button>
                                                    @endcan
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col">
                                            <section class="card">
                                                <header class="card-header">
                                                    <h2 class="card-title">Listado de Obligaciones registradas por Entidad
                                                    </h2>
                                                </header>
                                                <div class="card-body overflow-x-auto max-w-full">
                                                    <table class="table table-bordered table-striped mb-0"
                                                        id="tablaObligaciones">
                                                        <thead>
                                                            <tr>
                                                                <th>Obligación</th>
                                                                <th>Tiempo de Presentación</th>
                                                                <th>Tipo de Presentación</th>
                                                                <th>Acciones</th>
                                                            </tr>
                                                        </thead>
                                                    </table>
                                                </div>
                                            </section>
                                        </div>
                                    </div>
                                @else
                                    {{-- 404 local del tab OBLIGACIONES --}}
                                    <div class="card mt-3">
                                        <div class="card-body">
                                            <h5 class="card-title">404</h5>
                                            <p class="card-text mb-0">No tienes permiso para ver este contenido.</p>
                                        </div>
                                    </div>
                                @endif
                            </div>

                        </div> {{-- /tab-content --}}
                    </div> {{-- /card-body --}}

                </section>
            </div>
        </div>
    </div>

    {{-- ====================== MODALES ENTIDADES====================== --}}
    <div class="container">
        {{-- Crear Entidad --}}
        <form enctype="multipart/form-data" class="modal fade" id="ModalEntidad" tabindex="-1"
            aria-labelledby="ModalEntidadLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalEntidadLabel"><b>Agregar una nueva Entidad</b></h5>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <div class="row">
                                <div class="col-md-2">Nombre</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="entidad" id="entidad_nombre"
                                        placeholder="Entidad">
                                </div>
                                <div class="col-md-2">Ruc</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="ruc" id="ruc"
                                        placeholder="Ruc" maxlength="13" pattern="\d{13}" inputmode="numeric">
                                    <div id="error-ruc" style="color: red; display: none;">El RUC debe tener 13 dígitos.
                                    </div>
                                </div>
                            </div>
                            <div class="row">&nbsp;</div>
                            <div class="row">
                                <div class="col-md-2">Clase</div>
                                <div class="col-md-4">
                                    <select id="tipo_entidad" name="tipo_entidad" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($tipo_entidad as $id => $nombre)
                                            <option value={{ $id }}>{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">Alcance</div>
                                <div class="col-md-4">
                                    <select id="alcance" name="alcance" class="form-control populate">
                                        <option value=-1>Seleccionar</option>
                                        <option value="1">GENERAL</option>
                                        <option value="2">LOCAL</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">&nbsp;</div>
                            <div class="row">
                                <div class="col-md-2">Dirección</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="direccion" id="direccion"
                                        placeholder="Dirección">
                                </div>
                                <div class="col-md-2">Teléfono</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono" id="telefono"
                                        placeholder="Teléfono">
                                </div>
                            </div>
                            <div class="row">&nbsp;</div>
                            <div class="row">
                                <div class="col-md-2">Representante Legal</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="representante" id="representante"
                                        placeholder="Representante Legal">
                                </div>
                                <div class="col-md-2">Teléfono Representante Legal</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono_representante"
                                        id="telefono_representante" placeholder="Teléfono Representante Legal">
                                </div>
                            </div>
                            <div class="row">&nbsp;</div>
                            <div class="row">&nbsp;</div>
                            <div class="row">
                                <div class="col-md-2">País</div>
                                <div class="col-md-4">
                                    <select id="pais" name="pais" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($paises as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 57 ? 'selected' : '' }}>
                                                {{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">Provincia</div>
                                <div class="col-md-4">
                                    <select id="provincia" name="provincia" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($provincias as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row">&nbsp;</div>
                            <div class="row">
                                <div class="col-md-2">Cantón</div>
                                <div class="col-md-4">
                                    <select id="canton" name="canton" class="form-control populate">
                                        <option value="" selected>Seleccionar</option>
                                        @foreach ($cantones as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">&nbsp;</div>
                                <small id="geoHelp" class="text-muted d-none"></small>
                                <div class="col-md-4">&nbsp;</div>
                            </div>
                            <div class="row">&nbsp;</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-register-entidad">Guardar</button>
                    </div>
                </div>
            </div>
        </form>

        {{-- Modificar Entidad --}}
        <form enctype="multipart/form-data" class="modal fade" id="ModalModificarEntidad" tabindex="-1"
            aria-labelledby="ModalModificarEntidadLabel" aria-hidden="true">
            @csrf
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header ">
                        <h5 class="modal-title" id="ModalModificarEntidadLabel"><b>Modificar Entidad</b></h5>
                        <button type="button" class="btn btn-warning" id="btn-more-info-entidad">
                            <i class="fas fa-info"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <div class="row">
                                <div class="col-md-2">Nombre</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="entidad_mod" id="entidad_mod"
                                        placeholder="Entidad">
                                    <input type="hidden" id="entidad_id" name="entidad_id">
                                </div>
                                <div class="col-md-2">Ruc</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="ruc_mod" id="ruc_mod"
                                        placeholder="Ruc" maxlength="13" pattern="\d{13}" inputmode="numeric">
                                    <div id="error-ruc-mod" style="color: red; display: none;">El RUC debe tener 13
                                        dígitos.</div>
                                </div>
                            </div>
                            <div class="row">&nbsp;</div>
                            <div class="row">
                                <div class="col-md-2">Clase</div>
                                <div class="col-md-4">
                                    <select id="tipo_entidad_mod" name="tipo_entidad_mod" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($tipo_entidad as $id => $nombre)
                                            <option value={{ $id }}>{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">Alcance</div>
                                <div class="col-md-4">
                                    <select id="alcance_mod" name="alcance_mod" class="form-control populate">
                                        <option value=-1>Seleccionar</option>
                                        <option value="1">GENERAL</option>
                                        <option value="2">LOCAL</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">&nbsp;</div>
                            <div class="row">
                                <div class="col-md-2">Dirección</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="direccion_mod" id="direccion_mod"
                                        placeholder="Dirección">
                                </div>
                                <div class="col-md-2">Teléfono</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono_mod" id="telefono_mod"
                                        placeholder="Teléfono">
                                </div>
                            </div>
                            <div class="row">&nbsp;</div>
                            <div class="row">
                                <div class="col-md-2">Representante Legal</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="representante_mod"
                                        id="representante_mod" placeholder="Representante Legal">
                                </div>
                                <div class="col-md-2">Teléfono Representante Legal</div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control" name="telefono_representante_mod"
                                        id="telefono_representante_mod" placeholder="Teléfono Representante Legal">
                                </div>
                            </div>
                            <div class="row">&nbsp;</div>
                            <div class="row">&nbsp;</div>
                            <div class="row">
                                <div class="col-md-2">País</div>
                                <div class="col-md-4">
                                    <select id="pais_mod" name="pais_mod" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($paises as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 57 ? 'selected' : '' }}>
                                                {{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">Provincia</div>
                                <div class="col-md-4">
                                    <select id="provincia_mod" name="provincia_mod" class="form-control populate">
                                        <option value="">Seleccionar</option>
                                        @foreach ($provincias as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row">&nbsp;</div>
                            <div class="row">
                                <div class="col-md-2">Cantón</div>
                                <div class="col-md-4">
                                    <select id="canton_mod" name="canton_mod" class="form-control populate">
                                        <option value="" selected>Seleccionar</option>
                                        @foreach ($cantones as $id => $nombre)
                                            <option value={{ $id }} {{ $id == 2 ? 'selected' : '' }}>
                                                {{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">&nbsp;</div>
                                <small id="geoHelp_mod" class="text-muted d-none"></small>
                                <div class="col-md-4">&nbsp;</div>
                            </div>
                            <div class="row">&nbsp;</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" id="btn-close"
                            data-dismiss="modal">Cerrar</button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btn-modificar-entidad">Guardar
                            Cambios</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- ====================== MODALES OBLIGACIONES POR ENTIDAD ====================== --}}
    <form enctype="multipart/form-data" class="modal fade" id="ModalObligacion" tabindex="-1"
        aria-labelledby="ModalObligacionLabel" aria-hidden="true">
        @csrf
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalObligacionLabel"><b>Agregar una nueva Obligación a la Entidad</b>
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <div class="row">
                            <div class="col-lg-6">
                                <p><strong>Entidad Seleccionada:</strong> <span id="nombreEntidadSeleccionada"></span></p>
                                <input type="hidden" id="entidad_id" name="entidad_id" value="">
                                <input type="hidden" id="obligacion_id" name="obligacion_id" value="">
                            </div>
                        </div>
                        <div class="row">&nbsp;</div>
                        <div class="row">
                            <div class="col-md-12">
                                <table class="table table-bordered table-striped mb-0" id="dataTableObligaciones">
                                    <thead>
                                        <tr>
                                            <th>Obligación</th>
                                            <th>Tiempo de Presentación</th>
                                            <th>Tipo de Presentación</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    @can('Obligaciones Legales - Obligaciones por Entidad - Crear')
                        <button type="button" id="agregarObligacion" class="btn btn-primary">Agregar Obligaciones</button>
                    @endcan
                    <button type="button" class="btn btn-secondary cerrar-modal">Cerrar</button>
                </div>
            </div>
        </div>
    </form>

    <form enctype="multipart/form-data" class="modal fade" id="ModalModificarObligacion" tabindex="-1"
        aria-labelledby="ModalModificarObligacionLabel" aria-hidden="true">
        @csrf
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalModificarObligacionLabel"><b>Agregar una nueva Obligación a la
                            Entidad</b></h5>
                    <button type="button" class="btn btn-warning" id="btn-more-info-obligacion">
                        <i class="fas fa-info"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <div class="row">
                            <div class="col-lg-6">
                                <p><strong>Entidad Seleccionada:</strong> <span id="nombreEntidadSeleccionadaMod"></span>
                                </p>
                                <input type="hidden" id="entidad_id_mod" name="entidad_id_mod" value="">
                                <input type="hidden" id="obligacion_id_mod" name="obligacion_id_mod" value="">
                                <input type="hidden" id="entidad_obligacion_id_mod" name="entidad_obligacion_id_mod"
                                    value="">
                            </div>
                            <div class="col-lg-6 text-end">
                                <button type="button" id="modificarObligacion" name="modificarObligacion"
                                    class="btn btn-primary mb-3">
                                    Modificar Obligación
                                </button>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-2">Nombre</div>
                            <div class="col-md-10">
                                <input type="text" class="form-control" name="obligacion_mod" disabled
                                    id="obligacion_mod" placeholder="Obligación">
                            </div>
                        </div>
                        <div class="row">&nbsp;</div>
                        <div class="row">
                            <div class="col-md-2">Tiempo de Presentación</div>
                            <div class="col-md-4">
                                <select id="tiempo_presentacion_mod" name="tiempo_presentacion_mod" disabled
                                    class="form-control populate">
                                    <option value=-1>Seleccionar</option>
                                    @foreach ($tiempo_presentacion as $id => $nombre)
                                        <option value={{ $id }}>{{ $nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row">&nbsp;</div>
                        <div class="row">
                            <div class="col-md-2">Tipo de Presentación</div>
                            <div class="col-md-4">
                                <select id="tipo_presentacion_mod" name="tipo_presentacion_mod" disabled
                                    class="form-control populate">
                                    <option value=-1>Seleccionar</option>
                                    @foreach ($tipo_presentacion as $id => $nombre)
                                        <option value={{ $id }}>{{ $nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary cerrar-modal-mod">Cerrar</button>
                </div>
            </div>
        </div>
    </form>

    {{-- ============================================================
            FORMULARIOS PARA LOS MODALES 
            DE MANTENIMIENTO DE OBLIGACIONES
    =============================================================== --}}

    <!-- CREAR -->
    <div class="modal fade" id="ModalObligacionMto" data-url-check="{{ route('admin.obligaciones.check') }}"
        tabindex="-1" aria-labelledby="ModalObligacionMtoLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <form enctype="multipart/form-data" id="formObligacionMto">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalObligacionMtoLabel"><b>Agregar una nueva Obligación</b></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body">
                        <div class="form-group">
                            <div class="row align-items-center">
                                <div class="col-md-2">Nombre</div>
                                <div class="col-md-10">
                                    <input type="text" class="form-control" name="obligacion" id="obligacion_mto"
                                        placeholder="Obligación">
                                </div>
                            </div>

                            <div class="row my-3"></div>

                            <div class="row align-items-center">
                                <div class="col-md-2">Tiempo de Presentación</div>
                                <div class="col-md-4">
                                    <select id="tiempo_presentacion_mto" name="tiempo_presentacion"
                                        class="form-control populate"
                                        data-plugin-options='{"placeholder":"Seleccionar","allowClear":true}'>
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($tiempo_presentacion as $id => $nombre)
                                            <option value="{{ $id }}">{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row my-3"></div>

                            <div class="row align-items-center">
                                <div class="col-md-2">Tipo de Presentación</div>
                                <div class="col-md-4">
                                    <select id="tipo_presentacion_mto" name="tipo_presentacion"
                                        class="form-control populate" disabled
                                        data-plugin-options='{"placeholder":"Seleccionar","allowClear":true}'>
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($tipo_presentacion as $id => $nombre)
                                            <option value="{{ $id }}">{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                    <small id="tpHelp_mto" class="form-text text-muted d-block mt-1">
                                        Se habilitará cuando selecciones un tiempo de presentación.
                                    </small>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-primary" id="btn-register-obligacion-mto">Guardar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <!-- EDITAR -->
    <div class="modal fade" id="ModalModificarObligacionMto" data-url-check="{{ route('admin.obligaciones.check') }}"
        tabindex="-1" aria-labelledby="ModalModificarObligacionMtoLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <form enctype="multipart/form-data" id="formModificarObligacionMto">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ModalModificarObligacionMtoLabel"><b>Modificar Obligación</b></h5>
                        <button type="button" class="btn btn-warning" id="btn-more-info-obligacion-mto">
                            <i class="fas fa-info"></i>
                        </button>
                    </div>

                    <div class="modal-body">
                        <div class="form-group">
                            <div id="alertBloqueo_mto" class="alert alert-warning py-2 px-3 d-none" role="alert"></div>

                            <div class="row align-items-center">
                                <div class="col-md-2">Nombre</div>
                                <div class="col-md-10">
                                    <input type="text" class="form-control" name="obligacion_mod"
                                        id="obligacion_mod_mto" placeholder="Obligación">
                                    <input type="hidden" id="obligacion_id_mto" name="obligacion_id">
                                </div>
                            </div>

                            <div class="row my-3"></div>

                            <div class="row align-items-center">
                                <div class="col-md-2">Tiempo de Presentación</div>
                                <div class="col-md-4">
                                    <select id="tiempo_presentacion_mod_mto" name="tiempo_presentacion_mod"
                                        class="form-control populate"
                                        data-plugin-options='{"placeholder":"Seleccionar","allowClear":true}'>
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($tiempo_presentacion as $id => $nombre)
                                            <option value="{{ $id }}">{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row my-3"></div>

                            <div class="row align-items-center">
                                <div class="col-md-2">Tipo de Presentación</div>
                                <div class="col-md-4">
                                    <select id="tipo_presentacion_mod_mto" name="tipo_presentacion_mod"
                                        class="form-control populate" disabled
                                        data-plugin-options='{"placeholder":"Seleccionar","allowClear":true}'>
                                        <option value="-1">Seleccionar</option>
                                        @foreach ($tipo_presentacion as $id => $nombre)
                                            <option value="{{ $id }}">{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                    <small id="tpHelp_mod_mto" class="form-text text-muted d-block mt-1">
                                        Se habilitará cuando selecciones un tiempo de presentación.
                                    </small>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal"
                            id="btn-close-mto">Cerrar</button>
                        <button type="button" class="btn btn-primary" id="btn-modificar-obligacion-mto">Guardar
                            Cambios</button>
                    </div>
                </div>
            </form>
        </div>
    </div>



    <!-- (OPCIONAL) Cargar librerías solo si no están en el layout -->

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Bootstrap 4.6.2 (bundle con Popper incluido) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        window.CONFECAM = {
            canViewEntidades: {{ $canViewEntidades ? 'true' : 'false' }},
            canViewObligaciones: {{ $canViewObligaciones ? 'true' : 'false' }},
            canViewObligacionesMto: {{ $canViewObligacionesMto ? 'true' : 'false' }},
            activeTab: @json($activeTab),
        };
    </script>

    {{-- =================== SCRIPT QUE MANEJA EL TAB DE ENTIDADES =================================== --}}
    <script>
        $(document).ready(function() {

            const canViewEntidades = window.CONFECAM?.canViewEntidades === true;
            const hasTableEntidades = $('#tablaEntidades').length > 0;

            if (!(canViewEntidades && hasTableEntidades)) {
                // Nada de ENTIDADES se inicializa; salimos del script.
                return;
            }


            let entidad_selected = null;
            const DEFAULT_PAIS = '57';
            const CSRF = $('meta[name="csrf-token"]').attr('content');

            // ======== Tabla (IDs y rutas) ========
            const $DT = $('#tablaEntidades'); // <- antes era #dataTable
            const URL_ROWS = $DT.data('url-rows');
            const URL_DETALLE_BASE = $DT.data('url-detalle-base'); // .../detalle/__ID__
            const URL_ELIMINAR_BASE = $DT.data('url-eliminar-base'); // .../eliminar/__ID__
            const URL_REGISTRAR = $DT.data('url-registrar');
            const URL_MODIFICAR = $DT.data('url-modificar');

            // Checks de similitud (expuestos por Blade)
            const URL_CHECK = "{{ route('admin.entidades.check') }}";
            const URL_CHECK_MOD = "{{ route('admin.entidades.check.mod') }}";

            const urlWithId = (base, id) => String(base).replace('__ID__', id);

            // ======== Select2 en modales (crear/editar Entidad) ========
            function initSelect2() {
                // Crear
                $('#tipo_entidad').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalEntidad')
                });
                $('#alcance').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalEntidad')
                });
                $('#pais').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalEntidad')
                });
                $('#provincia').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalEntidad')
                });
                $('#canton').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalEntidad')
                });

                // Modificar
                $('#tipo_entidad_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarEntidad')
                });
                $('#alcance_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarEntidad')
                });
                $('#pais_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarEntidad')
                });
                $('#provincia_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarEntidad')
                });
                $('#canton_mod').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarEntidad')
                });
            }
            initSelect2();

            // ======== Helpers UX (activar/desactivar geográficos) ========
            function disableGeoCreate(disable, msg) {
                const $geo = $('#pais, #provincia, #canton');
                $geo.prop('disabled', disable).toggleClass('no-pointer', disable).trigger('change.select2');
                $('#geoHelp').toggleClass('d-none', !disable).text(disable ? (msg ||
                    'Estos campos no aplican para alcance general.') : '');
                if (disable) $('#pais, #provincia, #canton').val('').trigger('change');
            }

            function disableGeoMod(disable, msg) {
                const $geo = $('#pais_mod, #provincia_mod, #canton_mod');
                $geo.prop('disabled', disable).toggleClass('no-pointer', disable).trigger('change.select2');
                $('#geoHelp_mod').toggleClass('d-none', !disable).text(disable ? (msg ||
                    'Estos campos no aplican para alcance general.') : '');
                if (disable) $('#pais_mod, #provincia_mod, #canton_mod').val('').trigger('change');
            }

            // Loader inicial
            Swal.fire({
                title: 'Cargando',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            // ======== DataTable ENTIDADES ========
            const tableEntidades = $DT.DataTable({
                destroy: true,
                processing: true,
                serverSide: true,
                ajax: {
                    url: URL_ROWS,
                    type: "GET",
                    data: function(d) {
                        d.start = d.start || 0;
                        d.length = d.length || 10;
                    },
                    error: function(err) {
                        console.error('Error al cargar los datos: ', err);
                    },
                    complete: function() {
                        Swal.close();
                    }
                },
                pageLength: 10,
                columns: [{
                        data: 'fecha_ingreso',
                        width: '15%'
                    },
                    {
                        data: 'entidad',
                        width: '25%'
                    },
                    {
                        data: 'tipo_entidad',
                        width: '10%'
                    },
                    {
                        data: 'direccion',
                        width: '20%'
                    },
                    {
                        data: 'representante',
                        width: '20%'
                    },
                    {
                        data: 'btn',
                        width: '10%'
                    }
                ],
                order: [
                    [0, 'asc']
                ],
                createdRow: function(row) {
                    $(row).find('.truncate, .truncate2').each(function() {
                        $(this).attr('title', $(this).text());
                    });
                }
            });

            // Ajustar columnas al cambiar de pestaña
            $('a[data-toggle="tab"]').on('shown.bs.tab', function() {
                $.fn.dataTable.tables({
                    visible: true,
                    api: true
                }).columns.adjust();
            });


            // ======== Helpers de UI/validación ========
            const toUpperLive = (sel) => {
                let composing = false;

                // Detecta si el usuario está escribiendo con un método de entrada (acentos, etc.)
                $(document).on('compositionstart', sel, function() {
                    composing = true;
                });

                $(document).on('compositionend', sel, function() {
                    composing = false;
                    transform(this);
                });

                // Manejo normal de inputs
                $(document).on('input', sel, function() {
                    if (composing) return; // no procesar mientras el usuario compone caracteres
                    transform(this);
                });

                function transform(el) {
                    // Guarda la posición actual del cursor
                    const start = el.selectionStart;
                    const end = el.selectionEnd;
                    const oldV = el.value;
                    const upV = oldV.toLocaleUpperCase('es'); // usa locale español

                    // Solo actualiza si cambió realmente
                    if (oldV !== upV) {
                        el.value = upV;

                        // Restaura posición del cursor (si el input lo permite)
                        if (typeof start === 'number' && typeof end === 'number') {
                            try {
                                el.setSelectionRange(start, end);
                            } catch (_) {
                                /* algunos tipos de input no soportan selección */
                            }
                        }
                    }
                }
            };

            // Crear (renombrado para evitar choque con #entidad del otro tab)
            toUpperLive('#entidad_nombre');
            toUpperLive('#direccion');
            toUpperLive('#representante');
            // Modificar
            toUpperLive('#entidad_mod');
            toUpperLive('#direccion_mod');
            toUpperLive('#representante_mod');

            const numericPhone = (sel) => $(sel).on('input', function() {
                let v = $(this).val().replace(/[^0-9]/g, '');
                if (v.length > 11) v = v.slice(0, 11);
                $(this).val(v);
            });
            numericPhone('#telefono');
            numericPhone('#telefono_representante');
            numericPhone('#telefono_mod');
            numericPhone('#telefono_representante_mod');

            // Alcance: habilita/inhabilita País/Provincia/Cantón
            $('#alcance').on('change', function() {
                const v = $(this).val(); // "", "1"(GENERAL), "2"(LOCAL)
                if (v === '1') {
                    disableGeoCreate(true, 'Para alcance GENERAL no se requiere País/Provincia/Cantón.');
                } else if (v === '2') {
                    disableGeoCreate(false, '');
                    $('#pais').val(DEFAULT_PAIS).trigger('change');
                } else {
                    disableGeoCreate(true);
                }
            });
            $('#alcance_mod').on('change', function() {
                const v = $(this).val();
                if (v === '1') {
                    disableGeoMod(true, 'Para alcance GENERAL no se requiere País/Provincia/Cantón.');
                } else if (v === '2') {
                    disableGeoMod(false, '');
                    if (!$('#pais_mod').val()) $('#pais_mod').val(DEFAULT_PAIS).trigger('change');
                } else {
                    disableGeoMod(true);
                }
            });

            // Validación simple de RUC (cliente)
            $('#ruc').on('input', function() {
                const ok = /^\d{13}$/.test($(this).val());
                $('#error-ruc').toggle(!ok);
            });
            $('#ruc_mod').on('input', function() {
                const ok = /^\d{13}$/.test($(this).val());
                $('#error-ruc-mod').toggle(!ok);
            });

            // ======== Modal Crear (estado inicial) ========
            $('#ModalEntidad').on('show.bs.modal', function() {
                $('#alcance').val('').trigger('change'); // sin selección
                disableGeoCreate(true); // bloquea País/Prov/Cantón + help
            });

            // Cerrar modal editar
            $('#btn-close').on('click', function() {
                $('#ModalModificarEntidad').modal('hide');
            });

            // ======== Registrar Entidad ========
            $('#btn-register-entidad').click(function() {
                // Validaciones rápidas (uso de #entidad_nombre)
                if (!$('#entidad_nombre').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el nombre de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#entidad_nombre').focus();
                    return;
                }
                if (!/^\d{13}$/.test($('#ruc').val())) {
                    $('#error-ruc').show();
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'El RUC debe tener 13 dígitos',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#ruc').focus();
                    return;
                }
                if (!$('#tipo_entidad').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar la Clase de Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#tipo_entidad').focus();
                    return;
                }
                if (!$('#alcance').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar un alcance para la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#alcance').focus();
                    return;
                }
                if (!$('#direccion').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar la Dirección de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#direccion').focus();
                    return;
                }
                if (!$('#telefono').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el Teléfono de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#telefono').focus();
                    return;
                }
                if ($('#alcance').val() === '2') {
                    if (!$('#pais').val() || !$('#provincia').val() || !$('#canton').val()) {
                        Swal.fire({
                            target: document.getElementById('ModalEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Si seleccionó alcance LOCAL, debe seleccionar País, Provincia y Cantón',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        return;
                    }
                }

                // Check similitud
                $.ajax({
                    url: URL_CHECK,
                    type: 'POST',
                    data: {
                        entidad: $('#entidad_nombre').val(),
                        ruc: $('#ruc').val(),
                        _token: CSRF
                    },
                    success: async function(resp) {
                        if (resp.similar && resp.similar.length > 0) {
                            const similarMessage =
                                `Se encontraron registros similares:\n- ${resp.similar.join('\n- ')}\n\n¿Registrar de todas formas?`;
                            const {
                                isConfirmed
                            } = await Swal.fire({
                                target: document.getElementById('ModalEntidad'),
                                title: 'Registros similares encontrados',
                                text: similarMessage,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Registrar de todas formas',
                                cancelButtonText: 'Cancelar',
                                allowOutsideClick: false,
                            });
                            if (!isConfirmed) return;
                        }
                        registrarEntidad();
                    },
                    error: function() {
                        Swal.fire({
                            target: document.getElementById('ModalEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al verificar registros similares. Intente nuevamente.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                });
            });

            function registrarEntidad() {
                const formData = new FormData(document.getElementById('ModalEntidad'));
                Swal.fire({
                    target: document.getElementById('ModalEntidad'),
                    title: 'Enviando datos para registro',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: URL_REGISTRAR,
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    cache: false,
                    contentType: false,
                    processData: false,
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    }
                }).done(function(res) {
                    Swal.fire({
                        target: document.getElementById('ModalEntidad'),
                        icon: 'success',
                        title: 'Éxito',
                        text: res.success || 'Entidad registrada correctamente',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        // Resetear el formulario
                        $('#ModalEntidad')[0].reset();
                        $('#ModalEntidad').css('display', 'none');
                        $('.modal-backdrop').remove();

                        // Recargar la tabla
                        tableEntidades.ajax.reload(null, false);

                        // evento para refrescar opciones del tab.
                        $(document).trigger('confecam.entidades.updated', {
                            action: 'create',
                            id: res.id ?? null
                        });
                    });
                }).fail(function(res) {
                    Swal.close();
                    if (res.status === 422 && res.responseJSON?.error) {
                        Swal.fire({
                            target: document.getElementById('ModalEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: res.responseJSON.error,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    } else {
                        Swal.fire({
                            target: document.getElementById('ModalEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error al registrar la entidad',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                    console.error(res.responseText);
                });
            }

            // ======== Modificar Entidad ========
            $('#btn-modificar-entidad').click(function() {
                if (!$('#entidad_mod').val()) {
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el nombre de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#entidad_mod').focus();
                    return;
                }
                if (!/^\d{13}$/.test($('#ruc_mod').val())) {
                    $('#error-ruc-mod').show();
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'El RUC debe tener 13 dígitos',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#ruc_mod').focus();
                    return;
                }
                if (!$('#tipo_entidad_mod').val()) {
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar la Clase de Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#tipo_entidad_mod').focus();
                    return;
                }
                if (!$('#alcance_mod').val()) {
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar un alcance para la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#alcance_mod').focus();
                    return;
                }
                if (!$('#direccion_mod').val()) {
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar la Dirección de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#direccion_mod').focus();
                    return;
                }
                if (!$('#telefono_mod').val()) {
                    Swal.fire({
                        target: '#ModalModificarEntidad',
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el Teléfono de la Entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#telefono_mod').focus();
                    return;
                }
                if ($('#alcance_mod').val() === '2') {
                    if (!$('#pais_mod').val() || !$('#provincia_mod').val() || !$('#canton_mod').val()) {
                        Swal.fire({
                            target: '#ModalModificarEntidad',
                            icon: 'error',
                            title: 'Error',
                            text: 'Si el alcance es LOCAL, seleccione País, Provincia y Cantón',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        return;
                    }
                }

                // Check similitud mod
                $.ajax({
                    url: URL_CHECK_MOD,
                    type: 'POST',
                    data: {
                        entidad: $('#entidad_mod').val(),
                        ruc: $('#ruc_mod').val(),
                        entidad_id: $('#entidad_id').val(),
                        _token: CSRF
                    },
                    success: async function(resp) {
                        if (resp.similar && resp.similar.length > 0) {
                            const msg =
                                `Se encontraron registros similares:\n- ${resp.similar.join('\n- ')}\n\n¿Modificar de todas formas?`;
                            const {
                                isConfirmed
                            } = await Swal.fire({
                                target: document.getElementById(
                                    'ModalModificarEntidad'),
                                title: 'Registros similares encontrados',
                                text: msg,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Modificar de todas formas',
                                cancelButtonText: 'Cancelar',
                                allowOutsideClick: false,
                            });
                            if (!isConfirmed) return;
                        }
                        modificarEntidad();
                    },
                    error: function() {
                        Swal.fire({
                            target: document.getElementById('ModalModificarEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al verificar registros similares. Intente nuevamente.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                });
            });

            function modificarEntidad() {
                const formData = new FormData(document.getElementById('ModalModificarEntidad'));
                Swal.fire({
                    target: document.getElementById('ModalModificarEntidad'),
                    title: 'Enviando datos para la modificación',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: URL_MODIFICAR,
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    cache: false,
                    contentType: false,
                    processData: false,
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    }
                }).done(function(res) {
                    Swal.fire({
                        target: document.getElementById('ModalModificarEntidad'),
                        icon: 'success',
                        title: 'Éxito',
                        text: res.success || 'Entidad modificada correctamente',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        $('#ModalModificarEntidad').modal('hide');
                        tableEntidades.ajax.reload(null, false);

                        // Aviso opcional al Tab de Obligaciones
                        $(document).trigger('confecam.entidades.updated', {
                            action: 'update',
                            id: $('#entidad_id').val()
                        });
                    });
                }).fail(function(res) {
                    Swal.close();
                    if (res.status === 422 && res.responseJSON?.error) {
                        Swal.fire({
                            target: document.getElementById('ModalModificarEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: res.responseJSON.error,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    } else {
                        Swal.fire({
                            target: document.getElementById('ModalModificarEntidad'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error al modificar la entidad',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                    console.error(res.responseText);
                });
            }

            // ======== Abrir modal editar (detalle) ========
            $(document).on('click', '.open-modal', function() {
                const entidadId = $(this).data('id');

                Swal.fire({
                    title: 'Cargando datos de la Entidad',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: urlWithId(URL_DETALLE_BASE, entidadId),
                        method: 'GET'
                    })
                    .done(function(response) {
                        entidad_selected = response;

                        $('#entidad_id').val(response.id);
                        $('#entidad_mod').val(response.entidad);
                        $('#ruc_mod').val(response.ruc);
                        $('#tipo_entidad_mod').val(String(response.id_tipo_entidad)).trigger(
                            'change.select2');
                        $('#alcance_mod').val(response.alcance);
                        $('#direccion_mod').val(response.direccion);
                        $('#telefono_mod').val(response.telefono);
                        $('#representante_mod').val(response.representante);
                        $('#telefono_representante_mod').val(response.telefono_representante);

                        // Forzar el cambio de alcance para activar/desactivar geográficos
                        $('#alcance_mod').trigger('change');

                        if (response.id_pais && Number(response.id_pais) !== 0) {
                            $('#pais_mod').prop('disabled', false).val(response.id_pais).trigger(
                                'change');
                            cargarProvincias(response.id_pais).then(() => {
                                $('#provincia_mod').prop('disabled', false).val(response
                                    .id_provincia).trigger('change');
                                cargarCantones(response.id_pais, response.id_provincia).then(
                                    () => {
                                        $('#canton_mod').prop('disabled', false).val(
                                            response.id_canton).trigger('change');
                                    });
                            });
                        } else {
                            $('#pais_mod, #provincia_mod, #canton_mod').prop('disabled', true).val('')
                                .change();
                        }

                        Swal.close();
                        $('#ModalModificarEntidad').modal('show');
                    })
                    .fail(function(xhr) {
                        Swal.close();
                        console.error(xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'No se pudo cargar la Entidad',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    });
            });

            // ======== Eliminar Entidad ========
            $(document).on('click', '.delete-entidad', async function() {
                const entidadId = $(this).data('id');

                const {
                    isConfirmed
                } = await Swal.fire({
                    title: '¿Está seguro de que desea eliminar este registro?',
                    text: 'Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false
                });
                if (!isConfirmed) return;

                Swal.fire({
                    title: 'Eliminando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: urlWithId(URL_ELIMINAR_BASE, entidadId),
                        type: 'POST', // seguimos con method spoofing
                        dataType: 'json', // <-- importante para tener xhr.responseJSON
                        data: {
                            _token: CSRF,
                            _method: 'DELETE'
                        }
                    })
                    .done(function(res) {
                        const msg = (res && (res.message || res.success)) ||
                            'Entidad eliminada correctamente.';
                        Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: msg,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        }).then(() => {
                            tableEntidades.ajax.reload(null, false);
                            $(document).trigger('confecam.entidades.updated', {
                                action: 'delete',
                                id: entidadId
                            });
                        });
                    })
                    .fail(function(xhr) {
                        console.error('DELETE entidad error:', xhr);

                        // Mensaje del backend si viene
                        const backendMsg = (xhr.responseJSON && (xhr.responseJSON.message || xhr
                                .responseJSON.error)) ||
                            (xhr.responseText || '').toString().trim();

                        let friendlyMsg;
                        switch (xhr.status) {
                            case 409:
                                friendlyMsg = backendMsg ||
                                    'No se puede eliminar: la entidad tiene obligaciones asignadas.';
                                break;
                            case 404:
                                friendlyMsg = backendMsg || 'Entidad no encontrada.';
                                break;
                            case 403:
                                friendlyMsg = backendMsg || 'No tienes permisos para esta acción.';
                                break;
                            case 500:
                                friendlyMsg = backendMsg ||
                                    'Error interno del servidor al eliminar la entidad.';
                                break;
                            default:
                                friendlyMsg = backendMsg ||
                                    'Hubo un problema al eliminar el registro.';
                                break;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: friendlyMsg,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    });
            });


            // ======== Cargas geográficas (Crear) ========
            $('#pais').on('change', function() {
                const paisId = $(this).val();
                if (!paisId) {
                    $('#provincia').empty().append('<option value=""></option>').trigger('change');
                    $('#canton').empty().append('<option value=""></option>').trigger('change');
                    return;
                }
                $.ajax({
                    url: "{{ route('funciones_generales.get_provincias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId
                    },
                    success: function(resp) {
                        const $prov = $('#provincia');
                        const $cant = $('#canton');
                        $prov.empty().append('<option value=""></option>');
                        $cant.empty().append('<option value=""></option>');
                        (resp.provincias || []).forEach(p => $prov.append(
                            `<option value="${p.id}">${p.nombre}</option>`));
                        $prov.trigger('change');
                    },
                    error: function() {
                        alert('Hubo un error al cargar las provincias.');
                    }
                });
            });
            $('#provincia').on('change', function() {
                let paisId = $('#pais').val() || DEFAULT_PAIS;
                const provinciaId = $(this).val();
                if (!provinciaId) {
                    $('#canton').empty().append('<option value=""></option>').trigger('change');
                    return;
                }
                $.ajax({
                    url: "{{ route('funciones_generales.get_cantones') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId
                    },
                    success: function(resp) {
                        const $cant = $('#canton');
                        $cant.empty().append('<option value=""></option>');
                        (resp.cantones || []).forEach(c => $cant.append(
                            `<option value="${c.id}">${c.nombre}</option>`));
                        $cant.trigger('change');
                    },
                    error: function() {
                        alert('Hubo un error al cargar los cantones.');
                    }
                });
            });

            // ======== Cargas geográficas (Modificar) ========
            function cargarProvincias(paisId) {
                return $.ajax({
                    url: "{{ route('funciones_generales.get_provincias') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId
                    },
                    success: function(response) {
                        const $prov = $('#provincia_mod');
                        const $cant = $('#canton_mod');
                        const $parr = $('#parroquia_mod');

                        $prov.empty().append('<option value="">Seleccionar</option>');
                        $cant.empty().append('<option value="">Seleccionar</option>');
                        if ($parr.length) $parr.empty().append('<option value="">Seleccionar</option>');

                        (response.provincias || []).forEach(p => $prov.append(
                            `<option value="${p.id}">${p.nombre}</option>`));
                    },
                    error: function() {
                        alert('Hubo un error al cargar las provincias.');
                    }
                });
            }

            function cargarCantones(paisId, provinciaId) {
                return $.ajax({
                    url: "{{ route('funciones_generales.get_cantones') }}",
                    method: 'GET',
                    data: {
                        id_pais: paisId,
                        id_provincia: provinciaId
                    },
                    success: function(response) {
                        const $cant = $('#canton_mod');
                        const $parr = $('#parroquia_mod');

                        $cant.empty().append('<option value="">Seleccionar</option>');
                        if ($parr.length) $parr.empty().append('<option value="">Seleccionar</option>');

                        (response.cantones || []).forEach(c => $cant.append(
                            `<option value="${c.id}">${c.nombre}</option>`));
                    },
                    error: function() {
                        alert('Hubo un error al cargar los cantones.');
                    }
                });
            }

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
                        const $parr = $('#parroquia_mod');
                        if (!$parr.length) return;
                        $parr.empty().append('<option value="">Seleccionar</option>');
                        (response.parroquias || []).forEach(p => $parr.append(
                            `<option value="${p.id}">${p.nombre}</option>`));
                    },
                    error: function() {
                        alert('Hubo un error al cargar las parroquias.');
                    }
                });
            }

            // ======== Botón "Más info" (logs) ========
            $('#btn-more-info-entidad').on('click', function() {
                const ins = entidad_selected?.insert;
                const upd = entidad_selected?.update;

                let lastItem = null;
                if (Array.isArray(upd) && upd.length > 0) lastItem = upd[upd.length - 1];
                else lastItem = {
                    created_at: 'No hay modificaciones',
                    user: {
                        name: 'N/A'
                    }
                };

                const formatDate = (dateString) => {
                    if (dateString === 'No hay modificaciones') return dateString;
                    const options = {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    };
                    return new Date(dateString).toLocaleDateString('es-ES', options);
                };

                const formattedCreatedAt = ins ? formatDate(ins.created_at) : 'N/A';
                const formattedUpdatedAt = formatDate(lastItem?.created_at);

                Swal.fire({
                    target: document.getElementById('ModalModificarEntidad'),
                    title: 'Información adicional',
                    html: `
                <div class="container">
                  <div class="row"><div class="col-12">
                    <h5><strong>Creación</strong></h5>
                    <p><strong>Usuario:</strong> ${ins?.user?.name ?? 'N/A'}</p>
                    <p><strong>Fecha de creación:</strong> ${formattedCreatedAt}</p>
                  </div></div>
                  <div class="row"><div class="col-12">
                    <h5><strong>Última modificación</strong></h5>
                    <p><strong>Usuario:</strong> ${lastItem?.user?.name ?? 'N/A'}</p>
                    <p><strong>Fecha de modificación:</strong> ${formattedUpdatedAt}</p>
                  </div></div>
                </div>
            `,
                    showCloseButton: true,
                    showConfirmButton: true,
                    allowOutsideClick: false
                });
            });
        });
    </script>


    {{-- ==================== SCRIPT QUE MANEJA EL TAB DE OBLIGACIONES POR ENTIDAD ==================== --}}
    <script>
        $(document).ready(function() {
            const canViewOblig = window.CONFECAM?.canViewObligaciones === true;
            const hasTab = $('#pane-obligaciones').length > 0;
            const hasTable = $('#tablaObligaciones').length > 0;
            const hasSelect = $('#entidad').length > 0;

            if (!(canViewOblig && hasTab && hasTable && hasSelect)) {
                return;
            }

            let obligacionesSeleccionadas = [];
            let entidad_obligacion_selected = null; // se usa para el botón "más info" del modal Modificar
            let obligaciones = []; // todas las obligaciones (select del modal)
            let obligacionesEntidad = []; // obligaciones ya asociadas (tabla principal)

            const CSRF = $('meta[name="csrf-token"]').attr('content');

            $('#entidad').select2({
                width: '100%',
                placeholder: 'Seleccionar Entidad',
                allowClear: true
            });

            refreshEntidadesSelect();

            // === Helper: repoblar el select de entidades y forzar recarga del DT ===
            function refreshEntidadesSelect({
                selectId = '#entidad',
                selectedId = null
            } = {}) {
                const $sel = $(selectId);

                // Rompe cache de Select2 antes de reemplazar opciones
                // (si ya está inicializado)
                if ($sel.data('select2')) {
                    $sel.val(null).trigger('change.select2'); // limpia selección
                }

                $.get("{{ route('admin.entidades.options') }}")
                    .done(function(resp) {
                        console.log('options resp:', resp);
                        // Si el backend no trae 'estado', no pasa nada; si lo trae, filtramos por si acaso
                        let data = Array.isArray(resp?.data) ? resp.data : [];
                        data = data.filter(it => it.estado === undefined || String(it.estado) === '1');

                        const current = selectedId ?? $sel.val();

                        // Reconstruir opciones
                        $sel.html('<option value="-1">Seleccionar Entidad</option>');
                        data.forEach(item => {
                            $sel.append(`<option value="${item.id}">${item.text}</option>`);
                        });

                        // Re-seleccionar si corresponde
                        let finalVal = '-1';
                        if (current && current !== '-1' && data.some(d => String(d.id) === String(current))) {
                            finalVal = String(current);
                        } else if (selectedId && data.some(d => String(d.id) === String(selectedId))) {
                            finalVal = String(selectedId);
                        }

                        $sel.val(finalVal).trigger(
                            'change.select2'); // dispara tu handler y recarga DT si aplica
                    })
                    .fail(function() {
                        console.error('No se pudieron cargar las entidades para el select.');
                    });
            }


            // Usuario selecciona una entidad válida
            $('#entidad').on('select2:select', function() {
                Swal.fire({
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading()
                });
                tablaObligaciones.ajax.reload(null, false);
            });

            // Usuario limpia el select (si allowClear)
            $('#entidad').on('select2:clear', function() {
                if (typeof tablaObligaciones !== 'undefined') {
                    tablaObligaciones.clear().draw();
                }
            });


            // ===== Loader inicial (opcional) =====
            Swal.fire({
                title: 'Cargando',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $(document).on('hidden.bs.modal', '.modal', function() {
                // si no queda ningún modal visible, limpia todo
                if (!$('.modal.show').length) {
                    $('.modal-backdrop').remove();
                    $('body').removeClass('modal-open');
                } else {
                    // si queda otro modal abierto, restablece modal-open
                    $('body').addClass('modal-open');
                }
            });

            // ===== DataTable principal: OBLIGACIONES POR ENTIDAD (tab) =====
            const $tablaObligaciones = $('#tablaObligaciones');
            const tablaObligaciones = $tablaObligaciones.DataTable({
                destroy: true,
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.obtener_listado_obligaciones_por_entidad') }}",
                    type: "GET",
                    data: function(d) {
                        d.start = d.start || 0;
                        d.length = d.length || 10;
                        d.id_entidad = $('#entidad').val(); // entidad seleccionada
                        d.modulo = 1;
                    },
                    error: function(err) {
                        console.error("Error al cargar los datos: ", err);
                    },
                    complete: function(res) {
                        obligacionesEntidad = res.responseJSON?.data || [];
                        Swal.close();
                    },
                },
                pageLength: 10,
                columns: [{
                        data: 'obligacion',
                        width: '65%'
                    },
                    {
                        data: 'tiempo_presentacion',
                        width: '15%'
                    },
                    {
                        data: 'tipo_presentacion',
                        width: '15%'
                    },
                    {
                        data: 'btn',
                        width: '5%'
                    }
                ],
                order: [
                    [0, "asc"]
                ],
                createdRow: function(row) {
                    $(row).find(".truncate, .truncate2").each(function() {
                        $(this).attr("title", $(this).text());
                    });
                }
            });

            // Ajustar columnas de cualquiera DT visible al cambiar de pestaña
            $('a[data-toggle="tab"]').on('shown.bs.tab', function() {
                $.fn.dataTable.tables({
                    visible: true,
                    api: true
                }).columns.adjust();
            });

            // Poblar #entidad cuando entras al tab de Obligaciones
            $('a#tab-obligaciones').on('shown.bs.tab', function() {
                refreshEntidadesSelect();
            });

            // ===== Cambio de entidad -> recarga tabla
            $('#entidad').on('change', function(e) {
                const selected = $(this).val();
                const isUser = !!e.originalEvent; // true si el cambio fue por interacción del usuario

                if (selected === '-1' || !selected) {
                    // Si el cambio NO fue del usuario, no alertar: solo limpiar tabla.
                    if (!isUser) {
                        // Limpia/rehace tabla en blanco
                        if (typeof tablaObligaciones !== 'undefined') {
                            tablaObligaciones.clear().draw();
                        }
                        return;
                    }

                    // Cambio del usuario a valor inválido -> mostrar alert
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Por favor selecciona una entidad válida.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    return;
                }

                // Valor válido -> recargar tabla
                Swal.fire({
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading()
                });
                tablaObligaciones.ajax.reload(null, false);
            });


            // ===== Abrir modal para agregar obligaciones a la entidad =====
            $('#abrirModal').on('click', function(e) {
                e.preventDefault();

                const entidadId = $('#entidad').val();
                const entidadTxt = $('#entidad option:selected').text();

                if (entidadId === '-1' || !entidadId) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Por favor, selecciona una Entidad para poder registrar una Obligación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    return;
                }

                // Set info en el modal
                $('#nombreEntidadSeleccionada').text(entidadTxt);
                $('#entidad_id').val(entidadId);

                Swal.fire({
                    target: document.getElementById('ModalObligacion'),
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading()
                });

                // DataTable dentro del modal: catálogo de obligaciones
                const tablaModal = $('#dataTableObligaciones').DataTable({
                    destroy: true,
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: "{{ route('admin.obtener_listado_obligaciones') }}",
                        type: "GET",
                        data: function(d) {
                            d.start = d.start || 0;
                            d.length = d.length || 10;
                            d.tipo_boton = 2; // como tu código original
                            d.id_entidad = entidadId; // para marcar las ya asociadas
                        },
                        error: function(error) {
                            Swal.close();
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Ocurrió un error al cargar las obligaciones.',
                                confirmButtonText: 'Aceptar',
                                allowOutsideClick: false
                            }).then(() => $('#ModalObligacion').modal('hide'));
                            console.error("Error al cargar los datos: ", error);
                        },
                        complete: function(resp) {
                            obligaciones = resp.responseJSON?.data || [];
                            // precargar checks ya seleccionados
                            obligacionesSeleccionadas = obligaciones
                                .filter(o => o.selected === true)
                                .map(o => o.id);
                            Swal.close();
                        },
                    },
                    pageLength: 10,
                    columns: [{
                            data: 'obligacion',
                            width: '50%'
                        },
                        {
                            data: 'tiempo_presentacion',
                            width: '20%'
                        },
                        {
                            data: 'tipo_presentacion',
                            width: '20%'
                        },
                        {
                            data: 'btn',
                            width: '10%'
                        }
                    ],
                    order: [
                        [3, "desc"]
                    ],
                    createdRow: function(row) {
                        $(row).find(".truncate, .truncate2").each(function() {
                            $(this).attr("title", $(this).text());
                        });
                    },
                    columnDefs: [{
                        targets: 3,
                        orderable: true,
                        render: function(data, type, row) {
                            if (type === 'display') return data;
                            return row.selected ? 1 : 0; // para ordenar checked arriba
                        }
                    }]
                });

                $('#ModalObligacion').modal('show');
            });

            // Cerrar modal manualmente
            $('.cerrar-modal').on('click', function() {
                $('#ModalObligacion').modal('hide');
            });

            // Selección/deselección de obligaciones (checkboxes renderizados en la col "btn")
            $(document).on('click', '.seleccionar-obligacion', function() {
                const id = $(this).data('id');
                if ($(this).is(':checked')) {
                    if (!obligacionesSeleccionadas.includes(id)) obligacionesSeleccionadas.push(id);
                } else {
                    obligacionesSeleccionadas = obligacionesSeleccionadas.filter(x => x !== id);
                }
            });

            // Validaciones previas al registro
            function validarRegistro() {
                const entidadId = $('#entidad').val();
                if (entidadId === '-1' || !entidadId) {
                    Swal.fire({
                        target: document.getElementById('ModalObligacion'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Por favor, selecciona una Entidad para poder registrar una Obligación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    return false;
                }
                if (obligacionesSeleccionadas.length === 0) {
                    Swal.fire({
                        target: document.getElementById('ModalObligacion'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Por favor, selecciona al menos una obligación para agregar a la entidad',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    return false;
                }
                // Evita duplicados (usa "id" de la fila del listado ya asociado)
                const nuevas = obligacionesSeleccionadas.filter(
                    id => !obligacionesEntidad.some(oe => oe.id === id)
                );
                if (nuevas.length === 0) {
                    Swal.fire({
                        target: document.getElementById('ModalObligacion'),
                        icon: 'info',
                        title: 'Error',
                        text: 'Todas las obligaciones seleccionadas ya están registradas para esta entidad.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    return false;
                }
                return true;
            }

            // Agregar obligaciones seleccionadas a la entidad
            $('#agregarObligacion').on('click', async function() {
                if (!validarRegistro()) return;

                const formData = new FormData();
                formData.append('entidad_id', $('#entidad_id').val());
                obligacionesSeleccionadas.forEach(id => formData.append('obligaciones[]', id));

                const {
                    isConfirmed
                } = await Swal.fire({
                    target: document.getElementById('ModalObligacion'),
                    title: 'Agregar Obligaciones',
                    text: '¿Está seguro de que desea agregar las obligaciones seleccionadas a la entidad?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Aceptar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false
                });
                if (!isConfirmed) return;

                $.ajax({
                    url: "{{ route('admin.registrar_obligacion_entidad') }}",
                    type: "POST",
                    data: formData,
                    cache: false,
                    contentType: false,
                    processData: false,
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    }
                }).done(function(res) {
                    Swal.fire({
                        target: document.getElementById('ModalObligacion'),
                        icon: 'success',
                        title: 'Éxito',
                        text: res.success,
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        $('#ModalObligacion').modal('hide');
                        tablaObligaciones.ajax.reload(null, false);
                    });
                }).fail(function(res) {
                    if (res.status === 422 && res.responseJSON?.error) {
                        Swal.fire({
                            target: document.getElementById('ModalObligacion'),
                            icon: 'error',
                            title: 'Error',
                            text: res.responseJSON.error,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    } else {
                        Swal.fire({
                            target: document.getElementById('ModalObligacion'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error al registrar la Obligación.',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    }
                    console.error(res.responseText);
                });
            });

            // Eliminar obligación asociada (acciones en tabla principal)
            $(document).on('click', '.delete-obligacion', async function() {
                const entidadObligacionId = $(this).data('id');

                const {
                    isConfirmed
                } = await Swal.fire({
                    title: '¿Está seguro de que desea eliminar este registro?',
                    text: 'Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false
                });
                if (!isConfirmed) return;

                Swal.fire({
                    title: 'Cargando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: "{{ route('admin.eliminar_entidad_obligacion', ':id') }}".replace(
                        ':id', entidadObligacionId),
                    method: 'POST',
                    data: {
                        _token: CSRF
                    }
                }).done(function() {
                    Swal.close();
                    Swal.fire({
                        icon: 'success',
                        title: 'Éxito',
                        text: 'Registro eliminado correctamente.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        tablaObligaciones.ajax.reload(null, false);
                    });
                }).fail(function(xhr) {
                    console.error(xhr.responseText);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Hubo un problema al eliminar el Registro.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        tablaObligaciones.ajax.reload(null, false);
                    });
                });
            });

            // ===== Modificar obligación (modal de edición) =====
            $('#modificarObligacion').on('click', function() {
                Swal.fire({
                    target: document.getElementById('ModalModificarObligacion'),
                    title: 'Enviando datos para modificación de Obligación',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading()
                });

                const formData = new FormData(document.getElementById('ModalModificarObligacion'));
                $.ajax({
                    url: "{{ route('admin.modificar_entidad_obligacion') }}",
                    type: "POST",
                    data: formData,
                    cache: false,
                    contentType: false,
                    processData: false,
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    }
                }).done(function(res) {
                    Swal.close();
                    Swal.fire({
                        icon: 'success',
                        title: 'Éxito',
                        text: res.success || 'Obligación modificada correctamente',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    }).then(() => {
                        $('#ModalModificarObligacion').modal('hide');
                        tablaObligaciones.ajax.reload(null, false);
                    });
                }).fail(function(res) {
                    Swal.close();
                    const msg = (res.responseJSON && res.responseJSON.message) ? res.responseJSON
                        .message : 'Ocurrió un error al modificar la Obligación';
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: msg,
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                });
            });

            // ===== Botón "Más info" (logs de entidad_obligacion) =====
            $('#btn-more-info-obligacion').on('click', function() {
                const ins = entidad_obligacion_selected?.insert;
                const upd = entidad_obligacion_selected?.update;

                let lastItem = null;
                if (Array.isArray(upd) && upd.length > 0) {
                    lastItem = upd[upd.length - 1];
                } else {
                    lastItem = {
                        created_at: 'No hay modificaciones',
                        user: {
                            name: 'N/A'
                        }
                    };
                }

                const formatDate = (dateString) => {
                    if (dateString === 'No hay modificaciones') return dateString;
                    const options = {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    };
                    return new Date(dateString).toLocaleDateString('es-ES', options);
                };

                const formattedCreatedAt = ins ? formatDate(ins.created_at) : 'N/A';
                const formattedUpdatedAt = formatDate(lastItem?.created_at);

                Swal.fire({
                    target: document.getElementById('ModalModificarObligacion'),
                    title: 'Información adicional',
                    html: `
                <div class="container">
                    <div class="row"><div class="col-12">
                        <h5><strong>Creación</strong></h5>
                        <p><strong>Usuario:</strong> ${ins?.user?.name ?? 'N/A'}</p>
                        <p><strong>Fecha de creación:</strong> ${formattedCreatedAt}</p>
                    </div></div>
                    <div class="row"><div class="col-12">
                        <h5><strong>Última modificación</strong></h5>
                        <p><strong>Usuario:</strong> ${lastItem?.user?.name ?? 'N/A'}</p>
                        <p><strong>Fecha de modificación:</strong> ${formattedUpdatedAt}</p>
                    </div></div>
                </div>
            `,
                    showCloseButton: true,
                    showConfirmButton: true,
                    allowOutsideClick: false
                });
            });

            // ===== Integración con el tab de Entidades =====
            // Si desde el tab de Entidades se crea/modifica/borra una entidad, puedes recargar la tabla/lista:
            $(document).on('confecam.entidades.updated', function(_e, payload) {
                // payload esperado: { action: 'create'|'update'|'delete', id: <idEntidad> }
                if (payload?.action === 'create') {
                    // Repoblar y seleccionar la recién creada (si viene id)
                    refreshEntidadesSelect({
                        selectedId: payload.id ?? null
                    });
                } else if (payload?.action === 'update') {
                    // Actualizar opciones manteniendo selección si aplica
                    refreshEntidadesSelect();
                } else if (payload?.action === 'delete') {
                    // Si se borró la entidad seleccionada, resetear
                    const current = $('#entidad').val();
                    if (current === String(payload.id)) {
                        refreshEntidadesSelect({
                            selectedId: '-1'
                        });
                    } else {
                        refreshEntidadesSelect();
                    }
                } else {
                    // Fallback
                    refreshEntidadesSelect();
                }
            });
        });
    </script>

    {{-- ==================== SCRIPT QUE MANEJA EL TAB DE MANTENIMIENTO DE OBLIGACIONES ==================== --}}
    <script>
        $(document).ready(function() {

            // --- Reparar botones de cierre de modales bloqueados ---
            $(document).on('click', '[data-dismiss="modal"]', function(e) {
                e.preventDefault(); // Evita que otro script anule el click
                e.stopPropagation(); // Detiene propagación hacia scripts globales
                e.stopImmediatePropagation(); // Detiene incluso los interceptores previos

                // Cierra el modal más cercano al botón clickeado
                const $modal = $(this).closest('.modal');
                if ($modal.length) {
                    $modal.modal('hide');
                }
            });
            // ------------------------------------------------------

            // Verifica permisos y elementos necesarios
            const canViewMto = window.CONFECAM?.canViewObligacionesMto === true;
            const $pane = $('#pane-obligaciones-mto');
            const $DTMTO = $('#tablaObligacionesMto');
            if (!(canViewMto && $pane.length && $DTMTO.length)) return;

            let obligacion_selected_mto = null;
            const CSRF = $('meta[name="csrf-token"]').attr('content');

            // URLs del <table>
            const URL_TABLA_PRINCIPAL = $DTMTO.data('url-tabla-principal');
            const URL_DETALLE_OBLIGACION = $DTMTO.data('url-detalle-obligacion'); // .../__ID__
            const URL_ELIMINAR_OBLIGACION = $DTMTO.data('url-eliminar-obligacion'); // .../__ID__
            const URL_REGISTRAR_OBLIGACION = $DTMTO.data('url-registrar-obligacion');
            const URL_MODIFICAR_OBLIGACION = $DTMTO.data('url-modificar-obligacion');

            const URL_CHECK = $('#ModalObligacionMto').data('url-check') || $('#ModalModificarObligacionMto').data(
                'url-check');
            const urlWithId = (base, id) => String(base).replace('__ID__', id);

            // ==== Select2 dentro de cada modal (dropdownParent correcto) ====
            function initSelect2Mto() {
                $('#tiempo_presentacion_mto').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalObligacionMto')
                });
                $('#tipo_presentacion_mto').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalObligacionMto')
                });

                $('#tiempo_presentacion_mod_mto').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarObligacionMto')
                });
                $('#tipo_presentacion_mod_mto').select2({
                    width: '100%',
                    placeholder: 'Seleccionar',
                    allowClear: true,
                    dropdownParent: $('#ModalModificarObligacionMto')
                });
            }
            initSelect2Mto();

            // ==== Reglas tiempo/tipo ====
            function setLock($el, locked) {
                $el.data('locked', !!locked);
                $el.prop('disabled', !!locked).trigger('change.select2');
            }

            function applyTipoPresentacionRules($tiempo, $tipo, $help) {
                if ($tipo.data('locked') === true) {
                    $tipo.prop('disabled', true).trigger('change.select2');
                    if ($help && $help.length) $help.removeClass('d-none').text(
                        'Bloqueado porque la obligación está en uso: solo puede editarse el nombre.');
                    return;
                }
                const v = String($tiempo.val() ?? '');
                const mustDisable = (v === '' || v === '-1' || v === '1'); // 1 = Única vez
                if (mustDisable) {
                    $tipo.val('-1').trigger('change');
                    $tipo.prop('disabled', true).trigger('change.select2');
                    if ($help && $help.length) {
                        $help.removeClass('d-none').text(v === '1' ?
                            'No aplica Tipo de presentación para “Única vez”.' :
                            'Se habilitará cuando selecciones un tiempo de presentación.');
                    }
                } else {
                    $tipo.prop('disabled', false).trigger('change.select2');
                    if ($help && $help.length) $help.addClass('d-none').text('');
                }
            }

            $('#tiempo_presentacion_mto').on('change', function() {
                applyTipoPresentacionRules($('#tiempo_presentacion_mto'), $('#tipo_presentacion_mto'), $(
                    '#tpHelp_mto'));
            });
            $('#tiempo_presentacion_mod_mto').off('change._tpRule').on('change._tpRule', function() {
                applyTipoPresentacionRules($('#tiempo_presentacion_mod_mto'), $(
                    '#tipo_presentacion_mod_mto'), $('#tpHelp_mod_mto'));
            });

            $('#tipo_presentacion_mto, #tipo_presentacion_mod_mto').prop('disabled', true);
            applyTipoPresentacionRules($('#tiempo_presentacion_mto'), $('#tipo_presentacion_mto'), $(
                '#tpHelp_mto'));

            // ==== DataTable ====
            Swal.fire({
                title: 'Cargando',
                text: 'Por favor espere',
                icon: 'info',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            const tableMto = $DTMTO.DataTable({
                destroy: true,
                processing: true,
                serverSide: true,
                ajax: {
                    url: URL_TABLA_PRINCIPAL,
                    type: 'GET',
                    data: d => {
                        d.start = d.start || 0;
                        d.length = d.length || 10;
                        d.tipo_boton = 1;
                    },
                    error: err => console.error('Error al cargar los datos: ', err),
                    complete: () => Swal.close()
                },
                pageLength: 10,
                columns: [{
                        data: 'obligacion',
                        width: '60%'
                    },
                    {
                        data: 'tiempo_presentacion',
                        width: '15%'
                    },
                    {
                        data: 'tipo_presentacion',
                        width: '15%'
                    },
                    {
                        data: 'btn',
                        width: '10%'
                    }
                ],
                order: [
                    [0, 'asc']
                ],
                createdRow: function(row) {
                    $(row).find('.truncate, .truncate2').each(function() {
                        $(this).attr('title', $(this).text());
                    });
                }
            });

            // BS4 tabs
            $('a[data-toggle="tab"]').on('shown.bs.tab', function() {
                $.fn.dataTable.tables({
                    visible: true,
                    api: true
                }).columns.adjust();
            });

            // ==== Helpers ====
            const toUpperLive = (sel) => {
                let composing = false;

                // Detecta si el usuario está escribiendo con un método de entrada (acentos, etc.)
                $(document).on('compositionstart', sel, function() {
                    composing = true;
                });

                $(document).on('compositionend', sel, function() {
                    composing = false;
                    transform(this);
                });

                // Manejo normal de inputs
                $(document).on('input', sel, function() {
                    if (composing) return; // no procesar mientras el usuario compone caracteres
                    transform(this);
                });

                function transform(el) {
                    // Guarda la posición actual del cursor
                    const start = el.selectionStart;
                    const end = el.selectionEnd;
                    const oldV = el.value;
                    const upV = oldV.toLocaleUpperCase('es'); // usa locale español

                    // Solo actualiza si cambió realmente
                    if (oldV !== upV) {
                        el.value = upV;

                        // Restaura posición del cursor (si el input lo permite)
                        if (typeof start === 'number' && typeof end === 'number') {
                            try {
                                el.setSelectionRange(start, end);
                            } catch (_) {
                                /* algunos tipos de input no soportan selección */
                            }
                        }
                    }
                }
            };

            toUpperLive('#obligacion_mto');
            toUpperLive('#obligacion_mod_mto');

            // ==== Abrir modal Crear====
            $('#btn-agregar-mto').on('click', function() {
                try {
                    Swal.close();
                } catch (_) {}
                $('.modal-backdrop').remove(); // limpia residuos
                $('body').removeClass('modal-open'); // limpia residuos
                $('#ModalObligacionMto').appendTo('body').modal({
                    backdrop: 'static',
                    keyboard: false,
                    show: true
                });
            });

            // ==== Guardar (Crear) ====
            $('#btn-register-obligacion-mto').off('click.mto').on('click.mto', function() {
                if (!$('#obligacion_mto').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalObligacionMto'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el nombre de la Obligación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#obligacion_mto').focus();
                    return;
                }
                if (!$('#tiempo_presentacion_mto').val() || $('#tiempo_presentacion_mto').val() === '-1') {
                    Swal.fire({
                        target: document.getElementById('ModalObligacionMto'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar el Tiempo de Presentación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#tiempo_presentacion_mto').focus();
                    return;
                }
                if (!$('#tipo_presentacion_mto').prop('disabled') && (!$('#tipo_presentacion_mto').val() ||
                        $('#tipo_presentacion_mto').val() === '-1')) {
                    Swal.fire({
                        target: document.getElementById('ModalObligacionMto'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar el Tipo de Presentación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#tipo_presentacion_mto').focus();
                    return;
                }

                $.ajax({
                    url: URL_CHECK,
                    type: 'POST',
                    data: {
                        obligacion: $('#obligacion_mto').val(),
                        _token: CSRF
                    }
                }).done(async function(resp) {
                    if (resp.similar && resp.similar.length > 0) {
                        const txt =
                            `Se encontraron registros similares:\n- ${resp.similar.join('\n- ')}\n\n¿Registrar de todas formas?`;
                        const {
                            isConfirmed
                        } = await Swal.fire({
                            target: document.getElementById('ModalObligacionMto'),
                            title: 'Registros similares encontrados',
                            text: txt,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Registrar de todas formas',
                            cancelButtonText: 'Cancelar',
                            allowOutsideClick: false
                        });
                        if (!isConfirmed) return;
                    }
                    registrarObligacionMto();
                }).fail(function() {
                    Swal.fire({
                        target: document.getElementById('ModalObligacionMto'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al verificar registros similares. Intente nuevamente.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                });
            });

            function forceCloseModal($modal) {
                try {
                    $modal.modal('hide');
                } catch (_) {}
                $modal.removeClass('show')
                    .attr('aria-hidden', 'true')
                    .css('display', 'none');
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open');
            }

            // === CREAR ===
            function registrarObligacionMto() {
                const modalEl = document.getElementById('ModalObligacionMto');
                const formEl = document.getElementById('formObligacionMto');
                const formData = new FormData(formEl);

                Swal.fire({
                    target: modalEl, // loader anclado al modal (OK)
                    title: 'Enviando datos para registro',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: URL_REGISTRAR_OBLIGACION,
                        type: 'POST',
                        data: formData,
                        dataType: 'json',
                        cache: false,
                        contentType: false,
                        processData: false,
                        headers: {
                            'X-CSRF-TOKEN': CSRF
                        }
                    })
                    .done(function(res) {
                        Swal.close();

                        // CIERRE FORZADO DEL MODAL (clave)
                        const $m = $('#ModalObligacionMto');
                        forceCloseModal($m);

                        // Pequeño retardo para asegurar que el DOM quedó limpio
                        setTimeout(() => {
                            Swal.fire({
                                icon: 'success',
                                title: 'Éxito',
                                text: res.success || 'Obligación registrada correctamente',
                                confirmButtonText: 'Aceptar',
                                allowOutsideClick: false
                            }).then(() => {
                                formEl.reset();
                                $('#tipo_presentacion_mto')
                                    .val('-1').trigger('change')
                                    .prop('disabled', true);
                                $('#tpHelp_mto')
                                    .removeClass('d-none')
                                    .text(
                                        'Se habilitará cuando selecciones un tiempo de presentación.'
                                    );
                                tableMto.ajax.reload(null, false);
                            });
                        }, 80); // 50–120ms suele ir perfecto en BS4
                    })
                    .fail(function(res) {
                        Swal.close();
                        const msg = (res.status === 422 && res.responseJSON?.error) ?
                            res.responseJSON.error :
                            'Ocurrió un error al registrar la obligación';
                        // Importante: NO ancles este Sweet al modal (ya lo vamos a cerrar/forzar)
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: msg,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        console.error(res.responseText);
                    });
            }



            // ==== Abrir modal Editar ====
            $(document).on('click', '.open-modal-obligaciones', function() {
                const id = $(this).data('id');

                Swal.fire({
                    title: 'Cargando datos',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                        url: urlWithId(URL_DETALLE_OBLIGACION, id),
                        method: 'GET',
                        dataType: 'json'
                    })
                    .done(function(resp) {
                        obligacion_selected_mto = resp;

                        $('#obligacion_id_mto').val(resp.id);
                        $('#obligacion_mod_mto').val(resp.obligacion);

                        $('#tiempo_presentacion_mod_mto').val(String(resp.id_tiempo_presentacion))
                            .trigger('change');
                        $('#tipo_presentacion_mod_mto').val(resp.id_tipo_presentacion ? String(resp
                            .id_tipo_presentacion) : '-1').trigger('change');

                        const bloquea = !!resp.bloquea_campos_criticos;
                        $('#alertBloqueo_mto').addClass('d-none').text('');

                        if (bloquea) {
                            setLock($('#tiempo_presentacion_mod_mto'), true);
                            setLock($('#tipo_presentacion_mod_mto'), true);
                            const msg = resp.mensaje_bloqueo ||
                                'Esta obligación está en uso: solo puede editarse el nombre.';
                            $('#alertBloqueo_mto').removeClass('d-none').text(msg);
                        } else {
                            setLock($('#tiempo_presentacion_mod_mto'), false);
                            setLock($('#tipo_presentacion_mod_mto'), false);
                        }

                        setTimeout(() => applyTipoPresentacionRules($('#tiempo_presentacion_mod_mto'),
                            $('#tipo_presentacion_mod_mto'), $('#tpHelp_mod_mto')), 0);

                        Swal.close();
                        $('#ModalModificarObligacionMto').modal({
                            backdrop: 'static',
                            keyboard: false
                        }).modal('show');
                    })
                    .fail(function(xhr) {
                        Swal.close();
                        console.error(xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'No se pudo cargar la Obligación',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                    });
            });

            // ==== Guardar (Editar) ====
            $('#btn-modificar-obligacion-mto').on('click', function() {
                const enUso = !!(obligacion_selected_mto && obligacion_selected_mto.en_uso);

                if (!$('#obligacion_mod_mto').val()) {
                    Swal.fire({
                        target: document.getElementById('ModalModificarObligacionMto'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe ingresar el nombre de la Obligación',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    $('#obligacion_mod_mto').focus();
                    return;
                }
                if (!enUso) {
                    if (!$('#tiempo_presentacion_mod_mto').val() || $('#tiempo_presentacion_mod_mto')
                        .val() === '-1') {
                        Swal.fire({
                            target: document.getElementById('ModalModificarObligacionMto'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Debe seleccionar el Tiempo de Presentación',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        $('#tiempo_presentacion_mod_mto').focus();
                        return;
                    }
                    if (!$('#tipo_presentacion_mod_mto').prop('disabled') && (!$(
                                '#tipo_presentacion_mod_mto').val() || $('#tipo_presentacion_mod_mto')
                            .val() === '-1')) {
                        Swal.fire({
                            target: document.getElementById('ModalModificarObligacionMto'),
                            icon: 'error',
                            title: 'Error',
                            text: 'Debe seleccionar el Tipo de Presentación',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        });
                        $('#tipo_presentacion_mod_mto').focus();
                        return;
                    }
                }

                $.ajax({
                    url: URL_CHECK,
                    type: 'POST',
                    data: {
                        obligacion: $('#obligacion_mod_mto').val(),
                        obligacion_id: $('#obligacion_id_mto').val(),
                        _token: CSRF
                    }
                }).done(async function(resp) {
                    if (resp.similar && resp.similar.length > 0) {
                        const txt =
                            `Se encontraron registros similares:\n- ${resp.similar.join('\n- ')}\n\n¿Modificar de todas formas?`;
                        const {
                            isConfirmed
                        } = await Swal.fire({
                            target: document.getElementById(
                                'ModalModificarObligacionMto'),
                            title: 'Registros similares encontrados',
                            text: txt,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Modificar de todas formas',
                            cancelButtonText: 'Cancelar',
                            allowOutsideClick: false
                        });
                        if (!isConfirmed) return;
                    }
                    modificarObligacionMto();
                }).fail(function() {
                    Swal.fire({
                        target: document.getElementById('ModalModificarObligacionMto'),
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al verificar registros similares. Intente nuevamente.',
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                });
            });

            // === EDITAR ===
            function modificarObligacionMto() {
                const modalEl = document.getElementById('ModalModificarObligacionMto');
                const formEl = document.getElementById('formModificarObligacionMto');
                const formData = new FormData(formEl);

                Swal.fire({
                    target: modalEl,
                    title: 'Enviando datos para la modificación',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: URL_MODIFICAR_OBLIGACION,
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    cache: false,
                    contentType: false,
                    processData: false,
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    }
                }).done(function(res) {
                    Swal.close(); // cierra el loader

                    const $m = $('#ModalModificarObligacionMto');
                    $m.one('hidden.bs.modal', function() {
                        Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: res.success || 'Obligación modificada correctamente',
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        }).then(() => {
                            tableMto.ajax.reload(null, false);
                        });
                    });

                    $m.modal('hide');
                }).fail(function(xhr) {
                    Swal.close();
                    let backendMsg = (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON
                            .message)) ||
                        (xhr.responseText || '').toString().trim();
                    let friendlyMsg;
                    switch (xhr.status) {
                        case 409:
                            friendlyMsg = backendMsg ||
                                'No se puede modificar Tiempo/Tipo de presentación porque la obligación ya está en uso.';
                            break;
                        case 422:
                            if (xhr.responseJSON && xhr.responseJSON.errors) {
                                const firstKey = Object.keys(xhr.responseJSON.errors)[0];
                                friendlyMsg = xhr.responseJSON.errors[firstKey][0];
                            } else friendlyMsg = backendMsg || 'Datos inválidos.';
                            break;
                        case 404:
                            friendlyMsg = backendMsg || 'La Obligación no existe.';
                            break;
                        case 403:
                            friendlyMsg = backendMsg ||
                                'No tienes permisos para modificar esta obligación.';
                            break;
                        default:
                            friendlyMsg = backendMsg || 'Ocurrió un error al modificar la obligación.';
                            break;
                    }
                    Swal.fire({
                        target: modalEl,
                        icon: 'error',
                        title: 'Error',
                        text: friendlyMsg,
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                    console.error('UPDATE obligacion (mto) error:', {
                        status: xhr.status,
                        backendMsg,
                        xhr
                    });
                });
            }


            // ==== Eliminar ====
            $(document).on('click', '.delete-obligacion-mto', async function() {
                const id = $(this).data('id');
                const {
                    isConfirmed
                } = await Swal.fire({
                    title: '¿Está seguro de eliminar este registro?',
                    text: 'Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false
                });
                if (!isConfirmed) return;

                Swal.fire({
                    title: 'Eliminando',
                    text: 'Por favor espere',
                    icon: 'info',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: urlWithId(URL_ELIMINAR_OBLIGACION, id),
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': CSRF
                    },
                    dataType: 'json'
                }).done(function(res) {
                    const msg = (res && (res.message || res.success || res.msg)) ||
                        'Registro eliminado correctamente.';
                    Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: msg,
                            confirmButtonText: 'Aceptar',
                            allowOutsideClick: false
                        })
                        .then(() => tableMto.ajax.reload(null, false));
                }).fail(function(xhr) {
                    let backendMsg = (xhr.responseJSON && (xhr.responseJSON.message || xhr
                        .responseJSON.error)) || (xhr.responseText || '').toString().trim();
                    let friendlyMsg;
                    switch (xhr.status) {
                        case 409:
                            friendlyMsg = backendMsg ||
                                'No se puede eliminar: la obligación está asignada o tiene registros asociados.';
                            break;
                        case 404:
                            friendlyMsg = backendMsg || 'Obligación no encontrada.';
                            break;
                        case 403:
                            friendlyMsg = backendMsg ||
                                'No tienes permisos para realizar esta acción.';
                            break;
                        case 422:
                            if (xhr.responseJSON && xhr.responseJSON.errors) {
                                const firstKey = Object.keys(xhr.responseJSON.errors)[0];
                                friendlyMsg = xhr.responseJSON.errors[firstKey][0];
                            } else friendlyMsg = backendMsg || 'Datos inválidos.';
                            break;
                        case 500:
                            friendlyMsg = backendMsg || 'Error interno del servidor.';
                            break;
                        default:
                            friendlyMsg = backendMsg ||
                                'Hubo un problema al eliminar el registro.';
                            break;
                    }
                    console.error('DELETE obligacion (mto) error:', {
                        status: xhr.status,
                        backendMsg,
                        xhr
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: friendlyMsg,
                        confirmButtonText: 'Aceptar',
                        allowOutsideClick: false
                    });
                });
            });

            // ==== Más info ====
            // --- Config TZ: Quito, Ecuador ---
            const APP_TZ = 'America/Guayaquil';

            const dtf = new Intl.DateTimeFormat('es-EC', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
                timeZone: APP_TZ
            });

            // Normaliza y muestra SIEMPRE en APP_TZ
            function formatDateEC(d) {
                if (!d || d === 'No hay modificaciones') return d || 'N/A';

                // Si viene sin zona horaria (ej: "YYYY-MM-DD HH:mm:ss"), lo tratamos como UTC agregando 'Z'
                let iso = d;
                if (typeof d === 'string') {
                    const hasTZ = /[zZ]|[+\-]\d{2}:?\d{2}$/.test(d); // termina en Z o +00:00
                    if (!hasTZ) {
                        iso = d.replace(' ', 'T') + 'Z';
                    }
                }

                const date = new Date(iso);
                if (isNaN(date.getTime())) return d; // fallback defensivo

                return dtf.format(date);
            }

            // ===================== Info (logs) =====================
            $('#btn-more-info-obligacion-mto').off('click.moreinfo').on('click.moreinfo', function() {
                const ins = obligacion_selected_mto?.insert;
                const upd = obligacion_selected_mto?.update;

                let lastItem = null;
                if (Array.isArray(upd) && upd.length > 0) lastItem = upd[upd.length - 1];
                else lastItem = {
                    created_at: 'No hay modificaciones',
                    user: {
                        name: 'N/A'
                    }
                };

                const createdAt = ins ? formatDateEC(ins.created_at) : 'N/A';
                const updatedAt = formatDateEC(lastItem?.created_at);

                Swal.fire({
                    target: document.getElementById('ModalModificarObligacionMto'),
                    title: 'Información adicional',
                    html: `
                            <div class="container">
                                <div class="row">
                                    <div class="col-12">
                                        <h5><strong>Creación</strong></h5>
                                        <p><strong>Usuario:</strong> ${ins?.user?.name ?? 'N/A'}</p>
                                        <p><strong>Fecha de creación:</strong> ${createdAt}</p>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-12">
                                        <h5><strong>Última modificación</strong></h5>
                                        <p><strong>Usuario:</strong> ${lastItem?.user?.name ?? 'N/A'}</p>
                                        <p><strong>Fecha de modificación:</strong> ${updatedAt}</p>
                                    </div>
                                </div>
                            </div>`,
                    showCloseButton: true,
                    showConfirmButton: true,
                    allowOutsideClick: false
                });
            });


            // ==== Limpieza de backdrop pegado al cerrar cualquier modal ====
            $('#ModalObligacionMto, #ModalModificarObligacionMto').on('hidden.bs.modal', function() {
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open');
            });

            // Reset específico del modal editar
            $('#ModalModificarObligacionMto').on('hidden.bs.modal', function() {
                setLock($('#tiempo_presentacion_mod_mto'), false);
                setLock($('#tipo_presentacion_mod_mto'), true);
                $('#tipo_presentacion_mod_mto').val('-1').trigger('change.select2');
                $('#tpHelp_mod_mto').text('Se habilitará cuando selecciones un tiempo de presentación.')
                    .removeClass('d-none');
                $('#alertBloqueo_mto').addClass('d-none').text('');
                obligacion_selected_mto = null;
            });
        });
    </script>
@endsection
