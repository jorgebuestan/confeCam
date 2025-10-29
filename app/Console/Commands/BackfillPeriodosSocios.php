<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\ObligacionesCumplimientoService;

class BackfillPeriodosSocios extends Command
{
    protected $signature = 'confecam:backfill-socios-periodos 
                            {--socio_id= : Limitar a un socio}
                            {--only-active : Solo obligaciones activas}
                            {--dry-run : No guarda, solo simula}
                            {--chunk=500 : Tamaño de lote}';

    protected $description = 'Genera/sincroniza OC y AOS para socios_obligaciones existentes';

    public function handle(ObligacionesCumplimientoService $svc)
    {
        $socioId    = $this->option('socio_id');
        $onlyActive = (bool) $this->option('only-active');
        $dryRun     = (bool) $this->option('dry-run');
        $chunk      = (int) $this->option('chunk') ?: 500;

        $q = DB::table('socios_obligaciones as so')
            ->select('so.id', 'so.id_socio', 'so.id_establecimiento', 'so.id_entidad', 'so.id_obligacion', 'so.estado')
            ->when($socioId, fn($qq) => $qq->where('so.id_socio', $socioId))
            ->when($onlyActive, fn($qq) => $qq->where('so.estado', 1))
            ->orderBy('so.id');

        $total = (clone $q)->count();
        $this->info("Total asignaciones encontradas: {$total}");

        $processed = 0;
        $inserted = 0;

        $q->chunk($chunk, function ($rows) use (&$processed, &$inserted, $svc, $dryRun) {
            foreach ($rows as $row) {
                $processed++;
                if ($dryRun) {
                    $this->line("Dry-run: so_id={$row->id}");
                    continue;
                }
                try {
                    $n = $svc->syncAOSyOCPorCambioFechaInicioSocio((int)$row->id);
                    $inserted += $n;
                } catch (\Throwable $e) {
                    $this->error("Error en so_id={$row->id}: " . $e->getMessage());
                }
            }
        });

        $this->info("Procesadas: {$processed} | OC nuevas/actualizadas (estimado): {$inserted}");
        $this->info("Backfill finalizado.");
        return 0;
    }
}
