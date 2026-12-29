<?php

namespace Tests\Feature;

use App\Mail\RecuperacionPasswordMail;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RecuperarCuentaTest extends TestCase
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
        Mail::fake();

        Schema::create('usuarios', function ($table): void {
            $table->increments('id_usuario');
            $table->unsignedInteger('id_rol')->default(1);
            $table->string('nombre');
            $table->string('apellido');
            $table->string('email')->unique();
            $table->string('contrasena_hash');
            $table->string('estatus')->default('ACTIVO');
            $table->unsignedInteger('intentos_fallidos')->default(0);
            $table->timestamp('fecha_bloqueo_temporal')->nullable();
            $table->timestamp('ultimo_acceso')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('recuperacion_contrasena', function ($table): void {
            $table->increments('id_recuperacion');
            $table->unsignedInteger('id_usuario');
            $table->string('token');
            $table->dateTime('fecha_solicitud');
            $table->dateTime('fecha_expiracion');
            $table->boolean('usado')->default(false);
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->string('proposito', 20)->default('recuperar');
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
    }

    public function test_codigo_correcto_abre_el_pase_y_actualiza_la_contrasena(): void
    {
        $usuario = $this->crearUsuario();
        $this->solicitarCodigo($usuario->email);
        $codigo = $this->codigoEnviado();
        $recuperacion = DB::table('recuperacion_contrasena')->first();

        $this->assertNotSame($codigo, $recuperacion->token);
        $this->assertTrue(Hash::check($codigo, $recuperacion->token));
        $this->assertSame('recuperar', $recuperacion->proposito);
        $segundosVigencia = \Illuminate\Support\Carbon::parse($recuperacion->fecha_solicitud)
            ->diffInSeconds($recuperacion->fecha_expiracion);
        $this->assertGreaterThanOrEqual(599, $segundosVigencia);
        $this->assertLessThanOrEqual(600, $segundosVigencia);

        $this->post(route('recuperar_password.code'), ['codigo' => $codigo])
            ->assertRedirect(route('recuperar_password.reset'));
        $this->get(route('recuperar_password.reset'))
            ->assertOk()
            ->assertSeeText('Crea tu nueva contraseña');

        $pase = $this->app['session.store']->get('recuperacion.pase.valor');
        $this->post(route('recuperar_password.update'), [
            'pase' => $pase,
            'password' => 'NuevaClave8',
            'password_confirm' => 'NuevaClave8',
        ])->assertRedirect(route('recuperar_password'));

        $this->assertTrue(Hash::check('NuevaClave8', $usuario->fresh()->contrasena_hash));
        $this->get(route('recuperar_password'))
            ->assertOk()
            ->assertSeeText('¡Contraseña actualizada!');
        $this->assertDatabaseHas('recuperacion_contrasena', [
            'id_recuperacion' => $recuperacion->id_recuperacion,
            'usado' => true,
        ]);
    }

    public function test_codigo_incorrecto_aumenta_el_contador(): void
    {
        $usuario = $this->crearUsuario();
        $this->solicitarCodigo($usuario->email);

        $this->post(route('recuperar_password.code'), ['codigo' => '000000'])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_codigo_error', true);

        $this->assertDatabaseHas('recuperacion_contrasena', ['intentos' => 1, 'usado' => false]);
    }

    public function test_codigo_vencido_no_abre_el_pase(): void
    {
        $usuario = $this->crearUsuario();
        $this->solicitarCodigo($usuario->email);
        $codigo = $this->codigoEnviado();
        DB::table('recuperacion_contrasena')->update(['fecha_expiracion' => now()->subSecond()]);

        $this->post(route('recuperar_password.code'), ['codigo' => $codigo])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_codigo_error', true);

        $this->assertNull($this->app['session.store']->get('recuperacion.pase'));
        $this->assertDatabaseHas('recuperacion_contrasena', ['intentos' => 1, 'usado' => false]);
    }

    public function test_quinto_codigo_incorrecto_invalida_la_solicitud(): void
    {
        $usuario = $this->crearUsuario();
        $this->solicitarCodigo($usuario->email);

        for ($intento = 0; $intento < 5; $intento++) {
            $this->post(route('recuperar_password.code'), ['codigo' => '000000']);
        }

        $this->assertDatabaseHas('recuperacion_contrasena', ['intentos' => 5, 'usado' => true]);
        $this->assertSame('solicitar', $this->app['session.store']->get('recuperacion.paso'));
    }

    public function test_solo_permite_tres_envios_en_una_hora(): void
    {
        $usuario = $this->crearUsuario();
        $this->solicitarCodigo($usuario->email);

        $this->travel(61)->seconds();
        $this->post(route('recuperar_password.store'), ['email' => $usuario->email])
            ->assertRedirect(route('recuperar_password'));
        $this->travel(61)->seconds();
        $this->post(route('recuperar_password.store'), ['email' => $usuario->email])
            ->assertRedirect(route('recuperar_password'));
        $this->travel(61)->seconds();
        $this->post(route('recuperar_password.store'), ['email' => $usuario->email])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_aviso', 'limite');

        Mail::assertSent(RecuperacionPasswordMail::class, 3);
        $this->assertSame(0, $this->app['session.store']->get('recuperacion.envios_restantes'));
    }

    public function test_reenvio_espera_sesenta_segundos(): void
    {
        $usuario = $this->crearUsuario();
        $this->solicitarCodigo($usuario->email);

        $this->post(route('recuperar_password.store'), ['email' => $usuario->email])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_aviso', 'limite');
        $this->travel(60)->seconds();
        $this->post(route('recuperar_password.store'), ['email' => $usuario->email])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_enviado', true);

        Mail::assertSent(RecuperacionPasswordMail::class, 2);
    }

    public function test_correo_inexistente_recibe_el_mismo_estado_sin_enviar_codigo(): void
    {
        $this->solicitarCodigo('no-existe@example.test');

        $this->assertSame('codigo', $this->app['session.store']->get('recuperacion.paso'));
        $this->assertSame('no-existe@example.test', $this->app['session.store']->get('recuperacion.email'));
        Mail::assertNothingSent();
        $this->get(route('recuperar_password'))
            ->assertOk()
            ->assertSeeText('te enviamos un código de 6 dígitos')
            ->assertDontSeeText('enlace');
    }

    public function test_cuenta_bloqueada_no_recibe_codigo_y_muestra_el_mismo_estado(): void
    {
        $usuario = $this->crearUsuario(['estatus' => Usuario::ESTATUS_BLOQUEADO]);
        $this->solicitarCodigo($usuario->email);

        $this->assertSame('codigo', $this->app['session.store']->get('recuperacion.paso'));
        $this->assertDatabaseCount('recuperacion_contrasena', 0);
        Mail::assertNothingSent();
    }

    public function test_cuenta_inactiva_no_recibe_codigo(): void
    {
        $usuario = $this->crearUsuario(['estatus' => Usuario::ESTATUS_INACTIVO]);
        $this->solicitarCodigo($usuario->email);

        $this->assertDatabaseCount('recuperacion_contrasena', 0);
        Mail::assertNothingSent();
    }

    public function test_no_se_puede_abrir_nueva_contrasena_escribiendo_la_url(): void
    {
        $this->get(route('recuperar_password.reset'))
            ->assertRedirect(route('recuperar_password'));
    }

    private function solicitarCodigo(string $email): void
    {
        $this->post(route('recuperar_password.store'), ['email' => $email])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_enviado', true);
    }

    private function codigoEnviado(): string
    {
        $codigo = null;
        Mail::assertSent(RecuperacionPasswordMail::class, function (RecuperacionPasswordMail $mail) use (&$codigo): bool {
            $codigo = $mail->codigo;

            return true;
        });

        return $codigo;
    }

    /**
     * @param array<string, mixed> $atributos
     */
    private function crearUsuario(array $atributos = []): Usuario
    {
        return Usuario::create(array_merge([
            'id_rol' => 1,
            'nombre' => 'Prueba',
            'apellido' => 'Recuperación',
            'email' => 'recuperar@example.test',
            'contrasena_hash' => Hash::make('ClaveAnterior8'),
            'estatus' => Usuario::ESTATUS_ACTIVO,
            'intentos_fallidos' => 0,
        ], $atributos));
    }
}
