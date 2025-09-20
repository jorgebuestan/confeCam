<?php

namespace App\Policies;

use App\Models\User;

class ReporteSociosCamaraPolicy
{
    /**
     * Ver pantalla/listado del reporte.
     */
    public function view(User $user): bool
    {
        return $user->can('Reportes - Socios por Camara - Ver');
    }

    /**
     * Exportar a Excel.
     */
    public function exportExcel(User $user): bool
    {
        return $user->can('Reportes - Socios por Camara - Exportar Excel');
    }

    /**
     * Exportar a PDF.
     */
    public function exportPdf(User $user): bool
    {
        return $user->can('Reportes - Socios por Camara - Exportar PDF');
    }
}
