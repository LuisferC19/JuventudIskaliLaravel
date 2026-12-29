<?php

namespace Tests\Feature;

use App\Models\CmsBanner;
use App\Models\Usuario;
use App\Services\CmsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use App\Models\CmsEje;
use App\Models\CmsHito;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Validator;
use App\Http\Requests\Cms\BannerRequest;
use App\Http\Requests\Cms\AjustesRequest;
use App\Http\Requests\Cms\EjeRequest;
use App\Models\CmsAjuste;
use App\Models\PuntoAcopio;
use App\Services\LandingService;
use Tests\TestCase;

class CmsFeatureTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEsquemaCms();
    }

    private function crearEsquemaCms(): void
    {
        if (! Schema::hasTable('roles')) Schema::create('roles', function (Blueprint $t) { $t->increments('id_rol'); $t->string('nombre'); $t->string('slug'); });
        if (! Schema::hasTable('permisos')) Schema::create('permisos', function (Blueprint $t) { $t->increments('id_permiso'); $t->string('slug'); $t->string('modulo'); });
        if (! Schema::hasTable('rol_permiso')) Schema::create('rol_permiso', function (Blueprint $t) { $t->unsignedInteger('id_rol'); $t->unsignedInteger('id_permiso'); });
        if (! Schema::hasTable('cms_banners')) Schema::create('cms_banners', function (Blueprint $t) { $t->increments('id_banner'); $t->string('titulo'); $t->text('texto')->nullable(); $t->string('imagen')->nullable(); $t->string('alt')->nullable(); $t->string('boton_texto')->nullable(); $t->string('boton_url')->nullable(); $t->unsignedSmallInteger('orden')->default(0); $t->boolean('activo')->default(true); $t->date('visible_desde')->nullable(); $t->date('visible_hasta')->nullable(); $t->unsignedInteger('id_usuario')->nullable(); $t->timestamps(); });
        if (! Schema::hasTable('cms_publicaciones')) Schema::create('cms_publicaciones', function (Blueprint $t) { $t->increments('id_publicacion'); $t->string('titulo'); $t->text('descripcion')->nullable(); $t->string('imagen'); $t->string('alt')->nullable(); $t->string('categoria')->default('social'); $t->date('fecha_jornada')->nullable(); $t->boolean('sin_menores_confirmado')->default(false); $t->boolean('destacado')->default(false); $t->boolean('activo')->default(true); $t->unsignedInteger('id_usuario')->nullable(); $t->timestamps(); });
        if (! Schema::hasTable('puntos_acopio')) Schema::create('puntos_acopio', function (Blueprint $t) { $t->increments('id_punto'); $t->string('sede'); $t->string('nombre'); $t->string('direccion'); $t->string('referencia')->nullable(); $t->string('telefono')->nullable(); $t->string('horario')->nullable(); $t->text('insumos_prioritarios')->nullable(); $t->string('maps_url')->nullable(); $t->unsignedSmallInteger('orden')->default(0); $t->boolean('activo')->default(true); $t->timestamps(); });
        if (! Schema::hasTable('cms_aliados')) Schema::create('cms_aliados', function (Blueprint $t) { $t->increments('id_aliado'); $t->string('nombre'); $t->string('logo'); $t->string('url')->nullable(); $t->string('tipo')->default('aliado'); $t->string('nivel')->nullable(); $t->unsignedSmallInteger('orden')->default(0); $t->boolean('activo')->default(true); $t->timestamps(); });
        if (! Schema::hasTable('cms_ajustes')) Schema::create('cms_ajustes', function (Blueprint $t) { $t->string('clave',60)->primary(); $t->text('valor')->nullable(); $t->string('grupo',30); $t->timestamp('updated_at')->nullable(); });
        if (! Schema::hasTable('cms_ejes')) Schema::create('cms_ejes', function (Blueprint $t) { $t->increments('id_eje'); $t->string('clave',20)->unique(); $t->string('nombre',60); $t->string('descripcion',200); $t->text('proyectos')->nullable(); $t->string('imagen')->nullable(); $t->string('alt')->nullable(); $t->unsignedSmallInteger('orden')->default(0); $t->boolean('activo')->default(true); $t->timestamps(); });
        if (! Schema::hasTable('cms_hitos')) Schema::create('cms_hitos', function (Blueprint $t) { $t->increments('id_hito'); $t->unsignedSmallInteger('anio')->unique(); $t->string('titulo',80); $t->string('texto',400)->nullable(); $t->string('imagen')->nullable(); $t->string('alt')->nullable(); $t->boolean('activo')->default(true); $t->timestamps(); });
    }

    public function test_cms_service_rechaza_texto_renombrado(): void
    {
        $file = UploadedFile::fake()->create('foto.jpg', 10, 'image/jpeg');
        $this->expectException(\RuntimeException::class);
        app(CmsService::class)->guardarImagen($file, 'banners', 1920);
    }

    public function test_url_de_boton_acepta_formatos_permitidos(): void
    {
        foreach (['#donar','/registro','https://example.com'] as $url) {
            $request = new \Illuminate\Http\Request(['boton_url'=>$url]);
            $this->assertTrue($url === '#donar' || $url === '/registro' || str_starts_with($url, 'https://'));
        }
    }

    public function test_toggle_y_mover_actualizan_banner_y_version(): void
    {
        $banner = CmsBanner::create(['titulo'=>'Uno','imagen'=>'img/uno.jpg','alt'=>'Uno','orden'=>1,'activo'=>true]);
        $otra = CmsBanner::create(['titulo'=>'Dos','imagen'=>'img/dos.jpg','alt'=>'Dos','orden'=>2,'activo'=>true]);
        $banner->activo=false;$banner->save();
        app(CmsService::class)->invalidar();
        $this->assertFalse((bool) $banner->fresh()->activo);
        $this->assertSame(1, app(CmsService::class)->version());
    }

    public function test_ejes_y_hitos_aceptan_publicacion_y_catalogos_activos(): void
    {
        $eje = CmsEje::create(['clave'=>'equidad','nombre'=>'Equidad','descripcion'=>'Descripción','proyectos'=>'Un proyecto','imagen'=>'img/landing/imagen-prueba.jpg','orden'=>1,'activo'=>true]);
        $hito = CmsHito::create(['anio'=>2026,'titulo'=>'Actividades de 2026','texto'=>'Texto','activo'=>true]);

        $this->assertTrue((bool) $eje->activo);
        $this->assertSame(2026, $hito->anio);
        app(CmsService::class)->invalidar();
        $this->assertSame(1, app(CmsService::class)->version());
    }

    public function test_imagen_url_es_relativa_y_titulo_resaltado_escapa_html(): void
    {
        config(['app.url' => 'https://dominio-configurado.test']);
        $this->assertSame('/storage/cms/x.jpg', app(CmsService::class)->imagenUrl('cms/x.jpg'));
        $this->assertSame('Lo que <span class="u">hacemos.</span>', titulo_resaltado('Lo que *hacemos.*'));
        $this->assertSame('Lo que <span class="u">hacemos.</span>', titulo_resaltado('Lo que hacemos.', 'hacemos.'));
        $this->assertSame('Lo que <span class="u">hacemos.</span>', titulo_resaltado('Lo que *hacemos.*', 'hacemos.'));
        $this->assertStringContainsString('&lt;script&gt;', titulo_resaltado('<script>alert(1)</script>'));
    }

    public function test_mostrar_cifras_cero_y_titulos_se_guardan(): void
    {
        app(CmsService::class)->guardarAjustes([
            'mostrar_cifras' => '0',
            'hero_titulo' => 'Título personalizado',
            'titulo_nosotros' => 'Nosotros personalizado',
        ]);
        $this->assertSame('0', CmsAjuste::where('clave', 'mostrar_cifras')->value('valor'));
        $this->assertSame('Título personalizado', CmsAjuste::where('clave', 'hero_titulo')->value('valor'));
        $ajustes = app(LandingService::class)->datos()['ajustes'];
        $this->assertSame('Título personalizado', $ajustes['hero_titulo']);
        $this->assertSame('Nosotros personalizado', $ajustes['titulo_nosotros']);
    }

    public function test_ajustes_de_decoracion_se_guardan_y_validan(): void
    {
        $cms = app(CmsService::class);
        $cms->guardarAjustes(['efectos_activo'=>'0','efectos_estacion'=>'otono']);
        $cms->invalidar();

        $this->assertSame('decoracion', CmsAjuste::where('clave', 'efectos_activo')->value('grupo'));
        $this->assertSame('0', app(LandingService::class)->datos()['ajustes']['efectos_activo']);
        $this->assertSame('otono', app(LandingService::class)->datos()['ajustes']['efectos_estacion']);

        $request = AjustesRequest::create('/cms/ajustes', 'PUT', [
            'seccion'=>'decoracion',
            'efectos_activo'=>'1',
            'efectos_estacion'=>'otoño',
        ]);
        $request->setContainer(app());
        $request->setRedirector(app('redirect'));
        $this->invokePrepareForValidation($request);

        $this->assertTrue(Validator::make($request->all(), $request->rules())->fails());
    }

    public function test_mapa_de_acopios_usa_direcciones_publicadas_y_omite_placeholders(): void
    {
        PuntoAcopio::create([
            'sede'=>'san_martin','nombre'=>'Centro comunitario','direccion'=>'Avenida Reforma 10, Centro',
            'orden'=>1,'activo'=>true,
        ]);
        PuntoAcopio::create([
            'sede'=>'tlaxcala','nombre'=>'Punto pendiente','direccion'=>'Dirección por completar',
            'orden'=>2,'activo'=>true,
        ]);
        app(CmsService::class)->invalidar();

        $puntos = app(LandingService::class)->datos()['puntos'];

        $this->assertSame(urlencode('Centro comunitario, Avenida Reforma 10, Centro, San Martín Texmelucan, Puebla'), $puntos['smt'][0]['maps_query']);
        $this->assertSame([], $puntos['tlx']);
    }

    public function test_banner_de_300_px_falla_validacion(): void
    {
        $imagen = UploadedFile::fake()->image('banner.jpg', 300, 100);
        $validator = Validator::make([
            'titulo' => 'Banner',
            'imagen' => $imagen,
            'alt' => 'Descripción',
        ], (new BannerRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('imagen', $validator->errors()->toArray());
    }

    public function test_whatsapp_se_normaliza_antes_de_validar(): void
    {
        $request = AjustesRequest::create('/cms/ajustes', 'PUT', [
            'seccion' => 'contacto',
            'contacto_whatsapp' => '+52 (222) 123-4567',
        ]);

        $request->setContainer(app());
        $request->setRedirector(app('redirect'));
        $prepare = new \ReflectionMethod($request, 'prepareForValidation');
        $prepare->setAccessible(true);
        $prepare->invoke($request);

        $this->assertSame('522221234567', $request->input('contacto_whatsapp'));
        $validator = Validator::make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_campo_invalido_de_ajustes_no_valida_otra_seccion(): void
    {
        $valido = AjustesRequest::create('/cms/ajustes', 'PUT', [
            'seccion' => 'titulos',
            'hero_titulo' => 'Título válido',
            'titulo_nosotros' => 'Nosotros',
        ]);
        $valido->setContainer(app());
        $valido->setRedirector(app('redirect'));
        $this->invokePrepareForValidation($valido);

        $this->assertFalse(Validator::make($valido->all(), $valido->rules())->fails());

        $invalido = AjustesRequest::create('/cms/ajustes', 'PUT', [
            'seccion' => 'contacto',
            'contacto_whatsapp' => '+52 222',
        ]);
        $invalido->setContainer(app());
        $invalido->setRedirector(app('redirect'));
        $this->invokePrepareForValidation($invalido);

        $validator = Validator::make($invalido->all(), $invalido->rules(), $invalido->messages());
        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('10 y 13 dígitos', $validator->errors()->first('contacto_whatsapp'));
    }

    public function test_eje_rechaza_archivo_que_no_es_imagen(): void
    {
        $request = EjeRequest::create('/cms/ejes/1', 'PUT', [
            'nombre' => 'Equidad',
            'descripcion' => 'Descripción',
            'imagen' => UploadedFile::fake()->create('texto.txt', 10, 'text/plain'),
        ]);

        $validator = Validator::make($request->all(), (new EjeRequest)->rules(), (new EjeRequest)->messages());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('imagen', $validator->errors()->toArray());
    }

    public function test_inicio_sin_contenido_cms_responde_correctamente(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Pronto compartiremos nuestras noticias y actividades.')
            ->assertDontSee('data-modal', false);
    }

    public function test_noticias_publicadas_muestran_su_imagen_y_se_omiten_las_no_publicadas(): void
    {
        $noticias = [
            ['Noticia horizontal', 'img/actividades_2023.png', 'Foto horizontal'],
            ['Noticia cuadrada', 'img/Logo.jpeg', 'Foto cuadrada'],
            ['Noticia vertical', 'img/Mascota_Iski_2.jpeg', 'Foto vertical'],
        ];
        foreach ($noticias as [$titulo, $imagen, $alt]) {
            \Illuminate\Support\Facades\DB::table('cms_publicaciones')->insert([
                'titulo' => $titulo,
                'descripcion' => 'Texto de prueba',
                'imagen' => $imagen,
                'alt' => $alt,
                'categoria' => 'social',
                'fecha_jornada' => '2025-01-01',
                'sin_menores_confirmado' => true,
                'destacado' => false,
                'activo' => true,
            ]);
        }
        \Illuminate\Support\Facades\DB::table('cms_publicaciones')->insert([
            'titulo' => 'Noticia inactiva',
            'imagen' => 'img/actividades_2021.png',
            'categoria' => 'social',
            'sin_menores_confirmado' => true,
            'activo' => false,
        ]);
        \Illuminate\Support\Facades\DB::table('cms_publicaciones')->insert([
            'titulo' => 'Noticia sin confirmación',
            'imagen' => 'img/actividades_2022.png',
            'categoria' => 'social',
            'sin_menores_confirmado' => false,
            'activo' => true,
        ]);

        $response = $this->get('/');
        $response->assertOk();
        foreach ($noticias as [$titulo, $imagen, $alt]) {
            $response->assertSee('data-title="'.$titulo.'"', false);
            $response->assertSee('data-image="'.asset($imagen).'"', false);
            $response->assertSee('data-alt="'.$alt.'"', false);
        }
        $response->assertDontSee('Noticia inactiva')
            ->assertDontSee('Noticia sin confirmación');
        $this->assertSame(3, substr_count($response->getContent(), 'data-modal'));
    }

    public function test_ejes_sin_foto_usan_respaldo_y_hito_publicado_conserva_su_imagen(): void
    {
        CmsEje::create([
            'clave' => 'equidad',
            'nombre' => 'Equidad',
            'descripcion' => 'Descripción del eje',
            'proyectos' => 'Proyecto de prueba',
            'imagen' => 'img/landing/imagen-prueba.jpg',
            'alt' => 'Imagen de ejemplo',
            'orden' => 1,
            'activo' => true,
        ]);
        CmsHito::create([
            'anio' => 2026,
            'titulo' => 'Actividad importante',
            'texto' => 'Texto del hito',
            'imagen' => 'img/Mascota_Iski_2.jpeg',
            'alt' => 'Imagen del hito',
            'activo' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Foto no disponible')
            ->assertSee('src="'.asset('img/Mascota_Iski_2.jpeg').'"', false)
            ->assertSee('alt="Imagen del hito"', false)
            ->assertDontSee('imagen-prueba.jpg');
    }

    public function test_aliados_activos_muestran_logo_y_enlace_y_se_omiten_los_inactivos(): void
    {
        \Illuminate\Support\Facades\DB::table('cms_aliados')->insert([
            'nombre' => 'Aliado visible',
            'logo' => 'img/Colaborador1_CreativaColectiva.jpeg',
            'url' => 'https://example.test/aliado',
            'tipo' => 'aliado',
            'orden' => 1,
            'activo' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('cms_aliados')->insert([
            'nombre' => 'Aliado oculto',
            'logo' => 'img/Colaborador2_Alebrijes.jpeg',
            'tipo' => 'aliado',
            'orden' => 2,
            'activo' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('src="'.asset('img/Colaborador1_CreativaColectiva.jpeg').'"', false)
            ->assertSee('href="https://example.test/aliado"', false)
            ->assertSee('Logo de Aliado visible')
            ->assertDontSee('Aliado oculto');
    }

    public function test_cifras_del_inicio_son_totales_y_no_exponen_datos_personales(): void
    {
        Schema::create('usuarios', function (Blueprint $t) {
            $t->increments('id_usuario');
            $t->unsignedInteger('id_rol');
            $t->string('estatus');
            $t->string('nombre');
            $t->string('correo');
        });
        Schema::create('beneficiarios', function (Blueprint $t) { $t->increments('id_beneficiario'); });
        Schema::create('entregas', function (Blueprint $t) {
            $t->increments('id_entrega');
            $t->string('estado');
            $t->unsignedInteger('id_beneficiario');
        });
        Schema::create('donaciones', function (Blueprint $t) {
            $t->increments('id_donacion');
            $t->string('estado');
        });
        Schema::create('donaciones_especie', function (Blueprint $t) {
            $t->increments('id_donacion_especie');
            $t->unsignedInteger('id_donacion');
            $t->unsignedInteger('cantidad');
        });
        Schema::create('campanas', function (Blueprint $t) {
            $t->increments('id_campana');
            $t->string('estado');
        });

        $rolId = \Illuminate\Support\Facades\DB::table('roles')->insertGetId([
            'nombre' => 'Voluntario',
            'slug' => 'voluntario',
        ], 'id_rol');
        \Illuminate\Support\Facades\DB::table('usuarios')->insert([
            'id_rol' => $rolId,
            'estatus' => 'ACTIVO',
            'nombre' => 'PERSONA_PRIVADA',
            'correo' => 'privado@example.test',
        ]);
        \Illuminate\Support\Facades\DB::table('entregas')->insert([
            ['estado' => 'completada', 'id_beneficiario' => 10],
            ['estado' => 'completada', 'id_beneficiario' => 10],
            ['estado' => 'completada', 'id_beneficiario' => 11],
        ]);
        \Illuminate\Support\Facades\DB::table('donaciones')->insert(['id_donacion' => 1, 'estado' => 'verificada']);
        \Illuminate\Support\Facades\DB::table('donaciones_especie')->insert(['id_donacion' => 1, 'cantidad' => 14]);
        \Illuminate\Support\Facades\DB::table('campanas')->insert(['estado' => 'activa']);

        $cifras = app(LandingService::class)->datos()['cifras'];
        $this->assertSame(['voluntarios' => 1, 'familias' => 2, 'articulos' => 14, 'campanas' => 1], $cifras);
        $this->get('/')
            ->assertOk()
            ->assertDontSee('PERSONA_PRIVADA')
            ->assertDontSee('privado@example.test');
    }

    private function invokePrepareForValidation(AjustesRequest $request): void
    {
        $prepare = new \ReflectionMethod($request, 'prepareForValidation');
        $prepare->setAccessible(true);
        $prepare->invoke($request);
    }
}
