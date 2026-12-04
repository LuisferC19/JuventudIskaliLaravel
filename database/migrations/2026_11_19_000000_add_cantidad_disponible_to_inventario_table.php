<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventario') || Schema::hasColumn('inventario', 'cantidad_disponible')) {
            return;
        }

        Schema::table('inventario', function (Blueprint $table): void {
            $table->decimal('cantidad_disponible', 12, 2)
                ->storedAs('cantidad_total_recibida - cantidad_total_entregada');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('inventario') && Schema::hasColumn('inventario', 'cantidad_disponible')) {
            Schema::table('inventario', function (Blueprint $table): void {
                $table->dropColumn('cantidad_disponible');
            });
        }
    }
};
