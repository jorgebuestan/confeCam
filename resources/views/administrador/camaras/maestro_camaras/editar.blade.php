<div class="container">
    <form enctype="multipart/form-data" class="modal fade" id="ModalModificarCamara" tabindex="-1"
        aria-labelledby="ModalModificarCamaraLabel" aria-hidden="true">
        @csrf
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalModificarCamaraLabel"><b>Modificar Cámara</b></h5>
                    <button type="button" class="btn btn-warning" id="btn-more-info">
                        <i class="fas fa-info"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="tabs">
                                    <ul class="nav nav-tabs">
                                        <li class="nav-item active">
                                            <a class="nav-link" data-bs-target="#datos_generales_mod"
                                                href="#datos_generales_mod" data-bs-toggle="tab">Datos Generales
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-bs-target="#datos_tributarios_mod"
                                                href="#datos_tributarios_mod" data-bs-toggle="tab">Datos
                                                Tributarios</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-bs-target="#datos_tributarios_mod"
                                                href="#datos_tributarios_mod" data-bs-toggle="tab">Establecimientos</a>
                                        </li>
                                    </ul>
                                    <div class="tab-content">
                                        <div id="datos_generales_mod" class="tab-pane active">
                                            <div class="row my-2 mt-2">
                                                <div class="col-md-12">
                                                    <h2 class="card-title">Datos Generales</h2>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-4 gap-1">
                                                    <label>Fecha de Inscripción/Afiliación</label>
                                                    <input type="text" data-plugin-datepicker class="form-control"
                                                        name="fecha_ingreso_mod" id="fecha_ingreso_mod"
                                                        placeholder="Fecha de Inscripción/Afiliación">
                                                    <input type="hidden" id="camara_id" name="camara_id">
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>RUC</label>
                                                    <input type="text" class="form-control" name="ruc_mod"
                                                        id="ruc_mod" placeholder="RUC de la Cámara">
                                                    <div id="error-ruc-mod" style="color: red; display: none;">El RUC
                                                        debe tener 13 dígitos.</div>
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Razón Social</label>
                                                    <input type="text" class="form-control" name="razon_social_mod"
                                                        id="razon_social_mod" placeholder="Razón Social">
                                                </div>
                                            </div>
                                            <div class="row my-2 mt-4">
                                                <div class="col-md-12">
                                                    <h2 class="card-title">Información del Representante Legal</h2>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Cédula Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="cedula_representante_legal_mod"
                                                        id="cedula_representante_legal_mod"
                                                        placeholder="Cédula Representante Legal">
                                                    <div id="error-cedula-mod" style="color: red; display: none;">La
                                                        Cédula debe tener 10 dígitos.</div>
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Nombre Completo Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="representante_legal_mod"
                                                        id="representante_legal_mod"
                                                        placeholder="Nombre completo del Representante Legal">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6">
                                                    <label>Teléfono Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="telefono_representante_legal_mod"
                                                        id="telefono_representante_legal_mod"
                                                        placeholder="Teléfono Representante Legal">
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Correo Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="correo_representante_legal_mod"
                                                        id="correo_representante_legal_mod"
                                                        placeholder="Correo Representante Legal">
                                                    <div id="error-correo-mod" style="color: red; display: none;">
                                                        Ingrese un correo electrónico válido.</div>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Cargo Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="cargo_representante_legal_mod"
                                                        id="cargo_representante_legal_mod"
                                                        placeholder="Cargo Representante Legal">
                                                </div>
                                                <div class="col-md-6">
                                                    <label>Dirección Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="direccion_representante_legal_mod"
                                                        id="direccion_representante_legal_mod"
                                                        placeholder="Dirección Representante Legal">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-12">
                                                    <label>Logo</label>
                                                    <div class="logo-upload-wrapper">
                                                        <div class="logo-dropzone" id="logo-dropzone-mod">
                                                            <input type="file" class="logo-input" id="file_mod"
                                                                name="file_mod" accept="image/*">
                                                            <input type="hidden" name="tipoDoc" value="1">
                                                            <div class="logo-placeholder">
                                                                <i class="fas fa-cloud-upload-alt logo-icon"></i>
                                                                <p class="logo-placeholder-title">
                                                                    Arrastra el logo o <span
                                                                        class="logo-highlight">haz clic aquí</span>
                                                                </p>
                                                                <p class="logo-placeholder-note">
                                                                    Formatos permitidos: JPG, PNG, SVG. Tamaño máximo
                                                                    10&nbsp;MB.
                                                                </p>
                                                            </div>
                                                            <a class="logo-preview-link d-none" href="#"
                                                                target="_blank" rel="noopener">
                                                                <img class="logo-preview" src="#"
                                                                    alt="Vista previa del logo">
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div id="datos_tributarios_mod" class="tab-pane">
                                            <div class="row my-2">
                                                <div class="col-md-12">
                                                    <h2 class="card-title">Datos Principales</h2>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-4 gap-1">
                                                    <label>Tipo de Régimen</label>
                                                    <select id="tipo_regimen_mod" name="tipo_regimen_mod"
                                                        class="form-control populate">
                                                        <option value=-1>Seleccionar</option>
                                                        @foreach ($regimen as $id => $descripcion)
                                                            <option value="{{ $id }}">{{ $descripcion }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Agente de Retención</label>
                                                    <select id="agente_retencion_mod" name="agente_retencion_mod"
                                                        class="form-control populate">
                                                        <option value=-1>Seleccionar</option>
                                                        <option value=1>Si</option>
                                                        <option value=2>No</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Contribuyente Especial</label>
                                                    <select id="contribuyente_especial_mod"
                                                        name="contribuyente_especial_mod"
                                                        class="form-control populate">
                                                        <option value=-1>Seleccionar</option>
                                                        <option value=1>Si</option>
                                                        <option value=2>No</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-4 gap-1">
                                                    <label>Fecha de Inicio de Actividades</label>
                                                    <input type="text" data-plugin-datepicker class="form-control"
                                                        name="fecha_registro_mod" id="fecha_registro_mod"
                                                        placeholder="Fecha de Inicio de Actividades">
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Fecha de Constitución</label>
                                                    <input type="text" data-plugin-datepicker class="form-control"
                                                        name="fecha_constitucion_mod" id="fecha_constitucion_mod"
                                                        placeholder="Fecha de Constitución">
                                                    <div id="error-fecha-constitucion-mod"
                                                        style="color: red; display: none;">La fecha de constitución
                                                        debe ser menor a la fecha de registro.</div>
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Años de Creación</label>
                                                    <input type="text" class="form-control"
                                                        name="anios_creacion_mod" id="anios_creacion_mod"
                                                        placeholder="Años de Creación" disabled>
                                                </div>
                                            </div>
                                            <div class="row my-2 mt-4">
                                                <div class="col-md-12">
                                                    <h2 class="card-title">Dirección Principal</h2>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>País</label>
                                                    <select id="pais_mod" name="pais_mod"
                                                        class="form-control populate">
                                                        <option value=-1>Seleccionar</option>
                                                        @foreach ($paises as $id => $nombre)
                                                            <option value={{ $id }}
                                                                {{ $id == 57 ? 'selected' : '' }}>
                                                                {{ $nombre }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Provincia</label>
                                                    <select id="provincia_mod" name="provincia_mod"
                                                        class="form-control populate">
                                                        <option value=-1>Seleccionar</option>
                                                        @foreach ($provincias as $id => $nombre)
                                                            <option value={{ $id }}
                                                                {{ $id == 2 ? 'selected' : '' }}>
                                                                {{ $nombre }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Cantón</label>
                                                    <select id="canton_mod" name="canton_mod"
                                                        class="form-control populate">
                                                        <option value=-1 selected>Seleccionar</option>
                                                        @foreach ($cantones as $id => $nombre)
                                                            <option value={{ $id }}
                                                                {{ $id == 2 ? 'selected' : '' }}>
                                                                {{ $nombre }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Parroquia</label>
                                                    <select id="parroquia_mod" name="parroquia_mod"
                                                        class="form-control populate">
                                                        <option value=-1>Seleccionar</option>
                                                        @foreach ($parroquias as $id => $nombre)
                                                            <option value={{ $id }}>
                                                                {{ $nombre }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Calle</label>
                                                    <input type="text" class="form-control" name="calle_mod"
                                                        id="calle_mod" placeholder="Calle">
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Manzana</label>
                                                    <input type="text" class="form-control" name="manzana_mod"
                                                        id="manzana_mod" placeholder="Manzana">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Número</label>
                                                    <input type="text" class="form-control" name="numero_mod"
                                                        id="numero_mod" placeholder="Número">
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Intersección</label>
                                                    <input type="text" class="form-control"
                                                        name="interseccion_mod" id="interseccion_mod"
                                                        placeholder="Intersección">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-12 gap-1">
                                                    <label>Referencia Ubicación</label>
                                                    <input type="text" class="form-control" name="referencia_mod"
                                                        id="referencia_mod" placeholder="Referencia Ubicación">
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    &nbsp;
                                                </div>
                                            </div>
                                            <div class="row my-2">
                                                <div class="col-md-12">
                                                    <h2 class="card-title">Establecimientos</h2>
                                                </div>
                                            </div>
                                            <div class="row my-2">
                                                <div class="col-md-1">
                                                    <b>Abiertos:</b>
                                                </div>
                                                <div class="col-md-1">
                                                    <span id="abiertos-count">0</span>
                                                </div>
                                                <div class="col-md-1">
                                                    <b>Cerrados:</b>
                                                </div>
                                                <div class="col-md-1">
                                                    <span id="cerrados-count">0</span>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    &nbsp;
                                                </div>
                                            </div>
                                            <div class="row my-3">
                                                <div class="col-md-12 mb-1">
                                                    <h2 class="card-title">Actividades Económicas</h2>
                                                    <small class="text-info d-block"><i
                                                            class="fas fa-info-circle"></i>
                                                        Selecciona un máximo de 5 actividades
                                                    </small>
                                                </div>
                                            </div>

                                            <div class="row mb-2 mt-1">
                                                <div class="col-md-12 gap-1">
                                                    <select name="actividad_economica_mod[]"
                                                        id="actividad_economica_mod" multiple>
                                                        @foreach ($actividadesEconomicas as $id => $descripcion)
                                                            <option value="{{ $id }}">{{ $descripcion }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <input type="hidden" id="hiddenSelectedItemsMod"
                                                        name="actividad_economica_seleccionados_mod">
                                                </div>
                                            </div>

                                            <div class="row mb-2">
                                                <div class="col-md-12 gap-1">
                                                    <div class="container-selected-items">
                                                        <div id="selectedItemsContainer_mod" class="selected-items">
                                                            <strong>Seleccionados:</strong>
                                                            <div id="selectedList_mod"></div>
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
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btn-close"
                        data-dismiss="modal">Cerrar</button>&nbsp;
                    <button type="button" class="btn btn-primary" id="btn-modificar-camara">Guardar Cambios</button>
                </div>
            </div>
        </div>
    </form>
</div>

@push('styles')
    <style>
        #abiertos-count,
        #cerrados-count {
            margin-left: .25rem;
        }
    </style>
@endpush
