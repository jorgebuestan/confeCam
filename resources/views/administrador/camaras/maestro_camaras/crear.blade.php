<div class="container">
    <!-- Modal -->
    <form enctype="multipart/form-data" class="modal fade" id="ModalCamara" tabindex="-1" aria-labelledby="ModalCamaraLabel"
        aria-hidden="true">
        @csrf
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
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Fecha de Inscripción/Afiliación</label>
                                                    <input type="text" data-plugin-datepicker class="form-control"
                                                        name="fecha_ingreso" id="fecha_ingreso"
                                                        placeholder="Fecha de Inscripción/Afiliación">
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>RUC</label>
                                                    <input type="text" class="form-control" name="ruc"
                                                        id="ruc" placeholder="RUC de la Cámara">
                                                    <div id="error-ruc" style="color: red; display: none;">El RUC debe
                                                        tener
                                                        13 dígitos.</div>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Razón Social</label>
                                                    <input type="text" class="form-control" name="razon_social"
                                                        id="razon_social" placeholder="Razón Social">
                                                </div>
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
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Nombres Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="nombres_representante_legal"
                                                        id="nombres_representante_legal"
                                                        placeholder="Nombres Representante Legal">
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Apellidos Representante Legal</label>
                                                    <input type="text" class="form-control"
                                                        name="apellidos_representante_legal"
                                                        id="apellidos_representante_legal"
                                                        placeholder="Apellidos Representante Legal">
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
                                                <div class="col-md-12 flex flex-col gap-1">
                                                    <label>Logo</label>
                                                    <input type="file" class="form-control-file" id="logoFile"
                                                        name="file">
                                                    <input type="hidden" name="tipoDoc" value="1">
                                                </div>
                                            </div>
                                        </div>
                                        <div id="datos_tributarios" class="tab-pane">
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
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
                                                <div class="col-md-6 gap-1">
                                                    <label>Fecha de Inicio de Actividades</label>
                                                    <input type="text" data-plugin-datepicker class="form-control"
                                                        name="fecha_registro" id="fecha_registro"
                                                        placeholder="Fecha de Inicio de Actividades">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Fecha de Constitución</label>
                                                    <input type="text" data-plugin-datepicker class="form-control"
                                                        name="fecha_constitucion" id="fecha_constitucion"
                                                        placeholder="Fecha de Constitución">
                                                    <div id="error-fecha-constitucion"
                                                        style="color: red; display: none;">La fecha de constitución
                                                        debe ser menor a la fecha de inicio de actividades.</div>
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Años de Creación</label>
                                                    <small class="text-info d-block"><i
                                                            class="fas fa-info-circle"></i>
                                                        Se calcula automáticamente al ingresar la fecha de constitución.
                                                    </small>
                                                    <input type="text" class="form-control" name="anios_creacion"
                                                        id="anios_creacion" placeholder="Años de Creación" disabled>
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-6 gap-1">
                                                    <label>Agente de Retención</label>
                                                    <select id="agente_retencion" name="agente_retencion"
                                                        class="form-control populate">
                                                        <option value=-1>Seleccionar</option>
                                                        <option value=1>Si</option>
                                                        <option value=0>No</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6 gap-1">
                                                    <label>Contributente Especial</label>
                                                    <select id="contribuyente_especial" name="contribuyente_especial"
                                                        class="form-control populate">
                                                        <option value=-1>Seleccionar</option>
                                                        <option value=1>Si</option>
                                                        <option value=0>No</option>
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
                                                    <h2 class="card-title">Dirección Principal</h2>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    &nbsp;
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
                                                        multiple data-plugin-selectTwo>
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
                                                    <h2 class="card-title mb-0">Obligaciones Legales</h2>
                                                    <small class="text-info d-block">
                                                        <i class="fas fa-info-circle"></i>
                                                        Marca las obligaciones aplicables y adjunta el documento si lo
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
