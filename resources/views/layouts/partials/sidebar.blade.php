<aside id="sidebar-left" class="!bg-[#242B4E] w-64 overflow-y-auto top-[60px] left-0 h-[calc(100vh-60px)] z-[1000] fixed">
    <div class="flex items-center justify-between p-3 border-b border-gray-700">
        <div class="sidebar-toggle text-white text-lg hover:bg-gray-700 p-2 rounded-md cursor-pointer"
            data-toggle-class="sidebar-left-collapsed" data-target="html" data-fire-event="sidebar-left-toggle">
            <i class="fas fa-bars" aria-label="Toggle sidebar"></i>
        </div>
        <span id="sidebar-title" class="text-white font-bold">Menu Principal</span>
    </div>
    <nav class="mt-2 p-3 flex-1">
        <ul class="space-y-2 pl-0" id="sidebar-routes">

            <li>
                <a href="{{ route('dashboard') }}"
                    class="flex items-center gap-3 text-white hover:bg-gray-700 p-2 rounded-md cursor-pointer">
                    <i class="bx bx-home-alt"></i>
                    <span class="block hover:text-white" style="font-family: Poppins;">Inicio</span>
                </a>
            </li>

            @can('Administrar Usuarios - Modulo - Ver')
                <li>
                    <details class="group">
                        <summary
                            class="flex items-center justify-between text-white hover:bg-gray-700 p-2 rounded-md cursor-pointer">
                            <span class="flex items-center gap-3">
                                <i class="fas fa-users-cog" style="color:darkkhaki;"></i>
                                <span>Administrar Usuarios</span>
                            </span>
                            <i class="fas fa-chevron-down group-open:rotate-180 transition-transform"></i>
                        </summary>
                        <ul class="ml-4 mt-2 space-y-2">
                            @can('Administrar Usuarios - Usuarios - Ver')
                                <li>
                                    <a href="{{ route('usuarios.index') }}"
                                        class="flex items-center text-gray-300 hover:text-white">
                                        <i class="fas fa-user mr-2"></i>
                                        Usuarios
                                    </a>
                                </li>
                            @endcan
                            @can('Administrar Usuarios - Roles y Permisos - Ver')
                                <li>
                                    <a href="{{ route('roles.index') }}" class="block text-gray-300 hover:text-white">
                                        <i class="fas fa-user-shield mr-2"></i>
                                        Roles y Permisos
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </details>
                </li>
            @endcan

            @can('Camaras - Modulo - Ver')
                <li>
                    <details class="group">
                        <summary
                            class="flex items-center justify-between text-white hover:bg-gray-700 p-2 rounded-md cursor-pointer">
                            <span class="flex items-center gap-3">
                                <i class= "fas fa-building"></i>
                                <span>Cámaras</span>
                            </span>
                            <i class="fas fa-chevron-down group-open:rotate-180 transition-transform"></i>
                        </summary>
                        <ul class="ml-1 mt-2 space-y-2">
                            @can('Camaras - Mantenimientos - Ver')
                                <li><a href="{{ route('admin.maestro_camaras') }}"
                                        class="block text-gray-300 hover:text-white">Mantenimiento de Cámaras</a></li>
                            @endcan
                            @can('Camaras - Establecimientos - Ver')
                                <li><a href="{{ route('admin.establecimientos_camara') }}"
                                        class="block text-gray-300 hover:text-white">Establecimientos por Cámara</a></li>
                            @endcan
                            @can('Camaras - Obligaciones - Ver')
                                <li><a href="{{ route('admin.obligaciones_establecimientos') }}"
                                        class="block text-gray-300 hover:text-white">Obligaciones por Cámara</a></li>
                            @endcan
                            @can('Camaras - Archivos Obligaciones - Ver')
                                <li><a href="{{ route('camara.obligaciones.index') }}"
                                        class="block text-gray-300 hover:text-white">Archivos de Obligaciones por Cámara</a>
                                </li>
                            @endcan
                        </ul>
                    </details>
                </li>
            @endcan

            @can('Socios - Modulo - Ver')
                <li>
                    <details class="group">
                        <summary
                            class="flex items-center justify-between text-white hover:bg-gray-700 p-2 rounded-md cursor-pointer">
                            <span class="flex items-center gap-3">
                                <i class="fas fa-users"></i>
                                <span>Socios</span>
                            </span>
                            <i class="fas fa-chevron-down group-open:rotate-180 transition-transform"></i>
                        </summary>
                        <ul class="ml-4 mt-2 space-y-2">
                            @can('Socios - Mantenimiento - Ver')
                                <li><a href="{{ route('admin.maestro_socios') }}"
                                        class="block text-gray-300 hover:text-white">Mantenimiento de Socios</a></li>
                            @endcan
                            @can('Socios - Solicitudes - Ver')
                                <li><a href="{{ route('admin.solicitudes_socio.index') }}"
                                        class="block text-gray-300 hover:text-white">Ver Solicitudes</a></li>
                            @endcan
                            @can('Socios - Establecimientos - Ver')
                                <li><a href="{{ route('admin.establecimientos_socio') }}"
                                        class="block text-gray-300 hover:text-white">Establecimientos por Socios</a></li>
                            @endcan
                            @can('Socios - Adherentes - Ver')
                                {{-- TODAVIA NO SE ENCUENTRA OPERATIVO --}}
                                <li><a href="{{ route('admin.adherentes_socio') }}"
                                        class="block text-gray-300 hover:text-white">Adherentes por Socios</a></li>
                            @endcan
                            @can('Socios - Obligaciones - Ver')
                                <li><a href="{{ route('admin.obligaciones_establecimientos_socio') }}"
                                        class="block text-gray-300 hover:text-white">Obligaciones por Socios</a></li>
                            @endcan
                            @can('Socios - Archivos Obligaciones - Ver')
                                <li><a href="{{ route('socio.obligaciones.index') }}"
                                        class="block text-gray-300 hover:text-white">Archivos de Obligaciones por Socios</a>
                                </li>
                            @endcan
                        </ul>
                    </details>
                </li>
            @endcan

            @can('Obligaciones Legales - Modulo - Ver')
                <li>
                    <details class="group">
                        <summary
                            class="flex items-center justify-between text-white hover:bg-gray-700 p-2 rounded-md cursor-pointer">
                            <span class="flex items-center gap-3">
                                <i class="fa fa-file-contract" style="color:aquamarine;"></i>
                                <span>Obligaciones Legales</span>
                            </span>
                            <i class="fas fa-chevron-down group-open:rotate-180 transition-transform"></i>
                        </summary>
                        <ul class="ml-4 mt-2 space-y-2">
                            @can('Obligaciones Legales - Entidades - Ver')
                                <li><a href="{{ route('admin.entidades.index') }}"
                                        class="block text-gray-300 hover:text-white">Mantenimiento de Entidades</a></li>
                            @endcan
                            @can('Obligaciones Legales - Obligaciones - Ver')
                                <li><a href="{{ route('admin.maestro_obligaciones') }}"
                                        class="block text-gray-300 hover:text-white">Mantenimiento de Obligaciones</a></li>
                            @endcan
                            @can('Obligaciones Legales - Obligaciones por Entidad - Ver')
                                <li><a href="{{ route('admin.entidades_obligaciones') }}"
                                        class="block text-gray-300 hover:text-white">Obligaciones por Entidad</a></li>
                            @endcan
                        </ul>
                    </details>
                </li>
            @endcan

            @can('Reportes - Modulo - Ver')
                <li>
                    <details class="group">
                        <summary
                            class="flex items-center justify-between text-white hover:bg-gray-700 p-2 rounded-md cursor-pointer">
                            <span class="flex items-center gap-3">
                                <i class="fa fa-folder" style="color:bisque;"></i>
                                <span>Reportes</span>
                            </span>
                            <i class="fas fa-chevron-down group-open:rotate-180 transition-transform"></i>
                        </summary>
                        <ul class="ml-4 mt-2 space-y-2">
                            @can('Reportes - Socios por Camara - Ver')
                                <li><a href="{{ route('admin.reporte_socios_camara') }}"
                                        class="block text-gray-300 hover:text-white">Reportes de Socios por Cámara</a></li>
                            @endcan
                        </ul>
                    </details>
                </li>
            @endcan

        </ul>
    </nav>
</aside>
