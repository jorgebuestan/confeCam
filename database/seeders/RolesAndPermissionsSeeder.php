<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // 1) Resetear caché de Spatie
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () {
            $guard = 'web';

            // 2) Matriz declarativa de permisos (Módulo -> Submódulo -> Acciones)
            $map = [

                'Administrar Usuarios' => [
                    'Modulo' => ['Ver'],
                    'Usuarios' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'Roles y Permisos' => ['Ver', 'Crear', 'Editar', 'Eliminar', 'Asignar Permisos'],
                ],


                'Camaras' => [
                    'Modulo' => ['Ver', 'Ver Todas'],  // ← AÑADIDO “Ver Todas”
                    'Mantenimientos' => ['Ver', 'Crear', 'Editar', 'Afiliar_Desafiliar', 'Acceder_Archivos'],
                    'Archivos Camaras' => ['Ver', 'Agregar', 'Eliminar'],
                    'Establecimientos' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'Obligaciones' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'Archivos Obligaciones' => ['Ver', 'Guardar', 'Eliminar', 'Detalles', 'Ver Tabla'],
                ],

                'Socios' => [
                    'Modulo' => ['Ver'],
                    'Mantenimiento' => ['Ver', 'Crear', 'Editar', 'Eliminar', 'Acceder_Archivos'],
                    'Archivos Socios' => ['Ver', 'Agregar', 'Eliminar'],
                    'Solicitudes' => ['Ver', 'Agregar', 'Aprobar', 'Rechazar', 'Eliminar'],
                    'Establecimientos' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'Adherentes' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'Obligaciones' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'Archivos Obligaciones' => ['Ver', 'Guardar', 'Eliminar', 'Detalles', 'Ver Tabla'],
                ],

                'Obligaciones Legales' => [
                    'Modulo' => ['Ver'],
                    'Entidades' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'Obligaciones' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'Obligaciones por Entidad' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                ],

                'Reportes' => [
                    'Modulo' => ['Ver'],
                    'Socios por Camara' => ['Ver', 'Exportar PDF', 'Exportar Excel'],
                ],

                'Aplicación' => [
                    'Modulo' => ['Ver'],
                    'Noticias' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'Negocios' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'Categorias' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'Banners' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                ],
                'Parámetros' => [
                    'Modulo' => ['Ver'],
                    'Cargos' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                    'TipoInstituciones' => ['Ver', 'Crear', 'Editar', 'Eliminar'],
                ],
            ];

            // 3) Crear permisos a partir del mapa
            $allPermissionNames = [];

            foreach ($map as $modulo => $submodulos) {
                foreach ($submodulos as $submodulo => $acciones) {
                    foreach ($acciones as $accion) {
                        $name = "{$modulo} - {$submodulo} - {$accion}";
                        $allPermissionNames[] = $name;

                        Permission::firstOrCreate(
                            ['name' => $name, 'guard_name' => $guard],
                            ['name' => $name, 'guard_name' => $guard]
                        );
                    }
                }
            }

            // 4) BORRAR permisos obsoletos (mismo guard) que NO estén en la lista
            Permission::where('guard_name', $guard)
                ->whereNotIn('name', $allPermissionNames)
                ->delete();

            // 5) Crear/asegurar permisos deseados
            foreach ($allPermissionNames as $name) {
                Permission::firstOrCreate(
                    ['name' => $name, 'guard_name' => $guard],
                    ['name' => $name, 'guard_name' => $guard]
                );
            }

            // 5) Roles deseados (solo estos van a existir)
            $rolesDeseados = ['Superadministrador', 'Administrador', 'Operador', 'Consultor'];

            // 6) BORRAR roles obsoletos (mismo guard) que NO estén en la lista
            Role::where('guard_name', $guard)
                ->whereNotIn('name', $rolesDeseados)
                ->delete();


            // 7) Crear roles
            $superadmin = Role::firstOrCreate(['name' => 'Superadministrador', 'guard_name' => $guard]);
            $administrador = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => $guard]);
            $operador = Role::firstOrCreate(['name' => 'Operador', 'guard_name' => $guard]);
            $consultor = Role::firstOrCreate(['name' => 'Consultor', 'guard_name' => $guard]);

            // 8) Asignación de permisos por rol
            $superadmin->syncPermissions(Permission::where('guard_name', $guard)->pluck('name'));

            // Admin: CRUD general en la mayoría de submódulos + reportes
            $adminAllows = [
                // Usuarios
                'Administrar Usuarios - Modulo - Ver',
                'Administrar Usuarios - Usuarios - Ver',
                'Administrar Usuarios - Usuarios - Crear',
                'Administrar Usuarios - Usuarios - Editar',
                'Administrar Usuarios - Usuarios - Eliminar',
                'Administrar Usuarios - Roles y Permisos - Ver',
                'Administrar Usuarios - Roles y Permisos - Crear',
                'Administrar Usuarios - Roles y Permisos - Editar',
                'Administrar Usuarios - Roles y Permisos - Asignar Permisos',
                'Administrar Usuarios - Roles y Permisos - Eliminar',

                // Cámaras
                'Camaras - Modulo - Ver',
                'Camaras - Mantenimientos - Ver',
                'Camaras - Mantenimientos - Crear',
                'Camaras - Mantenimientos - Editar',
                'Camaras - Mantenimientos - Afiliar_Desafiliar',
                'Camaras - Mantenimientos - Acceder_Archivos',
                'Camaras - Archivos Camaras - Ver',
                'Camaras - Archivos Camaras - Agregar',
                'Camaras - Archivos Camaras - Eliminar',
                'Camaras - Establecimientos - Ver',
                'Camaras - Establecimientos - Crear',
                'Camaras - Establecimientos - Editar',
                'Camaras - Establecimientos - Eliminar',
                'Camaras - Obligaciones - Ver',
                'Camaras - Obligaciones - Crear',
                'Camaras - Obligaciones - Editar',
                'Camaras - Obligaciones - Eliminar',
                'Camaras - Archivos Obligaciones - Ver',
                'Camaras - Archivos Obligaciones - Guardar',
                'Camaras - Archivos Obligaciones - Eliminar',

                // Socios
                'Socios - Modulo - Ver',
                'Socios - Mantenimiento - Ver',
                'Socios - Mantenimiento - Crear',
                'Socios - Mantenimiento - Editar',
                'Socios - Mantenimiento - Eliminar',
                'Socios - Mantenimiento - Acceder_Archivos',
                'Socios - Archivos Socios - Ver',
                'Socios - Archivos Socios - Agregar',
                'Socios - Archivos Socios - Eliminar',
                'Socios - Solicitudes - Ver',
                'Socios - Solicitudes - Agregar',
                'Socios - Solicitudes - Aprobar',
                'Socios - Solicitudes - Rechazar',
                'Socios - Solicitudes - Eliminar',
                'Socios - Establecimientos - Ver',
                'Socios - Establecimientos - Crear',
                'Socios - Establecimientos - Editar',
                'Socios - Establecimientos - Eliminar',
                'Socios - Adherentes - Ver',
                'Socios - Adherentes - Crear',
                'Socios - Adherentes - Editar',
                'Socios - Adherentes - Eliminar',
                'Socios - Obligaciones - Ver',
                'Socios - Obligaciones - Crear',
                'Socios - Obligaciones - Editar',
                'Socios - Obligaciones - Eliminar',
                'Socios - Archivos Obligaciones - Ver',
                'Socios - Archivos Obligaciones - Guardar',
                'Socios - Archivos Obligaciones - Eliminar',
                'Socios - Archivos Obligaciones - Detalles',
                'Socios - Archivos Obligaciones - Ver Tabla',

                // Obligaciones Legales
                'Obligaciones Legales - Modulo - Ver',
                'Obligaciones Legales - Entidades - Ver',
                'Obligaciones Legales - Entidades - Crear',
                'Obligaciones Legales - Entidades - Editar',
                'Obligaciones Legales - Entidades - Eliminar',
                'Obligaciones Legales - Obligaciones - Ver',
                'Obligaciones Legales - Obligaciones - Crear',
                'Obligaciones Legales - Obligaciones - Editar',
                'Obligaciones Legales - Obligaciones - Eliminar',
                'Obligaciones Legales - Obligaciones por Entidad - Ver',
                'Obligaciones Legales - Obligaciones por Entidad - Crear',
                'Obligaciones Legales - Obligaciones por Entidad - Editar',
                'Obligaciones Legales - Obligaciones por Entidad - Eliminar',

                // Reportes
                'Reportes - Modulo - Ver',
                'Reportes - Socios por Camara - Ver',
                'Reportes - Socios por Camara - Exportar PDF',
                'Reportes - Socios por Camara - Exportar Excel',

                // Aplicación
                'Aplicación - Modulo - Ver',
                'Aplicación - Noticias - Ver',
                'Aplicación - Noticias - Crear',
                'Aplicación - Noticias - Editar',
                'Aplicación - Noticias - Eliminar',
                'Aplicación - Negocios - Ver',
                'Aplicación - Negocios - Crear',
                'Aplicación - Negocios - Editar',
                'Aplicación - Negocios - Eliminar',
                'Aplicación - Categorias - Ver',
                'Aplicación - Categorias - Crear',
                'Aplicación - Categorias - Editar',
                'Aplicación - Categorias - Eliminar',
                'Aplicación - Banners - Ver',
                'Aplicación - Banners - Crear',
                'Aplicación - Banners - Editar',
                'Aplicación - Banners - Eliminar',

                // Parámetros
                'Parámetros - Modulo - Ver',
                'Parámetros - Cargos - Ver',
                'Parámetros - Cargos - Crear',
                'Parámetros - Cargos - Editar',
                'Parámetros - Cargos - Eliminar',
                'Parámetros - TipoInstituciones - Ver',
                'Parámetros - TipoInstituciones - Crear',
                'Parámetros - TipoInstituciones - Editar',
                'Parámetros - TipoInstituciones - Eliminar',

            ];
            $administrador->syncPermissions($adminAllows);

            // Operador: operativo, evita eliminar donde no corresponda
            $operadorAllows = [
                // Cámaras
                'Camaras - Modulo - Ver',
                'Camaras - Mantenimientos - Ver',
                'Camaras - Mantenimientos - Crear',
                'Camaras - Mantenimientos - Editar',
                'Camaras - Mantenimientos - Acceder_Archivos',
                'Camaras - Archivos Camaras - Ver',
                'Camaras - Archivos Camaras - Agregar',
                'Camaras - Archivos Camaras - Eliminar',
                'Camaras - Establecimientos - Ver',
                'Camaras - Establecimientos - Crear',
                'Camaras - Establecimientos - Editar',
                'Camaras - Establecimientos - Eliminar',
                'Camaras - Obligaciones - Ver',
                'Camaras - Obligaciones - Crear',
                'Camaras - Obligaciones - Editar',
                'Camaras - Obligaciones - Eliminar',
                'Camaras - Archivos Obligaciones - Ver',
                'Camaras - Archivos Obligaciones - Guardar',
                'Camaras - Archivos Obligaciones - Eliminar',

                // Socios
                'Socios - Modulo - Ver',
                'Socios - Mantenimiento - Ver',
                'Socios - Mantenimiento - Crear',
                'Socios - Mantenimiento - Editar',
                'Socios - Mantenimiento - Eliminar',
                'Socios - Mantenimiento - Acceder_Archivos',
                'Socios - Archivos Socios - Ver',
                'Socios - Archivos Socios - Agregar',
                'Socios - Archivos Socios - Eliminar',
                'Socios - Solicitudes - Ver',
                'Socios - Solicitudes - Agregar',
                'Socios - Solicitudes - Aprobar',
                'Socios - Solicitudes - Rechazar',
                'Socios - Solicitudes - Eliminar',
                'Socios - Establecimientos - Ver',
                'Socios - Establecimientos - Crear',
                'Socios - Establecimientos - Editar',
                'Socios - Establecimientos - Eliminar',
                'Socios - Adherentes - Ver',
                'Socios - Adherentes - Crear',
                'Socios - Adherentes - Editar',
                'Socios - Adherentes - Eliminar',
                'Socios - Obligaciones - Ver',
                'Socios - Obligaciones - Crear',
                'Socios - Obligaciones - Editar',
                'Socios - Obligaciones - Eliminar',
                'Socios - Archivos Obligaciones - Ver',
                'Socios - Archivos Obligaciones - Guardar',
                'Socios - Archivos Obligaciones - Eliminar',
                'Socios - Archivos Obligaciones - Detalles',
                'Socios - Archivos Obligaciones - Ver Tabla',

                // Obligaciones Legales
                'Obligaciones Legales - Modulo - Ver',
                'Obligaciones Legales - Entidades - Ver',
                'Obligaciones Legales - Entidades - Crear',
                'Obligaciones Legales - Entidades - Editar',
                'Obligaciones Legales - Entidades - Eliminar',
                'Obligaciones Legales - Obligaciones - Ver',
                'Obligaciones Legales - Obligaciones - Crear',
                'Obligaciones Legales - Obligaciones - Editar',
                'Obligaciones Legales - Obligaciones - Eliminar',
                'Obligaciones Legales - Obligaciones por Entidad - Ver',
                'Obligaciones Legales - Obligaciones por Entidad - Crear',
                'Obligaciones Legales - Obligaciones por Entidad - Editar',
                'Obligaciones Legales - Obligaciones por Entidad - Eliminar',

                // Reportes
                'Reportes - Modulo - Ver',
                'Reportes - Socios por Camara - Ver',
                'Reportes - Socios por Camara - Exportar PDF',
                'Reportes - Socios por Camara - Exportar Excel',
            ];
            $operador->syncPermissions($operadorAllows);

            // Consultor: lectura + exportes de reportes
            $consultorAllows = [
                // Cámaras
                'Camaras - Modulo - Ver',
                'Camaras - Modulo - Ver Todas',
                'Camaras - Mantenimientos - Ver',
                'Camaras - Mantenimientos - Acceder_Archivos',
                'Camaras - Archivos Camaras - Ver',
                'Camaras - Establecimientos - Ver',
                'Camaras - Obligaciones - Ver',
                'Camaras - Archivos Obligaciones - Ver',

                // Socios
                'Socios - Modulo - Ver',
                'Socios - Mantenimiento - Ver',
                'Socios - Mantenimiento - Acceder_Archivos',
                'Socios - Archivos Socios - Ver',
                'Socios - Solicitudes - Ver',
                'Socios - Establecimientos - Ver',
                'Socios - Adherentes - Ver',
                'Socios - Obligaciones - Ver',
                'Socios - Archivos Obligaciones - Ver',

                // Obligaciones Legales
                'Obligaciones Legales - Modulo - Ver',
                'Obligaciones Legales - Entidades - Ver',
                'Obligaciones Legales - Obligaciones - Ver',
                'Obligaciones Legales - Obligaciones por Entidad - Ver',

                // Reportes
                'Reportes - Modulo - Ver',
                'Reportes - Socios por Camara - Ver',
                'Reportes - Socios por Camara - Exportar PDF',
                'Reportes - Socios por Camara - Exportar Excel',
            ];
            $consultor->syncPermissions($consultorAllows);
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
