<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Listado de todos los permisos por submódulo
        $permissions = [
            // Usuarios
            'Administrar Usuarios', // Permiso para ver el menu de Usuarios
            //Sub-permisos de Usuarios
            'Ver Usuarios',
            'Crear Usuarios',
            'Editar Usuarios',
            'Eliminar Usuarios',
            'Ver Roles y Permisos',
            'Crear Roles',
            'Editar Roles',
            'Eliminar Roles',

            // Cámaras
            'Ver Camaras', // Permiso para ver el menu de Cámaras
            //Sub-permisos de Cámaras
            'Ver Mantenimiento de Camaras',
            'Ver Establecimientos por Camara',
            'Ver Socios por Camara',
            'Ver Obligaciones por Camara',
            'Ver Archivos Obligaciones por Camara',

            // Socios
            'Ver Socios',  // Permiso para ver el menu de Socios
            //Sub-permisos de Socios
            'Ver Mantenimiento de Socios',
            'Ver Solicitudes de Socios',
            'Ver Establecimientos por Socios',
            'Ver Adherentes por Socios',
            'Ver Obligaciones por Socios',
            'Ver Archivos Obligaciones por Socios',

            // Obligaciones Legales
            'Ver Obligaciones Legales', // Permiso para ver el menu de Obligaciones Legales
            //Sub-permisos de Obligaciones Legales
            'Ver Mantenimiento de Entidades',
            'Ver Mantenimiento de Obligaciones',
            'Ver Obligaciones por Entidad',

            // Reportes
            'Ver Reportes', // Permiso para ver el menu de Reportes
            //Sub-permisos de Reportes
            'Ver Reportes de Socios por Camara',

        ];

        // Crear los permisos si no existen
        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // Crear roles y asignar permisos

        // SUPERADMIN: Acceso total
        $superadmin = Role::firstOrCreate(['name' => 'Superadministrador']);
        $superadmin->syncPermissions(Permission::all());

        // ADMINISTRADOR
        $administrador = Role::firstOrCreate(['name' => 'Administrador']);
        $administrador->syncPermissions([
            // Usuarios
            'Administrar Usuarios',
            'Ver Usuarios',
            'Crear Usuarios',
            'Editar Usuarios',
            'Eliminar Usuarios',
            'Ver Roles y Permisos',
            'Crear Roles',
            'Editar Roles',
            'Eliminar Roles',

            // Cámaras
            'Ver Camaras',
            'Ver Mantenimiento de Camaras',
            'Ver Establecimientos por Camara',
            'Ver Socios por Camara',
            'Ver Obligaciones por Camara',
            'Ver Archivos Obligaciones por Camara',

            // Socios
            'Ver Socios',
            'Ver Mantenimiento de Socios',
            'Ver Solicitudes de Socios',
            'Ver Establecimientos por Socios',
            'Ver Adherentes por Socios',
            'Ver Obligaciones por Socios',
            'Ver Archivos Obligaciones por Socios',

        ]);

        // OPERADOR: Acceso limitado
        $operador = Role::firstOrCreate(['name' => 'Operador']);
        $operador->syncPermissions([
            // Cámaras
            'Ver Camaras',
            'Ver Mantenimiento de Camaras',
            'Ver Establecimientos por Camara',
            'Ver Socios por Camara',
            'Ver Obligaciones por Camara',
            'Ver Archivos Obligaciones por Camara',

        ]);

        // CONSULTOR: Solo lectura general
        $consultor = Role::firstOrCreate(['name' => 'Consultor']);
        $consultor->syncPermissions([
            // Cámaras
            'Ver Camaras',
            'Ver Socios por Camara',
            'Ver Archivos Obligaciones por Camara',

            // Reportes
            'Ver Reportes',
            'Ver Reportes de Socios por Camara',
        ]);
    }
}
