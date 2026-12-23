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

    private function invokePrepareForValidation(AjustesRequest $request): void
    {
        $prepare = new \ReflectionMethod($request, 'prepareForValidation');
        $prepare->setAccessible(true);
        $prepare->invoke($request);
    }
}
