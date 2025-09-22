<header class="header flex items-center justify-between gap-2 w-full px-2 !fixed top-0 z-50 !h-[60px]">
    <div class="m-1 flex items-center">
        {{-- Logo opcional --}}
        {{-- <a href="{{ url('/') }}">
            <img src="{{ asset('porto/img/logo.png') }}" width="75" height="35" alt="CamaraAdmin" />
        </a> --}}
    </div>
    <div></div>

    <div class="flex items-center md:order-2 space-x-3 md:space-x-0 rtl:space-x-reverse px-2 relative">
        {{-- User Dropdown Button --}}
        <button type="button"
            class="flex text-sm bg-gray-800 rounded-full md:me-0 focus:ring-4 focus:ring-gray-300 hover:ring-gray-300 hover:ring-4"
            id="user-menu-button" aria-expanded="false" data-dropdown-toggle="user-dropdown"
            data-dropdown-placement="bottom">
            <span class="sr-only">Open user menu</span>
            <span class="w-6 h-6 md:w-8 md:h-8 rounded-full bg-gray-300 flex items-center justify-center">
                <i class="fas fa-user text-xs md:text-sm"></i>
            </span>
        </button>

        {{-- User Dropdown Menu --}}
        <div class="hidden my-4 text-base list-none bg-white divide-y divide-gray-100 rounded-lg shadow"
            id="user-dropdown">
            <div class="px-4 py-3 flex flex-col gap-2">
                <span class="block text-xs text-gray-900">{{ Auth::user()->name }}</span>
                @php
                    $teamId = app(\Spatie\Permission\PermissionRegistrar::class)->getPermissionsTeamId();
                    $camaraLabel = is_null($teamId)
                        ? 'Todas las cámaras'
                        : optional(\App\Models\Camara::find($teamId))->razon_social;
                @endphp
                <small>cámara: {{ $camaraLabel ?? '—' }}</small>

                @php
                    use Spatie\Permission\PermissionRegistrar;

                    $u = Auth::user();
                    $txt = 'Usuario';

                    if ($u) {
                        $pr = app(PermissionRegistrar::class);
                        $prev = $pr->getPermissionsTeamId();

                        // Superadmin global; otros usan su camara_id
                        $teamId = $u->hasRole('Superadministrador') ? null : $u->camara_id;
                        $pr->setPermissionsTeamId($teamId);

                        // ⚠️ muy importante: limpiar la relación roles para que se recargue en este team
                        $u->unsetRelation('roles');

                        $txt = $u->getRoleNames()->first() ?: 'Usuario';

                        // restaurar el team del request
                        $pr->setPermissionsTeamId($prev);
                    }
                @endphp

                <span class="block text-xs text-gray-500 truncate">{{ $txt }}</span>

            </div>

            <ul class="list-unstyled py-2" aria-labelledby="user-menu-button">
                <li>
                    <a class="block px-4 py-2 text-xs text-gray-700 hover:bg-gray-100 cursor-pointer"
                        href="{{ route('profile.edit') }}">
                        Perfil
                    </a>
                </li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <a class="block px-4 py-2 text-xs text-gray-700 hover:bg-gray-100 cursor-pointer"
                            onclick="event.preventDefault(); this.closest('form').submit();">
                            {{ __('Cerrar sesión') }}
                        </a>
                    </form>
                </li>
            </ul>
        </div>

        {{-- Botón para abrir menú lateral en móvil --}}
        <button data-collapse-toggle="navbar-user" type="button"
            class="inline-flex items-center p-2 w-8 h-8 md:w-8 md:h-8 justify-center text-sm text-gray-500 rounded-lg md:hidden hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200"
            data-toggle-class="sidebar-left-opened" data-target="html" data-fire-event="sidebar-left-opened"
            aria-controls="navbar-user" aria-expanded="false" id="mobile-menu-open">
            <span class="sr-only">Open main menu</span>
            <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 17 14">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M1 1h15M1 7h15M1 13h15" />
            </svg>
        </button>
    </div>
</header>
