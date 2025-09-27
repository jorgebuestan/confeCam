<header class="header">
    <!-- Columna izquierda: hamburguesa (móvil) -->
    <div class="header-left">
        <button id="mobile-menu-open" type="button"
            class="inline-flex items-center justify-center w-9 h-9 md:hidden text-white/90 hover:bg-white/10 rounded-lg focus:outline-none focus:ring-2 focus:ring-white/30"
            data-toggle-class="sidebar-left-opened" data-target="html" data-fire-event="sidebar-left-opened"
            aria-controls="navbar-user" aria-expanded="false">
            <span class="sr-only">Abrir menú principal</span>
            <svg class="w-5 h-5" viewBox="0 0 17 14" fill="none" xmlns="http://www.w3.org/2000/svg"
                aria-hidden="true">
                <path d="M1 1h15M1 7h15M1 13h15" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                    stroke-width="2" />
            </svg>
        </button>
    </div>

    <!-- Columna central: título -->
    <div class="header-center">
        <span class="header-title">@yield('pagename', 'Dashboard')</span>
    </div>

    <!-- Columna derecha: usuario -->
    <div class="header-right">
        <button id="user-menu-button" type="button" aria-expanded="false" data-dropdown-toggle="user-dropdown"
            data-dropdown-placement="bottom-end" class="user-btn focus:ring-4 focus:ring-white/30">
            <span class="sr-only">Abrir menú de usuario</span>
            <i class="fas fa-user"></i>
        </button>
    </div>

    {{-- Dropdown --}}
    <div id="user-dropdown" class="hidden my-2 text-sm list-none bg-white divide-y divide-gray-100 rounded-lg shadow">
        <div class="px-4 py-3 space-y-1">
            <span class="block text-sm text-gray-900">{{ Auth::user()->name }}</span>
            @php
                use Spatie\Permission\PermissionRegistrar;
                $teamIdCtx = app(PermissionRegistrar::class)->getPermissionsTeamId();
                $camaraLabel = is_null($teamIdCtx)
                    ? 'Todas las cámaras'
                    : optional(\App\Models\Camara::find($teamIdCtx))->razon_social;
                $u = Auth::user();
                $txt = 'Usuario';
                if ($u) {
                    $pr = app(PermissionRegistrar::class);
                    $prev = $pr->getPermissionsTeamId();
                    $pr->setPermissionsTeamId($u->hasRole('Superadministrador') ? null : $u->camara_id);
                    $u->unsetRelation('roles');
                    $txt = $u->getRoleNames()->first() ?: 'Usuario';
                    $pr->setPermissionsTeamId($prev);
                }
            @endphp
            <small class="block text-gray-700">Cámara: {{ $camaraLabel ?? '—' }}</small>
            <small class="block text-gray-700">Rol: {{ $txt }}</small>
        </div>
        <ul class="py-2" aria-labelledby="user-menu-button">
            <li><a href="{{ route('profile.edit') }}"
                    class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Perfil</a></li>
            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full text-left block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Cerrar
                        sesión</button>
                </form>
            </li>
        </ul>
    </div>
</header>
