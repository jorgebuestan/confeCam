@extends('layouts.app')

@section('pagename', 'Perfil de Usuario')

@section('content')
    <div class="container">
        <h2 class="mb-4">Editar Perfil</h2>

        {{-- Actualizar información del perfil --}}
        <div class="card mb-4">
            <div class="card-header">
                Información del Usuario
            </div>
            <div class="card-body">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        {{-- Cambiar contraseña --}}
        <div class="card mb-4">
            <div class="card-header">
                Cambiar Contraseña
            </div>
            <div class="card-body">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        {{-- Eliminar cuenta --}}
        <div class="card">
            <div class="card-header bg-danger text-white">
                Eliminar Cuenta
            </div>
            <div class="card-body">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
@endsection
