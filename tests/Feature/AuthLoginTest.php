<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Services\CmsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthLoginTest extends TestCase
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
            $table->string('nombre');
            $table->string('slug')->unique();
        });
        DB::table('roles')->insert(['id_rol' => 1, 'nombre' => 'Administrador', 'slug' => 'admin']);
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
            $table->timestamp('fecha_bloqueo_temporal')->nullable();
            $table->timestamp('ultimo_acceso')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('historial_accesos', function ($table): void {
            $table->increments('id_acceso');
            $table->unsignedInteger('id_usuario');
            $table->string('tipo_accion');
            $table->timestamp('fecha_hora')->useCurrent();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->boolean('exitoso')->default(true);
        });
        Schema::create('permisos', function ($table): void {
            $table->increments('id_permiso');
            $table->string('slug')->unique();
        });
        Schema::create('rol_permiso', function ($table): void {
            $table->unsignedInteger('id_rol');
            $table->unsignedInteger('id_permiso');
        });
        Schema::create('cms_ajustes', function ($table): void {
            $table->string('clave', 60)->primary();
            $table->text('valor')->nullable();
            $table->string('grupo', 30);
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function test_login_accepts_bcrypt_hashes_with_the_2b_prefix(): void
    {
        $hash = password_hash('correct-password', PASSWORD_BCRYPT);
        $usuario = $this->crearUsuario(substr_replace($hash, '2b', 1, 2));

        $this->post(route('login.authenticate'), [
            'email' => $usuario->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($usuario);
        $this->assertDatabaseHas('historial_accesos', [
            'id_usuario' => $usuario->id_usuario,
            'tipo_accion' => 'login',
            'exitoso' => true,
        ]);
        $this->assertSame(0, $usuario->fresh()->intentos_fallidos);
    }

    public function test_login_support_is_hidden_when_cms_contact_is_empty(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSeeText('¿Necesitas ayuda para ingresar?');
    }

    public function test_failed_login_records_attempt_and_access_history(): void
    {
        $usuario = $this->crearUsuario(password_hash('correct-password', PASSWORD_BCRYPT));
        app(CmsService::class)->guardarAjustes([
            'contacto_correo' => 'coordinacion@example.test',
            'contacto_whatsapp' => '2221234567',
        ]);

        $this->from(route('login'))
            ->post(route('login.authenticate'), [
                'email' => $usuario->email,
                'password' => 'incorrect-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email',
                'intentos_restantes',
            ])
            ->assertSessionHasErrors(['intentos_restantes' => 4]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('¡Hola! Las credenciales ingresadas no coinciden con nuestros registros.')
            ->assertSeeText('Te quedan 4 de 5 intentos')
            ->assertSeeText('¿Necesitas ayuda para ingresar?');

        $this->assertSame(1, $usuario->fresh()->intentos_fallidos);
        $this->assertDatabaseHas('historial_accesos', [
            'id_usuario' => $usuario->id_usuario,
            'tipo_accion' => 'fallo_login',
            'exitoso' => false,
        ]);
    }

    public function test_unknown_login_is_rate_limited_and_shows_support_after_five_attempts(): void
    {
        app(CmsService::class)->guardarAjustes([
            'contacto_correo' => 'coordinacion@example.test',
            'contacto_whatsapp' => '2221234567',
        ]);

        for ($intento = 0; $intento < 5; $intento++) {
            $this->from(route('login'))
                ->post(route('login.authenticate'), [
                    'email' => 'unknown@example.test',
                    'password' => 'incorrect-password',
                ]);
        }

        $this->assertGuest();
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Acceso pausado por seguridad')
            ->assertSeeText('Intentos agotados')
            ->assertSeeText('¿Necesitas ayuda para ingresar? Contacta a Coordinación')
            ->assertSeeText('coordinacion@example.test')
            ->assertSeeText('2221234567');

        $this->from(route('login'))
            ->post(route('login.authenticate'), [
                'email' => 'unknown@example.test',
                'password' => 'incorrect-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('acceso_limitado');
    }

    public function test_successful_login_clears_the_rate_limiter_for_that_email_and_ip(): void
    {
        $usuario = $this->crearUsuario(password_hash('correct-password', PASSWORD_BCRYPT));

        $this->post(route('login.authenticate'), [
            'email' => $usuario->email,
            'password' => 'incorrect-password',
        ]);
        $this->post(route('login.authenticate'), [
            'email' => $usuario->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('dashboard'));

        $this->post(route('logout'));
        $this->from(route('login'))
            ->post(route('login.authenticate'), [
                'email' => $usuario->email,
                'password' => 'incorrect-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['intentos_restantes' => 4]);
    }

    public function test_pending_account_with_correct_password_is_not_logged_in(): void
    {
        $usuario = $this->crearUsuario(password_hash('correct-password', PASSWORD_BCRYPT));
        $usuario->update(['estatus' => Usuario::ESTATUS_PENDIENTE]);

        $this->from(route('login'))
            ->post(route('login.authenticate'), [
                'email' => $usuario->email,
                'password' => 'correct-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Tu cuenta está pendiente de aprobación por la Directiva.']);

        $this->assertGuest();
        $this->assertSame(0, $usuario->fresh()->intentos_fallidos);
    }

    public function test_fifth_incorrect_password_blocks_account_and_correct_password_gets_neutral_message(): void
    {
        $usuario = $this->crearUsuario(password_hash('correct-password', PASSWORD_BCRYPT));
        app(CmsService::class)->guardarAjustes([
            'contacto_correo' => 'coordinacion@example.test',
            'contacto_whatsapp' => '2221234567',
        ]);

        for ($intento = 0; $intento < 5; $intento++) {
            $this->post(route('login.authenticate'), [
                'email' => $usuario->email,
                'password' => 'incorrect-password',
            ]);
        }

        $usuario->refresh();
        $this->assertSame(Usuario::ESTATUS_BLOQUEADO, $usuario->estatus);
        $this->assertNotNull($usuario->fecha_bloqueo_temporal);
        $this->assertSame(5, $usuario->intentos_fallidos);

        $this->from(route('login'))
            ->post(route('login.authenticate'), [
                'email' => $usuario->email,
                'password' => 'correct-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email',
                'cuenta_bloqueada',
            ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Cuenta bloqueada')
            ->assertSeeText('¿Necesitas ayuda para ingresar? Contacta a Coordinación')
            ->assertSeeText('coordinacion@example.test')
            ->assertSeeText('2221234567');

        $this->assertGuest();
        $this->assertSame(5, $usuario->fresh()->intentos_fallidos);
    }

    public function test_login_normaliza_correo_con_mayusculas_y_espacios(): void
    {
        $usuario = $this->crearUsuario(password_hash('correct-password', PASSWORD_BCRYPT));

        $this->post(route('login.authenticate'), [
            'email' => '  LOGIN@EXAMPLE.TEST  ',
            'password' => 'correct-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_login_rechaza_contrasena_mayor_a_255_caracteres(): void
    {
        $this->from(route('login'))
            ->post(route('login.authenticate'), [
                'email' => 'login@example.test',
                'password' => str_repeat('a', 256),
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'password' => 'La contraseña no puede superar 255 caracteres.',
            ]);
    }

    public function test_login_tiene_limite_por_ip(): void
    {
        for ($intento = 0; $intento < 20; $intento++) {
            $this->post(route('login.authenticate'), [
                'email' => 'unknown@example.test',
                'password' => 'incorrect-password',
            ]);
        }

        $this->post(route('login.authenticate'), [
            'email' => 'unknown@example.test',
            'password' => 'incorrect-password',
        ])->assertStatus(429);
    }

    private function crearUsuario(string $hash): Usuario
    {
        return Usuario::create([
            'id_rol' => 1,
            'nombre' => 'Prueba',
            'apellido' => 'Login',
            'email' => 'login@example.test',
            'contrasena_hash' => $hash,
            'estatus' => Usuario::ESTATUS_ACTIVO,
            'intentos_fallidos' => 0,
        ]);
    }
}
