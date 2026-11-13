<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * tinstitution es de las pocas tablas en utf8mb4_general_ci y las columnas agregadas heredaron esa collation,
 * mientras tprestador / tsistema_agua quedaron en utf8mb4_unicode_ci: MySQL rechaza comparar ambas
 * ("Illegal mix of collations") en los withCount y joins.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE tinstitution
            MODIFY idPrestador CHAR(13) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
            MODIFY idSistema CHAR(13) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE tinstitution
            MODIFY idPrestador CHAR(13) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
            MODIFY idSistema CHAR(13) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL');
    }
};
