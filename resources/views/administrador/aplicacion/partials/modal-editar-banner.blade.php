<div class="modal fade" id="modalEditarBanner" tabindex="-1" aria-labelledby="modalEditarBannerLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEditarBannerLabel">Editar banner</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="POST" action="#">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editBannerTitulo" class="form-label">Título <span class="text-danger">*</span></label>
                        <input type="text" id="editBannerTitulo" name="titulo" class="form-control" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                            <label for="editBannerImagen" class="form-label">URL de imagen <span class="text-danger">*</span></label>
                            <input type="url" id="editBannerImagen" name="imagen_url" class="form-control" maxlength="2048" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label for="editBannerOrden" class="form-label">Orden (1-3) <span class="text-danger">*</span></label>
                            <input type="number" id="editBannerOrden" name="orden" class="form-control" min="1" max="3" required>
                        </div>
                        <div class="col-sm-6">
                            <label for="editBannerCamara" class="form-label">Cámara <span class="text-danger">*</span></label>
                            <select id="editBannerCamara" name="camara_id" class="form-select" required>
                                <option value="" disabled>Selecciona una cámara</option>
                            @foreach ($camaras as $camara)
                                <option value="{{ $camara->id }}">{{ $camara->razon_social }}</option>
                            @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="toggle-wrapper">
                        <input type="hidden" name="is_active" value="0">
                        <label class="toggle-control" for="editBannerActivo">
                            <input class="toggle-checkbox" type="checkbox" id="editBannerActivo" name="is_active" value="1">
                            <span class="toggle-track" aria-hidden="true"></span>
                            <span class="toggle-label-text">Banner activo</span>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
