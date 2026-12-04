<?php

namespace Modules\Commercial\Support;

use Illuminate\Http\Request;
use Modules\CMS\Entities\CmsLegalDocument;
use Modules\Security\Entities\SecurityBaseTextOption;

/**
 * Constancia de las aceptaciones legales del formulario público de negociación.
 *
 * Por cada casilla visible del bloque F guarda el nombre canónico de la
 * aceptación (terms_accepted, refund_accepted, privacy_accepted), la versión del
 * documento legal del CMS vigente en ese momento y los datos del cliente que
 * aceptó (IP, navegador, idioma, referencia y ubicación declarada).
 *
 * La versión se resuelve al aceptar, no al leer: una publicación posterior en el
 * CMS no cambia lo que el cliente aceptó.
 *
 * Las casillas visibles siguen la regla de Textos base: en la ficha con un solo
 * curso se respeta el check de ese curso; en el carrito, la unión de sus cursos.
 */
class LegalAcceptance
{
    /**
     * Arma la constancia que queda en client_data.legal_accepted.
     *
     * @param  array{declared_location?: ?string, declared_country?: ?string}  $client
     * @param  array<int, int|string>  $courseIds  Cursos de la compra o de la negociación.
     * @return array<string, mixed>
     */
    public static function record(Request $request, array $client = [], array $courseIds = []): array
    {
        $acceptedAt = now()->toIso8601String();

        $record = [
            'accepted_at' => $acceptedAt,
            'client' => [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'language' => $request->header('Accept-Language'),
                'referer' => $request->headers->get('referer'),
                'declared_location' => $client['declared_location'] ?? null,
                'declared_country' => $client['declared_country'] ?? null,
            ],
            'details' => [],
        ];

        // Documento activo por tipo: se consulta una sola vez por petición.
        $documents = [];

        foreach (SecurityBaseTextOption::forNegotiation($courseIds) as $check) {
            $name = SecurityBaseTextOption::acceptanceName($check['key']);

            if ($name === null) {
                continue;
            }

            $type = $check['legal_type'] ?? null;

            if ($type !== null && ! array_key_exists($type, $documents)) {
                $documents[$type] = CmsLegalDocument::query()
                    ->where('type', $type)
                    ->where('is_active', true)
                    ->first();
            }

            $document = $type !== null ? ($documents[$type] ?? null) : null;

            $record[$name] = true;
            $record['details'][$name] = [
                'key' => $check['key'],
                'legal_type' => $type,
                'document_id' => $document?->id,
                'version' => $document?->version,
                'title' => $document?->title,
                'label' => $check['label'],
                'url' => $check['url'],
                'accepted_at' => $acceptedAt,
            ];
        }

        return $record;
    }
}
