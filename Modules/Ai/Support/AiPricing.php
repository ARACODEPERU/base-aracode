<?php

namespace Modules\Ai\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Ai\Entities\AiModelPrice;
use Modules\Ai\Entities\AiSpeechPrice;

/**
 * Cálculo del costo estimado de una consulta.
 *
 * Usa la tarifa activa de `ai_model_prices` (editable desde el módulo). Si el
 * modelo no tiene fila, cae a las tarifas de respaldo de ai.prices para no
 * dejar el costo en cero.
 */
class AiPricing
{
    /**
     * Costo en dólares para la cantidad de tokens indicada.
     */
    public static function cost(string $provider, string $model, int $promptTokens, int $completionTokens): float
    {
        [$input, $output] = self::rates($provider, $model);

        $cost = ($promptTokens / 1_000_000) * $input
            + ($completionTokens / 1_000_000) * $output;

        // 10 decimales: las consultas cortas cuestan fracciones muy pequeñas
        // de un dólar y con menos decimales el costo queda en cero.
        return round($cost, 10);
    }

    /**
     * Costo de una transcripción de audio, cobrada por minuto.
     *
     * Los modelos de voz no cobran por token en todas las plataformas: para
     * que el consumo del dictado no quede en cero se usa la tarifa de audio.
     */
    public static function speechCost(string $provider, ?float $seconds, ?string $model = null): float
    {
        if ($seconds === null || $seconds <= 0) {
            return 0.0;
        }

        $perMinute = self::speechRate($provider, $model);

        if ($perMinute <= 0) {
            return 0.0;
        }

        return round(($seconds / 60) * $perMinute, 10);
    }

    /**
     * Tarifa por minuto de un modelo de voz: primero la fila editable de
     * `ai_speech_prices` y, si no existe, la tarifa de respaldo de la
     * configuración.
     */
    public static function speechRate(string $provider, ?string $model = null): float
    {
        $candidatos = [];

        if ($model !== null && trim($model) !== '') {
            $candidatos[] = $model;
            // Algunos proveedores agregan la fecha al modelo en la respuesta.
            $sinFecha = self::sinFecha($model);

            if ($sinFecha !== $model) {
                $candidatos[] = $sinFecha;
            }
        }

        foreach (array_unique($candidatos) as $candidato) {
            $guardado = self::storedSpeechPrice($provider, $candidato);

            if ($guardado !== null) {
                return $guardado;
            }
        }

        $tarifas = (array) config('ai.speech_prices.' . $provider, []);

        foreach (array_unique([...$candidatos, 'default']) as $candidato) {
            $guardado = self::storedSpeechPrice($provider, $candidato);

            if ($guardado !== null) {
                return $guardado;
            }

            if (isset($tarifas[$candidato])) {
                return (float) $tarifas[$candidato];
            }
        }

        return 0.0;
    }

    /**
     * Tarifa guardada y activa de un modelo de voz, o null si no existe.
     */
    private static function storedSpeechPrice(string $provider, string $model): ?float
    {
        if (! Schema::hasTable('ai_speech_prices')) {
            return null;
        }

        return Cache::remember(
            'ai:speech-price:' . $provider . ':' . $model,
            now()->addMinutes(10),
            function () use ($provider, $model) {
                $row = AiSpeechPrice::query()
                    ->where('provider', $provider)
                    ->where('model', $model)
                    ->where('active', true)
                    ->first();

                return $row !== null ? (float) $row->price_per_minute : null;
            }
        );
    }

    /**
     * Costo de venta al usuario final, en dólares, para los tokens indicados.
     *
     * Usa las tarifas de venta editables de `ai_model_prices`. Si el modelo no
     * tiene precio de venta, el costo de venta es 0.
     */
    public static function saleCost(string $provider, string $model, int $promptTokens, int $completionTokens): float
    {
        [$input, $output] = self::saleRates($provider, $model);

        $cost = ($promptTokens / 1_000_000) * $input
            + ($completionTokens / 1_000_000) * $output;

        return round($cost, 10);
    }

    /**
     * Costo de venta de una transcripción de voz, por minuto de audio.
     */
    public static function saleSpeechCost(string $provider, ?float $seconds, ?string $model = null): float
    {
        if ($seconds === null || $seconds <= 0) {
            return 0.0;
        }

        $perMinute = self::saleSpeechRate($provider, $model);

        if ($perMinute <= 0) {
            return 0.0;
        }

        return round(($seconds / 60) * $perMinute, 10);
    }

    /**
     * Tarifa de venta por millón de tokens: [entrada, salida].
     *
     * @return array{0: float, 1: float}
     */
    public static function saleRates(string $provider, string $model): array
    {
        foreach (array_unique([$model, self::sinFecha($model)]) as $candidato) {
            $price = self::storedPrice($provider, $candidato, true);

            if ($price !== null) {
                return [$price['input'], $price['output']];
            }
        }

        return [0.0, 0.0];
    }

    /**
     * Tarifa de venta por minuto de un modelo de voz.
     */
    private static function saleSpeechRate(string $provider, ?string $model): float
    {
        if (! Schema::hasTable('ai_speech_prices')) {
            return 0.0;
        }

        $candidatos = [];

        if ($model !== null && trim($model) !== '') {
            $candidatos[] = $model;
            $sinFecha = self::sinFecha($model);

            if ($sinFecha !== $model) {
                $candidatos[] = $sinFecha;
            }
        }

        foreach (array_unique($candidatos) as $candidato) {
            $guardado = Cache::remember(
                'ai:speech-sale:' . $provider . ':' . $candidato,
                now()->addMinutes(10),
                function () use ($provider, $candidato) {
                    $row = AiSpeechPrice::query()
                        ->where('provider', $provider)
                        ->where('model', $candidato)
                        ->where('active', true)
                        ->first();

                    return $row !== null && $row->sale_price_per_minute !== null
                        ? (float) $row->sale_price_per_minute
                        : null;
                }
            );

            if ($guardado !== null) {
                return $guardado;
            }
        }

        return 0.0;
    }

    /**
     * Tarifas de transcripción configuradas, para mostrarlas en la pantalla
     * de precios: proveedor => [modelo => dólares por minuto].
     *
     * La clave 'default' es la tarifa que se usa cuando el modelo no tiene
     * una propia.
     *
     * @return array<string, array<string, float>>
     */
    public static function speechRates(): array
    {
        $salida = [];

        foreach ((array) config('ai.speech_prices', []) as $provider => $modelos) {
            foreach ((array) $modelos as $modelo => $precio) {
                $salida[$provider][$modelo] = (float) $precio;
            }
        }

        return $salida;
    }

    /**
     * Tarifas por millón de tokens: [entrada, salida].
     *
     * @return array{0: float, 1: float}
     */
    public static function rates(string $provider, string $model): array
    {
        // OpenAI devuelve el modelo con la fecha de la version
        // (gpt-4.1-mini-2025-04-14). La tarifa se carga por el nombre corto,
        // asi que se prueba tambien sin ese sufijo antes de darla por ausente.
        foreach (array_unique([$model, self::sinFecha($model)]) as $candidato) {
            $price = self::storedPrice($provider, $candidato, false);

            if ($price !== null) {
                return [$price['input'], $price['output']];
            }

            $fallback = config('ai.prices.' . $provider . '.' . $candidato);

            if (is_array($fallback)) {
                return [(float) ($fallback['input'] ?? 0), (float) ($fallback['output'] ?? 0)];
            }
        }

        return [0.0, 0.0];
    }

    /**
     * Quita el sufijo de fecha que agrega el proveedor al nombre del modelo.
     */
    private static function sinFecha(string $model): string
    {
        return preg_replace('/-\d{4}-\d{2}-\d{2}$/', '', $model) ?? $model;
    }

    /**
     * @return array{input: float, output: float}|null
     */
    private static function storedPrice(string $provider, string $model, bool $venta = false): ?array
    {
        if (! Schema::hasTable('ai_model_prices')) {
            return null;
        }

        $key = ($venta ? 'ai:sale-price:' : 'ai:price:') . $provider . ':' . $model;

        return Cache::remember($key, now()->addMinutes(10), function () use ($provider, $model, $venta) {
            $row = AiModelPrice::query()
                ->where('provider', $provider)
                ->where('model', $model)
                ->where('active', true)
                ->first();

            if ($row === null) {
                return null;
            }

            if ($venta) {
                // Sin precio de venta configurado no se cobra nada al usuario.
                if ($row->sale_input_price_per_million === null && $row->sale_output_price_per_million === null) {
                    return null;
                }

                return [
                    'input' => (float) ($row->sale_input_price_per_million ?? 0),
                    'output' => (float) ($row->sale_output_price_per_million ?? 0),
                ];
            }

            return [
                'input' => (float) $row->input_price_per_million,
                'output' => (float) $row->output_price_per_million,
            ];
        });
    }

    /**
     * Limpia la caché de tarifas (al editar los precios).
     */
    public static function flush(): void
    {
        foreach (['openai', 'gemini', 'deepseek'] as $provider) {
            foreach (array_keys((array) config('ai.prices.' . $provider, [])) as $model) {
                Cache::forget('ai:price:' . $provider . ':' . $model);
            }
        }

        // También las tarifas guardadas que no están en el respaldo, como las
        // de los agentes especializados: si no se limpian, un precio editado
        // tarda hasta 10 minutos en aplicarse.
        if (Schema::hasTable('ai_model_prices')) {
            foreach (AiModelPrice::query()->get(['provider', 'model']) as $price) {
                Cache::forget('ai:price:' . $price->provider . ':' . $price->model);
            }
        }

        // Tarifas de venta de los modelos de lenguaje.
        if (Schema::hasTable('ai_model_prices')) {
            foreach (AiModelPrice::query()->get(['provider', 'model']) as $price) {
                Cache::forget('ai:sale-price:' . $price->provider . ':' . $price->model);
            }
        }

        // Tarifas de voz editables (costo y venta).
        if (Schema::hasTable('ai_speech_prices')) {
            foreach (AiSpeechPrice::query()->get(['provider', 'model']) as $price) {
                Cache::forget('ai:speech-price:' . $price->provider . ':' . $price->model);
                Cache::forget('ai:speech-sale:' . $price->provider . ':' . $price->model);
            }
        }
    }
}
