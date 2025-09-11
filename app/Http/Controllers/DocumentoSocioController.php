<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Socio;
use App\Models\DocumentoSocio;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\File as Fs;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Access\AuthorizationException;
// use Illuminate\Support\Facades\Storage; // si luego quisieras borrar físico


class DocumentoSocioController extends Controller
{
    //
    public function documentos_socio($id)
    {
        // 1) Buscar socio o 404
        /** @var \App\Models\Socio $socio */
        $socio = Socio::findOrFail((int) $id);

        // 2) Autorización con la misma policy usada en la tabla (botón Archivos)
        $this->authorize('accessFiles', $socio);

        // 3) Traer todos los docs activos de ese socio y agruparlos por tipo
        $docs = DocumentoSocio::where('id_socio', $socio->id)
            ->where('estado', 1)
            ->get()
            ->groupBy('id_tipo_documento');

        // 4) Alias por tipo de documento (usa colecciones vacías si no hay)
        $cedula       = $docs->get(1, collect());
        $foto         = $docs->get(4, collect());
        $nombramiento = $docs->get(5, collect());
        $ruc          = $docs->get(6, collect());
        $solicitud    = $docs->get(7, collect());
        $varios       = $docs->get(8, collect());

        // 5) Render
        return view('administrador.socios.documentos_socios', [
            'socio'         => $socio,                         // ahora es el modelo, no una colección
            'razon_social'  => $socio->razon_social,
            'cedula'        => $cedula,
            'foto'          => $foto,
            'nombramiento'  => $nombramiento,
            'ruc'           => $ruc,
            'solicitud'     => $solicitud,
            'varios'        => $varios,
        ]);
    }


    public function registrar_documento_socio(Request $request)
    {
        // 1) Validación básica del payload
        $data = $request->validate([
            'id_socio'      => 'required|integer|exists:socios,id',
            'tipoDoc'       => 'required|integer',         // si tienes catálogo, cámbialo por exists:tipos_documentos,id
            'file'          => 'required|file|max:10240',  // 10MB; ajusta si necesitas
            'nombreArchivo' => 'nullable|string|max:255',  // título opcional
        ]);

        // 2) Buscar socio + autorizar acceso a archivos
        $socio = Socio::findOrFail($data['id_socio']);
        $this->authorize('accessFiles', $socio); // usa la policy del Socio

        try {
            $file = $request->file('file');
            if (!$file) {
                return response()->json(['message' => 'No se subió ningún archivo.'], 422);
            }

            // 3) Extensiones permitidas y reglas por tipo de documento
            $ext = strtolower($file->getClientOriginalExtension());
            $allowed = ['pdf', 'xls', 'xlsx', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

            if (!in_array($ext, $allowed, true)) {
                return response()->json([
                    'message' => 'Extensión no permitida. Use: pdf, xls, xlsx, doc, docx, jpg, jpeg, png.'
                ], 422);
            }

            $tipoDoc = (int) $data['tipoDoc'];

            // Si ciertos tipos deben ser PDF (ajusta según tu negocio)
            $soloPdf = [2, 3, 5, 6]; // Escritura, Estatuto, Nombramiento, RUC
            if (in_array($tipoDoc, $soloPdf, true) && $ext !== 'pdf') {
                return response()->json([
                    'message' => 'Para este tipo de documento el archivo debe ser PDF.'
                ], 422);
            }

            // Si quieres restringir "Foto" a solo imágenes (opcional):
            $soloImagen = [4]; // Foto
            if (in_array($tipoDoc, $soloImagen, true) && !in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                return response()->json([
                    'message' => 'Para "Foto" solo se aceptan imágenes (jpg, jpeg, png).'
                ], 422);
            }

            // 4) Construir ruta y guardar
            $ruc       = $socio->identificacion; // carpeta por identificación del socio
            $dir       = "documentos/socios/{$ruc}";
            $nombre    = "{$ruc}_{$tipoDoc}_" . now()->format('YmdHis') . ".{$ext}";

            // Guarda en disco public
            $stored = $file->storeAs($dir, $nombre, 'public');

            // Path relativo (dentro de storage/app/public) que se guardará en BD
            $path = $stored ?: "{$dir}/{$nombre}";

            // Verificación de que realmente exista
            if (!$stored || !Storage::disk('public')->exists($path)) {
                Log::error('Fallo al guardar archivo de socio', [
                    'id_socio' => $socio->id,
                    'path'     => $path,
                ]);

                throw ValidationException::withMessages([
                    'file' => 'No se pudo guardar el archivo en el almacenamiento.'
                ]);
            }

            // 5) Persistir en BD
            DocumentoSocio::create([
                'id_socio'          => $socio->id,
                'id_tipo_documento' => $tipoDoc,
                'url'               => $path,                                // relativo a storage/app/public
                'nombre'            => $file->getClientOriginalName(),       // nombre original subido
                'titulo'            => $data['nombreArchivo'] ?: pathinfo($nombre, PATHINFO_FILENAME),
                'estado'            => 1,
            ]);

            // 6) Mensaje por tipo (ajusta textos si deseas)
            $mensajes = [
                1 => 'Se agregó una nueva Cédula del Socio.',
                2 => 'Se agregó un documento de Escritura.',
                3 => 'Se agregó un documento de Estatuto.',
                4 => 'Se agregó/actualizó la Foto del Socio.',
                5 => 'Se agregó un documento de Nombramiento.',
                6 => 'Se agregó el documento de RUC.',
                7 => 'Se agregó la Solicitud.',
                8 => 'Se agregó un documento en Varios.',
            ];
            $msg = $mensajes[$tipoDoc] ?? 'Documento registrado.';

            return response()->json(['message' => $msg, 'path' => $path], 201);
        } catch (\Throwable $th) {
            // Si algo falla, intentar limpiar el archivo recién subido
            if (!empty($path) && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }

            Log::error('Error al registrar documento socio', [
                'error'    => $th->getMessage(),
                'trace'    => $th->getTraceAsString(),
                'id_socio' => $request->input('id_socio'),
            ]);

            return response()->json([
                'message' => 'Error al registrar el documento.',
                'error'   => $th->getMessage(),
            ], 500);
        }
    }

    public function ver_doc_socio($id_file)
    {
        // 1) Buscar documento activo
        $doc = DocumentoSocio::where('id', $id_file)
            ->where('estado', 1)
            ->firstOrFail();

        // 2) Autorización (si ya tienes Policy)
        /** @var \App\Models\User|\Spatie\Permission\Traits\HasRoles $user */
        $user = auth()->user();
        if (!$user->can('Socios - Mantenimiento - Acceder_Archivos')) {
            abort(Response::HTTP_FORBIDDEN, 'No tiene permisos para ver archivos.');
        }
        // Si el usuario NO ve todas las cámaras, verificar que el socio pertenezca
        if (!$user->hasRole('Superadministrador') && !$user->can('Camaras - Modulo - Ver Todas')) {
            $ids = $this->userCamaraIds($user); // mismo helper que usas en Socios
            $tieneAcceso = DB::table('camaras_socios')
                ->where('id_socio', $doc->id_socio)
                ->whereIn('id_camara', $ids->all())
                ->exists();
            if (!$tieneAcceso) {
                abort(Response::HTTP_FORBIDDEN, 'No puede acceder a este archivo.');
            }
        }


        // 3) Resolver ruta física en el disco "public"
        $relative = ltrim($doc->url, '/'); // p.ej. 'documentos/socios/1790012345001/archivo.pdf'
        $disk = Storage::disk('public');

        if (!$disk->exists($relative)) {
            abort(Response::HTTP_NOT_FOUND, 'Archivo no encontrado en el almacenamiento.');
        }

        // Nota: ->path() existe en Laravel 9+. Si no, usa storage_path('app/public/'.$relative)
        $fullPath = storage_path('app/public/' . $relative);

        // 4) MIME y nombre de descarga
        try {
            $mime = Fs::mimeType($fullPath) ?: 'application/octet-stream';
        } catch (\Throwable $e) {
            $mime = 'application/octet-stream';
        }
        $filename = $doc->nombre ?: basename($fullPath);

        // 5) Entregar inline
        return response()->file($fullPath, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /** @return \Illuminate\Support\Collection<int,int> */
    private function userCamaraIds($user)
    {
        $ids = collect();
        if (!empty($user->camara_id)) {
            $ids->push((int)$user->camara_id);
        }
        if (!empty($user->id_camara)) {
            $ids->push((int)$user->id_camara);
        }
        if (method_exists($user, 'camaras')) {
            $ids = $ids->merge($user->camaras()->pluck('camaras.id'));
        }
        return $ids->unique()->filter()->values();
    }

    public function eliminar_archivo_socio(int $id)
    {
        try {
            $doc = DocumentoSocio::select('id', 'id_socio', 'url', 'nombre', 'estado')->find($id);
            if (!$doc) {
                return response()->json(['message' => 'Archivo no encontrado.'], 404);
            }

            // Autoriza usando SocioPolicy, ability: deleteFile
            $this->authorize('deleteFile', [Socio::class, $doc]);

            DB::transaction(function () use ($doc) {
                // Soft delete
                $doc->estado = 0;
                $doc->save();

                // Si algún día quieres borrar físico, descomenta:
                // if ($doc->url && Storage::disk('public')->exists($doc->url)) {
                //     Storage::disk('public')->delete($doc->url);
                // }
            });

            return response()->json([
                'message' => 'Archivo eliminado correctamente.',
                'id'      => $doc->id,
            ], 200);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => 'No tiene permisos para eliminar este archivo.'], 403);
        } catch (\Throwable $th) {
            Log::error('Error al eliminar archivo socio', ['doc_id' => $id, 'error' => $th->getMessage()]);
            return response()->json(['message' => 'Error al eliminar el archivo.'], 500);
        }
    }

    // public function get_cedulas_socio(Request $request)
    // {
    //     $cedulas = DocumentoSocio::where('id_socio', $request->socio_id)->where('id_tipo_documento', '1')->where('estado', '1')->get();
    //     return response()->json($cedulas);
    // }

    // public function get_fotos_socio(Request $request)
    // {
    //     $fotos = DocumentoSocio::where('id_socio', $request->socio_id)->where('id_tipo_documento', '4')->where('estado', '1')->get();
    //     return response()->json($fotos);
    // }

    // public function get_nombramientos_socio(Request $request)
    // {
    //     $nombramientos = DocumentoSocio::where('id_socio', $request->socio_id)->where('id_tipo_documento', '5')->where('estado', '1')->get();
    //     return response()->json($nombramientos);
    // }

    // public function get_ruc_socio(Request $request)
    // {
    //     $ruc = DocumentoSocio::where('id_socio', $request->socio_id)->where('id_tipo_documento', '6')->where('estado', '1')->get();
    //     return response()->json($ruc);
    // }

    // public function get_varios_socio(Request $request)
    // {
    //     $varios = DocumentoSocio::where('id_socio', $request->socio_id)->where('id_tipo_documento', '8')->where('estado', '1')->get();
    //     return response()->json($varios);
    // }
}
