@extends('layouts.app')

@section('pagename', 'Roles y Permisos')

@section('content')
    <div class="container">
        <h1 class="mb-3">Gestión de Roles y Permisos</h1>

        {{-- ✅ Modal de creación con permisos agrupados globales --}}
        @include('roles.create', ['permTree' => $permTree, 'rolesTree' => $rolesTree])


        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            @can('Administrar Usuarios - Roles y Permisos - Crear')
                <div>
                    <button class="btn btn-primary" id="btn-create-role" data-bs-toggle="modal" data-bs-target="#createRoleModal">
                        Crear Rol
                    </button>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label for="selectPorPagina" class="mb-0">Mostrar:</label>
                    <select id="selectPorPagina" class="form-select form-select-sm w-auto">
                        <option value="2" selected>2</option>
                        <option value="4">4</option>
                        <option value="6">6</option>
                    </select>
                    <input type="text" id="buscadorRoles" class="form-control form-control-sm"
                        placeholder="Buscar rol o permiso...">
                </div>
            @endcan
        </div>

        <div class="row" id="contenedorRoles">
            @foreach ($rolesTree as $rol)
                <div class="col-md-6 mb-4 rol-card" data-nombre="{{ strtolower($rol['name']) }}">
                    <div class="card h-100 shadow-sm">
                        {{-- HEADER: TÍTULO = NOMBRE DEL ROL --}}
                        <div class="card-header d-flex justify-content-between align-items-center"
                            style="border-left:4px solid #0d6efd">
                            <h5 class="mb-0">{{ $rol['name'] }}</h5>
                            <div class="d-flex align-items-center gap-3">
                                <small class="text-muted">{{ $rol['count'] }} permisos</small>

                                @can('Administrar Usuarios - Roles y Permisos - Editar')
                                    <button class="btn btn-sm btn-warning edit-role-btn" data-id="{{ $rol['id'] }}"
                                        data-name="{{ $rol['name'] }}" data-permission-ids='@json($rol['permission_ids'])'
                                        data-bs-toggle="modal" data-bs-target="#editRoleModal">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                @endcan

                                @can('Administrar Usuarios - Roles y Permisos - Eliminar')
                                    <button class="btn btn-sm btn-danger delete-role-btn" data-id="{{ $rol['id'] }}"
                                        title="Eliminar Rol">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endcan
                            </div>
                        </div>

                        {{-- BODY: MÓDULO → SUBMÓDULO → ACCIONES (badges) --}}
                        <div class="card-body">
                            @foreach ($rol['tree'] as $modulo => $submodulos)
                                <div class="module-block"> {{-- ← NUEVO: contenedor por MÓDULO --}}
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <h5 class="module-title mb-0">{{ $modulo }}</h5> {{-- ← clase para tamaño --}}
                                    </div>

                                    @foreach ($submodulos as $submodulo => $acciones)
                                        <h6 class="submodule-title text-muted fw-semibold mb-2">{{ $submodulo }}</h6>
                                        {{-- ← clase para tamaño --}}
                                        <div class="d-flex flex-wrap gap-2 mb-3">
                                            @foreach ($acciones as $accion)
                                                <span class="badge badge-action">{{ $accion }}</span>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        {{-- Paginación manual --}}
        <nav aria-label="Paginación de roles" class="mt-3">
            <ul class="pagination justify-content-center" id="paginacionRoles"></ul>
        </nav>
    </div>


    @include('roles.edit', ['permTree' => $permTree, 'rolesTree' => $rolesTree])
@endsection

@include('roles.scripts')

@push('styles')
    <style>
        /*----------------------------------------------------
            ESTILOS PARA ROLES Y PERMISOS
        ----------------------------------------------------*/


        /* Usa una variable para el color de acento del header */
        .card-header {
            --accent: #0d6efd;
            /* azul del borde izquierdo */
            border-left: 4px solid var(--accent);
        }

        /* TÍTULOS */
        .module-title {
            font-size: 1.375rem;
            /* ~22px: título de MÓDULO */
            line-height: 1.2;
            font-weight: 500;
            color: #0f172a;
            /* slate-900 */
        }

        .submodule-title {
            font-size: 1.125rem;
            /* ~18px: subtítulo de SUBMÓDULO */
            line-height: 1.35;
            font-weight: 400;
            color: #64748b;
            /* slate-500/600 */
        }

        /* BADGES */
        .badge-action {
            background: #fff;
            color: #334155;
            /* slate-700 */
            border: 1px solid #e5e7eb;
            /* gray-200 */
            border-radius: 9999px;
            padding: .4rem .7rem;
            font-weight: 600;
            font-size: .9rem;
            line-height: 1;
            white-space: nowrap;
            max-width: 220px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .badge-action:hover {
            border-color: #cbd5e1;
        }

        /* slate-300 */

        /* DIVISOR SOLO ENTRE MÓDULOS */
        .module-block+.module-block {
            border-top: 2px solid #e9eef5;
            /* línea limpia y consistente */
            margin-top: 1rem;
            padding-top: 1rem;
            transition: border-color .18s ease;
        }

        /* Al pasar el mouse: el divisor hereda el acento */
        .module-block:hover+.module-block {
            border-top-color: var(--accent);
        }


        /* Opcional: atenuar los <hr> residuales si alguno quedó en la vista */
        .card-body hr {
            display: none;
        }

        /*-----------------------------------------------------------
            ESTILOS PARA MODALES DE CREACIÓN Y EDICIÓN DE ROLES
        -----------------------------------------------------------*/

        /*-----------------------------------------------------
                        Modal de creación
        -------------------------------------------------------*/

        .badge-action {
            background: #fff;
            color: #334155;
            border: 1px solid #e5e7eb;
            border-radius: 9999px;
            padding: .35rem .6rem;
            font-weight: 600;
            font-size: .85rem;
            line-height: 1;
            white-space: nowrap;
            max-width: 220px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .badge-action:hover {
            border-color: #cbd5e1;
        }

        .permission-module+.permission-module {
            border-top: 2px solid #eef2f7;
        }

        .submodule-title {
            font-size: 1rem;
            font-weight: 700;
            color: #0f172a;
        }

        .accordion-button {
            font-weight: 700;
        }

        /* Fuerza el collapse a mostrarse correctamente */
        #createRoleModal .accordion .collapsing {
            height: auto !important;
            overflow: visible !important;
        }

        #createRoleModal .accordion .collapse.show {
            display: block !important;
            visibility: visible !important;
        }

        #createRoleModal .permission-submodule {
            display: block !important;
            visibility: visible !important;
        }

        /*-----------------------------------------------------
                            Modal de edición
                    -------------------------------------------------------*/

        #editRoleModal .accordion .collapsing {
            height: auto !important;
            overflow: visible !important;
        }

        #editRoleModal .accordion .collapse.show {
            display: block !important;
            visibility: visible !important;
        }

        /* Permite que el Swal se muestre por encima del modal de Bootstrap */

        .swal2-container {
            z-index: 20000 !important;
        }
    </style>
@endpush
