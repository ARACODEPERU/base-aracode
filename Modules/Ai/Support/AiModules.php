<?php

namespace Modules\Ai\Support;

/**
 * Módulos que consumen IA y su nombre visible.
 *
 * Cada registro de `ai_usages` guarda el código del módulo que hizo la
 * consulta (health, academic, crm...). Los registros anteriores a esta columna
 * no lo tienen: para ellos el módulo se deduce del prefijo de la pantalla
 * ('heal:atencion:voz', 'academico:consulta', 'crm:chat:gemini').
 */
class AiModules
{
    /**
     * Código => nombre visible en la pantalla de consumo.
     */
    private const ETIQUETAS = [
        'ai' => 'IA',
        'health' => 'Salud',
        'dental' => 'Dental',
        'academic' => 'Académico',
        'crm' => 'CRM',
        'cms' => 'CMS',
        'blog' => 'Blog',
        'treasury' => 'Tesorería',
        'sales' => 'Ventas',
        'purchases' => 'Compras',
        'onlineshop' => 'Tienda en línea',
        'restaurant' => 'Restaurante',
        'socialevents' => 'Eventos',
        'helpdesk' => 'Mesa de ayuda',
        'integrationhub' => 'Integraciones',
        'commercial' => 'Comercial',
        'bibliodata' => 'Biblioteca',
        'churchcommunity' => 'Comunidad',
        'performance' => 'Rendimiento',
        'security' => 'Configuración',
    ];

    /**
     * Prefijo de la pantalla => módulo.
     */
    private const PREFIJOS = [
        'ia' => 'ai',
        'aracodito' => 'ai',
        'heal' => 'health',
        'health' => 'health',
        'dental' => 'dental',
        'aca' => 'academic',
        'academico' => 'academic',
        'academic' => 'academic',
        'crm' => 'crm',
        'cms' => 'cms',
        'blog' => 'blog',
        'treasury' => 'treasury',
        'sale' => 'sales',
        'purc' => 'purchases',
        'onli' => 'onlineshop',
        'res' => 'restaurant',
        'even' => 'socialevents',
        'help' => 'helpdesk',
        'integrationhub' => 'integrationhub',
        'commercial' => 'commercial',
        'bib' => 'bibliodata',
        'comm' => 'churchcommunity',
        'performance' => 'performance',
        'security' => 'security',
    ];

    /**
     * Todos los módulos conocidos: código => nombre.
     *
     * @return array<string, string>
     */
    public static function etiquetas(): array
    {
        return self::ETIQUETAS;
    }

    /**
     * Nombre visible del módulo. Un código desconocido se muestra tal cual.
     */
    public static function etiqueta(?string $codigo): ?string
    {
        $codigo = trim((string) $codigo);

        if ($codigo === '') {
            return null;
        }

        return self::ETIQUETAS[$codigo] ?? ucfirst($codigo);
    }

    /**
     * Módulo deducido del nombre de la pantalla que registró el consumo.
     */
    public static function desdePantalla(?string $pantalla): ?string
    {
        $pantalla = mb_strtolower(trim((string) $pantalla));

        if ($pantalla === '') {
            return null;
        }

        $prefijo = explode(':', $pantalla)[0];

        return self::PREFIJOS[$prefijo] ?? null;
    }

    /**
     * Módulo de un registro: el guardado o, si es antiguo, el deducido.
     */
    public static function deRegistro(?string $modulo, ?string $pantalla): ?string
    {
        $modulo = trim((string) $modulo);

        return $modulo !== '' ? $modulo : self::desdePantalla($pantalla);
    }
}
