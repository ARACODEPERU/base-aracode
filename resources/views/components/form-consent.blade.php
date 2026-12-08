{{--
    Casillas de consentimiento de los formularios de captación.

    - privacy_accepted: obligatoria. Sin marcarla el formulario no se envía.
    - marketing_accepted: opcional y desmarcada. Autoriza correo y WhatsApp.

    El servidor valida ambas con App\Support\LeadConsent y guarda la fecha y la
    versión del documento aceptado.
--}}
@once
    <style>
        .cpa-consent-fields {
            margin: 0 0 14px;
            font-size: 0.82rem;
            line-height: 1.45;
        }

        .cpa-consent-fields .cpa-consent-field {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 8px;
            color: #4b5563;
            cursor: pointer;
        }

        .cpa-consent-fields .cpa-consent-field:last-child {
            margin-bottom: 0;
        }

        .cpa-consent-fields input[type="checkbox"] {
            margin-top: 2px;
            width: 16px;
            height: 16px;
            flex: 0 0 16px;
            accent-color: #e30613;
        }

        .cpa-consent-fields a {
            color: inherit;
            text-decoration: underline;
        }

        .cpa-consent-fields a:hover {
            color: #e30613;
        }

        :is(.dark, .dark-only) .cpa-consent-fields .cpa-consent-field {
            color: #cbd2e1;
        }
    </style>
@endonce

<div {{ $attributes->merge(['class' => 'cpa-consent-fields']) }}>
    <label class="cpa-consent-field">
        <input type="checkbox" name="privacy_accepted" value="1" required
            {{ old('privacy_accepted') ? 'checked' : '' }}>
        <span>
            He leído y acepto la
            <a href="{{ route('politicas_privacidad') }}" target="_blank" rel="noopener">Política de Privacidad</a>.
        </span>
    </label>
    <label class="cpa-consent-field">
        <input type="checkbox" name="marketing_accepted" value="1"
            {{ old('marketing_accepted') ? 'checked' : '' }}>
        <span>Acepto recibir información comercial de CPA Academy por correo y WhatsApp.</span>
    </label>
</div>
