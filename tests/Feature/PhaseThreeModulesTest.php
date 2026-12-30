<?php

namespace Tests\Feature;

use App\Exceptions\InvalidBackupException;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Mail\AvisoCumpleanosDirectivaMail;
use App\Mail\FelicitacionCumpleanosMail;
use App\Mail\RecuperacionPasswordMail;
use App\Services\CumpleanosService;
use App\Services\DashboardService;
use App\Services\ReporteService;
use App\Services\RespaldoService;
use App\Services\TarjetaCumpleanosService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseThreeModulesTest extends TestCase
{
    private string $backupDirectory;

    private bool $createdBackupDirectory = false;

    private array $createdFiles = [];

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
        $this->crearEsquemaAislado();

        $this->backupDirectory = Storage::disk('local')->path('respaldos');
        $this->originalBackupFiles = Storage::disk('local')->files('respaldos');
        if (! is_dir($this->backupDirectory)) {
            mkdir($this->backupDirectory, 0700, true);
            $this->createdBackupDirectory = true;
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        foreach (Storage::disk('local')->files('respaldos') as $file) {
            if (! in_array($file, $this->originalBackupFiles, true)) {
                Storage::disk('local')->delete($file);
            }
        }
        if ($this->createdBackupDirectory && is_dir($this->backupDirectory) && count(scandir($this->backupDirectory)) === 2) {
            rmdir($this->backupDirectory);
        }

        parent::tearDown();
    }

    public function test_reports_apply_date_filters_and_return_printable_data(): void
    {
        DB::table('donadores')->insert([
            ['id_donador' => 1, 'tipo_donante' => 'persona', 'email' => 'ana@example.test', 'telefono' => '5550001', 'activo' => 1, 'created_at' => '2026-02-01 12:00:00'],
            ['id_donador' => 2, 'tipo_donante' => 'grupo', 'email' => 'grupo@example.test', 'telefono' => null, 'activo' => 0, 'created_at' => '2026-04-01 12:00:00'],
        ]);
        DB::table('donadores_fisicos')->insert(['id_donador' => 1, 'nombre' => 'Ana', 'apellido' => 'López']);
        DB::table('donadores_grupos')->insert(['id_donador' => 2, 'nombre_grupo' => 'Manos Unidas']);
        DB::table('beneficiarios')->insert([
            'id_beneficiario' => 1, 'tipo_persona' => 'fisica', 'estado' => 'activo', 'created_at' => '2026-02-02', 'id_comunidad' => 1,
        ]);
        DB::table('beneficiarios_fisicos')->insert(['id_beneficiario' => 1, 'nombre' => 'Luis', 'apellido' => 'Pérez', 'edad' => 12]);
        DB::table('comunidades')->insert(['id_comunidad' => 1, 'municipio' => 'Puebla']);
        DB::table('campanas')->insert([
            'id_campana' => 1, 'nombre' => 'Abrigo', 'descripcion' => 'Invierno', 'fecha_inicio' => '2026-02-01',
            'fecha_cierre' => '2026-03-01', 'estado' => 'activa', 'meta_cantidad' => 5000,
        ]);

        $reports = app(ReporteService::class);
        $donadores = $reports->donadores('2026-03-01', null);
        $beneficiarios = $reports->beneficiarios('2026-02-01', '2026-02-28');
        $campanas = $reports->campanas('2026-02-01', '2026-02-28');

        $this->assertCount(1, $donadores['rows']);
        $this->assertSame('Manos Unidas', $donadores['rows'][0]['nombre']);
        $this->assertSame(1, $donadores['summary']['Total']);
        $this->assertSame('Puebla', $beneficiarios['rows'][0]['municipio']);
        $this->assertSame('Abrigo', $campanas['rows'][0]['nombre']);
    }

    public function test_dashboard_uses_database_values_and_only_marks_empty_charts_demo(): void
    {
        DB::table('campanas')->insert([
            'id_campana' => 1,
            'nombre' => 'Acopio de alimentos',
            'fecha_inicio' => now()->toDateString(),
            'fecha_cierre' => now()->addMonth()->toDateString(),
            'estado' => 'activa',
            'meta_cantidad' => 200,
        ]);
        DB::table('donaciones')->insert([
            'id_donacion' => 1,
            'estado' => 'recibida',
            'fecha_recepcion' => now(),
            'created_at' => now(),
            'id_campana' => 1,
        ]);
        DB::table('donaciones')->insert([
            'id_donacion' => 2,
            'estado' => 'verificada',
            'fecha_recepcion' => now(),
            'created_at' => now(),
            'id_campana' => 1,
        ]);
        DB::table('tipos_bien')->insert([
            'id_tipo_bien' => 1,
            'nombre' => 'Cobijas',
            'unidad_medida' => 'pieza',
            'activo' => true,
        ]);
        DB::table('donaciones_especie')->insert([
            ['id_donacion' => 1, 'id_tipo_bien' => 1, 'cantidad' => 125.50],
            ['id_donacion' => 2, 'id_tipo_bien' => 1, 'cantidad' => 20],
        ]);
        DB::table('donadores')->insert([
            'id_donador' => 1, 'tipo_donante' => 'persona', 'email' => 'a@example.test', 'activo' => 1, 'created_at' => now(),
        ]);
        DB::table('beneficiarios')->insert([
            'id_beneficiario' => 1, 'tipo_persona' => 'fisica', 'estado' => 'activo', 'created_at' => now(),
        ]);

        $data = app(DashboardService::class)->datos();

        $this->assertSame(20.0, (float) $data['kpis']['articulos_total']);
        $this->assertSame(1, $data['kpis']['donadores']);
        $this->assertSame(1, $data['kpis']['beneficiarios']);
        $this->assertSame(145.5, $data['charts']['meses']['articulos'][(int) now()->format('n') - 1]);
        $this->assertSame(['Cobijas'], $data['charts']['productos_mas_donados']['labels']);
        $this->assertSame([145.5], $data['charts']['productos_mas_donados']['data']);
        $this->assertSame(73, $data['campanas_activas'][0]['pct']);
        $this->assertFalse($data['charts']['estados_donaciones']['demo']);
        $this->assertSame(['Verificada', 'Recibida'], array_values(array_filter(
            $data['charts']['estados_donaciones']['labels'],
            fn (string $label, int $index): bool => $data['charts']['estados_donaciones']['data'][$index] > 0,
            ARRAY_FILTER_USE_BOTH
        )));
        $this->assertTrue($data['charts']['roles']['demo']);

        $vista = app()->call([app(DashboardController::class), 'index']);
        $this->assertSame(20.0, $vista->getData()['totalDonado']);
        $this->assertSame(145.5, $vista->getData()['articulosPorMes'][(int) now()->format('n') - 1]);
        $this->assertSame(['Cobijas'], $vista->getData()['productosLabels']);
        $this->assertSame([145.5], $vista->getData()['productosData']);
    }

    public function test_private_sql_gzip_backup_round_trips_and_rejects_unsafe_content(): void
    {
        $originalValue = "It's original; keep this intact";
        DB::table('donadores')->insert([
            'id_donador' => 1,
            'tipo_donante' => 'persona',
            'email' => $originalValue,
            'activo' => true,
            'created_at' => now(),
        ]);
        $service = new RespaldoService;
        $respaldo = $service->generar('manual');
        $archive = $respaldo['archivo'];
        $this->createdFiles[] = $archive;
        $this->assertStringStartsWith(
            rtrim(str_replace('/', DIRECTORY_SEPARATOR, $this->backupDirectory), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR,
            $archive
        );
        $this->assertStringEndsWith('.sql.gz', $archive);
        $sql = (string) gzdecode((string) file_get_contents($archive));
        $this->assertStringContainsString('-- ISKALI BACKUP v2', $sql);
        $this->assertStringContainsString('-- FIN ISKALI BACKUP', $sql);
        $this->assertStringContainsString('INSERT INTO `donadores`', $sql);
        $this->assertSame(1, DB::table('respaldos')->where('tipo_operacion', 'EXPORTACION')->count());

        DB::table('donadores')->where('id_donador', 1)->update(['email' => 'changed@example.test']);
        $uploaded = new UploadedFile($archive, basename($archive), 'application/gzip', null, true);
        $imported = $service->importar($uploaded, null);
        $this->createdFiles[] = $imported['archivo'];

        $this->assertSame($originalValue, DB::table('donadores')->where('id_donador', 1)->value('email'));
        $this->assertSame(1, DB::table('respaldos')->where('tipo_operacion', 'IMPORTACION')->count());

        $automaticBackup = $service->generar('semanal');
        $this->createdFiles[] = $automaticBackup['archivo'];
        $this->assertSame(
            true,
            str_contains((string) DB::table('respaldos')->where('tipo_operacion', 'EXPORTACION')->orderByDesc('id')->value('observaciones'), 'Respaldo semanal')
        );

        $tamperedBackup = $this->backupDirectory.DIRECTORY_SEPARATOR.'invalid_'.bin2hex(random_bytes(3)).'.sql.gz';
        $this->createdFiles[] = $tamperedBackup;
        $tamperedSql = str_replace('-- FIN ISKALI BACKUP', "DELETE FROM `usuarios`;\n-- FIN ISKALI BACKUP", $sql);
        file_put_contents($tamperedBackup, gzencode($tamperedSql));
        $tamperedUpload = new UploadedFile($tamperedBackup, basename($tamperedBackup), 'application/gzip', null, true);
        try {
            $service->importar($tamperedUpload, null);
            $this->fail('The import should reject SQL statements that are not in the allowlist.');
        } catch (InvalidBackupException $exception) {
            $this->assertStringContainsString('no permitida', $exception->getMessage());
        }
    }

    public function test_sql_gzip_import_ignores_retired_table_and_rejects_unknown_tables(): void
    {
        $service = new RespaldoService;
        $backup = $service->generar('manual');
        $this->createdFiles[] = $backup['archivo'];
        $sql = (string) gzdecode((string) file_get_contents($backup['archivo']));
        $retiredSql = str_replace(
            '-- FIN ISKALI BACKUP',
            implode("\n", [
                'DROP TABLE IF EXISTS `suscriptores_boletin`;',
                'CREATE TABLE `suscriptores_boletin` (`id_suscriptor` integer);',
                "INSERT INTO `suscriptores_boletin` (`email`) VALUES ('old@example.test');",
                '-- FIN ISKALI BACKUP',
            ]),
            $sql
        );
        $retiredPath = tempnam($this->backupDirectory, 'retired-');
        file_put_contents($retiredPath, gzencode($retiredSql));
        $this->createdFiles[] = $retiredPath;
        $retiredUpload = new UploadedFile($retiredPath, 'legacy.sql.gz', 'application/gzip', null, true);
        $imported = $service->importar($retiredUpload, null);
        $this->createdFiles[] = $imported['archivo'];

        $this->assertFalse(Schema::hasTable('suscriptores_boletin'));

        $unknownSql = str_replace(
            '-- FIN ISKALI BACKUP',
            "DROP TABLE IF EXISTS `tabla_falsa`;\n-- FIN ISKALI BACKUP",
            $sql
        );
        $unknownPath = tempnam($this->backupDirectory, 'unknown-');
        file_put_contents($unknownPath, gzencode($unknownSql));
        $this->createdFiles[] = $unknownPath;
        $unknownUpload = new UploadedFile($unknownPath, 'unknown.sql.gz', 'application/gzip', null, true);
        try {
            $service->importar($unknownUpload, null);
            $this->fail('The import should reject tables outside the allowlist.');
        } catch (InvalidBackupException $exception) {
            $this->assertStringContainsString('tabla_falsa', $exception->getMessage());
        }
    }

    public function test_registration_creates_pending_volunteer_and_recovery_does_not_disclose_token(): void
    {
        Mail::fake();
        DB::table('roles')->insert(['id_rol' => 1, 'nombre' => 'Voluntario / Practicante', 'slug' => 'voluntario', 'activo' => 1]);
        $controller = app(AuthController::class);
        $registerRequest = Request::create('/registro', 'POST', [
            'rol' => 'voluntario',
            'nombre' => 'Sofía',
            'apellido' => 'Reyes',
            'email' => 'SOFIA@example.test',
            'password' => 'ClaveSegura9',
            'confirmar' => 'ClaveSegura9',
            'nacimiento' => '2000-05-10',
            'telefono' => '2221234567',
            'zona' => 'san_martin',
            'disponibilidad' => 'fines_semana',
            'acepto' => '1',
        ]);
        $registerRequest->setLaravelSession(app('session.store'));
        $controller->register($registerRequest);

        $this->assertDatabaseHas('usuarios', [
            'email' => 'sofia@example.test',
            'id_rol' => 1,
            'estatus' => 'PENDIENTE',
        ]);
        $userId = (int) DB::table('usuarios')->where('email', 'sofia@example.test')->value('id_usuario');
        DB::table('usuarios')->where('id_usuario', $userId)->update(['estatus' => 'ACTIVO']);
        $this->assertDatabaseHas('voluntarios', [
            'id_usuario' => $userId,
            'fecha_nacimiento' => '2000-05-10',
            'telefono_contacto' => '2221234567',
            'zona_asignada' => 'san_martin',
            'disponibilidad' => 'fines_semana',
            'activo' => 0,
            'fecha_ingreso' => null,
        ]);
        $recoveryRequest = Request::create('/recuperar-password', 'POST', ['email' => 'sofia@example.test']);
        $recoveryRequest->setLaravelSession(app('session.store'));
        $recoveryResponse = $controller->solicitarRecuperacion($recoveryRequest);
        $recuperacion = DB::table('recuperacion_contrasena')
            ->where('id_usuario', $userId)
            ->where('proposito', 'recuperar')
            ->first();
        $this->assertNotNull($recuperacion);
        $this->assertNotNull($recuperacion->fecha_expiracion);
        $this->assertNull($recoveryResponse->getSession()->get('reset_url'));
        Mail::assertSent(RecuperacionPasswordMail::class, fn (RecuperacionPasswordMail $mail): bool => $mail->hasTo('sofia@example.test')
            && preg_match('/^\d{6}$/', $mail->codigo) === 1
            && \Illuminate\Support\Facades\Hash::check($mail->codigo, $recuperacion->token)
            && str_contains($mail->render(), $mail->codigo));
    }

    public function test_birthday_job_emails_a_pdf_card_only_to_active_volunteers_with_a_birthday_today(): void
    {
        Mail::fake();
        DB::table('roles')->insert(['id_rol' => 2, 'nombre' => 'Directiva', 'slug' => 'directiva', 'activo' => 1]);
        $today = now()->toDateString();
        DB::table('usuarios')->insert([
            'id_usuario' => 10,
            'nombre' => 'Ana',
            'apellido' => 'López',
            'email' => 'ana@example.test',
            'contrasena_hash' => 'hash',
            'estatus' => 'ACTIVO',
        ]);
        DB::table('usuarios')->insert([
            'id_usuario' => 11,
            'id_rol' => 2,
            'nombre' => 'Directiva',
            'apellido' => 'Iskali',
            'email' => 'directiva@example.test',
            'contrasena_hash' => 'hash',
            'estatus' => 'ACTIVO',
        ]);
        DB::table('voluntarios')->insert([
            'id_voluntario' => 10,
            'id_usuario' => 10,
            'fecha_nacimiento' => $today,
            'activo' => true,
        ]);

        $this->mock(TarjetaCumpleanosService::class)
            ->shouldReceive('generar')
            ->twice()
            ->with(10, \Mockery::any())
            ->andReturn('%PDF-1.4 test');

        $enviados = app(CumpleanosService::class)->procesar(now());

        $this->assertSame(1, $enviados['felicitados']);
        Mail::assertSent(FelicitacionCumpleanosMail::class, fn (FelicitacionCumpleanosMail $mail): bool => $mail->hasTo('ana@example.test')
            && $mail->nombre === 'Ana López'
            && count($mail->attachments()) === 1);
        Mail::assertSent(AvisoCumpleanosDirectivaMail::class, fn (AvisoCumpleanosDirectivaMail $mail): bool => $mail->hasTo('directiva@example.test')
            && count($mail->attachments()) === 1);
    }

    private function crearEsquemaAislado(): void
    {
        Schema::create('roles', function ($table): void {
            $table->increments('id_rol');
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->boolean('activo')->default(true);
        });
        Schema::create('usuarios', function ($table): void {
            $table->increments('id_usuario');
            $table->unsignedInteger('id_rol')->nullable();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('email')->unique();
            $table->string('contrasena_hash');
            $table->string('estatus')->default('PENDIENTE');
            $table->string('sede')->nullable();
            $table->integer('intentos_fallidos')->default(0);
            $table->dateTime('acepto_privacidad_en')->nullable();
            $table->dateTime('email_verificado_en')->nullable();
            $table->dateTime('created_at')->nullable();
        });
        Schema::create('recuperacion_contrasena', function ($table): void {
            $table->increments('id_recuperacion');
            $table->unsignedInteger('id_usuario');
            $table->string('token')->unique();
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
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->boolean('exitoso')->default(true);
        });
        Schema::create('respaldos', function ($table): void {
            $table->bigIncrements('id');
            $table->string('tipo_operacion');
            $table->string('nombre_archivo');
            $table->string('formato')->nullable();
            $table->string('nombre_bd');
            $table->unsignedBigInteger('tamanio_bytes')->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->timestamp('fechayhora')->useCurrent();
            $table->text('observaciones')->nullable();
        });
        Schema::create('phase3_items', function ($table): void {
            $table->increments('id');
            $table->string('value');
        });
        Schema::create('donadores', function ($table): void {
            $table->increments('id_donador');
            $table->string('tipo_donante');
            $table->string('email')->nullable();
            $table->string('telefono')->nullable();
            $table->boolean('activo');
            $table->dateTime('created_at');
        });
        Schema::create('donadores_fisicos', function ($table): void {
            $table->unsignedInteger('id_donador')->primary();
            $table->string('nombre');
            $table->string('apellido');
        });
        Schema::create('donadores_morales', function ($table): void {
            $table->unsignedInteger('id_donador')->primary();
            $table->string('razon_social');
        });
        Schema::create('donadores_grupos', function ($table): void {
            $table->unsignedInteger('id_donador')->primary();
            $table->string('nombre_grupo');
        });
        Schema::create('beneficiarios', function ($table): void {
            $table->increments('id_beneficiario');
            $table->string('tipo_persona');
            $table->string('estado');
            $table->dateTime('created_at');
            $table->unsignedInteger('id_comunidad')->nullable();
        });
        Schema::create('beneficiarios_fisicos', function ($table): void {
            $table->unsignedInteger('id_beneficiario')->primary();
            $table->string('nombre');
            $table->string('apellido');
            $table->unsignedInteger('edad')->nullable();
        });
        Schema::create('beneficiarios_morales', function ($table): void {
            $table->unsignedInteger('id_beneficiario')->primary();
            $table->string('razon_social');
        });
        Schema::create('comunidades', function ($table): void {
            $table->increments('id_comunidad');
            $table->string('municipio');
        });
        Schema::create('campanas', function ($table): void {
            $table->increments('id_campana');
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->string('tipo_meta')->default('especie');
            $table->date('fecha_inicio');
            $table->date('fecha_cierre');
            $table->string('estado');
            $table->decimal('meta_cantidad', 12, 2);
        });
        Schema::create('tipos_bien', function ($table): void {
            $table->increments('id_tipo_bien');
            $table->string('nombre');
            $table->string('unidad_medida');
            $table->boolean('activo')->default(true);
        });
        Schema::create('donaciones', function ($table): void {
            $table->increments('id_donacion');
            $table->string('estado');
            $table->date('fecha_recepcion')->nullable();
            $table->unsignedInteger('id_campana')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('donaciones_especie', function ($table): void {
            $table->unsignedInteger('id_donacion')->primary();
            $table->unsignedInteger('id_tipo_bien');
            $table->decimal('cantidad', 12, 2);
        });
        Schema::create('inventario', function ($table): void {
            $table->increments('id_inventario');
        });
        Schema::create('entregas', function ($table): void {
            $table->increments('id_entrega');
            $table->string('estado');
            $table->dateTime('fecha_entrega')->nullable();
        });
        Schema::create('voluntarios', function ($table): void {
            $table->increments('id_voluntario');
            $table->unsignedInteger('id_usuario')->nullable()->unique();
            $table->string('telefono_contacto', 20)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('zona_asignada')->nullable();
            $table->string('disponibilidad')->nullable();
            $table->boolean('activo')->default(true);
            $table->date('fecha_ingreso')->nullable();
            $table->string('tutor_nombre', 150)->nullable();
            $table->string('tutor_telefono', 20)->nullable();
            $table->dateTime('created_at')->nullable();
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
    }
}
