@extends('layouts.app')

@section('suppress_global_success', 'true')

@section('pagename', 'Editar sucursal')

@section('content')
    <div class="container">
        <div class="col-lg-11 text-end my-4 d-flex justify-content-start">
            <a href="{{ route('admin.aplicacion_negocios.sucursales', $negocio) }}" class="btn btn-outline-secondary btn-sm">← Volver a sucursales</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="card">
            <header class="card-header">
                <h2 class="card-title mb-0">Editar sucursal: {{ $sucursal->nombre }}</h2>
                <p class="mb-0 text-muted small">Actualiza la información general y los horarios de la sucursal.</p>
            </header>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.aplicacion_negocios.sucursales.update', [$negocio, $sucursal]) }}">
                    @csrf
                    @method('PUT')
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="sucursalNombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                            <input type="text" id="sucursalNombre" name="nombre" class="form-control" maxlength="255" value="{{ old('nombre', $sucursal->nombre) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label for="sucursalEmail" class="form-label">Correo electrónico <span class="text-danger">*</span></label>
                            <input type="email" id="sucursalEmail" name="email" class="form-control" maxlength="255" value="{{ old('email', $sucursal->email) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label for="sucursalPassword" class="form-label">Contraseña <span class="text-danger">*</span></label>
                            <input type="password" id="sucursalPassword" name="password" class="form-control" minlength="8" maxlength="255" autocomplete="new-password">
                            <small class="text-muted">Dejar en blanco para no cambiar.</small>
                        </div>
                        <div class="col-md-6">
                            <label for="sucursalPasswordConfirm" class="form-label">Confirmar contraseña <span class="text-danger">*</span></label>
                            <input type="password" id="sucursalPasswordConfirm" name="password_confirmation" class="form-control" minlength="8" maxlength="255" autocomplete="new-password">
                        </div>
                        <div class="col-md-6">
                            <label for="sucursalCiudad" class="form-label">Ciudad</label>
                            <select id="sucursalCiudad" name="ciudad" class="form-select">
                                <option value="">Selecciona una ciudad</option>
                                @foreach ($ciudades as $ciudad)
                                    <option value="{{ $ciudad->nombre }}" @selected(old('ciudad', $sucursal->ciudad) === $ciudad->nombre)>{{ $ciudad->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="sucursalZona" class="form-label">Zona</label>
                            <input type="text" id="sucursalZona" name="zona" class="form-control" maxlength="255" value="{{ old('zona', $sucursal->zona) }}">
                        </div>
                        <div class="col-md-6">
                            <label for="sucursalCamara" class="form-label">Cámara <span class="text-danger">*</span></label>
                            <select id="sucursalCamara" name="id_camara" class="form-select" @disabled($camaras->isEmpty()) required>
                                <option value="" disabled @selected(! old('id_camara', $sucursal->id_camara))>Selecciona una cámara</option>
                                @foreach ($camaras as $camara)
                                    <option value="{{ $camara->id }}" @selected((int) old('id_camara', $sucursal->id_camara) === $camara->id)>{{ $camara->razon_social }}</option>
                                @endforeach
                            </select>
                            @if ($camaras->isEmpty())
                                <div class="form-text text-danger">No hay cámaras disponibles para seleccionar.</div>
                            @endif
                        </div>
                        <div class="col-12">
                            <input type="hidden" name="activo" value="0">
                            <label class="toggle-control" for="sucursalActiva">
                                <input class="toggle-checkbox" type="checkbox" id="sucursalActiva" name="activo" value="1" @checked(old('activo', $sucursal->activo))>
                                <span class="toggle-track" aria-hidden="true"></span>
                                <span class="toggle-label-text">Sucursal activa</span>
                            </label>
                        </div>
                    </div>

                    <h3 class="h6 text-uppercase text-muted fw-semibold mb-3">Horarios de atención</h3>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 table-borderless horario-table">
                            <thead>
                                <tr>
                                    <th style="width: 25%">Día</th>
                                    <th style="width: 25%" class="text-center">Estado</th>
                                    <th style="width: 50%">Horario</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($weekdayLabels as $day => $label)
                                    @php
                                        $horario = $sucursal->horarios->firstWhere('dia_semana', $day);
                                        $rowIdPrefix = 'horario_' . $day;
                                    @endphp
                                    <tr class="horario-row">
                                        <td class="fw-semibold">{{ $label }}</td>
                                        <td class="text-center">
                                            <input type="hidden" name="horarios[{{ $day }}][dia]" value="{{ $day }}">
                                            <input type="hidden" name="horarios[{{ $day }}][cerrado]" value="0">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input horario-cerrado" type="checkbox" id="{{ $rowIdPrefix }}_cerrado" name="horarios[{{ $day }}][cerrado]" value="1" @checked(optional($horario)->cerrado)>
                                                <label class="form-check-label" for="{{ $rowIdPrefix }}_cerrado">Cerrado</label>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-2">
                                                <div class="d-flex align-items-center gap-2">
                                                    <label class="small text-muted mb-0" for="{{ $rowIdPrefix }}_abre">Abre</label>
                                                    <input type="time" class="form-control form-control-sm" id="{{ $rowIdPrefix }}_abre" name="horarios[{{ $day }}][abre]" value="{{ optional($horario)->abre ? \Carbon\Carbon::parse(optional($horario)->abre)->format('H:i') : '' }}">
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <label class="small text-muted mb-0" for="{{ $rowIdPrefix }}_cierra">Cierra</label>
                                                    <input type="time" class="form-control form-control-sm" id="{{ $rowIdPrefix }}_cierra" name="horarios[{{ $day }}][cierra]" value="{{ optional($horario)->cierra ? \Carbon\Carbon::parse(optional($horario)->cierra)->format('H:i') : '' }}">
                                                </div>
                                            </div>
                                            @error('horarios.' . $day . '.abre')
                                                <div class="text-danger small">{{ $message }}</div>
                                            @enderror
                                            @error('horarios.' . $day . '.cierra')
                                                <div class="text-danger small">{{ $message }}</div>
                                            @enderror
                                            @error('horarios.' . $day)
                                                <div class="text-danger small">{{ $message }}</div>
                                            @enderror
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </section>
    </div>
    <style>
        .toggle-control {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            user-select: none;
            position: relative;
        }
        .toggle-checkbox {
            position: absolute;
            opacity: 0;
            width: 1px;
            height: 1px;
            margin: 0;
        }
        .toggle-track {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
            border-radius: 9999px;
            background-color: #ced4da;
            transition: background-color 0.2s ease;
            flex-shrink: 0;
        }
        .toggle-track::after {
            content: "";
            position: absolute;
            top: 2px;
            left: 2px;
            width: 20px;
            height: 20px;
            border-radius: 9999px;
            background-color: #fff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
            transition: transform 0.2s ease;
        }
        .toggle-checkbox:checked + .toggle-track {
            background-color: #0d6efd;
        }
        .toggle-checkbox:checked + .toggle-track::after {
            transform: translateX(20px);
        }
        .toggle-checkbox:focus-visible + .toggle-track {
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.35);
        }
        .toggle-label-text {
            font-size: 0.9rem;
            color: #212529;
        }
    </style>
@endsection