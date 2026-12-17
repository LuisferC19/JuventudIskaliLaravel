<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cms_ejes')) {
            Schema::create('cms_ejes', function (Blueprint $table): void {
                $table->increments('id_eje');
                $table->string('clave', 20)->unique();
                $table->string('nombre', 60);
                $table->string('descripcion', 200);
                $table->text('proyectos')->nullable();
                $table->string('imagen', 255)->nullable();
                $table->string('alt', 150)->nullable();
                $table->unsignedSmallInteger('orden')->default(0);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('cms_ejes') && DB::table('cms_ejes')->count() === 0) {
            $ahora = now();
            DB::table('cms_ejes')->insert([
                ['clave'=>'equidad','nombre'=>'Equidad y grupos vulnerados','descripcion'=>'Acompañamos a personas y familias en situación vulnerable, con respeto y sin juzgar.','proyectos'=>"Un juguete, una sonrisa\nManos amigas (donación de ropa)\nRopa a centros de rehabilitación\nAsesoramiento y enlace con albergue\nVisitas a hospitales\nAcompañamiento a adultos mayores\nDonación de despensas y kits",'imagen'=>'img/landing/imagen-prueba.jpg','alt'=>'Imagen representativa de Juventud Iskali','orden'=>1,'activo'=>1,'created_at'=>$ahora,'updated_at'=>$ahora],
                ['clave'=>'ambiente','nombre'=>'Medio ambiente','descripcion'=>'Cuidamos el entorno con acciones concretas y educación ambiental.','proyectos'=>"Una tapita, un granito de arena\nReforestaciones\nLimpieza de calles\nTaller de huertos y reciclaje\nRecolecta de colillas\nFeria ecológica\nTrueque de libros\nRe-Vístete\nSueños sostenibles",'imagen'=>'img/landing/imagen-prueba.jpg','alt'=>'Imagen representativa de Juventud Iskali','orden'=>2,'activo'=>1,'created_at'=>$ahora,'updated_at'=>$ahora],
                ['clave'=>'inclusion','nombre'=>'Inclusión','descripcion'=>'Abrimos espacios donde todas las personas participan: lengua de señas, braille y arte.','proyectos'=>"Concierto inclusivo\nCafé para todos\nTalleres de braille y LSM\nNotas que levantan\nMurales conscientes",'imagen'=>'img/landing/imagen-prueba.jpg','alt'=>'Imagen representativa de Juventud Iskali','orden'=>3,'activo'=>1,'created_at'=>$ahora,'updated_at'=>$ahora],
                ['clave'=>'formacion','nombre'=>'Formación juvenil','descripcion'=>'Formamos jóvenes líderes que se escuchan, se cuidan y actúan.','proyectos'=>"Hablemos de salud mental\nPláticas «Carta al planeta»\nFormación de liderazgo\nEspacios para la expresión juvenil\nDinámicas de integración y aprendizaje",'imagen'=>'img/landing/imagen-prueba.jpg','alt'=>'Imagen representativa de Juventud Iskali','orden'=>4,'activo'=>1,'created_at'=>$ahora,'updated_at'=>$ahora],
            ]);
        }

        if (! Schema::hasTable('cms_hitos')) {
            Schema::create('cms_hitos', function (Blueprint $table): void {
                $table->increments('id_hito');
                $table->unsignedSmallInteger('anio')->unique();
                $table->string('titulo', 80);
                $table->string('texto', 400)->nullable();
                $table->string('imagen', 255)->nullable();
                $table->string('alt', 150)->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
                $table->index(['activo', 'anio'], 'idx_hitos_activo_anio');
            });
        }

        if (Schema::hasTable('cms_hitos') && DB::table('cms_hitos')->count() === 0) {
            $ahora = now();
            $hitos = [];
            for ($anio = 2021; $anio <= 2025; $anio++) {
                $hitos[] = ['anio'=>$anio,'titulo'=>"Actividades de {$anio}",'texto'=>'Texto por completar desde el panel de Sitio web.','imagen'=>null,'alt'=>null,'activo'=>1,'created_at'=>$ahora,'updated_at'=>$ahora];
            }
            DB::table('cms_hitos')->insert($hitos);
        }

        if (Schema::hasTable('actividades') && ! Schema::hasColumn('actividades', 'publicar_en_web')) {
            Schema::table('actividades', function (Blueprint $table): void {
                $table->boolean('publicar_en_web')->default(false)->after('estado');
                $table->index(['publicar_en_web', 'fecha_inicio'], 'idx_actividad_publicar_web_fecha');
            });
        }

        if (Schema::hasTable('cms_banners') && Schema::hasColumn('cms_banners', 'activo')) {
            DB::table('cms_banners')->update(['activo' => 0]);
        }

        if (Schema::hasTable('cms_ajustes')) {
            foreach (['hero_titulo','nosotros_titulo','eje_servicio','eje_ambiente','eje_inclusion','eje_liderazgo'] as $clave) {
                DB::table('cms_ajustes')->where('clave', $clave)->delete();
            }
            $nuevos = [
                'mostrar_cifras' => ['1', 'general'],
                'whatsapp_mensaje' => ['Hola, quiero más información sobre Juventud Iskali', 'contacto'],
                'contacto_direccion' => ['', 'contacto'],
            ];
            foreach ($nuevos as $clave => [$valor, $grupo]) {
                if (! DB::table('cms_ajustes')->where('clave', $clave)->exists()) {
                    DB::table('cms_ajustes')->insert(['clave'=>$clave,'valor'=>$valor,'grupo'=>$grupo,'updated_at'=>now()]);
                }
            }
            if (DB::table('cms_ajustes')->where('clave', 'hero_texto')->exists()) {
                // La migración no sobrescribe este valor capturado.
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('actividades') && Schema::hasColumn('actividades', 'publicar_en_web')) {
            Schema::table('actividades', fn (Blueprint $table) => $table->dropIndex('idx_actividad_publicar_web_fecha'));
            Schema::table('actividades', fn (Blueprint $table) => $table->dropColumn('publicar_en_web'));
        }
        Schema::dropIfExists('cms_hitos');
        Schema::dropIfExists('cms_ejes');
    }
};
