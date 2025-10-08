@extends('layouts.app')

@section('content')
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">

                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            Bienvenido al Sistema
                            <small class="ms-2 fw-normal" style="opacity:.9">— {{ $camaraNombre ?? '' }}</small>
                        </h4>
                    </div>

                    <div class="card-body">

                        {{-- ===================== FILTROS GENERALES ===================== --}}
                        <form method="GET" class="row g-2 align-items-end mb-3">
                            @if (!empty($isGlobal))
                                <div class="col-lg-4 col-md-6">
                                    <label class="form-label">Cámara</label>
                                    <select name="camara_id" id="filter-camara" class="form-select select2">
                                        <option value="">(Todas)</option>
                                        @foreach ($camarasVisibles ?? collect() as $c)
                                            <option value="{{ $c->id }}"
                                                {{ request('camara_id') == $c->id ? 'selected' : '' }}>
                                                {{ $c->razon_social }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label d-block">&nbsp;</label>
                                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary w-100">Limpiar
                                        filtros</a>
                                </div>
                            @endif

                            <div class="col-lg-2 col-md-3">
                                <label class="form-label">Desde</label>
                                <input type="date" name="date_from" class="form-control"
                                    value="{{ request('date_from') }}">
                            </div>
                            <div class="col-lg-2 col-md-3">
                                <label class="form-label">Hasta</label>
                                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                            </div>
                            <div class="col-lg-2 col-md-3">
                                <label class="form-label d-block">&nbsp;</label>
                                <button class="btn btn-primary w-100">Aplicar</button>
                            </div>
                        </form>

                        {{-- ===================== KPIs ===================== --}}
                        <div class="row g-3 mb-2">
                            <div class="col-6 col-lg-3">
                                <div class="card kpi kpi--primary border-0 shadow-sm">
                                    <div class="card-body text-center">
                                        <div class="small text-muted">Socios Activos</div>
                                        <div class="h3 text-primary mb-0">{{ number_format($totalSociosActivos ?? 0) }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if (!empty($isGlobal))
                                <div class="col-6 col-lg-3">
                                    <div class="card kpi kpi--dark text-center border-0 shadow-sm">
                                        <div class="card-body py-3">
                                            <div class="small text-muted">Cámaras Visibles</div>
                                            <div class="h3 text-dark mb-0">
                                                {{ number_format($cantidadCamarasVisibles ?? 0) }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="col-6 col-lg-3">
                                <div class="card kpi kpi--success text-center border-0 shadow-sm">
                                    <div class="card-body py-3">
                                        <div class="small text-muted">Adherentes</div>
                                        <div class="h3 text-success mb-0">{{ number_format($totalAdherentes ?? 0) }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-6 col-lg-3">
                                <div class="card kpi kpi--info text-center border-0 shadow-sm">
                                    <div class="card-body py-3">
                                        <div class="small text-muted">Usuarios Visibles</div>
                                        <div class="h3 text-info mb-0">{{ number_format($usuariosVisibles ?? 0) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ===================== REJILLA DE GRÁFICOS ===================== --}}
                        <div class="row g-3">

                            {{-- Socios x Cámara / KPI --}}
                            @if (!empty($isGlobal) && empty(request('camara_id')))
                                <div class="col-lg-6">
                                    <div class="card card-surface border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-muted mb-2">Socios por Cámara</h6>
                                            <canvas id="chartSociosPorCamara" height="110"></canvas>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="col-lg-6">
                                    <div class="card kpi kpi--primary border-0 shadow-sm h-100">
                                        <div class="card-body d-flex flex-column justify-content-center">
                                            <h6 class="text-muted mb-1">Socios (mi cámara)</h6>
                                            <div class="display-6 mb-0">{{ number_format($totalSociosCamaraActual ?? 0) }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Establecimientos x Cámara / KPI --}}
                            @if (!empty($isGlobal) && empty(request('camara_id')))
                                <div class="col-lg-6">
                                    <div class="card card-surface border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-muted mb-2">Establecimientos por Cámara</h6>
                                            <canvas id="chartEstPorCamara" height="110"></canvas>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="col-lg-6">
                                    <div class="card kpi kpi--info border-0 shadow-sm h-100">
                                        <div class="card-body d-flex flex-column justify-content-center">
                                            <h6 class="text-muted mb-1">Establecimientos (mi cámara)</h6>
                                            <div class="display-6 mb-0">
                                                {{ number_format($totalEstablecimientosCamaraActual ?? 0) }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Cámaras por mes + Año (solo GLOBAL) --}}
                            @if (!empty($isGlobal))
                                <div class="col-lg-6">
                                    <div class="card card-surface border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="text-muted mb-0">Cámaras registradas por mes</h6>
                                                <div class="ms-3" style="min-width:140px">
                                                    @php $anioActual = (int)date('Y'); @endphp
                                                    <select id="filter-year-camaras" class="form-select form-select-sm">
                                                        @for ($y = $anioActual; $y >= $anioActual - 5; $y--)
                                                            <option value="{{ $y }}"
                                                                {{ (string) request('year', $anioActual) === (string) $y ? 'selected' : '' }}>
                                                                {{ $y }}
                                                            </option>
                                                        @endfor
                                                    </select>
                                                </div>
                                            </div>
                                            <canvas id="chartCamarasPorMes" height="110"></canvas>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Socios por mes + selector de cámara (global) o año (no-global) --}}
                            <div class="col-lg-6">
                                <div class="card card-surface border-0 shadow-sm h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <h6 class="text-muted mb-0">
                                                    Socios registrados por mes — <span id="title-camara"></span><span
                                                        id="sep-cam" class="d-none"> · </span><span
                                                        id="title-year-2"></span>
                                                </h6>
                                            </div>
                                            <div class="d-flex gap-2">
                                                @if (!empty($isGlobal))
                                                    <div style="min-width:220px">
                                                        <select id="filter-camara-socios"
                                                            class="form-select form-select-sm">
                                                            <option value="">(Todas)</option>
                                                            @foreach ($camarasVisibles ?? collect() as $c)
                                                                <option value="{{ $c->id }}"
                                                                    {{ request('camara_id') == $c->id ? 'selected' : '' }}>
                                                                    {{ $c->razon_social }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                @else
                                                    @php $anioActual2 = (int)date('Y'); @endphp
                                                    <div style="min-width:140px">
                                                        <select id="filter-year-socios"
                                                            class="form-select form-select-sm">
                                                            @for ($y = $anioActual2; $y >= $anioActual2 - 5; $y--)
                                                                <option value="{{ $y }}">{{ $y }}
                                                                </option>
                                                            @endfor
                                                        </select>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                        <canvas id="chartSociosRegistradosMes" height="110"></canvas>
                                    </div>
                                </div>
                            </div>

                            {{-- Donuts pequeños --}}
                            <div class="col-lg-6">
                                <div class="card card-surface border-0 shadow-sm h-100">
                                    <div class="card-body">
                                        <h6 class="text-muted mb-2">Solicitudes de Socios por Estado</h6>
                                        <div style="height:130px;position:relative">
                                            <canvas id="chartSolicitudesEstado"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="card card-surface border-0 shadow-sm h-100">
                                    <div class="card-body">
                                        <h6 class="text-muted mb-2">Usuarios por Rol</h6>
                                        <div style="height:130px;position:relative">
                                            <canvas id="chartUsuariosPorRol"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- OBLIGACIONES (CÁMARAS) --}}
                            <div class="col-lg-6">
                                <div class="card card-surface border-0 shadow-sm h-100">
                                    <div class="card-body">
                                        <h6 class="text-muted mb-2">Obligaciones (cámaras): vencidas / próximas / al día /
                                            cumplidas</h6>
                                        <div style="height:130px;position:relative">
                                            <canvas id="chartObligacionesEstado"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="card card-surface border-0 shadow-sm h-100">
                                    <div class="card-body">
                                        <h6 class="text-muted mb-2">Top obligaciones vencidas (cámaras)</h6>
                                        <canvas id="chartTopObVencidas" height="110"></canvas>
                                    </div>
                                </div>
                            </div>

                        </div>


                        {{-- ===================== OBLIGACIONES – LISTA + MODAL ===================== --}}
                        <div class="card card-surface border-0 shadow-sm mt-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="text-muted mb-0">Obligaciones (lista)</h6>

                                    @if (!empty($isGlobal))
                                        <div style="min-width:260px">
                                            <select id="flt-camara-ob" class="form-select form-select-sm">
                                                <option value="">(Todas)</option>
                                                @foreach ($camarasVisibles ?? collect() as $c)
                                                    <option value="{{ $c->id }}"
                                                        {{ request('camara_id') == $c->id ? 'selected' : '' }}>
                                                        {{ $c->razon_social }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                </div>

                                <table id="tbl-obligaciones" class="table table-sm table-hover align-middle w-100">
                                    <thead>
                                        <tr>
                                            <th style="width:55%">Obligación</th>
                                            <th style="width:45%">Establecimiento</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                                <small class="text-muted">Haz clic en una fila para ver sus períodos.</small>
                            </div>
                        </div>

                        {{-- Modal de períodos --}}
                        <div class="modal fade" id="modalPeriodos" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <div class="me-3">
                                            <h6 class="modal-title mb-0">Períodos de la obligación</h6>
                                            <small id="modal-ob-subtitle" class="text-muted"></small>
                                        </div>
                                        <div class="ms-auto" style="min-width:140px">
                                            @php $anioActualP = (int)date('Y'); @endphp
                                            <select id="flt-year-periodos" class="form-select form-select-sm">
                                                @for ($y = $anioActualP; $y >= $anioActualP - 5; $y--)
                                                    <option value="{{ $y }}">{{ $y }}</option>
                                                @endfor
                                            </select>
                                        </div>
                                        <button type="button" class="btn-close ms-2" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <table id="tbl-periodos" class="table table-sm table-striped w-100">
                                            <thead>
                                                <tr>
                                                    <th style="width:40%">Periodo</th>
                                                    <th style="width:30%">Fin</th>
                                                    <th style="width:30%">Estado</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>


                        <hr class="my-4">

                        {{-- ===================== SECCIÓN SOCIOS ===================== --}}
                        <h5 class="mb-2">Sección de Socios</h5>
                        <form method="GET" class="row g-2 align-items-end mb-3">
                            <input type="hidden" name="camara_id" value="{{ request('camara_id') }}">
                            <input type="hidden" name="date_from" value="{{ request('date_from') }}">
                            <input type="hidden" name="date_to" value="{{ request('date_to') }}">
                            <div class="col-lg-6">
                                <label class="form-label">Socio</label>
                                <select name="socio_id" id="filter-socio" class="form-select select2-ajax"
                                    data-url="{{ route('dashboard.socios.byCamara') }}"
                                    data-placeholder="Buscar socio..." data-camara="{{ request('camara_id') }}">
                                    @if (!empty($selectedSocioId) && !empty($selectedSocioText))
                                        <option value="{{ $selectedSocioId }}" selected>{{ $selectedSocioText }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-lg-2">
                                <label class="form-label d-block">&nbsp;</label>
                                <button class="btn btn-primary w-100">Aplicar</button>
                            </div>
                        </form>

                        @if (request('socio_id'))
                            <div class="row g-3">
                                <div class="col-lg-6">
                                    <div class="card kpi kpi--primary text-center border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <div class="small text-muted">Establecimientos del socio</div>
                                            <div class="display-6 text-primary mb-0">
                                                {{ number_format($selectedSocioEstCount ?? 0) }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="card kpi kpi--success text-center border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <div class="small text-muted">Adherentes del socio</div>
                                            <div class="display-6 text-success mb-0">
                                                {{ number_format($selectedSocioAdhCount ?? 0) }}</div>
                                        </div>
                                    </div>
                                </div>

                                {{-- OBLIGACIONES (SOCIO) --}}
                                <div class="col-lg-6">
                                    <div class="card card-surface border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-muted mb-2">Obligaciones del socio: vencidas / próximas / al
                                                día / cumplidas</h6>
                                            <div style="height:130px;position:relative"><canvas
                                                    id="chartObligacionesSocioEstado"></canvas></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="card card-surface border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-muted mb-2">Top obligaciones vencidas del socio</h6>
                                            <canvas id="chartTopObVencidasSocio" height="110"></canvas>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-6">
                                    <div class="card card-surface border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-muted mb-2">Distribución del socio seleccionado</h6>
                                            <div style="height:130px;position:relative"><canvas
                                                    id="chartSocioDistribucion"></canvas></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                    </div> {{-- card-body --}}
                </div> {{-- card --}}

            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/v/bs5/dt-2.0.2/datatables.min.css" rel="stylesheet" />
    <style>
        /* Paleta */
        :root {
            --kpi-primary: hsl(211 100% 96%);
            /* azul muy claro */
            --kpi-info: hsl(191 100% 96%);
            /* cian muy claro */
            --kpi-success: hsl(144 70% 95%);
            /* verde muy claro */
            --kpi-dark: hsl(0 0% 94%);
            /* gris claro */
            --surface: hsl(240 7% 97%);
            /* fondo para cards de gráficos */
        }

        /* Forzamos fondo en el BODY de la card (theme.css lo pisa) */
        .card.kpi.kpi--primary>.card-body {
            background-color: var(--kpi-primary) !important;
        }

        .card.kpi.kpi--info>.card-body {
            background-color: var(--kpi-info) !important;
        }

        .card.kpi.kpi--success>.card-body {
            background-color: var(--kpi-success) !important;
        }

        .card.kpi.kpi--dark>.card-body {
            background-color: var(--kpi-dark) !important;
        }

        /* Cards de gráficos */
        .card.card-surface>.card-body {
            background-color: var(--surface) !important;
        }

        /* (Opcional) quita cualquier sombra interna rara del theme */
        .card.kpi>.card-body,
        .card-surface>.card-body {
            box-shadow: none !important;
        }

        /* Compactar KPIs (tu regla, pero sin que la pise utilidades) */
        .card.kpi>.card-body {
            padding-top: .9rem !important;
            padding-bottom: .9rem !important;
        }

        /* Select2 alturas */
        .select2-container--default .select2-selection--single {
            height: 38px
        }

        .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 36px
        }

        .select2-container .select2-selection--single .select2-selection__arrow {
            height: 36px
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.5.0/chart.umd.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.full.min.js"></script>
    <script src="https://cdn.datatables.net/v/bs5/dt-2.0.2/datatables.min.js"></script>

    @php $__obResDefault = ['vencida'=>0,'proxima'=>0,'al_dia'=>0,'cumplida'=>0]; @endphp
    <script>
        /* ---------------- Helpers / Datos del servidor ---------------- */
        const MONTHS_ES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre',
            'Octubre', 'Noviembre', 'Diciembre'
        ]

        function genColorSets(n) {
            const fill = [],
                stroke = [],
                hover = [];
            for (let i = 0; i < Math.max(n, 1); i++) {
                const h = Math.floor(360 / Math.max(n, 1) * i);
                fill.push(`hsl(${h}deg 65% 55% / 0.35)`);
                stroke.push(`hsl(${h}deg 50% 40% / 0.9)`);
                hover.push(`hsl(${h}deg 65% 55% / 0.55)`);
            }
            return {
                fill,
                stroke,
                hover
            };
        }

        const estPorCamara = @json($estPorCamara ?? []);
        const sociosPorCamara = @json($sociosPorCamara ?? []);
        const solPorEstado = @json($solicitudesPorEstado ?? []);
        const usuariosPorRol = @json($usuariosPorRol ?? []);
        const selectedSocioId = @json($selectedSocioId ?? null);
        const selectedSocioEst = Number(@json($selectedSocioEstCount ?? 0));
        const selectedSocioAdh = Number(@json($selectedSocioAdhCount ?? 0));

        const obResumen = @json($obligacionesResumen ?? $__obResDefault);
        const topObV = @json($topObligacionesVencidas ?? []);
        const obResumenSoc = @json($obligacionesResumenSocio ?? $__obResDefault);
        const topObVSoc = @json($topObligacionesVencidasSocio ?? []);

        /* ---------------- Select2 ---------------- */
        (function() {
            if (!window.jQuery) return;
            jQuery('.select2').select2({
                width: '100%'
            });
            const $socio = jQuery('#filter-socio'),
                $cam = jQuery('#filter-camara');
            if ($socio.length) {
                $socio.select2({
                    width: '100%',
                    allowClear: true,
                    placeholder: $socio.data('placeholder') || 'Buscar socio...',
                    ajax: {
                        url: $socio.data('url'),
                        delay: 250,
                        dataType: 'json',
                        data: p => ({
                            q: p.term || '',
                            camara_id: ($cam.length ? ($cam.val() || '') : ($socio.data('camara') ||
                                ''))
                        }),
                        processResults: d => d
                    }
                });
                $cam.on('change', function() {
                    $socio.val(null).trigger('change');
                    $socio.attr('data-camara', this.value || '');
                });
            }
        })();

        /* ---------------- Opciones donuts pequeños ---------------- */
        const donutSmall = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 10,
                        font: {
                            size: 11
                        }
                    }
                }
            },
            cutout: '65%',
            radius: '85%'
        };

        /* ---------------- Charts base ---------------- */
        let chSociosCam = null,
            chEstCam = null,
            chSolEst = null,
            chUsrRol = null,
            chSocioDist = null,
            chCamMes = null,
            chSocMes = null;

        function drawSociosPorCamara() {
            const el = document.getElementById('chartSociosPorCamara');
            if (!el) return;
            const labels = sociosPorCamara.map(r => r.razon_social),
                vals = sociosPorCamara.map(r => +r.total);
            if (!labels.length) return;
            const c = genColorSets(vals.length);
            chSociosCam && chSociosCam.destroy();
            chSociosCam = new Chart(el, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Socios',
                        data: vals,
                        backgroundColor: c.fill,
                        borderColor: c.stroke,
                        hoverBackgroundColor: c.hover,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        function drawEstPorCamara() {
            const el = document.getElementById('chartEstPorCamara');
            if (!el) return;
            const labels = estPorCamara.map(r => r.razon_social),
                vals = estPorCamara.map(r => +r.total);
            if (!labels.length) return;
            const c = genColorSets(vals.length);
            chEstCam && chEstCam.destroy();
            chEstCam = new Chart(el, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Establecimientos',
                        data: vals,
                        backgroundColor: c.fill,
                        borderColor: c.stroke,
                        hoverBackgroundColor: c.hover,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        function drawSolicitudesPorEstado() {
            const el = document.getElementById('chartSolicitudesEstado');
            if (!el) return;
            const labels = Object.keys(solPorEstado || {}),
                vals = labels.map(k => +(solPorEstado[k] || 0));
            if (!labels.length) return;
            chSolEst && chSolEst.destroy();
            chSolEst = new Chart(el, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data: vals
                    }]
                },
                options: donutSmall
            });
        }

        function drawUsuariosPorRol() {
            const el = document.getElementById('chartUsuariosPorRol');
            if (!el) return;
            const labels = (usuariosPorRol || []).map(r => r.rol),
                vals = (usuariosPorRol || []).map(r => +r.total);
            if (!labels.length) return;
            chUsrRol && chUsrRol.destroy();
            chUsrRol = new Chart(el, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data: vals
                    }]
                },
                options: donutSmall
            });
        }

        function drawSocioDistribucion() {
            if (!selectedSocioId) return;
            const el = document.getElementById('chartSocioDistribucion');
            if (!el) return;
            chSocioDist && chSocioDist.destroy();
            chSocioDist = new Chart(el, {
                type: 'doughnut',
                data: {
                    labels: ['Establecimientos', 'Adherentes'],
                    datasets: [{
                        data: [selectedSocioEst, selectedSocioAdh]
                    }]
                },
                options: donutSmall
            });
        }

        /* ---------------- Obligaciones (cámaras) ---------------- */
        (function() {
            const elD = document.getElementById('chartObligacionesEstado');
            if (elD) {
                const v = [+obResumen.vencida || 0, +obResumen.proxima || 0, +obResumen.al_dia || 0, +obResumen
                    .cumplida || 0
                ];
                new Chart(elD, {
                    type: 'doughnut',
                    data: {
                        labels: ['Vencida', 'Próxima (≤30d)', 'Al día', 'Cumplida'],
                        datasets: [{
                            data: v
                        }]
                    },
                    options: donutSmall
                });
            }
            const elT = document.getElementById('chartTopObVencidas');
            if (elT) {
                const labels = Object.keys(topObV || []);
                if (!labels.length) return;
                const vals = labels.map(k => +topObV[k] || 0),
                    c = genColorSets(vals.length);
                new Chart(elT, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Vencidas',
                            data: vals,
                            backgroundColor: c.fill,
                            borderColor: c.stroke,
                            hoverBackgroundColor: c.hover,
                            borderWidth: 1
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        })();

        /* ---------------- Obligaciones (socio) ---------------- */
        (function() {
            const elD = document.getElementById('chartObligacionesSocioEstado');
            if (elD) {
                const v = [+obResumenSoc.vencida || 0, +obResumenSoc.proxima || 0, +obResumenSoc.al_dia || 0, +
                    obResumenSoc.cumplida || 0
                ];
                new Chart(elD, {
                    type: 'doughnut',
                    data: {
                        labels: ['Vencida', 'Próxima (≤30d)', 'Al día', 'Cumplida'],
                        datasets: [{
                            data: v
                        }]
                    },
                    options: donutSmall
                });
            }
            const elT = document.getElementById('chartTopObVencidasSocio');
            if (elT) {
                const labels = Object.keys(topObVSoc || []);
                if (!labels.length) return;
                const vals = labels.map(k => +topObVSoc[k] || 0),
                    c = genColorSets(vals.length);
                new Chart(elT, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Vencidas',
                            data: vals,
                            backgroundColor: c.fill,
                            borderColor: c.stroke,
                            hoverBackgroundColor: c.hover,
                            borderWidth: 1
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        })();

        /* ---------------- Cámaras por mes + Socios por mes ---------------- */
        async function fetchCamarasYear(year) {
            const base = "{{ route('dashboard.data.camaras_reg') }}",
                headers = {
                    'X-Requested-With': 'XMLHttpRequest'
                };
            const totals = Array(12).fill(0);
            for (let m = 1; m <= 12; m++) {
                const url = new URL(base, window.location.origin);
                url.searchParams.set('year', year);
                url.searchParams.set('month', m);
                const res = await fetch(url.toString(), {
                    headers
                });
                const data = await res.json();
                totals[m - 1] = (data.values || []).reduce((a, b) => a + (+b || 0), 0);
            }
            return totals;
        }

        function getYearForSocios() {
            const yCam = document.getElementById('filter-year-camaras');
            const ySoc = document.getElementById('filter-year-socios');
            return ySoc ? ySoc.value : (yCam ? yCam.value : new Date().getFullYear());
        }
        async function loadCamarasPorMes() {
            const canvas = document.getElementById('chartCamarasPorMes');
            const ySel = document.getElementById('filter-year-camaras');
            const year = ySel ? ySel.value : (new Date().getFullYear());

            if (!canvas) { // usuario no-global
                const y = getYearForSocios();
                document.getElementById('title-year-2')?.replaceChildren(document.createTextNode(y));
                document.getElementById('sep-cam')?.classList.add('d-none');
                await loadSociosPorMes(y);
                return;
            }

            const totals = await fetchCamarasYear(year);
            const c = genColorSets(totals.length);
            chCamMes && chCamMes.destroy();
            chCamMes = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: MONTHS_ES,
                    datasets: [{
                        label: 'Cámaras registradas',
                        data: totals,
                        backgroundColor: c.fill,
                        borderColor: c.stroke,
                        hoverBackgroundColor: c.hover,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            document.getElementById('title-year-2')?.replaceChildren(document.createTextNode(year));
            document.getElementById('sep-cam')?.classList.add('d-none');
            await loadSociosPorMes(year);
        }

        /* Socios por mes:
           - Si (GLOBAL && camara_id vacío) => el endpoint debe devolver {labels, series: [{label:'Cam A', values:[..]}, ...]}
             y pintamos barras apiladas (stacked).
           - Si hay camara_id o usuario no-global => {labels, values} normal. */
        async function loadSociosPorMes(year) {
            const el = document.getElementById('chartSociosRegistradosMes');
            if (!el) return;
            const base = "{{ route('dashboard.data.socios_reg') }}";
            const url = new URL(base, window.location.origin);
            url.searchParams.set('year', year);

            const camSel = document.getElementById('filter-camara-socios');
            const camId = camSel ? (camSel.value || '') : '';
            if (camId) url.searchParams.set('camara_id', camId);

            const res = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await res.json(); // {labels, values} || {labels, series:[{label,values}]}

            const titleCam = document.getElementById('title-camara');
            const sep = document.getElementById('sep-cam');
            const titleYear2 = document.getElementById('title-year-2');
            titleYear2 && (titleYear2.textContent = year);

            let chartData, stacked = false;
            if (Array.isArray(data.series) && data.series.length) { // "Todas" (global): stacked
                stacked = true;
                const colors = genColorSets(data.series.length);
                chartData = {
                    labels: data.labels || MONTHS_ES,
                    datasets: data.series.map((s, idx) => ({
                        label: s.label,
                        data: (s.values || []),
                        backgroundColor: colors.fill[idx],
                        borderColor: colors.stroke[idx],
                        hoverBackgroundColor: colors.hover[idx],
                        borderWidth: 1
                    }))
                };
                if (titleCam) {
                    titleCam.textContent = 'Todas las cámaras';
                    sep?.classList.remove('d-none');
                }
            } else { // serie única
                const colors = genColorSets((data.values || []).length);
                chartData = {
                    labels: data.labels || MONTHS_ES,
                    datasets: [{
                        label: 'Socios registrados',
                        data: (data.values || []),
                        backgroundColor: colors.fill,
                        borderColor: colors.stroke,
                        hoverBackgroundColor: colors.hover,
                        borderWidth: 1
                    }]
                };
                if (titleCam) {
                    if (camSel && camSel.value) {
                        titleCam.textContent = camSel.options[camSel.selectedIndex].text;
                        sep?.classList.remove('d-none');
                    } else {
                        titleCam.textContent = @json(!empty($isGlobal)) ? 'Todas las cámaras' : 'Mi cámara';
                        sep?.classList.remove('d-none');
                    }
                }
            }

            chSocMes && chSocMes.destroy();
            chSocMes = new Chart(el.getContext('2d'), {
                type: 'bar',
                data: chartData,
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: stacked
                        }
                    },
                    scales: {
                        x: {
                            stacked: stacked
                        },
                        y: {
                            stacked: stacked,
                            beginAtZero: true
                        }
                    }
                }
            });
        }


        /* ---------------- Obligaciones: tabla y modal ---------------- */
        const API_OB_LIST = "{{ route('dashboard.obligaciones.list') }}";
        const API_OB_PERIOD = "{{ route('dashboard.obligaciones.periodos') }}";

        let dtObligaciones = null;
        let dtPeriodos = null;
        let currentObRow = null;

        function badgeEstado(est) {
            const map = {
                cumplida: 'success',
                al_dia: 'warning',
                vencida: 'danger'
            };
            const txt = (est || '—').toUpperCase();
            return `<span class="badge bg-${map[est]||'secondary'}">${txt}</span>`;
        }

        async function fetchObligacionesListado() {
            const camSel = document.getElementById('flt-camara-ob');
            const url = new URL(API_OB_LIST, window.location.origin);
            if (camSel && camSel.value) url.searchParams.set('camara_id', camSel.value);

            const res = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            return await res.json(); // [{origen,id_asignacion,obligacion,establecimiento},...]
        }

        async function renderObligacionesTable() {
            const rows = await fetchObligacionesListado();

            if (!dtObligaciones) {
                dtObligaciones = new DataTable('#tbl-obligaciones', {
                    data: rows,
                    columns: [{
                            data: 'obligacion'
                        },
                        {
                            data: 'establecimiento'
                        }
                    ],
                    paging: true,
                    pageLength: 6,
                    lengthChange: false,
                    info: false,
                    language: {
                        url: 'https://cdn.datatables.net/plug-ins/2.0.2/i18n/es-ES.json'
                    }
                });

                // click row -> modal
                document.querySelector('#tbl-obligaciones tbody')
                    .addEventListener('click', async (ev) => {
                        const tr = ev.target.closest('tr');
                        if (!tr) return;
                        const row = dtObligaciones.row(tr).data();
                        if (!row) return;
                        await openPeriodosModal(row);
                    });

            } else {
                dtObligaciones.clear();
                dtObligaciones.rows.add(rows).draw();
            }
        }

        async function fetchPeriodos(origen, idAsignacion, year) {
            const url = new URL(API_OB_PERIOD, window.location.origin);
            url.searchParams.set('origen', origen);
            url.searchParams.set('id_asignacion', idAsignacion);
            url.searchParams.set('year', year);
            const res = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            return await res.json(); // [{periodo_key, periodo_fin, fecha_cumplimiento, estado},...]
        }

        async function openPeriodosModal(row) {
            currentObRow = row;
            const yearSel = document.getElementById('flt-year-periodos');
            const subtitle = document.getElementById('modal-ob-subtitle');
            subtitle.textContent = `${row.obligacion} · ${row.establecimiento}`;

            await renderPeriodosTable(yearSel.value);

            const modal = new bootstrap.Modal(document.getElementById('modalPeriodos'));
            modal.show();
        }

        async function renderPeriodosTable(year) {
            const rows = await fetchPeriodos(currentObRow.origen, currentObRow.id_asignacion, year);

            const mapped = rows.map(r => ({
                periodo: r.periodo_key || '',
                fin: r.periodo_fin || '',
                estado: r.estado || (r.fecha_cumplimiento ? 'cumplida' : '')
            }));

            if (!dtPeriodos) {
                dtPeriodos = new DataTable('#tbl-periodos', {
                    data: mapped,
                    columns: [{
                            data: 'periodo'
                        },
                        {
                            data: 'fin'
                        },
                        {
                            data: 'estado',
                            render: (d) => badgeEstado(d)
                        }
                    ],
                    paging: false,
                    searching: false,
                    info: false,
                    ordering: false,
                    language: {
                        url: 'https://cdn.datatables.net/plug-ins/2.0.2/i18n/es-ES.json'
                    }
                });
            } else {
                dtPeriodos.clear();
                dtPeriodos.rows.add(mapped).draw();
            }
        }

        // listeners de filtros locales
        document.getElementById('flt-camara-ob')?.addEventListener('change', renderObligacionesTable);
        document.getElementById('flt-year-periodos')?.addEventListener('change', async (e) => {
            if (currentObRow) await renderPeriodosTable(e.target.value);
        });


        /* ---------------- INIT + Listeners ---------------- */
        document.addEventListener('DOMContentLoaded', () => {
            drawSociosPorCamara();
            drawEstPorCamara();
            drawSolicitudesPorEstado();
            drawUsuariosPorRol();
            drawSocioDistribucion();
            loadCamarasPorMes();
            renderObligacionesTable(); // <- carga la tabla de obligaciones
        });
        document.getElementById('filter-year-camaras')?.addEventListener('change', loadCamarasPorMes);
        document.getElementById('filter-year-socios')?.addEventListener('change', async () => {
            await loadSociosPorMes(getYearForSocios());
        });
        document.getElementById('filter-camara-socios')?.addEventListener('change', async () => {
            await loadSociosPorMes(getYearForSocios());
        });
    </script>
@endpush
