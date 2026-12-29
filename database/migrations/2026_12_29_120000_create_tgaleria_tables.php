<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Galerías de "Ruta del Agua" administradas desde el panel. Registra las dos de Abancay que antes estaban
 * fijas en el código: apuntan a sus archivos originales en img/rutas, que no se mueven ni se copian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tgaleria', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('place', 120)->nullable();
            $table->string('audience', 40)->nullable();
            $table->date('event_date')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('cover_id')->nullable();
            $table->boolean('status')->default(true);
            $table->boolean('is_protected')->default(false);
            $table->timestamps();
        });

        Schema::create('tgaleria_foto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('galeria_id')->constrained('tgaleria')->cascadeOnDelete();
            $table->string('path', 255);
            $table->string('thumb', 255)->nullable();
            $table->string('caption', 200)->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_protected')->default(false);
            $table->timestamps();
        });

        $this->seedAlbum('Alumnos', 'Los estudiantes aprenden sobre el ciclo del agua y su importancia en nuestra comunidad.',
            array_map(fn ($n) => "img/rutas/abancay/rutaaguaalumnos/{$n}.jpg", [...range(3, 19), ...range(21, 25)]));
        $this->seedAlbum('Docentes', 'Capacitación docente sobre gestión del agua y metodologías de enseñanza ambiental.',
            array_map(fn ($n) => "img/rutas/abancay/rutaaguadocentes/d{$n}.jpg", range(1, 23)));
    }

    private function seedAlbum(string $audience, string $description, array $paths): void
    {
        $id = DB::table('tgaleria')->insertGetId([
            'title' => "Ruta del Agua Abancay - {$audience}", 'place' => 'Abancay', 'audience' => $audience,
            'description' => $description, 'status' => 1, 'is_protected' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ($paths as $i => $path) {
            $size = is_file(public_path($path)) ? getimagesize(public_path($path)) : false;
            DB::table('tgaleria_foto')->insert([
                'galeria_id' => $id, 'path' => $path, 'sort_order' => $i, 'is_protected' => 1,
                'width' => $size[0] ?? null, 'height' => $size[1] ?? null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tgaleria_foto');
        Schema::dropIfExists('tgaleria');
    }
};
