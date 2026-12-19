<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $indexes = [
            'donaciones' => [['estado', 'fecha_recepcion'], 'donaciones_estado_fecha_recepcion_index'],
            'entregas' => [['estado', 'fecha_entrega'], 'entregas_estado_fecha_entrega_index'],
            'campanas' => [['estado'], 'campanas_estado_index'],
            'notificaciones' => [['id_usuario', 'leida'], 'notificaciones_usuario_leida_index'],
            'usuarios' => [['id_rol', 'estatus'], 'usuarios_rol_estatus_index'],
        ];

        foreach ($indexes as $table => [$columns, $name]) {
            if (!Schema::hasTable($table) || Schema::hasIndex($table, $name)) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) use ($columns, $name): void {
                $blueprint->index($columns, $name);
            });
        }
    }

    public function down(): void
    {
        $indexes = [
            'donaciones' => 'donaciones_estado_fecha_recepcion_index',
            'entregas' => 'entregas_estado_fecha_entrega_index',
            'campanas' => 'campanas_estado_index',
            'notificaciones' => 'notificaciones_usuario_leida_index',
            'usuarios' => 'usuarios_rol_estatus_index',
        ];

        foreach ($indexes as $table => $name) {
            if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
            }
        }
    }
};
