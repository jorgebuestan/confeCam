<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ObligacionesCumplimientoService
{
    /* ============================================================
     *          META (sin cambios de firma)
     * ============================================================ */

    // CAMARA
    public function getMetaCamara(int $idCamara, int $idEstablecimiento, int $idEntidad, int $idObligacion): ?array
    {
        $row = DB::table('camaras_obligaciones as co')
            ->join('obligaciones as o', 'o.id', '=', 'co.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->leftJoin('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->where('co.estado', 1) // solo activas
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
            'asign_id'           => (int) $row->asign_id,
            'tiempo_desc'        => (string) $row->tiempo_desc,   // Consecutiva | Única vez
            'tipo_desc'          => (string) $row->tipo_desc,     // Mensual | Bimensual | ...
            'fecha_inicio'       => $row->fecha_inicio,
            'fecha_presentacion' => $row->fecha_presentacion,     // solo aplica Única vez
        ];
    }

    // SOCIO
    public function getMetaSocio(int $idSocio, int $idEstablecimientoSocio, int $idEntidad, int $idObligacion): ?array
    {
        $row = DB::table('socios_obligaciones as so')
            ->join('obligaciones as o', 'o.id', '=', 'so.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->leftJoin('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->where('so.estado', 1) // solo activas
            ->where('so.id_socio', $idSocio)
            ->where('so.id_establecimiento', $idEstablecimientoSocio) // establecimientos_socios.id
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
            'asign_id'           => (int) $row->asign_id,
            'tiempo_desc'        => (string) $row->tiempo_desc,
            'tipo_desc'          => (string) $row->tipo_desc,
            'fecha_inicio'       => $row->fecha_inicio,
            'fecha_presentacion' => $row->fecha_presentacion,
        ];
    }

    /* ============================================================
     * Cálculo de período DESDE la fecha de subida (uploadedAt)
     * Devuelve: [periodKey, periodTipo, pIni, pFin]
     * ============================================================ */
    public function periodFromUpload(
        string $tiempoDesc,     // "Consecutiva" | "Única vez"
        ?string $tipoDesc,      // "Mensual", "Bimensual", "Trimestral", "Semestral", "Anual"
        ?string $fechaInicio,   // referencia de asignación (para Única vez si no hay presentacion)
        ?string $fechaPresent,  // solo para "Única vez"
        Carbon $uploadedAt
    ): ?array {
        $tiempo = mb_strtolower(trim($tiempoDesc));
        $tipo   = mb_strtolower(trim((string) $tipoDesc));

        // ÚNICA VEZ → un solo período
        if ($tiempo === 'única vez' || $tiempo === 'unica vez') {
            $pIni = $fechaPresent
                ? Carbon::parse($fechaPresent)
                : ($fechaInicio ? Carbon::parse($fechaInicio) : $uploadedAt->copy());
            $pFin = $pIni->copy();
            return ['U:UNICA', 'UNI', $pIni, $pFin];
        }

        // CONSECUtIVA → el período se decide con la FECHA DE SUBIDA
        $y = (int) $uploadedAt->year;
        $m = (int) $uploadedAt->month;

        switch ($tipo) {
            case 'mensual':
                $pIni = Carbon::create($y, $m, 1, 0, 0, 0);
                $pFin = $pIni->copy()->endOfMonth();
                return ['M:' . $pIni->format('Y-m'), 'MEN', $pIni, $pFin];

            case 'bimensual':
                $slot   = (int) ceil($m / 2);                // 1..6
                $sMonth = ($slot - 1) * 2 + 1;               // 1,3,5,7,9,11
                $pIni   = Carbon::create($y, $sMonth, 1, 0, 0, 0);
                $pFin   = $pIni->copy()->addMonths(1)->endOfMonth();
                return ['B:' . $y . '-' . $slot, 'BIM', $pIni, $pFin];

            case 'trimestral':
                $q      = (int) ceil($m / 3);                // 1..4
                $sMonth = ($q - 1) * 3 + 1;                  // 1,4,7,10
                $pIni   = Carbon::create($y, $sMonth, 1, 0, 0, 0);
                $pFin   = $pIni->copy()->addMonths(2)->endOfMonth();
                return ['T:' . $y . '-Q' . $q, 'TRI', $pIni, $pFin];

            case 'semestral':
                $h      = ($m <= 6) ? 1 : 2;
                $sMonth = ($h === 1) ? 1 : 7;
                $pIni   = Carbon::create($y, $sMonth, 1, 0, 0, 0);
                $pFin   = $pIni->copy()->addMonths(5)->endOfMonth();
                return ['S:' . $y . '-H' . $h, 'SEM', $pIni, $pFin];

            case 'anual':
                $pIni = Carbon::create($y, 1, 1, 0, 0, 0);
                $pFin = $pIni->copy()->endOfYear();
                return ['A:' . $y, 'ANU', $pIni, $pFin];
        }

        // Por defecto, mensual
        $pIni = Carbon::create($y, $m, 1, 0, 0, 0);
        $pFin = $pIni->copy()->endOfMonth();
        return ['M:' . $pIni->format('Y-m'), 'MEN', $pIni, $pFin];
    }

    /* ============================================================
     * Upsert en obligaciones_cumplimientos (única fuente de verdad)
     * ============================================================ */
    public function registrarCumplimiento(
        string $origen,            // 'camara' | 'socio'
        int $idAsignacion,         // camaras_obligaciones.id | socios_obligaciones.id
        string $periodKey,         // p.ej. M:2025-10, S:2025-H1, U:UNICA
        string $periodTipo,        // MEN|BIM|TRI|SEM|ANU|UNI
        ?Carbon $pIni,
        ?Carbon $pFin,
        ?Carbon $fechaCumplimiento = null,
        ?string $evidenciaPath = null,
        ?string $fuente = null
    ): void {
        $now = Carbon::now();

        DB::table('obligaciones_cumplimientos')->updateOrInsert(
            [
                'origen'        => $origen,
                'id_asignacion' => $idAsignacion,
                'periodo_key'   => $periodKey,
            ],
            [
                'periodo_tipo'       => $periodTipo,
                'periodo_inicio'     => $pIni?->toDateString(),
                'periodo_fin'        => $pFin?->toDateString(),
                'fecha_cumplimiento' => $fechaCumplimiento?->toDateTimeString(), // <-- columna real
                'evidencia_path'     => $evidenciaPath,
                'fuente'             => $fuente, // 'archivo_camara' | 'archivo_socio' | 'manual'
                'estado_calc'        => $fechaCumplimiento
                    ? 'cumplida'
                    : DB::raw("CASE WHEN periodo_fin < CURDATE() THEN 'vencida' ELSE COALESCE(estado_calc,'al_dia') END"),
                'updated_at'         => $now->toDateTimeString(),
                'created_at'         => DB::raw('COALESCE(created_at, "' . $now->toDateTimeString() . '")'),
            ]
        );
    }

    /* ============================================================
     * Entradas públicas para CAMARA y SOCIO (se llaman desde controllers)
     * ============================================================ */

    // CAMARA
    public function alimentarDesdeArchivoCamara(
        int $idCamara,
        int $idEstablecimiento,
        int $idEntidad,
        int $idObligacion,
        ?string $rutaArchivo = null,
        ?Carbon $uploadedAt = null // opcional: pasa $modeloArchivo->updated_at si quieres exactitud
    ): bool {
        // Validar asignación activa
        $ok = DB::table('camaras_obligaciones')->where([
            'id_camara'          => $idCamara,
            'id_establecimiento' => $idEstablecimiento,
            'id_entidad'         => $idEntidad,
            'id_obligacion'      => $idObligacion,
            'estado'             => 1,
        ])->exists();

        if (!$ok) return false;

        $meta = $this->getMetaCamara($idCamara, $idEstablecimiento, $idEntidad, $idObligacion);
        if (!$meta) return false;

        $uploadedAt = $uploadedAt ?: Carbon::now();

        [$key, $tipo, $pIni, $pFin] = $this->periodFromUpload(
            $meta['tiempo_desc'],
            $meta['tipo_desc'],
            $meta['fecha_inicio'],
            $meta['fecha_presentacion'],
            $uploadedAt
        ) ?? [null, null, null, null];

        if (!$key) return false;

        $this->registrarCumplimiento(
            'camara',
            (int) $meta['asign_id'],
            $key,
            $tipo,
            $pIni,
            $pFin,
            $uploadedAt,
            $rutaArchivo,
            'archivo_camara',
            $rutaArchivo ? ('Archivo: ' . $rutaArchivo) : null
        );

        return true;
    }

    public function alimentarDesdeArchivoCamaraPorPeriodoKey(
        int $idCamara,
        int $idEstablecimiento,
        int $idEntidad,
        int $idObligacion,
        string $periodoKey,
        ?string $rutaArchivo = null,
        ?Carbon $uploadedAt = null
    ): bool {
        // Asignación activa
        $meta = $this->getMetaCamara($idCamara, $idEstablecimiento, $idEntidad, $idObligacion);
        if (!$meta) return false;

        $asignId   = (int)$meta['asign_id'];
        $uploadedAt = $uploadedAt ?: Carbon::now();

        // Intentar tomar tipo/ini/fin desde OC (ya sembrado por seed/sync)
        $oc = DB::table('obligaciones_cumplimientos')
            ->where('origen', 'camara')
            ->where('id_asignacion', $asignId)
            ->where('periodo_key', $periodoKey)
            ->select('periodo_tipo', 'periodo_inicio', 'periodo_fin')
            ->first();

        if ($oc) {
            $tipo = (string)$oc->periodo_tipo;
            $pIni = Carbon::parse($oc->periodo_inicio);
            $pFin = Carbon::parse($oc->periodo_fin);
        } else {
            // Fallback si alguien no sincronizó antes
            [$tipo, $pIni, $pFin] = $this->parsePeriodoKey($periodoKey) ?? [null, null, null];
            if (!$tipo || !$pIni || !$pFin) return false;
        }

        $this->registrarCumplimiento(
            'camara',
            $asignId,
            $periodoKey,
            $tipo,
            $pIni,
            $pFin,
            $uploadedAt,
            $rutaArchivo,
            'archivo_camara'
        );

        return true;
    }


    public function anularArchivoCamaraPorPeriodoKey(
        int $idCamara,
        int $idEstablecimiento,
        int $idEntidad,
        int $idObligacion,
        string $periodoKey
    ): bool {
        $meta = $this->getMetaCamara($idCamara, $idEstablecimiento, $idEntidad, $idObligacion);
        if (!$meta) return false;

        $asignId = (int)$meta['asign_id'];

        $row = DB::table('obligaciones_cumplimientos')
            ->where('origen', 'camara')
            ->where('id_asignacion', $asignId)
            ->where('periodo_key', $periodoKey)
            ->select('periodo_fin')
            ->first();

        if (!$row) return false;

        $fin = Carbon::parse($row->periodo_fin);

        DB::table('obligaciones_cumplimientos')
            ->where('origen', 'camara')
            ->where('id_asignacion', $asignId)
            ->where('periodo_key', $periodoKey)
            ->update([
                'evidencia_path'     => null,
                'fecha_cumplimiento' => null,
                'fuente'             => null,
                'estado_calc'        => Carbon::today()->gt($fin) ? 'vencida' : 'al_dia',
                'updated_at'         => now(),
            ]);

        return true;
    }



    // SOCIO
    public function alimentarDesdeArchivoSocio(
        int $idSocio,
        int $idEstablecimientoSocio,
        int $idEntidad,
        int $idObligacion,
        ?string $rutaArchivo = null,
        ?Carbon $uploadedAt = null
    ): bool {
        // Validar asignación activa
        $ok = DB::table('socios_obligaciones')->where([
            'id_socio'           => $idSocio,
            'id_establecimiento' => $idEstablecimientoSocio, // establecimientos_socios.id
            'id_entidad'         => $idEntidad,
            'id_obligacion'      => $idObligacion,
            'estado'             => 1,
        ])->exists();

        if (!$ok) return false;

        $meta = $this->getMetaSocio($idSocio, $idEstablecimientoSocio, $idEntidad, $idObligacion);
        if (!$meta) return false;

        $uploadedAt = $uploadedAt ?: Carbon::now();

        [$key, $tipo, $pIni, $pFin] = $this->periodFromUpload(
            $meta['tiempo_desc'],
            $meta['tipo_desc'],
            $meta['fecha_inicio'],
            $meta['fecha_presentacion'],
            $uploadedAt
        ) ?? [null, null, null, null];

        if (!$key) return false;

        $this->registrarCumplimiento(
            'socio',
            (int) $meta['asign_id'],
            $key,
            $tipo,
            $pIni,
            $pFin,
            $uploadedAt,
            $rutaArchivo,
            'archivo_socio',
            $rutaArchivo ? ('Archivo: ' . $rutaArchivo) : null
        );

        return true;
    }

    /* =========================================
            Helpers para iterar períodos 
       ========================================== */

    private function stepMonths(?string $tipoDesc): int
    {
        return match (mb_strtolower($tipoDesc ?? '')) {
            'mensual'   => 1,
            'bimensual' => 2,
            'trimestral' => 3,
            'semestral' => 6,
            'anual'     => 12,
            default     => 1,
        };
    }

    /** Alinea un cursor al inicio “natural” del período (bimestre, trimestre, etc.). */
    private function alignCursorStart(string $tipoDesc, Carbon $cursor): Carbon
    {
        $m = (int)$cursor->month;
        $y = (int)$cursor->year;

        return match (mb_strtolower($tipoDesc)) {
            'bimensual' => Carbon::create($y, ($m % 2 === 0 ? $m - 1 : $m), 1),
            'trimestral' => Carbon::create($y, (int)(floor(($m - 1) / 3) * 3 + 1), 1),
            'semestral' => Carbon::create($y, $m <= 6 ? 1 : 7, 1),
            'anual'     => Carbon::create($y, 1, 1),
            default     => Carbon::create($y, $m, 1),
        };
    }

    /** A partir de un cursor alineado, calcula key/tipo/ini/fin del período. */
    private function periodFromCursor(string $tipoDesc, Carbon $cursor): array
    {
        $tipo = match (mb_strtolower($tipoDesc)) {
            'mensual'   => 'MEN',
            'bimensual' => 'BIM',
            'trimestral' => 'TRI',
            'semestral' => 'SEM',
            'anual'     => 'ANU',
            default     => 'MEN',
        };

        $start = $this->alignCursorStart($tipoDesc, $cursor->copy());
        $key = match ($tipo) {
            'MEN' => 'M:' . $start->format('Y-m'),
            'BIM' => 'B:' . $start->format('Y-') . (int)ceil($start->month / 2),
            'TRI' => 'T:' . $start->format('Y-') . 'Q' . (int)ceil($start->month / 3),
            'SEM' => 'S:' . $start->format('Y-') . 'H' . ($start->month <= 6 ? 1 : 2),
            'ANU' => 'A:' . $start->format('Y'),
            default => 'M:' . $start->format('Y-m'),
        };

        $fin = match ($tipo) {
            'MEN' => $start->copy()->endOfMonth(),
            'BIM' => $start->copy()->addMonths(1)->endOfMonth(),
            'TRI' => $start->copy()->addMonths(2)->endOfMonth(),
            'SEM' => $start->copy()->addMonths(5)->endOfMonth(),
            'ANU' => $start->copy()->endOfYear(),
            default => $start->copy()->endOfMonth(),
        };

        return [$key, $tipo, $start, $fin];
    }

    /** Genera todas las keys esperadas desde fecha_inicio hasta hoy (inclusive). */
    private function expectedPeriodsSinceStart(?string $tipoDesc, ?string $fechaInicio, Carbon $today): array
    {
        if (!$fechaInicio) return [];
        $step = $this->stepMonths($tipoDesc);
        $cursor = Carbon::parse($fechaInicio)->startOfMonth();
        $cursor = $this->alignCursorStart($tipoDesc ?? 'mensual', $cursor);

        $out = [];
        $limit = 1000; // safety
        while ($cursor->lte($today) && $limit-- > 0) {
            [$key, $tipo, $ini, $fin] = $this->periodFromCursor($tipoDesc ?? 'mensual', $cursor);
            $out[] = [$key, $tipo, $ini, $fin];
            $cursor->addMonthsNoOverflow($step);
        }
        return $out;
    }


    private function parsePeriodoKey(string $key): ?array
    {
        $key = strtoupper(trim($key));

        if ($key === 'U:UNICA') {
            $hoy = Carbon::today();
            return ['UNI', $hoy->copy(), $hoy->copy()];
        }

        if (preg_match('/^M:(\d{4})-(\d{2})$/', $key, $m)) {
            $y = (int)$m[1];
            $mo = (int)$m[2];
            $ini = Carbon::create($y, $mo, 1);
            return ['MEN', $ini, $ini->copy()->endOfMonth()];
        }

        if (preg_match('/^B:(\d{4})-([1-6])$/', $key, $m)) {
            $y = (int)$m[1];
            $slot = (int)$m[2];
            $startMonth = ($slot - 1) * 2 + 1;
            $ini = Carbon::create($y, $startMonth, 1);
            return ['BIM', $ini, $ini->copy()->addMonths(1)->endOfMonth()];
        }

        if (preg_match('/^T:(\d{4})-Q([1-4])$/', $key, $m)) {
            $y = (int)$m[1];
            $q = (int)$m[2];
            $startMonth = ($q - 1) * 3 + 1;
            $ini = Carbon::create($y, $startMonth, 1);
            return ['TRI', $ini, $ini->copy()->addMonths(2)->endOfMonth()];
        }

        if (preg_match('/^S:(\d{4})-H([12])$/', $key, $m)) {
            $y = (int)$m[1];
            $h = (int)$m[2];
            $startMonth = ($h == 1) ? 1 : 7;
            $ini = Carbon::create($y, $startMonth, 1);
            return ['SEM', $ini, $ini->copy()->addMonths(5)->endOfMonth()];
        }

        if (preg_match('/^A:(\d{4})$/', $key, $m)) {
            $y = (int)$m[1];
            $ini = Carbon::create($y, 1, 1);
            return ['ANU', $ini, $ini->copy()->endOfYear()];
        }

        return null;
    }

    /**
     * Sincroniza `obligaciones_cumplimientos` cuando cambia `fecha_inicio` de la asignación.
     *
     * Regla:
     *  - Se crean filas faltantes desde nueva fecha_inicio hasta hoy.
     *  - Se marcan con estado_calc:
     *      * 'vencida' si hoy > periodo_fin y no hay cumplimiento
     *      * 'al_dia'  si hoy <= periodo_fin y no hay cumplimiento
     *  - Se eliminan filas que queden “fuera” del nuevo rango SÓLO si no están cumplidas (sin fecha_cumplimiento).
     *  - Las que ya están cumplidas se conservan.
     */
    public function syncPorCambioFechaInicio(string $origen, int $idAsignacion): int
    {
        // 1) Traer meta
        if ($origen === 'camara') {
            $row = DB::table('camaras_obligaciones as a')
                ->join('obligaciones as o', 'o.id', '=', 'a.id_obligacion')
                ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
                ->join('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
                ->where('a.id', $idAsignacion)
                ->selectRaw("
                tp.descripcion  as tiempo_desc,
                tpr.descripcion as tipo_desc,
                a.fecha_inicio,
                a.fecha_presentacion
            ")->first();
        } else {
            $row = DB::table('socios_obligaciones as a')
                ->join('obligaciones as o', 'o.id', '=', 'a.id_obligacion')
                ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
                ->join('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
                ->where('a.id', $idAsignacion)
                ->selectRaw("
                tp.descripcion  as tiempo_desc,
                tpr.descripcion as tipo_desc,
                a.fecha_inicio,
                a.fecha_presentacion
            ")->first();
        }
        if (!$row) return 0;

        $tiempo = mb_strtolower($row->tiempo_desc ?? '');
        $tipo   = (string) $row->tipo_desc;
        $today  = Carbon::today();

        // ========= ÚNICA VEZ =========
        if ($tiempo === 'unica vez' || $tiempo === 'única vez') {
            $pIni = $row->fecha_presentacion
                ? Carbon::parse($row->fecha_presentacion)
                : ($row->fecha_inicio ? Carbon::parse($row->fecha_inicio) : $today->copy());
            $pFin = $pIni->copy();
            $key  = 'U:UNICA';

            // ¿Existe?
            $exists = DB::table('obligaciones_cumplimientos')
                ->where('origen', $origen)
                ->where('id_asignacion', $idAsignacion)
                ->where('periodo_key', $key)
                ->exists();

            if ($exists) {
                // UPDATE sin tocar fecha_cumplimiento
                DB::table('obligaciones_cumplimientos')
                    ->where('origen', $origen)
                    ->where('id_asignacion', $idAsignacion)
                    ->where('periodo_key', $key)
                    ->update([
                        'periodo_tipo'   => 'UNI',
                        'periodo_inicio' => $pIni->toDateString(),
                        'periodo_fin'    => $pFin->toDateString(),
                        'estado_calc'    => DB::raw("CASE WHEN fecha_cumplimiento IS NOT NULL THEN 'cumplida' ELSE 'al_dia' END"),
                        'updated_at'     => now(),
                    ]);
            } else {
                // INSERT con fecha_cumplimiento = NULL
                DB::table('obligaciones_cumplimientos')->insert([
                    'origen'            => $origen,
                    'id_asignacion'     => $idAsignacion,
                    'periodo_key'       => $key,
                    'periodo_tipo'      => 'UNI',
                    'periodo_inicio'    => $pIni->toDateString(),
                    'periodo_fin'       => $pFin->toDateString(),
                    'fecha_cumplimiento' => null,
                    'estado_calc'       => 'al_dia',
                    'fuente'            => 'manual',
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            }

            // Borra “excedentes” sin cumplimiento
            DB::table('obligaciones_cumplimientos')
                ->where('origen', $origen)
                ->where('id_asignacion', $idAsignacion)
                ->where('periodo_key', '<>', $key)
                ->whereNull('fecha_cumplimiento')
                ->delete();

            return 1;
        }

        // ========= CONSECUTIVAS =========
        $expected = $this->expectedPeriodsSinceStart($tipo, $row->fecha_inicio, $today); // [[key,tipo,ini,fin],...]

        // Cargar existentes
        $exist = DB::table('obligaciones_cumplimientos')
            ->where('origen', $origen)
            ->where('id_asignacion', $idAsignacion)
            ->get()
            ->keyBy('periodo_key');

        $inserted = 0;

        foreach ($expected as [$key, $tipoCode, $ini, $fin]) {
            $estadoBase = $today->gt($fin) ? 'vencida' : 'al_dia';

            if (isset($exist[$key])) {
                // UPDATE (no tocamos fecha_cumplimiento)
                DB::table('obligaciones_cumplimientos')
                    ->where('origen', $origen)
                    ->where('id_asignacion', $idAsignacion)
                    ->where('periodo_key', $key)
                    ->update([
                        'periodo_tipo'   => $tipoCode,
                        'periodo_inicio' => $ini->toDateString(),
                        'periodo_fin'    => $fin->toDateString(),
                        'estado_calc'    => DB::raw("CASE WHEN fecha_cumplimiento IS NOT NULL THEN 'cumplida' ELSE '{$estadoBase}' END"),
                        'updated_at'     => now(),
                    ]);
            } else {
                // INSERT nuevo (fecha_cumplimiento = NULL)
                DB::table('obligaciones_cumplimientos')->insert([
                    'origen'            => $origen,
                    'id_asignacion'     => $idAsignacion,
                    'periodo_key'       => $key,
                    'periodo_tipo'      => $tipoCode,
                    'periodo_inicio'    => $ini->toDateString(),
                    'periodo_fin'       => $fin->toDateString(),
                    'fecha_cumplimiento' => null,
                    'estado_calc'       => $estadoBase,
                    'fuente'            => 'manual',
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
                $inserted++;
            }
        }

        // Eliminar periodos que sobran (sin cumplimiento)
        $expectedKeys = array_map(fn($x) => $x[0], $expected);
        DB::table('obligaciones_cumplimientos')
            ->where('origen', $origen)
            ->where('id_asignacion', $idAsignacion)
            ->whereNotIn('periodo_key', $expectedKeys)
            ->whereNull('fecha_cumplimiento')
            ->delete();

        return $inserted;
    }


    public function seedAOCyOCDesdeAsignacionCamara(int $coId): int
    {
        $co = DB::table('camaras_obligaciones as a')
            ->join('obligaciones as o', 'o.id', '=', 'a.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->leftJoin('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->selectRaw("
            a.id,
            a.id_camara,
            a.id_establecimiento,
            a.id_entidad,
            a.id_obligacion,
            a.fecha_inicio,
            a.fecha_presentacion,
            tp.descripcion  as tiempo_desc,
            tpr.descripcion as tipo_desc
        ")
            ->where('a.id', $coId)
            ->where('a.estado', 1)
            ->first();

        if (!$co) return 0;

        $today  = Carbon::today();
        $tiempo = mb_strtolower($co->tiempo_desc ?? '');

        // ------- ÚNICA VEZ -------
        if ($tiempo === 'unica vez' || $tiempo === 'única vez') {
            $pIni = $co->fecha_presentacion
                ? Carbon::parse($co->fecha_presentacion)
                : ($co->fecha_inicio ? Carbon::parse($co->fecha_inicio) : $today->copy());
            $pFin = $pIni->copy();
            $key  = 'U:UNICA';
            $tipo = 'UNI';

            // AOC: upsert condicional (NO pisar si ya hay archivo)
            $keyAttrs = [
                'id_camara'          => $co->id_camara,
                'id_establecimiento' => $co->id_establecimiento,
                'id_entidad'         => $co->id_entidad,
                'id_obligacion'      => $co->id_obligacion,
                'periodo_key'        => $key,
            ];

            $exists = DB::table('archivos_obligaciones_camaras')->where($keyAttrs)->first();
            if (!$exists) {
                DB::table('archivos_obligaciones_camaras')->insert($keyAttrs + [
                    'periodo_tipo'       => $tipo,
                    'periodo_inicio'     => $pIni->toDateString(),
                    'periodo_fin'        => $pFin->toDateString(),
                    'ruta_archivo'       => '',
                    'fecha_cumplimiento' => null,
                    'subido_por'         => null,
                    'validado'           => 0,
                    'estado'             => 0,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);
            } else {
                // Solo metadatos; NO tocar archivo si ya existe
                DB::table('archivos_obligaciones_camaras')
                    ->where($keyAttrs)
                    ->update([
                        'periodo_tipo'   => $tipo,
                        'periodo_inicio' => $pIni->toDateString(),
                        'periodo_fin'    => $pFin->toDateString(),
                        'updated_at'     => now(),
                    ]);
            }

            // OC espejo
            DB::table('obligaciones_cumplimientos')->updateOrInsert(
                ['origen' => 'camara', 'id_asignacion' => $co->id, 'periodo_key' => $key],
                [
                    'periodo_tipo'       => $tipo,
                    'periodo_inicio'     => $pIni->toDateString(),
                    'periodo_fin'        => $pFin->toDateString(),
                    'evidencia_path'     => null,
                    'fuente'             => null,
                    'fecha_cumplimiento' => null,
                    'estado_calc'        => $today->gt($pFin) ? 'vencida' : 'al_dia',
                    'updated_at'         => now(),
                    'created_at'         => DB::raw('COALESCE(created_at,NOW())'),
                ]
            );

            return 1;
        }

        // ------- CONSECUTIVAS -------
        $expected = $this->expectedPeriodsSinceStart((string)$co->tipo_desc, $co->fecha_inicio, $today);
        $n = 0;

        foreach ($expected as [$key, $tipoCode, $ini, $fin]) {
            $keyAttrs = [
                'id_camara'          => $co->id_camara,
                'id_establecimiento' => $co->id_establecimiento,
                'id_entidad'         => $co->id_entidad,
                'id_obligacion'      => $co->id_obligacion,
                'periodo_key'        => $key,
            ];

            $exists = DB::table('archivos_obligaciones_camaras')->where($keyAttrs)->first();

            if (!$exists) {
                // Insert placeholder
                DB::table('archivos_obligaciones_camaras')->insert($keyAttrs + [
                    'periodo_tipo'       => $tipoCode,
                    'periodo_inicio'     => $ini->toDateString(),
                    'periodo_fin'        => $fin->toDateString(),
                    'ruta_archivo'       => '',
                    'fecha_cumplimiento' => null,
                    'subido_por'         => null,
                    'validado'           => 0,
                    'estado'             => 0,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);
            } else {
                // Update metadatos; no tocar archivo si ya hay
                DB::table('archivos_obligaciones_camaras')
                    ->where($keyAttrs)
                    ->update([
                        'periodo_tipo'   => $tipoCode,
                        'periodo_inicio' => $ini->toDateString(),
                        'periodo_fin'    => $fin->toDateString(),
                        'updated_at'     => now(),
                    ]);
            }

            // OC espejo
            DB::table('obligaciones_cumplimientos')->updateOrInsert(
                ['origen' => 'camara', 'id_asignacion' => $co->id, 'periodo_key' => $key],
                [
                    'periodo_tipo'       => $tipoCode,
                    'periodo_inicio'     => $ini->toDateString(),
                    'periodo_fin'        => $fin->toDateString(),
                    'evidencia_path'     => null,
                    'fuente'             => null,
                    'fecha_cumplimiento' => null,
                    'estado_calc'        => now()->gt($fin) ? 'vencida' : 'al_dia',
                    'updated_at'         => now(),
                    'created_at'         => DB::raw('COALESCE(created_at,NOW())'),
                ]
            );

            $n++;
        }

        return $n;
    }



    public function syncAOCyOCPorCambioFechaInicioCamara(int $coId): int
    {
        // 1) Primero OC
        $insertedOC = $this->syncPorCambioFechaInicio('camara', $coId);

        // 2) Trae la asignación para recalcular AOC
        $co = DB::table('camaras_obligaciones as a')
            ->join('obligaciones as o', 'o.id', '=', 'a.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->leftJoin('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->selectRaw("
            a.id,
            a.id_camara,
            a.id_establecimiento,
            a.id_entidad,
            a.id_obligacion,
            a.fecha_inicio,
            a.fecha_presentacion,
            tp.descripcion  as tiempo_desc,
            tpr.descripcion as tipo_desc
        ")
            ->where('a.id', $coId)->first();

        if (!$co) return $insertedOC;

        $tiempo = mb_strtolower($co->tiempo_desc ?? '');
        $today  = Carbon::today();

        // ---- ÚNICA VEZ ----
        if ($tiempo === 'unica vez' || $tiempo === 'única vez') {
            $pIni = $co->fecha_presentacion
                ? Carbon::parse($co->fecha_presentacion)
                : ($co->fecha_inicio ? Carbon::parse($co->fecha_inicio) : $today->copy());
            $pFin = $pIni->copy();
            $key  = 'U:UNICA';

            $keyAttrs = [
                'id_camara'          => $co->id_camara,
                'id_establecimiento' => $co->id_establecimiento,
                'id_entidad'         => $co->id_entidad,
                'id_obligacion'      => $co->id_obligacion,
                'periodo_key'        => $key,
            ];

            $exists = DB::table('archivos_obligaciones_camaras')->where($keyAttrs)->first();
            if (!$exists) {
                DB::table('archivos_obligaciones_camaras')->insert($keyAttrs + [
                    'periodo_tipo'   => 'UNI',
                    'periodo_inicio' => $pIni->toDateString(),
                    'periodo_fin'    => $pFin->toDateString(),
                    'ruta_archivo'   => '',
                    'fecha_cumplimiento' => null,
                    'subido_por'     => null,
                    'validado'       => 0,
                    'estado'         => 0,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
            } else {
                DB::table('archivos_obligaciones_camaras')
                    ->where($keyAttrs)
                    ->update([
                        'periodo_tipo'   => 'UNI',
                        'periodo_inicio' => $pIni->toDateString(),
                        'periodo_fin'    => $pFin->toDateString(),
                        'updated_at'     => now(),
                    ]);
            }

            // limpia fuera de rango, solo si no tienen archivo
            DB::table('archivos_obligaciones_camaras')
                ->where('id_camara', $co->id_camara)
                ->where('id_establecimiento', $co->id_establecimiento)
                ->where('id_obligacion', $co->id_obligacion)
                ->where('periodo_key', '<>', $key)
                ->where(function ($w) {
                    $w->whereNull('ruta_archivo')->orWhere('ruta_archivo', '');
                })
                ->delete();

            return $insertedOC;
        }

        // ---- CONSECUTIVAS ----
        $expected = $this->expectedPeriodsSinceStart((string)$co->tipo_desc, $co->fecha_inicio, $today);
        $expectedKeys = array_map(fn($x) => $x[0], $expected);

        foreach ($expected as [$key, $tipoCode, $ini, $fin]) {
            $keyAttrs = [
                'id_camara'          => $co->id_camara,
                'id_establecimiento' => $co->id_establecimiento,
                'id_entidad'         => $co->id_entidad,
                'id_obligacion'      => $co->id_obligacion,
                'periodo_key'        => $key,
            ];

            $exists = DB::table('archivos_obligaciones_camaras')->where($keyAttrs)->first();

            if (!$exists) {
                DB::table('archivos_obligaciones_camaras')->insert($keyAttrs + [
                    'periodo_tipo'   => $tipoCode,
                    'periodo_inicio' => $ini->toDateString(),
                    'periodo_fin'    => $fin->toDateString(),
                    'ruta_archivo'   => '',
                    'fecha_cumplimiento' => null,
                    'subido_por'     => null,
                    'validado'       => 0,
                    'estado'         => 0,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
            } else {
                DB::table('archivos_obligaciones_camaras')
                    ->where($keyAttrs)
                    ->update([
                        'periodo_tipo'   => $tipoCode,
                        'periodo_inicio' => $ini->toDateString(),
                        'periodo_fin'    => $fin->toDateString(),
                        'updated_at'     => now(),
                    ]);
            }
        }

        // eliminar AOC fuera de rango (solo si no tienen archivo)
        DB::table('archivos_obligaciones_camaras')
            ->where('id_camara', $co->id_camara)
            ->where('id_establecimiento', $co->id_establecimiento)
            ->where('id_obligacion', $co->id_obligacion)
            ->whereNotIn('periodo_key', $expectedKeys)
            ->where(function ($w) {
                $w->whereNull('ruta_archivo')->orWhere('ruta_archivo', '');
            })
            ->delete();

        return $insertedOC;
    }


    // ===========================================
    // FLUJO PARA SOCIOS
    // ===========================================

    public function seedAOSyOCDesdeAsignacionSocio(int $soId): int
    {
        $so = DB::table('socios_obligaciones as a')
            ->join('obligaciones as o', 'o.id', '=', 'a.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->leftJoin('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->selectRaw("
            a.id,
            a.id_socio,
            a.id_establecimiento,
            a.id_entidad,
            a.id_obligacion,
            a.fecha_inicio,
            a.fecha_presentacion,
            tp.descripcion  as tiempo_desc,
            tpr.descripcion as tipo_desc
        ")
            ->where('a.id', $soId)
            ->where('a.estado', 1)
            ->first();

        if (!$so) return 0;

        $today  = Carbon::today();
        $tiempo = mb_strtolower($so->tiempo_desc ?? '');

        // ------- ÚNICA VEZ -------
        if ($tiempo === 'unica vez' || $tiempo === 'única vez') {
            $pIni = $so->fecha_presentacion
                ? Carbon::parse($so->fecha_presentacion)
                : ($so->fecha_inicio ? Carbon::parse($so->fecha_inicio) : $today->copy());
            $pFin = $pIni->copy();
            $key  = 'U:UNICA';
            $tipo = 'UNI';

            // AOC: upsert condicional (NO pisar si ya hay archivo)
            $keyAttrs = [
                'id_socio'           => $so->id_socio,
                'id_establecimiento' => $so->id_establecimiento,
                'id_entidad'         => $so->id_entidad,
                'id_obligacion'      => $so->id_obligacion,
                'periodo_key'        => $key,
            ];

            $exists = DB::table('archivos_obligaciones_socios')->where($keyAttrs)->first();
            if (!$exists) {
                DB::table('archivos_obligaciones_socios')->insert($keyAttrs + [
                    'periodo_tipo'       => $tipo,
                    'periodo_inicio'     => $pIni->toDateString(),
                    'periodo_fin'        => $pFin->toDateString(),
                    'ruta_archivo'       => '',
                    'fecha_cumplimiento' => null,
                    'subido_por'         => null,
                    'validado'           => 0,
                    'estado'             => 0,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);
            } else {
                // Solo metadatos; NO tocar archivo si ya existe
                DB::table('archivos_obligaciones_socios')
                    ->where($keyAttrs)
                    ->update([
                        'periodo_tipo'   => $tipo,
                        'periodo_inicio' => $pIni->toDateString(),
                        'periodo_fin'    => $pFin->toDateString(),
                        'updated_at'     => now(),
                    ]);
            }

            // OC espejo
            DB::table('obligaciones_cumplimientos')->updateOrInsert(
                ['origen' => 'socio', 'id_asignacion' => $so->id, 'periodo_key' => $key],
                [
                    'periodo_tipo'       => $tipo,
                    'periodo_inicio'     => $pIni->toDateString(),
                    'periodo_fin'        => $pFin->toDateString(),
                    'evidencia_path'     => null,
                    'fuente'             => null,
                    'fecha_cumplimiento' => null,
                    'estado_calc'        => $today->gt($pFin) ? 'vencida' : 'al_dia',
                    'updated_at'         => now(),
                    'created_at'         => DB::raw('COALESCE(created_at,NOW())'),
                ]
            );

            return 1;
        }

        // ------- CONSECUTIVAS -------
        $expected = $this->expectedPeriodsSinceStart((string)$so->tipo_desc, $so->fecha_inicio, $today);
        $n = 0;

        foreach ($expected as [$key, $tipoCode, $ini, $fin]) {
            $keyAttrs = [
                'id_socio'           => $so->id_socio,
                'id_establecimiento' => $so->id_establecimiento,
                'id_entidad'         => $so->id_entidad,
                'id_obligacion'      => $so->id_obligacion,
                'periodo_key'        => $key,
            ];

            $exists = DB::table('archivos_obligaciones_socios')->where($keyAttrs)->first();

            if (!$exists) {
                // Insert placeholder
                DB::table('archivos_obligaciones_socios')->insert($keyAttrs + [
                    'periodo_tipo'       => $tipoCode,
                    'periodo_inicio'     => $ini->toDateString(),
                    'periodo_fin'        => $fin->toDateString(),
                    'ruta_archivo'       => '',
                    'fecha_cumplimiento' => null,
                    'subido_por'         => null,
                    'validado'           => 0,
                    'estado'             => 0,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);
            } else {
                // Update metadatos; no tocar archivo si ya hay
                DB::table('archivos_obligaciones_socios')
                    ->where($keyAttrs)
                    ->update([
                        'periodo_tipo'   => $tipoCode,
                        'periodo_inicio' => $ini->toDateString(),
                        'periodo_fin'    => $fin->toDateString(),
                        'updated_at'     => now(),
                    ]);
            }

            // OC espejo
            DB::table('obligaciones_cumplimientos')->updateOrInsert(
                ['origen' => 'socio', 'id_asignacion' => $so->id, 'periodo_key' => $key],
                [
                    'periodo_tipo'       => $tipoCode,
                    'periodo_inicio'     => $ini->toDateString(),
                    'periodo_fin'        => $fin->toDateString(),
                    'evidencia_path'     => null,
                    'fuente'             => null,
                    'fecha_cumplimiento' => null,
                    'estado_calc'        => now()->gt($fin) ? 'vencida' : 'al_dia',
                    'updated_at'         => now(),
                    'created_at'         => DB::raw('COALESCE(created_at,NOW())'),
                ]
            );

            $n++;
        }

        return $n;
    }

    public function syncAOSyOCPorCambioFechaInicioSocio(int $soId): int
    {
        // 1) Primero OC (recalcula por cambio de fechas)
        $insertedOC = $this->syncPorCambioFechaInicio('socio', $soId);

        // 2) Trae la asignación para recalcular AOS
        $so = DB::table('socios_obligaciones as a')
            ->join('obligaciones as o', 'o.id', '=', 'a.id_obligacion')
            ->join('tiempo_presentacion as tp', 'tp.id', '=', 'o.id_tiempo_presentacion')
            ->leftJoin('tipo_presentacion as tpr', 'tpr.id', '=', 'o.id_tipo_presentacion')
            ->selectRaw("
            a.id,
            a.id_socio,
            a.id_establecimiento,
            a.id_entidad,
            a.id_obligacion,
            a.fecha_inicio,
            a.fecha_presentacion,
            tp.descripcion  as tiempo_desc,
            tpr.descripcion as tipo_desc
        ")
            ->where('a.id', $soId)->first();

        if (!$so) return $insertedOC;

        $tiempo = mb_strtolower($so->tiempo_desc ?? '');
        $today  = Carbon::today();

        // ---- ÚNICA VEZ ----
        if ($tiempo === 'unica vez' || $tiempo === 'única vez') {
            $pIni = $so->fecha_presentacion
                ? Carbon::parse($so->fecha_presentacion)
                : ($so->fecha_inicio ? Carbon::parse($so->fecha_inicio) : $today->copy());
            $pFin = $pIni->copy();
            $key  = 'U:UNICA';

            // ✅ NUEVO: asegurar que OC refleje la nueva fecha del período U:UNICA
            DB::table('obligaciones_cumplimientos')->updateOrInsert(
                [
                    'origen'        => 'socio',
                    'id_asignacion' => $so->id,
                    'periodo_key'   => $key,
                ],
                [
                    'periodo_tipo'   => 'UNI',
                    'periodo_inicio' => $pIni->toDateString(),
                    'periodo_fin'    => $pFin->toDateString(),
                    // Si manejas estado_calc u otros campos derivados, actualízalos aquí también.
                    'updated_at'     => now(),
                    'created_at'     => now(), // solo aplica si inserta
                ]
            );

            $keyAttrs = [
                'id_socio'           => $so->id_socio,
                'id_establecimiento' => $so->id_establecimiento,
                'id_entidad'         => $so->id_entidad,
                'id_obligacion'      => $so->id_obligacion,
                'periodo_key'        => $key,
            ];

            $exists = DB::table('archivos_obligaciones_socios')->where($keyAttrs)->first();
            if (!$exists) {
                DB::table('archivos_obligaciones_socios')->insert($keyAttrs + [
                    'periodo_tipo'       => 'UNI',
                    'periodo_inicio'     => $pIni->toDateString(),
                    'periodo_fin'        => $pFin->toDateString(),
                    'ruta_archivo'       => '',
                    'fecha_cumplimiento' => null,
                    'subido_por'         => null,
                    'validado'           => 0,
                    'estado'             => 0,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);
            } else {
                DB::table('archivos_obligaciones_socios')
                    ->where($keyAttrs)
                    ->update([
                        'periodo_tipo'   => 'UNI',
                        'periodo_inicio' => $pIni->toDateString(),
                        'periodo_fin'    => $pFin->toDateString(),
                        'updated_at'     => now(),
                    ]);
            }

            // limpiar fuera de rango, solo si no tienen archivo (filtrando por ENTIDAD también)
            DB::table('archivos_obligaciones_socios')
                ->where('id_socio', $so->id_socio)
                ->where('id_establecimiento', $so->id_establecimiento)
                ->where('id_entidad', $so->id_entidad)
                ->where('id_obligacion', $so->id_obligacion)
                ->where('periodo_key', '<>', $key)
                ->where(function ($w) {
                    $w->whereNull('ruta_archivo')->orWhere('ruta_archivo', '');
                })
                ->delete();

            return $insertedOC;
        }

        // ---- CONSECUTIVAS ----
        $expected = $this->expectedPeriodsSinceStart((string)$so->tipo_desc, $so->fecha_inicio, $today);
        $expectedKeys = array_map(fn($x) => $x[0], $expected);

        foreach ($expected as [$key, $tipoCode, $ini, $fin]) {
            $keyAttrs = [
                'id_socio'           => $so->id_socio,
                'id_establecimiento' => $so->id_establecimiento,
                'id_entidad'         => $so->id_entidad,
                'id_obligacion'      => $so->id_obligacion,
                'periodo_key'        => $key,
            ];

            $exists = DB::table('archivos_obligaciones_socios')->where($keyAttrs)->first();

            if (!$exists) {
                DB::table('archivos_obligaciones_socios')->insert($keyAttrs + [
                    'periodo_tipo'       => $tipoCode,
                    'periodo_inicio'     => $ini->toDateString(),
                    'periodo_fin'        => $fin->toDateString(),
                    'ruta_archivo'       => '',
                    'fecha_cumplimiento' => null,
                    'subido_por'         => null,
                    'validado'           => 0,
                    'estado'             => 0,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);
            } else {
                DB::table('archivos_obligaciones_socios')
                    ->where($keyAttrs)
                    ->update([
                        'periodo_tipo'   => $tipoCode,
                        'periodo_inicio' => $ini->toDateString(),
                        'periodo_fin'    => $fin->toDateString(),
                        'updated_at'     => now(),
                    ]);
            }
        }

        // eliminar AOS fuera de rango (solo si no tienen archivo) — incluir ENTIDAD
        DB::table('archivos_obligaciones_socios')
            ->where('id_socio', $so->id_socio)
            ->where('id_establecimiento', $so->id_establecimiento)
            ->where('id_entidad', $so->id_entidad)
            ->where('id_obligacion', $so->id_obligacion)
            ->whereNotIn('periodo_key', $expectedKeys)
            ->where(function ($w) {
                $w->whereNull('ruta_archivo')->orWhere('ruta_archivo', '');
            })
            ->delete();

        return $insertedOC;
    }



    public function alimentarDesdeArchivoSocioPorPeriodoKey(
        int $idSocio,
        int $idEstablecimiento,
        int $idEntidad,
        int $idObligacion,
        string $periodoKey,
        ?string $rutaArchivo = null,
        ?Carbon $uploadedAt = null
    ): bool {
        // Asignación activa
        $meta = $this->getMetaSocio($idSocio, $idEstablecimiento, $idEntidad, $idObligacion);
        if (!$meta) return false;

        $asignId   = (int)$meta['asign_id'];
        $uploadedAt = $uploadedAt ?: Carbon::now();

        // Intentar tomar tipo/ini/fin desde OC (ya sembrado por seed/sync)
        $oc = DB::table('obligaciones_cumplimientos')
            ->where('origen', 'socio')
            ->where('id_asignacion', $asignId)
            ->where('periodo_key', $periodoKey)
            ->select('periodo_tipo', 'periodo_inicio', 'periodo_fin')
            ->first();

        if ($oc) {
            $tipo = (string)$oc->periodo_tipo;
            $pIni = Carbon::parse($oc->periodo_inicio);
            $pFin = Carbon::parse($oc->periodo_fin);
        } else {
            // Fallback si alguien no sincronizó antes
            [$tipo, $pIni, $pFin] = $this->parsePeriodoKey($periodoKey) ?? [null, null, null];
            if (!$tipo || !$pIni || !$pFin) return false;
        }

        $this->registrarCumplimiento(
            'socio',
            $asignId,
            $periodoKey,
            $tipo,
            $pIni,
            $pFin,
            $uploadedAt,
            $rutaArchivo,
            'archivo_socio'
        );

        return true;
    }

    public function anularArchivoSocioPorPeriodoKey(
        int $idSocio,
        int $idEstablecimiento,
        int $idEntidad,
        int $idObligacion,
        string $periodoKey
    ): bool {
        $meta = $this->getMetaSocio($idSocio, $idEstablecimiento, $idEntidad, $idObligacion);
        if (!$meta) return false;

        $asignId = (int)$meta['asign_id'];

        $row = DB::table('obligaciones_cumplimientos')
            ->where('origen', 'socio')
            ->where('id_asignacion', $asignId)
            ->where('periodo_key', $periodoKey)
            ->select('periodo_fin')
            ->first();

        if (!$row) return false;

        $fin = Carbon::parse($row->periodo_fin);

        DB::table('obligaciones_cumplimientos')
            ->where('origen', 'socio')
            ->where('id_asignacion', $asignId)
            ->where('periodo_key', $periodoKey)
            ->update([
                'evidencia_path'     => null,
                'fecha_cumplimiento' => null,
                'fuente'             => null,
                'estado_calc'        => Carbon::today()->gt($fin) ? 'vencida' : 'al_dia',
                'updated_at'         => now(),
            ]);

        return true;
    }
}
