<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Definir permisos con formato estandarizado: Módulo - Acción
        $permissions = [
            // Usuarios
            'Usuarios - Ver Modulo',
            'Usuarios - Ver',
            'Usuarios - Crear',
            'Usuarios - Editar',
            'Usuarios - Eliminar',

            // Roles y Permisos
            'Roles y Permisos - Ver',
            'Roles y Permisos - Crear',
            'Roles y Permisos - Editar',
            'Roles y Permisos - Eliminar',

            // Cámaras
            'Camaras - Ver Modulo',
            'Camaras - Ver Mantenimiento',
            'Camaras - Ver Establecimientos',
            'Camaras - Ver Socios',
            'Camaras - Ver Obligaciones',
            'Camaras - Ver Archivos Obligaciones',

            // Socios
            'Socios - Ver Modulo',
            'Socios - Ver Mantenimiento',
            'Socios - Ver Solicitudes',
            'Socios - Ver Establecimientos',
            'Socios - Ver Adherentes',
            'Socios - Ver Obligaciones',
            'Socios - Ver Archivos Obligaciones',

            // Obligaciones Legales
            'Obligaciones Legales - Ver Modulo',
            'Obligaciones Legales - Ver Mantenimiento de Entidades',
            'Obligaciones Legales - Ver Mantenimiento de Obligaciones',
            'Obligaciones Legales - Ver Obligaciones por Entidad',

            // Reportes
            'Reportes - Ver Modulo',
            'Reportes - Ver Socios por Camara',
        ];

        //Crear los permisos si no existen
        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        //Crear roles y asignar permisos

        // SUPERADMIN: Acceso total
        $superadmin = Role::firstOrCreate(['name' => 'Superadministrador']);
        $superadmin->syncPermissions(Permission::all());

        // ADMINISTRADOR
        $administrador = Role::firstOrCreate(['name' => 'Administrador']);
        $administrador->syncPermissions([
            // Usuarios
            'Usuarios - Ver Modulo',
            'Usuarios - Ver',
            'Usuarios - Crear',
            'Usuarios - Editar',
            'Usuarios - Eliminar',

            // Roles y Permisos
            'Roles y Permisos - Ver',
            'Roles y Permisos - Crear',
            'Roles y Permisos - Editar',
            'Roles y Permisos - Eliminar',

            // Cámaras
            'Camaras - Ver Modulo',
            'Camaras - Ver Mantenimiento',
            'Camaras - Ver Establecimientos',
            'Camaras - Ver Socios',
            'Camaras - Ver Obligaciones',
            'Camaras - Ver Archivos Obligaciones',

            // Socios
            'Socios - Ver Modulo',
            'Socios - Ver Mantenimiento',
            'Socios - Ver Solicitudes',
            'Socios - Ver Establecimientos',
            'Socios - Ver Adherentes',
            'Socios - Ver Obligaciones',
            'Socios - Ver Archivos Obligaciones',
        ]);

        // OPERADOR: Acceso limitado
        $operador = Role::firstOrCreate(['name' => 'Operador']);
        $operador->syncPermissions([
            'Camaras - Ver Modulo',
            'Camaras - Ver Mantenimiento',
            'Camaras - Ver Establecimientos',
            'Camaras - Ver Socios',
            'Camaras - Ver Obligaciones',
            'Camaras - Ver Archivos Obligaciones',
        ]);

        // CONSULTOR: Solo lectura general
        $consultor = Role::firstOrCreate(['name' => 'Consultor']);
        $consultor->syncPermissions([
            // Cámaras
            'Camaras - Ver Modulo',
            'Camaras - Ver Socios',
            'Camaras - Ver Archivos Obligaciones',

            // Reportes
            'Reportes - Ver Modulo',
            'Reportes - Ver Socios por Camara',
        ]);
    }
}
