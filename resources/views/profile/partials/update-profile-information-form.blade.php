{{-- Encabezado del formulario --}}
<div class="mb-4">
    <h4 class="fw-bold">Información del Perfil</h4>
    <p class="text-muted mb-0">Actualiza tu nombre y correo electrónico.</p>
</div>
<form method="post" action="{{ route('profile.update') }}">
    @csrf
    @method('patch')

    <div class="mb-3">
        <label for="name" class="form-label">Nombre</label>
        <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $user->name) }}"
            required autofocus>
        @error('name')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">Correo Electrónico</label>
        <input id="email" name="email" type="email" class="form-control"
            value="{{ old('email', $user->email) }}" required>
        @error('email')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
            <div class="mt-2">
                <p class="text-warning small">
                    Tu correo aún no ha sido verificado.
                    <button type="submit" form="send-verification" class="btn btn-link p-0 align-baseline">
                        Haz clic aquí para reenviar el correo de verificación.
                    </button>
                </p>
                @if (session('status') === 'verification-link-sent')
                    <p class="text-success small mt-1">
                        Se ha enviado un nuevo enlace de verificación a tu correo electrónico.
                    </p>
                @endif
            </div>
        @endif
    </div>

    <div class="d-flex justify-content-between align-items-center">
        <button type="submit" class="btn btn-primary">Guardar</button>

        @if (session('status') === 'profile-updated')
            <div class="text-success small ms-3">Cambios guardados correctamente.</div>
        @endif
    </div>
</form>

{{-- Este formulario oculto permite enviar el reenvío de verificación --}}
<form id="send-verification" method="post" action="{{ route('verification.send') }}" style="display: none;">
    @csrf
</form>
