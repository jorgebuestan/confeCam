<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\ObligacionesCumplimiento;

class ObligacionesCumplimientoService
{
    // ===== Utilidades de período =====
    private function monthsByTipo(?string $tipo): int
    {
        return match (mb_strtolower($tipo ?? '')) {
            'mensual'   => 1,
            'bimensual' => 2,
            'trimestral' => 3,
            'semestral' => 6,
            'anual'     => 12,
            default     => 0,
        };
    }

    private function periodKeyUnique(string $fechaPresentacion): string
    {
        return 'U:' . Carbon::parse($fechaPresentacion)->format('Y-m-d');
    }
    private function periodKeyMonthly(Carbon $date): string
    {
        return 'M:'  . $date->format('Y-m');
    }
    private function periodKeyBimensual(Carbon $date): string
    {
        $m = (int)$date->format('n');
        $start = $m % 2 === 0 ? $m - 1 : $m;
        return 'B2:' . $date->format('Y-') . str_pad((string)$start, 2, '0', STR_PAD_LEFT);
    }
    private function periodKeyTrimestral(Carbon $date): string
    {
        $q = (int)ceil($date->format('n') / 3);
        return 'Q:' . $date->format('Y-') . 'Q' . $q;
    }
    private function periodKeySemestral(Carbon $date): string
    {
        $s = (int)ceil($date->format('n') / 6);
        return 'S:' . $date->format('Y-') . 'S' . $s;
    }
    private function periodKeyAnual(Carbon $date): string
    {
        return 'A:'  . $date->format('Y');
    }

    private function periodKeyForTipo(?string $tipo, Carbon $date): string
    {
        return match (mb_strtolower($tipo ?? '')) {
            'mensual'    => $this->periodKeyMonthly($date),
            'bimensual'  => $this->periodKeyBimensual($date),
            'trimestral' => $this->periodKeyTrimestral($date),
            'semestral'  => $this->periodKeySemestral($date),
            'anual'      => $this->periodKeyAnual($date),
            default      => $this->periodKeyMonthly($date),
        };
    }

    /**
     * Devuelve la meta para origen
     */
    // ====== META: CAMARA (ahora considerando id_entidad) ======
    public function getMetaCamara(int $idCamara, int $idEstablecimiento, int $idEntidad, int $idObligacion): ?array
    {
        $row = DB::table('camaras_obligaciones as co')
            ->join('obligaciones as o', 'o.id', '=', 'co.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->join('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->where('co.estado', 1)
            ->where('co.id_camara', $idCamara)
            ->where('co.id_establecimiento', $idEstablecimiento)
            ->where('co.id_entidad', $idEntidad)
            ->where('co.id_obligacion', $idObligacion)
            ->selectRaw("
              co.id as asign_id,
              tp.descripcion  as tiempo_desc,
              tpr.descripcion as tipo_desc,
              co.fecha_inicio,
              co.fecha_presentacion
            ")->first();

        if (!$row) return null;

        return [
            'asign_id'           => (int)$row->asign_id,
            'tiempo_desc'        => (string)$row->tiempo_desc,
            'tipo_desc'          => (string)$row->tipo_desc,
            'fecha_inicio'       => $row->fecha_inicio,
            'fecha_presentacion' => $row->fecha_presentacion,
        ];
    }

    // ====== META: SOCIO (usa socios_obligaciones, con id_entidad) ======
    public function getMetaSocio(int $idSocio, int $idEstablecimientoSocio, int $idEntidad, int $idObligacion): ?array
    {
        $row = DB::table('socios_obligaciones as so')
            ->join('obligaciones as o', 'o.id', '=', 'so.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->join('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->where('so.estado', 1)
            ->where('so.id_socio', $idSocio)
            ->where('so.id_establecimiento', $idEstablecimientoSocio) // OJO: es establecimientos_socios.id
            ->where('so.id_entidad', $idEntidad)
            ->where('so.id_obligacion', $idObligacion)
            ->selectRaw("
              so.id as asign_id,
              tp.descripcion  as tiempo_desc,
              tpr.descripcion as tipo_desc,
              so.fecha_inicio,
              so.fecha_presentacion
            ")->first();

        if (!$row) return null;

        return [
            'asign_id'           => (int)$row->asign_id,
            'tiempo_desc'        => (string)$row->tiempo_desc,
            'tipo_desc'          => (string)$row->tipo_desc,
            'fecha_inicio'       => $row->fecha_inicio,
            'fecha_presentacion' => $row->fecha_presentacion,
        ];
    }

    /**
     * Devuelve el periodo que MARCAREMOS como cumplido automáticamente,
     * sin pedirlo al usuario:
     * - Única vez: U:YYYY-MM-DD (fecha_presentacion)
     * - Consecutiva: el ÚLTIMO periodo pendiente <= hoy (si todos están cumplidos, marca el periodo "actual").
     */
    private function pickAutoPeriodKey(string $tiempoDesc, ?string $tipoDesc, ?string $fechaInicio, ?string $fechaPresentacion, string $origen, int $asignId): ?string
    {
        $tiempo = mb_strtolower($tiempoDesc);
        $hoy    = Carbon::today();

        if ($tiempo === 'unica vez') {
            return $fechaPresentacion ? $this->periodKeyUnique($fechaPresentacion) : null;
        }

        $step = $this->monthsByTipo($tipoDesc);
        if ($step <= 0 || !$fechaInicio) {
            return $this->periodKeyForTipo($tipoDesc, $hoy);
        }

        $cumplidos = DB::table('obligaciones_cumplimientos')
            ->where('origen', $origen)
            ->where('asign_id', $asignId)
            ->pluck('periodo')->all();
        $cumplidosSet = array_fill_keys($cumplidos, true);

        $cursor = Carbon::parse($fechaInicio)->startOfMonth();
        $ultimoPend = null;
        while ($cursor->lte($hoy)) {
            $key = $this->periodKeyForTipo($tipoDesc, $cursor);
            if (empty($cumplidosSet[$key])) {
                $ultimoPend = $key;
            }
            $cursor->addMonthsNoOverflow($step);
            if ($cursor->diffInYears($hoy) > 50) break;
        }

        return $ultimoPend ?: $this->periodKeyForTipo($tipoDesc, $hoy);
    }

    /**
     * Registra (upsert) el cumplimiento.
     */
    public function registrarCumplimiento(string $origen, int $asignId, string $periodo, ?string $observacion = null, ?string $fechaCumplimiento = null): void
    {
        ObligacionesCumplimiento::updateOrCreate(
            ['origen' => $origen, 'asign_id' => $asignId, 'periodo' => $periodo],
            [
                'fecha_cumplimiento' => $fechaCumplimiento ?: Carbon::today()->format('Y-m-d'),
                'observacion'        => $observacion,
            ]
        );
    }

    /**
     * Flujo completo para origen: camara. (Se usa en tu método guardar())
     */
    // ====== Alimentar desde archivo (CAMARA) — con id_entidad ======
    public function alimentarDesdeArchivoCamara(int $idCamara, int $idEstablecimiento, int $idEntidad, int $idObligacion, ?string $rutaArchivo = null): bool
    {
        $meta = $this->getMetaCamara($idCamara, $idEstablecimiento, $idEntidad, $idObligacion);
        if (!$meta) return false;

        $periodo = $this->pickAutoPeriodKey($meta['tiempo_desc'], $meta['tipo_desc'], $meta['fecha_inicio'], $meta['fecha_presentacion'], 'camara', (int)$meta['asign_id']);
        if (!$periodo) return false;

        $this->registrarCumplimiento('camara', (int)$meta['asign_id'], $periodo, $rutaArchivo ? ('Archivo: ' . $rutaArchivo) : null);
        return true;
    }

    // ====== Alimentar desde archivo (SOCIO) ======
    public function alimentarDesdeArchivoSocio(int $idSocio, int $idEstablecimientoSocio, int $idEntidad, int $idObligacion, ?string $rutaArchivo = null): bool
    {
        $meta = $this->getMetaSocio($idSocio, $idEstablecimientoSocio, $idEntidad, $idObligacion);
        if (!$meta) return false;

        $periodo = $this->pickAutoPeriodKey($meta['tiempo_desc'], $meta['tipo_desc'], $meta['fecha_inicio'], $meta['fecha_presentacion'], 'socio', (int)$meta['asign_id']);
        if (!$periodo) return false;

        $this->registrarCumplimiento('socio', (int)$meta['asign_id'], $periodo, $rutaArchivo ? ('Archivo: ' . $rutaArchivo) : null);
        return true;
    }
}
