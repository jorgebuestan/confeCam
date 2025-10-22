@php
    $today = \Illuminate\Support\Carbon::now();
    $todayIndex = (($today->dayOfWeekIso) % 7)- 1; // Convertir 1..7 (Lun..Dom) a 0..6 (Lun..Dom)
    $todayLabel = $weekdayLabels[$todayIndex] ?? $today->translatedFormat('l');
@endphp

@if ($sucursales->isEmpty())
    <p class="text-muted text-center mb-0">Aún no existen sucursales registradas para este negocio.</p>
@else
    <div class="row g-3 justify-content-center justify-content-lg-start">
        @foreach ($sucursales as $sucursal)
            @php
                $horariosMap = $sucursal->horarios->keyBy('dia_semana');
                $horarioHoy = $horariosMap->get($todayIndex);
                $estaCerrado = ! $horarioHoy || $horarioHoy->cerrado;
            @endphp
            <div class="col-12 col-md-6 col-xl-4 col-xxl-3">
                <article class="card h-100 shadow-sm sucursal-card">
                    <header class="card-header bg-white border-0 pb-0">
                        <div class="width-100 mb-2 d-flex justify-content-end">
                            <span class="badge {{ $sucursal->activo ? 'bg-success' : 'bg-secondary' }}">{{ $sucursal->activo ? 'Activa' : 'Inactiva' }}</span>
                        </div>
                        <div class="d-flex flex-column align-items-start">
                            <h3 class="h5 mb-1">{{ $sucursal->nombre }}</h3>
                            <a href="mailto:{{ $sucursal->email }}" class="small text-muted">
                                {{ $sucursal->email }}
                            </a>
                        </div>
                    </header>

                    <div class="card-body">
                        <dl class="row small mb-0">
                            @if ($sucursal->ciudad)
                                <dt class="col-5 text-muted">Ciudad</dt>
                                <dd class="col-7 mb-2">{{ $sucursal->ciudad }}</dd>
                            @endif

                            @if ($sucursal->zona)
                                <dt class="col-5 text-muted">Zona</dt>
                                <dd class="col-7 mb-2 text-capitalize">{{ $sucursal->zona }}</dd>
                            @endif

                            <dt class="col-5 text-muted">Cámara</dt>
                            <dd class="col-7 mb-0">
                                @if ($sucursal->camara)
                                    {{ $sucursal->camara->razon_social }}
                                @else
                                    <span class="text-muted">Sin asignar</span>
                                @endif
                            </dd>
                        </dl>

                        <div class="sucursal-schedule mt-3">
                            <span class="text-uppercase small text-muted fw-semibold d-block mb-2">{{ $todayLabel }}</span>
                            <div class="sucursal-schedule-box d-flex justify-content-between align-items-center p-3 rounded">
                                <div class="me-3">
                                    @if ($estaCerrado)
                                        <p class="mb-0 fw-semibold text-muted">Sin atención hoy</p>
                                        <small class="text-muted">Marca el horario para habilitar atención.</small>
                                    @else
                                        <p class="mb-0 fw-semibold">{{ $horarioHoy->abre }} – {{ $horarioHoy->cierra }}</p>
                                        <small class="text-muted">Horario de atención para el día de hoy.</small>
                                    @endif
                                </div>
                                <span class="badge {{ $estaCerrado ? 'bg-light text-muted border' : 'bg-primary-subtle text-primary' }}">
                                    {{ $estaCerrado ? 'Cerrado' : 'Abierto' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <footer class="card-footer bg-white border-0 pt-0 mt-auto">
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('admin.aplicacion_negocios.sucursales.editar', [$negocio, $sucursal]) }}" class="btn btn-outline-primary btn-sm flex-grow-1">
                                Editar
                            </a>
                            <form method="POST" action="{{ route('admin.aplicacion_negocios.sucursales.estado', [$negocio, $sucursal]) }}" class="flex-grow-1">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="activo" value="{{ $sucursal->activo ? 0 : 1 }}">
                                <button type="submit" class="btn btn-sm w-100 {{ $sucursal->activo ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                    {{ $sucursal->activo ? 'Desactivar' : 'Activar' }}
                                </button>
                            </form>
                        </div>
                    </footer>
                </article>
            </div>
        @endforeach
    </div>
@endif

@once
    <style>
        .sucursal-card {
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            max-width: 420px;
            margin-left: auto;
            margin-right: auto;
        }

        .sucursal-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 0.75rem 1.5rem rgba(15, 23, 42, 0.1);
        }

        .sucursal-schedule-box {
            background: linear-gradient(135deg, rgba(82, 156, 255, 0.08), rgba(56, 53, 130, 0.08));
            border: 1px solid rgba(82, 156, 255, 0.12);
        }
    </style>
@endonce
