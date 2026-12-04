<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DonadorPortalAccessTest extends TestCase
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
        Schema::create('permisos', function ($table): void {
            $table->increments('id_permiso');
            $table->string('slug')->unique();
        });
        Schema::create('rol_permiso', function ($table): void {
            $table->unsignedInteger('id_rol');
            $table->unsignedInteger('id_permiso');
            $table->primary(['id_rol', 'id_permiso']);
        });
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
            $table->dateTime('fecha_bloqueo_temporal')->nullable();
            $table->dateTime('ultimo_acceso')->nullable();
            $table->dateTime('created_at')->nullable();
        });
        Schema::create('historial_accesos', function ($table): void {
            $table->increments('id_acceso');
            $table->unsignedInteger('id_usuario');
            $table->string('tipo_accion');
            $table->dateTime('fecha_hora')->useCurrent();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->boolean('exitoso')->default(true);
        });
        Schema::create('donadores', function ($table): void {
            $table->increments('id_donador');
            $table->unsignedInteger('id_usuario')->nullable();
            $table->integer('puntos_acumulados')->default(0);
            $table->boolean('activo')->default(true);
        });
        Schema::create('donaciones', function ($table): void {
            $table->increments('id_donacion');
            $table->unsignedInteger('id_donador')->nullable();
            $table->unsignedInteger('id_campana')->nullable();
            $table->dateTime('fecha_recepcion');
            $table->string('estado');
        });
        Schema::create('campanas', function ($table): void {
            $table->increments('id_campana');
            $table->string('nombre');
        });
        Schema::create('donaciones_especie', function ($table): void {
            $table->unsignedInteger('id_donacion')->primary();
            $table->string('descripcion')->nullable();
            $table->decimal('cantidad', 10, 2);
            $table->string('unidad_medida');
        });
        Schema::create('notificaciones', function ($table): void {
            $table->increments('id_notificacion');
            $table->unsignedInteger('id_usuario');
            $table->string('canal');
            $table->boolean('leida')->default(false);
        });

        DB::table('roles')->insert(['id_rol' => 6, 'nombre' => 'Donador', 'slug' => 'donador']);
        DB::table('permisos')->insert(['id_permiso' => 1, 'slug' => 'donations.view_own']);
        DB::table('rol_permiso')->insert(['id_rol' => 6, 'id_permiso' => 1]);
        DB::table('usuarios')->insert([
            'id_usuario' => 12,
            'id_rol' => 6,
            'nombre' => 'Donador',
            'apellido' => 'Persona',
            'email' => 'donador2@iskali.test',
            'contrasena_hash' => '$2y$10$uT3.EKy/rylwdD2fg3Sz7.fQd2yPvbqKrFMXXpGADsZ3o4tveBm5O',
            'estatus' => 'ACTIVO',
            'created_at' => now(),
        ]);
        DB::table('donadores')->insert([
            'id_donador' => 2,
            'id_usuario' => 12,
            'puntos_acumulados' => 150,
            'activo' => true,
        ]);
        DB::table('campanas')->insert([
            ['id_campana' => 1, 'nombre' => 'Campaña propia'],
            ['id_campana' => 2, 'nombre' => 'Campaña ajena'],
        ]);
        DB::table('donaciones')->insert([
            ['id_donacion' => 1, 'id_donador' => 2, 'id_campana' => 1, 'fecha_recepcion' => now(), 'estado' => 'verificada'],
            ['id_donacion' => 2, 'id_donador' => 99, 'id_campana' => 2, 'fecha_recepcion' => now(), 'estado' => 'verificada'],
        ]);
        DB::table('donaciones_especie')->insert([
            ['id_donacion' => 1, 'descripcion' => 'Aportación propia', 'cantidad' => 50, 'unidad_medida' => 'kg'],
            ['id_donacion' => 2, 'descripcion' => 'Aportación privada', 'cantidad' => 20, 'unidad_medida' => 'kg'],
        ]);
    }

    public function test_seed_donor_can_log_in_and_only_sees_their_own_donations(): void
    {
        $this->post(route('login.authenticate'), [
            'email' => 'donador2@iskali.test',
            'password' => 'Iskali2026!',
        ])->assertRedirect(route('donador.portal'));

        $this->assertAuthenticated();
        $this->get(route('donador.portal'))
            ->assertOk()
            ->assertSee('Mi portal de donador')
            ->assertSee('Campaña propia')
            ->assertSee('Aportación propia')
            ->assertDontSee('Campaña ajena')
            ->assertDontSee('Aportación privada');
    }
}
