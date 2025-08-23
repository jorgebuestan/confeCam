<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Camara;
use App\Models\DocumentoCamara;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use App\Models\TipoDocumento;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DocumentoCamaraController extends Controller
{

    public function index(Camara $camara)
    {
        $tiposDocumento = TipoDocumento::orderBy('descripcion')->get();

        return view('administrador.camaras.maestro_camaras.documentos_index', [
            'camara' => $camara,
            'tiposDocumento' => $tiposDocumento,
        ]);
    }

    // Endpoint JSON que la vista usa para cargar la grilla por obligación
    /*public function listarPorTipo(Request $request, Camara $camara)
    {
        $tipoId = (int) $request->input('tipo_id');
        if (!$tipoId) {
            return response()->json(['items' => []]);
        }

        // Tipos de documentos que permiten SOLO UN archivo
        $TIPOS_SINGLE = [1, 2, 5, 6]; // Cedula, Escritura, Nombramiento, RUC
        $permiteMultiple = !in_array($tipoId, $TIPOS_SINGLE, true);

        $docs = DocumentoCamara::where('id_camara', $camara->id)
            ->where('id_tipo_documento', $tipoId)
            ->where('estado', 1)
            ->orderByDesc('created_at')
            ->get(['id', 'titulo', 'nombre', 'url', 'created_at']);

        $items = $docs->map(function ($d) {
            $ext = strtolower(pathinfo($d->url, PATHINFO_EXTENSION));
            return [
                'id'    => $d->id,
                'titulo' => $d->titulo,
                'nombre' => $d->nombre,
                'url'   => Storage::url($d->url), // para abrir directo
                'ext'   => $ext,
                'fecha' => optional($d->created_at)->format('Y-m-d H:i'),
                'full_url'  => asset('storage/' . $d->url),
            ];
        });

        return response()->json([
            'items' => $items,
            'permite_multiple' => $permiteMultiple,
        ]);
    }*/


    //
    public function documentos_camara($id)
    {
        $camara = Camara::findOrFail($id);
        $camaraId = $camara->id;

        $cedula = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '1')->where('estado', '1')->get();
        $escrituras = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '2')->where('estado', '1')->get();
        $estatutos = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '3')->where('estado', '1')->get();
        $fotos = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '4')->where('estado', '1')->get();
        $nombramiento = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '5')->where('estado', '1')->get();
        $ruc = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '6')->where('estado', '1')->get();
        $solicitud = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '7')->where('estado', '1')->get();
        $varios = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '8')->where('estado', '1')->get();

        return view(
            'administrador.camaras.maestro_camaras.index',
            compact('camaraId', 'cedula', 'escrituras', 'estatutos', 'fotos', 'nombramiento', 'ruc', 'solicitud', 'varios')
        );
    }


    // public function ver_doc_camara($id_file)
    // {
    //     $file = DocumentoCamara::where('id', $id_file)->where('estado', 1)->first();
    //     return response()->json([
    //         'response' => [
    //             'url' => $file->url,
    //             'name' => $file->nombre,
    //         ]
    //     ], 201);
    // }

    public function eliminar_archivo_camara($id)
    {
        //DocumentoCamara::where('id',$id)->delete();
        DocumentoCamara::where('id', $id)->update(['estado' => 0]);
        return response()->json([
            'response' => [
                'msg' => 'Archivo Eliminado correctamnete',
            ]
        ], 201);
    }

    public function get_escrituras_camara(Request $request)
    {
        $escrituras = DocumentoCamara::where('id_camara', $request->camara_id)->where('id_tipo_documento', '2')->where('estado', '1')->get();
        return response()->json($escrituras);
    }

    public function get_estatutos_camara(Request $request)
    {
        $estatutos = DocumentoCamara::where('id_camara', $request->camara_id)->where('id_tipo_documento', '3')->where('estado', '1')->get();
        return response()->json($estatutos);
    }

    public function get_nombramientos_camara(Request $request)
    {
        $nombramientos = DocumentoCamara::where('id_camara', $request->camara_id)->where('id_tipo_documento', '5')->where('estado', '1')->get();
        return response()->json($nombramientos);
    }

    public function get_ruc_camara(Request $request)
    {
        $ruc = DocumentoCamara::where('id_camara', $request->camara_id)->where('id_tipo_documento', '6')->where('estado', '1')->get();
        return response()->json($ruc);
    }

    public function get_varios_camara(Request $request)
    {
        $varios = DocumentoCamara::where('id_camara', $request->camara_id)->where('id_tipo_documento', '8')->where('estado', '1')->get();
        return response()->json($varios);
    }


    public function registrar_documento_camara(Request $request)
    {
        // 1) Validación robusta
        $request->validate([
            'id_camara'      => 'required|integer|exists:camaras,id',
            'tipoDoc'        => 'required|integer|exists:tipo_documento,id',
            'nombreArchivo'  => 'required|string|min:2|max:255',
            'file'           => 'required|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv,ppt,pptx',
            'replace'        => 'nullable|in:0,1',
            'replace_id'     => 'nullable|integer'
        ]);

        $camara = Camara::findOrFail($request->id_camara);
        $ruc    = $camara->ruc;
        $file   = $request->file('file');

        // 2) Armar nombre y ruta
        $titulo   = trim($request->input('nombreArchivo'));
        $slug     = Str::slug(Str::limit($titulo, 80, '')) ?: 'documento'; // evita nombres larguísimos
        $ext      = strtolower($file->getClientOriginalExtension());
        $ts       = now()->format('YmdHis');
        $dir      = "documentos/camaras/{$ruc}";
        $filename = "{$slug}_{$ts}.{$ext}";
        $path     = "{$dir}/{$filename}";

        // 3) Guardar archivo en disco 'public'
        $stored = $file->storeAs($dir, $filename, 'public');

        if (!$stored || !Storage::disk('public')->exists($path)) {
            Log::error('Fallo al guardar archivo de cámara', ['path' => $path]);
            throw ValidationException::withMessages([
                'file' => 'No se pudo guardar el archivo en el almacenamiento.'
            ]);
        }

        // Info extra para auditoría
        $mime = $file->getMimeType();
        $size = Storage::disk('public')->size($path);

        //$isReplace = $request->boolean('replace');

        /*if ($isReplace) {
            // 4) Reemplazo: subido ya el nuevo archivo, ahora actualizamos DB y BORRAMOS el anterior al final
            $docAnterior = DocumentoCamara::where('id', $request->input('replace_id'))
                ->where('id_camara', $camara->id)
                ->first();

            $oldPath = $docAnterior?->url;

            DB::transaction(function () use ($docAnterior, $camara, $request, $path, $file, $titulo) {
                if ($docAnterior) {
                    $docAnterior->url    = $path;
                    $docAnterior->nombre = $file->getClientOriginalName();
                    $docAnterior->titulo = $titulo;
                    $docAnterior->estado = 1;
                    $docAnterior->save();
                } else {
                    DocumentoCamara::create([
                        'id_camara'         => $camara->id,
                        'id_tipo_documento' => (int)$request->input('tipoDoc'),
                        'url'               => $path,
                        'nombre'            => $file->getClientOriginalName(),
                        'titulo'            => $titulo,
                        'estado'            => 1,
                    ]);
                }
            });

            // borrar el anterior FUERA de la transacción (ya que es filesystem)
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            return response()->json([
                'success' => true,
                'message' => 'Documento reemplazado correctamente.',
                'doc' => [
                    'id'     => $docAnterior?->id,
                    'url'    => Storage::url($path), // /storage/...
                    'nombre' => $file->getClientOriginalName(),
                    'titulo' => $titulo,
                    'mime'   => $mime,
                    'size'   => $size,
                    'path'   => $path, // interno en el disco 'public' para auditoría
                ],
            ], 200);
        }*/

        // 5) Alta nueva
        $doc = DB::transaction(function () use ($camara, $request, $path, $file, $titulo) {
            return DocumentoCamara::create([
                'id_camara'         => $camara->id,
                'id_tipo_documento' => (int)$request->input('tipoDoc'),
                'url'               => $path,
                'nombre'            => $file->getClientOriginalName(),
                'titulo'            => $titulo,
                'estado'            => 1,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Documento guardado correctamente.',
            'doc'     => [
                'id'     => $doc->id,
                'tipo_id'    => (int) $doc->id_tipo_documento,
                'url'    => $doc->url,
                'public_url' => Storage::url($doc->url),
                'nombre' => $doc->nombre,
                'titulo' => $doc->titulo,
                'mime'   => $mime,
                'size'   => $size,
                'path'   => $path,
            ],
        ], 201);
    }


    /*public function ver_doc_camara($id)
    {
        $doc  = DocumentoCamara::findOrFail($id);
        $path = ltrim($doc->url, '/'); // ej: "documentos/camaras/0922.../archivo.pdf"

        // 1) Intenta servir desde el disk('public') -> storage/app/public
        if (Storage::disk('public')->exists($path)) {
            // inline (ver en el navegador si el mime lo permite)
            $fullPath = storage_path('app/public/' . $path);
            return response()->file($fullPath, [
                'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            ]);
            // Si prefieres descarga forzada:
            // return response()->download($fullPath, basename($path));
        }

        // 2) Fallback para archivos “viejos” en public/storage (por si no están en app/public)
        $publicPath = public_path('storage/' . $path);
        if (file_exists($publicPath)) {
            return response()->file($publicPath, [
                'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            ]);
            // Para descarga:
            // return response()->download($publicPath, basename($path));
        }

        abort(404, 'Archivo no encontrado.');
    }*/


    // Método que lista documentos por tipo:
    public function docsPorTipo(Request $request, Camara $camara)
    {
        $tipoId = (int) $request->query('tipo_id');

        $items = DocumentoCamara::where('id_camara', $camara->id)
            ->when($tipoId, fn($q) => $q->where('id_tipo_documento', $tipoId))
            ->orderByDesc('id')
            ->get()
            ->map(function ($d) {
                $ext = pathinfo($d->nombre ?? '', PATHINFO_EXTENSION)
                    ?: pathinfo($d->url ?? '', PATHINFO_EXTENSION);

                return [
                    'id'         => $d->id,
                    'tipo_id'    => (int) $d->id_tipo_documento,
                    'nombre'     => $d->nombre,
                    'titulo'     => $d->titulo,
                    'ext'        => strtolower($ext),
                    'url'        => $d->url,                          // ruta interna guardada en BD
                    'public_url' => Storage::url($d->url ?? ''),      // <-- /storage/...
                ];
            })->values(); // reindexa a [0,1,2,...]

        return response()->json(['items' => $items]);
    }


    public function eliminar_documento_camara($id)
    {
        try {
            $doc = DocumentoCamara::findOrFail($id);

            // El campo "url" debería guardar algo como:
            // "documentos/camaras/0992543515001/0992543515001_20250221175142.pdf"
            $relativePath = $doc->url;

            // Ruta absoluta al archivo en storage
            $fullPath = storage_path('app/public/' . $relativePath);

            // Eliminar archivo físico si existe
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }

            // Eliminar registro en BD
            $doc->delete();

            return response()->json([
                'success' => true,
                'message' => 'Documento eliminado correctamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el documento: ' . $e->getMessage()
            ], 500);
        }
    }
}
