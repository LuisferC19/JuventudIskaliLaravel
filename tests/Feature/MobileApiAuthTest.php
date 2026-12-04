<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class MobileApiAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
        Schema::create('historial_accesos', function ($table): void {
            $table->increments('id_acceso');
            $table->unsignedInteger('id_usuario')->nullable();
            $table->string('tipo_accion');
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
            $table->dateTime('last_used_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
        });
        DB::table('roles')->insert([
            ['id_rol' => 1, 'slug' => 'voluntario', 'activo' => true, 'plataforma_acceso' => 'APP_WEB'],
            ['id_rol' => 2, 'slug' => 'coordinador', 'activo' => true, 'plataforma_acceso' => 'WEB_APP'],
            ['id_rol' => 3, 'slug' => 'directiva', 'activo' => true, 'plataforma_acceso' => 'WEB_APP'],
            ['id_rol' => 4, 'slug' => 'superadmin', 'activo' => true, 'plataforma_acceso' => 'WEB'],
        ]);
    }

    public function test_active_volunteer_can_login_resume_and_logout(): void
    {
        $this->createUser(1, 'voluntario@example.test');

        $login = $this->postJson('/api/login', [
            'email' => 'VOLUNTARIO@example.test',
            'password' => 'correct-password',
        ])->assertOk()
            ->assertJsonPath('user.role', 'volunteer')
            ->assertJsonPath('user.correo', 'voluntario@example.test');

        $token = $login->json('token');
        $this->assertIsString($token);
        [$tokenId, $plainToken] = explode('|', $token, 2);
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $tokenId,
            'token' => hash('sha256', $plainToken),
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', ['token' => $plainToken]);

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.id', 1);

        $this->withToken($token)->deleteJson('/api/logout')
            ->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/me')
            ->assertUnauthorized();
    }

    public function test_coordinator_and_directiva_can_use_the_coordination_app_role(): void
    {
        $this->createUser(2, 'coordinator@example.test', 2);
        $this->createUser(3, 'directiva@example.test', 3);

        $this->postJson('/api/login', [
            'email' => 'coordinator@example.test',
            'password' => 'correct-password',
        ])->assertOk()
            ->assertJsonPath('user.role', 'coordination');

        $this->postJson('/api/login', [
            'email' => 'directiva@example.test',
            'password' => 'correct-password',
        ])->assertOk()
            ->assertJsonPath('user.role', 'coordination');
    }

    public function test_web_only_superadmin_and_non_active_users_are_denied(): void
    {
        $this->createUser(4, 'admin@example.test', 4);
        $this->createUser(5, 'pending@example.test', 1, 'PENDIENTE');

        $this->postJson('/api/login', [
            'email' => 'admin@example.test',
            'password' => 'correct-password',
        ])->assertForbidden()
            ->assertJsonPath('message', 'Este perfil no tiene acceso a la aplicación móvil.');

        $this->postJson('/api/login', [
            'email' => 'pending@example.test',
            'password' => 'correct-password',
        ])->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_invalid_password_records_failure_without_creating_a_token(): void
    {
        $this->createUser(1, 'voluntario@example.test');

        $this->postJson('/api/login', [
            'email' => 'voluntario@example.test',
            'password' => 'incorrect-password',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('historial_accesos', [
            'tipo_accion' => 'fallo_login',
            'exitoso' => false,
        ]);
    }

    public function test_token_is_revoked_if_the_user_loses_mobile_role_access(): void
    {
        $this->createUser(1, 'voluntario@example.test');

        $token = $this->postJson('/api/login', [
            'email' => 'voluntario@example.test',
            'password' => 'correct-password',
        ])->assertOk()->json('token');

        DB::table('usuarios')->where('id_usuario', 1)->update(['id_rol' => 4]);

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_cors_preflight_is_enabled_for_mobile_api_routes(): void
    {
        $this->call('OPTIONS', '/api/login', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:8081',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type,authorization',
        ])->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:8081');
    }

    private function createUser(
        int $id,
        string $email,
        int $roleId = 1,
        string $status = 'ACTIVO'
    ): void {
        DB::table('usuarios')->insert([
            'id_usuario' => $id,
            'id_rol' => $roleId,
            'nombre' => 'Prueba',
            'apellido' => 'Iskali',
            'email' => $email,
            'contrasena_hash' => Hash::make('correct-password'),
            'estatus' => $status,
        ]);
    }
}
