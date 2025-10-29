<?php

use App\Http\Controllers\AdherenteController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CamaraController;
use App\Http\Controllers\CamaraObligacionController;
use App\Http\Controllers\EstablecimientoController;
use App\Http\Controllers\EstablecimientoSocioController;
use App\Http\Controllers\FuncionesGeneralesController;
use App\Http\Controllers\SocioController;
use App\Http\Controllers\EntidadesController;
use App\Http\Controllers\ObligacionesController;
use App\Http\Controllers\ObligacionesEntidadController;
use App\Http\Controllers\SocioObligacionController;
use App\Http\Controllers\CamaraSocioController;
use App\Http\Controllers\ReportesController;
use App\Http\Controllers\ArchivoObligacionCamaraController;
use App\Http\Controllers\ArchivoObligacionSocioController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\EstablecimientoCamaraObligacionController;
use App\Http\Controllers\EstablecimientoSocioObligacionController;
use App\Http\Controllers\DocumentoCamaraController;
use App\Http\Controllers\DocumentoSocioController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\RolPermisoController;
use App\Http\Middleware\SetCurrentCamaraContext;
use App\Http\Controllers\SolicitudSocioController;
use App\Http\Controllers\SolicitudSocioArchivoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ObligacionesLegalesController;
use App\Http\Controllers\AplicacionController;
use App\Http\Controllers\ParametrosController;
use App\Http\Controllers\TipoInstitucionController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('auth.login');
});

/*======================================================

    RUTAS UTILIZADAS EN LA VISUALIZACION DEL DASHBOARD

========================================================*/

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'password.change'])
    ->name('dashboard');

Route::get('/dashboard/socios-by-camara', [DashboardController::class, 'sociosByCamara'])
    ->middleware(['auth'])
    ->name('dashboard.socios.byCamara');

// Endpoints de datos para los gráficos dependientes:
Route::get('/dashboard/data/camaras-registradas', [DashboardController::class, 'dataCamarasRegistradas'])
    ->middleware(['auth'])->name('dashboard.data.camaras_reg');

Route::get('/dashboard/data/socios-registrados', [DashboardController::class, 'dataSociosRegistrados'])
    ->middleware(['auth'])->name('dashboard.data.socios_reg');


Route::get('/dashboard/obligaciones/list', [DashboardController::class, 'obligacionesListado'])
    ->middleware(['auth'])->name('dashboard.obligaciones.list');

Route::get('/dashboard/obligaciones/periodos', [DashboardController::class, 'obligacionPeriodos'])
    ->middleware(['auth'])->name('dashboard.obligaciones.periodos');



Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware('auth')->group(function () {
    //Cambio de Password por primera vez
    Route::get('password/change', [PasswordController::class, 'edit'])->name('password.change');
    //Route::post('password/change', [PasswordController::class, 'update'])->name('password.update');
    Route::put('password/change', [PasswordController::class, 'update'])->name('password.update2');
});



Route::middleware(['auth', SetCurrentCamaraContext::class])->group(function () {


    //Funciones Generales

    Route::get('/get-provincias', [FuncionesGeneralesController::class, 'get_provincias'])->name('funciones_generales.get_provincias');
    Route::get('/get-cantones', [FuncionesGeneralesController::class, 'get_cantones'])->name('funciones_generales.get_cantones');
    Route::get('/get-parroquias', [FuncionesGeneralesController::class, 'get_parroquias'])->name('funciones_generales.get_parroquias');

    // Route::get('/get-obligaciones-camaras', [FuncionesGeneralesController::class, 'get_obligaciones_camara'])->name('funciones_generales.get_obligaciones_camara');
    Route::get('/get-obligaciones-socios', [FuncionesGeneralesController::class, 'get_obligaciones_socio'])->name('funciones_generales.get_obligaciones_socio');
    Route::get('/get-camaras-socios', [FuncionesGeneralesController::class, 'get_socios_por_camara'])->name('funciones_generales.get_socios_por_camara');

    //Route::get('/get-establecimientos-camara', [FuncionesGeneralesController::class, 'get_establecimientos_camara'])->name('funciones_generales.get_establecimientos_camara');
    //Route::get('/get-entidades-establecimiento', [FuncionesGeneralesController::class, 'get_entidades_establecimientos'])->name('funciones_generales.get_entidades_establecimientos');

    Route::get('/get-actividades-economicas-socios', [FuncionesGeneralesController::class, 'get_actividades_economicas_por_socio'])->name('funciones_generales.get_actividades_economicas_por_socio');

    Route::get('/get-establecimientos-socio', [FuncionesGeneralesController::class, 'get_establecimientos_socio'])->name('funciones_generales.get_establecimientos_socio');
    Route::get('/get-entidades-establecimiento-socio', [FuncionesGeneralesController::class, 'get_entidades_establecimientos_socio'])->name('funciones_generales.get_entidades_establecimientos_socio');

    /*----------------------------------------------------
             FUNCIONES DE ADMINISTRACION DE USUARIOS
     ----------------------------------------------------*/

    // Ver usuarios
    Route::get('/usuarios', [UsuarioController::class, 'index'])
        ->name('usuarios.index');

    // Crear usuario
    Route::post('/usuarios', [UsuarioController::class, 'store'])
        ->name('usuarios.store');

    // Actualizar usuario
    Route::put('/usuarios/{user}', [UsuarioController::class, 'update'])
        ->name('usuarios.update');

    // Eliminar usuario
    Route::delete('/usuarios/{id}', [UsuarioController::class, 'destroy'])
        ->name('usuarios.destroy');

    // Logs de usuarios
    Route::get('/administrador/usuarios/{user}/logs', [UsuarioController::class, 'logs'])
        ->name('usuarios.logs');



    /*----------------------------------------------------
             FUNCIONES DE ROLES Y PERMISOS
     ----------------------------------------------------*/

    // Ver roles y permisos
    Route::get('/roles', [RolPermisoController::class, 'index'])
        ->name('roles.index');

    // Crear rol
    Route::post('/roles', [RolPermisoController::class, 'store'])
        ->name('roles.store');

    // Actualizar roles y permisos
    Route::put('/roles/{id}', [RolPermisoController::class, 'update'])
        ->name('roles.update');

    // Eliminar rol
    Route::delete('/roles/{id}', [RolPermisoController::class, 'destroy'])
        ->name('roles.destroy');


    //RUTA PARA HACER DEBUG Y VERIFICAR---> URL: http://localhost:8000/__debug_perms
    Route::get('/__debug_perms', function () {
        $u = request()->user();
        $reg = app(\Spatie\Permission\PermissionRegistrar::class);
        return [
            'team'  => $reg->getPermissionsTeamId(),
            'roles' => $u->getRoleNames(),
            'perms' => $u->getAllPermissions()->pluck('name')->values(),
            'can_usuarios_ver' => $u->can('Administrar Usuarios - Usuarios - Ver'),
        ];
    })->middleware(['auth', SetCurrentCamaraContext::class]);




    /*----------------------------------------------------
             MODULO CAMARAS - SUBMODULO MANTENIMIENTO
     ----------------------------------------------------*/


    //Maestro de Camaras
    Route::get('/administrador/maestro_camaras', [CamaraController::class, 'maestro_camaras'])->name('admin.maestro_camaras');
    Route::get('/administrador/obtener_listado_camaras', [CamaraController::class, 'obtener_listado_camaras'])->name('admin.obtener_listado_camaras');
    Route::post('/administrador/registrar_camara', [CamaraController::class, 'registrar_camara'])->name('admin.registrar_camara');
    // Route::post('/administrador/camara/eliminar/{id}', [CamaraController::class, 'eliminar_camara'])->name('admin.eliminar_camara');
    Route::get('/administrador/camara/detalle/{id}', [CamaraController::class, 'detalle_camara'])->name('admin.detalle_camara');
    Route::post('/administrador/camara/modificar_camara', [CamaraController::class, 'modificar_camara'])->name('admin.modificar_camara');
    Route::post('/administrador/camara/desafiliar_camara', [CamaraController::class, 'desafiliar_camara'])->name('admin.desafiliar_camara');
    Route::post('/administrador/camara/reafiliar_camara', [CamaraController::class, 'reafiliar_camara'])->name('admin.reafiliar_camara');


    /*----------------------------------------------------
             MODULO CAMARAS - SUBMODULO MANTENIMIENTO
                    MANEJO DE DOCUMENTOS DE CAMARA
         ----------------------------------------------------*/

    Route::get('/administrador/camara/{camara}/documentos', [DocumentoCamaraController::class, 'index'])->name('admin.camara.documentos');
    Route::get('/administrador/camara/documentos/{id}', [DocumentoCamaraController::class, 'documentos_camara'])->name('admin.documentos_camara');
    Route::post('/administrador/camara/documentos/registrar_documento', [DocumentoCamaraController::class, 'registrar_documento_camara'])->name('admin.save_documento_camara');
    Route::get('/administrador/camara/file/ver/{id}', [DocumentoCamaraController::class, 'ver_doc_camara'])->name('admin.ver_doc_camara');
    Route::get('/administrador/camara/{camara}/documentos/listar', [DocumentoCamaraController::class, 'docsPorTipo'])->name('admin.camara.docs.porTipo');
    Route::delete('/administrador/camara/documentos/eliminar/{id}', [DocumentoCamaraController::class, 'eliminar_documento_camara'])->name('admin.documentos_eliminar');

    Route::get('/administrador/camara/archivos/get_escrituras_camara', [DocumentoCamaraController::class, 'get_escrituras_camara'])->name('admin.get_escrituras_camara');
    Route::get('/administrador/camara/archivos/get_estatutos_camara', [DocumentoCamaraController::class, 'get_estatutos_camara'])->name('admin.get_estatutos_camara');
    Route::get('/administrador/camara/archivos/get_nombramientos_camara', [DocumentoCamaraController::class, 'get_nombramientos_camara'])->name('admin.get_nombramientos_camara');
    Route::get('/administrador/camara/archivos/get_ruc_camara', [DocumentoCamaraController::class, 'get_ruc_camara'])->name('admin.get_ruc_camara');
    Route::get('/administrador/camara/archivos/get_varios_camara', [DocumentoCamaraController::class, 'get_varios_camara'])->name('admin.get_varios_camara');


    /*----------------------------------------------------
             MODULO CAMARAS - SUBMODULO ESTABLECIMIENTOS
       ----------------------------------------------------*/


    //Maestro de Establecimientos de Camara
    Route::get('/administrador/establecimientos_camara', [EstablecimientoController::class, 'establecimientos_camara'])->name('admin.establecimientos_camara');
    Route::get('/administrador/obtener_listado_establecimientos_camara', [EstablecimientoController::class, 'obtener_listado_establecimientos_camara'])->name('admin.obtener_listado_establecimientos_camara');
    Route::post('/administrador/registrar_establecimiento', [EstablecimientoController::class, 'registrar_establecimiento'])->name('admin.registrar_establecimiento');
    Route::delete('/administrador/establecimiento/eliminar/{id}', [EstablecimientoController::class, 'eliminar_establecimiento'])->name('admin.eliminar_establecimiento');
    Route::get('/administrador/establecimiento/detalle/{id}', [EstablecimientoController::class, 'detalle_establecimiento'])->name('admin.detalle_establecimiento');
    Route::post('/administrador/camara/modificar_establecimiento', [EstablecimientoController::class, 'modificar_establecimiento'])->name('admin.modificar_establecimiento');



    /*----------------------------------------------------
             MODULO CAMARAS - OBLIGACIONES
             (OBLIGACIONES POR ESTABLECIMIENTOS)
       ----------------------------------------------------*/

    //Obligaciones por Establecimientos de Cámara
    Route::get('/administrador/camara/obligaciones_establecimientos_camara', [EstablecimientoCamaraObligacionController::class, 'obligaciones_establecimientos'])->name('admin.obligaciones_establecimientos');
    Route::get('/administrador/obtener_listado_obligaciones_establecimientos', [EstablecimientoCamaraObligacionController::class, 'obtener_listado_obligaciones_establecimientos'])->name('admin.obtener_listado_obligaciones_establecimientos');
    Route::post('/administrador/obligacion_camara/registrar_obligacion_establecimiento', [EstablecimientoCamaraObligacionController::class, 'registrar_obligacion_establecimiento'])->name('admin.registrar_obligacion_establecimiento');

    Route::get(
        'administrador/obligaciones-establecimientos/{id}',
        [EstablecimientoCamaraObligacionController::class, 'detalle_obligacion_establecimiento']
    )->whereNumber('id')->name('admin.detalle_obligacion_establecimiento');

    Route::put(
        '/obligaciones-establecimientos/{id}',
        [EstablecimientoCamaraObligacionController::class, 'modificar_obligacion_establecimiento']
    )->name('admin.modificar_obligacion_establecimiento')
        ->whereNumber('id');

    Route::delete(
        '/obligaciones-establecimientos/{id}',
        [EstablecimientoCamaraObligacionController::class, 'eliminarObligacionEstablecimiento']
    )->whereNumber('id')->name('admin.eliminar_obligacion_establecimiento');


    // Opciones de establecimientos por cámara
    Route::get('/administrador/establecimientos/opciones', [EstablecimientoCamaraObligacionController::class, 'establecimientosOptions'])
        ->name('admin.establecimientos.opciones');

    // Obligaciones de una entidad (para llenar select + tabla)
    Route::get('/administrador/entidades/{id}/obligaciones', [EstablecimientoCamaraObligacionController::class, 'obligacionesPorEntidad'])
        ->name('admin.entidades.obligaciones');


    /*----------------------------------------------------
             MODULO CAMARAS - ARCHIVO DE OBLIGACIONES
                POR CAMARA
       ----------------------------------------------------*/

    //Vista principal
    Route::get('/camara/archivos/obligaciones', [ArchivoObligacionCamaraController::class, 'index'])
        ->name('camara.obligaciones.index');

    // Devuelve SOLO <tr>...</tr> para el tbody de la tabla de obligaciones por establecimiento
    Route::get('/camara/archivos/obligaciones/tabla-rows', [ArchivoObligacionCamaraController::class, 'tablaRows'])
        ->name('camara.obligaciones.rows');

    // <option> para el selector de Obligaciones cuando tienes acceso a varias camaras
    Route::get(
        '/camara/archivos/obligaciones/{id_camara}/opciones',
        [ArchivoObligacionCamaraController::class, 'obligacionesOpciones']
    )
        ->name('camara.obligaciones.opciones');

    // Guardar archivos
    Route::post(
        '/camara/archivos/obligaciones/guardar',
        [ArchivoObligacionCamaraController::class, 'guardar']
    )->name('camara.obligaciones.guardar');


    // Ver archivos
    Route::get(
        '/camara/archivos/obligaciones/{id}/ver',
        [ArchivoObligacionCamaraController::class, 'ver']
    )->name('camara.obligaciones.ver');


    // Eliminar archivos

    Route::delete(
        '/camara/archivos/obligaciones/{id}',
        [ArchivoObligacionCamaraController::class, 'eliminar']
    )->name('camara.obligaciones.eliminar');


    /*----------------------------------------------------
                      MODULO SOCIOS 
                - SUBMODULO MANTENIMIENTO
       ----------------------------------------------------*/

    //Maestro de Socios
    Route::get('/administrador/maestro_socios', [SocioController::class, 'maestro_socios'])->name('admin.maestro_socios');
    Route::get('/administrador/obtener_listado_socios', [SocioController::class, 'obtener_listado_socios'])->name('admin.obtener_listado_socios');
    Route::post('/administrador/registrar_socio', [SocioController::class, 'registrar_socio'])->name('admin.registrar_socio');
    Route::post('/administrador/actualizar_socio', [SocioController::class, 'modificar_socio'])->name('admin.actualizar_socio');
    Route::post('/administrador/eliminar_socio', [SocioController::class, 'eliminar_socio'])->name('admin.eliminar_socio');

    Route::get('administrador/socios/precheck', [SocioController::class, 'precheck_identificacion'])->name('admin.socios.precheck');


    /*----------------------------------------------------
                        MODULO SOCIOS 
               - MANEJO DE DOCUMENTOS POR SOCIO
       ----------------------------------------------------*/

    //Para manejo de Documentos por Socio
    Route::get('/administrador/socio/documentos/{id}', [DocumentoSocioController::class, 'documentos_socio'])->name('admin.documentos_socio');
    Route::post('/administrador/socio/documentos/registrar_documento', [DocumentoSocioController::class, 'registrar_documento_socio'])->name('admin.registrar_documento_socio');
    Route::get('/administrador/socio/file/ver/{id}', [DocumentoSocioController::class, 'ver_doc_socio'])->name('admin.ver_doc_socio');
    Route::post('/administrador/socio/file/eliminar/{id}', [DocumentoSocioController::class, 'eliminar_archivo_socio'])->name('admin.eliminar_archivo_socio');

    // Route::get('/administrador/socio/archivos/get_cedulas_socio', [DocumentoSocioController::class, 'get_cedulas_socio'])->name('admin.get_cedulas_socio');
    // Route::get('/administrador/socio/archivos/get_fotos_socio', [DocumentoSocioController::class, 'get_fotos_socio'])->name('admin.get_fotos_socio');
    // Route::get('/administrador/socio/archivos/get_nombramientos_socio', [DocumentoSocioController::class, 'get_nombramientos_socio'])->name('admin.get_nombramientos_socio');
    // Route::get('/administrador/socio/archivos/get_ruc_socio', [DocumentoSocioController::class, 'get_ruc_socio'])->name('admin.get_ruc_socio');
    // Route::get('/administrador/socio/archivos/get_varios_socio', [DocumentoSocioController::class, 'get_varios_socio'])->name('admin.get_varios_socio');


    /*----------------------------------------------------
                      MODULO SOCIOS  
                 - SUBMODULO SOLICITUDES
       ----------------------------------------------------*/

    // Vista principal (Blade)
    Route::get('administrador/solicitudes-socios', [SolicitudSocioController::class, 'index'])
        ->name('admin.solicitudes_socio.index');

    // Endpoint JSON para DataTables
    Route::get('administrador/solicitudes-socios/datatable', [SolicitudSocioController::class, 'datatable'])
        ->name('admin.solicitudes_socio.datatable');

    // Crear solicitud
    Route::post('administrador/solicitudes-socios', [SolicitudSocioController::class, 'store'])
        ->name('admin.solicitudes_socio.store');

    // Cambiar estado (aprobar / rechazar / revisión)
    Route::patch('administrador/solicitudes-socios/{solicitud}/estado', [SolicitudSocioController::class, 'cambiarEstado'])
        ->name('admin.solicitudes_socio.estado');

    // Eliminar solicitud (Aun no esta implementado en el frontend ni en backend)
    Route::delete('administrador/solicitudes-socios/{solicitud}', [SolicitudSocioController::class, 'destroy'])
        ->name('admin.solicitudes_socio.destroy');

    // Ver detalles de una solicitud (JSON)
    Route::get(
        'administrador/solicitudes-socios/{solicitud}',
        [SolicitudSocioController::class, 'show']
    )
        ->name('admin.solicitudes_socio.show'); // JSON para editar


    // Guardar cambios en una solicitud
    Route::put(
        'administrador/solicitudes-socios/{solicitud}',
        [SolicitudSocioController::class, 'update']
    )
        ->name('admin.solicitudes_socio.update'); // guardar cambios

    /*----------------------------------------------------
                        MODULO SOCIOS 
                  - SUBMODULO SOLICITUDES
             Manejo de Archivos de solicitudes 
              (listar / subir / eliminar)
    ------------------------------------------------------*/

    // Listar archivos de una solicitud
    Route::get(
        'administrador/solicitudes-socios/{solicitud}/archivos',
        [SolicitudSocioArchivoController::class, 'index']
    )
        ->name('admin.solicitudes_socio.archivos.index');

    // Subir archivos (1..N)
    Route::post(
        'administrador/solicitudes-socios/{solicitud}/archivos',
        [SolicitudSocioArchivoController::class, 'store']
    )
        ->name('admin.solicitudes_socio.archivos.store');

    // Eliminar archivo
    Route::delete(
        'administrador/solicitudes-socios/{solicitud}/archivos/{id}',
        [SolicitudSocioArchivoController::class, 'destroy']
    )
        ->name('admin.solicitudes_socio.archivos.destroy');

    /*---------------------------------------------------------

                           MODULO SOCIOS 
                 - SUBMODULO ESTABLECIMIENTOS DE SOCIOS
            
        ----------------------------------------------------------*/

    //Maestro de Establecimientos de Socios
    Route::get('/administrador/establecimientos_socio', [EstablecimientoSocioController::class, 'establecimientos_socio'])->name('admin.establecimientos_socio');
    Route::get('/administrador/obtener_listado_establecimientos_socio', [EstablecimientoSocioController::class, 'obtener_listado_establecimientos_socio'])->name('admin.obtener_listado_establecimientos_socio');
    Route::post('/administrador/registrar_establecimiento_socio', [EstablecimientoSocioController::class, 'registrar_establecimiento_socio'])->name('admin.registrar_establecimiento_socio');
    Route::get('/administrador/establecimiento_socio/detalle/{id}', [EstablecimientoSocioController::class, 'detalle_establecimiento_socio'])->name('admin.detalle_establecimiento_socio');
    Route::post('/administrador/establecimiento/modificar_establecimiento_socio', [EstablecimientoSocioController::class, 'modificar_establecimiento_socio'])->name('admin.modificar_establecimiento_socio');


    // DELETE (soft delete lógico estado=0)
    Route::delete(
        '/administrador/establecimiento_socio/eliminar/{id}',
        [EstablecimientoSocioController::class, 'eliminar_establecimiento_socio']
    )
        ->name('admin.eliminar_establecimiento_socio');


    // Selects dependientes
    Route::get(
        '/administrador/options/socios',
        [EstablecimientoSocioController::class, 'optionsSocios']
    )
        ->name('admin.options.socios');


    /*---------------------------------------------------------

                          MODULO SOCIOS 
                 - SUBMODULO ADHERENTES DE SOCIOS
            
    ----------------------------------------------------------*/

    //Maestro de Adherentes de Socios
    // Route::get('/administrador/adherentes_socio', [AdherenteController::class, 'adherentes_socio'])->name('admin.adherentes_socio');
    // Route::get('/administrador/adherentes_socio/index', [AdherenteController::class, 'index'])->name('admin.obtener_listado_adherentes_socio');
    // Route::post('/administrador/adherente_socio/registrar_adherente_socio', [AdherenteController::class, 'store'])->name('admin.registrar_adherente_socio');
    // Route::post('/administrador/adherente_socio/modificar', [AdherenteController::class, 'update'])->name('admin.modificar_adherente_socio');
    // Route::post('/administrador/adherente_socio/reafiliar_adherente', [AdherenteController::class, 'reafiliarAdherente'])->name('admin.reafiliar_adherente_socio');
    // Route::post('/administrador/adherente_socio/eliminar/{id}', [AdherenteController::class, 'eliminarAdherente'])->name('admin.eliminar_adherente_socio');


    // Vista principal
    Route::get('/administrador/adherentes_socio', [AdherenteController::class, 'adherentes_socio'])
        ->name('admin.adherentes_socio');

    // DataTable
    Route::get('/administrador/adherentes_socio/index', [AdherenteController::class, 'index'])
        ->name('admin.obtener_listado_adherentes_socio');

    // Crear
    Route::post('/administrador/adherente_socio', [AdherenteController::class, 'store'])
        ->name('admin.registrar_adherente_socio');

    // Editar
    Route::put('/administrador/adherente_socio/{id}', [AdherenteController::class, 'update'])
        ->name('admin.modificar_adherente_socio');

    // Reafiliar (edición de estado/historial)
    Route::post('/administrador/adherente_socio/reafiliar', [AdherenteController::class, 'reafiliarAdherente'])
        ->name('admin.reafiliar_adherente_socio');

    // Eliminar (SOFT)
    Route::delete('/administrador/adherente_socio/{id}', [AdherenteController::class, 'eliminarAdherente'])
        ->name('admin.eliminar_adherente_socio');

    // ==== Opciones para selects dependientes ====
    // Cámaras visibles para el usuario (con “Todas” si corresponde)
    Route::get('/administrador/options/camaras', [CamaraController::class, 'options'])
        ->name('admin.options.camaras');

    // Socios por cámara (personería 2/3, estado 1/2, vínculo activo a la cámara)
    // Si ya tienes admin.options.socios, reutiliza ese endpoint.
    Route::get('/administrador/options/socios', [SocioController::class, 'optionsSocios'])
        ->name('admin.options.socios');



    /*---------------------------------------------------------

                          MODULO SOCIOS 
               - SUBMODULO OBLIGACIONES DE SOCIOS
            
    ----------------------------------------------------------*/

    //Obligaciones por Establecimientos de Socios
    Route::get('/administrador/camara/obligaciones_establecimientos_socio', [EstablecimientoSocioObligacionController::class, 'obligaciones_establecimientos_socio'])->name('admin.obligaciones_establecimientos_socio');
    Route::get('/administrador/obtener_listado_obligaciones_establecimientos_socios', [EstablecimientoSocioObligacionController::class, 'obtener_listado_obligaciones_establecimientos_socios'])->name('admin.obtener_listado_obligaciones_establecimientos_socios');
    Route::post('/administrador/obligacion_socio/registrar_obligacion_establecimiento_socio', [EstablecimientoSocioObligacionController::class, 'registrar_obligacion_establecimiento_socio'])->name('admin.registrar_obligacion_establecimiento_socio');
    Route::get('/administrador/obligacion_establecimiento_socio/detalle/{id}', [EstablecimientoSocioObligacionController::class, 'detalle_obligacion_establecimiento_socio'])->name('admin.detalle_obligacion_establecimiento_socio');
    Route::post('/administrador/obligacion_socio/modificar_obligacion_establecimiento', [EstablecimientoSocioObligacionController::class, 'modificar_obligacion_establecimiento_socio'])->name('admin.modificar_obligacion_establecimiento_socio');

    // DELETE en lugar de POST
    Route::delete(
        '/administrador/obligacion_establecimiento_socio/eliminar/{id}',
        [EstablecimientoSocioObligacionController::class, 'eliminarObligacionEstablecimientoSocio']
    )
        ->middleware('can:Socios - Obligaciones - Eliminar')
        ->name('admin.eliminarObligacionEstablecimientoSocio');

    // NUEVO: options socios por cámara (para select dependiente)
    Route::get(
        '/administrador/options/socios_por_camara',
        [EstablecimientoSocioObligacionController::class, 'optionsSociosPorCamara']
    )
        ->name('admin.options.socios_por_camara');


    /*----------------------------------------------------
        RUTAS PARA OBLIGACIONES DE ESTABLECIMIENTOS 
              (ACTUALMENTE FUNCIONAN 
                SOLO PARA SOCIOS, PARA CAMARAS EXISTE 
                OTRA IMPLEMENTACION)
       ----------------------------------------------------*/

    // Listado server-side para el DataTable del modal (modulo=2 muestra botón “Seleccionar”)
    Route::get(
        '/administrador/obtener_listado_obligaciones_por_entidad',
        [ObligacionesEntidadController::class, 'obtener_listado_obligaciones_por_entidad']
    )->name('admin.obtener_listado_obligaciones_por_entidad');

    // Detalle simple de obligación (lo llama .seleccionar-obligacion en tu JS)
    Route::get(
        '/administrador/obligacion/detalle/{id}',
        [ObligacionesEntidadController::class, 'detalle_obligacion']
    )->name('admin.detalle_obligacion');


    /*---------------------------------------------------------
                 MODULO SOCIOS - SUBMODULO ARCHIVOS 
                       OBLIGACIONES DE SOCIOS
    ----------------------------------------------------------*/

    //Manejo de Archivos de Obligaciones por Socio

    Route::middleware(['auth'])->group(function () {
        Route::get('/administrador/socios/archivos-obligaciones', [ArchivoObligacionSocioController::class, 'index'])
            ->name('socio.obligaciones.index');

        Route::get('/administrador/socios/archivos-obligaciones/rows', [ArchivoObligacionSocioController::class, 'rows'])
            ->name('socio.obligaciones.rows');

        Route::post('/administrador/socios/archivos-obligaciones/upload', [ArchivoObligacionSocioController::class, 'upload'])
            ->name('socio.obligaciones.archivo.subir');

        Route::get('/administrador/socios/archivos-obligaciones/ver/{id}', [ArchivoObligacionSocioController::class, 'ver'])
            ->name('socio.obligaciones.archivo.ver');

        Route::delete('/administrador/socios/archivos-obligaciones/eliminar/{id}', [ArchivoObligacionSocioController::class, 'eliminar'])
            ->name('socio.obligaciones.archivo.eliminar');

        // Selects dependientes
        Route::get('/administrador/socios/archivos-obligaciones/socios-por-camara', [ArchivoObligacionSocioController::class, 'sociosPorCamara'])
            ->name('socio.obligaciones.socios.por.camara');

        Route::get('/administrador/socios/archivos-obligaciones/obligaciones-por-socio', [ArchivoObligacionSocioController::class, 'obligacionesActivasPorSocio'])
            ->name('socio.obligaciones.activas.por.socio');
    });

    /*---------------------------------------------------------
                   
                    MODULO OBLIGACIONES LEGALES
                UNIFICACION DE ENTIDADES Y OBLIGACIONES
    ----------------------------------------------------------*/

    Route::get('/administrador/obligaciones-legales', [ObligacionesLegalesController::class, 'indexUnified'])
        ->name('admin.obligaciones_legales.index');


    /*---------------------------------------------------------
                   
                   MODULO OBLIGACIONES LEGALES
                SUBMODULO MANTENIMIENTO DE ENTIDADES

    ----------------------------------------------------------*/

    // Vista principal de ENTIDADES
    Route::get('/administrador/entidades', function () {
        return redirect()->route('admin.obligaciones_legales.index', ['tab' => 'entidades']);
    })->name('admin.entidades.index');

    // Vista principal anterior (se mantiene para no romper enlaces existentes)
    Route::get('/administrador/entidades', [EntidadesController::class, 'maestro_entidades'])
        ->name('admin.entidades.index');

    // DataTable (filas)
    Route::get('/administrador/entidades/rows', [EntidadesController::class, 'obtener_listado_entidades'])
        ->name('admin.entidades.rows');

    // Crear
    Route::post('/administrador/entidades/registrar', [EntidadesController::class, 'registrar_entidad'])
        ->name('admin.entidades.registrar');

    // Detalle
    Route::get('/administrador/entidades/detalle/{id}', [EntidadesController::class, 'detalle_entidad'])
        ->name('admin.entidades.detalle');

    // Modificar (se mantiene POST como en tu controlador actual)
    Route::post('/administrador/entidades/modificar', [EntidadesController::class, 'modificar_entidad'])
        ->name('admin.entidades.modificar');

    // Eliminar (DELETE lógico)
    Route::delete('/administrador/entidades/eliminar/{id}', [EntidadesController::class, 'eliminar_entidad'])
        ->name('admin.entidades.eliminar');

    // Checks de similitud
    Route::post('/administrador/entidades/check', [EntidadesController::class, 'checkEntidad'])
        ->name('admin.entidades.check');

    Route::post('/administrador/entidades/check-mod', [EntidadesController::class, 'checkEntidadMod'])
        ->name('admin.entidades.check.mod');


    // Opciones para selects dependientes en el tab de OBLIGACIONES POR ENTIDAD
    Route::get('/administrador/entidades/options', [EntidadesController::class, 'options'])
    ->name('admin.entidades.options');



    /*---------------------------------------------------------
                   
                 MODULO OBLIGACIONES LEGALES
             SUBMODULO MANTENIMIENTO DE OBLIGACIONES

    ----------------------------------------------------------*/

    // Vista
    Route::get('/administrador/maestro_obligaciones', [ObligacionesController::class, 'maestro_obligaciones'])
        ->name('admin.maestro_obligaciones');

    // Datatable
    Route::get('/administrador/obtener_listado_obligaciones', [ObligacionesController::class, 'obtener_listado_obligaciones'])
        ->name('admin.obtener_listado_obligaciones');

    // Crear
    Route::post('/administrador/registrar_obligacion', [ObligacionesController::class, 'registrar_obligacion'])
        ->name('admin.registrar_obligacion');

    // Eliminar (DELETE)
    Route::delete('/administrador/obligacion/eliminar/{id}', [ObligacionesController::class, 'eliminar_obligacion'])
        ->name('admin.eliminar_obligacion');

    // Detalle (editar)
    Route::get('/administrador/obligacion/detalle/{id}', [ObligacionesController::class, 'detalle_obligacion'])
        ->name('admin.detalle_obligacion');

    // Modificar
    Route::post('/administrador/obligacion/modificar_obligacion', [ObligacionesController::class, 'modificar_obligacion'])
        ->name('admin.modificar_obligacion');


    // Checks de similitud
    Route::post('/administrador/obligaciones/check', [ObligacionesController::class, 'checkObligacion'])
        ->name('admin.obligaciones.check');




    /*---------------------------------------------------------
                   
                    MODULO OBLIGACIONES LEGALES
                SUBMODULO OBLIGACIONES POR ENTIDAD
    ----------------------------------------------------------*/

    // Vista principal de OBLIGACIONES POR ENTIDAD (antes renderizaba otro blade)
    Route::get('/administrador/entidades_obligaciones', function () {
        return redirect()->route('admin.obligaciones_legales.index', ['tab' => 'obligaciones']);
    })->name('admin.entidades_obligaciones');

    //Manejo de Obligaciones por Entidad
    Route::get('/administrador/entidades_obligaciones', [ObligacionesEntidadController::class, 'entidades_obligaciones'])->name('admin.entidades_obligaciones');
    Route::get('/administrador/obtener_listado_obligaciones_por_entidad', [ObligacionesEntidadController::class, 'obtener_listado_obligaciones_por_entidad'])->name('admin.obtener_listado_obligaciones_por_entidad');
    Route::post('/administrador/registrar_obligacion_entidad', [ObligacionesEntidadController::class, 'registrar_obligacion_entidad'])->name('admin.registrar_obligacion_entidad');
    Route::post('/administrador/entidades_obligaciones/eliminar/{id}', [ObligacionesEntidadController::class, 'eliminar_entidad_obligacion'])->name('admin.eliminar_entidad_obligacion');
    Route::get('/administrador/entidad_obligacion/detalle/{id}', [ObligacionesEntidadController::class, 'detalle_entidad_obligacion'])->name('admin.detalle_entidad_obligacion');
    Route::post('/administrador/entidad_obligacion/modificar_entidad_obligacion', [ObligacionesEntidadController::class, 'modificar_entidad_obligacion'])->name('admin.modificar_entidad_obligacion');



    /*---------------------------------------------------------
                   
                       MODULO REPORTES

    ----------------------------------------------------------*/

    //Reportes
    Route::get('/administrador/reportes/reporte_socios_camara', [ReportesController::class, 'reporte_socios_camara'])->name('admin.reporte_socios_camara');
    Route::get('/administrador/obtener_listado_socios_camaras', [ReportesController::class, 'obtener_listado_socios_camaras'])->name('admin.obtener_listado_socios_camaras');
    Route::get('/administrador/reportes/exportar_excel_socios_por_camara', [ReportesController::class, 'exportar_excel_socios_por_camara'])->name('admin.exportar_excel_socios_por_camara');
    Route::get('/administrador/reportes/exportar_pdf_socios_por_camara', [ReportesController::class, 'exportar_pdf_socios_por_camara'])->name('admin.exportar_pdf_socios_por_camara');




    //Maestro de Obligaciones de Socios
    Route::get('/administrador/obligaciones_socio', [SocioObligacionController::class, 'obligaciones_socio'])->name('admin.obligaciones_socio');
    Route::get('/administrador/obligaciones_socio/index', [SocioObligacionController::class, 'index'])->name('admin.obtener_listado_obligaciones_socio');
    Route::post('/administrador/obligacion_socio/registrar_obligacion_socio', [SocioObligacionController::class, 'store'])->name('admin.registrar_obligacion_socio');
    Route::post('/administrador/obligacion_socio/modificar', [SocioObligacionController::class, 'update'])->name('admin.modificar_obligacion_socio');
    Route::post('/administrador/obligacion_socio/eliminar/{id}', [SocioObligacionController::class, 'eliminarObligacionSocio'])->name('admin.eliminar_obligacion_socio');
    Route::get('/administrador/obligaciones_socio/entidades', [SocioObligacionController::class, 'getEntidadesObligaciones'])->name('admin.obtener_entidades');












    Route::post('/administrador/check-obligacion', [ObligacionesController::class, 'checkObligacion'])->name('admin.check_obligacion');
    Route::post('/administrador/check-entidad', [EntidadesController::class, 'checkEntidad'])->name('admin.check_entidad');
    Route::post('/administrador/check-entidad-modificar', [EntidadesController::class, 'checkEntidadMod'])->name('admin.check_entidad_modificar');


     /*---------------------------------------------------------
                   
                       MODULO APLICACIÓN

    ----------------------------------------------------------*/


    //Manejo de Negocios
    Route::get('/administrador/aplicacion/negocios', [AplicacionController::class, 'negocios'])->middleware('auth')->name('admin.aplicacion_negocios');
    Route::post('/administrador/aplicacion/negocios', [AplicacionController::class, 'guardarNegocio'])->middleware('auth')->name('admin.aplicacion_negocios.store');
    Route::get('/administrador/aplicacion/negocios/{negocio}/editar', [AplicacionController::class, 'editarNegocio'])->middleware('auth')->name('admin.aplicacion_negocios.edit');
    Route::put('/administrador/aplicacion/negocios/{negocio}', [AplicacionController::class, 'actualizarNegocio'])->middleware('auth')->name('admin.aplicacion_negocios.update');
    Route::patch('/administrador/aplicacion/negocios/{negocio}/estado', [AplicacionController::class, 'cambiarEstadoNegocio'])->middleware('auth')->name('admin.aplicacion_negocios.estado');
    
    //Manejo de Negocios - Sucursales
    Route::get('/administrador/aplicacion/negocios/{negocio}/sucursales/{sucursal}/editar', [AplicacionController::class, 'editarSucursal'])->middleware('auth')->name('admin.aplicacion_negocios.sucursales.editar');
    Route::get('/administrador/aplicacion/negocios/{negocio}/sucursales', [AplicacionController::class, 'sucursales'])->middleware('auth')->name('admin.aplicacion_negocios.sucursales');
    Route::post('/administrador/aplicacion/negocios/{negocio}/sucursales', [AplicacionController::class, 'guardarSucursal'])->middleware('auth')->name('admin.aplicacion_negocios.sucursales.store');
    Route::patch('/administrador/aplicacion/negocios/{negocio}/sucursales/{sucursal}/estado', [AplicacionController::class, 'cambiarEstadoSucursal'])->middleware('auth')->name('admin.aplicacion_negocios.sucursales.estado');
    Route::put('/administrador/aplicacion/negocios/{negocio}/sucursales/{sucursal}', [AplicacionController::class, 'actualizarSucursal'])->middleware('auth')->name('admin.aplicacion_negocios.sucursales.update');

    //Manejo de Negocios - Beneficios
    Route::post('/administrador/aplicacion/negocios/{negocio}/beneficios', [\App\Http\Controllers\Administrador\BeneficioController::class, 'store'])->middleware('auth')->name('admin.aplicacion_negocios.beneficios.store');
    Route::get('/administrador/aplicacion/negocios/{negocio}/beneficios/{beneficio}/edit', [\App\Http\Controllers\Administrador\BeneficioController::class, 'edit'])->middleware('auth')->name('admin.aplicacion_negocios.beneficios.edit');
    Route::put('/administrador/aplicacion/negocios/{negocio}/beneficios/{beneficio}', [\App\Http\Controllers\Administrador\BeneficioController::class, 'update'])->middleware('auth')->name('admin.aplicacion_negocios.beneficios.update');
    
    //Manejo de Banners
    Route::get('/administrador/aplicacion/banners', [AplicacionController::class, 'banners'])->middleware('auth')->name('admin.aplicacion_banners');
    Route::post('/administrador/aplicacion/banners', [AplicacionController::class, 'guardarBanner'])->middleware('auth')->name('admin.aplicacion_banners.store');
    Route::put('/administrador/aplicacion/banners/{banner}', [AplicacionController::class, 'actualizarBanner'])->middleware('auth')->name('admin.aplicacion_banners.update');
    Route::patch('/administrador/aplicacion/banners/{banner}/estado', [AplicacionController::class, 'cambiarEstadoBanner'])->middleware('auth')->name('admin.aplicacion_banners.estado');

    //Manejo de Noticias
    Route::get('/administrador/aplicacion/noticias', [AplicacionController::class, 'noticias'])->middleware('auth')->name('admin.aplicacion_noticias');
    Route::post('/administrador/aplicacion/noticias', [AplicacionController::class, 'guardarNoticia'])->middleware('auth')->name('admin.aplicacion_noticias.store');
    Route::put('/administrador/aplicacion/noticias/{noticia}', [AplicacionController::class, 'actualizarNoticia'])->middleware('auth')->name('admin.aplicacion_noticias.update');
    Route::patch('/administrador/aplicacion/noticias/{noticia}/estado', [AplicacionController::class, 'cambiarEstadoNoticia'])->middleware('auth')->name('admin.aplicacion_noticias.estado');

    //Manejo de Categorías
    Route::get('/administrador/aplicacion/categorias', [AplicacionController::class, 'categorias'])->middleware('auth')->name('admin.aplicacion_categorias');
    Route::post('/administrador/aplicacion/categorias', [AplicacionController::class, 'guardarCategoria'])->middleware('auth')->name('admin.aplicacion_categorias.store');
    Route::patch('/administrador/aplicacion/categorias/{categoria}/estado', [AplicacionController::class, 'actualizarEstado'])
        ->middleware('auth')
        ->name('admin.aplicacion_categorias.estado');

    /*---------------------------------------------------------
                   
                       MODULO PARÁMETROS

    ----------------------------------------------------------*/
    //Manejo de Cargos
    Route::get('/cargo', [ParametrosController::class, 'index'])->name('admin.parametros_cargos');
    Route::post('/cargo', [ParametrosController::class, 'store'])->name('admin.parametros_cargos_store');
    Route::put('/cargo/{cargo}', [ParametrosController::class, 'update'])->name('admin.parametros_cargos_update');
    Route::delete('/cargo/{cargo}', [ParametrosController::class, 'destroy'])->name('admin.parametros_cargos_destroy');
    
    //Manejo de Tipos de Institución
    Route::get('/tipos-institucion', [TipoInstitucionController::class, 'index'])->name('admin.parametros_tipos_institucion');
    Route::post('/tipos-institucion', [TipoInstitucionController::class, 'store'])->name('admin.parametros_tipos_institucion_store');
    Route::put('/tipos-institucion/{tipo}', [TipoInstitucionController::class, 'update'])->name('admin.parametros_tipos_institucion_update');
    Route::delete('/tipos-institucion/{tipo}', [TipoInstitucionController::class, 'destroy'])->name('admin.parametros_tipos_institucion_destroy');
});


require __DIR__ . '/auth.php';
