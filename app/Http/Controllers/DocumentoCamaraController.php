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
use Illuminate\Auth\Access\AuthorizationException;

class DocumentoCamaraController extends Controller
{

    /*public function index(Camara $camara)
    {
        $tiposDocumento = TipoDocumento::orderBy('descripcion')->get();

        return view('administrador.camaras.maestro_camaras.documentos_index', [
            'camara' => $camara,
            'tiposDocumento' => $tiposDocumento,
        ]);
    }*/

    /*public function documentos_camara($id)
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
    }*/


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


    public function index(Camara $camara)
    {
        // ✅ Policy: acceso a archivos de esta cámara
        $this->authorize('viewAny', [DocumentoCamara::class, $camara]);

        $tiposDocumento = TipoDocumento::orderBy('descripcion')->get();

        return view('administrador.camaras.maestro_camaras.documentos_index', [
            'camara'         => $camara,
            'tiposDocumento' => $tiposDocumento,
        ]);
    }

    // Vista que "pinta" los documentos por tipo (tu flujo actual)
    public function documentos_camara($id)
    {
        $camara = Camara::findOrFail($id);

        // ✅ Policy: acceso a archivos de esta cámara
        $this->authorize('viewAny', [DocumentoCamara::class, $camara]);

        $camaraId = $camara->id;

        // 👇 Se mantiene tu lógica y nombres de variables
        $cedula       = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '1')->where('estado', '1')->get();
        $escrituras   = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '2')->where('estado', '1')->get();
        $estatutos    = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '3')->where('estado', '1')->get();
        $fotos        = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '4')->where('estado', '1')->get();
        $nombramiento = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '5')->where('estado', '1')->get();
        $ruc          = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '6')->where('estado', '1')->get();
        $solicitud    = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '7')->where('estado', '1')->get();
        $varios       = DocumentoCamara::where('id_camara', $camaraId)->where('id_tipo_documento', '8')->where('estado', '1')->get();

        return view(
            'administrador.camaras.maestro_camaras.index',
            compact('camaraId', 'cedula', 'escrituras', 'estatutos', 'fotos', 'nombramiento', 'ruc', 'solicitud', 'varios')
        );
    }

    // Endpoint que devuelve JSON de documentos por tipo (tu método actual)
    public function docsPorTipo(Request $request, Camara $camara)
    {
        // ✅ Policy: acceso a archivos de esta cámara
        $this->authorize('viewAny', [DocumentoCamara::class, $camara]);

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
                    'url'        => $d->url,
                    'public_url' => Storage::url($d->url ?? ''), // /storage/...
                ];
            })->values();

        return response()->json(['items' => $items]);
    }



    public function registrar_documento_camara(Request $request)
    {
        // Validación (usa el nombre real de tu tabla: tipo_documento o tipo_documentos)
        $request->validate([
            'id_camara'      => ['required', 'integer', 'exists:camaras,id'],
            'tipoDoc'        => ['required', 'integer', 'exists:tipo_documento,id'],
            'nombreArchivo'  => ['required', 'string', 'min:2', 'max:255'],
            'file'           => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,csv,ppt,pptx'],
            'replace'        => ['nullable', 'in:0,1'],
            'replace_id'     => ['nullable', 'integer'],
        ]);

        $camara = Camara::findOrFail($request->id_camara);

        // ✅ Autorizar con DocumentoCamaraPolicy (no con CamaraPolicy)
        $this->authorize('create', [DocumentoCamara::class, $camara]);

        $ruc  = $camara->ruc;
        $file = $request->file('file');

        // Armar nombre y ruta
        $titulo   = trim($request->input('nombreArchivo'));
        $slug     = Str::slug(Str::limit($titulo, 80, '')) ?: 'documento';
        $ext      = strtolower($file->getClientOriginalExtension());
        $ts       = now()->format('YmdHis');
        $dir      = "documentos/camaras/{$ruc}";
        $filename = "{$slug}_{$ts}.{$ext}";
        $path     = "{$dir}/{$filename}";

        // Guardar archivo
        $stored = $file->storeAs($dir, $filename, 'public');
        if (!$stored || !Storage::disk('public')->exists($path)) {
            Log::error('Fallo al guardar archivo de cámara', ['path' => $path]);
            throw ValidationException::withMessages([
                'file' => 'No se pudo guardar el archivo en el almacenamiento.'
            ]);
        }

        // Info para respuesta
        $mime = $file->getMimeType();
        $size = Storage::disk('public')->size($path);

        try {
            $doc = DB::transaction(function () use ($camara, $request, $path, $file, $titulo) {
                $tipoId    = (int) $request->input('tipoDoc');
                $replace   = (int) $request->input('replace', 0) === 1;
                $replaceId = (int) $request->input('replace_id', 0);

                // Si reemplaza, desactivar el anterior (y autorizar delete sobre él)
                if ($replace && $replaceId > 0) {
                    $prev = DocumentoCamara::where('id', $replaceId)
                        ->where('id_camara', $camara->id)
                        ->lockForUpdate()
                        ->first();

                    if ($prev) {
                        // ✅ Autorizar el "delete" del documento previo según DocumentoCamaraPolicy
                        $this->authorize('delete', $prev);

                        $prev->estado = 0;
                        $prev->save();

                        // (Opcional) Borrar archivo físico del anterior:
                        Storage::disk('public')->delete($prev->url);
                    }
                }

                return DocumentoCamara::create([
                    'id_camara'         => $camara->id,
                    'id_tipo_documento' => $tipoId,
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
                    'id'         => $doc->id,
                    'tipo_id'    => (int) $doc->id_tipo_documento,
                    'url'        => $doc->url,
                    'public_url' => Storage::url($doc->url),
                    'nombre'     => $doc->nombre,
                    'titulo'     => $doc->titulo,
                    'mime'       => $mime,
                    'size'       => $size,
                    'path'       => $path,
                ],
            ], 201);
        } catch (\Throwable $e) {
            // Si falla la transacción, limpia el archivo recién subido
            try {
                Storage::disk('public')->delete($path);
            } catch (\Throwable $ignored) {
            }
            Log::error('Error en registrar_documento_camara', ['ex' => $e]);
            return response()->json([
                'success' => false,
                'message' => 'No se pudo guardar el documento.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }




    public function eliminar_documento_camara($id)
    {
        try {
            // 1) Buscar documento
            $doc = DocumentoCamara::findOrFail($id);

            // 2) Autorización via DocumentoCamaraPolicy@delete
            //    (Superadmin, o "Ver Todas", o misma cámara + permiso "Camaras - Archivos Camaras - Eliminar")
            $this->authorize('delete', $doc);

            // 3) Guardar ruta antes de eliminar el registro
            $relativePath = $doc->url; // p.ej: documentos/camaras/{ruc}/archivo.pdf

            // 4) Eliminar registro en BD
            $doc->delete();

            // 5) Intentar eliminar archivo físico (no crítico si falla)
            if (!empty($relativePath)) {
                try {
                    Storage::disk('public')->delete($relativePath);
                } catch (\Throwable $delEx) {
                    // No rompemos el flujo; dejamos log para revisión
                    Log::warning('No se pudo eliminar el archivo físico del documento', [
                        'path' => $relativePath,
                        'error' => $delEx->getMessage(),
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Documento eliminado correctamente.',
            ]);
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para eliminar este documento.',
            ], 403);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Documento no encontrado.',
            ], 404);
        } catch (\Throwable $e) {
            Log::error('Error al eliminar documento de cámara', [
                'doc_id' => $id,
                'error'  => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el documento.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}
