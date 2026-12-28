<?php
use App\Http\Controllers\Admin\LugarController;
use App\Http\Controllers\Admin\OrganizacionController;
use App\Http\Controllers\Admin\PanelController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ZonaController;
use App\Http\Controllers\Cuenta\AvisoController;
use App\Http\Controllers\Cuenta\CuentaController;
use App\Http\Controllers\Cuenta\FotoController;
use App\Http\Controllers\Cuenta\InvitacionController;
use App\Http\Controllers\Formacion\CertificadoController;
use App\Http\Controllers\Formacion\FormacionController;
use App\Http\Controllers\Operativo\ActividadController;
use App\Http\Controllers\Operativo\ComparacionController;
use App\Http\Controllers\Operativo\DashboardController;
use App\Http\Controllers\Operativo\EvaluacionConcentracionController;
use App\Http\Controllers\Operativo\EvaluacionFetController;
use App\Http\Controllers\Operativo\EvaluacionFitController;
use App\Http\Controllers\Operativo\EvaluacionIrritacionController;
use App\Http\Controllers\Operativo\EvaluacionPaisajeController;
use App\Http\Controllers\Operativo\EvaluacionPercepcionController;
use App\Http\Controllers\Operativo\EvaluacionPotencialidadController;
use App\Http\Controllers\Operativo\EvaluacionProductoController;
use App\Http\Controllers\Operativo\EvaluacionValoracionTerritorialController;
use App\Http\Controllers\Operativo\FichaZonaController;
use App\Http\Controllers\Operativo\FrecuentacionController;
use App\Http\Controllers\Operativo\InventarioController;
use App\Http\Controllers\Operativo\InvolucradosController;
use App\Http\Controllers\Operativo\MiEquipoController;
use App\Http\Controllers\Operativo\ProductoController;
use App\Http\Controllers\Operativo\TareaController;
use App\Http\Controllers\Operativo\ValidacionController;
use App\Http\Controllers\Operativo\VttController;
use App\Http\Controllers\Operativo\ZonaPanelController;
use App\Http\Controllers\Plataforma\ClienteController;
use App\Http\Controllers\Plataforma\CursoController;
use App\Http\Controllers\Plataforma\DocumentoController;
use App\Http\Controllers\Plataforma\FormacionController as PlataformaFormacionController;
use App\Http\Controllers\Plataforma\InicioController;
use App\Http\Controllers\Plataforma\LicenciaController;
use App\Matrices\Producto\Catalogo;
use App\Matrices\Registro;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => view('index'));

// Reparte según el rol, con el mismo predicado que usa el middleware IsAdmin.
// Antes comparaba role_id con un 1 literal: una segunda definición de «es
// admin», suelta en las rutas, que podía contradecir a la del modelo sin que
// nada lo detectara.
Route::get('/dashboard', function () {
    // El aviso de la petición anterior es para la pantalla de destino.
    session()->reflash();

    return redirect()->route(match (true) {
        Auth::user()->esSuperadmin() => 'plataforma.inicio',
        Auth::user()->esAdmin()      => 'admin.dashboard',
        default                      => 'operativo.dashboard',
    });
})->middleware(['auth', 'verified'])->name('dashboard');

Route::view('/terminos', 'legal.terminos')->name('terminos');
Route::view('/privacidad', 'legal.privacidad')->name('privacidad');

// Pública: quien recibe un certificado en papel no tiene cuenta.
Route::get('/certificado', [CertificadoController::class, 'ver'])->middleware('throttle:certificado')->name('certificado.ver');

// ── INVITACIONES Y CUENTA ────────────────────────────────────────────────────
Route::get('/invitacion/{token}',  [InvitacionController::class, 'ver'])->middleware('throttle:invitacion')->name('invitacion.ver');
Route::post('/invitacion/{token}', [InvitacionController::class, 'aceptar'])->middleware('throttle:invitacion')->name('invitacion.aceptar');

Route::middleware('auth')->group(function () {
    Route::post('/invitaciones/{invitacion}/reenviar', [InvitacionController::class, 'reenviar'])->middleware('throttle:invitar')->name('invitaciones.reenviar');
    Route::patch('/invitaciones/{invitacion}/anular',  [InvitacionController::class, 'anular'])->name('invitaciones.anular');

    Route::get('/completar-datos',  [CuentaController::class, 'completar'])->name('cuenta.completar');
    Route::post('/completar-datos', [CuentaController::class, 'guardarCompletar'])->name('cuenta.completar.guardar');

    // Sin DELETE: las cuentas las borra el admin, que no puede borrarse a sí mismo.
    Route::get('/avisos',         [AvisoController::class, 'index'])->name('avisos.index');
    Route::get('/avisos/{aviso}', [AvisoController::class, 'abrir'])->name('avisos.abrir');
    Route::patch('/avisos',       [AvisoController::class, 'leerTodos'])->name('avisos.leer');

    Route::patch('/profile/avisos',   [AvisoController::class, 'preferencias'])->name('cuenta.avisos');
    Route::post('/profile/foto',      [FotoController::class, 'store'])->middleware('throttle:cuenta')->name('cuenta.foto');
    Route::delete('/profile/foto',    [FotoController::class, 'destroy'])->name('cuenta.foto.quitar');
    Route::get('/profile',            [CuentaController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile',          [CuentaController::class, 'update'])->name('profile.update');
    Route::post('/profile/correo',    [CuentaController::class, 'correo'])->middleware('throttle:cuenta')->name('cuenta.correo');
    Route::get('/profile/correo/{huella}', [CuentaController::class, 'confirmarCorreo'])->middleware('signed')->name('cuenta.correo.confirmar');
    Route::post('/profile/sesiones',  [CuentaController::class, 'cerrarSesiones'])->middleware('throttle:cuenta')->name('cuenta.sesiones');
    Route::post('/profile/respaldo',  [CuentaController::class, 'respaldo'])->middleware('throttle:cuenta')->name('cuenta.respaldo');
});

// ── FORMACIÓN ────────────────────────────────────────────────────────────────
Route::middleware('auth')->prefix('formacion')->name('formacion.')->group(function () {
    Route::get('/',                        [FormacionController::class, 'index'])->name('index');
    Route::get('/guia/{rol}',              [FormacionController::class, 'guia'])->name('guia');
    Route::get('/manual/{matriz}.pdf',     [FormacionController::class, 'manual'])->name('manual');
    Route::get('/ficha/{matriz}.pdf',      [FormacionController::class, 'ficha'])->name('ficha');
    Route::get('/documentos/{documento}',  [FormacionController::class, 'documento'])->name('documento');
    Route::get('/cursos/{curso}',          [FormacionController::class, 'curso'])->name('curso');
    Route::put('/cursos/{curso}/personas', [FormacionController::class, 'inscribir'])->name('inscribir');
    Route::get('/certificados/{certificado}.pdf', [CertificadoController::class, 'descargar'])->name('certificado');
    Route::post('/tutorias',               [FormacionController::class, 'tutoria'])->middleware('throttle:tutoria')->name('tutoria');
});

// ── PLATAFORMA (nuestro equipo) ──────────────────────────────────────────────
Route::middleware(['auth', 'superadmin'])->prefix('plataforma')->name('plataforma.')->group(function () {
    Route::get('/', [InicioController::class, 'index'])->name('inicio');

    // Sin destroy: un cliente se suspende, nunca se borra con sus datos.
    Route::resource('clientes', ClienteController::class)->except('destroy')->parameters(['clientes' => 'cliente']);
    Route::patch('clientes/{cliente}/estado', [ClienteController::class, 'estado'])->name('clientes.estado');
    Route::get('clientes/{cliente}/licencia', [LicenciaController::class, 'edit'])->name('clientes.licencia');
    Route::put('clientes/{cliente}/licencia', [LicenciaController::class, 'update'])->name('clientes.licencia.guardar');
    Route::post('clientes/{cliente}/invitaciones', [InvitacionController::class, 'administrador'])->middleware('throttle:invitar')->name('clientes.invitar');

    Route::get('formacion',                        [PlataformaFormacionController::class, 'index'])->name('formacion');
    Route::patch('tutorias/{tutoria}',             [PlataformaFormacionController::class, 'atender'])->name('tutorias.atender');
    Route::post('documentos',                      [DocumentoController::class, 'store'])->name('documentos.store');
    Route::delete('documentos/{documento}',        [DocumentoController::class, 'destroy'])->name('documentos.destroy');
    Route::resource('cursos', CursoController::class)->except('index')->parameters(['cursos' => 'curso']);
    Route::put('cursos/{curso}/asistencia',        [CursoController::class, 'asistencia'])->name('cursos.asistencia');
    Route::post('cursos/{curso}/certificados',     [CursoController::class, 'certificar'])->name('cursos.certificar');
    Route::patch('certificados/{certificado}/anular', [CertificadoController::class, 'anular'])->name('certificados.anular');
});

// ── ADMIN ────────────────────────────────────────────────────────────────────
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [PanelController::class, 'index'])->name('dashboard');

    // Sin show: ningún controlador lo tiene, y registrarlo convertía la
    // dirección escrita a mano en un 500.
    // Las cuentas nacen de una invitación, no aquí.
    Route::resource('users',   UserController::class)->except(['show', 'create', 'store']);
    Route::post('invitaciones', [InvitacionController::class, 'jefe'])->middleware('throttle:invitar')->name('invitaciones.jefe');
    Route::resource('lugares', LugarController::class)->except('show');
    Route::resource('zonas',   ZonaController::class)->except('show');

    Route::get('organizacion',             [OrganizacionController::class, 'show'])->name('organizacion');
    Route::post('organizacion/soporte',    [OrganizacionController::class, 'abrirSoporte'])->name('soporte.abrir');
    Route::patch('organizacion/soporte',   [OrganizacionController::class, 'cerrarSoporte'])->name('soporte.cerrar');
});

// ── OPERATIVO ─────────────────────────────────────────────────────────────────
Route::middleware(['auth', 'personal'])->group(function () {

    Route::get('/mis-zonas', [DashboardController::class, 'index'])->name('operativo.dashboard');

    Route::get('/comparar',      [ComparacionController::class, 'index'])->name('operativo.comparar');
    Route::get('/comparar.xlsx', [ComparacionController::class, 'excel'])->name('operativo.comparar.excel');

    Route::get('/actividad',   [ActividadController::class, 'index'])->name('actividad.index');
    Route::get('/por-validar', [ValidacionController::class, 'index'])->name('validaciones.index');

    Route::get('/mi-equipo',                  [MiEquipoController::class, 'index'])->name('mi-equipo.index');
    Route::post('/mi-equipo/{zona}',          [MiEquipoController::class, 'store'])->name('mi-equipo.store');
    Route::post('/mi-equipo/{zona}/invitaciones', [InvitacionController::class, 'equipo'])->middleware('throttle:invitar')->name('mi-equipo.invitar');
    Route::delete('/mi-equipo/{zona}/{user}', [MiEquipoController::class, 'destroy'])->name('mi-equipo.destroy');

    Route::get('/api/categorias/{id}/hijos', [InventarioController::class, 'subcategorias']);

    Route::prefix('operativo/zona/{zona}')->middleware(['zona', 'licenciada'])->name('operativo.')->group(function () {

        Route::get('/', [ZonaPanelController::class, 'show'])->name('zona.panel');
        Route::get('/ficha.pdf',       [FichaZonaController::class, 'descargar'])->name('zona.ficha');
        Route::get('/resultados.xlsx', [FichaZonaController::class, 'excel'])->name('zona.excel');

        Route::post('/validacion/{matriz}/{evaluacion?}', [ValidacionController::class, 'pedir'])
            ->whereIn('matriz', [...array_keys(Registro::matrices()), ...array_keys(Catalogo::ENTRADAS)])->where('evaluacion', '[0-9]{1,18}')
            ->middleware('throttle:validacion')->name('validacion.pedir');
        Route::patch('/solicitudes/{solicitud}/retirar',  [ValidacionController::class, 'retirar'])->name('validacion.retirar');
        Route::patch('/solicitudes/{solicitud}/validar',  [ValidacionController::class, 'validar'])->name('validacion.validar');
        Route::patch('/solicitudes/{solicitud}/devolver', [ValidacionController::class, 'devolver'])->name('validacion.devolver');

        Route::get('/tareas',  [TareaController::class, 'index'])->name('tareas.index');
        Route::post('/tareas', [TareaController::class, 'store'])->name('tareas.store');

        Route::resource('inventarios', InventarioController::class);

        Route::get('/evaluacion-fit',             [EvaluacionFitController::class, 'edit'])->name('evaluacion_fit.edit');
        Route::post('/evaluacion-fit',            [EvaluacionFitController::class, 'update'])->name('evaluacion_fit.update');
        Route::get('/evaluacion-fit/ponderacion', [EvaluacionFitController::class, 'ponderacion'])->name('evaluacion_fit.ponderacion');

        Route::get('/evaluacion-fet',             [EvaluacionFetController::class, 'edit'])->name('evaluacion_fet.edit');
        Route::post('/evaluacion-fet',            [EvaluacionFetController::class, 'update'])->name('evaluacion_fet.update');
        Route::get('/evaluacion-fet/ponderacion', [EvaluacionFetController::class, 'ponderacion'])->name('evaluacion_fet.ponderacion');

        Route::get('/resultado-vtt', [VttController::class, 'resultadoFinal'])->name('vtt.final');

        // Potencialidad
        Route::get('/evaluacion-potencialidad',           [EvaluacionPotencialidadController::class, 'edit'])->name('evaluacion_potencialidad.edit');
        Route::post('/evaluacion-potencialidad',          [EvaluacionPotencialidadController::class, 'update'])->name('evaluacion_potencialidad.update');
        Route::post('/evaluacion-potencialidad/reconfigurar', [EvaluacionPotencialidadController::class, 'reconfigurarCampos'])->name('evaluacion_potencialidad.reconfigurar');
        Route::get('/evaluacion-potencialidad/resultados',[EvaluacionPotencialidadController::class, 'ponderacion'])->name('evaluacion_potencialidad.ponderacion');

        // Matriz de Percepción de la Localidad
        Route::get('/evaluacion-percepcion',             [EvaluacionPercepcionController::class, 'edit'])->name('evaluacion_percepcion.edit');
        Route::post('/evaluacion-percepcion',            [EvaluacionPercepcionController::class, 'update'])->name('evaluacion_percepcion.update');
        Route::get('/evaluacion-percepcion/resultados',  [EvaluacionPercepcionController::class, 'ponderacion'])->name('evaluacion_percepcion.ponderacion');

        // Matriz de Análisis y Valoración del Paisaje
        Route::get('/paisaje',            [EvaluacionPaisajeController::class, 'edit'])->name('evaluacion_paisaje.edit');
        Route::post('/paisaje',           [EvaluacionPaisajeController::class, 'update'])->name('evaluacion_paisaje.update');
        Route::get('/paisaje/resultados', [EvaluacionPaisajeController::class, 'ponderacion'])->name('evaluacion_paisaje.ponderacion');

        // Matriz de Valoración Territorial
        Route::get('/valoracion-territorial',            [EvaluacionValoracionTerritorialController::class, 'edit'])->name('evaluacion_valoracion_territorial.edit');
        Route::post('/valoracion-territorial',           [EvaluacionValoracionTerritorialController::class, 'update'])->name('evaluacion_valoracion_territorial.update');
        Route::get('/valoracion-territorial/resultados', [EvaluacionValoracionTerritorialController::class, 'ponderacion'])->name('evaluacion_valoracion_territorial.ponderacion');

        // Índice de Irritación Turística
        Route::get('/irritacion',            [EvaluacionIrritacionController::class, 'edit'])->name('evaluacion_irritacion.edit');
        Route::post('/irritacion',           [EvaluacionIrritacionController::class, 'update'])->name('evaluacion_irritacion.update');
        Route::get('/irritacion/resultados', [EvaluacionIrritacionController::class, 'ponderacion'])->name('evaluacion_irritacion.ponderacion');

        // Índice de Concentración Turística
        Route::get('/concentracion',            [EvaluacionConcentracionController::class, 'edit'])->name('evaluacion_concentracion.edit');
        Route::post('/concentracion',           [EvaluacionConcentracionController::class, 'update'])->name('evaluacion_concentracion.update');
        Route::get('/concentracion/resultados', [EvaluacionConcentracionController::class, 'ponderacion'])->name('evaluacion_concentracion.ponderacion');

        // Matriz de Involucrados Turísticos Territoriales
        //
        // 'nuevo', 'validar' y 'resultados' van ANTES que '{actor}/editar':
        // con {actor} declarada primero, una petición a /involucrados/validar
        // encajaría en ese patrón con actor='validar' y nunca llegaría a la
        // ruta pensada para validar. Laravel resuelve por orden de
        // declaración, no por especificidad.
        Route::get('/involucrados',                 [InvolucradosController::class, 'index'])->name('involucrados.index');
        Route::get('/involucrados/nuevo',           [InvolucradosController::class, 'create'])->name('involucrados.create');
        Route::post('/involucrados',                [InvolucradosController::class, 'store'])->name('involucrados.store');
        Route::post('/involucrados/validar',        [InvolucradosController::class, 'validar'])->name('involucrados.validar');
        Route::get('/involucrados/resultados',      [InvolucradosController::class, 'resultados'])->name('involucrados.resultados');
        Route::get('/involucrados/{actor}/editar',  [InvolucradosController::class, 'edit'])->name('involucrados.edit');
        Route::put('/involucrados/{actor}',         [InvolucradosController::class, 'update'])->name('involucrados.update');
        Route::delete('/involucrados/{actor}',      [InvolucradosController::class, 'destroy'])->name('involucrados.destroy');

        // Índice Espacial de Frecuentación Turística
        //
        // Mismo cuidado de orden que Involucrados: los segmentos fijos
        // ('nuevo', 'superficie', 'validar', 'resultados') van ANTES que
        // '{sitio}/editar', o una petición a /frecuentacion/validar
        // encajaría en ese patrón con sitio='validar'.
        Route::get('/frecuentacion',                [FrecuentacionController::class, 'index'])->name('frecuentacion.index');
        Route::get('/frecuentacion/nuevo',           [FrecuentacionController::class, 'create'])->name('frecuentacion.create');
        Route::post('/frecuentacion',                [FrecuentacionController::class, 'store'])->name('frecuentacion.store');
        Route::post('/frecuentacion/superficie',     [FrecuentacionController::class, 'actualizarSuperficie'])->name('frecuentacion.superficie');
        Route::post('/frecuentacion/validar',        [FrecuentacionController::class, 'validar'])->name('frecuentacion.validar');
        Route::get('/frecuentacion/resultados',      [FrecuentacionController::class, 'resultados'])->name('frecuentacion.resultados');
        Route::get('/frecuentacion/{sitio}/editar',  [FrecuentacionController::class, 'edit'])->name('frecuentacion.edit');
        Route::put('/frecuentacion/{sitio}',         [FrecuentacionController::class, 'update'])->name('frecuentacion.update');
        Route::delete('/frecuentacion/{sitio}',      [FrecuentacionController::class, 'destroy'])->name('frecuentacion.destroy');

        // ── Módulo Producto ──────────────────────────────────────────────────
        // Todas las matrices comparten rutas. Las que admiten varias por zona
        // añaden el id de la evaluación; sin él, su dirección es la lista.
        Route::get('/producto',           [ProductoController::class, 'show'])->name('producto.panel');
        Route::get('/producto/ficha.pdf', [ProductoController::class, 'ficha'])->name('producto.ficha');

        Route::prefix('producto/{matriz}')->whereIn('matriz', array_keys(Catalogo::ENTRADAS))->group(function () {
            Route::get('/',           [EvaluacionProductoController::class, 'edit'])->name('producto.matriz.edit');
            Route::post('/',          [EvaluacionProductoController::class, 'update'])->name('producto.matriz.update');
            Route::get('/resultados', [EvaluacionProductoController::class, 'resultados'])->name('producto.matriz.resultados');

            // Hasta 18 cifras: con más, PostgreSQL se sale de bigint y da un 500.
            Route::prefix('{evaluacion}')->where(['evaluacion' => '[0-9]{1,18}'])->group(function () {
                Route::get('/',           [EvaluacionProductoController::class, 'edit'])->name('producto.evaluacion.edit');
                Route::post('/',          [EvaluacionProductoController::class, 'update'])->name('producto.evaluacion.update');
                Route::delete('/',        [EvaluacionProductoController::class, 'destroy'])->name('producto.evaluacion.destroy');
                Route::get('/resultados', [EvaluacionProductoController::class, 'resultados'])->name('producto.evaluacion.resultados');
            });
        });
    });
});

require __DIR__ . '/auth.php';
