<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    private Usuario $coordinador;

    private Usuario $voluntario;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');
        $this->crearEsquema();

        DB::table('roles')->insert([
            ['id_rol' => 1, 'nombre' => 'Coordinador', 'slug' => 'coordinador', 'activo' => true, 'plataforma_acceso' => 'WEB_APP'],
            ['id_rol' => 2, 'nombre' => 'Voluntario', 'slug' => 'voluntario', 'activo' => true, 'plataforma_acceso' => 'APP_WEB'],
        ]);

        $this->coordinador = $this->crearUsuario(1, 'coordinadora@example.test', 'tlaxcala');
        $this->voluntario = $this->crearUsuario(2, 'voluntario@example.test');
        $this->asignarPermisos(1, ['events.create', 'events.edit', 'events.subscribe']);
        $this->asignarPermisos(2, ['events.subscribe']);
    }

    public function test_login_emite_token_y_devuelve_usuario_activo_con_rol(): void
    {
        $respuesta = $this->postJson('/api/login', [
            'email' => 'COORDINADORA@example.test',
            'password' => 'clave-segura-123',
        ])->assertOk()
            ->assertJsonPath('user.role', 'coordination')
            ->assertJsonPath('user.sede', 'tlaxcala');

        $token = $respuesta->json('token');
        $this->assertIsString($token);

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.correo', 'coordinadora@example.test');

        $this->withToken($token)
            ->deleteJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $this->tokenId($token)]);
    }

    public function test_login_rechaza_contrasena_incorrecta_y_registra_el_intento(): void
    {
        $this->postJson('/api/login', [
            'email' => 'voluntario@example.test',
            'password' => 'incorrecta',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'Correo o contraseña incorrectos.');

        $this->assertSame(1, $this->voluntario->fresh()->intentos_fallidos);
        $this->assertDatabaseHas('historial_accesos', [
            'id_usuario' => $this->voluntario->id_usuario,
            'tipo_accion' => 'fallo_login',
            'exitoso' => false,
        ]);
    }

    public function test_coordinacion_puede_crear_editar_y_eliminar_actividades(): void
    {
        $this->actingAs($this->coordinador, 'sanctum');

        $datos = $this->datosActividad();
        $creada = $this->postJson('/api/activities', $datos)
            ->assertCreated()
            ->assertJsonPath('activity.title', 'Entrega de apoyos');
        $id = $creada->json('activity.id');

        $datosInvalidos = $datos;
        $datosInvalidos['puntos'] = 50;
        $this->putJson("/api/activities/{$id}", $datosInvalidos)
            ->assertUnprocessable();

        $datos['titulo'] = 'Jornada de apoyo';
        $this->putJson("/api/activities/{$id}", $datos)
            ->assertOk()
            ->assertJsonPath('activity.title', 'Jornada de apoyo');

        $this->deleteJson("/api/activities/{$id}")->assertOk();
        $this->assertDatabaseMissing('actividades', ['id_actividad' => $id]);
    }

    public function test_voluntario_no_puede_crear_actividades(): void
    {
        $this->actingAs($this->voluntario, 'sanctum')
            ->postJson('/api/activities', $this->datosActividad())
            ->assertForbidden();
    }

    public function test_no_se_elimina_una_actividad_con_asistencia(): void
    {
        $this->actingAs($this->coordinador, 'sanctum');
        $respuesta = $this->postJson('/api/activities', $this->datosActividad())->assertCreated();
        $id = $respuesta->json('activity.id');

        DB::table('asistencia_voluntarios')->insert([
            'id_actividad' => $id,
            'presente' => true,
        ]);

        $this->deleteJson("/api/activities/{$id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('actividad');
        $this->assertDatabaseHas('actividades', ['id_actividad' => $id]);
    }

    private function crearUsuario(int $rol, string $email, ?string $sede = null): Usuario
    {
        return Usuario::create([
            'id_rol' => $rol,
            'nombre' => $rol === 1 ? 'María' : 'Luis',
            'apellido' => 'Prueba',
            'email' => $email,
            'contrasena_hash' => Hash::make('clave-segura-123'),
            'estatus' => Usuario::ESTATUS_ACTIVO,
            'sede' => $sede,
            'intentos_fallidos' => 0,
        ]);
    }

    private function asignarPermisos(int $rol, array $slugs): void
    {
        foreach ($slugs as $slug) {
            $idPermiso = DB::table('permisos')->where('slug', $slug)->value('id_permiso');
            if (! $idPermiso) {
                $idPermiso = DB::table('permisos')->insertGetId([
                    'slug' => $slug,
                    'modulo' => 'Planning',
                ], 'id_permiso');
            }

            DB::table('rol_permiso')->insert(['id_rol' => $rol, 'id_permiso' => $idPermiso]);
        }
    }

    private function datosActividad(): array
    {
        return [
            'titulo' => 'Entrega de apoyos',
            'tipo' => 'Entrega',
            'estado' => 'planeada',
            'descripcion' => 'Jornada comunitaria de apoyo.',
            'lugar' => 'Sede Tlaxcala',
            'que_llevar' => 'Ropa cómoda y agua.',
            'fecha_inicio' => '2026-12-10 09:00',
            'fecha_fin' => '2026-12-10 13:00',
            'zona' => 'tlaxcala',
            'estado' => 'planeada',
            'cupo' => 24,
            'puntos' => 10,
        ];
    }

    private function tokenId(string $token): int
    {
        return (int) explode('|', $token, 2)[0];
    }

    private function crearEsquema(): void
    {
        Schema::create('roles', function ($table): void {
            $table->increments('id_rol');
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->string('plataforma_acceso');
            $table->boolean('activo')->default(true);
        });
        Schema::create('permisos', function ($table): void {
            $table->increments('id_permiso');
            $table->string('slug')->unique();
            $table->string('modulo');
        });
        Schema::create('rol_permiso', function ($table): void {
            $table->unsignedInteger('id_rol');
            $table->unsignedInteger('id_permiso');
            $table->primary(['id_rol', 'id_permiso']);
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
            $table->unsignedTinyInteger('intentos_fallidos')->default(0);
            $table->dateTime('fecha_bloqueo_temporal')->nullable();
            $table->dateTime('ultimo_acceso')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('historial_accesos', function ($table): void {
            $table->increments('id_acceso');
            $table->unsignedInteger('id_usuario')->nullable();
            $table->string('tipo_accion', 30);
            $table->dateTime('fecha_hora')->useCurrent();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->boolean('exitoso')->default(true);
        });
        Schema::create('personal_access_tokens', function ($table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
        Schema::create('actividades', function ($table): void {
            $table->increments('id_actividad');
            $table->string('titulo', 200);
            $table->string('tipo', 50)->default('Otro');
            $table->text('descripcion')->nullable();
            $table->string('lugar', 200)->nullable();
            $table->unsignedSmallInteger('cupo')->default(24);
            $table->text('que_llevar')->nullable();
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin')->nullable();
            $table->string('zona', 20);
            $table->string('estado', 20);
            $table->boolean('publicar_en_web')->default(false);
            $table->unsignedTinyInteger('puntos');
            $table->unsignedInteger('id_responsable')->nullable();
            $table->dateTime('creado_en')->useCurrent();
        });
        Schema::create('asistencia_voluntarios', function ($table): void {
            $table->increments('id_asistencia');
            $table->unsignedInteger('id_actividad');
            $table->boolean('presente')->default(true);
        });
    }
}
