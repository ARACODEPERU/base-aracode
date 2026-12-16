<?php

namespace Modules\Health\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Ai\Services\AiUsageRecorder;
use Modules\Ai\Support\AiPricing;
use Modules\Ai\Support\IaSettings;
use Modules\Health\Entities\HealCie10;
use RuntimeException;
use Throwable;

/**
 * Dictado de voz para la atención.
 *
 * Dos pasos, con el proveedor que elija el administrador (parámetro IA-00024):
 * 1. El audio se transcribe (Speech to text).
 * 2. El texto se convierte en los campos de la atención (relato, hallazgos,
 *    diagnóstico, tratamiento, signos vitales y odontograma).
 *
 * OpenAI usa la API Key IA-00001 y el modelo IA-00005. DeepSeek usa la API Key
 * IA-00021 y el modelo IA-00022. Gemini usa la API Key IA-00012 y el modelo
 * IA-00006.
 *
 * No guarda nada en la base: solo devuelve los datos para que el formulario
 * los muestre y el doctor los revise antes de guardar.
 */
class AttentionVoiceService
{
    private const OPENAI_BASE_URL = 'https://api.openai.com/v1';

    /**
     * Superficies que entiende el odontograma del formulario.
     */
    private const SURFACES = ['vestibular', 'mesial', 'distal', 'palatino', 'lingual', 'oclusal', 'incisal'];

    /**
     * Estados que pinta el odontograma en la pieza completa o en la raíz.
     */
    private const STATUSES = [
        'extraido',
        'extraccion',
        'corona',
        'ausente',
        'fractura_coronal',
        'fractura_radicular',
        'fractura_vertical',
        'endodontic',
        'endodontic_required',
    ];

    /**
     * Proveedor activo del dictado: 'openai', 'deepseek' o 'gemini'.
     */
    public function provider(): string
    {
        return IaSettings::voiceProvider();
    }

    /**
     * Nombre del proveedor para los mensajes de la pantalla.
     */
    public function providerLabel(): string
    {
        return match ($this->provider()) {
            'deepseek' => 'DeepSeek',
            'gemini' => 'Gemini',
            default => 'OpenAI',
        };
    }

    /**
     * Segundos que el formulario puede grabar antes de cortar y enviar solo.
     */
    public function maxSeconds(): int
    {
        $configured = (int) config('health.voice.max_seconds.' . $this->provider(), 115);

        return max(30, min(180, $configured));
    }

    /**
     * Segundos antes del tope en los que se avisa por voz.
     */
    public function warningSeconds(): int
    {
        return max(5, min(30, (int) config('health.voice.warning_seconds', 10)));
    }

    /**
     * Transcribe el audio y devuelve los campos detectados.
     *
     * @param  array<string, mixed>  $context  Datos de apoyo (tipo de atención, paciente).
     * @return array{transcript: string, fields: array<string, mixed>}
     */
    public function fill(UploadedFile $audio, array $context = [], int|string|null $userId = null): array
    {
        // El formulario informa cuántos segundos grabó: sirve para calcular el
        // costo del audio en los proveedores que no lo devuelven.
        $segundos = isset($context['audio_seconds']) ? (float) $context['audio_seconds'] : null;
        $transcript = $this->transcribe($audio, $userId, $segundos);

        if (trim($transcript) === '') {
            throw new RuntimeException('No se entendió el audio. Intenta dictar de nuevo, más cerca del micrófono.');
        }

        $fields = $this->extract($transcript, $context, $userId);

        return [
            'transcript' => $transcript,
            'fields' => $this->normalizeFields($fields),
        ];
    }

    /**
     * Paso 1: audio a texto con el proveedor activo.
     */
    public function transcribe(UploadedFile $audio, int|string|null $userId = null, ?float $seconds = null): string
    {
        return match ($this->provider()) {
            'deepseek' => $this->transcribeDeepSeek($audio, $userId),
            'gemini' => $this->transcribeGemini($audio, $userId, $seconds),
            default => $this->transcribeOpenAi($audio, $userId, $seconds),
        };
    }

    /**
     * Paso 2: texto a campos con el proveedor activo.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function extract(string $transcript, array $context = [], int|string|null $userId = null): array
    {
        return match ($this->provider()) {
            'deepseek' => $this->extractDeepSeek($transcript, $context, $userId),
            'gemini' => $this->extractGemini($transcript, $context, $userId),
            default => $this->extractOpenAi($transcript, $context, $userId),
        };
    }

    /* ---------------------------------------------------------------------
     | OpenAI
     | ------------------------------------------------------------------- */

    private function transcribeOpenAi(UploadedFile $audio, int|string|null $userId = null, ?float $seconds = null): string
    {
        $response = Http::withToken($this->openAiKey())
            ->timeout((int) config('health.voice.timeout', 120))
            ->attach(
                'file',
                file_get_contents($audio->getRealPath()),
                $this->audioName($audio, 'webm'),
                ['Content-Type' => $audio->getMimeType() ?: 'audio/webm']
            )
            ->post(self::OPENAI_BASE_URL . '/audio/transcriptions', array_filter([
                'model' => (string) config('health.voice.transcription_model', 'gpt-4o-mini-transcribe'),
                'language' => 'es',
                'response_format' => 'json',
                'prompt' => (string) config('health.voice.transcription_prompt',             'Consulta médica y odontológica en español. Piezas dentales, endodoncia, conductos (mesiovestibular, distovestibular, palatino, mesiolingual, distolingual), longitudes en milímetros, lima inicial, lima de trabajo, lima maestra, LDR, LT, periodontitis apical aguda, diagnóstico, tratamiento e indicaciones.'),
            ]));

        if (! $response->successful()) {
            $detail = $response->json('error.message') ?: 'sin detalle';

            throw new RuntimeException('OpenAI no pudo transcribir el audio (' . $response->status() . '): ' . $detail);
        }

        $data = (array) $response->json();
        [$promptTokens, $completionTokens, $usageSeconds] = $this->audioUsage($data);
        $model = (string) ($data['model'] ?? config('health.voice.transcription_model', 'gpt-4o-mini-transcribe'));

        $this->recordUsage(
            $userId,
            'openai',
            $model,
            $promptTokens,
            $completionTokens,
            'heal:atencion:voz',
            AiPricing::speechCost('openai', $seconds ?? $usageSeconds, $model),
            AiPricing::saleSpeechCost('openai', $seconds ?? $usageSeconds, $model)
        );

        return trim((string) ($data['text'] ?? ''));
    }

    /**
     * Si el modelo configurado no acepta el esquema estricto, se reintenta
     * pidiendo solo JSON en las instrucciones.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function extractOpenAi(string $transcript, array $context, int|string|null $userId = null): array
    {
        try {
            return $this->requestOpenAiExtraction($transcript, $context, true, $userId);
        } catch (RuntimeException $exception) {
            if (! str_contains(mb_strtolower($exception->getMessage()), 'format')) {
                throw $exception;
            }

            return $this->requestOpenAiExtraction($transcript, $context, false, $userId);
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function requestOpenAiExtraction(string $transcript, array $context, bool $strictSchema, int|string|null $userId = null): array
    {
        $payload = [
            'model' => IaSettings::openAiModel(),
            'instructions' => $this->instructions($context, $strictSchema),
            'input' => [
                [
                    'role' => 'user',
                    'content' => [
                        ['type' => 'input_text', 'text' => "Dictado del doctor:\n\n" . $transcript],
                    ],
                ],
            ],
            'max_output_tokens' => max(1200, IaSettings::maxOutputTokens()),
            'temperature' => 0.1,
        ];

        if ($strictSchema) {
            $payload['text'] = [
                'format' => [
                    'type' => 'json_schema',
                    'name' => 'health_attention_extraction',
                    'strict' => true,
                    'schema' => $this->schema(),
                ],
            ];
        }

        $response = Http::withToken($this->openAiKey())
            ->timeout((int) config('health.voice.timeout', 120))
            ->acceptJson()
            ->post(self::OPENAI_BASE_URL . '/responses', $payload);

        if (! $response->successful()) {
            $detail = $response->json('error.message') ?: 'sin detalle';

            throw new RuntimeException('OpenAI no pudo ordenar el dictado (' . $response->status() . '): ' . $detail);
        }

        $data = (array) $response->json();
        $usage = (array) ($data['usage'] ?? []);

        $this->recordUsage(
            $userId,
            'openai',
            (string) ($data['model'] ?? IaSettings::openAiModel()),
            (int) ($usage['input_tokens'] ?? 0),
            (int) ($usage['output_tokens'] ?? 0),
            'heal:atencion:dictado'
        );

        $text = $this->responseText($data);
        $decoded = json_decode($this->stripCodeFence($text), true);

        if (! is_array($decoded)) {
            throw new RuntimeException('La IA no devolvió los datos en el formato esperado. Intenta dictar de nuevo.');
        }

        return $decoded;
    }

    /* ---------------------------------------------------------------------
     | Gemini
     | ------------------------------------------------------------------- */

    /**
     * Gemini transcribe el audio con generateContent. El audio viaja inline
     * como base64 y el modelo devuelve solo el texto.
     */
    private function transcribeGemini(UploadedFile $audio, int|string|null $userId = null, ?float $seconds = null): string
    {
        $binary = file_get_contents($audio->getRealPath());

        if ($binary === false || $binary === '') {
            throw new RuntimeException('No se pudo leer el audio grabado. Intenta dictar de nuevo.');
        }

        $model = IaSettings::geminiModel();
        $prompt = 'Transcribe literalmente el audio en español. Devuelve solo el texto dictado, sin comentarios ni formato. '
            . (string) config('health.voice.transcription_prompt', '');

        $response = Http::withQueryParameters(['key' => $this->geminiKey()])
            ->timeout((int) config('health.voice.timeout', 120))
            ->acceptJson()
            ->post($this->geminiBaseUrl() . '/models/' . rawurlencode($model) . ':generateContent', [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            [
                                'inline_data' => [
                                    'mime_type' => $this->audioMime($audio),
                                    'data' => base64_encode($binary),
                                ],
                            ],
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.0,
                    'maxOutputTokens' => max(1200, IaSettings::maxOutputTokens()),
                ],
            ]);

        if (! $response->successful()) {
            $detail = $response->json('error.message') ?: 'sin detalle';

            throw new RuntimeException('Gemini no pudo transcribir el audio (' . $response->status() . '): ' . $detail);
        }

        $data = (array) $response->json();
        $text = $this->geminiText($data);

        if ($text === '') {
            throw new RuntimeException('Gemini no devolvió texto del audio. Intenta dictar de nuevo.');
        }

        $usage = (array) ($data['usageMetadata'] ?? []);
        $promptTokens = max(0, (int) ($usage['promptTokenCount'] ?? 0));
        $completionTokens = max(0, (int) ($usage['candidatesTokenCount'] ?? 0));
        // Gemini cobra el audio por tokens: 32 tokens por segundo. Si el
        // formulario no informó la duración, se estima con esos tokens.
        $duracion = $seconds ?? ($promptTokens > 0 ? $promptTokens / 32 : null);

        $this->recordUsage(
            $userId,
            'gemini',
            $model,
            $promptTokens,
            $completionTokens,
            'heal:atencion:voz',
            AiPricing::speechCost('gemini', $duracion, $model),
            AiPricing::saleSpeechCost('gemini', $duracion, $model)
        );

        return $text;
    }

    /**
     * Gemini ordena el dictado en JSON con responseMimeType.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function extractGemini(string $transcript, array $context, int|string|null $userId = null): array
    {
        $instructions = $this->instructions($context, false) . "\n\n" . $this->jsonExample();
        $maxTokens = max(4000, IaSettings::maxOutputTokens());
        $finishReason = null;

        foreach ([$maxTokens, 8000] as $tokens) {
            $response = Http::withQueryParameters(['key' => $this->geminiKey()])
                ->timeout((int) config('health.voice.timeout', 120))
                ->acceptJson()
                ->post($this->geminiBaseUrl() . '/models/' . rawurlencode(IaSettings::geminiModel()) . ':generateContent', [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $instructions . "\n\nDictado del doctor:\n\n" . $transcript],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'maxOutputTokens' => $tokens,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if (! $response->successful()) {
                $detail = $response->json('error.message') ?: 'sin detalle';

                throw new RuntimeException('Gemini no pudo ordenar el dictado (' . $response->status() . '): ' . $detail);
            }

            $data = (array) $response->json();
            $usage = (array) ($data['usageMetadata'] ?? []);

            $this->recordUsage(
                $userId,
                'gemini',
                IaSettings::geminiModel(),
                max(0, (int) ($usage['promptTokenCount'] ?? 0)),
                max(0, (int) ($usage['candidatesTokenCount'] ?? 0)),
                'heal:atencion:dictado'
            );

            $finishReason = (string) ($data['candidates'][0]['finishReason'] ?? '');
            $decoded = $this->decodeJson($this->geminiText($data));

            if (is_array($decoded)) {
                return $decoded;
            }

            if ($finishReason !== 'MAX_TOKENS') {
                break;
            }
        }

        throw new RuntimeException($finishReason === 'MAX_TOKENS'
            ? 'Gemini cortó la respuesta antes de terminar. Dicta menos datos en una sola vez o intenta de nuevo.'
            : 'La IA no devolvió los datos en el formato esperado. Intenta dictar de nuevo.');
    }

    /* ---------------------------------------------------------------------
     | DeepSeek
     | ------------------------------------------------------------------- */

    /**
     * DeepSeek transcribe en /v1/tools/asr. Acepta Ogg Opus o WAV PCM 16 bits.
     */
    private function transcribeDeepSeek(UploadedFile $audio, int|string|null $userId = null): string
    {
        $response = Http::withToken($this->deepSeekKey())
            ->timeout((int) config('ai.deepseek.timeout', 120))
            ->attach(
                'file',
                file_get_contents($audio->getRealPath()),
                $this->audioName($audio, 'ogg'),
                ['Content-Type' => $audio->getMimeType() ?: 'audio/ogg']
            )
            ->post($this->deepSeekBaseUrl() . (string) config('ai.deepseek.asr_path', '/v1/tools/asr'));

        if (! $response->successful()) {
            $detail = $response->json('error.message') ?: $response->json('message') ?: 'sin detalle';

            throw new RuntimeException('DeepSeek no pudo transcribir el audio (' . $response->status() . '): ' . $detail);
        }

        $data = (array) $response->json();
        $durationMs = isset($data['duration_ms']) ? (float) $data['duration_ms'] : null;

        // DeepSeek cobra la transcripción por segundo de audio y no devuelve
        // tokens: el costo sale de la duración que informa la respuesta.
        $this->recordUsage(
            $userId,
            'deepseek',
            'deepseek-asr',
            0,
            0,
            'heal:atencion:voz',
            AiPricing::speechCost('deepseek', $durationMs !== null ? $durationMs / 1000 : null, 'deepseek-asr'),
            AiPricing::saleSpeechCost('deepseek', $durationMs !== null ? $durationMs / 1000 : null, 'deepseek-asr')
        );

        return trim((string) ($data['text'] ?? ''));
    }

    /**
     * DeepSeek ordena el dictado con JSON mode.
     *
     * El razonamiento viene activado por defecto y sus tokens consumen el
     * límite de salida: con un dictado largo el JSON se corta y no se puede
     * leer. Por eso aquí se apaga el razonamiento y se deja margen de tokens.
     * Si aun así el texto no es un JSON válido, se reintenta con más margen.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function extractDeepSeek(string $transcript, array $context, int|string|null $userId = null): array
    {
        $instructions = $this->instructions($context, false) . "\n\n" . $this->jsonExample();
        $finishReason = null;

        foreach ([4000, 8000] as $maxTokens) {
            $payload = [
                'model' => IaSettings::deepSeekModel(),
                'messages' => [
                    ['role' => 'system', 'content' => $instructions],
                    ['role' => 'user', 'content' => "Dictado del doctor:\n\n" . $transcript],
                ],
                'response_format' => ['type' => 'json_object'],
                // Sin razonamiento: responde más rápido y no gasta el JSON.
                'thinking' => ['type' => 'disabled'],
                'temperature' => 0.1,
                'max_tokens' => $maxTokens,
                'stream' => false,
            ];

            $response = Http::withToken($this->deepSeekKey())
                ->timeout((int) config('ai.deepseek.timeout', 120))
                ->acceptJson()
                ->post($this->deepSeekBaseUrl() . (string) config('ai.deepseek.chat_path', '/v1/chat/completions'), $payload);

            if (! $response->successful()) {
                $detail = $response->json('error.message') ?: $response->json('message') ?: 'sin detalle';

                throw new RuntimeException('DeepSeek no pudo ordenar el dictado (' . $response->status() . '): ' . $detail);
            }

            $data = (array) $response->json();
            $usage = (array) ($data['usage'] ?? []);

            $this->recordUsage(
                $userId,
                'deepseek',
                (string) ($data['model'] ?? IaSettings::deepSeekModel()),
                (int) ($usage['prompt_tokens'] ?? 0),
                (int) ($usage['completion_tokens'] ?? 0),
                'heal:atencion:dictado'
            );

            $finishReason = (string) ($data['choices'][0]['finish_reason'] ?? '');
            $text = (string) ($data['choices'][0]['message']['content'] ?? '');
            $decoded = $this->decodeJson($text);

            if (is_array($decoded)) {
                return $decoded;
            }

            // Si se cortó por falta de tokens, el siguiente intento tiene más.
            if ($finishReason !== 'length') {
                break;
            }
        }

        throw new RuntimeException($finishReason === 'length'
            ? 'DeepSeek cortó la respuesta antes de terminar. Dicta menos datos en una sola vez o intenta de nuevo.'
            : 'La IA no devolvió los datos en el formato esperado. Intenta dictar de nuevo.');
    }

    /**
     * Lee el JSON aunque venga con texto suelto, bloques de código o cortado
     * al final.
     *
     * @return array<string, mixed>|null
     */
    private function decodeJson(string $text): ?array
    {
        $clean = $this->stripCodeFence($text);
        $decoded = json_decode($clean, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($clean, '{');
        $end = strrpos($clean, '}');

        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        $decoded = json_decode(substr($clean, $start, $end - $start + 1), true);

        return is_array($decoded) ? $decoded : null;
    }

    private function jsonExample(): string
    {
        return <<<'TEXT'
Devuelve solo un objeto json con esta forma exacta (los textos en su idioma, los números sin unidades):
{
  "patient_story": "texto o null",
  "doctor_observation": "texto o null",
  "clinical_findings": "texto o null",
  "diagnosis": "texto o null",
  "diagnoses": ["descripción de un diagnóstico"],
  "treatment_plan": "texto o null",
  "treatments": [
    {
      "active_ingredient": "texto o null",
      "dosage": "texto o null",
      "frequency": "Cada 8 horas",
      "brand": "texto o null",
      "administration_indications": "texto o null"
    }
  ],
  "endodontic_treatments": [
    {
      "tooth": 16,
      "diagnosis": "Periodontitis apical aguda",
      "session_number": 1,
      "is_final_session": false,
      "ldr": "19",
      "lt": "18",
      "description": "texto o null",
      "indications": "texto o null",
      "canals": [
        {
          "name": "MV",
          "length": "18",
          "supported_on": "ápice",
          "initial_file": "15",
          "working_file": "20",
          "master_file": "25"
        }
      ]
    }
  ],
  "observations": "texto o null",
  "non_pharmacological_indications": "texto o null",
  "cie10_search": "texto o null",
  "blood_pressure_systolic": null,
  "blood_pressure_diastolic": null,
  "heart_rate": null,
  "respiratory_rate": null,
  "height": null,
  "weight": null,
  "odontogram_notes": "texto o null",
  "bridges": [{ "from": 22, "to": 25 }],
  "teeth": [
    {
      "tooth": 16,
      "status": null,
      "surfaces": [{ "surface": "oclusal", "condition": "caries" }],
      "notes": "texto o null"
    }
  ]
}
TEXT;
    }

    /* ---------------------------------------------------------------------
     | Común
     | ------------------------------------------------------------------- */

    /**
     * Esquema de salida: todos los campos son obligatorios y nullables.
     *
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => [
                'patient_story',
                'doctor_observation',
                'clinical_findings',
                'diagnosis',
                'diagnoses',
                'treatment_plan',
                'treatments',
                'endodontic_treatments',
                'observations',
                'non_pharmacological_indications',
                'cie10_search',
                'blood_pressure_systolic',
                'blood_pressure_diastolic',
                'heart_rate',
                'respiratory_rate',
                'height',
                'weight',
                'odontogram_notes',
                'bridges',
                'teeth',
            ],
            'properties' => [
                'patient_story' => ['type' => ['string', 'null']],
                'doctor_observation' => ['type' => ['string', 'null']],
                'clinical_findings' => ['type' => ['string', 'null']],
                'diagnosis' => ['type' => ['string', 'null']],
                'diagnoses' => [
                    'type' => 'array',
                    'items' => ['type' => ['string', 'null']],
                ],
                'treatment_plan' => ['type' => ['string', 'null']],
                'treatments' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['active_ingredient', 'dosage', 'frequency', 'brand', 'administration_indications'],
                        'properties' => [
                            'active_ingredient' => ['type' => ['string', 'null']],
                            'dosage' => ['type' => ['string', 'null']],
                            'frequency' => ['type' => ['string', 'null']],
                            'brand' => ['type' => ['string', 'null']],
                            'administration_indications' => ['type' => ['string', 'null']],
                        ],
                    ],
                ],
                'endodontic_treatments' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['tooth', 'diagnosis', 'session_number', 'is_final_session', 'ldr', 'lt', 'description', 'indications', 'canals'],
                        'properties' => [
                            'tooth' => ['type' => 'integer'],
                            'diagnosis' => ['type' => ['string', 'null']],
                            'session_number' => ['type' => ['integer', 'null']],
                            'is_final_session' => ['type' => 'boolean'],
                            'ldr' => ['type' => ['string', 'null']],
                            'lt' => ['type' => ['string', 'null']],
                            'description' => ['type' => ['string', 'null']],
                            'indications' => ['type' => ['string', 'null']],
                            'canals' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'additionalProperties' => false,
                                    'required' => ['name', 'length', 'supported_on', 'initial_file', 'working_file', 'master_file'],
                                    'properties' => [
                                        'name' => ['type' => ['string', 'null']],
                                        'length' => ['type' => ['string', 'null']],
                                        'supported_on' => ['type' => ['string', 'null']],
                                        'initial_file' => ['type' => ['string', 'null']],
                                        'working_file' => ['type' => ['string', 'null']],
                                        'master_file' => ['type' => ['string', 'null']],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                'observations' => ['type' => ['string', 'null']],
                'non_pharmacological_indications' => ['type' => ['string', 'null']],
                'cie10_search' => ['type' => ['string', 'null']],
                'blood_pressure_systolic' => ['type' => ['integer', 'null']],
                'blood_pressure_diastolic' => ['type' => ['integer', 'null']],
                'heart_rate' => ['type' => ['integer', 'null']],
                'respiratory_rate' => ['type' => ['integer', 'null']],
                'height' => ['type' => ['number', 'null']],
                'weight' => ['type' => ['number', 'null']],
                'odontogram_notes' => ['type' => ['string', 'null']],
                'bridges' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['from', 'to'],
                        'properties' => [
                            'from' => ['type' => 'integer'],
                            'to' => ['type' => 'integer'],
                        ],
                    ],
                ],
                'teeth' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['tooth', 'status', 'surfaces', 'notes'],
                        'properties' => [
                            'tooth' => ['type' => 'integer'],
                            'status' => ['type' => ['string', 'null'], 'enum' => [...self::STATUSES, null]],
                            'surfaces' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'additionalProperties' => false,
                                    'required' => ['surface', 'condition'],
                                    'properties' => [
                                        'surface' => ['type' => 'string', 'enum' => self::SURFACES],
                                        'condition' => ['type' => 'string', 'enum' => ['caries', 'obturado', 'filtracion']],
                                    ],
                                ],
                            ],
                            'notes' => ['type' => ['string', 'null']],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Instrucciones para el modelo: qué campo recibe qué parte del dictado.
     *
     * @param  array<string, mixed>  $context
     */
    private function instructions(array $context, bool $strictSchema): string
    {
        $serviceType = (string) ($context['service_type'] ?? 'general');
        $patient = trim((string) ($context['patient_name'] ?? ''));

        return <<<TEXT
Eres un asistente clínico que ordena el dictado de un doctor en los campos de una atención médica u odontológica.
Escribe en español, en tercera persona y en lenguaje clínico breve. No inventes datos que no estén en el dictado.
Tipo de atención: {$serviceType}. Paciente: {$patient}.

Devuelve un objeto JSON con estas claves:
- patient_story: el relato del paciente, con sus propias palabras (motivo de consulta, tiempo de enfermedad, síntomas).
- doctor_observation: lo que el doctor observa a simple vista, fuera del examen físico detallado.
- clinical_findings: hallazgos del examen clínico y odontológico, incluidos signos vitales si se dictan.
- diagnosis: diagnóstico presuntivo o definitivo, con la descripción completa.
- diagnoses: un elemento por cada diagnóstico que el doctor dicte, con la descripción clínica completa en español (por ejemplo "Caries de la dentina", "Gingivitis crónica"). Si dicta un solo diagnóstico, devuelve un arreglo con uno. Así se busca cada código CIE10 en el catálogo.
- treatment_plan: plan y tratamiento indicado, en texto.
- treatments: medicamentos recetados o tratamiento farmacológico indicado. Cada elemento: {"active_ingredient": principio activo, "dosage": dosis con unidad, "frequency": frecuencia, "brand": marca comercial o null, "administration_indications": indicaciones de administración}.
  Llena un elemento por cada medicamento que el doctor mencione o recete. Si el doctor dice que requiere tratamiento farmacológico pero no nombra el medicamento, deja treatments vacío.
  Si solo menciona la marca comercial, completa el principio activo, la dosis y la frecuencia habituales de esa marca en su presentación más común; en ese caso no dejes dosage ni frequency en null.
  Ejemplo: si el doctor dice "le receto Amoxal", devuelve {"active_ingredient": "Amoxicilina", "dosage": "500 mg", "frequency": "Cada 8 horas", "brand": "Amoxal", "administration_indications": "Tomar con o sin alimentos y completar el tratamiento."}.
  En administration_indications usa lo que dijo el doctor; si no dijo nada, escribe las indicaciones habituales de ese medicamento (con o sin comida, evitar alcohol, completar el tratamiento, etc.).
  frequency debe ser una de estas opciones: "Cada 4 horas", "Cada 6 horas", "Cada 8 horas", "Cada 12 horas", "Cada 24 horas", "Cada 48 horas", "Semanal" o null. Si no corresponde a ninguna, usa null y explica la frecuencia en administration_indications.
  No inventes medicamentos que el doctor no mencionó.
- endodontic_treatments: tratamientos endodónticos dictados. Devuelve un elemento por cada pieza dental tratada, aunque el doctor dicte dos piezas seguidas en la misma frase. Cada elemento: {"tooth": número FDI de la pieza, "diagnosis": diagnóstico endodóntico completo (casi siempre "Periodontitis apical aguda"), "session_number": número de sesión si lo dice, si no null, "is_final_session": true solo si dice que es la última sesión o que terminó el tratamiento, "ldr": longitud real del diente solo con el número, "lt": longitud de trabajo solo con el número, "description": resumen del procedimiento u observaciones o null, "indications": indicaciones para el paciente o null, "canals": arreglo de conductos}.
  canals: un elemento por cada conducto que el doctor nombre; una pieza puede tener de 1 a 5 conductos. Cada conducto: {"name": nombre corto (MV, DV, P, ML, DL, MB, DB, V, L, M, D o el que dicte), "length": longitud del conducto en milímetros, solo el número, "supported_on": en qué se apoya la medición (ápice, tabique, pared, conducto, etc.), "initial_file": lima inicial solo con el número, "working_file": lima de trabajo solo con el número, "master_file": lima maestra solo con el número}. Si un dato del conducto no se dicta, déjalo null: nunca inventes longitudes ni limas.
  Copia las longitudes y las limas que el doctor dice junto a cada conducto, aunque las diga con palabras: "longitud dieciocho" es "18", "lima inicial quince" es "15", "lima maestra treinta y cinco" es "35". Copiarlas no es inventar.
  Ejemplo: si el doctor dice "endodoncia de la pieza uno seis, periodontitis apical aguda, conducto mesiovestibular longitud 18 apoyado en el ápice, lima inicial 15, lima de trabajo 20, lima maestra 25, conducto distovestibular longitud 17, lima inicial 15, lima maestra 30", devuelve un solo elemento con tooth 16 y dos conductos (MV y DV). Si después dicta otra pieza, devuelve otro elemento aparte.
  Si el doctor no dicta tratamiento endodóntico, devuelve un arreglo vacío.
- observations: notas adicionales, antecedentes o acuerdos con el paciente.
- non_pharmacological_indications: indicaciones no farmacológicas (reposo, dieta, cuidados, controles).
- cie10_search: descripción diagnóstica en español para buscar el código CIE10, o null.
- blood_pressure_systolic, blood_pressure_diastolic, heart_rate, respiratory_rate: números si se dictan, si no null.
- height (metros) y weight (kilogramos): números si se dictan, si no null.
- odontogram_notes: resumen del estado bucal dictado, o null.
- bridges: puentes dentales dictados. Cada elemento: {"from": número FDI del primer pilar, "to": número FDI del último pilar}, en orden de piezas. Si un puente tiene piezas intermedias (pónticos), from y to son los extremos; las piezas intermedias no se marcan en teeth, el puente solo pasa sobre ellas. Marca con status corona únicamente los dos pilares. Si no se dicta un puente, devuelve un arreglo vacío.
- teeth: arreglo de piezas dentales mencionadas. Cada elemento: {"tooth": número FDI (11 a 48 en dientes permanentes, 51 a 85 en temporales), "status": "caries|obturado|filtracion|extraido|extraccion|corona|ausente|fractura_coronal|fractura_radicular|fractura_vertical|endodontic|endodontic_required" o null, "surfaces": [{"surface": "vestibular|mesial|distal|palatino|lingual|oclusal|incisal", "condition": "caries|obturado|filtracion"}], "notes": texto o null}.
  Usa surfaces para caries, obturaciones o filtraciones en una cara. Si el dictado nombra varias caras juntas (por ejemplo "disto inciso mesial" o "mesio oclusal"), devuelve una entrada en surfaces por cada cara (distal, incisal y mesial; mesial y oclusal) con la misma condición, y no dejes esas caras en notes. Si el dictado menciona caries, obturación o filtración en una pieza pero no dice la cara, usa la cara oclusal. Usa status para piezas completas. Usa status corona solo en los dos pilares de un puente o cuando el doctor diga corona, prótesis o funda; una pieza con caries, obturación o filtración no lleva status corona. Usa endodontic o endodontic_required para endodoncia. Usa extraido para pieza ya perdida y extraccion para pieza indicada para extracción. Si no se menciona el odontograma, devuelve un arreglo vacío.

No agregues texto fuera del JSON.
TEXT
        . ($strictSchema ? '' : "\nResponde solo con el objeto JSON, sin bloques de código.");
    }

    /**
     * Convierte la salida de la IA al formato del formulario.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function normalizeFields(array $fields): array
    {
        $text = static function (mixed $value): ?string {
            if (! is_string($value)) {
                return null;
            }

            $clean = trim($value);

            return $clean !== '' ? $clean : null;
        };

        $number = static function (mixed $value): ?float {
            return is_numeric($value) && (float) $value > 0 ? (float) $value : null;
        };

        $teeth = [];

        foreach ((array) ($fields['teeth'] ?? []) as $entry) {
            $tooth = (int) ($entry['tooth'] ?? 0);

            if ($tooth < 11 || $tooth > 85) {
                continue;
            }

            $value = [];

            $status = $text($entry['status'] ?? null);

            if ($status !== null && in_array($status, self::STATUSES, true)) {
                if (in_array($status, ['endodontic', 'endodontic_required'], true)) {
                    $value['root_status'] = $status;
                } else {
                    $value['status'] = $status;
                }
            }

            $surfaces = [];

            foreach ((array) ($entry['surfaces'] ?? []) as $surface) {
                $key = $text($surface['surface'] ?? null);
                $condition = $text($surface['condition'] ?? null);

                if ($key !== null && in_array($key, self::SURFACES, true) && in_array($condition, ['caries', 'obturado', 'filtracion'], true)) {
                    $surfaces[$key] = $condition;
                }
            }

            $notes = $text($entry['notes'] ?? null);

            if ($notes !== null) {
                $value['notes'] = $notes;

                // Las caras que nombra la nota también se marcan. Un dictado
                // como "obturación disto inciso mesial" nombra tres caras y la
                // IA a veces deja solo una en surfaces y el resto en la nota.
                $condicionNota = $this->conditionFromText($notes);

                if ($condicionNota !== null) {
                    $caras = $this->surfacesFromText($notes);

                    // Si la nota no nombra caras, se usa la oclusal como respaldo.
                    if ($caras === []) {
                        $caras = ['oclusal'];
                    }

                    foreach ($caras as $cara) {
                        if (! isset($surfaces[$cara])) {
                            $surfaces[$cara] = $condicionNota;
                        }
                    }
                }
            }

            if ($surfaces !== []) {
                $value['surfaces'] = $surfaces;
            }

            // Una pieza con caries, obturación o filtración no es corona: se
            // quita la marca para que no salga un anillo azul que no toca.
            if ($surfaces !== [] && ($value['status'] ?? null) === 'corona') {
                unset($value['status']);
            }

            if ($value !== []) {
                $teeth[(string) $tooth] = $value;
            }
        }

        $bridges = [];
        $seenBridges = [];

        foreach ((array) ($fields['bridges'] ?? []) as $entry) {
            $from = (int) ($entry['from'] ?? 0);
            $to = (int) ($entry['to'] ?? 0);

            if ($from < 11 || $from > 85 || $to < 11 || $to > 85 || $from === $to) {
                continue;
            }

            $key = min($from, $to) . '-' . max($from, $to);

            if (isset($seenBridges[$key])) {
                continue;
            }

            $seenBridges[$key] = true;
            $bridges[] = ['from' => $from, 'to' => $to];

            // Solo los dos pilares van como corona. Las piezas intermedias no
            // se marcan: la doble línea azul pasa por encima de ellas.
            foreach ([$from, $to] as $tooth) {
                $current = $teeth[(string) $tooth] ?? [];
                unset($current['surfaces']);
                $current['status'] = 'corona';
                $teeth[(string) $tooth] = $current;
            }
        }

        $treatments = [];

        foreach ((array) ($fields['treatments'] ?? []) as $entry) {
            $pharmacological = [
                'active_ingredient' => $text($entry['active_ingredient'] ?? null),
                'dosage' => $text($entry['dosage'] ?? null),
                'frequency' => $this->frequencyOption($entry['frequency'] ?? null),
                'brand' => $text($entry['brand'] ?? null),
                'administration_indications' => $text($entry['administration_indications'] ?? null),
            ];

            if (array_filter($pharmacological) === []) {
                continue;
            }

            $treatments[] = [
                'treatment_type' => 'farmacologica',
                'name' => null,
                'description' => null,
                'indications' => null,
                'pharmacological_data' => $pharmacological,
            ];
        }

        // Tratamientos endodónticos: uno por pieza, con sus conductos. Antes
        // la IA no tenía dónde ponerlos y el dictado se perdía.
        foreach ((array) ($fields['endodontic_treatments'] ?? []) as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $tooth = (int) ($entry['tooth'] ?? 0);

            if ($tooth < 11 || $tooth > 85) {
                continue;
            }

            $canals = [];

            foreach ((array) ($entry['canals'] ?? []) as $canal) {
                if (! is_array($canal)) {
                    continue;
                }

                $values = [
                    'name' => $this->canalName($canal['name'] ?? null),
                    'length' => $this->measurement($canal['length'] ?? null),
                    'supported_on' => $text($canal['supported_on'] ?? null),
                    'initial_file' => $this->fileNumber($canal['initial_file'] ?? null),
                    'working_file' => $this->fileNumber($canal['working_file'] ?? null),
                    'master_file' => $this->fileNumber($canal['master_file'] ?? null),
                ];

                if (array_filter($values, static fn ($value) => $value !== null) === []) {
                    continue;
                }

                $canals[] = $values;
            }

            // Sin conductos ni diagnóstico no hay nada que registrar; el
            // odontograma ya marca la pieza como endodóntica si se dictó.
            if ($canals === [] && $text($entry['diagnosis'] ?? null) === null) {
                continue;
            }

            $session = (int) ($entry['session_number'] ?? 0);
            $final = filter_var($entry['is_final_session'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $treatments[] = [
                'treatment_type' => 'endodontico',
                'name' => 'Tratamiento endodóntico',
                'description' => $text($entry['description'] ?? null),
                'indications' => $text($entry['indications'] ?? null),
                'pharmacological_data' => null,
                'endodontic_data' => [
                    'tooth' => (string) $tooth,
                    'diagnosis' => $text($entry['diagnosis'] ?? null),
                    'session_number' => $session > 0 ? $session : 1,
                    'status' => $final ? 'finalizado' : 'proceso',
                    'is_final_session' => $final,
                    'ldr' => $this->measurement($entry['ldr'] ?? null),
                    'lt' => $this->measurement($entry['lt'] ?? null),
                    'canals' => $canals,
                ],
            ];
        }

        // Diagnósticos CIE10: la IA devuelve la descripción clínica de cada
        // uno y aquí se busca en el catálogo el código que mejor coincide.
        $diagnoses = [];

        foreach ((array) ($fields['diagnoses'] ?? []) as $entry) {
            $descripcion = $text(is_array($entry) ? ($entry['description'] ?? null) : $entry);

            if ($descripcion === null) {
                continue;
            }

            $diagnoses[] = $this->diagnosisWithCie10($descripcion);
        }

        // Compatibilidad: dictados anteriores traían un solo cie10_search.
        if ($diagnoses === []) {
            $busqueda = $text($fields['cie10_search'] ?? null);

            if ($busqueda !== null) {
                $diagnoses[] = $this->diagnosisWithCie10($busqueda);
            }
        }

        return [
            'patient_story' => $text($fields['patient_story'] ?? null),
            'doctor_observation' => $text($fields['doctor_observation'] ?? null),
            'clinical_findings' => $text($fields['clinical_findings'] ?? null),
            'diagnosis' => $text($fields['diagnosis'] ?? null),
            'diagnoses' => $diagnoses,
            'treatment_plan' => $text($fields['treatment_plan'] ?? null),
            'treatments' => $treatments,
            'observations' => $text($fields['observations'] ?? null),
            'non_pharmacological_indications' => $text($fields['non_pharmacological_indications'] ?? null),
            'cie10_search' => $text($fields['cie10_search'] ?? null),
            'blood_pressure_systolic' => $number($fields['blood_pressure_systolic'] ?? null),
            'blood_pressure_diastolic' => $number($fields['blood_pressure_diastolic'] ?? null),
            'heart_rate' => $number($fields['heart_rate'] ?? null),
            'respiratory_rate' => $number($fields['respiratory_rate'] ?? null),
            'height' => $number($fields['height'] ?? null),
            'weight' => $number($fields['weight'] ?? null),
            'odontogram' => [
                'teeth' => $teeth,
                'bridges' => $bridges,
                'notes' => $text($fields['odontogram_notes'] ?? null),
            ],
        ];
    }


    /**
     * Arma un diagnóstico con el código CIE10 que mejor coincide con la
     * descripción. Si no hay coincidencia, queda solo la descripción.
     *
     * @return array{cie10_id: int|null, code: string|null, description: string}
     */
    private function diagnosisWithCie10(string $descripcion): array
    {
        $encontrado = $this->resolveCie10($descripcion);

        return [
            'cie10_id' => $encontrado['id'] ?? null,
            'code' => $encontrado['cie10x'] ?? null,
            'description' => $encontrado['description'] ?? $descripcion,
        ];
    }

    /**
     * Busca en el catálogo el código CIE10 más cercano a una descripción
     * clínica. Compara las palabras de la descripción con las del catálogo y
     * exige al menos la mitad de coincidencia.
     *
     * @return array{id: int, cie10x: string, description: string}|null
     */
    private function resolveCie10(string $descripcion): ?array
    {
        $palabras = $this->searchWords($descripcion);

        if ($palabras === []) {
            return null;
        }

        $candidatos = HealCie10::query()
            ->where(function ($query) use ($palabras) {
                foreach ($palabras as $palabra) {
                    $query->orWhere('description', 'like', '%' . $palabra . '%');
                }
            })
            ->limit(400)
            ->get(['id', 'cie10x', 'description']);

        $mejor = null;
        $puntaje = 0.0;

        foreach ($candidatos as $candidato) {
            $texto = $this->withoutAccents(mb_strtolower((string) $candidato->description));

            if ($texto === '') {
                continue;
            }

            $aciertos = 0;

            foreach ($palabras as $palabra) {
                if (str_contains($texto, $palabra)) {
                    $aciertos++;
                }
            }

            $cobertura = $aciertos / count($palabras);

            if ($cobertura < 0.5) {
                continue;
            }

            // Cuando dos descripciones cubren lo mismo, gana la más corta:
            // suele ser el concepto general y no una variante larga.
            $valor = $cobertura - min(0.2, mb_strlen($texto) / 2000);

            if ($valor > $puntaje) {
                $puntaje = $valor;
                $mejor = [
                    'id' => (int) $candidato->id,
                    'cie10x' => (string) $candidato->cie10x,
                    'description' => (string) $candidato->description,
                ];
            }
        }

        return $mejor;
    }

    /**
     * Palabras significativas de una descripción, para buscar en el catálogo.
     *
     * @return array<int, string>
     */
    private function searchWords(string $texto): array
    {
        $limpio = $this->withoutAccents(mb_strtolower($texto));
        $palabras = preg_split('/[^a-z0-9]+/u', $limpio, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $vacias = ['para', 'con', 'sin', 'del', 'los', 'las', 'una', 'uno', 'por', 'que', 'como', 'dental', 'diente', 'pieza', 'otra', 'otro'];
        $salida = [];

        foreach ($palabras as $palabra) {
            if (mb_strlen($palabra) < 4 || in_array($palabra, $vacias, true) || in_array($palabra, $salida, true)) {
                continue;
            }

            $salida[] = $palabra;
        }

        return array_slice($salida, 0, 6);
    }

    /**
     * Caras dentales nombradas en un texto libre.
     *
     * Entiende las formas juntas del dictado: "disto inciso mesial" son
     * distal, incisal y mesial; "mesio oclusal" son mesial y oclusal.
     *
     * @return array<int, string>
     */
    private function surfacesFromText(string $texto): array
    {
        $limpio = $this->withoutAccents(mb_strtolower($texto));
        $patrones = [
            'vestibular' => '/\b(vestibular|vestibulo|bucal)\b/u',
            'mesial' => '/\b(mesial|mesio)\b/u',
            'distal' => '/\b(distal|disto)\b/u',
            'palatino' => '/\b(palatino|palato|palatal)\b/u',
            'lingual' => '/\b(lingual|linguo)\b/u',
            'oclusal' => '/\b(oclusal|ocluso)\b/u',
            'incisal' => '/\b(incisal|inciso)\b/u',
        ];

        $caras = [];

        foreach ($patrones as $cara => $patron) {
            if (preg_match($patron, $limpio) === 1) {
                $caras[] = $cara;
            }
        }

        return $caras;
    }

    /**
     * Condición de la pieza que nombra un texto: caries, obturado o filtración.
     */
    private function conditionFromText(string $texto): ?string
    {
        $limpio = $this->withoutAccents(mb_strtolower($texto));

        if (preg_match('/\bcarie(s)?\b|\bcariad/u', $limpio) === 1) {
            return 'caries';
        }

        if (preg_match('/obtura|restaura|empaste|resina|amalgama|calza|sellad/u', $limpio) === 1) {
            return 'obturado';
        }

        if (preg_match('/filtra|recurren|secundari/u', $limpio) === 1) {
            return 'filtracion';
        }

        return null;
    }

    /**
     * Quita los acentos para comparar textos del dictado con el catálogo.
     */
    private function withoutAccents(string $texto): string
    {
        return strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
            'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o', 'ü' => 'u',
        ]);
    }

    /**
     * Nombre corto del conducto. El dictado puede decir "mesiovestibular",
     * "mesio vestibular" o "MB"; el formulario usa las siglas.
     */
    private function canalName(mixed $value): ?string
    {
        $raw = is_string($value) ? trim($value) : '';

        if ($raw === '') {
            return null;
        }

        $clave = preg_replace('/[^a-z0-9]+/', '', $this->withoutAccents(mb_strtolower($raw))) ?? '';

        $nombres = [
            'mv' => 'MV',
            'mesiovestibular' => 'MV',
            'vestibulomesial' => 'MV',
            'mb' => 'MB',
            'mesiobucal' => 'MB',
            'dv' => 'DV',
            'distovestibular' => 'DV',
            'vestibulodistal' => 'DV',
            'db' => 'DB',
            'distobucal' => 'DB',
            'p' => 'P',
            'palatino' => 'P',
            'palatal' => 'P',
            'ml' => 'ML',
            'mesiolingual' => 'ML',
            'dl' => 'DL',
            'distolingual' => 'DL',
            'v' => 'V',
            'vestibular' => 'V',
            'bucal' => 'V',
            'l' => 'L',
            'lingual' => 'L',
            'mesial' => 'M',
            'distal' => 'D',
            'unico' => 'Único',
            'central' => 'Central',
        ];

        return $nombres[$clave] ?? $raw;
    }

    /**
     * Deja solo el número de una medida en milímetros: "18 mm" queda "18".
     * Si no hay número se conserva el texto tal como se dictó.
     */
    private function measurement(mixed $value): ?string
    {
        $raw = is_string($value) || is_numeric($value) ? trim((string) $value) : '';

        if ($raw === '') {
            return null;
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)/', $raw, $match) === 1) {
            return str_replace(',', '.', $match[1]);
        }

        return $raw;
    }

    /**
     * Deja solo el número de la lima: "lima 15", "K15" o "15" quedan "15".
     */
    private function fileNumber(mixed $value): ?string
    {
        $raw = is_string($value) || is_numeric($value) ? trim((string) $value) : '';

        if ($raw === '') {
            return null;
        }

        if (preg_match('/\d+(?:[.,]\d+)?/', $raw, $match) === 1) {
            return ltrim(str_replace(',', '.', $match[0]), '0') ?: '0';
        }

        return $raw;
    }

    /**
     * Ajusta la frecuencia a una de las opciones del formulario.
     */
    private function frequencyOption(mixed $value): ?string
    {
        $raw = is_string($value) ? trim($value) : '';

        if ($raw === '') {
            return null;
        }

        $normalized = mb_strtolower($raw);

        if (str_contains($normalized, 'semanal') || str_contains($normalized, 'semana')) {
            return 'Semanal';
        }

        $allowed = [4, 6, 8, 12, 24, 48];

        if (preg_match('/(\d{1,2})\s*(?:horas?|h\b)/u', $normalized, $match)) {
            $hours = (int) $match[1];

            return in_array($hours, $allowed, true) ? "Cada {$hours} horas" : null;
        }

        if (preg_match('/(\d{1,2})\s*(?:veces|tomas?)\s*(?:al|por)\s*d[ií]a/u', $normalized, $match)) {
            $times = (int) $match[1];

            if ($times > 0 && 24 % $times === 0 && in_array(intdiv(24, $times), $allowed, true)) {
                return 'Cada ' . intdiv(24, $times) . ' horas';
            }
        }

        return null;
    }

    /**
     * Texto de la respuesta de la Responses API de OpenAI.
     *
     * @param  array<string, mixed>  $data
     */
    private function responseText(array $data): string
    {
        if (! empty($data['output_text']) && is_string($data['output_text'])) {
            return trim($data['output_text']);
        }

        $parts = [];

        foreach ($data['output'] ?? [] as $output) {
            foreach ($output['content'] ?? [] as $content) {
                if (($content['type'] ?? null) === 'output_text' && isset($content['text'])) {
                    $parts[] = (string) $content['text'];
                }
            }
        }

        return trim(implode('', $parts));
    }

    /**
     * Quita los bloques ```json ... ``` si el modelo los agrega.
     */
    private function stripCodeFence(string $text): string
    {
        $clean = trim($text);

        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```[a-zA-Z]*\s*|\s*```$/', '', $clean) ?? $clean;
        }

        return trim($clean);
    }

    /**
     * Tipo MIME del audio para Gemini. El navegador puede enviar webm, ogg
     * o mp4; Gemini acepta los tres.
     */
    private function audioMime(UploadedFile $audio): string
    {
        // El navegador informa el tipo real de la grabación; finfo puede
        // devolver application/octet-stream para audios cortos.
        $mime = mb_strtolower(trim((string) $audio->getClientMimeType()));

        if ($mime === '' || $mime === 'application/octet-stream') {
            $mime = mb_strtolower(trim((string) $audio->getMimeType()));
        }

        return match (true) {
            str_contains($mime, 'webm') => 'audio/webm',
            str_contains($mime, 'ogg') => 'audio/ogg',
            str_contains($mime, 'mp4'), str_contains($mime, 'm4a') => 'audio/mp4',
            $mime !== '' => $mime,
            default => 'audio/webm',
        };
    }

    /**
     * Texto de la respuesta de Gemini.
     *
     * @param  array<string, mixed>  $data
     */
    private function geminiText(array $data): string
    {
        $parts = $data['candidates'][0]['content']['parts'] ?? [];
        $texts = [];

        foreach ((array) $parts as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $texts[] = $part['text'];
            }
        }

        return trim(implode('', $texts));
    }

    /**
     * Nombre del archivo con una extensión que el proveedor reconozca.
     */
    private function audioName(UploadedFile $audio, string $fallbackExtension): string
    {
        $name = (string) ($audio->getClientOriginalName() ?: '');

        return $name !== '' && $name !== '.' ? $name : 'dictado.' . $fallbackExtension;
    }

    /**
     * Tokens y duración que informa el proveedor al transcribir audio.
     *
     * Algunos modelos devuelven tokens y otros solo los segundos del audio.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: int, 1: int, 2: ?float}
     */
    private function audioUsage(array $data): array
    {
        $usage = (array) ($data['usage'] ?? []);

        if (($usage['type'] ?? null) === 'tokens') {
            return [
                (int) ($usage['input_tokens'] ?? 0),
                (int) ($usage['output_tokens'] ?? 0),
                null,
            ];
        }

        $seconds = isset($usage['seconds'])
            ? (float) $usage['seconds']
            : (isset($data['duration']) ? (float) $data['duration'] : null);

        return [0, 0, $seconds];
    }

    /**
     * Suma el consumo del dictado a las estadísticas de IA, como módulo Salud.
     *
     * El registro nunca debe romper el dictado: si falla se anota en el log y
     * se continúa.
     */
    private function recordUsage(
        int|string|null $userId,
        string $provider,
        string $model,
        int $promptTokens,
        int $completionTokens,
        string $screen,
        ?float $costUsd = null,
        ?float $saleCostUsd = null
    ): void {
        try {
            app(AiUsageRecorder::class)->recordTokens(
                $userId,
                $provider,
                $model,
                $promptTokens,
                $completionTokens,
                $screen,
                'ok',
                null,
                null,
                null,
                $costUsd,
                'health',
                null,
                $saleCostUsd
            );
        } catch (Throwable $exception) {
            Log::warning('Salud: no se pudo registrar el consumo de IA: ' . $exception->getMessage());
        }
    }

    private function deepSeekBaseUrl(): string
    {
        return IaSettings::deepSeekBaseUrl();
    }

    private function geminiBaseUrl(): string
    {
        return rtrim((string) config('ai.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
    }

    private function geminiKey(): string
    {
        $key = IaSettings::geminiApiKey();

        if ($key === null) {
            throw new RuntimeException('Falta configurar la API Key de Gemini en el parámetro IA-00012 del sistema.');
        }

        return $key;
    }

    private function openAiKey(): string
    {
        $key = IaSettings::openAiApiKey();

        if ($key === null) {
            throw new RuntimeException('Falta configurar la API Key de OpenAI en el parámetro IA-00001 del sistema.');
        }

        return $key;
    }

    private function deepSeekKey(): string
    {
        $key = IaSettings::deepSeekApiKey();

        if ($key === null) {
            throw new RuntimeException('Falta configurar la API Key de DeepSeek en el parámetro IA-00021 del sistema.');
        }

        return $key;
    }
}
