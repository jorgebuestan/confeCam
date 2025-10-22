@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\AppBanner> $banners */
@endphp

<div class="table-responsive">
    <table class="table table-striped table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th scope="col" style="width: 60px">#</th>
                <th scope="col">Título</th>
                <th scope="col" style="width: 160px">Imagen</th>
                <th scope="col" style="width: 150px">Cámara</th>
                <th scope="col" style="width: 110px">Orden</th>
                <th scope="col" style="width: 210px">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($banners as $banner)
                @php
                    $camaraNombre = $banner->camara?->razon_social ?? 'Todas';
                    $imagenUrl = (string) $banner->imagen_url;
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="fw-semibold">{{ $banner->titulo }}</td>
                    <td>
                        <a href="{{ $imagenUrl }}" target="_blank" rel="noopener" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                            <i class="fa fa-image text-info"></i>
                            <span class="small">Ver imagen</span>
                        </a>
                    </td>
                    <td>
                        <span class="badge bg-dark">{{ $camaraNombre }}</span>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark">{{ $banner->orden }}</span>
                    </td>
                    <td>
                        <div class="d-flex gap-2">
                            <button type="button"
                                class="btn btn-sm btn-outline-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditarBanner"
                                data-action="{{ route('admin.aplicacion_banners.update', $banner) }}"
                                data-titulo="{{ $banner->titulo }}"
                                data-imagen-url="{{ $banner->imagen_url }}"
                                data-orden="{{ $banner->orden }}"
                                data-camara-id="{{ $banner->camara_id }}"
                                data-activo="{{ $banner->is_active ? '1' : '0' }}">
                                Editar
                            </button>
                            <form method="POST" action="{{ route('admin.aplicacion_banners.estado', $banner) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="0">
                                <button type="submit" class="btn btn-sm btn-outline-warning">
                                    Desactivar
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">{{ $vacuumMessage }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
