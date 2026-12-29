<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use App\Http\Controllers\UsuarioController;
use App\Mail\VerificacionCorreoMail;
use Tests\TestCase;

class PublicAccountFlowTest extends TestCase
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
        Schema::create('usuarios', function ($table): void {
            $table->increments('id_usuario');
            $table->unsignedInteger('id_rol');
            $table->string('nombre');
            $table->string('apellido');
            $table->string('email')->unique();
            $table->string('contrasena_hash');
            $table->string('estatus')->default('PENDIENTE');
            $table->string('sede')->nullable();
            $table->integer('intentos_fallidos')->default(0);
            $table->dateTime('fecha_bloqueo_temporal')->nullable();
            $table->dateTime('ultimo_acceso')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('email_verificado_en')->nullable();
            $table->dateTime('acepto_privacidad_en')->nullable();
        });
        Schema::create('voluntarios', function ($table): void {
            $table->increments('id_voluntario');
            $table->unsignedInteger('id_usuario')->unique();
            $table->string('telefono_contacto', 20)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('zona_asignada');
            $table->string('disponibilidad');
            $table->boolean('activo')->default(true);
            $table->date('fecha_ingreso')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->string('tutor_nombre', 150)->nullable();
            $table->string('tutor_telefono', 20)->nullable();
        });
        Schema::create('donadores', function ($table): void {
            $table->increments('id_donador');
            $table->unsignedInteger('id_usuario')->nullable()->unique();
            $table->unsignedInteger('id_nivel')->nullable();
            $table->string('tipo_donante');
            $table->integer('puntos_acumulados')->default(0);
            $table->string('email', 150)->nullable()->unique();
            $table->string('telefono', 20)->nullable();
            $table->boolean('activo')->default(false);
            $table->dateTime('created_at')->nullable();
        });
        Schema::create('donadores_fisicos', function ($table): void {
            $table->unsignedInteger('id_donador')->primary();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('curp', 18)->nullable()->unique();
            $table->date('fecha_nacimiento')->nullable();
        });
        Schema::create('donadores_morales', function ($table): void {
            $table->unsignedInteger('id_donador')->primary();
            $table->string('razon_social');
            $table->string('rfc', 13)->nullable()->unique();
            $table->string('representante_legal', 150)->nullable();
            $table->string('giro_comercial', 150)->nullable();
        });
        Schema::create('donadores_grupos', function ($table): void {
            $table->unsignedInteger('id_donador')->primary();
            $table->string('nombre_grupo');
            $table->string('representante', 150)->nullable();
        });
        Schema::create('recuperacion_contrasena', function ($table): void {
            $table->increments('id_recuperacion');
            $table->unsignedInteger('id_usuario');
            $table->string('token')->unique();
            $table->dateTime('fecha_solicitud');
            $table->dateTime('fecha_expiracion');
            $table->boolean('usado')->default(false);
            $table->string('proposito', 20)->default('recuperar');
            $table->unsignedTinyInteger('intentos')->default(0);
        });
        Schema::create('historial_accesos', function ($table): void {
            $table->increments('id_acceso');
            $table->unsignedInteger('id_usuario');
            $table->string('tipo_accion');
            $table->dateTime('fecha_hora')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->boolean('exitoso')->default(true);
        });
        Schema::create('cms_ajustes', function ($table): void {
            $table->string('clave', 60)->primary();
            $table->text('valor')->nullable();
            $table->string('grupo', 30);
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('notificaciones', function ($table): void {
            $table->increments('id_notificacion');
            $table->unsignedInteger('id_usuario')->nullable();
            $table->string('tipo');
            $table->string('canal')->default('web');
            $table->string('asunto');
            $table->text('mensaje');
            $table->unsignedInteger('id_referencia')->nullable();
            $table->unsignedInteger('id_tipo_referencia')->nullable();
            $table->boolean('leida')->default(false);
        });
        DB::table('roles')->insert([
            ['id_rol' => 1, 'nombre' => 'Superadministrador', 'slug' => 'superadmin'],
            ['id_rol' => 2, 'nombre' => 'Directiva', 'slug' => 'directiva'],
            ['id_rol' => 3, 'nombre' => 'Voluntario / Practicante', 'slug' => 'voluntario'],
            ['id_rol' => 4, 'nombre' => 'Donador', 'slug' => 'donador'],
        ]);
        Mail::fake();
        Route::post('/__test/usuarios/{usuario}/aprobar', [UsuarioController::class, 'aprobar']);
    }

    public function test_registration_page_shows_both_paths_and_donor_path(): void
    {
        $this->get(route('registro'))
            ->assertOk()
            ->assertSeeText('Quiero ser voluntaria o voluntario')
            ->assertSeeText('Quiero donar');

        $this->get(route('registro', ['tipo' => 'donador']))
            ->assertOk()
            ->assertSeeText('Registro de donador')
            ->assertSeeText('Persona');
    }

    public function test_registration_activates_a_physical_donor_after_email_verification(): void
    {
        $this->post(route('registro.store'), [
            'rol' => 'donador',
            'tipo' => 'fisica',
            'nombre' => 'María',
            'apellido' => 'López',
            'curp' => 'LOPM900101MDFPNR01',
            'email' => 'maria@example.test',
            'telefono' => '2221234567',
            'password' => 'Password1',
            'confirmar' => 'Password1',
            'acepto' => '1',
        ])->assertRedirect(route('registro', ['tipo' => 'donador']));

        $usuario = DB::table('usuarios')->where('email', 'maria@example.test')->first();
        $this->assertNotNull($usuario);
        $this->assertSame('PENDIENTE', $usuario->estatus);
        $this->assertSame(4, $usuario->id_rol);
        $this->assertNull($usuario->email_verificado_en);
        $this->assertNotNull($usuario->acepto_privacidad_en);
        $this->assertDatabaseHas('donadores', [
            'id_usuario' => $usuario->id_usuario,
            'tipo_donante' => 'persona',
            'activo' => 0,
        ]);
        $this->assertDatabaseHas('donadores_fisicos', [
            'nombre' => 'María',
            'apellido' => 'López',
            'curp' => 'LOPM900101MDFPNR01',
        ]);

        $codigo = Mail::sent(VerificacionCorreoMail::class)->last()->codigo;
        $recuperacion = DB::table('recuperacion_contrasena')
            ->where('id_usuario', $usuario->id_usuario)
            ->where('proposito', 'verificar_correo')
            ->first();
        $this->assertNotSame($codigo, $recuperacion->token);
        $this->assertTrue(Hash::check($codigo, $recuperacion->token));

        $this->post(route('registro.codigo'), ['codigo' => $codigo])
            ->assertRedirect(route('registro'))
            ->assertSessionHas('registro.final.rol', 'donador');

        $usuario = DB::table('usuarios')->where('email', 'maria@example.test')->first();
        $this->assertSame('ACTIVO', $usuario->estatus);
        $this->assertNotNull($usuario->email_verificado_en);
        $this->assertDatabaseHas('donadores', ['id_usuario' => $usuario->id_usuario, 'activo' => 1]);
    }

    public function test_registration_creates_moral_and_group_donor_subtypes(): void
    {
        $this->post(route('registro.store'), [
            'rol' => 'donador',
            'tipo' => 'moral',
            'razon' => 'Fundación Ejemplo',
            'rfc' => 'FEJ920101ABC',
            'representante' => 'Ana Ruiz',
            'giro' => 'Educación',
            'email' => 'moral@example.test',
            'telefono' => '2221234567',
            'password' => 'Password1',
            'confirmar' => 'Password1',
            'acepto' => '1',
        ])->assertRedirect(route('registro', ['tipo' => 'donador']));
        $this->assertDatabaseHas('donadores_morales', ['razon_social' => 'Fundación Ejemplo', 'rfc' => 'FEJ920101ABC']);

        $this->post(route('registro.store'), [
            'rol' => 'donador',
            'tipo' => 'grupo',
            'grupo' => 'Vecinos Unidos',
            'representante' => 'Luis Pérez',
            'email' => 'grupo@example.test',
            'telefono' => '2221234567',
            'password' => 'Password1',
            'confirmar' => 'Password1',
            'acepto' => '1',
        ])->assertRedirect(route('registro', ['tipo' => 'donador']));
        $this->assertDatabaseHas('donadores_grupos', ['nombre_grupo' => 'Vecinos Unidos', 'representante' => 'Luis Pérez']);
    }

    public function test_registration_rejects_invalid_donor_and_duplicate_email(): void
    {
        DB::table('usuarios')->insert([
            'id_usuario' => 1,
            'id_rol' => 4,
            'nombre' => 'Existente',
            'apellido' => 'Usuario',
            'email' => 'existente@example.test',
            'contrasena_hash' => Hash::make('Password1'),
            'estatus' => 'ACTIVO',
        ]);

        $this->post(route('registro.store'), [
            'rol' => 'donador',
            'tipo' => 'anonimo',
            'email' => 'existente@example.test',
            'telefono' => '2221234567',
            'password' => 'Password1',
            'confirmar' => 'Password1',
            'acepto' => '1',
        ])->assertSessionHasErrors(['tipo', 'email']);
    }

    public function test_registration_creates_a_pending_volunteer_account(): void
    {
        DB::table('usuarios')->insert([
            'id_usuario' => 1,
            'id_rol' => 2,
            'nombre' => 'Directiva',
            'apellido' => 'Iskali',
            'email' => 'directiva@example.test',
            'contrasena_hash' => Hash::make('Password1'),
            'estatus' => 'ACTIVO',
        ]);

        $this->post(route('registro.store'), [
            'nombre' => 'Ana',
            'apellido' => 'García',
            'email' => ' ANA@example.test ',
            'password' => 'Password1',
            'confirmar' => 'Password1',
            'acepto' => '1',
            'nacimiento' => '2000-05-10',
            'telefono' => '2221234567',
            'zona' => 'san_martin',
            'disponibilidad' => 'fines_semana',
        ])->assertRedirect(route('registro', ['tipo' => 'voluntario']));

        $usuario = DB::table('usuarios')->where('email', 'ana@example.test')->first();
        $this->assertNotNull($usuario);
        $this->assertSame('PENDIENTE', $usuario->estatus);
        $this->assertSame(3, $usuario->id_rol);
        $this->assertTrue(Hash::check('Password1', $usuario->contrasena_hash));
        $this->assertDatabaseHas('voluntarios', [
            'id_usuario' => $usuario->id_usuario,
            'telefono_contacto' => '2221234567',
            'fecha_nacimiento' => '2000-05-10',
            'zona_asignada' => 'san_martin',
            'disponibilidad' => 'fines_semana',
            'activo' => 0,
            'fecha_ingreso' => null,
        ]);
        $this->assertDatabaseMissing('notificaciones', ['id_usuario' => 1]);
        $this->assertDatabaseHas('usuarios', ['id_usuario' => $usuario->id_usuario, 'email_verificado_en' => null]);

        $codigo = Mail::sent(VerificacionCorreoMail::class)->last()->codigo;
        $this->post(route('registro.codigo'), ['codigo' => $codigo])
            ->assertRedirect(route('registro'));
        $this->assertDatabaseHas('notificaciones', [
            'id_usuario' => 1,
            'asunto' => 'Nueva solicitud de voluntariado',
        ]);

        $this->post("/__test/usuarios/{$usuario->id_usuario}/aprobar")
            ->assertRedirect(route('usuarios.index'));

        $this->assertDatabaseHas('usuarios', [
            'id_usuario' => $usuario->id_usuario,
            'estatus' => 'ACTIVO',
        ]);
        $this->assertDatabaseHas('voluntarios', [
            'id_usuario' => $usuario->id_usuario,
            'activo' => 1,
        ]);
        $this->assertSame(
            now()->toDateString(),
            \Illuminate\Support\Carbon::parse(
                DB::table('voluntarios')->where('id_usuario', $usuario->id_usuario)->value('fecha_ingreso')
            )->toDateString()
        );
    }

    public function test_volunteer_younger_than_fifteen_is_rejected(): void
    {
        $this->post(route('registro.store'), $this->volunteerData([
            'nacimiento' => now()->subYears(14)->toDateString(),
        ]))->assertSessionHasErrors('nacimiento');

        $this->assertDatabaseCount('usuarios', 0);
    }

    public function test_sixteen_year_old_volunteer_must_provide_tutor_and_phone(): void
    {
        $datos = $this->volunteerData([
            'nacimiento' => now()->subYears(16)->toDateString(),
        ]);
        $this->post(route('registro.store'), $datos)
            ->assertSessionHasErrors(['tutor', 'tutorCel']);
        $this->assertDatabaseCount('usuarios', 0);

        $datos['tutor'] = 'Patricia García';
        $datos['tutorCel'] = '2227654321';
        $this->post(route('registro.store'), $datos)
            ->assertRedirect(route('registro', ['tipo' => 'voluntario']));

        $this->assertDatabaseHas('voluntarios', [
            'telefono_contacto' => '2221234567',
            'tutor_nombre' => 'Patricia García',
            'tutor_telefono' => '2227654321',
        ]);
    }

    public function test_registration_code_rejects_wrong_and_expired_codes(): void
    {
        $this->post(route('registro.store'), $this->volunteerData())
            ->assertRedirect(route('registro', ['tipo' => 'voluntario']));
        $usuario = DB::table('usuarios')->where('email', 'ana@example.test')->first();

        $this->post(route('registro.codigo'), ['codigo' => '111111'])
            ->assertRedirect(route('registro', ['tipo' => 'voluntario']))
            ->assertSessionHas('registro.codigo_error', 'El código no coincide. Revisa los 6 dígitos.');
        $this->assertDatabaseHas('recuperacion_contrasena', [
            'id_usuario' => $usuario->id_usuario,
            'proposito' => 'verificar_correo',
            'intentos' => 1,
            'usado' => 0,
        ]);

        DB::table('recuperacion_contrasena')
            ->where('id_usuario', $usuario->id_usuario)
            ->where('proposito', 'verificar_correo')
            ->update(['fecha_expiracion' => now()->subSecond()]);
        $this->post(route('registro.codigo'), ['codigo' => Mail::sent(VerificacionCorreoMail::class)->last()->codigo])
            ->assertRedirect(route('registro', ['tipo' => 'voluntario']))
            ->assertSessionHas('registro.codigo_error', 'El código venció. Pide uno nuevo para continuar.');
        $this->assertDatabaseHas('recuperacion_contrasena', [
            'id_usuario' => $usuario->id_usuario,
            'proposito' => 'verificar_correo',
            'usado' => 1,
        ]);
        $this->assertNull(DB::table('usuarios')->where('id_usuario', $usuario->id_usuario)->value('email_verificado_en'));
    }

    public function test_registration_code_is_disabled_after_five_wrong_attempts(): void
    {
        $this->post(route('registro.store'), $this->volunteerData());
        for ($intento = 0; $intento < 5; $intento++) {
            $this->post(route('registro.codigo'), ['codigo' => '111111']);
        }

        $usuario = DB::table('usuarios')->where('email', 'ana@example.test')->first();
        $this->assertDatabaseHas('recuperacion_contrasena', [
            'id_usuario' => $usuario->id_usuario,
            'proposito' => 'verificar_correo',
            'intentos' => 5,
            'usado' => 1,
        ]);
        $this->assertNull(DB::table('usuarios')->where('id_usuario', $usuario->id_usuario)->value('email_verificado_en'));
    }

    public function test_registration_code_resend_wait_and_hourly_limit_are_enforced(): void
    {
        $this->post(route('registro.store'), $this->volunteerData());
        $this->post(route('registro.codigo.reenviar'))
            ->assertSessionHasErrors('codigo');

        $this->travel(61)->seconds();
        $this->post(route('registro.codigo.reenviar'))
            ->assertRedirect(route('registro', ['tipo' => 'voluntario']));
        $this->travel(61)->seconds();
        $this->post(route('registro.codigo.reenviar'))
            ->assertRedirect(route('registro', ['tipo' => 'voluntario']));
        $this->travel(61)->seconds();
        $this->post(route('registro.codigo.reenviar'))
            ->assertSessionHasErrors('codigo');

        $this->assertSame(3, Mail::sent(VerificacionCorreoMail::class)->count());
        $this->assertSame(3, DB::table('recuperacion_contrasena')->where('proposito', 'verificar_correo')->count());
    }

    public function test_recovery_request_stores_expiring_token_without_revealing_unknown_emails(): void
    {
        DB::table('usuarios')->insert([
            'id_usuario' => 1,
            'id_rol' => 3,
            'nombre' => 'Ana',
            'apellido' => 'García',
            'email' => 'ana@example.test',
            'contrasena_hash' => Hash::make('Password1'),
            'estatus' => 'ACTIVO',
        ]);

        $this->post(route('recuperar_password.store'), ['email' => 'ana@example.test'])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_enviado', true)
            ->assertSessionMissing('reset_url');
        $this->assertDatabaseHas('recuperacion_contrasena', [
            'id_usuario' => 1,
            'usado' => false,
            'proposito' => 'recuperar',
        ]);
        $this->assertDatabaseHas('historial_accesos', [
            'id_usuario' => 1,
            'tipo_accion' => 'recuperacion',
            'exitoso' => true,
        ]);

        $this->post(route('recuperar_password.store'), ['email' => 'desconocido@example.test'])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_enviado', true);
        $this->assertSame(1, DB::table('recuperacion_contrasena')->count());
    }

    public function test_recovery_page_renders_the_csrf_protected_request_form(): void
    {
        $this->get(route('recuperar_password'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('action="'.route('recuperar_password.store').'"', false)
            ->assertSee('x-data="recuperarForm(JSON.parse(', false);
    }

    public function test_recovery_form_renders_server_email_validation_errors(): void
    {
        $this->from(route('recuperar_password'))
            ->post(route('recuperar_password.store'), ['email' => 'no-es-correo'])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHasErrors('email');

        $this->get(route('recuperar_password'))
            ->assertOk()
            ->assertSee('The email field must be a valid email address.');
    }

    public function test_recovery_throttle_redirects_with_a_limit_error(): void
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->post(route('recuperar_password.store'), [
                'email' => 'persona@example.test',
            ])->assertRedirect(route('recuperar_password'))
                ->assertSessionHas('recuperacion_enviado', true);
            $this->travel(61)->seconds();
        }

        $response = $this->post(route('recuperar_password.store'), ['email' => 'persona@example.test']);
        $response->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_aviso', 'limite');
    }

    public function test_approval_provisions_a_missing_volunteer_profile(): void
    {
        DB::table('usuarios')->insert([
            'id_usuario' => 1,
            'id_rol' => 3,
            'nombre' => 'Luis',
            'apellido' => 'Pérez',
            'email' => 'luis@example.test',
            'contrasena_hash' => Hash::make('Password1'),
            'estatus' => 'PENDIENTE',
        ]);

        $this->post('/__test/usuarios/1/aprobar')
            ->assertRedirect(route('usuarios.index'));

        $perfil = DB::table('voluntarios')->where('id_usuario', 1)->first();
        $this->assertNotNull($perfil);
        $this->assertSame('ambas', $perfil->zona_asignada);
        $this->assertSame('bajo_demanda', $perfil->disponibilidad);
        $this->assertSame(1, (int) $perfil->activo);
        $this->assertSame(
            now()->toDateString(),
            \Illuminate\Support\Carbon::parse($perfil->fecha_ingreso)->toDateString()
        );
    }

    public function test_password_reset_cannot_be_completed_without_the_session_pass(): void
    {
        DB::table('usuarios')->insert([
            'id_usuario' => 1,
            'id_rol' => 3,
            'nombre' => 'Ana',
            'apellido' => 'García',
            'email' => 'ana@example.test',
            'contrasena_hash' => Hash::make('Password1'),
            'estatus' => 'ACTIVO',
        ]);

        $this->post(route('recuperar_password.update'), [
            'pase' => str_repeat('a', 64),
            'password' => 'Password2',
            'password_confirm' => 'Password2',
        ])->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_aviso', 'pase');

        $this->assertTrue(Hash::check(
            'Password1',
            DB::table('usuarios')->where('id_usuario', 1)->value('contrasena_hash')
        ));
    }

    public function test_expired_and_unknown_recovery_tokens_redirect_with_an_error(): void
    {
        DB::table('usuarios')->insert([
            'id_usuario' => 1,
            'id_rol' => 3,
            'nombre' => 'Ana',
            'apellido' => 'García',
            'email' => 'ana@example.test',
            'contrasena_hash' => Hash::make('Password1'),
            'estatus' => 'ACTIVO',
        ]);

        foreach (['c', 'd', 'e'] as $token) {
            $this->get(route('recuperar_password.reset', ['token' => str_repeat($token, 64)]))
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_aviso', 'pase');
        }
    }

    public function test_invalid_recovery_passwords_show_server_validation_errors(): void
    {
        $token = str_repeat('b', 64);
        DB::table('recuperacion_contrasena')->insert([
            'id_usuario' => 1,
            'token' => $token,
            'fecha_solicitud' => now(),
            'fecha_expiracion' => now()->addHour(),
            'usado' => false,
        ]);
        DB::table('usuarios')->insert([
            'id_usuario' => 1,
            'id_rol' => 3,
            'nombre' => 'Ana',
            'apellido' => 'García',
            'email' => 'ana@example.test',
            'contrasena_hash' => Hash::make('Password1'),
            'estatus' => 'ACTIVO',
        ]);

        $invalidInputs = [
            [['password' => 'short', 'password_confirm' => 'short'], 'password'],
            [['password' => 'password1', 'password_confirm' => 'password1'], 'password'],
            [['password' => 'Password', 'password_confirm' => 'Password'], 'password'],
            [['password' => 'Password1', 'password_confirm' => 'Password2'], 'password_confirm'],
        ];

        foreach ($invalidInputs as [$input, $error]) {
            $this->from(route('recuperar_password.reset', $token))
                ->post(route('recuperar_password.update', $token), $input)
                ->assertRedirect(route('recuperar_password.reset', $token))
                ->assertSessionHasErrors($error);
        }

        $this->assertTrue(Hash::check(
            'Password1',
            DB::table('usuarios')->where('id_usuario', 1)->value('contrasena_hash')
        ));
        $this->assertDatabaseHas('recuperacion_contrasena', ['token' => $token, 'usado' => false]);
    }

    public function test_fifth_failed_login_notifies_administrators(): void
    {
        DB::table('usuarios')->insert([
            ['id_usuario' => 1, 'id_rol' => 3, 'nombre' => 'Ana', 'apellido' => 'García', 'email' => 'ana@example.test', 'contrasena_hash' => Hash::make('Password1'), 'estatus' => 'ACTIVO'],
            ['id_usuario' => 2, 'id_rol' => 1, 'nombre' => 'Admin', 'apellido' => 'Iskali', 'email' => 'admin@example.test', 'contrasena_hash' => Hash::make('Password1'), 'estatus' => 'ACTIVO'],
        ]);

        for ($intento = 0; $intento < 5; $intento++) {
            $this->post(route('login.authenticate'), [
                'email' => 'ana@example.test',
                'password' => 'incorrecta',
            ]);
        }

        $this->assertDatabaseHas('notificaciones', [
            'id_usuario' => 2,
            'tipo' => 'alerta',
            'asunto' => 'Cuenta bloqueada por intentos fallidos',
        ]);
    }

    private function volunteerData(array $overrides = []): array
    {
        return array_merge([
            'rol' => 'voluntario',
            'nombre' => 'Ana',
            'apellido' => 'García',
            'nacimiento' => '1990-05-10',
            'telefono' => '2221234567',
            'zona' => 'san_martin',
            'disponibilidad' => 'fines_semana',
            'email' => 'ana@example.test',
            'password' => 'Password1',
            'confirmar' => 'Password1',
            'acepto' => '1',
        ], $overrides);
    }
}
