<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Services\DiplomaService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PdfDiplomaPortalTest extends TestCase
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
            $table->string('slug')->nullable();
        });
        Schema::create('usuarios', function ($table): void {
            $table->increments('id_usuario');
            $table->unsignedInteger('id_rol');
            $table->string('nombre');
            $table->string('apellido');
            $table->string('email')->nullable();
            $table->string('contrasena_hash')->nullable();
            $table->string('estatus')->default('ACTIVO');
            $table->string('sede')->nullable();
            $table->integer('intentos_fallidos')->default(0);
            $table->timestamp('ultimo_acceso')->nullable();
            $table->timestamps();
        });
        Schema::create('permisos', function ($table): void {
            $table->increments('id_permiso');
            $table->string('slug')->unique();
        });
        Schema::create('rol_permiso', function ($table): void {
            $table->unsignedInteger('id_rol');
            $table->unsignedInteger('id_permiso');
        });
        Schema::create('donadores', function ($table): void {
            $table->increments('id_donador');
            $table->unsignedInteger('id_usuario')->nullable();
            $table->unsignedInteger('id_nivel')->nullable();
            $table->string('tipo_donante')->default('persona');
            $table->integer('puntos_acumulados')->default(0);
            $table->boolean('activo')->default(true);
            $table->string('email')->nullable();
            $table->string('telefono')->nullable();
            $table->timestamps();
        });
        Schema::create('donadores_fisicos', function ($table): void {
            $table->unsignedInteger('id_donador');
            $table->string('nombre');
            $table->string('apellido');
        });
        Schema::create('donadores_morales', function ($table): void {
            $table->unsignedInteger('id_donador');
            $table->string('razon_social');
        });
        Schema::create('donadores_grupos', function ($table): void {
            $table->unsignedInteger('id_donador');
            $table->string('nombre_grupo');
        });
        Schema::create('reconocimientos', function ($table): void {
            $table->increments('id_reconocimiento');
            $table->unsignedInteger('id_donador')->nullable();
            $table->unsignedInteger('id_usuario')->nullable();
            $table->unsignedInteger('id_campana')->nullable();
            $table->string('tipo');
            $table->string('nivel')->nullable();
            $table->unsignedInteger('total_aportaciones')->default(0);
            $table->unsignedInteger('total_beneficiarios')->default(0);
            $table->string('periodo')->nullable();
            $table->string('descripcion', 255)->nullable();
            $table->string('folio', 30)->nullable();
            $table->string('archivo_pdf_url')->nullable();
            $table->timestamp('fecha_emision')->nullable();
            $table->unsignedInteger('id_usuario_emisor')->nullable();
            $table->string('otorgado_por', 150)->nullable();
        });
        Schema::create('campanas', function ($table): void {
            $table->increments('id_campana');
            $table->string('nombre');
            $table->string('tipo_meta')->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_cierre')->nullable();
            $table->string('estado')->nullable();
            $table->integer('meta_cantidad')->nullable();
        });
        Schema::create('insignias', function ($table): void {
            $table->increments('id_insignia');
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->string('imagen_url')->nullable();
        });
        Schema::create('donador_insignias', function ($table): void {
            $table->increments('id');
            $table->unsignedInteger('id_donador');
            $table->unsignedInteger('id_insignia');
            $table->timestamp('fecha_obtencion')->nullable();
        });
        Schema::create('donaciones', function ($table): void {
            $table->increments('id_donacion');
            $table->unsignedInteger('id_donador')->nullable();
            $table->unsignedInteger('id_campana')->nullable();
            $table->unsignedInteger('id_usuario_registrador')->nullable();
            $table->timestamp('fecha_recepcion')->nullable();
            $table->string('estado')->default('recibida');
            $table->timestamps();
        });
        Schema::create('donaciones_especie', function ($table): void {
            $table->unsignedInteger('id_donacion');
            $table->unsignedInteger('id_tipo_bien');
            $table->decimal('cantidad', 12, 2);
            $table->string('unidad_medida');
        });
        Schema::create('tipos_bien', function ($table): void {
            $table->increments('id_tipo_bien');
            $table->string('nombre');
            $table->string('unidad_medida')->nullable();
        });
        Schema::create('niveles_gamificacion', function ($table): void {
            $table->increments('id_nivel');
            $table->string('nombre');
            $table->integer('puntos_minimos')->default(0);
        });
        Schema::create('entregas', function ($table): void {
            $table->increments('id_entrega');
            $table->unsignedInteger('id_donacion');
            $table->unsignedInteger('id_beneficiario');
            $table->unsignedInteger('id_usuario_responsable')->nullable();
            $table->decimal('cantidad_entregada', 12, 2)->default(0);
            $table->timestamp('fecha_entrega')->nullable();
            $table->string('estado')->default('completada');
        });
        Schema::create('asistencia_voluntarios', function ($table): void {
            $table->increments('id_asistencia');
            $table->unsignedInteger('id_voluntario');
            $table->unsignedInteger('id_actividad');
            $table->boolean('presente')->default(true);
        });
        Schema::create('comunidades', function ($table): void {
            $table->increments('id_comunidad');
            $table->string('nombre');
            $table->string('municipio');
        });
        Schema::create('beneficiarios', function ($table): void {
            $table->increments('id_beneficiario');
            $table->string('tipo_persona')->default('fisica');
            $table->unsignedInteger('id_comunidad')->nullable();
            $table->string('direccion')->nullable();
            $table->string('telefono')->nullable();
            $table->string('estado')->default('activo');
            $table->timestamps();
        });
        Schema::create('beneficiarios_fisicos', function ($table): void {
            $table->unsignedInteger('id_beneficiario');
            $table->string('nombre');
            $table->string('apellido');
        });
        Schema::create('beneficiarios_morales', function ($table): void {
            $table->unsignedInteger('id_beneficiario');
            $table->string('razon_social');
        });
        Schema::create('asignaciones_voluntario', function ($table): void {
            $table->increments('id_asignacion');
            $table->unsignedInteger('id_voluntario');
            $table->unsignedInteger('id_entrega');
            $table->string('estado')->default('asignada');
        });
        Schema::create('voluntarios', function ($table): void {
            $table->increments('id_voluntario');
            $table->unsignedInteger('id_usuario');
            $table->date('fecha_nacimiento')->nullable();
            $table->string('zona_asignada')->default('san_martin');
        });
        Schema::create('bolsa_voluntario', function ($table): void {
            $table->increments('id_bolsa');
            $table->unsignedInteger('id_voluntario');
            $table->integer('puntos_campamento')->default(0);
        });
        Schema::create('historial_accesos', function ($table): void {
            $table->increments('id_acceso');
            $table->unsignedInteger('id_usuario');
            $table->string('tipo_accion');
            $table->timestamp('fecha_hora')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->boolean('exitoso')->default(false);
        });
        Schema::create('inventario', function ($table): void {
            $table->increments('id_inventario');
            $table->unsignedInteger('id_tipo_bien');
            $table->decimal('cantidad_total_recibida', 12, 2)->default(0);
            $table->decimal('cantidad_total_entregada', 12, 2)->default(0);
        });
    }

    public function test_diploma_folio_increments_and_does_not_repeat(): void
    {
        DB::table('reconocimientos')->insert([
            'id_donador' => 1,
            'tipo' => 'diploma',
            'folio' => 'ISK-DON-'.now()->year.'-00003',
            'fecha_emision' => now(),
        ]);

        $service = app(DiplomaService::class);
        $folio = $service->siguienteFolio();

        $this->assertMatchesRegularExpression('/^ISK-DON-\d{4}-\d{5}$/', $folio);
        $this->assertSame('ISK-DON-'.now()->year.'-00004', $folio);
    }

    public function test_donor_cannot_download_another_donors_diploma(): void
    {
        $usuario = $this->crearUsuario(2, ['donations.view_own', 'certificates.download']);
        DB::table('donadores')->insert(['id_donador' => 1, 'id_usuario' => 99, 'tipo_donante' => 'persona']);
        DB::table('donadores')->insert(['id_donador' => 2, 'id_usuario' => $usuario->id_usuario, 'tipo_donante' => 'persona']);
        DB::table('reconocimientos')->insert([
            'id_reconocimiento' => 10,
            'id_donador' => 1,
            'tipo' => 'diploma',
            'folio' => 'ISK-2026-0004',
            'fecha_emision' => now(),
        ]);

        $this->actingAs($usuario)
            ->get(route('reconocimientos.pdf', 10))
            ->assertForbidden();
    }

    public function test_donor_portal_route_is_available_but_dashboard_requires_permission(): void
    {
        $usuario = $this->crearUsuario(3, ['donations.view_own']);
        DB::table('donadores')->insert(['id_donador' => 3, 'id_usuario' => $usuario->id_usuario, 'tipo_donante' => 'persona']);

        $this->actingAs($usuario)
            ->get(route('portal.donador'))
            ->assertOk();

        $this->actingAs($usuario)
            ->get(route('dashboard'))
            ->assertRedirect(route('portal.donador'))
            ->assertSessionHas('error', 'Esa sección es del equipo del colectivo');
    }

    public function test_donor_portal_shows_points_needed_for_the_next_level(): void
    {
        $usuario = $this->crearUsuario(20, ['donations.view_own']);
        DB::table('niveles_gamificacion')->insert([
            ['id_nivel' => 1, 'nombre' => 'Bronce', 'puntos_minimos' => 0],
            ['id_nivel' => 2, 'nombre' => 'Plata', 'puntos_minimos' => 100],
        ]);
        DB::table('donadores')->insert([
            'id_donador' => 20,
            'id_usuario' => $usuario->id_usuario,
            'id_nivel' => 1,
            'tipo_donante' => 'persona',
            'puntos_acumulados' => 20,
        ]);
        DB::table('donadores_fisicos')->insert([
            'id_donador' => 20,
            'nombre' => 'Donante',
            'apellido' => 'Prueba',
        ]);

        $this->actingAs($usuario)
            ->get(route('portal.donador'))
            ->assertOk()
            ->assertSee('Te faltan 80 puntos para Plata');
    }

    public function test_treasury_emits_a_unique_five_digit_donor_folio_with_snapshot_counts(): void
    {
        $tesoreria = $this->crearUsuario(4, ['donors.manage']);
        DB::table('niveles_gamificacion')->insert(['id_nivel' => 1, 'nombre' => 'Diamante']);
        DB::table('donadores')->insert([
            'id_donador' => 4,
            'id_nivel' => 1,
            'tipo_donante' => 'persona',
        ]);
        DB::table('donaciones')->insert([
            ['id_donacion' => 1, 'id_donador' => 4, 'estado' => 'verificada'],
            ['id_donacion' => 2, 'id_donador' => 4, 'estado' => 'recibida'],
        ]);
        DB::table('entregas')->insert([
            ['id_entrega' => 1, 'id_donacion' => 1, 'id_beneficiario' => 10, 'estado' => 'completada'],
            ['id_entrega' => 2, 'id_donacion' => 1, 'id_beneficiario' => 10, 'estado' => 'completada'],
            ['id_entrega' => 3, 'id_donacion' => 1, 'id_beneficiario' => 11, 'estado' => 'completada'],
        ]);

        $this->actingAs($tesoreria)->post(route('reconocimientos.store'), [
            'id_donador' => 4,
            'descripcion' => 'Por su apoyo a la comunidad.',
        ])->assertRedirect(route('gamificacion.index', ['tab' => 'diplomas']));

        $reconocimiento = DB::table('reconocimientos')->first();
        $this->assertMatchesRegularExpression('/^ISK-DON-'.now()->year.'-\d{5}$/', $reconocimiento->folio);
        $this->assertSame('Diamante', $reconocimiento->nivel);
        $this->assertSame(1, (int) $reconocimiento->total_aportaciones);
        $this->assertSame(2, (int) $reconocimiento->total_beneficiarios);

        $segundoFolio = app(DiplomaService::class)->siguienteFolio('DON');
        $this->assertNotSame($reconocimiento->folio, $segundoFolio);
        $this->assertSame('ISK-DON-'.now()->year.'-00002', $segundoFolio);
    }

    public function test_public_diploma_verification_distinguishes_valid_and_unknown_folios(): void
    {
        DB::table('donadores')->insert(['id_donador' => 1, 'tipo_donante' => 'persona']);
        DB::table('donadores_fisicos')->insert(['id_donador' => 1, 'nombre' => 'Ana', 'apellido' => 'Prueba']);
        DB::table('reconocimientos')->insert([
            'id_donador' => 1,
            'tipo' => 'diploma',
            'nivel' => 'Plata',
            'periodo' => (string) now()->year,
            'folio' => 'ISK-DON-'.now()->year.'-00001',
            'fecha_emision' => now(),
        ]);

        $this->get(route('verificar.diploma', 'ISK-DON-'.now()->year.'-00001'))
            ->assertOk()
            ->assertSee('Diploma auténtico')
            ->assertSee('Ana Prueba');
        $this->get(route('verificar.diploma', 'ISK-DON-'.now()->year.'-99999'))
            ->assertOk()
            ->assertSee('Folio no encontrado');
    }

    public function test_directiva_can_issue_and_download_a_volunteer_recognition(): void
    {
        $directiva = $this->crearUsuario(12, ['rewards.manage']);
        $voluntario = $this->crearUsuario(13, []);
        DB::table('voluntarios')->insert([
            'id_voluntario' => 12,
            'id_usuario' => $voluntario->id_usuario,
            'fecha_nacimiento' => '1990-01-01',
            'zona_asignada' => 'san_martin',
        ]);
        DB::table('asistencia_voluntarios')->insert([
            ['id_voluntario' => 12, 'id_actividad' => 1, 'presente' => true],
            ['id_voluntario' => 12, 'id_actividad' => 2, 'presente' => true],
            ['id_voluntario' => 12, 'id_actividad' => 3, 'presente' => false],
        ]);
        DB::table('bolsa_voluntario')->insert([
            'id_voluntario' => 12,
            'puntos_campamento' => 35,
        ]);

        $this->actingAs($directiva)->post(route('reconocimientos.voluntarios.store'), [
            'id_voluntario' => 12,
            'descripcion' => 'Por su dedicación al colectivo.',
        ])->assertRedirect(route('gamificacion.index', ['tab' => 'diplomas']));

        $reconocimiento = DB::table('reconocimientos')->first();
        $this->assertSame('ISK-VOL-'.now()->year.'-00001', $reconocimiento->folio);
        $this->assertSame($voluntario->id_usuario, (int) $reconocimiento->id_usuario);
        $this->assertNull($reconocimiento->nivel);
        $this->assertSame(2, (int) $reconocimiento->total_aportaciones);

        $response = $this->actingAs($directiva)->get(route('reconocimientos.pdf', $reconocimiento->id_reconocimiento));
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertPdfEmbedsImage($response->getContent());
    }

    public function test_camp_manager_can_delete_a_campamento(): void
    {
        $responsable = $this->crearUsuario(15, ['camps.manage']);
        Schema::create('campamentos', function ($table): void {
            $table->increments('id_campamento');
            $table->string('nombre');
        });
        DB::table('campamentos')->insert(['id_campamento' => 1, 'nombre' => 'Campamento de prueba']);

        $this->actingAs($responsable)
            ->delete(route('gamificacion.campamentos.destroy', 1))
            ->assertRedirect(route('gamificacion.index', ['tab' => 'campamentos']));

        $this->assertDatabaseMissing('campamentos', ['id_campamento' => 1]);
    }

    public function test_directiva_can_download_a_pdf_report(): void
    {
        $directiva = $this->crearUsuario(5, ['reports.generate']);

        $response = $this->actingAs($directiva)->get(route('reportes.generar', ['tipo' => 'donadores']));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertNotEmpty($response->headers->get('Content-Disposition'));
    }

    public function test_donor_can_download_their_own_diploma(): void
    {
        $usuario = $this->crearUsuario(6, ['donations.view_own', 'certificates.download']);
        DB::table('donadores')->insert(['id_donador' => 6, 'id_usuario' => $usuario->id_usuario, 'tipo_donante' => 'persona']);
        DB::table('donadores_fisicos')->insert(['id_donador' => 6, 'nombre' => 'Donador', 'apellido' => 'Propio']);
        DB::table('reconocimientos')->insert([
            'id_reconocimiento' => 20,
            'id_donador' => 6,
            'tipo' => 'diploma',
            'nivel' => 'Bronce',
            'folio' => 'ISK-DON-'.now()->year.'-00020',
            'fecha_emision' => now(),
        ]);

        $response = $this->actingAs($usuario)->get(route('reconocimientos.pdf', 20));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertPdfEmbedsImage($response->getContent());
    }

    public function test_login_redirects_a_donor_to_the_donor_portal(): void
    {
        $usuario = $this->crearUsuario(7, ['donations.view_own']);
        $usuario->update(['contrasena_hash' => Hash::make('Password1!')]);
        DB::table('donadores')->insert(['id_donador' => 7, 'id_usuario' => $usuario->id_usuario, 'tipo_donante' => 'persona']);

        $this->post(route('login.authenticate'), [
            'email' => $usuario->email,
            'password' => 'Password1!',
        ])->assertRedirect(route('portal.donador'));
    }

    public function test_delivery_receipt_and_donation_receipt_are_pdfs(): void
    {
        $responsable = $this->crearUsuario(8, ['deliveries.view']);
        DB::table('comunidades')->insert(['id_comunidad' => 1, 'nombre' => 'Centro', 'municipio' => 'San Martín']);
        DB::table('beneficiarios')->insert(['id_beneficiario' => 1, 'tipo_persona' => 'fisica', 'id_comunidad' => 1]);
        DB::table('beneficiarios_fisicos')->insert(['id_beneficiario' => 1, 'nombre' => 'Persona', 'apellido' => 'Beneficiaria']);
        DB::table('tipos_bien')->insert(['id_tipo_bien' => 1, 'nombre' => 'Arroz', 'unidad_medida' => 'kg']);
        DB::table('donaciones')->insert([
            'id_donacion' => 1,
            'fecha_recepcion' => now(),
            'estado' => 'verificada',
            'id_usuario_registrador' => $responsable->id_usuario,
        ]);
        DB::table('donaciones_especie')->insert([
            'id_donacion' => 1,
            'id_tipo_bien' => 1,
            'cantidad' => 10,
            'unidad_medida' => 'kg',
        ]);
        DB::table('entregas')->insert([
            'id_entrega' => 1,
            'id_donacion' => 1,
            'id_beneficiario' => 1,
            'id_usuario_responsable' => $responsable->id_usuario,
            'cantidad_entregada' => 5,
            'fecha_entrega' => now(),
            'estado' => 'completada',
        ]);

        $entregaPdf = $this->actingAs($responsable)->get(route('entregas.comprobante', 1));
        $entregaPdf->assertOk();
        $this->assertSame('application/pdf', $entregaPdf->headers->get('Content-Type'));
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $entregaPdf->getContent()));
        $this->assertPdfEmbedsImage($entregaPdf->getContent());

        $donador = $this->crearUsuario(9, ['donations.create']);
        DB::table('donadores')->insert(['id_donador' => 9, 'id_usuario' => null, 'tipo_donante' => 'persona']);
        DB::table('donadores_fisicos')->insert(['id_donador' => 9, 'nombre' => 'Donante', 'apellido' => 'Prueba']);
        DB::table('donaciones')->insert([
            'id_donacion' => 2,
            'id_donador' => 9,
            'fecha_recepcion' => now(),
            'estado' => 'recibida',
            'id_usuario_registrador' => $donador->id_usuario,
        ]);
        DB::table('donaciones_especie')->insert([
            'id_donacion' => 2,
            'id_tipo_bien' => 1,
            'cantidad' => 3,
            'unidad_medida' => 'kg',
        ]);

        $constanciaPdf = $this->actingAs($donador)->get(route('donaciones.constancia', 2));
        $constanciaPdf->assertOk();
        $this->assertSame('application/pdf', $constanciaPdf->headers->get('Content-Type'));
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $constanciaPdf->getContent()));
        $this->assertPdfEmbedsImage($constanciaPdf->getContent());
    }

    public function test_donor_can_download_only_their_own_donation_receipt(): void
    {
        $usuario = $this->crearUsuario(14, ['donations.view_own']);
        DB::table('donadores')->insert([
            ['id_donador' => 14, 'id_usuario' => $usuario->id_usuario, 'tipo_donante' => 'persona'],
            ['id_donador' => 15, 'id_usuario' => null, 'tipo_donante' => 'persona'],
        ]);
        DB::table('donaciones')->insert([
            ['id_donacion' => 14, 'id_donador' => 14, 'fecha_recepcion' => now(), 'estado' => 'recibida'],
            ['id_donacion' => 15, 'id_donador' => 15, 'fecha_recepcion' => now(), 'estado' => 'recibida'],
        ]);

        $this->actingAs($usuario)->get(route('donaciones.constancia', 14))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('donaciones.constancia', 15))->assertForbidden();
    }

    public function test_birthday_card_is_a_pdf_and_the_rendered_view_omits_birth_year(): void
    {
        $usuario = $this->crearUsuario(10, ['users.view']);
        DB::table('voluntarios')->insert([
            'id_voluntario' => 1,
            'id_usuario' => $usuario->id_usuario,
            'fecha_nacimiento' => '1990-11-23',
            'zona_asignada' => 'san_martin',
        ]);

        $response = $this->actingAs($usuario)->get(route('voluntarios.tarjeta', 1));
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $pdf = $response->streamedContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertPdfEmbedsImage($pdf);

        $html = view('pdf.tarjeta_cumpleanos', [
            'nombre' => 'Prueba Usuario',
            'fecha' => '23 de noviembre',
            'sede' => 'SMT',
            'mensaje' => 'Hoy celebramos contigo.',
            'variante' => 'voluntario',
        ])->render();
        $this->assertStringNotContainsString('1990', $html);
    }

    private function crearUsuario(int $idRol, array $permisos): Usuario
    {
        $usuario = Usuario::create([
            'id_rol' => $idRol,
            'nombre' => 'Prueba',
            'apellido' => 'Usuario',
            'email' => 'usuario'.$idRol.'@example.test',
            'contrasena_hash' => 'hash',
            'estatus' => Usuario::ESTATUS_ACTIVO,
            'intentos_fallidos' => 0,
        ]);

        foreach ($permisos as $slug) {
            $idPermiso = DB::table('permisos')->insertGetId(['slug' => $slug], 'id_permiso');
            DB::table('rol_permiso')->insert(['id_rol' => $idRol, 'id_permiso' => $idPermiso]);
        }

        return $usuario;
    }

    private function assertPdfEmbedsImage(string $pdf): void
    {
        $this->assertStringContainsString('/Subtype /Image', $pdf);
    }
}
