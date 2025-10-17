@extends('layouts.app')

@section('pagename', 'Negocios')

@section('content')
    <div class="container">
        <div class="col-lg-11 text-end my-4 d-flex justify-content-start">
            <a href="{{ route('dashboard') }}" id="backToDashboard" class="btn btn-outline-secondary btn-sm">← Volver al dashboard</a>
        </div>
        <section class="card">
            <header class="card-header">
                <h2 class="card-title">Negocios</h2>
            </header>
            <div class="card-body">
                <p class="mb-0">Configura aquí la información relacionada con los negocios de la aplicación móvil.</p>
            </div>
        </section>
    </div>
@endsection
