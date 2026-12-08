<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Consentimiento informado de los formularios de captacion de leads.
 *
 * Reglas:
 *  - La aceptacion de la Politica de Privacidad es obligatoria: sin ella el
 *    formulario no se procesa.
 *  - La autorizacion para recibir informacion comercial (correo y WhatsApp) es
 *    opcional y llega desmarcada.
 *  - Se guarda la decision con su fecha y la version del documento aceptado.
 */
class LeadConsent
{
    /**
     * Version de la Politica de Privacidad que se acepta en los formularios.
     * Actualizarla cuando se publique una nueva version del documento.
     */
    public const PRIVACY_VERSION = '2026-12-07';

    /**
     * Reglas de validacion del consentimiento.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'privacy_accepted' => ['required', 'accepted'],
            'marketing_accepted' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Mensajes de validacion en espanol.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'privacy_accepted.required' => 'Debe aceptar la Política de Privacidad para enviar sus datos.',
            'privacy_accepted.accepted' => 'Debe aceptar la Política de Privacidad para enviar sus datos.',
        ];
    }

    /**
     * Acepta el nombre antiguo "acepto" para no romper formularios ya publicados.
     */
    public static function normalize(Request $request): void
    {
        if (! $request->has('privacy_accepted') && $request->boolean('acepto')) {
            $request->merge(['privacy_accepted' => 1]);
        }
    }

    /**
     * Columnas de consentimiento listas para guardar, con su fecha.
     *
     * @return array<string, mixed>
     */
    public static function columns(Request $request): array
    {
        $acceptedAt = Carbon::now();
        $marketing = $request->boolean('marketing_accepted');

        return [
            'privacy_accepted' => true,
            'privacy_accepted_at' => $acceptedAt,
            'privacy_version' => self::PRIVACY_VERSION,
            'marketing_accepted' => $marketing,
            'marketing_accepted_at' => $marketing ? $acceptedAt : null,
        ];
    }
}
