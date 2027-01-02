<?php

namespace Tests\Feature;

use App\Http\Middleware\VerificarPermiso;
use App\Http\Controllers\GamificacionController;
use App\Models\Usuario;
use App\Services\PermisosUsuario;
use App\Services\VoluntarioWorkflowService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PhaseThreeWorkflowTest extends TestCase
{
    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');
        $this->withoutMiddleware(VerificarPermiso::class);
        $this->crearEsquema();

        $this->usuario = new Usuario;
        $this->usuario->forceFill([
            'id_usuario' => 1,
            'id_rol' => 1,
            'nombre' => 'Admin',
            'apellido' => 'Pruebas',
            'email' => 'admin@example.test',
            'estatus' => 'ACTIVO',
        ]);
        DB::table('usuarios')->insert([
            'id_usuario' => 1,
            'id_rol' => 1,
            'nombre' => 'Admin',
            'apellido' => 'Pruebas',
            'email' => 'admin@example.test',
            'contrasena_hash' => Hash::make('Password1!'),
            'estatus' => 'ACTIVO',
        ]);
        $this->actingAs($this->usuario);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_planning_creates_activities_and_returns_monthly_json(): void
    {
        $this->concederPermisos(['users.view', 'events.create']);
        Carbon::setTestNow('2026-10-01 09:00:00');
        $this->post(route('planning.store'), [
            'titulo' => 'Jornada comunitaria',
            'descripcion' => 'Apoyo local',
            'fecha_inicio' => '2026-10-12T09:00',
            'fecha_fin' => '2026-10-12T12:00',
            'zona' => 'tlaxcala',
            'estado' => 'planeada',
            'puntos' => 10,
        ])->assertRedirect(route('planning.index', ['mes' => 10, 'anio' => 2026]));

        DB::table('actividad_inscripciones')->insert([
            'id_actividad' => 1,
            'id_voluntario' => 1,
            'estado' => 'inscrito',
            'fecha_inscripcion' => now(),
        ]);
        $this->getJson(route('planning.calendario', ['mes' => 10, 'anio' => 2026]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('actividades.0.titulo', 'Jornada comunitaria')
            ->assertJsonPath('actividades.0.puntos', 10);

        $this->get(route('planning.index', ['mes' => 10, 'anio' => 2026]))
            ->assertOk()
            ->assertSee('Jornada comunitaria')
            ->assertSee(route('planning.create', ['fecha' => '2026-10-15']), false)
            ->assertSee(route('planning.show', 1))
            ->assertSee('Ver actividad');
        $this->get(route('planning.show', 1))
            ->assertOk()
            ->assertSeeInOrder(['De qué trata', 'Inscritos', '1', 'Quién asistió']);
        $this->get(route('planning.create'))
            ->assertOk()
            ->assertSee('Registrar');
        $this->get(route('planning.create', ['fecha' => '2026-10-15']))
            ->assertOk()
            ->assertSee('2026-10-15T10:00')
            ->assertSee('2026-10-15T12:00');
    }

    public function test_planning_edit_page_renders_with_existing_activity(): void
    {
        $this->concederPermisos(['users.view']);
        $this->post(route('planning.store'), [
            'titulo' => 'Actividad para editar',
            'descripcion' => 'Edición de prueba',
            'fecha_inicio' => '2026-10-20T10:00',
            'fecha_fin' => '2026-10-20T12:00',
            'zona' => 'san_martin',
            'estado' => 'planeada',
            'puntos' => 8,
        ])->assertRedirect();

        $this->get(route('planning.edit', 1))
            ->assertOk()
            ->assertSee('Editar actividad')
            ->assertSee('Actividad para editar');

        $this->put(route('planning.update', 1), [
            'titulo' => 'Actividad editada',
            'descripcion' => 'Descripción actualizada',
            'fecha_inicio' => '2026-10-21T10:00',
            'fecha_fin' => '2026-10-21T12:00',
            'zona' => 'san_martin',
            'estado' => 'planeada',
            'puntos' => 8,
        ])->assertRedirect(route('planning.index', ['mes' => 10, 'anio' => 2026]));

        $this->assertDatabaseHas('actividades', [
            'id_actividad' => 1,
            'titulo' => 'Actividad editada',
            'fecha_inicio' => '2026-10-21 10:00:00',
        ]);
    }

    public function test_planning_rejects_deleting_an_activity_with_attendance(): void
    {
        $this->concederPermisos(['users.view']);
        DB::table('actividades')->insert([
            'id_actividad' => 9,
            'titulo' => 'Actividad con asistencia',
            'fecha_inicio' => '2026-10-12 09:00:00',
            'fecha_fin' => '2026-10-12 12:00:00',
            'zona' => 'ambas',
            'estado' => 'completada',
            'id_responsable' => 1,
        ]);
        DB::table('asistencia_voluntarios')->insert([
            'id_voluntario' => 1,
            'id_actividad' => 9,
            'metodo' => 'manual',
            'presente' => true,
        ]);

        $this->delete(route('planning.destroy', 9))
            ->assertSessionHasErrors('actividad');

        $this->assertDatabaseHas('actividades', ['id_actividad' => 9]);
    }

    public function test_planning_deletes_activity_without_attendance(): void
    {
        $this->concederPermisos(['users.view']);
        DB::table('actividades')->insert([
            'id_actividad' => 10,
            'titulo' => 'Actividad sin asistencia',
            'fecha_inicio' => '2026-10-12 09:00:00',
            'fecha_fin' => '2026-10-12 12:00:00',
            'zona' => 'ambas',
            'estado' => 'planeada',
            'id_responsable' => 1,
        ]);

        $this->delete(route('planning.destroy', 10))
            ->assertRedirect(route('planning.index'))
            ->assertSessionHas('success', 'Actividad eliminada correctamente.');

        $this->assertDatabaseMissing('actividades', ['id_actividad' => 10]);
    }

    public function test_planning_limits_activities_to_the_users_visible_zones(): void
    {
        $idPermiso = DB::table('permisos')->insertGetId([
            'slug' => 'users.view_zone',
            'modulo' => 'usuarios',
            'descripcion' => 'Ver actividades de la sede asignada',
        ]);
        DB::table('rol_permiso')->insert(['id_rol' => 2, 'id_permiso' => $idPermiso]);
        DB::table('usuarios')->insert([
            'id_usuario' => 2,
            'id_rol' => 2,
            'nombre' => 'Coordinación',
            'apellido' => 'Pruebas',
            'email' => 'coordinacion@example.test',
            'contrasena_hash' => Hash::make('Password1!'),
            'estatus' => 'ACTIVO',
            'sede' => 'san_martin',
        ]);
        $coordinacion = new Usuario;
        $coordinacion->forceFill([
            'id_usuario' => 2,
            'id_rol' => 2,
            'nombre' => 'Coordinación',
            'apellido' => 'Pruebas',
            'email' => 'coordinacion@example.test',
            'estatus' => 'ACTIVO',
            'sede' => 'san_martin',
        ]);
        $this->actingAs($coordinacion);
        DB::table('actividades')->insert([
            'id_actividad' => 22,
            'titulo' => 'Actividad de Tlaxcala',
            'fecha_inicio' => '2026-10-12 09:00:00',
            'fecha_fin' => '2026-10-12 12:00:00',
            'zona' => 'tlaxcala',
            'estado' => 'planeada',
            'id_responsable' => 1,
        ]);

        $this->get(route('planning.show', 22))->assertForbidden();
        $this->getJson(route('planning.calendario', ['mes' => 10, 'anio' => 2026]))
            ->assertOk()
            ->assertJsonCount(0, 'actividades');
    }

    private function concederPermisos(array $slugs): void
    {
        foreach ($slugs as $slug) {
            $idPermiso = DB::table('permisos')->insertGetId([
                'slug' => $slug,
                'modulo' => 'planning',
                'descripcion' => null,
            ]);
            DB::table('rol_permiso')->insert(['id_rol' => 1, 'id_permiso' => $idPermiso]);
        }
    }

    public function test_qr_attendance_is_persisted_and_token_cannot_be_reused(): void
    {
        DB::table('voluntarios')->insert([
            'id_voluntario' => 1,
            'id_usuario' => 2,
            'zona_asignada' => 'ambas',
            'disponibilidad' => 'fines_semana',
            'activo' => true,
            'fecha_ingreso' => '2026-01-01',
        ]);
        DB::table('actividades')->insert([
            'id_actividad' => 1,
            'titulo' => 'Entrega de apoyo',
            'fecha_inicio' => '2026-10-12 09:00:00',
            'fecha_fin' => '2026-10-12 12:00:00',
            'zona' => 'ambas',
            'estado' => 'planeada',
            'id_responsable' => 1,
        ]);

        $response = $this->postJson(route('voluntarios.qr.generar'), [
            'id_voluntario' => 1,
            'id_actividad' => 1,
        ])->assertOk()->assertJsonPath('success', true);
        $token = $response->json('token');

        $this->assertSame(64, strlen($token));
        $this->postJson(route('voluntarios.qr.validar'), ['token_qr' => $token])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->postJson(route('voluntarios.qr.validar'), ['token_qr' => $token])
            ->assertUnprocessable();
        $this->assertTrue((bool) DB::table('asistencia_voluntarios')->value('presente'));
    }

    public function test_activity_signup_can_be_cancelled_and_reactivated_only_before_start(): void
    {
        Carbon::setTestNow('2026-10-12 08:00:00');
        $this->crearVoluntario(1);
        $this->crearActividad(11, '2026-10-12 10:00:00');
        $workflow = app(VoluntarioWorkflowService::class);

        $workflow->inscribir(1, 11);
        $this->assertDatabaseHas('actividad_inscripciones', ['id_actividad' => 11, 'id_voluntario' => 1, 'estado' => 'inscrito']);
        $workflow->cancelarInscripcion(1, 11);
        $this->assertDatabaseHas('actividad_inscripciones', ['id_actividad' => 11, 'id_voluntario' => 1, 'estado' => 'cancelado']);
        $workflow->inscribir(1, 11);
        $this->assertDatabaseHas('actividad_inscripciones', ['id_actividad' => 11, 'id_voluntario' => 1, 'estado' => 'inscrito']);

        try {
            $workflow->inscribir(1, 11);
            $this->fail('No debe permitir una segunda inscripción activa.');
        } catch (DomainException $exception) {
            $this->assertSame('Ya estás inscrito en esta actividad.', $exception->getMessage());
        }

        $this->crearActividad(12, '2026-10-12 07:59:00');
        $this->expectException(DomainException::class);
        $workflow->cancelarInscripcion(1, 12);
    }

    public function test_credentials_validate_window_expiry_unique_pins_and_award_both_point_bags_once(): void
    {
        Carbon::setTestNow('2026-10-12 09:30:00');
        $this->crearVoluntario(1);
        $this->crearVoluntario(2);
        $this->crearActividad(21, '2026-10-12 10:00:00');
        $workflow = app(VoluntarioWorkflowService::class);
        $workflow->inscribir(1, 21);
        $workflow->inscribir(2, 21);
        $credencialA = $workflow->emitirCredencial(1, 21);
        $credencialB = $workflow->emitirCredencial(2, 21);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $credencialA['pin']);
        $this->assertNotSame($credencialA['pin'], $credencialB['pin']);
        $this->assertNotSame($credencialA['token'], $credencialB['token']);
        $this->assertSame('2026-10-12 12:00:00', Carbon::parse($credencialA['expira_en'])->format('Y-m-d H:i:s'));

        $this->assertSame('Voluntario Pruebas', $workflow->validarPin(21, $credencialA['pin']));
        $this->assertSame(10, (int) DB::table('bolsa_voluntario')->where('id_voluntario', 1)->value('puntos_canjeables'));
        $this->assertSame(10, (int) DB::table('bolsa_voluntario')->where('id_voluntario', 1)->value('puntos_campamento'));
        try {
            $workflow->validarPin(21, $credencialA['pin']);
            $this->fail('No debe registrar dos veces el mismo PIN.');
        } catch (DomainException $exception) {
            $this->assertSame('La asistencia de este voluntario ya estaba registrada.', $exception->getMessage());
        }

        $this->assertTrue($workflow->validarToken($credencialB['token']));
        $this->assertFalse($workflow->validarToken($credencialB['token']));
        $this->assertSame(10, (int) DB::table('bolsa_voluntario')->where('id_voluntario', 2)->value('puntos_canjeables'));
        $this->assertSame(10, (int) DB::table('bolsa_voluntario')->where('id_voluntario', 2)->value('puntos_campamento'));

        $this->crearActividad(22, '2026-10-13 10:00:00');
        $workflow->inscribir(1, 22);
        try {
            $workflow->emitirCredencial(1, 22);
            $this->fail('La credencial no debe activarse antes de la ventana.');
        } catch (DomainException $exception) {
            $this->assertSame('Tu credencial se activa 30 minutos antes de la jornada', $exception->getMessage());
        }

        Carbon::setTestNow('2026-10-12 12:01:00');
        try {
            $workflow->emitirCredencial(1, 21);
            $this->fail('La credencial debe vencer después de dos horas.');
        } catch (DomainException $exception) {
            $this->assertSame('La credencial de esta jornada ya venció', $exception->getMessage());
        }
        try {
            $workflow->validarToken($credencialA['token']);
            $this->fail('El código QR vencido debe rechazarse.');
        } catch (DomainException $exception) {
            $this->assertSame('El código QR venció', $exception->getMessage());
        }
        DB::table('asistencia_voluntarios')->insert([
            'id_voluntario' => 1,
            'id_actividad' => 22,
            'metodo' => 'qr',
            'presente' => false,
            'token_qr' => str_repeat('b', 64),
            'pin' => '654321',
            'token_expira_en' => '2026-10-12 12:00:00',
        ]);
        try {
            $workflow->validarPin(22, '654321');
            $this->fail('El PIN vencido debe rechazarse.');
        } catch (DomainException $exception) {
            $this->assertSame('El PIN de esta credencial ya venció.', $exception->getMessage());
        }
    }

    public function test_volunteer_portal_uses_authenticated_profile_for_enrollment_and_redirection(): void
    {
        $voluntarioUsuario = $this->crearUsuarioVoluntario(2);
        $this->crearVoluntario(1);
        $this->crearActividad(31, now()->addDay()->toDateTimeString());
        $this->crearActividad(32, now()->addDays(2)->toDateTimeString());
        $this->crearVoluntario(2);
        DB::table('actividad_inscripciones')->insert([
            'id_actividad' => 32,
            'id_voluntario' => 2,
            'estado' => 'inscrito',
            'fecha_inscripcion' => now(),
        ]);
        $this->actingAs($voluntarioUsuario);

        $this->postJson(route('portal.inscribir', 31), ['id_voluntario' => 2])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseHas('actividad_inscripciones', [
            'id_actividad' => 31,
            'id_voluntario' => 1,
            'estado' => 'inscrito',
        ]);
        $this->assertDatabaseMissing('actividad_inscripciones', [
            'id_actividad' => 31,
            'id_voluntario' => 2,
        ]);

        $this->get(route('portal.voluntario'))->assertOk()->assertSee('Actividad 31')->assertDontSee('Actividad 32');

        DB::table('cat_premios')->insert([
            'id_premio' => 1,
            'nombre' => 'Premio propio',
            'descripcion' => 'Catálogo',
            'costo_puntos' => 20,
            'stock' => 2,
            'activo' => true,
        ]);
        DB::table('bolsa_voluntario')->where('id_voluntario', 1)->update([
            'puntos_canjeables' => 50,
            'puntos_campamento' => 70,
        ]);
        DB::table('bolsa_voluntario')->insert([
            'id_voluntario' => 2,
            'puntos_canjeables' => 90,
            'puntos_campamento' => 90,
        ]);
        $this->post(route('portal.canjear', 1), ['id_voluntario' => 2])
            ->assertRedirect();
        $this->assertSame(30, (int) DB::table('bolsa_voluntario')->where('id_voluntario', 1)->value('puntos_canjeables'));
        $this->assertSame(70, (int) DB::table('bolsa_voluntario')->where('id_voluntario', 1)->value('puntos_campamento'));
        $this->assertSame(90, (int) DB::table('bolsa_voluntario')->where('id_voluntario', 2)->value('puntos_canjeables'));
        DB::table('cat_premios')->insert([
            [
                'id_premio' => 2,
                'nombre' => 'Premio costoso',
                'costo_puntos' => 40,
                'stock' => 1,
                'activo' => true,
            ],
            [
                'id_premio' => 3,
                'nombre' => 'Premio agotado',
                'costo_puntos' => 30,
                'stock' => 0,
                'activo' => true,
            ],
        ]);
        $this->from(route('portal.premios'))->post(route('portal.canjear', 2))
            ->assertRedirect(route('portal.premios'))
            ->assertSessionHas('error', 'No tienes puntos canjeables suficientes para este premio.');
        $this->from(route('portal.premios'))->post(route('portal.canjear', 3))
            ->assertRedirect(route('portal.premios'))
            ->assertSessionHas('error', 'El premio no tiene existencias disponibles.');
        $this->assertSame(1, (int) DB::table('cat_premios')->where('id_premio', 2)->value('stock'));
        $this->assertSame(0, (int) DB::table('cat_premios')->where('id_premio', 3)->value('stock'));
    }

    public function test_volunteer_cannot_validate_a_pin_from_another_visible_zone(): void
    {
        $coordinador = $this->crearUsuarioVoluntario(4, ['attendance.scan', 'users.view_zone'], 'san_martin');
        $this->crearVoluntario(1);
        $this->crearVoluntario(2, 'tlaxcala');
        $this->crearActividad(41, now()->addDay()->toDateTimeString());
        DB::table('asistencia_voluntarios')->insert([
            'id_voluntario' => 2,
            'id_actividad' => 41,
            'metodo' => 'qr',
            'presente' => false,
            'token_qr' => str_repeat('a', 64),
            'pin' => '123456',
            'token_expira_en' => now()->addHour(),
        ]);
        $this->crearVoluntario(3, 'san_martin');
        DB::table('asistencia_voluntarios')->insert([
            'id_voluntario' => 3,
            'id_actividad' => 41,
            'metodo' => 'qr',
            'presente' => false,
            'token_qr' => str_repeat('c', 64),
            'pin' => '654321',
            'token_expira_en' => now()->addHour(),
        ]);
        $this->actingAs($coordinador);
        $this->post(route('voluntarios.asistencia.pin'), ['id_actividad' => 41, 'pin' => '654321'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Asistencia registrada para Persona Pruebas.');
        $this->assertDatabaseHas('asistencia_voluntarios', [
            'id_voluntario' => 3,
            'id_actividad' => 41,
            'presente' => true,
            'metodo' => 'pin',
        ]);
        $this->withMiddleware();
        $this->post(route('voluntarios.asistencia.pin'), ['id_actividad' => 41, 'pin' => '123456'])
            ->assertForbidden();
        $this->assertDatabaseHas('asistencia_voluntarios', ['id_actividad' => 41, 'presente' => false]);
    }

    public function test_volunteer_login_and_panel_denials_return_to_their_portal(): void
    {
        $usuario = $this->crearUsuarioVoluntario(5, ['points.view']);
        $this->crearVoluntario(1);
        $this->withMiddleware();
        $this->post(route('login.authenticate'), [
            'email' => $usuario->email,
            'password' => 'Password1!',
        ])->assertRedirect(route('portal.voluntario'));

        $this->assertTrue($usuario->tienePermiso('points.view'));
        $this->assertFalse($usuario->tienePermiso('dashboard.view'));
        $request = Request::create(route('dashboard'));
        $request->setUserResolver(fn () => $usuario);
        $this->assertSame($usuario->id_usuario, $request->user()->id_usuario);
        $this->assertFalse(app(PermisosUsuario::class)->usuarioPuede($request->user(), 'dashboard', 'ver'));
        $response = (new VerificarPermiso(new PermisosUsuario))->handle(
            $request,
            fn () => response('Acceso permitido'),
            'dashboard',
            'ver'
        );
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('portal.voluntario'), $response->getTargetUrl());
        $this->assertSame('Esa sección es del equipo del colectivo', session('error'));
        $request = Request::create(route('usuarios.index'));
        $request->setUserResolver(fn () => $usuario);
        $response = (new VerificarPermiso(new PermisosUsuario))->handle(
            $request,
            fn () => response('Acceso permitido'),
            'usuarios',
            'ver'
        );
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('portal.voluntario'), $response->getTargetUrl());
    }

    public function test_completed_activity_absences_include_unattended_signups_without_duplicates_or_penalties(): void
    {
        $this->crearTablasGamificacion();
        $this->crearVoluntario(1);
        $this->crearVoluntario(2);
        foreach ([51, 52, 53] as $id) {
            $this->crearActividad($id, now()->subDay()->toDateTimeString());
            DB::table('actividades')->where('id_actividad', $id)->update(['estado' => 'completada']);
        }
        DB::table('actividad_inscripciones')->insert([
            ['id_actividad' => 51, 'id_voluntario' => 1, 'estado' => 'inscrito', 'fecha_inscripcion' => now()],
            ['id_actividad' => 51, 'id_voluntario' => 2, 'estado' => 'inscrito', 'fecha_inscripcion' => now()],
            ['id_actividad' => 52, 'id_voluntario' => 1, 'estado' => 'inscrito', 'fecha_inscripcion' => now()],
            ['id_actividad' => 53, 'id_voluntario' => 1, 'estado' => 'inscrito', 'fecha_inscripcion' => now()],
        ]);
        DB::table('asistencia_voluntarios')->insert([
            ['id_voluntario' => 1, 'id_actividad' => 51, 'metodo' => 'qr', 'presente' => false],
            ['id_voluntario' => 1, 'id_actividad' => 52, 'metodo' => 'qr', 'presente' => true],
        ]);
        DB::table('penalizaciones_asistencia')->insert([
            'id_voluntario' => 1,
            'id_actividad' => 53,
            'tipo' => 'inasistencia_injustificada',
            'anulada' => false,
        ]);
        $permiso = DB::table('permisos')->insertGetId([
            'slug' => 'users.view',
            'modulo' => 'usuarios',
            'descripcion' => 'Ver todos los perfiles',
        ]);
        DB::table('rol_permiso')->insert(['id_rol' => 1, 'id_permiso' => $permiso]);
        $request = Request::create('/gamificacion');
        $request->setUserResolver(fn () => $this->usuario);

        $data = app(GamificacionController::class)->index($request, app(\App\Services\PuntosService::class))->getData();
        $ausencias = $data['ausenciasPendientes'];

        $this->assertCount(2, $ausencias);
        $this->assertSame(
            ['1:51', '2:51'],
            $ausencias->map(fn ($ausencia): string => $ausencia->id_voluntario.':'.$ausencia->id_actividad)->sort()->values()->all()
        );
    }

    public function test_marking_notification_read_is_scoped_to_current_user(): void
    {
        DB::table('notificaciones')->insert([
            ['id_notificacion' => 1, 'id_usuario' => 1, 'tipo' => 'sistema', 'canal' => 'web', 'asunto' => 'Propia', 'mensaje' => 'Mensaje', 'leida' => false],
            ['id_notificacion' => 2, 'id_usuario' => 2, 'tipo' => 'sistema', 'canal' => 'web', 'asunto' => 'Ajena', 'mensaje' => 'Mensaje', 'leida' => false],
        ]);

        $this->postJson(route('notificaciones.leer', 1))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('notificaciones', ['id_notificacion' => 1, 'leida' => true]);
        $this->assertDatabaseHas('notificaciones', ['id_notificacion' => 2, 'leida' => false]);
    }

    public function test_printable_campaign_report_uses_date_filters(): void
    {
        DB::table('campanas')->insert([
            'nombre' => 'Campaña de invierno',
            'tipo_meta' => 'especie',
            'fecha_inicio' => '2026-10-01',
            'fecha_cierre' => '2026-10-31',
            'estado' => 'activa',
            'meta_cantidad' => 5000,
        ]);

        $this->get(route('reportes.generar', [
            'tipo' => 'campanas',
            'formato' => 'html',
            'desde' => '2026-10-01',
            'hasta' => '2026-10-31',
        ]))->assertOk()->assertSee('Campaña de invierno');
    }

    private function crearEsquema(): void
    {
        Schema::create('roles', function ($table): void {
            $table->increments('id_rol');
            $table->string('nombre');
            $table->string('slug')->nullable();
        });
        Schema::create('usuarios', function ($table): void {
            $table->increments('id_usuario');
            $table->unsignedInteger('id_rol');
            $table->string('nombre');
            $table->string('apellido');
            $table->string('email')->unique();
            $table->string('contrasena_hash');
            $table->string('estatus')->default('ACTIVO');
            $table->string('sede')->nullable();
            $table->integer('intentos_fallidos')->default(0);
            $table->timestamp('ultimo_acceso')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('permisos', function ($table): void {
            $table->increments('id_permiso');
            $table->string('slug')->unique();
            $table->string('modulo');
            $table->string('descripcion')->nullable();
        });
        Schema::create('rol_permiso', function ($table): void {
            $table->unsignedInteger('id_rol');
            $table->unsignedInteger('id_permiso');
            $table->primary(['id_rol', 'id_permiso']);
        });
        Schema::create('actividades', function ($table): void {
            $table->increments('id_actividad');
            $table->string('titulo', 150);
            $table->text('descripcion')->nullable();
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            $table->string('zona');
            $table->string('estado');
            $table->boolean('publicar_en_web')->default(false);
            $table->unsignedTinyInteger('puntos')->default(5);
            $table->unsignedInteger('id_responsable');
            $table->timestamp('creado_en')->nullable();
        });
        Schema::create('actividad_inscripciones', function ($table): void {
            $table->increments('id_inscripcion');
            $table->unsignedInteger('id_actividad');
            $table->unsignedInteger('id_voluntario');
            $table->string('estado', 15)->default('inscrito');
            $table->dateTime('fecha_inscripcion')->useCurrent();
            $table->unique(['id_actividad', 'id_voluntario']);
        });
        Schema::create('campanas', function ($table): void {
            $table->increments('id_campana');
            $table->string('nombre');
            $table->string('tipo_meta');
            $table->date('fecha_inicio');
            $table->date('fecha_cierre');
            $table->string('estado');
            $table->decimal('meta_cantidad', 12, 2)->default(0);
        });
        Schema::create('voluntarios', function ($table): void {
            $table->increments('id_voluntario');
            $table->unsignedInteger('id_usuario')->unique();
            $table->string('telefono_contacto')->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('zona_asignada');
            $table->string('disponibilidad');
            $table->boolean('activo')->default(true);
            $table->date('fecha_ingreso');
            $table->text('notas')->nullable();
        });
        Schema::create('asistencia_voluntarios', function ($table): void {
            $table->increments('id_asistencia');
            $table->unsignedInteger('id_voluntario');
            $table->unsignedInteger('id_actividad');
            $table->dateTime('fecha_hora')->nullable();
            $table->string('metodo');
            $table->boolean('presente')->default(false);
            $table->string('token_qr', 64)->nullable()->unique();
            $table->string('pin', 6)->nullable();
            $table->dateTime('token_expira_en')->nullable();
            $table->unique(['id_voluntario', 'id_actividad']);
            $table->unique(['id_actividad', 'pin']);
        });
        Schema::create('bolsa_voluntario', function ($table): void {
            $table->increments('id_bolsa');
            $table->unsignedInteger('id_voluntario')->unique();
            $table->unsignedInteger('puntos_canjeables')->default(0);
            $table->unsignedInteger('puntos_campamento')->default(0);
            $table->unsignedTinyInteger('faltas_injustificadas')->default(0);
            $table->boolean('campamento_bloqueado')->default(false);
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('movimientos_puntos', function ($table): void {
            $table->increments('id_movimiento_puntos');
            $table->unsignedInteger('id_voluntario');
            $table->string('tipo');
            $table->integer('puntos_canjeables')->default(0);
            $table->integer('puntos_campamento')->default(0);
            $table->unsignedInteger('id_actividad')->nullable();
            $table->unsignedInteger('id_canje')->nullable();
            $table->string('motivo')->nullable();
            $table->unsignedInteger('id_usuario')->nullable();
            $table->dateTime('fecha');
            $table->unique(['id_voluntario', 'id_actividad', 'tipo']);
        });
        Schema::create('notificaciones', function ($table): void {
            $table->increments('id_notificacion');
            $table->unsignedInteger('id_usuario')->nullable();
            $table->string('tipo');
            $table->string('canal')->default('web');
            $table->string('asunto');
            $table->text('mensaje');
            $table->boolean('leida')->default(false);
            $table->dateTime('fecha_envio')->nullable();
        });
        Schema::create('campamentos', function ($table): void {
            $table->increments('id_campamento');
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->string('zona');
            $table->unsignedInteger('cupo')->nullable();
            $table->unsignedInteger('umbral_puntos');
            $table->string('estado');
        });
        Schema::create('cat_premios', function ($table): void {
            $table->increments('id_premio');
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('costo_puntos');
            $table->unsignedInteger('stock');
            $table->boolean('activo')->default(true);
        });
        Schema::create('canjes_premios', function ($table): void {
            $table->increments('id_canje');
            $table->unsignedInteger('id_voluntario');
            $table->unsignedInteger('id_premio');
            $table->unsignedInteger('puntos_usados');
            $table->string('estado');
            $table->dateTime('fecha_solicitud');
            $table->dateTime('fecha_entrega')->nullable();
            $table->unsignedInteger('id_usuario_registra')->nullable();
        });
        Schema::create('penalizaciones_asistencia', function ($table): void {
            $table->increments('id_penalizacion');
            $table->unsignedInteger('id_voluntario');
            $table->unsignedInteger('id_actividad');
            $table->string('tipo');
            $table->unsignedInteger('id_usuario_registra')->nullable();
            $table->boolean('anulada')->default(false);
            $table->dateTime('fecha')->nullable();
        });
        Schema::create('historial_accesos', function ($table): void {
            $table->increments('id_acceso');
            $table->unsignedInteger('id_usuario')->nullable();
            $table->string('tipo_accion');
            $table->dateTime('fecha_hora')->useCurrent();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->boolean('exitoso')->default(true);
        });
    }

    private function crearTablasGamificacion(): void
    {
        Schema::create('donadores', function ($table): void {
            $table->increments('id_donador');
            $table->unsignedInteger('id_usuario')->nullable();
            $table->string('tipo_donante');
            $table->boolean('activo')->default(true);
        });
        foreach (['donadores_fisicos', 'donadores_morales', 'donadores_grupos'] as $tabla) {
            Schema::create($tabla, function ($table): void {
                $table->unsignedInteger('id_donador');
                $table->string('nombre')->nullable();
                $table->string('apellido')->nullable();
                $table->string('razon_social')->nullable();
                $table->string('nombre_grupo')->nullable();
            });
        }
        Schema::create('reconocimientos', function ($table): void {
            $table->increments('id_reconocimiento');
            $table->string('folio')->nullable();
            $table->string('tipo')->nullable();
            $table->string('nivel')->nullable();
            $table->unsignedInteger('id_donador')->nullable();
            $table->unsignedInteger('id_usuario')->nullable();
            $table->string('descripcion')->nullable();
            $table->string('archivo_pdf_url')->nullable();
            $table->dateTime('fecha_emision')->nullable();
            $table->unsignedInteger('id_usuario_emisor')->nullable();
            $table->unsignedInteger('id_campana')->nullable();
        });
        Schema::create('niveles_gamificacion', function ($table): void {
            $table->increments('id_nivel');
            $table->string('nombre');
            $table->unsignedInteger('puntos_minimos')->default(0);
        });
        Schema::create('insignias', function ($table): void {
            $table->increments('id_insignia');
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->string('imagen_url')->nullable();
            $table->boolean('activa')->default(true);
        });
    }

    private function crearVoluntario(int $idVoluntario, string $zona = 'ambas'): void
    {
        $idUsuario = $idVoluntario + 1;
        if (! DB::table('usuarios')->where('id_usuario', $idUsuario)->exists()) {
            DB::table('usuarios')->insert([
                'id_usuario' => $idUsuario,
                'id_rol' => 1,
                'nombre' => $idVoluntario === 1 ? 'Voluntario' : 'Persona',
                'apellido' => 'Pruebas',
                'email' => "voluntario{$idVoluntario}@example.test",
                'contrasena_hash' => Hash::make('Password1!'),
                'estatus' => 'ACTIVO',
            ]);
        }
        DB::table('voluntarios')->insert([
            'id_voluntario' => $idVoluntario,
            'id_usuario' => $idUsuario,
            'zona_asignada' => $zona,
            'disponibilidad' => 'fines_semana',
            'activo' => true,
            'fecha_ingreso' => '2026-01-01',
        ]);
    }

    private function crearActividad(int $id, string $inicio): void
    {
        DB::table('actividades')->insert([
            'id_actividad' => $id,
            'titulo' => "Actividad {$id}",
            'fecha_inicio' => $inicio,
            'fecha_fin' => Carbon::parse($inicio)->addHours(2),
            'zona' => 'ambas',
            'estado' => 'planeada',
            'puntos' => 10,
            'id_responsable' => 1,
        ]);
    }

    private function crearUsuarioVoluntario(int $id, array $permisos = ['points.view', 'points.redeem', 'events.subscribe', 'qr.generate'], string $sede = 'ambas'): Usuario
    {
        DB::table('permisos')->insertOrIgnore(array_map(
            fn (string $slug): array => ['slug' => $slug, 'modulo' => 'portal', 'descripcion' => null],
            $permisos
        ));
        if (! DB::table('roles')->where('id_rol', $id)->exists()) {
            DB::table('roles')->insert(['id_rol' => $id, 'nombre' => 'Portal', 'slug' => 'portal-'.$id]);
        }
        $usuario = Usuario::create([
            'id_rol' => $id,
            'nombre' => 'Voluntario',
            'apellido' => 'Pruebas',
            'email' => "portal{$id}@example.test",
            'contrasena_hash' => Hash::make('Password1!'),
            'estatus' => 'ACTIVO',
            'sede' => $sede,
            'intentos_fallidos' => 0,
        ]);
        foreach ($permisos as $slug) {
            $idPermiso = DB::table('permisos')->where('slug', $slug)->value('id_permiso');
            DB::table('rol_permiso')->insert(['id_rol' => $id, 'id_permiso' => $idPermiso]);
        }

        return $usuario;
    }
}
