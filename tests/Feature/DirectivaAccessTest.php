<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Services\PermisosUsuario;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DirectivaAccessTest extends TestCase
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

        Schema::create('roles', function (Blueprint $table): void {
            $table->increments('id_rol');
            $table->string('nombre');
            $table->string('slug');
            $table->boolean('activo')->default(true);
        });
        Schema::create('permisos', function (Blueprint $table): void {
            $table->increments('id_permiso');
            $table->string('slug')->unique();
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
            $table->string('email')->unique();
            $table->string('contrasena_hash');
            $table->string('estatus');
            $table->timestamp('created_at')->nullable();
        });

        DB::table('roles')->insert([
            'id_rol' => 2,
            'nombre' => 'Directiva',
            'slug' => 'directiva',
            'activo' => true,
        ]);
        DB::table('permisos')->insert([
            ['id_permiso' => 1, 'slug' => 'dashboard.view', 'modulo' => 'Dashboard'],
            ['id_permiso' => 2, 'slug' => 'campaigns.manage', 'modulo' => 'Campanas'],
            ['id_permiso' => 3, 'slug' => 'reports.generate', 'modulo' => 'Donaciones'],
            ['id_permiso' => 4, 'slug' => 'deliveries.view', 'modulo' => 'Entregas'],
            ['id_permiso' => 5, 'slug' => 'inventory.view', 'modulo' => 'Inventario'],
            ['id_permiso' => 6, 'slug' => 'users.view', 'modulo' => 'Usuarios'],
            ['id_permiso' => 7, 'slug' => 'users.approve', 'modulo' => 'Usuarios'],
            ['id_permiso' => 8, 'slug' => 'users.block', 'modulo' => 'Usuarios'],
        ]);
        DB::table('rol_permiso')->insert([
            ['id_rol' => 2, 'id_permiso' => 1],
            ['id_rol' => 2, 'id_permiso' => 2],
            ['id_rol' => 2, 'id_permiso' => 3],
            ['id_rol' => 2, 'id_permiso' => 4],
            ['id_rol' => 2, 'id_permiso' => 5],
            ['id_rol' => 2, 'id_permiso' => 6],
            ['id_rol' => 2, 'id_permiso' => 7],
            ['id_rol' => 2, 'id_permiso' => 8],
        ]);
        DB::table('usuarios')->insert([
            'id_usuario' => 20,
            'id_rol' => 2,
            'nombre' => 'Presidenta',
            'apellido' => 'Prueba',
            'email' => 'directiva@example.test',
            'contrasena_hash' => bcrypt('Password1'),
            'estatus' => Usuario::ESTATUS_ACTIVO,
        ]);
        $this->actingAs(Usuario::query()->findOrFail(20));
    }

    public function test_directiva_no_puede_crear_donaciones(): void
    {
        $this->getJson('/donaciones/create')->assertForbidden();
    }

    public function test_directiva_no_puede_crear_usuarios(): void
    {
        $this->getJson('/usuarios/create')->assertForbidden();
    }

    public function test_directiva_no_puede_ajustar_inventario(): void
    {
        $this->postJson('/inventario/ajustar', [
            'id_tipo_bien' => 1,
            'cantidad_total_recibida' => 10,
            'cantidad_total_entregada' => 2,
            'motivo' => 'Prueba',
        ])->assertForbidden();
    }

    public function test_directiva_no_puede_cambiar_donaciones_ni_entregas(): void
    {
        $this->getJson('/donaciones/1/edit')->assertForbidden();
        $this->postJson('/entregas', [])->assertForbidden();
        $this->putJson('/entregas/1', ['estado' => 'completada'])->assertForbidden();
    }

    public function test_directiva_no_puede_gestionar_donadores(): void
    {
        $this->getJson('/donadores')->assertForbidden();
    }

    public function test_directiva_no_puede_gestionar_beneficiarios(): void
    {
        $this->getJson('/beneficiarios')->assertForbidden();
    }

    public function test_directiva_solo_tiene_lectura_en_donaciones_entregas_e_inventario(): void
    {
        $permisos = app(PermisosUsuario::class);
        $directiva = auth()->user();

        foreach (['donaciones', 'entregas', 'inventario'] as $modulo) {
            $this->assertTrue($permisos->usuarioPuede($directiva, $modulo, 'ver'));
        }

        $this->assertFalse($permisos->usuarioPuede($directiva, 'donaciones', 'crear'));
        $this->assertFalse($permisos->usuarioPuede($directiva, 'entregas', 'crear'));
        $this->assertFalse($permisos->usuarioPuede($directiva, 'inventario', 'editar'));
    }
}
