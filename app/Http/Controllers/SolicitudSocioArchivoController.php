<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SolicitudSocio;
use App\Models\SolicitudSocioArchivos;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SolicitudSocioArchivoController extends Controller
{
    const MAX_FILES = 5;          // Máximo de archivos por solicitud
    const DISK      = 'public';   // Ajusta si usas otro

    /** GET /{solicitud}/archivos  -> lista archivos + flags de permisos */
    public function index(SolicitudSocio $solicitud)
    {
        $this->authorize('view', $solicitud);

        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
        $user   = auth()->user();
        $files  = $solicitud->archivos()->orderByDesc('id')->get();

        $data = $files->map(function ($f) {
            return [
                'id'        => $f->id,
                'nombre'    => $f->nombre_original,
                'size'      => (int) $f->size,
                'mime'      => $f->mime,
                'url'       => Storage::disk(self::DISK)->exists($f->ruta) ? Storage::url($f->ruta) : null,
                'created'   => optional($f->created_at)->format('d/m/Y H:i'),
            ];
        });

        return response()->json([
            'ok'            => true,
            'data'          => $data,
            'max'           => self::MAX_FILES,
            'current'       => $files->count(),
            'remaining'     => max(0, self::MAX_FILES - $files->count()),
            // Flags UI
            'can_subir'     => $user->can('Socios - Solicitudes - Agregar'),
            'can_eliminar'  => $user->can('Socios - Solicitudes - Eliminar'),
        ]);
    }

    /** POST /{solicitud}/archivos  -> subir 1..N archivos */
    public function store(Request $r, SolicitudSocio $solicitud)
    {
        // Usamos permiso de "Agregar" para subir
        $this->authorize('create', SolicitudSocio::class);

        $existentes = $solicitud->archivos()->count();
        if ($existentes >= self::MAX_FILES) {
            return response()->json(['ok' => false, 'msg' => 'Límite de archivos alcanzado.'], 422);
        }

        $r->validate([
            'archivos'   => 'required',
            'archivos.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,zip|max:10240', // 10MB c/u
        ], [
            'archivos.required' => 'Seleccione al menos un archivo.',
        ]);

        $files = $r->file('archivos', []);
        if (!is_array($files)) $files = [$files];

        $remaining = self::MAX_FILES - $existentes;
        if (count($files) > $remaining) {
            return response()->json(['ok' => false, 'msg' => "Solo puede subir $remaining archivo(s) más."], 422);
        }

        foreach ($files as $file) {
            $orig   = $file->getClientOriginalName();
            $safe   = Str::slug(pathinfo($orig, PATHINFO_FILENAME));
            $ext    = strtolower($file->getClientOriginalExtension());
            $fname  = now()->format('YmdHis') . '_' . Str::random(6) . '_' . $safe . '.' . $ext;

            // Carpeta por solicitud
            $slugId = preg_replace('/\D+/', '', (string) $solicitud->identificacion) ?: 'sol_' . $solicitud->id;
            $dir = "solicitudes/{$slugId}";
            $ruta = $file->storeAs($dir, $fname, self::DISK);

            SolicitudSocioArchivos::create([
                'solicitud_id'    => $solicitud->id,
                'ruta'            => $ruta,
                'nombre_original' => $orig,
                'size'            => $file->getSize(),
                'mime'            => $file->getMimeType(),
            ]);
        }

        return response()->json(['ok' => true, 'msg' => 'Archivo(s) subido(s).']);
    }

    /** DELETE /{solicitud}/archivos/{id}  -> eliminar archivo */
    public function destroy(SolicitudSocio $solicitud, $id)
    {
        // Usamos permiso de "Eliminar" para borrar archivos
        $this->authorize('delete', $solicitud);

        $file = $solicitud->archivos()->where('id', $id)->firstOrFail();

        if ($file->ruta && Storage::disk(self::DISK)->exists($file->ruta)) {
            Storage::disk(self::DISK)->delete($file->ruta);
        }
        $file->delete();

        return response()->json(['ok' => true, 'msg' => 'Archivo eliminado.']);
    }
}
