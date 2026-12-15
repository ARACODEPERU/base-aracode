<?php

namespace Modules\Health\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Parameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Ai\Support\IaSettings;

/**
 * Pestaña Configuración IA de Salud.
 *
 * Muestra y guarda las API Keys y los modelos que usa el dictado de la
 * atención. Son las mismas filas de la tabla `parameters` (IA-...) que edita
 * Parámetros del sistema y el módulo de IA: un cambio aquí se ve allá y al
 * revés. Una clave ya guardada nunca se vuelve a mostrar; se conserva si el
 * campo se deja vacío.
 */
class HealAiSettingsController extends Controller
{
    private const SECRET_PLACEHOLDER = '********';

    public function index(): Response
    {
        return Inertia::render('Health::Configuracion/Index', [
            'provider' => IaSettings::voiceProvider(),
            'analysis_provider' => IaSettings::analysisProvider(),
            'analysis_options' => [
                ['value' => 'openai', 'label' => 'OpenAI'],
                ['value' => 'gemini', 'label' => 'Gemini'],
                ['value' => 'deepseek', 'label' => 'DeepSeek'],
            ],
            'openai' => [
                'has_key' => IaSettings::openAiApiKey() !== null,
                'model' => IaSettings::openAiModel(),
                'transcription_model' => (string) config('health.voice.transcription_model', 'gpt-4o-mini-transcribe'),
                'max_seconds' => (int) config('health.voice.max_seconds.openai', 180),
            ],
            'deepseek' => [
                'has_key' => IaSettings::deepSeekApiKey() !== null,
                'model' => IaSettings::deepSeekModel(),
                'base_url' => IaSettings::deepSeekBaseUrl(),
                'max_seconds' => (int) config('health.voice.max_seconds.deepseek', 115),
            ],
            'gemini' => [
                'has_key' => IaSettings::geminiApiKey() !== null,
                'model' => IaSettings::geminiModel(),
                'max_seconds' => (int) config('health.voice.max_seconds.gemini', 180),
            ],
            'warning_seconds' => (int) config('health.voice.warning_seconds', 10),
        ]);
    }

    /**
     * Guarda el proveedor del dictado y los datos de cada proveedor.
     */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'provider' => ['required', 'in:openai,deepseek,gemini'],
            'analysis_provider' => ['required', 'in:openai,gemini,deepseek'],
            'openai_api_key' => ['nullable', 'string', 'max:500'],
            'openai_model' => ['nullable', 'string', 'max:100'],
            'deepseek_api_key' => ['nullable', 'string', 'max:500'],
            'deepseek_model' => ['nullable', 'string', 'max:100'],
            'deepseek_base_url' => ['nullable', 'url', 'max:255'],
            'gemini_api_key' => ['nullable', 'string', 'max:500'],
            'gemini_model' => ['nullable', 'string', 'max:100'],
        ]);

        $this->save(IaSettings::VOICE_PROVIDER, match ($data['provider']) {
            'deepseek' => '2',
            'gemini' => '3',
            default => '1',
        });
        $this->save(IaSettings::ANALYSIS_PROVIDER, match ($data['analysis_provider']) {
            'openai' => '1',
            'deepseek' => '3',
            default => '2',
        });
        $this->save(IaSettings::OPENAI_API_KEY, $data['openai_api_key'] ?? '', true);
        $this->save(IaSettings::OPENAI_MODEL, trim((string) ($data['openai_model'] ?? '')));
        $this->save(IaSettings::DEEPSEEK_API_KEY, $data['deepseek_api_key'] ?? '', true);
        $this->save(IaSettings::DEEPSEEK_MODEL, trim((string) ($data['deepseek_model'] ?? '')));
        $this->save(IaSettings::DEEPSEEK_BASE_URL, rtrim(trim((string) ($data['deepseek_base_url'] ?? '')), '/'));
        $this->save(IaSettings::GEMINI_API_KEY, $data['gemini_api_key'] ?? '', true);
        $this->save(IaSettings::GEMINI_MODEL, trim((string) ($data['gemini_model'] ?? '')));

        $label = match ($data['provider']) {
            'deepseek' => 'DeepSeek',
            'gemini' => 'Gemini',
            default => 'OpenAI',
        };
        $analysisLabel = match ($data['analysis_provider']) {
            'openai' => 'OpenAI',
            'deepseek' => 'DeepSeek',
            default => 'Gemini',
        };

        return response()->json([
            'success' => true,
            'message' => "La configuración se guardó. El dictado usará {$label} y el análisis de estudios usará {$analysisLabel}.",
        ]);
    }

    /**
     * Guarda un parámetro IA. Un secreto vacío o con la máscara conserva lo
     * que ya estaba guardado.
     */
    private function save(string $code, string $value, bool $isSecret = false): void
    {
        $value = trim($value);
        $parameter = Parameter::firstOrNew(['parameter_code' => $code]);

        if ($isSecret && ($value === '' || $value === self::SECRET_PLACEHOLDER)) {
            return;
        }

        if (! $parameter->exists) {
            $parameter->description = $this->description($code);
            $parameter->control_type = $isSecret ? 'pwd' : 'tx';
        }

        $parameter->value_default = $value;
        $parameter->save();

        IaSettings::flush($code);
    }

    private function description(string $code): string
    {
        return match ($code) {
            IaSettings::OPENAI_API_KEY => 'API Key de OpenAI para las consultas de IA del sistema',
            IaSettings::OPENAI_MODEL => 'Modelo de OpenAI que responde las consultas de IA',
            IaSettings::DEEPSEEK_API_KEY => 'API Key de DeepSeek para el dictado por voz',
            IaSettings::DEEPSEEK_MODEL => 'Modelo de texto de DeepSeek que ordena el dictado',
            IaSettings::DEEPSEEK_BASE_URL => 'URL base de la API de DeepSeek',
            IaSettings::GEMINI_API_KEY => 'API Key de Gemini para el dictado y el análisis de archivos',
            IaSettings::GEMINI_MODEL => 'Modelo de Gemini que transcribe y ordena el dictado',
            IaSettings::VOICE_PROVIDER => 'Proveedor del dictado por voz (1 OpenAI, 2 DeepSeek, 3 Gemini)',
            IaSettings::ANALYSIS_PROVIDER => 'Proveedor para el análisis de imágenes y documentos (1 OpenAI, 2 Gemini, 3 DeepSeek)',
            default => 'Parámetro de inteligencia artificial',
        };
    }
}
