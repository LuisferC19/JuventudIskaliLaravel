<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Services\PuntosService;
use App\Services\VoluntarioWorkflowService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileActivitiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-03 12:00:00');
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');

        Schema::create('roles', function ($table): void {
            $table->increments('id_rol');
            $table->string('slug')->unique();
            $table->boolean('activo')->default(true);
            $table->string('plataforma_acceso');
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
            $table->unsignedInteger('intentos_fallidos')->default(0);
            $table->dateTime('fecha_bloqueo_temporal')->nullable();
            $table->dateTime('ultimo_acceso')->nullable();
            $table->dateTime('created_at')->nullable();
        });
        Schema::create('voluntarios', function ($table): void {
            $table->increments('id_voluntario');
            $table->unsignedInteger('id_usuario')->unique();
            $table->string('zona_asignada')->default('ambas');
            $table->boolean('activo')->default(true);
        });
        Schema::create('actividades', function ($table): void {
            $table->increments('id_actividad');
            $table->string('titulo');
            $table->text('descripcion')->nullable();
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin')->nullable();
            $table->string('zona')->default('ambas');
            $table->string('estado')->default('planeada');
            $table->boolean('publicar_en_web')->default(false);
            $table->unsignedTinyInteger('puntos')->default(5);
            $table->unsignedInteger('id_responsable')->nullable();
        });
        Schema::create('actividad_inscripciones', function ($table): void {
            $table->increments('id_inscripcion');
            $table->unsignedInteger('id_actividad');
            $table->unsignedInteger('id_voluntario');
            $table->string('estado')->default('inscrito');
            $table->dateTime('fecha_inscripcion')->nullable();
            $table->unique(['id_actividad', 'id_voluntario']);
        });
        Schema::create('asistencia_voluntarios', function ($table): void {
            $table->increments('id_asistencia');
            $table->unsignedInteger('id_voluntario');
            $table->unsignedInteger('id_actividad');
            $table->dateTime('fecha_hora')->nullable();
            $table->string('metodo')->nullable();
            $table->boolean('presente')->default(false);
            $table->string('token_qr', 64)->nullable()->unique();
            $table->string('pin', 6)->nullable();
            $table->dateTime('token_expira_en')->nullable();
            $table->string('observaciones')->nullable();
        });
        Schema::create('bolsa_voluntario', function ($table): void {
            $table->increments('id_bolsa');
            $table->unsignedInteger('id_voluntario')->unique();
            $table->unsignedInteger('puntos_canjeables')->default(0);
            $table->unsignedInteger('puntos_campamento')->default(0);
        });

        DB::table('roles')->insert([
            'id_rol' => 1,
            'slug' => 'voluntario',
            'activo' => true,
            'plataforma_acceso' => 'APP_WEB',
        ]);
        DB::table('usuarios')->insert([
            'id_usuario' => 1,
            'id_rol' => 1,
            'nombre' => 'Ana',
            'apellido' => 'Iskali',
            'email' => 'ana@example.test',
            'contrasena_hash' => 'not-used-by-this-test',
            'estatus' => 'ACTIVO',
        ]);
        DB::table('voluntarios')->insert([
            'id_voluntario' => 1,
            'id_usuario' => 1,
            'activo' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_activity_list_returns_future_activities_in_the_app_shape(): void
    {
        DB::table('actividades')->insert([
            [
                'id_actividad' => 1,
                'titulo' => 'Reforestación',
                'descripcion' => 'Jornada comunitaria',
                'fecha_inicio' => '2026-12-05 09:00:00',
                'fecha_fin' => '2026-12-05 14:00:00',
                'zona' => 'san_martin',
                'estado' => 'programada',
                'puntos' => 10,
            ],
            [
                'id_actividad' => 2,
                'titulo' => 'Actividad cancelada',
                'descripcion' => null,
                'fecha_inicio' => '2026-12-06 09:00:00',
                'fecha_fin' => '2026-12-06 12:00:00',
                'zona' => 'tlaxcala',
                'estado' => 'cancelada',
                'puntos' => 5,
            ],
            [
                'id_actividad' => 3,
                'titulo' => 'Actividad pasada',
                'descripcion' => null,
                'fecha_inicio' => '2026-12-02 09:00:00',
                'fecha_fin' => '2026-12-02 12:00:00',
                'zona' => 'ambas',
                'estado' => 'completada',
                'puntos' => 5,
            ],
        ]);
        DB::table('actividad_inscripciones')->insert([
            [
                'id_actividad' => 1,
                'id_voluntario' => 1,
                'estado' => 'inscrito',
            ],
            [
                'id_actividad' => 1,
                'id_voluntario' => 2,
                'estado' => 'inscrito',
            ],
        ]);

        $this->authenticateVolunteer()->getJson('/api/mobile/activities')
            ->assertOk()
            ->assertJsonCount(1, 'activities')
            ->assertJsonPath('activities.0.id', 1)
            ->assertJsonPath('activities.0.status', 'planeada')
            ->assertJsonPath('activities.0.location', 'San Martín')
            ->assertJsonPath('activities.0.date', '2026-12-05')
            ->assertJsonPath('activities.0.time', '09:00')
            ->assertJsonPath('activities.0.confirmed', 2)
            ->assertJsonPath('activities.0.registered', true)
            ->assertJsonPath('activities.0.attendanceRegistered', false)
            ->assertJsonPath('activities.0.credentialAvailable', false);
    }

    public function test_activity_list_includes_an_activity_underway_even_if_its_state_is_still_planned(): void
    {
        DB::table('actividades')->insert([
            'id_actividad' => 1,
            'titulo' => 'Jornada en curso',
            'fecha_inicio' => '2026-12-03 09:00:00',
            'fecha_fin' => '2026-12-03 14:00:00',
            'zona' => 'san_martin',
            'estado' => 'planeada',
            'puntos' => 10,
        ]);

        $this->authenticateVolunteer()->getJson('/api/mobile/activities')
            ->assertOk()
            ->assertJsonCount(1, 'activities')
            ->assertJsonPath('activities.0.id', 1);
    }

    public function test_home_returns_real_volunteer_points_attendance_and_profile(): void
    {
        DB::table('voluntarios')
            ->where('id_voluntario', 1)
            ->update(['zona_asignada' => 'san_martin']);
        DB::table('bolsa_voluntario')->insert([
            'id_voluntario' => 1,
            'puntos_canjeables' => 45,
            'puntos_campamento' => 120,
        ]);
        DB::table('actividades')->insert([
            'id_actividad' => 1,
            'titulo' => 'Actividad asistida',
            'fecha_inicio' => '2026-12-01 09:00:00',
            'fecha_fin' => '2026-12-01 12:30:00',
            'zona' => 'san_martin',
            'estado' => 'completada',
            'puntos' => 10,
        ]);
        DB::table('asistencia_voluntarios')->insert([
            'id_voluntario' => 1,
            'id_actividad' => 1,
            'presente' => true,
        ]);

        $this->authenticateVolunteer()->getJson('/api/mobile/home')
            ->assertOk()
            ->assertJsonPath('home.name', 'Ana Iskali')
            ->assertJsonPath('home.email', 'ana@example.test')
            ->assertJsonPath('home.location', 'San Martín Texmelucan')
            ->assertJsonPath('home.points', 45)
            ->assertJsonPath('home.campPoints', 120)
            ->assertJsonPath('home.eventsAttended', 1)
            ->assertJsonPath('home.socialHours', 3.5);
    }

    public function test_volunteer_can_register_and_cancel_a_programada_activity(): void
    {
        DB::table('actividades')->insert([
            'id_actividad' => 1,
            'titulo' => 'Reforestación',
            'fecha_inicio' => '2026-12-05 09:00:00',
            'fecha_fin' => '2026-12-05 14:00:00',
            'zona' => 'san_martin',
            'estado' => 'programada',
            'puntos' => 10,
        ]);

        $this->authenticateVolunteer()->postJson('/api/mobile/activities/1/signup')
            ->assertCreated()
            ->assertJsonPath('registered', true);
        $this->assertDatabaseHas('actividad_inscripciones', [
            'id_actividad' => 1,
            'id_voluntario' => 1,
            'estado' => 'inscrito',
        ]);

        $this->authenticateVolunteer()->deleteJson('/api/mobile/activities/1/signup')
            ->assertOk()
            ->assertJsonPath('registered', false);
        $this->assertDatabaseHas('actividad_inscripciones', [
            'id_actividad' => 1,
            'id_voluntario' => 1,
            'estado' => 'cancelado',
        ]);
    }

    public function test_volunteer_without_an_active_profile_cannot_load_activities(): void
    {
        DB::table('voluntarios')->where('id_usuario', 1)->update(['activo' => false]);

        $this->authenticateVolunteer()->getJson('/api/mobile/activities')
            ->assertForbidden();
    }

    public function test_registered_volunteer_can_get_a_qr_credential_during_the_credential_window(): void
    {
        DB::table('actividades')->insert([
            'id_actividad' => 1,
            'titulo' => 'Jornada comunitaria',
            'fecha_inicio' => '2026-12-03 12:15:00',
            'fecha_fin' => '2026-12-03 14:00:00',
            'zona' => 'san_martin',
            'estado' => 'programada',
            'puntos' => 10,
        ]);
        DB::table('actividad_inscripciones')->insert([
            'id_actividad' => 1,
            'id_voluntario' => 1,
            'estado' => 'inscrito',
        ]);

        $this->authenticateVolunteer()->getJson('/api/mobile/activities')
            ->assertOk()
            ->assertJsonPath('activities.0.credentialAvailable', true)
            ->assertJsonPath('activities.0.attendanceRegistered', false);

        $response = $this->authenticateVolunteer()
            ->postJson('/api/mobile/activities/1/credential')
            ->assertOk();

        $credential = $response->json('credential');
        $this->assertStringStartsWith('2026-12-03T14:15:00', $credential['expiresAt']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $credential['token']);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $credential['pin']);
        $this->assertStringStartsWith('data:image/png;base64,', $credential['qrImage']);
        $this->assertDatabaseHas('asistencia_voluntarios', [
            'id_actividad' => 1,
            'id_voluntario' => 1,
            'token_qr' => $credential['token'],
            'pin' => $credential['pin'],
            'presente' => false,
        ]);

        $this->mock(PuntosService::class)
            ->shouldReceive('otorgarPorAsistencia')
            ->once();
        $this->assertTrue(
            app(VoluntarioWorkflowService::class)->validarToken($credential['token'])
        );
        $this->assertDatabaseHas('asistencia_voluntarios', [
            'id_actividad' => 1,
            'id_voluntario' => 1,
            'presente' => true,
        ]);
        $this->authenticateVolunteer()->getJson('/api/mobile/activities')
            ->assertOk()
            ->assertJsonPath('activities.0.credentialAvailable', false)
            ->assertJsonPath('activities.0.attendanceRegistered', true);
        $this->authenticateVolunteer()->deleteJson('/api/mobile/activities/1/signup')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'No puedes cancelar la inscripción porque tu asistencia ya está registrada.');
    }

    public function test_cancelling_a_signup_revokes_an_issued_qr_credential(): void
    {
        DB::table('actividades')->insert([
            'id_actividad' => 1,
            'titulo' => 'Jornada comunitaria',
            'fecha_inicio' => '2026-12-03 12:15:00',
            'fecha_fin' => '2026-12-03 14:00:00',
            'zona' => 'san_martin',
            'estado' => 'programada',
            'puntos' => 10,
        ]);
        DB::table('actividad_inscripciones')->insert([
            'id_actividad' => 1,
            'id_voluntario' => 1,
            'estado' => 'inscrito',
        ]);
        $credential = $this->authenticateVolunteer()
            ->postJson('/api/mobile/activities/1/credential')
            ->assertOk()
            ->json('credential');

        $this->authenticateVolunteer()
            ->deleteJson('/api/mobile/activities/1/signup')
            ->assertOk();

        $this->assertDatabaseHas('asistencia_voluntarios', [
            'id_actividad' => 1,
            'id_voluntario' => 1,
            'token_qr' => null,
            'pin' => null,
            'token_expira_en' => null,
            'presente' => false,
        ]);
        $this->assertFalse(
            app(VoluntarioWorkflowService::class)->validarToken($credential['token'])
        );
    }

    public function test_volunteer_cannot_get_a_credential_without_an_active_registration(): void
    {
        DB::table('actividades')->insert([
            'id_actividad' => 1,
            'titulo' => 'Jornada comunitaria',
            'fecha_inicio' => '2026-12-03 12:15:00',
            'fecha_fin' => '2026-12-03 14:00:00',
            'zona' => 'san_martin',
            'estado' => 'programada',
            'puntos' => 10,
        ]);

        $this->authenticateVolunteer()
            ->postJson('/api/mobile/activities/1/credential')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Necesitas una inscripción activa para obtener esta credencial.');

        $this->assertDatabaseCount('asistencia_voluntarios', 0);
    }

    public function test_volunteer_cannot_get_a_credential_before_the_credential_window_opens(): void
    {
        DB::table('actividades')->insert([
            'id_actividad' => 1,
            'titulo' => 'Jornada comunitaria',
            'fecha_inicio' => '2026-12-05 09:00:00',
            'fecha_fin' => '2026-12-05 14:00:00',
            'zona' => 'san_martin',
            'estado' => 'programada',
            'puntos' => 10,
        ]);
        DB::table('actividad_inscripciones')->insert([
            'id_actividad' => 1,
            'id_voluntario' => 1,
            'estado' => 'inscrito',
        ]);

        $this->authenticateVolunteer()
            ->postJson('/api/mobile/activities/1/credential')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Tu credencial se activa 30 minutos antes de la jornada');

        $this->assertDatabaseCount('asistencia_voluntarios', 0);
    }

    private function authenticateVolunteer(): self
    {
        Sanctum::actingAs(Usuario::query()->findOrFail(1));

        return $this;
    }
}
