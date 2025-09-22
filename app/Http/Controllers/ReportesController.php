<?php

namespace App\Http\Controllers;

use DateTime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\Camara;
use App\Models\Socio;
use App\Models\CamaraSocio;
use App\Models\ReporteSociosCamara;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

use App\Exports\SociosCamara;
use Barryvdh\DomPDF\Facade\Pdf as PDF; // Asegúrate de usar Laravel-DomPDF

class ReportesController extends Controller
{

    /**
     * Vista principal del reporte.
     */
    public function reporte_socios_camara()
    {
        $this->authorize('view', ReporteSociosCamara::class);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Permite ver todas las cámaras si es superadmin (si tu app tiene hasRole)
        // o si tiene el permiso "ver todas las camaras".
        $canVerTodas = false;

        if (method_exists($user, 'hasRole') && $user->hasRole('Superadministrador')) {
            $canVerTodas = true;
        }
        // Ajusta el nombre exacto del permiso a como lo tienes definido en tu sistema:
        $canVerTodas = $canVerTodas || $user->can('Camaras - Modulo - Ver Todas');

        // Cámaras disponibles según permisos
        if ($canVerTodas) {
            $camarasSelect = Camara::orderBy('razon_social', 'asc')->pluck('razon_social', 'id');
        } else {
            // Si no ve todas: solo la cámara ligada a su usuario
            $camarasSelect = Camara::where('id', $user->camara_id)
                ->orderBy('id', 'asc')
                ->pluck('razon_social', 'id');

            if ($camarasSelect->isEmpty()) {
                return redirect()->route('dashboard')->with('error', 'No tiene permisos para acceder a esta sección');
            }
        }

        // Para combos secundarios si los usas aparte
        $camaras = $camarasSelect;

        // Booleans para habilitar botones en Blade
        $canExportExcel = $user->can('exportExcel', ReporteSociosCamara::class);
        $canExportPdf   = $user->can('exportPdf', ReporteSociosCamara::class);

        return view(
            'administrador.reportes.socios_camaras',
            compact('camaras', 'camarasSelect', 'canVerTodas', 'canExportExcel', 'canExportPdf')
        );
    }

    /**
     * Datatable server-side.
     */
    public function obtener_listado_socios_camaras(Request $request)
    {
        $this->authorize('view', ReporteSociosCamara::class);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        $canVerTodas = false;
        if (method_exists($user, 'hasRole') && $user->hasRole('Superadministrador')) {
            $canVerTodas = true;
        }
        $canVerTodas = $canVerTodas || $user->can('Camaras - Modulo - Ver Todas');

        // Determinar cámaras permitidas
        $allowedCamaraIds = [];
        if ($canVerTodas) {
            $allowedCamaraIds = Camara::pluck('id')->all();
        } else {
            $allowedCamaraIds = Camara::where('id', $user->camara_id)->pluck('id')->all();
            if (empty($allowedCamaraIds)) {
                // sin cámaras permitidas => dataset vacío
                return response()->json([
                    "draw" => intval($request->input('draw')),
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => []
                ]);
            }
        }

        $columns = [
            0 => 'camaras.razon_social',
            1 => 'camaras_socios.fecha_afiliacion',
            2 => 'socios.identificacion',
            3 => 'socios.razon_social',
            4 => 'tipo_personeria.descripcion',
        ];

        // Base query (sin búsqueda)
        $base = DB::table('socios')
            ->join('camaras_socios', 'camaras_socios.id_socio', '=', 'socios.id')
            ->join('camaras', 'camaras.id', '=', 'camaras_socios.id_camara')
            ->join('tipo_personeria', 'tipo_personeria.id', '=', 'socios.id_tipo_personeria')
            ->where('camaras_socios.estado', 1)
            ->whereIn('camaras_socios.id_camara', $allowedCamaraIds);

        // Filtro por cámara seleccionada (si llega)
        if ($request->filled('id_camara') && $request->input('id_camara') != -1) {
            $base->where('camaras_socios.id_camara', $request->input('id_camara'));
        }

        // Total sin búsqueda (pero respetando permisos/filtros de cámara)
        $recordsTotal = (clone $base)->count();

        // Búsqueda global
        if ($search = $request->input('search.value')) {
            $base->where(function ($q) use ($search) {
                $q->where('socios.razon_social', 'LIKE', "%{$search}%")
                    ->orWhere('socios.identificacion', 'LIKE', "%{$search}%")
                    ->orWhere('camaras.razon_social', 'LIKE', "%{$search}%");
            });
        }

        // Total con búsqueda aplicada
        $recordsFiltered = (clone $base)->count();

        // Orden
        $orderColumnIndex = (int) $request->input('order.0.column', 0);
        $orderDir = $request->input('order.0.dir', 'asc');
        $orderCol = $columns[$orderColumnIndex] ?? 'camaras.razon_social';

        $base->select(
            'camaras.razon_social as camara',
            DB::raw("DATE_FORMAT(camaras_socios.fecha_afiliacion, '%d/%m/%Y') as fecha_afiliacion"),
            'socios.identificacion',
            'socios.razon_social as socio',
            'tipo_personeria.descripcion as tipo_personeria'
        )
            ->orderBy($orderCol, $orderDir);

        // Paginación
        $start  = (int) ($request->input('start') ?? 0);
        $length = (int) ($request->input('length') ?? 10);

        $rows = $base->skip($start)->take($length)->get();

        $data = $rows->map(function ($r) {
            return [
                'camara'          => $r->camara,
                'fecha_afiliacion' => $r->fecha_afiliacion,
                'identificacion'  => $r->identificacion,
                'socio'           => $r->socio,
                'tipo_personeria' => $r->tipo_personeria,
            ];
        });

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $recordsTotal,
            "recordsFiltered" => $recordsFiltered,
            "data" => $data
        ]);
    }

    /**
     * Exportar Excel.
     */
    public function exportar_excel_socios_por_camara(Request $request)
    {
        $this->authorize('exportExcel', ReporteSociosCamara::class);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        $canVerTodas = false;
        if (method_exists($user, 'hasRole') && $user->hasRole('Superadministrador')) {
            $canVerTodas = true;
        }
        $canVerTodas = $canVerTodas || $user->can('Camaras - Modulo - Ver Todas');

        $allowedCamaraIds = $canVerTodas
            ? Camara::pluck('id')->all()
            : Camara::where('id', $user->camara_id)->pluck('id')->all();

        $camara = $request->input('camara');

        // Si el usuario no puede ver todas, validar que la cámara solicitada esté en su set
        if (!$canVerTodas && $camara && $camara != -1 && !in_array((int)$camara, $allowedCamaraIds, true)) {
            abort(403);
        }

        $query = DB::table('socios')
            ->join('camaras_socios', 'camaras_socios.id_socio', '=', 'socios.id')
            ->join('camaras', 'camaras.id', '=', 'camaras_socios.id_camara')
            ->join('tipo_personeria', 'tipo_personeria.id', '=', 'socios.id_tipo_personeria')
            ->select(
                'camaras.razon_social as camara',
                DB::raw("DATE_FORMAT(camaras_socios.fecha_afiliacion, '%d/%m/%Y') as fecha_afiliacion"),
                'socios.razon_social as socio',
                'socios.identificacion',
                'tipo_personeria.descripcion as tipo_personeria'
            )
            ->where('camaras.estado', 1)
            ->whereIn('camaras.id', $allowedCamaraIds);

        if ($camara && $camara != -1) {
            $query->where('camaras.id', $camara);
        }

        $datos = $query->get();

        // Asegúrate que la export (SociosCamara) recibe una colección
        return Excel::download(new \App\Exports\SociosCamara($datos), 'socios_por_camara.xlsx');
    }

    /**
     * Exportar PDF.
     */
    public function exportar_pdf_socios_por_camara(Request $request)
    {
        $this->authorize('exportPdf', ReporteSociosCamara::class);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        $canVerTodas = false;
        if (method_exists($user, 'hasRole') && $user->hasRole('Superadministrador')) {
            $canVerTodas = true;
        }
        $canVerTodas = $canVerTodas || $user->can('Camaras - Modulo - Ver Todas');

        $allowedCamaraIds = $canVerTodas
            ? Camara::pluck('id')->all()
            : Camara::where('id', $user->camara_id)->pluck('id')->all();

        $camara = $request->query('camara');

        if (!$canVerTodas && $camara && $camara != -1 && !in_array((int)$camara, $allowedCamaraIds, true)) {
            abort(403);
        }

        $query = DB::table('socios')
            ->join('camaras_socios', 'camaras_socios.id_socio', '=', 'socios.id')
            ->join('camaras', 'camaras.id', '=', 'camaras_socios.id_camara')
            ->join('tipo_personeria', 'tipo_personeria.id', '=', 'socios.id_tipo_personeria')
            ->select(
                'camaras.razon_social as camara',
                DB::raw("DATE_FORMAT(camaras_socios.fecha_afiliacion, '%d/%m/%Y') as fecha_afiliacion"),
                'socios.razon_social as socio',
                'socios.identificacion',
                'tipo_personeria.descripcion as tipo_personeria'
            )
            ->where('camaras.estado', 1)
            ->whereIn('camaras.id', $allowedCamaraIds);

        if ($camara && $camara != -1) {
            $query->where('camaras.id', $camara);
        }

        $socios = $query->get();

        // Cámara seleccionada (para el encabezado del PDF)
        if ($camara && $camara != -1) {
            $camaraSelected = Camara::find($camara);
        } else {
            $camaraSelected = (object) ['razon_social' => 'Todas'];
        }

        $pdf = PDF::loadView('pdf.socios_por_camara', [
            'socios' => $socios,
            'camara' => $camaraSelected
        ]);

        return $pdf->download('socios_por_camara.pdf');
    }
}
