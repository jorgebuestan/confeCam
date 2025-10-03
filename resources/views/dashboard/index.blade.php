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

                        {{-- =======================
               SECCIÓN: CÁMARAS (filtros superiores)
          ======================== --}}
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
                                    <label class="form-label">Año</label>
                                    @php $anioActual = (int)date('Y'); @endphp
                                    <select name="year" id="filter-year" class="form-select">
                                        @for ($y = $anioActual; $y >= $anioActual - 5; $y--)
                                            <option value="{{ $y }}"
                                                {{ (string) request('year', $anioActual) === (string) $y ? 'selected' : '' }}>
                                                {{ $y }}
                                            </option>
                                        @endfor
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

                        {{-- =======================
               KPIs (compactos)
          ======================== --}}
                        <div class="row g-3 mb-2">
                            <div class="col-6 col-lg-3">
                                <div class="card text-center border-0 shadow-sm">
                                    <div class="card-body py-3">
                                        <div class="small text-muted">Socios Activos</div>
                                        <div class="h3 text-primary mb-0">{{ number_format($totalSociosActivos ?? 0) }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="card text-center border-0 shadow-sm">
                                    <div class="card-body py-3">
                                        <div class="small text-muted">Cámaras Visibles</div>
                                        <div class="h3 text-dark mb-0">{{ number_format($cantidadCamarasVisibles ?? 0) }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="card text-center border-0 shadow-sm">
                                    <div class="card-body py-3">
                                        <div class="small text-muted">Adherentes</div>
                                        <div class="h3 text-success mb-0">{{ number_format($totalAdherentes ?? 0) }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="card text-center border-0 shadow-sm">
                                    <div class="card-body py-3">
                                        <div class="small text-muted">Usuarios Visibles</div>
                                        <div class="h3 text-info mb-0">{{ number_format($usuariosVisibles ?? 0) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- =======================
               Rejilla de gráficos (más pequeños)
          ======================== --}}
                        <div class="row g-3">

                            {{-- Socios por Cámara / KPI alterno --}}
                            @if (!empty($isGlobal) && empty(request('camara_id')))
                                <div class="col-lg-6">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-muted mb-2">Socios por Cámara</h6>
                                            <canvas id="chartSociosPorCamara" height="110"></canvas>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="col-lg-6">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body d-flex flex-column justify-content-center">
                                            <h6 class="text-muted mb-1">Socios (mi cámara)</h6>
                                            <div class="display-6 mb-0">{{ number_format($totalSociosCamaraActual ?? 0) }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Establecimientos por Cámara / KPI --}}
                            @if (!empty($isGlobal) && empty(request('camara_id')))
                                <div class="col-lg-6">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-muted mb-2">Establecimientos por Cámara</h6>
                                            <canvas id="chartEstPorCamara" height="110"></canvas>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="col-lg-6">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body d-flex flex-column justify-content-center">
                                            <h6 class="text-muted mb-1">Establecimientos (mi cámara)</h6>
                                            <div class="display-6 mb-0">
                                                {{ number_format($totalEstablecimientosCamaraActual ?? 0) }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- NUEVO A: Cámaras por MES (solo GLOBAL) --}}
                            @if (!empty($isGlobal))
                                <div class="col-lg-6">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-muted mb-2">
                                                Cámaras registradas por mes (<span id="title-year"></span>)
                                            </h6>
                                            <canvas id="chartCamarasPorMes" height="110"></canvas>
                                            <small class="text-muted">Click en un mes para actualizar “Socios por
                                                mes”.</small>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- NUEVO B: Socios por MES (dependiente del gráfico anterior) --}}
                            <div class="col-lg-6">
                                <div class="card border-0 shadow-sm h-100">
                                    <div class="card-body">
                                        <h6 class="text-muted mb-2">
                                            Socios registrados por mes — <span id="title-camara"></span><span
                                                id="sep-cam" class="d-none"> · </span><span id="title-year-2"></span>
                                        </h6>
                                        <canvas id="chartSociosRegistradosMes" height="110"></canvas>
                                    </div>
                                </div>
                            </div>

                            {{-- Solicitudes por Estado --}}
                            <div class="col-lg-6">
                                <div class="card border-0 shadow-sm h-100">
                                    <div class="card-body">
                                        <h6 class="text-muted mb-2">Solicitudes de Socios por Estado</h6>
                                        <canvas id="chartSolicitudesEstado" height="110"></canvas>
                                    </div>
                                </div>
                            </div>

                            {{-- Usuarios por Rol --}}
                            <div class="col-lg-6">
                                <div class="card border-0 shadow-sm h-100">
                                    <div class="card-body">
                                        <h6 class="text-muted mb-2">Usuarios por Rol</h6>
                                        <canvas id="chartUsuariosPorRol" height="110"></canvas>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <hr class="my-4">

                        {{-- =======================
               SECCIÓN: SOCIOS (filtros y KPIs del socio)
          ======================== --}}
                        <h5 class="mb-2">Sección de Socios</h5>
                        <form method="GET" class="row g-2 align-items-end mb-3">
                            {{-- mantener filtros superiores al cambiar socio --}}
                            <input type="hidden" name="camara_id" value="{{ request('camara_id') }}">
                            <input type="hidden" name="date_from" value="{{ request('date_from') }}">
                            <input type="hidden" name="date_to" value="{{ request('date_to') }}">
                            <input type="hidden" name="year" value="{{ request('year') }}">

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
                                    <div class="card text-center border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <div class="small text-muted">Establecimientos del socio</div>
                                            <div class="display-6 text-primary mb-0">
                                                {{ number_format($selectedSocioEstCount ?? 0) }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="card text-center border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <div class="small text-muted">Adherentes del socio</div>
                                            <div class="display-6 text-success mb-0">
                                                {{ number_format($selectedSocioAdhCount ?? 0) }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-muted mb-2">Distribución del socio seleccionado</h6>
                                            <canvas id="chartSocioDistribucion" height="110"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Top 10 Socios --}}
                        <div class="row g-3 mt-2">
                            <div class="col-12">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-body">
                                        <h6 class="text-muted mb-2">Top 10 Socios con más Establecimientos</h6>
                                        <canvas id="chartTopSocios" height="120"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div> {{-- card-body --}}
                </div> {{-- card --}}

            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container--default .select2-selection--single {
            height: 38px;
        }

        .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .select2-container .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.5.0/chart.umd.min.js"
        integrity="sha512-Y51n9mtKTVBh3Jbx5pZSJNDDMyY+yGe77DGtBPzRlgsf/YLCh13kSZ3JmfHGzYFCmOndraf0sQgfM654b7dJ3w=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.full.min.js"></script>

    {{-- JS compacto / actualizado --}}
    <script>
        const MONTHS_ES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre',
            'Octubre', 'Noviembre', 'Diciembre'
        ];

        function genColors(n) {
            const c = [];
            for (let i = 0; i < Math.max(n, 1); i++) {
                const h = Math.floor((360 / Math.max(n, 1)) * i);
                c.push(`hsl(${h}deg 65% 55%)`);
            }
            return c;
        }

        const estPorCamara = @json($estPorCamara ?? []);
        const sociosPorCamara = @json($sociosPorCamara ?? []);
        const topSocios = @json($establecimientosPorSocioTop ?? []);
        const solPorEstado = @json($solicitudesPorEstado ?? []);
        const usuariosPorRol = @json($usuariosPorRol ?? []);
        const selectedSocioId = @json($selectedSocioId ?? null);
        const selectedSocioEst = Number(@json($selectedSocioEstCount ?? 0));
        const selectedSocioAdh = Number(@json($selectedSocioAdhCount ?? 0));

        (function initSelect2() {
            if (window.jQuery) {
                jQuery('.select2').select2({
                    width: '100%'
                });
            }
            const $socio = window.jQuery ? jQuery('#filter-socio') : null,
                $cam = window.jQuery ? jQuery('#filter-camara') : null;
            if ($socio && $socio.length) {
                const ajaxUrl = $socio.data('url');
                $socio.select2({
                    width: '100%',
                    placeholder: $socio.data('placeholder') || 'Buscar socio...',
                    allowClear: true,
                    ajax: {
                        url: ajaxUrl,
                        delay: 250,
                        dataType: 'json',
                        data: params => ({
                            q: params.term || '',
                            camara_id: ($cam && $cam.length) ? ($cam.val() || '') : ($socio.data(
                                'camara') || '')
                        }),
                        processResults: data => data
                    }
                });
                $cam && $cam.on('change', function() {
                    const id = jQuery(this).val() || '';
                    $socio.val(null).trigger('change');
                    $socio.attr('data-camara', id);
                });
            }
        })();

        // Charts base (más pequeños)
        let chSociosCam = null,
            chEstCam = null,
            chTopSoc = null,
            chSolEst = null,
            chUsrRol = null,
            chSocioDist = null;

        function drawSociosPorCamara() {
            const el = document.getElementById('chartSociosPorCamara');
            if (!el) return;
            const labels = sociosPorCamara.map(r => r.razon_social),
                vals = sociosPorCamara.map(r => +r.total),
                col = genColors(vals.length);
            if (!labels.length) return;
            chSociosCam && chSociosCam.destroy();
            chSociosCam = new Chart(el, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Socios',
                        data: vals,
                        backgroundColor: col,
                        borderColor: col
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
                vals = estPorCamara.map(r => +r.total),
                col = genColors(vals.length);
            if (!labels.length) return;
            chEstCam && chEstCam.destroy();
            chEstCam = new Chart(el, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Establecimientos',
                        data: vals,
                        backgroundColor: col,
                        borderColor: col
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

        function drawTopSocios() {
            const el = document.getElementById('chartTopSocios');
            if (!el) return;
            const labels = topSocios.map(r => r.razon_social),
                vals = topSocios.map(r => +r.total);
            if (!labels.length) return;
            chTopSoc && chTopSoc.destroy();
            chTopSoc = new Chart(el, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Establecimientos',
                        data: vals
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
                options: {
                    responsive: true
                }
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
                options: {
                    responsive: true
                }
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
                options: {
                    responsive: true
                }
            });
        }

        // ===== NUEVOS: Cámaras por MES (A) → Socios por MES (B) =====
        let chCamMes = null,
            chSocMes = null;

        // A: solicitar series por MES (12 barras). El endpoint existente `data.camaras_reg` antes pedía mes.
        // Para no tocar backend ahora, haremos 12 peticiones (mes 1..12) y agregamos totales por mes.
        // Si luego prefieres, hacemos un endpoint único que devuelva todo el año.
        async function fetchCamarasYear(year) {
            const base = "{{ route('dashboard.data.camaras_reg') }}";
            const headers = {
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
                const data = await res.json(); // {labels, values, camaraIds} para ese mes
                const sum = (data.values || []).reduce((a, b) => a + (+b || 0), 0);
                totals[m - 1] = sum;
            }
            return totals;
        }

        async function loadCamarasPorMes() {
            const canvas = document.getElementById('chartCamarasPorMes');
            const year = document.getElementById('filter-year')?.value || new Date().getFullYear();
            document.getElementById('title-year') && (document.getElementById('title-year').textContent = year);

            if (!canvas) {
                // NO global → pintar B directamente (para su cámara en backend)
                document.getElementById('title-year-2') && (document.getElementById('title-year-2').textContent = year);
                document.getElementById('sep-cam')?.classList.add('d-none');
                await loadSociosPorMes(year); // sin camara_id → backend usa la cámara del usuario
                return;
            }

            const totals = await fetchCamarasYear(year); // 12 valores
            const ctx = canvas.getContext('2d');
            chCamMes && chCamMes.destroy();
            chCamMes = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: MONTHS_ES,
                    datasets: [{
                        label: 'Cámaras registradas',
                        data: totals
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
                    },
                    onClick: async (e, els) => {
                        if (!els?.length) return;
                        const idx = els[0].index; // mes (0..11) – lo usamos solo para resaltar el subtítulo
                        const titleYear2 = document.getElementById('title-year-2');
                        const sep = document.getElementById('sep-cam');
                        titleYear2 && (titleYear2.textContent = year);
                        sep && sep.classList.add('d-none'); // (no hay cámara específica aquí)
                        await loadSociosPorMes(
                            year); // gráfico B: socios por mes (global/cámara seleccionada arriba)
                    }
                }
            });

            // Precarga B con el año actual
            const titleYear2 = document.getElementById('title-year-2');
            titleYear2 && (titleYear2.textContent = year);
            document.getElementById('sep-cam')?.classList.add('d-none');
            await loadSociosPorMes(year);
        }

        // B: socios por mes (12 barras). Si hay cámara seleccionada por filtro (superadmin), la pasamos.
        // Si no hay cámara seleccionada y el usuario NO es global, backend usa su cámara automáticamente.
        async function loadSociosPorMes(year) {
            const el = document.getElementById('chartSociosRegistradosMes');
            if (!el) return;
            const base = "{{ route('dashboard.data.socios_reg') }}";
            const url = new URL(base, window.location.origin);
            url.searchParams.set('year', year);

            const camSelect = document.getElementById('filter-camara');
            const camId = camSelect ? (camSelect.value || '') : '';
            const titleCam = document.getElementById('title-camara');
            const sep = document.getElementById('sep-cam');

            if (camId) {
                url.searchParams.set('camara_id', camId);
            }

            const res = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await res.json(); // {labels:['Ene'..'Dic'], values:[...]}

            if (titleCam) {
                if (camId) {
                    titleCam.textContent = camSelect.options[camSelect.selectedIndex].text;
                    sep?.classList.remove('d-none');
                } else {
                    titleCam.textContent = 'Todas las cámaras';
                    sep?.classList.remove('d-none');
                }
            }

            chSocMes && chSocMes.destroy();
            chSocMes = new Chart(el.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: data.labels || MONTHS_ES,
                    datasets: [{
                        label: 'Socios registrados',
                        data: data.values || []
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

        // init + listeners
        document.addEventListener('DOMContentLoaded', () => {
            drawSociosPorCamara();
            drawEstPorCamara();
            drawTopSocios();
            drawSolicitudesPorEstado();
            drawUsuariosPorRol();
            drawSocioDistribucion();
            loadCamarasPorMes();
        });

        document.getElementById('filter-year')?.addEventListener('change', loadCamarasPorMes);
        document.getElementById('filter-camara')?.addEventListener('change', async () => {
            const y = document.getElementById('filter-year')?.value || new Date().getFullYear();
            await loadSociosPorMes(y); // cambiar cámara → solo recarga B
        });
    </script>
@endpush
