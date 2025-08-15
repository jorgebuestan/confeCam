@extends('dashboard')

@section('pagename', 'Documentos de Cámara')

@section('content')
    <div class="container mt-3">
        <h2>Documentos de {{ $camara->razon_social ?? 'Cámara' }}</h2>

        <div class="row align-items-end mb-3">
            <div class="col-md-6">
                <label for="selector-tipo-doc" class="form-label fw-bold">Selecciona obligación</label>
                <select id="selector-tipo-doc" class="form-select">
                    <option value="">-- Selecciona --</option>
                    @foreach ($tiposDocumento as $tipo)
                        <option value="{{ $tipo->id }}">{{ $tipo->descripcion }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-auto">
                <button type="button" class="btn btn-secondary" id="btn-regresar">
                    <i class="fas fa-arrow-left"></i>&nbsp;Regresar
                </button>
            </div>
        </div>

        {{-- Contenedor donde se dibujarán las tarjetas --}}
        <div id="contenedor-docs" class="row g-3"></div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('btn-regresar').addEventListener('click', () => window.location.href =
            "{{ route('admin.maestro_camaras') }}");

        document.addEventListener('DOMContentLoaded', function() {
            const selectTipo = document.getElementById('selector-tipo-doc');
            const contenedor = document.getElementById('contenedor-docs');

            selectTipo.addEventListener('change', function() {
                const tipoId = this.value;
                contenedor.innerHTML = '';

                if (!tipoId) return;

                fetch(
                        `{{ route('admin.camara.docs.porTipo', ['camara' => $camara->id]) }}?tipo_id=${tipoId}`
                    )
                    .then(res => res.json())
                    .then(data => {
                        if (!data.items.length) {
                            contenedor.innerHTML =
                                `<div class="col-12 text-muted">No hay documentos para esta obligación.</div>`;
                            return;
                        }

                        data.items.forEach(doc => {
                            const ext = (doc.ext || '').toLowerCase();
                            let icono = 'far fa-file';
                            if (['pdf'].includes(ext)) icono = 'far fa-file-pdf text-danger';
                            else if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) icono =
                                'far fa-file-image';
                            else if (['xls', 'xlsx', 'csv'].includes(ext)) icono =
                                'far fa-file-excel text-success';
                            else if (['doc', 'docx'].includes(ext)) icono =
                                'far fa-file-word text-primary';
                            else if (['ppt', 'pptx'].includes(ext)) icono =
                                'far fa-file-powerpoint text-warning';

                            const hrefVer = doc.full_url;

                            const tarjeta = `
                        <div class="col-md-3 col-sm-6">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="${icono}" style="font-size: 3rem;"></i>
                                    <h6 class="mt-2 text-truncate" title="${doc.nombre}">${doc.nombre}</h6>
                                    <small class="text-muted">${doc.fecha}</small>
                                </div>
                                <div class="card-footer text-center">
                                    <a href="{{ url('/administrador/camara/file/ver') }}/${doc.id}"
                                       target="_blank"
                                       class="btn btn-sm btn-outline-primary">
                                        Ver
                                    </a>
                                </div>
                            </div>
                        </div>
                    `;
                            contenedor.insertAdjacentHTML('beforeend', tarjeta);
                        });
                    })
                    .catch(err => {
                        console.error('Error cargando documentos:', err);
                        contenedor.innerHTML =
                            `<div class="col-12 text-danger">Error al cargar documentos.</div>`;
                    });
            });
        });
    </script>
@endpush
