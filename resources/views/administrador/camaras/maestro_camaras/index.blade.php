@extends('dashboard')

@section('pagename', 'Maestro de Cámaras')

@section('content')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('administrador.camaras.maestro_camaras.tabla_principal')
    @include('administrador.camaras.maestro_camaras.crear')
    @include('administrador.camaras.maestro_camaras.editar')
    @include('administrador.camaras.documentos_camaras', [
        'camaraId' => $camara->id ?? ($camaraId ?? null),
    ])

    {{-- Capa de carga global --}}
    <div id="carga"
        style="display: none; text-align: center; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 9999;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
            <img src="{{ asset('storage/loading/loading_256.gif') }}" alt="Cargando..." style="width: 50px; height: 50px;">
            <p style="color: white;">Procesando petición, por favor espera...</p>
        </div>
    </div>
    {{-- Fin capa de carga global --}}
    <input type="hidden" id="page_camara_id" value="{{ $camara->id ?? ($camaraId ?? '') }}">
@endsection

@push('styles')
    @include('administrador.camaras.maestro_camaras.styles')
@endpush

@push('scripts')
    @include('administrador.camaras.maestro_camaras.scripts.utils')
    @include('administrador.camaras.maestro_camaras.scripts')
    @include('administrador.camaras.maestro_camaras.scripts.tabla')
    @include('administrador.camaras.maestro_camaras.scripts.configuracion_datepicker')
    @include('administrador.camaras.maestro_camaras.scripts.actividad_economica_select2')
    @include('administrador.camaras.maestro_camaras.scripts.validaciones')
    @include('administrador.camaras.maestro_camaras.scripts.registro_validaciones')
    @include('administrador.camaras.maestro_camaras.scripts.registro_submit')
    @include('administrador.camaras.maestro_camaras.scripts.ajax_edicion_camara')
    @include('administrador.camaras.maestro_camaras.scripts.ajax_desafiliacion_reafiliacion')
    @include('administrador.camaras.maestro_camaras.scripts.ajax_ubicacion_dinamica')
    @include('administrador.camaras.maestro_camaras.scripts.ajax_eliminar_camara')
@endpush
