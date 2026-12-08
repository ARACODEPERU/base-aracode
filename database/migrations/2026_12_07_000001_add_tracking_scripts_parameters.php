<?php

use App\Models\Parameter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Mueve a parametros del sistema los scripts que estaban fijos en las vistas:
 *
 *   P000034  Google Analytics 4 (antes en layouts/webpage.blade.php)
 *   P000035  Meta Pixel         (antes en layouts/webpage.blade.php)
 *   P000036  OpenAI Ads Pixel   (antes en components/header.blade.php)
 *
 * Se cargan solo cuando el visitante acepta su categoria de consentimiento
 * (analiticas o marketing). La numeracion continua la serie P0000xx existente.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('parameters')) {
            return;
        }

        foreach ($this->scripts() as $code => $script) {
            if (Parameter::where('parameter_code', $code)->exists()) {
                continue;
            }

            Parameter::create([
                'parameter_code' => $code,
                'description' => $script['description'],
                'control_type' => 'tx',
                'json_query_data' => null,
                'value_default' => $script['value'],
            ]);
        }
    }

    public function down(): void
    {
        Parameter::whereIn('parameter_code', array_keys($this->scripts()))->delete();
    }

    /**
     * @return array<string, array{description: string, value: string}>
     */
    private function scripts(): array
    {
        return [
            'P000034' => [
                'description' => 'Google Analytics 4 (GA4). Se carga solo si el visitante acepta cookies analiticas. Pega el snippet completo (script async + configuracion). No dupliques la misma propiedad en P000022 ni en GTM.',
                'value' => <<<'HTML'
<script async src="https://www.googletagmanager.com/gtag/js?id=G-WXX1QVD5Y0"></script>
<script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
        dataLayer.push(arguments);
    }
    gtag('js', new Date());

    gtag('config', 'G-WXX1QVD5Y0');
</script>
HTML,
            ],
            'P000035' => [
                'description' => 'Meta Pixel (Facebook/Instagram). Se carga solo si el visitante acepta cookies de marketing. Pega el codigo completo que entrega Meta, incluido el bloque <noscript>.',
                'value' => <<<'HTML'
<script>
    ! function(f, b, e, v, n, t, s) {
        if (f.fbq) return;
        n = f.fbq = function() {
            n.callMethod ?
                n.callMethod.apply(n, arguments) : n.queue.push(arguments)
        };
        if (!f._fbq) f._fbq = n;
        n.push = n;
        n.loaded = !0;
        n.version = '2.0';
        n.queue = [];
        t = b.createElement(e);
        t.async = !0;
        t.src = v;
        s = b.getElementsByTagName(e)[0];
        s.parentNode.insertBefore(t, s)
    }(window, document, 'script',
        'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '791233956872790');
    fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
        src="https://www.facebook.com/tr?id=791233956872790&ev=PageView&noscript=1" /></noscript>
HTML,
            ],
            'P000036' => [
                'description' => 'OpenAI Ads Measurement Pixel (cookies __obref y __oppref). Se carga solo si el visitante acepta cookies de marketing. Manten el script de bzrcdn.openai.com sin la opcion debug.',
                'value' => <<<'HTML'
<script>!function(w,d,s,u){if(w.oaiq)return;var q=function(){q.q.push(arguments)};q.q=[];w.oaiq=q;var j=d.createElement(s);j.async=1;j.src=u;var f=d.getElementsByTagName(s)[0];f.parentNode.insertBefore(j,f)}(window,document,"script","https://bzrcdn.openai.com/sdk/oaiq.min.js");oaiq("init",{pixelId:"5QtnU8S3JTK5hx2Ch3sqkR"});</script>
HTML,
            ],
        ];
    }
};
