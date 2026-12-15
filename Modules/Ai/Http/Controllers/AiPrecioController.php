<?php

namespace Modules\Ai\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Ai\Entities\AiModelPrice;
use Modules\Ai\Entities\AiSpeechPrice;
use Modules\Ai\Support\AccesoIa;
use Modules\Ai\Support\AiPricing;

/**
 * Precios editables por proveedor y modelo.
 *
 * - El costo real (lo que cobra el proveedor) solo lo ve y edita el rol `admin`.
 * - El precio de venta al usuario final lo ve y edita quien tenga el permiso
 *   `ia_precio_venta` (Administrador u otro rol elegido en Seguridad).
 */
class AiPrecioController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $canSeeCost = AccesoIa::puedeVerCostoReal($user);
        $canSeeSale = AccesoIa::puedeVerPrecioVenta($user);

        $prices = AiModelPrice::query()
            ->orderBy('provider')
            ->orderBy('model')
            ->get()
            ->map(function (AiModelPrice $price) use ($canSeeCost, $canSeeSale) {
                $fila = [
                    'id' => $price->id,
                    'provider' => $price->provider,
                    'model' => $price->model,
                    'active' => (bool) $price->active,
                ];

                // El costo real nunca sale del servidor si no es el rol admin.
                if ($canSeeCost) {
                    $fila['input'] = (float) $price->input_price_per_million;
                    $fila['output'] = (float) $price->output_price_per_million;
                }

                if ($canSeeSale) {
                    $fila['sale_input'] = $price->sale_input_price_per_million !== null
                        ? (float) $price->sale_input_price_per_million
                        : null;
                    $fila['sale_output'] = $price->sale_output_price_per_million !== null
                        ? (float) $price->sale_output_price_per_million
                        : null;
                }

                return $fila;
            })
            ->all();

        return Inertia::render('Ai::Precios/Index', [
            'prices' => $prices,
            'providers' => [
                ['value' => 'openai', 'label' => 'OpenAI'],
                ['value' => 'gemini', 'label' => 'Gemini AI'],
                ['value' => 'deepseek', 'label' => 'DeepSeek'],
            ],
            'speechPrices' => $this->tarifasVoz($canSeeCost, $canSeeSale),
            'canSeeCost' => $canSeeCost,
            'canSeeSale' => $canSeeSale,
        ]);
    }

    /**
     * Tarifas editables de transcripción de audio (dólares por minuto).
     *
     * @return array<int, array<string, mixed>>
     */
    private function tarifasVoz(bool $canSeeCost, bool $canSeeSale): array
    {
        return AiSpeechPrice::query()
            ->orderBy('provider')
            ->orderBy('model')
            ->get()
            ->map(function (AiSpeechPrice $price) use ($canSeeCost, $canSeeSale) {
                $fila = [
                    'id' => $price->id,
                    'provider' => $price->provider,
                    'model' => $price->model,
                    'active' => (bool) $price->active,
                ];

                if ($canSeeCost) {
                    $fila['per_minute'] = (float) $price->price_per_minute;
                }

                if ($canSeeSale) {
                    $fila['sale_per_minute'] = $price->sale_price_per_minute !== null
                        ? (float) $price->sale_price_per_minute
                        : null;
                }

                return $fila;
            })
            ->all();
    }

    public function store(Request $request)
    {
        $canSeeCost = AccesoIa::puedeVerCostoReal($request->user());
        $canSeeSale = AccesoIa::puedeVerPrecioVenta($request->user());
        $data = $this->validar($request, $canSeeCost, $canSeeSale);

        $price = AiModelPrice::query()->firstOrNew([
            'provider' => $data['provider'],
            'model' => $data['model'],
        ]);

        if ($canSeeCost) {
            $price->input_price_per_million = $data['input'];
            $price->output_price_per_million = $data['output'];
        } elseif (! $price->exists) {
            // Sin permiso de costo real, un modelo nuevo nace con costo 0: el
            // admin lo completa después.
            $price->input_price_per_million = 0;
            $price->output_price_per_million = 0;
        }

        if ($canSeeSale) {
            $price->sale_input_price_per_million = $data['sale_input'] ?? null;
            $price->sale_output_price_per_million = $data['sale_output'] ?? null;
        }

        $price->currency = 'USD';
        $price->active = (bool) ($data['active'] ?? true);
        $price->save();

        AiPricing::flush();

        return response()->json([
            'success' => true,
            'message' => 'El precio del modelo se guardó correctamente.',
            'price' => ['id' => $price->id],
        ]);
    }

    public function update(Request $request, AiModelPrice $price)
    {
        $canSeeCost = AccesoIa::puedeVerCostoReal($request->user());
        $canSeeSale = AccesoIa::puedeVerPrecioVenta($request->user());
        $data = $this->validar($request, $canSeeCost, $canSeeSale);

        $price->provider = $data['provider'];
        $price->model = $data['model'];
        $price->active = (bool) ($data['active'] ?? true);

        if ($canSeeCost) {
            $price->input_price_per_million = $data['input'];
            $price->output_price_per_million = $data['output'];
        }

        if ($canSeeSale) {
            if ($request->exists('sale_input')) {
                $price->sale_input_price_per_million = $data['sale_input'] ?? null;
            }

            if ($request->exists('sale_output')) {
                $price->sale_output_price_per_million = $data['sale_output'] ?? null;
            }
        }

        $price->save();
        AiPricing::flush();

        return response()->json([
            'success' => true,
            'message' => 'El precio del modelo se actualizó correctamente.',
        ]);
    }

    public function destroy(AiModelPrice $price)
    {
        $price->delete();
        AiPricing::flush();

        return response()->json([
            'success' => true,
            'message' => 'El precio del modelo se eliminó. Se usará la tarifa de respaldo.',
        ]);
    }

    /**
     * Guarda una tarifa de voz nueva (o actualiza la del mismo proveedor y
     * modelo).
     */
    public function storeSpeech(Request $request)
    {
        $canSeeCost = AccesoIa::puedeVerCostoReal($request->user());
        $canSeeSale = AccesoIa::puedeVerPrecioVenta($request->user());
        $data = $this->validarVoz($request, $canSeeCost, $canSeeSale);

        $price = AiSpeechPrice::query()->firstOrNew([
            'provider' => $data['provider'],
            'model' => $data['model'],
        ]);

        if ($canSeeCost) {
            $price->price_per_minute = $data['per_minute'];
        } elseif (! $price->exists) {
            $price->price_per_minute = 0;
        }

        if ($canSeeSale) {
            $price->sale_price_per_minute = $data['sale_per_minute'] ?? null;
        }

        $price->currency = 'USD';
        $price->active = (bool) ($data['active'] ?? true);
        $price->save();

        AiPricing::flush();

        return response()->json([
            'success' => true,
            'message' => 'El precio de voz se guardó correctamente.',
        ]);
    }

    /**
     * Actualiza una tarifa de voz.
     */
    public function updateSpeech(Request $request, AiSpeechPrice $price)
    {
        $canSeeCost = AccesoIa::puedeVerCostoReal($request->user());
        $canSeeSale = AccesoIa::puedeVerPrecioVenta($request->user());
        $data = $this->validarVoz($request, $canSeeCost, $canSeeSale);

        $price->provider = $data['provider'];
        $price->model = $data['model'];
        $price->active = (bool) ($data['active'] ?? true);

        if ($canSeeCost) {
            $price->price_per_minute = $data['per_minute'];
        }

        if ($canSeeSale && $request->exists('sale_per_minute')) {
            $price->sale_price_per_minute = $data['sale_per_minute'] ?? null;
        }

        $price->save();
        AiPricing::flush();

        return response()->json([
            'success' => true,
            'message' => 'El precio de voz se actualizó correctamente.',
        ]);
    }

    /**
     * Elimina una tarifa de voz: se usará la tarifa de respaldo.
     */
    public function destroySpeech(AiSpeechPrice $price)
    {
        $price->delete();
        AiPricing::flush();

        return response()->json([
            'success' => true,
            'message' => 'El precio de voz se eliminó. Se usará la tarifa de respaldo.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request, bool $canSeeCost, bool $canSeeSale): array
    {
        $rules = [
            'provider' => 'required|in:openai,gemini,deepseek',
            'model' => 'required|string|max:100',
            'active' => 'nullable|boolean',
        ];

        if ($canSeeCost) {
            $rules['input'] = 'required|numeric|min:0';
            $rules['output'] = 'required|numeric|min:0';
        }

        if ($canSeeSale) {
            $rules['sale_input'] = 'nullable|numeric|min:0';
            $rules['sale_output'] = 'nullable|numeric|min:0';
        }

        return $request->validate($rules);
    }

    /**
     * @return array<string, mixed>
     */
    private function validarVoz(Request $request, bool $canSeeCost, bool $canSeeSale): array
    {
        $rules = [
            'provider' => 'required|in:openai,gemini,deepseek',
            'model' => 'required|string|max:100',
            'active' => 'nullable|boolean',
        ];

        if ($canSeeCost) {
            $rules['per_minute'] = 'required|numeric|min:0';
        }

        if ($canSeeSale) {
            $rules['sale_per_minute'] = 'nullable|numeric|min:0';
        }

        return $request->validate($rules);
    }
}
