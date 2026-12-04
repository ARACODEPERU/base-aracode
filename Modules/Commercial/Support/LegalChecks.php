<?php

namespace Modules\Commercial\Support;

use Modules\Security\Entities\SecurityBaseTextOption;

/**
 * Casillas legales del bloque F, compartidas por la ficha pública de la
 * negociación y por el carrito de compras.
 *
 * El texto, el enlace y la visibilidad de cada casilla se editan en
 * Configuraciones > Textos base. Aquí solo se resuelven las URL del propio
 * sitio, se parte el texto para pintar el enlace y se arman las reglas de
 * validación, para que el carrito exija exactamente lo mismo que la ficha.
 *
 * El filtro por curso sigue la regla de Textos base: una casilla se muestra si
 * al menos uno de los cursos de la compra la pide (unión), y siempre que el
 * bloque F permita configurarlo en el curso. Sin cursos se envía la
 * configuración de Textos base tal cual.
 */
class LegalChecks
{
    /** Aviso de cada casilla, sin los corchetes del enlace. */
    public const MESSAGES = [
        'terminos' => 'Debes aceptar los Términos y Condiciones para continuar.',
        'devoluciones' => 'Debes aceptar la Política de Devoluciones, Reembolsos y Transferencias para continuar.',
        'privacidad' => 'Debes aceptar la Política de Privacidad para continuar.',
    ];

    /**
     * Casillas visibles, con el enlace resuelto a URL y el texto partido en
     * antes / enlace / después para no inyectar HTML desde el mantenedor.
     *
     * @param  array<int, int|string>  $courseIds  Cursos de la compra.
     * @return array<int, array<string, mixed>>
     */
    public static function options(array $courseIds = []): array
    {
        $links = CommercialLegalLinks::all();

        return collect(SecurityBaseTextOption::forNegotiation($courseIds))
            ->map(fn (array $check) => array_merge($check, [
                'url' => $links[$check['key']] ?? $check['url'],
                'label_parts' => self::labelParts((string) $check['label']),
            ]))
            ->values()
            ->all();
    }

    /**
     * Reglas de validación de las casillas visibles, con el campo del
     * formulario como clave (accepted_terminos, etc.).
     *
     * @param  array<int, int|string>  $courseIds
     * @return array<string, array<int, string>>
     */
    public static function rules(array $courseIds = []): array
    {
        $rules = [];

        foreach (SecurityBaseTextOption::forNegotiation($courseIds) as $check) {
            $rules[$check['field']] = ['required', 'accepted'];
        }

        return $rules;
    }

    /**
     * Avisos en español por campo, para que el mensaje nombre la casilla que
     * falta en vez de la regla genérica de validación.
     *
     * @param  array<int, int|string>  $courseIds
     * @return array<string, string>
     */
    public static function messages(array $courseIds = []): array
    {
        $messages = [];

        foreach (SecurityBaseTextOption::forNegotiation($courseIds) as $check) {
            $message = self::MESSAGES[$check['key']]
                ?? 'Debes aceptar los documentos legales para continuar.';

            $messages[$check['field'] . '.required'] = $message;
            $messages[$check['field'] . '.accepted'] = $message;
        }

        return $messages;
    }

    /**
     * Parte el texto de la casilla en antes / enlace / después. Si el texto no
     * trae corchetes, todo el texto se pinta como enlace.
     *
     * @return array{before: string, link: string, after: string}
     */
    public static function labelParts(string $label): array
    {
        if (preg_match('/^(.*?)\[(.*?)\](.*)$/u', $label, $match)) {
            return [
                'before' => $match[1],
                'link' => $match[2],
                'after' => $match[3],
            ];
        }

        return ['before' => '', 'link' => $label, 'after' => ''];
    }
}
