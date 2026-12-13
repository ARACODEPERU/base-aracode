<?php

namespace Modules\Health\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Modules\Ai\Support\IaSettings;
use RuntimeException;

/**
 * Dictado de voz para la atención.
 *
 * Dos pasos, ambos con OpenAI:
 * 1. El audio se transcribe (Speech to text).
 * 2. El texto se convierte en los campos de la atención (relato, hallazgos,
 *    diagnóstico, tratamiento, signos vitales y odontograma).
 *
 * No guarda nada en la base: solo devuelve los datos para que el formulario
 * los muestre y el doctor los revise antes de guardar.
 */
class AttentionVoiceService
{
    private const BASE_URL = 'https://api.openai.com/v1';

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
     * Transcribe el audio y devuelve los campos detectados.
     *
     * @param  array<string, mixed>  $context  Datos de apoyo (tipo de atención, paciente).
     * @return array{transcript: string, fields: array<string, mixed>}
     */
    public function fill(UploadedFile $audio, array $context = []): array
    {
        $transcript = $this->transcribe($audio);

        if (trim($transcript) === '') {
            throw new RuntimeException('No se entendió el audio. Intenta dictar de nuevo, más cerca del micrófono.');
        }

        $fields = $this->extract($transcript, $context);

        return [
            'transcript' => $transcript,
            'fields' => $this->normalizeFields($fields),
        ];
    }

    /**
     * Paso 1: audio a texto.
     */
    public function transcribe(UploadedFile $audio): string
    {
        $response = Http::withToken($this->apiKey())
            ->timeout((int) config('health.voice.timeout', 120))
            ->attach(
                'file',
                file_get_contents($audio->getRealPath()),
                $audio->getClientOriginalName() ?: 'dictado.webm',
                ['Content-Type' => $audio->getMimeType() ?: 'audio/webm']
            )
            ->post(self::BASE_URL . '/audio/transcriptions', array_filter([
                'model' => (string) config('health.voice.transcription_model', 'gpt-4o-mini-transcribe'),
                'language' => 'es',
                'response_format' => 'json',
                'prompt' => (string) config('health.voice.transcription_prompt', 'Consulta médica y odontológica en español. Nombres de piezas dentales, hallazgos, diagnóstico, tratamiento e indicaciones.'),
            ]));

        if (! $response->successful()) {
            $detail = $response->json('error.message') ?: 'sin detalle';

            throw new RuntimeException('OpenAI no pudo transcribir el audio (' . $response->status() . '): ' . $detail);
        }

        return trim((string) $response->json('text', ''));
    }

    /**
     * Paso 2: texto a campos. Si el modelo configurado no acepta el esquema
     * estricto, se reintenta pidiendo solo JSON en las instrucciones.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function extract(string $transcript, array $context = []): array
    {
        try {
            return $this->requestExtraction($transcript, $context, true);
        } catch (RuntimeException $exception) {
            if (! str_contains(mb_strtolower($exception->getMessage()), 'format')) {
                throw $exception;
            }

            return $this->requestExtraction($transcript, $context, false);
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function requestExtraction(string $transcript, array $context, bool $strictSchema): array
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

        $response = Http::withToken($this->apiKey())
            ->timeout((int) config('health.voice.timeout', 120))
            ->acceptJson()
            ->post(self::BASE_URL . '/responses', $payload);

        if (! $response->successful()) {
            $detail = $response->json('error.message') ?: 'sin detalle';

            throw new RuntimeException('OpenAI no pudo ordenar el dictado (' . $response->status() . '): ' . $detail);
        }

        $text = $this->responseText((array) $response->json());
        $decoded = json_decode($this->stripCodeFence($text), true);

        if (! is_array($decoded)) {
            throw new RuntimeException('La IA no devolvió los datos en el formato esperado. Intenta dictar de nuevo.');
        }

        return $decoded;
    }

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
                'treatment_plan',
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
                'teeth',
            ],
            'properties' => [
                'patient_story' => ['type' => ['string', 'null']],
                'doctor_observation' => ['type' => ['string', 'null']],
                'clinical_findings' => ['type' => ['string', 'null']],
                'diagnosis' => ['type' => ['string', 'null']],
                'treatment_plan' => ['type' => ['string', 'null']],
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
- treatment_plan: plan y tratamiento indicado.
- observations: notas adicionales, antecedentes o acuerdos con el paciente.
- non_pharmacological_indications: indicaciones no farmacológicas (reposo, dieta, cuidados, controles).
- cie10_search: descripción diagnóstica en español para buscar el código CIE10, o null.
- blood_pressure_systolic, blood_pressure_diastolic, heart_rate, respiratory_rate: números si se dictan, si no null.
- height (metros) y weight (kilogramos): números si se dictan, si no null.
- odontogram_notes: resumen del estado bucal dictado, o null.
- teeth: arreglo de piezas dentales mencionadas. Cada elemento: {"tooth": número FDI (11 a 48 en dientes permanentes, 51 a 85 en temporales), "status": "caries|obturado|filtracion|extraido|extraccion|corona|ausente|fractura_coronal|fractura_radicular|fractura_vertical|endodontic|endodontic_required" o null, "surfaces": [{"surface": "vestibular|mesial|distal|palatino|lingual|oclusal|incisal", "condition": "caries|obturado|filtracion"}], "notes": texto o null}.
  Usa surfaces para caries, obturaciones o filtraciones en una cara. Usa status para piezas completas (obturado se marca en la cara oclusal si no se precisa la cara). Usa endodontic o endodontic_required para endodoncia. Usa extraido para pieza ya perdida y extraccion para pieza indicada para extracción. Si no se menciona el odontograma, devuelve un arreglo vacío.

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

            if ($surfaces !== []) {
                $value['surfaces'] = $surfaces;
            }

            $notes = $text($entry['notes'] ?? null);

            if ($notes !== null) {
                $value['notes'] = $notes;
            }

            if ($value !== []) {
                $teeth[(string) $tooth] = $value;
            }
        }

        return [
            'patient_story' => $text($fields['patient_story'] ?? null),
            'doctor_observation' => $text($fields['doctor_observation'] ?? null),
            'clinical_findings' => $text($fields['clinical_findings'] ?? null),
            'diagnosis' => $text($fields['diagnosis'] ?? null),
            'treatment_plan' => $text($fields['treatment_plan'] ?? null),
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
                'notes' => $text($fields['odontogram_notes'] ?? null),
            ],
        ];
    }

    /**
     * Texto de la respuesta de la Responses API.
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

    private function apiKey(): string
    {
        $key = IaSettings::openAiApiKey();

        if ($key === null) {
            throw new RuntimeException('Falta configurar la API Key de OpenAI en el parámetro IA-00001 del sistema.');
        }

        return $key;
    }
}
