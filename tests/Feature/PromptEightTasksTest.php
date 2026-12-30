<?php

namespace Tests\Feature;

use App\Exceptions\InvalidBackupException;
use App\Mail\AvisoCumpleanosDirectivaMail;
use App\Mail\CorreoPruebaMail;
use App\Mail\FelicitacionCumpleanosMail;
use App\Mail\RecuperacionPasswordMail;
use App\Services\CumpleanosService;
use App\Services\RespaldoService;
use App\Services\TarjetaCumpleanosService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class PromptEightTasksTest extends TestCase
{
    private array $backupFiles = [];

    private array $originalBackupFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');
        $this->originalBackupFiles = Storage::disk('local')->files('respaldos');

        Schema::create('roles', function ($table): void {
            $table->increments('id_rol');
            $table->string('nombre');
            $table->string('slug')->unique();
        });
        Schema::create('permisos', function ($table): void {
            $table->increments('id_permiso');
            $table->string('slug');
            $table->string('modulo');
        });
        Schema::create('rol_permiso', function ($table): void {
            $table->unsignedInteger('id_rol');
            $table->unsignedInteger('id_permiso');
        });
        Schema::create('usuarios', function ($table): void {
            $table->increments('id_usuario');
            $table->unsignedInteger('id_rol')->nullable();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('email')->unique();
            $table->string('contrasena_hash');
            $table->string('estatus');
            $table->string('sede')->nullable();
            $table->integer('intentos_fallidos')->default(0);
            $table->dateTime('created_at')->nullable();
        });
        Schema::create('voluntarios', function ($table): void {
            $table->increments('id_voluntario');
            $table->unsignedInteger('id_usuario');
            $table->date('fecha_nacimiento')->nullable();
            $table->string('zona_asignada')->default('san_martin');
            $table->boolean('activo')->default(true);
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
            $table->unsignedInteger('id_usuario')->nullable();
            $table->string('tipo_accion');
            $table->dateTime('fecha_hora')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->boolean('exitoso')->default(true);
        });
        Schema::create('notificaciones', function ($table): void {
            $table->increments('id_notificacion');
            $table->unsignedInteger('id_usuario')->nullable();
            $table->string('destinatario_email')->nullable();
            $table->string('tipo');
            $table->string('canal')->default('web');
            $table->string('asunto');
            $table->text('mensaje');
            $table->boolean('enviado_email')->default(false);
            $table->boolean('leida')->default(false);
            $table->unsignedInteger('id_referencia')->nullable();
            $table->unsignedInteger('id_tipo_referencia')->nullable();
            $table->dateTime('fecha_envio')->nullable();
        });
        Schema::create('respaldos', function ($table): void {
            $table->increments('id');
            $table->string('tipo_operacion');
            $table->string('nombre_archivo');
            $table->string('formato')->default('SQL.GZ');
            $table->string('nombre_bd');
            $table->unsignedBigInteger('tamanio_bytes')->default(0);
            $table->unsignedInteger('usuario_id')->nullable();
            $table->dateTime('fechayhora')->useCurrent();
            $table->string('observaciones')->nullable();
        });
        Schema::create('donadores', function ($table): void {
            $table->increments('id_donador');
            $table->string('tipo_donante')->nullable();
            $table->string('email')->nullable();
            $table->boolean('activo')->default(true);
        });
        DB::statement('CREATE TABLE inventario (id_inventario INTEGER PRIMARY KEY, cantidad_total_recibida INTEGER NOT NULL, cantidad_total_entregada INTEGER NOT NULL, cantidad_disponible INTEGER GENERATED ALWAYS AS (cantidad_total_recibida - cantidad_total_entregada) STORED)');

        DB::table('roles')->insert([
            ['id_rol' => 1, 'nombre' => 'Directiva', 'slug' => 'directiva'],
            ['id_rol' => 2, 'nombre' => 'Voluntario', 'slug' => 'voluntario'],
            ['id_rol' => 3, 'nombre' => 'SuperAdmin', 'slug' => 'superadmin'],
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->backupFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        foreach (Storage::disk('local')->files('respaldos') as $file) {
            if (! in_array($file, $this->originalBackupFiles, true)) {
                Storage::disk('local')->delete($file);
            }
        }
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_recovery_mails_active_accounts_only_and_uses_the_same_neutral_message(): void
    {
        Mail::fake();
        Carbon::setTestNow('2026-12-22 18:00:00');
        $this->crearUsuario(10, 2, 'activa@example.test', 'ACTIVO');
        $this->crearUsuario(11, 2, 'inactiva@example.test', 'INACTIVO');
        DB::table('recuperacion_contrasena')->insert([
            'id_usuario' => 10,
            'token' => 'token-anterior',
            'fecha_solicitud' => now(),
            'fecha_expiracion' => now()->addHour(),
            'usado' => false,
        ]);

        $activa = $this->post(route('recuperar_password.store'), ['email' => 'activa@example.test'])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_enviado', true)
            ->assertSessionHas('recuperacion.paso', 'codigo');
        $inactiva = $this->post(route('recuperar_password.store'), ['email' => 'inactiva@example.test'])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_enviado', true)
            ->assertSessionHas('recuperacion.paso', 'codigo');
        $inexistente = $this->post(route('recuperar_password.store'), ['email' => 'nadie@example.test'])
            ->assertRedirect(route('recuperar_password'))
            ->assertSessionHas('recuperacion_enviado', true)
            ->assertSessionHas('recuperacion.paso', 'codigo');

        $this->assertSame($activa->getSession()->get('recuperacion_enviado'), $inactiva->getSession()->get('recuperacion_enviado'));
        $this->assertSame($activa->getSession()->get('recuperacion_enviado'), $inexistente->getSession()->get('recuperacion_enviado'));
        $this->assertDatabaseHas('recuperacion_contrasena', ['token' => 'token-anterior', 'usado' => true]);
        $this->assertSame(1, DB::table('recuperacion_contrasena')->where('id_usuario', 10)->where('usado', false)->count());
        $this->assertSame(0, DB::table('recuperacion_contrasena')->where('id_usuario', 11)->count());
        $recuperacion = DB::table('recuperacion_contrasena')->where('id_usuario', 10)->where('usado', false)->first();
        $this->assertSame('recuperar', $recuperacion->proposito);
        $this->assertSame(
            now()->addMinutes(10)->toDateTimeString(),
            $recuperacion->fecha_expiracion
        );
        Mail::assertSent(RecuperacionPasswordMail::class, fn (RecuperacionPasswordMail $mail): bool => $mail->hasTo('activa@example.test')
            && preg_match('/^\d{6}$/', $mail->codigo) === 1
            && \Illuminate\Support\Facades\Hash::check($mail->codigo, $recuperacion->token)
            && str_contains($mail->render(), $mail->codigo));
        Mail::assertSentCount(1);
    }

    public function test_birthday_command_simulates_filters_inactive_people_and_avoids_duplicate_mail(): void
    {
        Mail::fake();
        Carbon::setTestNow('2026-11-23 08:00:00');
        $this->crearUsuario(20, 2, 'cumple@example.test', 'ACTIVO');
        $this->crearUsuario(21, 2, 'directiva@example.test', 'ACTIVO', 1);
        $this->crearUsuario(22, 2, 'inactivo@example.test', 'ACTIVO');
        DB::table('voluntarios')->insert([
            ['id_voluntario' => 20, 'id_usuario' => 20, 'fecha_nacimiento' => '2000-11-23', 'zona_asignada' => 'san_martin', 'activo' => true],
            ['id_voluntario' => 21, 'id_usuario' => 22, 'fecha_nacimiento' => '2000-11-23', 'zona_asignada' => 'tlaxcala', 'activo' => false],
        ]);
        $this->mock(TarjetaCumpleanosService::class)
            ->shouldReceive('generar')
            ->twice()
            ->with(20, \Mockery::any())
            ->andReturn('%PDF-1.4 tarjeta');

        $this->artisan('iskali:cumpleanos', ['--fecha' => '2026-11-23', '--simular' => true])
            ->expectsOutputToContain('Modo simulación')
            ->assertExitCode(0);
        Mail::assertNothingSent();

        $this->artisan('iskali:cumpleanos', ['--fecha' => '2026-11-23'])
            ->expectsOutputToContain('Felicitados: 1')
            ->assertExitCode(0);
        $this->artisan('iskali:cumpleanos', ['--fecha' => '2026-11-23'])
            ->expectsOutputToContain('Omitidos por duplicado: 1')
            ->assertExitCode(0);

        Mail::assertSent(FelicitacionCumpleanosMail::class, fn (FelicitacionCumpleanosMail $mail): bool => $mail->hasTo('cumple@example.test')
            && $mail->attachments()[0]->as === 'tarjeta-cumpleanos.pdf'
            && $mail->attachments()[0]->mime === 'application/pdf');
        Mail::assertSent(AvisoCumpleanosDirectivaMail::class, fn (AvisoCumpleanosDirectivaMail $mail): bool => $mail->hasTo('directiva@example.test')
            && str_contains($mail->render(), 'SMT')
            && ! str_contains($mail->render(), '2000'));
        Mail::assertSentCount(2);
        $this->assertDatabaseHas('notificaciones', [
            'id_usuario' => 20,
            'tipo' => 'cumpleanos',
            'canal' => 'email',
            'enviado_email' => true,
            'id_referencia' => 20,
        ]);
        $this->assertDatabaseHas('notificaciones', [
            'id_usuario' => 21,
            'tipo' => 'cumpleanos',
            'canal' => 'web',
        ]);
    }

    public function test_birthday_command_rejects_an_invalid_date_without_throwing(): void
    {
        $this->artisan('iskali:cumpleanos', ['--fecha' => '2026-13-40'])
            ->expectsOutput('La fecha debe tener el formato YYYY-MM-DD.')
            ->assertExitCode(2);
    }

    public function test_february_29_birthday_is_celebrated_on_february_28_in_non_leap_years(): void
    {
        Mail::fake();
        Carbon::setTestNow('2025-02-28 08:00:00');
        $this->crearUsuario(30, 2, 'leap@example.test', 'ACTIVO');
        DB::table('voluntarios')->insert([
            'id_voluntario' => 30,
            'id_usuario' => 30,
            'fecha_nacimiento' => '2000-02-29',
            'zona_asignada' => 'ambas',
            'activo' => true,
        ]);
        $this->mock(TarjetaCumpleanosService::class)
            ->shouldReceive('generar')
            ->twice()
            ->with(30, \Mockery::any())
            ->andReturn('%PDF-1.4 tarjeta');

        $result = app(CumpleanosService::class)->procesar(Carbon::parse('2025-02-28'));

        $this->assertSame(1, $result['felicitados']);
        Mail::assertSent(FelicitacionCumpleanosMail::class);
    }

    public function test_birthday_delivery_failure_is_logged_and_does_not_stop_later_volunteers(): void
    {
        Mail::fake();
        Carbon::setTestNow('2026-04-04 08:00:00');
        $this->crearUsuario(40, 2, 'fallo@example.test', 'ACTIVO');
        $this->crearUsuario(41, 2, 'siguiente@example.test', 'ACTIVO');
        DB::table('voluntarios')->insert([
            ['id_voluntario' => 40, 'id_usuario' => 40, 'fecha_nacimiento' => '2000-04-04', 'zona_asignada' => 'san_martin', 'activo' => true],
            ['id_voluntario' => 41, 'id_usuario' => 41, 'fecha_nacimiento' => '2000-04-04', 'zona_asignada' => 'tlaxcala', 'activo' => true],
        ]);
        $tarjetas = $this->mock(TarjetaCumpleanosService::class);
        $tarjetas->shouldReceive('generar')->with(40, 'voluntario')->andThrow(new \RuntimeException('PDF no disponible'));
        $tarjetas->shouldReceive('generar')->with(40, 'directivo')->andReturn('%PDF-1.4 aviso');
        $tarjetas->shouldReceive('generar')->with(41, 'voluntario')->andReturn('%PDF-1.4 tarjeta');
        $tarjetas->shouldReceive('generar')->with(41, 'directivo')->andReturn('%PDF-1.4 aviso');

        $result = app(CumpleanosService::class)->procesar(Carbon::parse('2026-04-04'));

        $this->assertSame(1, $result['felicitados']);
        $this->assertSame(1, $result['fallidos']);
        $this->assertDatabaseHas('notificaciones', [
            'id_usuario' => 40,
            'enviado_email' => false,
        ]);
        $this->assertDatabaseHas('notificaciones', [
            'id_usuario' => 41,
            'enviado_email' => true,
        ]);
        Mail::assertSent(FelicitacionCumpleanosMail::class, fn (FelicitacionCumpleanosMail $mail): bool => $mail->hasTo('siguiente@example.test'));
    }

    public function test_test_mail_command_uses_the_shared_email_design(): void
    {
        Mail::fake();

        $this->artisan('iskali:correo-prueba', ['destino' => 'prueba@example.test'])
            ->expectsOutputToContain('Correo de prueba enviado')
            ->assertExitCode(0);

        Mail::assertSent(CorreoPruebaMail::class, fn (CorreoPruebaMail $mail): bool => $mail->hasTo('prueba@example.test')
            && str_contains($mail->render(), 'JUNTOS SUMAMOS ESFUERZOS'));
    }

    public function test_sql_gzip_backup_restores_data_and_rejects_unsafe_lines_before_modifying_database(): void
    {
        DB::table('donadores')->insert([
            'id_donador' => 1,
            'tipo_donante' => 'persona',
            'email' => "O'Brien; original@example.test",
            'activo' => true,
        ]);
        DB::table('inventario')->insert([
            'id_inventario' => 1,
            'cantidad_total_recibida' => 12,
            'cantidad_total_entregada' => 3,
        ]);
        $service = new RespaldoService;
        $backup = $service->generar('manual');
        $this->backupFiles[] = $backup['archivo'];
        $sql = (string) gzdecode((string) file_get_contents($backup['archivo']));
        $this->assertStringStartsWith("-- ISKALI BACKUP v2\n", $sql);
        $this->assertStringEndsWith("-- FIN ISKALI BACKUP\n", $sql);
        $this->assertStringNotContainsString('`cantidad_disponible`', $sql);
        $sql = str_replace(
            "SET FOREIGN_KEY_CHECKS=0;\n",
            "SET FOREIGN_KEY_CHECKS=0;\nCREATE TABLE `donadores` (`id_donador` integer);\n",
            $sql
        );
        $simulatedBackup = tempnam(sys_get_temp_dir(), 'iskali-create-');
        file_put_contents($simulatedBackup, gzencode($sql));
        $this->backupFiles[] = $simulatedBackup;

        DB::table('donadores')->where('id_donador', 1)->update(['email' => 'changed@example.test']);
        DB::table('respaldos')->insert([
            'tipo_operacion' => 'EXPORTACION',
            'nombre_archivo' => 'historial-que-debe-conservarse.sql.gz',
            'nombre_bd' => ':memory:',
        ]);
        $uploaded = new UploadedFile($simulatedBackup, basename($backup['archivo']), 'application/gzip', null, true);
        $imported = $service->importar($uploaded, null);
        $this->backupFiles[] = $imported['archivo'];
        $this->assertSame("O'Brien; original@example.test", DB::table('donadores')->where('id_donador', 1)->value('email'));
        $this->assertSame(9, DB::table('inventario')->where('id_inventario', 1)->value('cantidad_disponible'));
        $this->assertDatabaseHas('respaldos', ['nombre_archivo' => 'historial-que-debe-conservarse.sql.gz']);

        foreach ([
            'DELETE FROM `usuarios`;',
            'DROP DATABASE `iskali`;',
            'DROP TABLE IF EXISTS `tabla_no_permitida`;',
        ] as $unsafeLine) {
            $unsafeSql = str_replace('-- FIN ISKALI BACKUP', $unsafeLine."\n-- FIN ISKALI BACKUP", $sql);
            $unsafePath = tempnam(sys_get_temp_dir(), 'iskali-bad-');
            file_put_contents($unsafePath, gzencode($unsafeSql));
            $this->backupFiles[] = $unsafePath;
            $badUpload = new UploadedFile($unsafePath, 'invalido.sql.gz', 'application/gzip', null, true);
            try {
                $service->importar($badUpload, null);
                $this->fail('El respaldo inseguro debió ser rechazado.');
            } catch (InvalidBackupException) {
                $this->assertSame("O'Brien; original@example.test", DB::table('donadores')->where('id_donador', 1)->value('email'));
            }
        }
    }

    public function test_retention_purges_only_old_weekly_files_by_filename_date(): void
    {
        Carbon::setTestNow('2026-11-23 12:00:00');
        $oldWeekly = 'respaldo-semanal-20250101-010101.sql.gz';
        $recentWeekly = 'respaldo-semanal-20261101-010101.sql.gz';
        $manual = 'respaldo-manual-20240101-010101.sql.gz';
        $master = 'respaldo-maestro-2024.sql.gz';
        foreach ([$oldWeekly, $recentWeekly, $manual, $master] as $filename) {
            Storage::disk('local')->put('respaldos/'.$filename, 'test');
            $this->backupFiles[] = Storage::disk('local')->path('respaldos/'.$filename);
            DB::table('respaldos')->insert([
                'tipo_operacion' => 'EXPORTACION',
                'nombre_archivo' => $filename,
                'nombre_bd' => ':memory:',
                'observaciones' => 'Retención test',
            ]);
        }
        $service = new RespaldoService;

        $this->assertSame(1, $service->purgar(365));
        $this->assertFalse(Storage::disk('local')->exists('respaldos/'.$oldWeekly));
        $this->assertTrue(Storage::disk('local')->exists('respaldos/'.$recentWeekly));
        $this->assertTrue(Storage::disk('local')->exists('respaldos/'.$manual));
        $this->assertTrue(Storage::disk('local')->exists('respaldos/'.$master));
        $this->assertStringContainsString(
            'PURGADO por retención',
            (string) DB::table('respaldos')->where('nombre_archivo', $oldWeekly)->value('observaciones')
        );
    }

    public function test_legacy_zip_backup_import_remains_supported(): void
    {
        DB::table('donadores')->insert([
            'id_donador' => 1,
            'tipo_donante' => 'persona',
            'email' => 'restaurado@example.test',
            'activo' => true,
        ]);
        $archivePath = tempnam(sys_get_temp_dir(), 'iskali-legacy-');
        $this->backupFiles[] = $archivePath;
        $zip = new ZipArchive;
        $this->assertSame(true, $zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('backup.json', json_encode([
            'format' => 'juventud-iskali-backup',
            'version' => 1,
            'created_at' => now()->toIso8601String(),
            'tables' => [
                'donadores' => [[
                    'id_donador' => 1,
                    'tipo_donante' => 'persona',
                    'email' => 'restaurado@example.test',
                    'activo' => 1,
                ]],
            ],
        ], JSON_THROW_ON_ERROR));
        $zip->close();
        DB::table('donadores')->where('id_donador', 1)->update(['email' => 'cambiado@example.test']);

        $result = app(RespaldoService::class)->importar(
            new UploadedFile($archivePath, 'anterior.zip', 'application/zip', null, true),
            null
        );
        $this->backupFiles[] = $result['archivo'];

        $this->assertSame('restaurado@example.test', DB::table('donadores')->where('id_donador', 1)->value('email'));
        $this->assertDatabaseHas('respaldos', [
            'tipo_operacion' => 'IMPORTACION',
            'nombre_archivo' => basename($result['archivo']),
        ]);
    }

    public function test_backup_download_route_rejects_nonmatching_archive_names(): void
    {
        DB::table('respaldos')->insert([
            'id' => 77,
            'tipo_operacion' => 'EXPORTACION',
            'nombre_archivo' => '../outside.sql.gz',
            'nombre_bd' => ':memory:',
        ]);

        $this->withoutMiddleware()
            ->get('/respaldos/77/descargar')
            ->assertNotFound();
    }

    private function crearUsuario(
        int $id,
        int $roleId,
        string $email,
        string $estatus,
        ?int $forceRoleId = null
    ): void {
        DB::table('usuarios')->insert([
            'id_usuario' => $id,
            'id_rol' => $forceRoleId ?? $roleId,
            'nombre' => 'Persona'.$id,
            'apellido' => 'Iskali',
            'email' => $email,
            'contrasena_hash' => 'hash',
            'estatus' => $estatus,
        ]);
    }
}
