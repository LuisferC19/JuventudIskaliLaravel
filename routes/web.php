<?php

use App\Http\Controllers\ActividadController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BeneficiarioController;
use App\Http\Controllers\CampanaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonacionController;
use App\Http\Controllers\DonadorController;
use App\Http\Controllers\DonadorPortalController;
use App\Http\Controllers\EntregaController;
use App\Http\Controllers\GamificacionController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\PortalDonadorController;
use App\Http\Controllers\PortalVoluntarioController;
use App\Http\Controllers\ReconocimientoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RespaldoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VerificarDiplomaController;
use App\Http\Controllers\VoluntarioController;
use App\Http\Controllers\Cms\BannerController;
use App\Http\Controllers\Cms\PublicacionController;
use App\Http\Controllers\Cms\PuntoAcopioController;
use App\Http\Controllers\Cms\AliadoController;
use App\Http\Controllers\Cms\AjusteController;
use App\Http\Controllers\Cms\EjeController;
use App\Http\Controllers\Cms\HitoController;
use App\Http\Controllers\LandingController;
use App\Services\CmsService;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('landing');
Route::get('/invitacion/donador/{token}', [DonadorController::class, 'invitacion'])->name('donador.invitacion');
Route::post('/invitacion/donador/{token}', [DonadorController::class, 'aceptarInvitacion'])->name('donador.invitacion.aceptar');
Route::get('/ui', function () {
    abort_unless(app()->environment('local') || config('app.debug'), 404);
    return view('ui.galeria');
})->name('ui.gallery');

Route::get('/aviso-de-privacidad', function (CmsService $cms) {
    $ajustes = $cms->ajustes(['sitio_titulo','efectos_activo','efectos_estacion']);
    $ajustes['sitio_titulo'] = trim((string) $ajustes['sitio_titulo']) ?: 'Colectivo Juventud Iskali';
    return view('landing.privacidad', [
        'texto' => $cms->ajuste('aviso_privacidad', ''),
        'ajustes' => $ajustes,
    ]);
})->name('aviso.privacidad');

Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])
    ->middleware('throttle:20,1')
    ->name('login.authenticate');
Route::get('/registro', [AuthController::class, 'registro'])->name('registro');
Route::post('/registro', [AuthController::class, 'crearCuenta'])->name('registro.store');
Route::post('/registro/codigo', [AuthController::class, 'verificarCorreoRegistro'])
    ->middleware('throttle:10,1')
    ->name('registro.codigo');
Route::post('/registro/codigo/reenviar', [AuthController::class, 'reenviarCodigoRegistro'])
    ->middleware('throttle:10,1')
    ->name('registro.codigo.reenviar');
Route::get('/recuperar-password', [AuthController::class, 'recuperarPassword'])->name('recuperar_password');
Route::post('/recuperar-password', [AuthController::class, 'solicitarRecuperacion'])
    ->name('recuperar_password.store');
Route::post('/recuperar-password/codigo', [AuthController::class, 'verificarCodigo'])->name('recuperar_password.code');
Route::get('/recuperar-password/nueva', [AuthController::class, 'formularioRestablecer'])->name('recuperar_password.reset');
Route::post('/recuperar-password/nueva', [AuthController::class, 'restablecerContrasena'])->name('recuperar_password.update');
Route::get('/verificar/{folio}', VerificarDiplomaController::class)
    ->middleware('throttle:30,1')
    ->name('verificar.diploma');

Route::middleware(['auth', \App\Http\Middleware\RegistrarUsuarioEnBitacora::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/mi-portal', [DonadorPortalController::class, 'index'])->name('donador.portal');
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permiso:dashboard,ver')->name('dashboard');
    Route::get('/notificaciones', [NotificacionController::class, 'index'])->middleware('permiso:notificaciones,ver')->name('notificaciones.index');
    Route::get('/notificaciones/recientes', [NotificacionController::class, 'recientes'])->middleware('permiso:notificaciones,ver')->name('notificaciones.recientes');
    Route::post('/notificaciones/{notificacion}/leer', [NotificacionController::class, 'marcarLeida'])->middleware('permiso:notificaciones,editar')->name('notificaciones.leer');
    Route::post('/notificaciones/leer-todas', [NotificacionController::class, 'marcarTodasLeidas'])->middleware('permiso:notificaciones,editar')->name('notificaciones.leer-todas');
    Route::get('/reportes', [ReporteController::class, 'index'])->middleware('permiso:reportes,ver')->name('reportes.index');
    Route::get('/reportes/generar', [ReporteController::class, 'generar'])->middleware('permiso:reportes,ver')->name('reportes.generar');
    Route::get('/portal/donador', [PortalDonadorController::class, 'index'])->middleware('permiso:donations.view_own')->name('portal.donador');
    Route::get('/portal/voluntario', [PortalVoluntarioController::class, 'index'])->middleware('permiso:points.view')->name('portal.voluntario');
    Route::get('/portal/voluntario/actividades', [PortalVoluntarioController::class, 'actividades'])->middleware('permiso:events.subscribe')->name('portal.actividades');
    Route::post('/portal/voluntario/actividades/{actividad}/inscribir', [PortalVoluntarioController::class, 'inscribir'])->middleware('permiso:events.subscribe')->name('portal.inscribir');
    Route::delete('/portal/voluntario/actividades/{actividad}/inscripcion', [PortalVoluntarioController::class, 'cancelarInscripcion'])->middleware('permiso:events.subscribe')->name('portal.desinscribir');
    Route::get('/portal/voluntario/credencial/{actividad}', [PortalVoluntarioController::class, 'credencial'])->middleware('permiso:qr.generate')->name('portal.credencial');
    Route::get('/portal/voluntario/tarjeta-cumpleanos', [PortalVoluntarioController::class, 'tarjeta'])->middleware('permiso:points.view')->name('portal.tarjeta');
    Route::get('/portal/voluntario/premios', [PortalVoluntarioController::class, 'premios'])->middleware('permiso:points.redeem')->name('portal.premios');
    Route::post('/portal/voluntario/premios/{premio}/canjear', [PortalVoluntarioController::class, 'canjear'])->middleware('permiso:points.redeem')->name('portal.canjear');
    Route::get('/portal/voluntario/puntos', [PortalVoluntarioController::class, 'puntos'])->middleware('permiso:points.view')->name('portal.puntos');
    Route::get('/portal/voluntario/campamentos', [PortalVoluntarioController::class, 'campamentos'])->middleware('permiso:points.view')->name('portal.campamentos');
    Route::get('/portal/voluntario/perfil', [PortalVoluntarioController::class, 'perfil'])->middleware('permiso:points.view')->name('portal.perfil');
    Route::put('/portal/voluntario/perfil', [PortalVoluntarioController::class, 'actualizarPerfil'])->middleware('permiso:points.view')->name('portal.perfil.update');
    Route::post('/portal/voluntario/perfil/contrasena', [PortalVoluntarioController::class, 'actualizarContrasena'])->middleware('permiso:points.view')->name('portal.perfil.password');
    Route::get('/donaciones/{donacion}/constancia', [DonacionController::class, 'constancia'])->name('donaciones.constancia');
    Route::get('/respaldos', [RespaldoController::class, 'index'])->middleware('permiso:respaldos,ver')->name('respaldos.index');
    Route::get('/respaldos/{respaldo}/descargar', [RespaldoController::class, 'descargar'])->middleware('permiso:respaldos,ver')->name('respaldos.descargar');
    Route::post('/respaldos/generar', [RespaldoController::class, 'generar'])->middleware('permiso:respaldos,crear')->name('respaldos.generar');
    Route::post('/respaldos/importar', [RespaldoController::class, 'importar'])->middleware('permiso:respaldos,editar')->name('respaldos.importar');
    Route::get('/planning/calendario', [ActividadController::class, 'calendario'])->middleware('permiso:planning,ver')->name('planning.calendario');
    Route::resource('planning', ActividadController::class)->parameters(['planning' => 'actividad'])->except('show');
    Route::get('/planning/{actividad}', [ActividadController::class, 'show'])->whereNumber('actividad')->name('planning.show');
    Route::patch('/planning/{actividad}/estado', [ActividadController::class, 'actualizarEstado'])->middleware('permiso:planning,editar')->name('planning.estado');
    Route::get('/voluntarios', [VoluntarioController::class, 'index'])->middleware('permiso:voluntarios,ver')->name('voluntarios.index');
    Route::get('/voluntarios/create', [VoluntarioController::class, 'create'])->middleware('permiso:voluntarios,crear')->name('voluntarios.create');
    Route::post('/voluntarios', [VoluntarioController::class, 'store'])->middleware('permiso:voluntarios,crear')->name('voluntarios.store');
    Route::get('/voluntarios/{voluntario}/edit', [VoluntarioController::class, 'edit'])->middleware('permiso:voluntarios,editar')->name('voluntarios.edit');
    Route::get('/voluntarios/{voluntario}/tarjeta-cumpleanos', [VoluntarioController::class, 'tarjeta'])->middleware('permiso:voluntarios,ver')->name('voluntarios.tarjeta');
    Route::put('/voluntarios/{voluntario}', [VoluntarioController::class, 'update'])->middleware('permiso:voluntarios,editar')->name('voluntarios.update');
    Route::patch('/voluntarios/{voluntario}/activo', [VoluntarioController::class, 'cambiarActivo'])->middleware('permiso:voluntarios,editar')->name('voluntarios.activo');
    Route::delete('/voluntarios/{voluntario}', [VoluntarioController::class, 'destroy'])->middleware('permiso:voluntarios,eliminar')->name('voluntarios.destroy');
    Route::post('/voluntarios/asignaciones', [VoluntarioController::class, 'storeAsignacion'])->middleware('permiso:voluntarios,crear')->name('voluntarios.asignaciones.store');
    Route::patch('/voluntarios/asignaciones/{asignacion}', [VoluntarioController::class, 'updateAsignacion'])->middleware('permiso:voluntarios,editar')->name('voluntarios.asignaciones.update');
    Route::delete('/voluntarios/asignaciones/{asignacion}', [VoluntarioController::class, 'destroyAsignacion'])->middleware('permiso:voluntarios,eliminar')->name('voluntarios.asignaciones.destroy');
    Route::get('/voluntarios/actividades/{actividad}/asistencia', [VoluntarioController::class, 'asistencia'])->middleware('permiso:voluntarios,ver')->name('voluntarios.asistencia');
    Route::post('/voluntarios/asistencia', [VoluntarioController::class, 'registrarAsistencia'])->middleware('permiso:voluntarios,crear')->name('voluntarios.asistencia.registrar');
    Route::post('/voluntarios/asistencia/pin', [VoluntarioController::class, 'registrarAsistenciaPin'])->middleware('permiso:voluntarios,crear')->name('voluntarios.asistencia.pin');
    Route::post('/voluntarios/qr', [VoluntarioController::class, 'generarQr'])->middleware('permiso:voluntarios,crear')->name('voluntarios.qr.generar');
    Route::post('/voluntarios/actividades/{actividad}/qr', [VoluntarioController::class, 'generarQrActividad'])->middleware('permiso:voluntarios,crear')->name('voluntarios.actividades.qr.generar');
    Route::post('/voluntarios/qr/validar', [VoluntarioController::class, 'validarQr'])->middleware('permiso:voluntarios,editar')->name('voluntarios.qr.validar');
    Route::get('/gamificacion', [GamificacionController::class, 'index'])->middleware('permiso:gamificacion,ver')->name('gamificacion.index');
    Route::post('/reconocimientos', [ReconocimientoController::class, 'store'])->middleware('permiso:reconocimientos,crear')->name('reconocimientos.store');
    Route::post('/reconocimientos/voluntarios', [ReconocimientoController::class, 'storeVoluntario'])->middleware('permiso:gamificacion,crear')->name('reconocimientos.voluntarios.store');
    Route::get('/reconocimientos/{reconocimiento}/pdf', [ReconocimientoController::class, 'descargar'])->middleware('permiso:reconocimientos,ver')->name('reconocimientos.pdf');
    Route::post('/gamificacion/premios', [GamificacionController::class, 'storePremio'])->middleware('permiso:gamificacion,crear')->name('gamificacion.premios.store');
    Route::get('/gamificacion/premios/{premio}', [GamificacionController::class, 'verPremio'])->middleware('permiso:rewards.manage')->name('gamificacion.premios.show');
    Route::post('/gamificacion/premios/{premio}/stock', [GamificacionController::class, 'storeStockPremio'])->middleware('permiso:gamificacion,editar')->name('gamificacion.premios.stock.store');
    Route::put('/gamificacion/premios/{premio}', [GamificacionController::class, 'updatePremio'])->middleware('permiso:gamificacion,editar')->name('gamificacion.premios.update');
    Route::delete('/gamificacion/premios/{premio}', [GamificacionController::class, 'destroyPremio'])->middleware('permiso:gamificacion,eliminar')->name('gamificacion.premios.destroy');
    Route::post('/gamificacion/canjes', [GamificacionController::class, 'storeCanje'])->middleware('permiso:gamificacion,crear')->name('gamificacion.canjes.store');
    Route::patch('/gamificacion/canjes/{canje}/validar', [GamificacionController::class, 'validarCanje'])->middleware('permiso:gamificacion,editar')->name('gamificacion.canjes.validar');
    Route::patch('/gamificacion/canjes/{canje}/entregar', [GamificacionController::class, 'entregarCanje'])->middleware('permiso:rewards.deliver')->name('gamificacion.canjes.entregar');
    Route::patch('/gamificacion/canjes/{canje}/cancelar', [GamificacionController::class, 'cancelarCanje'])->middleware('permiso:gamificacion,editar')->name('gamificacion.canjes.cancelar');
    Route::post('/gamificacion/campamentos', [GamificacionController::class, 'storeCampamento'])->middleware('permiso:camps.manage')->name('gamificacion.campamentos.store');
    Route::put('/gamificacion/campamentos/{campamento}', [GamificacionController::class, 'updateCampamento'])->middleware('permiso:camps.manage')->name('gamificacion.campamentos.update');
    Route::delete('/gamificacion/campamentos/{campamento}', [GamificacionController::class, 'destroyCampamento'])->middleware('permiso:camps.manage')->name('gamificacion.campamentos.destroy');
    Route::post('/gamificacion/penalizaciones', [GamificacionController::class, 'storePenalizacion'])->middleware('permiso:penalties.manage')->name('gamificacion.penalizaciones.store');
    Route::patch('/gamificacion/penalizaciones/{penalizacion}/anular', [GamificacionController::class, 'anularPenalizacion'])->middleware('permiso:penalties.manage')->name('gamificacion.penalizaciones.anular');
    Route::get('/gamificacion/ajustes-puntos/create', [GamificacionController::class, 'crearAjustePuntos'])->middleware('permiso:gamificacion,editar')->name('gamificacion.ajustes.create');
    Route::post('/gamificacion/ajustes-puntos', [GamificacionController::class, 'storeAjustePuntos'])->middleware('permiso:gamificacion,editar')->name('gamificacion.ajustes.store');
    Route::get('/gamificacion/niveles/create', [GamificacionController::class, 'crearNivel'])->middleware('permiso:gamificacion,crear')->name('gamificacion.niveles.create');
    Route::post('/gamificacion/niveles', [GamificacionController::class, 'storeNivel'])->middleware('permiso:gamificacion,crear')->name('gamificacion.niveles.store');
    Route::get('/gamificacion/niveles/{nivel}/edit', [GamificacionController::class, 'editarNivel'])->middleware('permiso:gamificacion,editar')->name('gamificacion.niveles.edit');
    Route::put('/gamificacion/niveles/{nivel}', [GamificacionController::class, 'updateNivel'])->middleware('permiso:gamificacion,editar')->name('gamificacion.niveles.update');
    Route::delete('/gamificacion/niveles/{nivel}', [GamificacionController::class, 'destroyNivel'])->middleware('permiso:gamificacion,eliminar')->name('gamificacion.niveles.destroy');
    Route::get('/gamificacion/insignias/create', [GamificacionController::class, 'crearInsignia'])->middleware('permiso:gamificacion,crear')->name('gamificacion.insignias.create');
    Route::post('/gamificacion/insignias', [GamificacionController::class, 'storeInsignia'])->middleware('permiso:gamificacion,crear')->name('gamificacion.insignias.store');
    Route::get('/gamificacion/insignias/{insignia}/edit', [GamificacionController::class, 'editarInsignia'])->middleware('permiso:gamificacion,editar')->name('gamificacion.insignias.edit');
    Route::put('/gamificacion/insignias/{insignia}', [GamificacionController::class, 'updateInsignia'])->middleware('permiso:gamificacion,editar')->name('gamificacion.insignias.update');
    Route::delete('/gamificacion/insignias/{insignia}', [GamificacionController::class, 'destroyInsignia'])->middleware('permiso:gamificacion,eliminar')->name('gamificacion.insignias.destroy');

    Route::resource('usuarios', UsuarioController::class)->parameters(['usuarios' => 'usuario'])->except('show');
    Route::post('usuarios/{usuario}/desbloquear', [UsuarioController::class, 'desbloquear'])->middleware('permiso:users.block')->name('usuarios.desbloquear');
    Route::post('usuarios/{usuario}/aprobar', [UsuarioController::class, 'aprobar'])->middleware('permiso:users.approve')->name('usuarios.aprobar');
    Route::get('usuarios/{usuario}/permiso-tutor/archivo', [UsuarioController::class, 'archivoPermisoTutor'])->middleware('permiso:users.approve')->name('usuarios.permiso-tutor.archivo');
    Route::match(['GET', 'POST'], 'usuarios/{usuario}/permiso-tutor', [UsuarioController::class, 'revisarPermisoTutor'])->middleware('permiso:users.approve')->name('usuarios.permiso-tutor.revisar');
    Route::patch('donadores/{donador}/activo', [DonadorController::class, 'cambiarActivo'])->name('donadores.activo');
    Route::resource('donadores', DonadorController::class)->parameters(['donadores' => 'donador'])->except('show');
    Route::get('donadores/{donador}', [DonadorController::class, 'show'])->middleware('permiso:donadores,ver')->name('donadores.show');
    Route::post('donadores/{donador}/invitar', [DonadorController::class, 'enviarInvitacion'])->middleware('permiso:donadores,crear')->name('donadores.invitar');
    Route::resource('beneficiarios', BeneficiarioController::class)->parameters(['beneficiarios' => 'beneficiario'])->except('show');
    Route::get('beneficiarios/{beneficiario}', [BeneficiarioController::class, 'show'])->middleware('permiso:beneficiarios,ver')->name('beneficiarios.show');
    Route::post('beneficiarios/{beneficiario}/activar', [BeneficiarioController::class, 'activar'])->middleware('permiso:beneficiarios,editar')->name('beneficiarios.activar');
    Route::resource('donaciones', DonacionController::class)->parameters(['donaciones' => 'donacion']);
    Route::post('donaciones/{donacion}/cambiar-estado', [DonacionController::class, 'cambiarEstado'])->middleware('permiso:donaciones,editar')->name('donaciones.cambiarEstado');

    Route::resource('campanas', CampanaController::class)->parameters(['campanas' => 'campana'])->except('show');
    Route::post('campanas/{campana}/cambiar-estado', [CampanaController::class, 'cambiarEstado'])->middleware('permiso:campanas,editar')->name('campanas.cambiarEstado');
    Route::post('campanas/{campana}/avances', [CampanaController::class, 'storeAvance'])->middleware('permiso:campanas,editar')->name('campanas.avances.store');
    Route::patch('campanas/{campana}/extender', [CampanaController::class, 'extender'])->middleware('permiso:campanas,editar')->name('campanas.extender');
    Route::resource('entregas', EntregaController::class)->parameters(['entregas' => 'entrega']);
    Route::get('entregas/{entrega}/comprobante', [EntregaController::class, 'comprobante'])->middleware('permiso:entregas,ver')->name('entregas.comprobante');
    Route::post('entregas/{entrega}/cambiar-estado', [EntregaController::class, 'cambiarEstado'])->middleware('permiso:entregas,editar')->name('entregas.cambiarEstado');
    Route::get('inventario', [InventarioController::class, 'index'])->middleware('permiso:inventario,ver')->name('inventario.index');
    Route::get('inventario/movimientos', [InventarioController::class, 'movimientos'])->middleware('permiso:inventario,ver')->name('inventario.movimientos');
    Route::post('inventario/ajustar', [InventarioController::class, 'ajustar'])->middleware('permiso:inventario,editar')->name('inventario.ajustar');
    Route::post('inventario/revertir-ajuste', [InventarioController::class, 'revertirUltimoAjuste'])->middleware('permiso:inventario,editar')->name('inventario.revertirAjuste');

    Route::prefix('cms')->name('cms.')->group(function () {
        Route::get('banners', [BannerController::class, 'index'])->middleware('permiso:cms,ver')->name('banners.index');
        Route::post('banners', [BannerController::class, 'store'])->middleware('permiso:cms,crear')->name('banners.store');
        Route::put('banners/{banner}', [BannerController::class, 'update'])->middleware('permiso:cms,editar')->name('banners.update');
        Route::delete('banners/{banner}', [BannerController::class, 'destroy'])->middleware('permiso:cms,eliminar')->name('banners.destroy');
        Route::patch('banners/{banner}/toggle', [BannerController::class, 'toggle'])->middleware('permiso:cms,editar')->name('banners.toggle');
        Route::patch('banners/{banner}/mover/{direccion}', [BannerController::class, 'mover'])->middleware('permiso:cms,editar')->name('banners.mover');

        Route::get('ejes', [EjeController::class, 'index'])->middleware('permiso:cms,ver')->name('ejes.index');
        Route::put('ejes/{eje}', [EjeController::class, 'update'])->middleware('permiso:cms,editar')->name('ejes.update');

        Route::get('hitos', [HitoController::class, 'index'])->middleware('permiso:cms,ver')->name('hitos.index');
        Route::post('hitos', [HitoController::class, 'store'])->middleware('permiso:cms,crear')->name('hitos.store');
        Route::put('hitos/{hito}', [HitoController::class, 'update'])->middleware('permiso:cms,editar')->name('hitos.update');
        Route::delete('hitos/{hito}', [HitoController::class, 'destroy'])->middleware('permiso:cms,eliminar')->name('hitos.destroy');
        Route::patch('hitos/{hito}/toggle', [HitoController::class, 'toggle'])->middleware('permiso:cms,editar')->name('hitos.toggle');

        Route::get('publicaciones', [PublicacionController::class, 'index'])->middleware('permiso:cms,ver')->name('publicaciones.index');
        Route::post('publicaciones', [PublicacionController::class, 'store'])->middleware('permiso:cms,crear')->name('publicaciones.store');
        Route::put('publicaciones/{publicacion}', [PublicacionController::class, 'update'])->middleware('permiso:cms,editar')->name('publicaciones.update');
        Route::delete('publicaciones/{publicacion}', [PublicacionController::class, 'destroy'])->middleware('permiso:cms,eliminar')->name('publicaciones.destroy');
        Route::patch('publicaciones/{publicacion}/toggle', [PublicacionController::class, 'toggle'])->middleware('permiso:cms,editar')->name('publicaciones.toggle');
        Route::patch('publicaciones/{publicacion}/destacar', [PublicacionController::class, 'destacar'])->middleware('permiso:cms,editar')->name('publicaciones.destacar');

        Route::get('puntos', [PuntoAcopioController::class, 'index'])->middleware('permiso:cms,ver')->name('puntos.index');
        Route::post('puntos', [PuntoAcopioController::class, 'store'])->middleware('permiso:cms,crear')->name('puntos.store');
        Route::put('puntos/{punto}', [PuntoAcopioController::class, 'update'])->middleware('permiso:cms,editar')->name('puntos.update');
        Route::delete('puntos/{punto}', [PuntoAcopioController::class, 'destroy'])->middleware('permiso:cms,eliminar')->name('puntos.destroy');
        Route::patch('puntos/{punto}/toggle', [PuntoAcopioController::class, 'toggle'])->middleware('permiso:cms,editar')->name('puntos.toggle');

        Route::get('aliados', [AliadoController::class, 'index'])->middleware('permiso:cms,ver')->name('aliados.index');
        Route::post('aliados', [AliadoController::class, 'store'])->middleware('permiso:cms,crear')->name('aliados.store');
        Route::put('aliados/{aliado}', [AliadoController::class, 'update'])->middleware('permiso:cms,editar')->name('aliados.update');
        Route::delete('aliados/{aliado}', [AliadoController::class, 'destroy'])->middleware('permiso:cms,eliminar')->name('aliados.destroy');
        Route::patch('aliados/{aliado}/toggle', [AliadoController::class, 'toggle'])->middleware('permiso:cms,editar')->name('aliados.toggle');
        Route::patch('aliados/{aliado}/mover/{direccion}', [AliadoController::class, 'mover'])->middleware('permiso:cms,editar')->name('aliados.mover');

        Route::get('ajustes', [AjusteController::class, 'index'])->middleware('permiso:cms,ver')->name('ajustes.index');
        Route::put('ajustes', [AjusteController::class, 'update'])->middleware('permiso:cms,editar')->name('ajustes.update');

    });

});
