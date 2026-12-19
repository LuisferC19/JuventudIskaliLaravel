<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NavigationShellTest extends TestCase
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

        $this->createSchema();
    }

    public function test_cms_sections_render_the_shared_navigation_shell(): void
    {
        DB::table('roles')->insert(['id_rol' => 1, 'nombre' => 'Superadministrador', 'slug' => 'superadmin']);
        DB::table('permisos')->insert([
            ['id_permiso' => 1, 'slug' => 'cms.manage', 'modulo' => 'CMS'],
            ['id_permiso' => 2, 'slug' => 'dashboard.view', 'modulo' => 'Dashboard'],
        ]);
        DB::table('rol_permiso')->insert([
            ['id_rol' => 1, 'id_permiso' => 1],
            ['id_rol' => 1, 'id_permiso' => 2],
        ]);
        DB::table('usuarios')->insert([
            'id_usuario' => 1,
            'id_rol' => 1,
            'nombre' => 'Admin',
            'apellido' => 'Iskali',
            'email' => 'admin@example.test',
            'contrasena_hash' => bcrypt('Password1'),
            'estatus' => 'ACTIVO',
        ]);
        $this->actingAs(Usuario::query()->findOrFail(1));

        foreach ([
            'cms.banners.index',
            'cms.publicaciones.index',
            'cms.puntos.index',
            'cms.aliados.index',
            'cms.ajustes.index',
        ] as $route) {
            $response = $this->get(route($route));
            $response->assertOk()
                ->assertSee('id="menu-toggle"', false)
                ->assertSee('id="sidebar"', false)
                ->assertSee('class="topbar"', false)
                ->assertSee('Sitio web');
        }
    }

    private function createSchema(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->increments('id_rol');
            $table->string('nombre');
            $table->string('slug');
        });
        Schema::create('permisos', function (Blueprint $table): void {
            $table->increments('id_permiso');
            $table->string('slug');
            $table->string('modulo');
        });
        Schema::create('rol_permiso', function (Blueprint $table): void {
            $table->unsignedInteger('id_rol');
            $table->unsignedInteger('id_permiso');
        });
        Schema::create('usuarios', function (Blueprint $table): void {
            $table->increments('id_usuario');
            $table->unsignedInteger('id_rol');
            $table->string('nombre');
            $table->string('apellido');
            $table->string('email');
            $table->string('contrasena_hash');
            $table->string('estatus');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('notificaciones', function (Blueprint $table): void {
            $table->increments('id_notificacion');
            $table->unsignedInteger('id_usuario');
            $table->string('canal');
            $table->boolean('leida');
        });
        Schema::create('cms_banners', function (Blueprint $table): void {
            $table->increments('id_banner');
            $table->string('titulo');
            $table->text('texto')->nullable();
            $table->string('imagen')->nullable();
            $table->string('alt')->nullable();
            $table->string('boton_texto')->nullable();
            $table->string('boton_url')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->date('visible_desde')->nullable();
            $table->date('visible_hasta')->nullable();
            $table->unsignedInteger('id_usuario')->nullable();
            $table->timestamps();
        });
        Schema::create('cms_publicaciones', function (Blueprint $table): void {
            $table->increments('id_publicacion');
            $table->string('titulo');
            $table->text('descripcion')->nullable();
            $table->string('imagen');
            $table->string('alt')->nullable();
            $table->string('categoria')->default('social');
            $table->date('fecha_jornada')->nullable();
            $table->boolean('sin_menores_confirmado')->default(false);
            $table->boolean('destacado')->default(false);
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('id_usuario')->nullable();
            $table->timestamps();
        });
        Schema::create('puntos_acopio', function (Blueprint $table): void {
            $table->increments('id_punto');
            $table->string('sede');
            $table->string('nombre');
            $table->string('direccion');
            $table->string('referencia')->nullable();
            $table->string('telefono')->nullable();
            $table->string('horario')->nullable();
            $table->text('insumos_prioritarios')->nullable();
            $table->string('maps_url')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
        Schema::create('cms_aliados', function (Blueprint $table): void {
            $table->increments('id_aliado');
            $table->string('nombre');
            $table->string('logo');
            $table->string('url')->nullable();
            $table->string('tipo')->default('aliado');
            $table->string('nivel')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
        Schema::create('cms_ajustes', function (Blueprint $table): void {
            $table->string('clave', 60)->primary();
            $table->text('valor')->nullable();
            $table->string('grupo', 30);
            $table->timestamp('updated_at')->nullable();
        });
    }
}
