<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El contenido de una entrada del blog se guardaba en una columna `binary`,
 * que en MySQL es un BLOB y corta en 65.535 bytes. Como el HTML se guarda
 * pasado por htmlentities, ese limite se alcanzaba con articulos de pocas
 * decenas de miles de caracteres y el contenido se truncaba.
 *
 * MySQL no tiene un tipo de ~100 MB: los tipos de texto son TINYTEXT (255 B),
 * TEXT (64 KB), MEDIUMTEXT (16 MB) y LONGTEXT (4 GB). Se usa MEDIUMTEXT, el
 * escalon inmediato por encima del BLOB y el que mejor encaja sin abrir la
 * puerta a filas de gigabytes.
 *
 * Es idempotente: si la tabla no existe, la columna no existe o ya es
 * MEDIUMTEXT, no hace nada, asi que puede ejecutarse varias veces sin duplicar
 * ni fallar.
 */
return new class extends Migration
{
    /** Limite de MEDIUMTEXT en bytes. */
    private const LIMITE_MEDIUMTEXT = 16777215;

    public function up(): void
    {
        if (! Schema::hasTable('blog_articles') || ! Schema::hasColumn('blog_articles', 'content_text')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        // sqlite no limita el tamaño de una columna, no hay nada que corregir.
        if ($driver === 'sqlite') {
            return;
        }

        $tipoActual = strtolower((string) Schema::getColumnType('blog_articles', 'content_text'));

        // Ya esta en el tipo buscado: no se reescribe la tabla.
        if ($tipoActual === 'mediumtext') {
            return;
        }

        // en PostgreSQL el texto no tiene limite practico.
        if ($driver === 'pgsql') {
            if ($tipoActual !== 'text') {
                DB::statement('ALTER TABLE "blog_articles" ALTER COLUMN "content_text" TYPE TEXT');
            }

            return;
        }

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        // Red de seguridad: si algun articulo ya supera el limite de MEDIUMTEXT
        // (por ejemplo porque la columna se amplio antes a LONGTEXT), recortarlo
        // borraria contenido. En ese caso se aborta con un mensaje claro.
        $masLargo = (int) DB::table('blog_articles')->max(DB::raw('length(content_text)'));

        if ($masLargo > self::LIMITE_MEDIUMTEXT) {
            throw new RuntimeException(
                'No se puede pasar content_text a MEDIUMTEXT: hay un articulo de '
                . $masLargo . ' bytes y el limite son ' . self::LIMITE_MEDIUMTEXT . ' bytes.'
            );
        }

        DB::statement('ALTER TABLE `blog_articles` MODIFY `content_text` MEDIUMTEXT NULL COMMENT \'Contenido HTML del articulo (hasta 16 MB)\'');
    }

    public function down(): void
    {
        // No se revierte: volver al BLOB de 64 KB recortaria los articulos largos.
    }
};
