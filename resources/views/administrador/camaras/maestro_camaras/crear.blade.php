<div class="container">
    <!-- Modal -->
    <form enctype="multipart/form-data" class="modal fade" id="ModalCamara" tabindex="-1"
        aria-labelledby="ModalCamaraLabel" aria-hidden="true" autocomplete="off">
        @csrf
        @once
            <style>
                .logo-upload-wrapper {
                    position: relative;
                }

                .logo-dropzone {
                    position: relative;
                    border: 2px dashed #ced4da;
                    border-radius: 0.75rem;
                    padding: 1.75rem 1.5rem;
                    text-align: center;
                    background-color: #f8f9fa;
                    cursor: pointer;
                    transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
                    min-height: 220px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }

                .logo-dropzone:hover,
                .logo-dropzone.is-dragover {
                    border-color: #0d6efd;
                    background-color: #edf4ff;
                    box-shadow: 0 0.5rem 1.5rem rgba(13, 110, 253, 0.15);
                }

                .logo-dropzone input[type="file"] {
                    position: absolute;
                    inset: 0;
                    width: 100%;
                    height: 100%;
                    opacity: 0;
                    cursor: pointer;
                }

                .logo-placeholder {
                    color: #6c757d;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: 0.75rem;
                    max-width: 280px;
                }

                .logo-icon {
                    font-size: 2.5rem;
                    color: #0d6efd;
                }

                .logo-placeholder-title {
                    margin: 0;
                    font-weight: 600;
                    font-size: 1rem;
                }

                .logo-highlight {
                    color: #0d6efd;
                }

                .logo-placeholder-note {
                    margin: 0;
                    font-size: 0.85rem;
                    color: #6c757d;
                }

                .logo-preview-link {
                    display: block;
                }

                .logo-dropzone.has-preview {
                    border-style: solid;
                    background-color: #fff;
                }

                .logo-preview {
                    max-width: 220px;
                    max-height: 220px;
                    width: 100%;
                    object-fit: contain;
                    border-radius: 0.75rem;
                    box-shadow: 0 0.85rem 2rem rgba(15, 23, 42, 0.12);
                }
            </style>
        @endonce
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalCamaraLabel"><b>Agregar una Nueva Cámara de Comercio</b></h5>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="tabs">
                                    <ul class="nav nav-tabs">
                                        <li class="nav-item">
                                            <a class="nav-link ative" data-bs-target="#datos_generales"
                                                href="#datos_generales" data-bs-toggle="tab">Datos Generales</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-bs-target="#datos_tributarios"
                                                href="#datos_tributarios" data-bs-toggle="tab">Datos Tributarios</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-bs-target="#archivos_create"
                                                href="#archivos_create" data-bs-toggle="tab">Archivos</a>
                                        </li>
                                    </ul>
                                    <div class="tab-content">
                                        <div id="datos_generales" class="tab-pane active">
                                            <div class="row my-2 mt-4">
                                                <div class="col-md-12">
                                                    <h2 class="card-title">Datos Generales</h2>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-4 gap-1">
                                                    <label>Fecha de Registro</label>
                                                    <input type="text" class="form-control" id="fecha_registro_camara"
                                                        value="{{ now()->format('d/m/Y H:i') }}" readonly>
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Tipo de Institución</label>
                                                    <input type="text" class="form-control"
                                                        name="tipo_institucion" id="tipo_institucion"
                                                        placeholder="Ej. Cámara Provincial">
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Fecha de Inscripción/Afiliación</label>
                                                    <input type="text" data-plugin-datepicker class="form-control"
                                                        name="fecha_ingreso" id="fecha_ingreso"
                                                        placeholder="Fecha de Inscripción/Afiliación">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-4 gap-1">
                                                    <label>RUC</label>
                                                    <input type="text" class="form-control" name="ruc"
                                                        id="ruc" placeholder="RUC de la Cámara">
                                                    <div id="error-ruc" style="color: red; display: none;">El RUC debe
                                                        tener
                                                        13 dígitos.</div>
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Razón Social</label>
                                                    <input type="text" class="form-control" name="razon_social"
                                                        id="razon_social" placeholder="Razón Social">
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Fecha de Constitución</label>
                                                    <input type="text" data-plugin-datepicker class="form-control"
                                                        name="fecha_constitucion" id="fecha_constitucion"
                                                        autocomplete="off" placeholder="Fecha de Constitución" required>
                                                    <div id="error-fecha-constitucion"
                                                        style="color: red; display: none;">La fecha de constitución
                                                        debe ser menor a la fecha de inicio de actividades.</div>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-4 gap-1">
                                                    <label>Años de Creación</label>
                                                    <input type="text" class="form-control" name="anios_creacion"
                                                        id="anios_creacion" placeholder="Años de Creación" disabled>
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Número de Resolución o Acuerdo</label>
                                                    <input type="text" class="form-control"
                                                        name="numero_resolucion_acuerdo"
                                                        id="numero_resolucion_acuerdo"
                                                        autocomplete="off" maxlength="25" required
                                                        placeholder="Numero de Resolución o Acuerdo">
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Ministerio que emitió la Resolución</label>
                                                    @php
                                                        $oldMinisterioValue = old('ministerio_emisor_resolucion');
                                                        if ($oldMinisterioValue && !is_numeric($oldMinisterioValue)) {
                                                            $matchedId = collect($ministerios)->search(function ($nombre) use ($oldMinisterioValue) {
                                                                return $nombre === mb_strtoupper($oldMinisterioValue);
                                                            });
                                                            $oldMinisterioValue = $matchedId === false ? null : $matchedId;
                                                        }
                                                    @endphp
                                                    <select class="form-select"
                                                        name="ministerio_emisor_resolucion"
                                                        id="ministerio_emisor_resolucion" required>
                                                        <option value="" disabled
                                                            {{ $oldMinisterioValue ? '' : 'selected' }}>
                                                            Selecciona una entidad
                                                        </option>
                                                        @forelse ($ministerios as $id => $ministerio)
                                                            <option value="{{ $id }}"
                                                                {{ (string) $oldMinisterioValue === (string) $id ? 'selected' : '' }}>
                                                                {{ $ministerio }}
                                                            </option>
                                                        @empty
                                                            <option value="" disabled>No hay entidades disponibles</option>
                                                        @endforelse
                                                    </select>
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
                                                        name="cedula_representante_legal"
                                                        id="cedula_representante_legal"
                                                        placeholder="Cédula Representante Legal">
                                                    <div id="error-cedula" style="color: red; display: none;">
                                                        La Cédula debe tener 10 dígitos.
                                                    </div>
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Nombre Completo Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="representante_legal"
                                                        id="representante_legal"
                                                        placeholder="Nombre completo del Representante Legal">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6">
                                                    <label>Teléfono Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="telefono_representante_legal"
                                                        id="telefono_representante_legal"
                                                        placeholder="Teléfono Representante Legal">
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Correo Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="correo_representante_legal"
                                                        id="correo_representante_legal"
                                                        placeholder="Correo Representante Legal">
                                                    <div id="error-correo" style="color: red; display: none;">Ingrese
                                                        un correo electrónico válido.</div>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Cargo Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="cargo_representante_legal" id="cargo_representante_legal"
                                                        placeholder="Cargo Representante Legal">
                                                </div>
                                                <div class="col-md-6">
                                                    <label>Dirección Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="direccion_representante_legal"
                                                        id="direccion_representante_legal"
                                                        placeholder="Dirección Representante Legal">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-12">
                                                    <label>Logo</label>
                                                    <div class="logo-upload-wrapper">
                                                        <div class="logo-dropzone" id="logo-dropzone">
                                                            <input type="file" class="logo-input" id="logoFile"
                                                                name="file" accept="image/*">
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
                                        <div id="datos_tributarios" class="tab-pane">
                                            <div class="row my-2 mt-4">
                                                <div class="col-md-12">
                                                    <h2 class="card-title">Datos Principales</h2>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-4 gap-1">
                                                    <label>Tipo de Régimen</label>
                                                    <select id="tipo_regimen" name="tipo_regimen"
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
                                                    <select id="agente_retencion" name="agente_retencion"
                                                        class="form-control populate">
                                                        <option value=-1>Seleccionar</option>
                                                        <option value=1>Si</option>
                                                        <option value=0>No</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4 gap-1">
                                                    <label>Contributente Especial</label>
                                                    <select id="contribuyente_especial" name="contribuyente_especial"
                                                        class="form-control populate">
                                                        <option value=-1>Seleccionar</option>
                                                        <option value=1>Si</option>
                                                        <option value=0>No</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-4 gap-1">
                                                    <label>Fecha de Inicio de Actividades</label>
                                                    <input type="text" data-plugin-datepicker class="form-control"
                                                        name="fecha_registro" id="fecha_registro"
                                                        placeholder="Fecha de Inicio de Actividades">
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
                                                    <select id="pais" name="pais"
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
                                                    <select id="provincia" name="provincia"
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
                                                    <select id="canton" name="canton"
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
                                                    <select id="parroquia" name="parroquia"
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
                                                    <input type="text" class="form-control" name="calle"
                                                        id="calle" placeholder="Calle">
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Manzana</label>
                                                    <input type="text" class="form-control" name="manzana"
                                                        id="manzana" placeholder="Manzana">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Número</label>
                                                    <input type="text" class="form-control" name="numero"
                                                        id="numero" placeholder="Número">
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Intersección</label>
                                                    <input type="text" class="form-control" name="interseccion"
                                                        id="interseccion" placeholder="Intersección">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-12 gap-1">
                                                    <label>Referencia Ubicación</label>
                                                    <input type="text" class="form-control" name="referencia"
                                                        id="referencia" placeholder="Referencia Ubicación">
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
                                                    <select name="actividad_economica[]" id="actividad_economica"
                                                        multiple>
                                                        @foreach ($actividadesEconomicas as $id => $descripcion)
                                                            <option value="{{ $id }}">{{ $descripcion }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <input type="hidden" id="hiddenSelectedItems"
                                                        name="actividad_economica_seleccionados">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-12 gap-1">
                                                    <div class="container-selected-items">
                                                        <div id="selectedItemsContainer" class="selected-items">
                                                            <strong>Elementos Seleccionados:</strong>
                                                            <div id="selectedList"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="archivos_create" class="tab-pane">
                                            <div class="row my-3">
                                                <div class="col-md-12 mb-1">
                                                    <h2 class="card-title mb-0">Documentos de la Cámara</h2>
                                                    <small class="text-info d-block">
                                                        <i class="fas fa-info-circle"></i>
                                                        Marca las opciones aplicables y adjunta el documento si lo
                                                        tienes.
                                                    </small>
                                                </div>
                                            </div>

                                            <div>
                                                <table id="tabla-obligaciones"
                                                    class="table table-striped table-hover">
                                                    <thead class="table-primary">
                                                        <tr>
                                                            <th>Obligación</th>
                                                            <th>Acciones</th>
                                                            <th>Archivo</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($tiposDocumento as $td)
                                                            <tr>
                                                                <td class="fw-bold"
                                                                    data-name="{{ $td->descripcion }}">
                                                                    {{ $td->descripcion }}</td>
                                                                <td>
                                                                    <input type="checkbox"
                                                                        class="form-check-input ck-tipo-doc"
                                                                        id="td_{{ $td->id }}"
                                                                        data-id="{{ $td->id }}">
                                                                </td>
                                                                <td>
                                                                    {{-- inputs ocultos que se enviarán en el submit del formulario principal --}}
                                                                    <input type="hidden"
                                                                        name="titulos[{{ $td->id }}]"
                                                                        class="inp-titulo"
                                                                        data-id="{{ $td->id }}">
                                                                    <input type="file"
                                                                        name="archivos[{{ $td->id }}]"
                                                                        class="inp-archivo d-none"
                                                                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.csv,.ppt,.pptx"
                                                                        data-id="{{ $td->id }}" disabled>

                                                                    @php $hasCamara = !empty($camara->id ?? $camaraId ?? null); @endphp
                                                                    <button type="button"
                                                                        class="btn btn-sm btn-primary btn-agregar-archivo"
                                                                        data-id="{{ $td->id }}"
                                                                        {{ $hasCamara ? '' : 'disabled' }}>
                                                                        <i class="fas fa-upload"></i> Agregar
                                                                    </button>
                                                                    <span
                                                                        class="badge bg-secondary ms-2 nombre-archivo"
                                                                        data-id="{{ $td->id }}"></span>
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="3" class="text-center text-muted">
                                                                    No hay tipos de documento configurados.
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>

                                            <input type="hidden" id="obligaciones_seleccionadas_create"
                                                name="obligaciones_seleccionadas_create">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>&nbsp;
                    <button type="button" class="btn btn-primary" id="btn-register-camara">Guardar</button>
                </div>
            </div>
        </div>
    </form>
</div>
