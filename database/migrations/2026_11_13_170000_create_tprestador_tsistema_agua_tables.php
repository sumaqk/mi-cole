<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prestador de agua y sistema de agua de cada colegio, con los datos de DATASS (módulos II y III).
 * Los sí/no son nullable: null = DATASS no tiene el dato, distinto de un "No".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tprestador', function (Blueprint $table) {
            $table->char('idPrestador', 13)->primary();
            $table->string('codigo', 30)->nullable();
            $table->string('name', 255);
            $table->string('tipo', 120)->nullable();
            $table->string('origen', 40)->nullable();
            $table->string('presidente', 150)->nullable();
            $table->string('presidente_telefono', 30)->nullable();
            $table->string('operador', 150)->nullable();
            $table->string('operador_telefono', 30)->nullable();
            $table->string('tesorero', 150)->nullable();
            $table->date('ultima_eleccion')->nullable();
            $table->unsignedInteger('asociados')->nullable();
            $table->boolean('cobra_cuota')->nullable();
            $table->decimal('cuota_familiar', 8, 2)->nullable();
            $table->boolean('inscrito_municipalidad')->nullable();
            $table->boolean('supervisado_municipalidad')->nullable();
            $table->date('fecha_datass')->nullable();
            $table->text('observacion')->nullable();
            $table->timestamps();
        });

        Schema::create('tsistema_agua', function (Blueprint $table) {
            $table->char('idSistema', 13)->primary();
            $table->char('idPrestador', 13)->nullable()->index();
            $table->string('codigo', 30)->nullable();
            $table->string('name', 255);
            $table->string('centro_poblado', 150)->nullable();
            $table->string('ubigeo_ccpp', 12)->nullable();
            $table->string('estado_infraestructura', 40)->nullable();
            $table->string('tipo_sistema', 80)->nullable();
            $table->boolean('agua_24h')->nullable();
            $table->boolean('tiene_clorador')->nullable();
            $table->boolean('clora')->nullable();
            $table->string('tipo_clorador', 80)->nullable();
            $table->string('recarga_cloro', 40)->nullable();
            $table->boolean('mide_cloro')->nullable();
            $table->unsignedInteger('poblacion')->nullable();
            $table->unsignedInteger('viviendas')->nullable();
            $table->text('observacion')->nullable();
            $table->timestamps();
        });

        Schema::table('tinstitution', function (Blueprint $table) {
            $table->char('idPrestador', 13)->nullable()->index()->after('lender');
            $table->char('idSistema', 13)->nullable()->index()->after('idPrestador');
        });
    }

    public function down(): void
    {
        Schema::table('tinstitution', function (Blueprint $table) {
            $table->dropIndex(['idPrestador']);
            $table->dropIndex(['idSistema']);
            $table->dropColumn(['idPrestador', 'idSistema']);
        });
        Schema::dropIfExists('tsistema_agua');
        Schema::dropIfExists('tprestador');
    }
};
