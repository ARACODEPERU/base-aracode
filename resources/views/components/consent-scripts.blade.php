{{--
    Scripts de seguimiento (GA4, Meta Pixel, OpenAI Ads) leidos de los
    parametros P000034, P000035, P000036 y P000037.

    Se imprimen como <template> para que el navegador no los ejecute: el gestor
    de consentimiento los activa solo cuando el visitante acepta su categoria.
--}}
@foreach (\App\Support\TrackingScripts::blocks() as $block)
    <template data-cpa-consent="{{ $block['category'] }}" data-cpa-code="{{ $block['code'] }}">{!! $block['html'] !!}</template>
@endforeach
