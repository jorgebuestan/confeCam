<section class="mb-4">
    <div class="mb-4">
        <h4 class="fw-bold">Actualizar Contraseña</h4>
        <p class="text-muted mb-0">Asegúrate de usar una contraseña segura y difícil de adivinar.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label for="current_password" class="form-label">Contraseña actual</label>
            <input type="password" name="current_password" id="current_password" class="form-control"
                autocomplete="current-password">
            @error('current_password', 'updatePassword')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Nueva contraseña</label>
            <input type="password" name="password" id="password" class="form-control" autocomplete="new-password">
            @error('password', 'updatePassword')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirmar nueva contraseña</label>
            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control"
                autocomplete="new-password">
            @error('password_confirmation', 'updatePassword')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex align-items-center gap-3">
            <button type="submit" class="btn btn-primary">Guardar</button>

            @if (session('status') === 'password-updated')
                <span class="text-success small animate__animated animate__fadeIn">
                    Contraseña actualizada correctamente.
                </span>
            @endif
        </div>
    </form>
</section>
