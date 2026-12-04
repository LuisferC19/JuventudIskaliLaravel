<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actividades', function (Blueprint $table): void {
            $table->string('tipo', 50)->default('Otro');
            $table->string('lugar', 200)->nullable();
            $table->unsignedSmallInteger('cupo')->default(24);
            $table->text('que_llevar')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('actividades', function (Blueprint $table): void {
            $table->dropColumn(['tipo', 'lugar', 'cupo', 'que_llevar']);
        });
    }
};
