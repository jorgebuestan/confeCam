@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Noticia> $noticias */
    /** @var array<int, array{label: string, badge: string}> $estadoConfig */
@endphp

@if ($noticias->isEmpty())
    <div class="text-center text-muted py-5">
        <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
        <p class="fs-5">No hay noticias registradas en esta sección.</p>
    </div>
@else
    <div class="row row-cols-1 g-4 noticias-card-grid">
        @foreach ($noticias as $indice => $noticia)
            @php
                $estadoMeta = $estadoConfig[$noticia->estado] ?? ['label' => 'Desconocido', 'badge' => 'bg-dark'];
                $esGeneral = (bool) $noticia->es_general;
                $camarasNombres = $noticia->camaras->pluck('razon_social')->filter()->values();
                $updateUrl = route('admin.aplicacion_noticias.update', $noticia);
                $estadoUrl = route('admin.aplicacion_noticias.estado', $noticia);
                $editPayload = [
                    'id' => $noticia->id,
                    'titulo' => $noticia->titulo,
                    'contenido' => $noticia->contenido,
                    'imagen_url' => $noticia->imagen_url,
                    'es_general' => $esGeneral,
                    'estado' => $noticia->estado,
                    'published_at_formatted' => optional($noticia->published_at)->format('Y-m-d\TH:i'),
                    'camara_ids' => $noticia->camaras->pluck('id')->map(fn ($id) => (int) $id)->values(),
                ];
                $toggleEstado = $noticia->estado === 1 ? 0 : 1;
                $toggleLabel = $noticia->estado === 1 ? 'Desactivar' : 'Activar';
                $toggleClass = $noticia->estado === 1 ? 'btn-outline-warning' : 'btn-outline-success';
            @endphp

            <div class="col">
                <div class="card h-100 border-0 shadow-sm hover-shadow-lg">
                    <div class="card-body d-flex flex-column gap-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <span class="badge bg-light text-muted">#{{ str_pad($indice + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="badge {{ $estadoMeta['badge'] }} rounded-pill">{{ $estadoMeta['label'] }}</span>
                        </div>

                        <div class="d-flex flex-column flex-lg-row gap-3">
                            @if ($noticia->imagen_url)
                                <div class="flex-shrink-0">
                                    <img src="{{ $noticia->imagen_url }}" alt="Imagen noticia" class="rounded-3 shadow-sm" style="width: 120px; height: 120px; object-fit: cover;">
                                </div>
                            @endif
                            <div class="flex-grow-1">
                                <h4 class="card-title h6 mb-1">{{ $noticia->titulo }}</h4>
                                @if ($noticia->contenido)
                                    <p class="text-muted small mb-2">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($noticia->contenido), 160) }}
                                    </p>
                                @endif

                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    @if ($esGeneral)
                                        <span class="badge bg-info text-dark rounded-pill">
                                            <i class="fas fa-globe me-1"></i>General
                                        </span>
                                    @else
                                        @foreach ($camarasNombres->take(3) as $nombreCamara)
                                            <span class="badge bg-primary text-white rounded-pill">
                                                <i class="fas fa-building me-1"></i> {{ $nombreCamara }}
                                            </span>
                                        @endforeach
                                        @if ($camarasNombres->count() > 3)
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill">+{{ $camarasNombres->count() - 3 }} más</span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-3 text-muted small">
                            <div>
                                <i class="fas fa-calendar-alt me-1"></i>
                                <span class="fw-semibold">Publicada:</span>
                                {{ $noticia->published_at?->format('d/m/Y H:i') ?? '—' }}
                            </div>
                            <div>
                                <i class="fas fa-clock me-1"></i>
                                <span class="fw-semibold">Creada:</span>
                                {{ $noticia->created_at?->format('d/m/Y H:i') ?? '—' }}
                            </div>
                        </div>

                        <div class="mt-auto pt-3 border-top">
                            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editarNoticiaModal"
                                    data-update-url="{{ $updateUrl }}"
                                    data-noticia='@json($editPayload)'>
                                    <i class="fas fa-edit me-1"></i>Editar
                                </button>

                                <div class="d-flex flex-wrap gap-2">
                                    <form method="POST" action="{{ $estadoUrl }}" class="btn-estado-noticia d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="estado" value="{{ $toggleEstado }}">
                                        <button type="submit" class="btn btn-sm {{ $toggleClass }}">
                                            <i class="fas fa-{{ $toggleEstado === 1 ? 'play' : 'pause' }}-circle me-1"></i>{{ $toggleLabel }}
                                        </button>
                                    </form>

                                    @if ($noticia->estado !== 2)
                                        <form method="POST" action="{{ $estadoUrl }}" class="btn-estado-noticia d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="estado" value="2">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                <i class="fas fa-archive me-1"></i>Archivar
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif