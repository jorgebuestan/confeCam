@extends('dashboard')

@section('pagename', 'Maestro de Cámaras')

@section('content')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('administrador.camaras.maestro_camaras.tabla_principal')
    @include('administrador.camaras.maestro_camaras.crear')
    @include('administrador.camaras.maestro_camaras.editar')

    {{-- Capa de carga global --}}
    <div id="carga"
        style="display: none; text-align: center; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 9999;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
            <img src="{{ asset('storage/loading/loading_256.gif') }}" alt="Cargando..." style="width: 50px; height: 50px;">
            <p style="color: white;">Procesando petición, por favor espera...</p>
        </div>
    </div>
@endsection

@push('styles')
    @include('administrador.camaras.maestro_camaras.styles')
@endpush

@push('scripts')
    @include('administrador.camaras.maestro_camaras.scripts.utils')
    @include('administrador.camaras.maestro_camaras.scripts')
    @include('administrador.camaras.maestro_camaras.scripts.tabla')
    @include('administrador.camaras.maestro_camaras.scripts.configuracion_datepicker')
    @include('administrador.camaras.maestro_camaras.scripts.modal_eventos')
    @include('administrador.camaras.maestro_camaras.scripts.actividad_economica_select2')
    @include('administrador.camaras.maestro_camaras.scripts.actividad_economica_select2_editar')
    @include('administrador.camaras.maestro_camaras.scripts.validaciones_fechas')
    @include('administrador.camaras.maestro_camaras.scripts.validaciones_inputs')
    @include('administrador.camaras.maestro_camaras.scripts.convertir_mayusculas')
    @include('administrador.camaras.maestro_camaras.scripts.registro_validaciones')
    @include('administrador.camaras.maestro_camaras.scripts.registro_submit')
    @include('administrador.camaras.maestro_camaras.scripts.ajax_edicion_camara')
    @include('administrador.camaras.maestro_camaras.scripts.ajax_modificar_camara')
    @include('administrador.camaras.maestro_camaras.scripts.ajax_desafiliacion_reafiliacion')
    @include('administrador.camaras.maestro_camaras.scripts.ajax_ubicacion_dinamica')
    @include('administrador.camaras.maestro_camaras.scripts.ajax_eliminar_camara')
@endpush
