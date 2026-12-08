<?php

namespace App\Support;

use App\Models\Parameter;

/**
 * Scripts de terceros guardados en parametros del sistema.
 *
 * Cada script se imprime dentro de un <template data-cpa-consent="..."> y el
 * gestor de consentimiento (public/js/cpa-consent.js) lo ejecuta solo cuando el
 * visitante acepta la categoria correspondiente. Asi el codigo se edita desde
 * el panel de parametros sin quedar fijo en las vistas.
 */
class TrackingScripts
{
    /**
     * Codigo del parametro => categoria de consentimiento.
     */
    public const SCRIPTS = [
        'P000034' => 'analytics', // Google Analytics 4
        'P000035' => 'marketing', // Meta Pixel
        'P000036' => 'marketing', // OpenAI Ads Measurement Pixel
        'P000037' => 'analytics', // Microsoft Clarity
    ];

    /**
     * Indica si el parametro guarda codigo HTML/JS que debe guardarse sin escapar.
     */
    public static function isRaw(?string $code): bool
    {
        return $code !== null
            && ($code === PageSnippet::PARAMETER_CODE || array_key_exists($code, self::SCRIPTS));
    }

    /**
     * Scripts con contenido, listos para imprimirse como plantillas inertes.
     *
     * @return array<int, array{code: string, category: string, html: string}>
     */
    public static function blocks(): array
    {
        $values = Parameter::query()
            ->whereIn('parameter_code', array_keys(self::SCRIPTS))
            ->pluck('value_default', 'parameter_code');

        $blocks = [];

        foreach (self::SCRIPTS as $code => $category) {
            $html = self::decode((string) ($values[$code] ?? ''));

            if ($html === '') {
                continue;
            }

            $blocks[] = [
                'code' => $code,
                'category' => $category,
                'html' => $html,
            ];
        }

        return $blocks;
    }

    /**
     * El formulario de parametros puede guardar el codigo escapado una o varias
     * veces; se decodifica hasta obtener el HTML real.
     */
    private static function decode(string $value): string
    {
        $value = trim($value);

        for ($i = 0; $i < 3; $i++) {
            $decoded = htmlspecialchars_decode($value, ENT_QUOTES);

            if ($decoded === $value) {
                break;
            }

            $value = $decoded;
        }

        return trim($value);
    }
}
