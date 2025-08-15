    <div class="container">
        {{-- Modal único para subir documento de cámara --}}
        <form class="modal fade" id="ModalDocumentoCamara" tabindex="-1" aria-hidden="true" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="id_camara" id="md_id_camara" value="{{ $camaraId ?? '' }}">
            <input type="hidden" name="tipoDoc" id="md_tipoDoc"> {{-- se setea al abrir el modal --}}

            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <span id="md_titulo_modal">Subir documento</span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="md_nombreArchivo" class="form-label">Nombre del Archivo</label>
                            <input type="text" class="form-control" id="md_nombreArchivo" name="nombreArchivo"
                                placeholder="Ej: Estatutos 2024 firmados">
                        </div>

                        <div class="mb-3">
                            <label for="md_file" class="form-label">Archivo</label>
                            <input type="file" class="form-control" id="md_file" name="file"
                                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.csv,.ppt,.pptx">
                            <small class="text-muted d-block mt-1">Formatos permitidos: PDF/JPG/PNG</small>
                        </div>

                        <div class="small text-muted">
                            Obligación: <span id="md_obligacion_nombre">—</span>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-primary" id="md_btn_guardar">Guardar</button>
                    </div>
                </div>
            </div>
        </form>
        {{-- Fin modal --}}
    </div>
