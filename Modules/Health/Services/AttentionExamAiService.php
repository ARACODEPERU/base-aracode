<?php

namespace Modules\Health\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Ai\Services\AiUsageRecorder;
use Modules\Ai\Support\AiPricing;
use Modules\Ai\Support\IaSettings;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Lectura de un examen complementario con IA.
 *
 * Toma el archivo que subió el doctor (imagen, PDF o Word), lo envía al
 * proveedor configurado en IA-00025 (OpenAI, Gemini o DeepSeek) y devuelve el
 * texto del análisis. No guarda nada: el formulario recibe la lectura y la
 * guarda con la atención.
 *
 * - Imagen (JPG, PNG, WEBP, GIF): se envía como imagen.
 * - PDF: se envía como documento.
 * - Word .docx: se extrae el texto del archivo y se envía como texto.
 * - Word .doc: no se puede leer; se pide guardarlo como .docx o PDF.
 */
class AttentionExamAiService
{
    private const OPENAI_BASE_URL = 'https://api.openai.com/v1';

    /** Tipos de imagen que aceptan los proveedores. */
    private const IMAGE_MIMES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
    ];

    /**
     * Proveedor del análisis de archivos: 'openai', 'gemini' o 'deepseek'.
     */
    public function provider(): string
    {
        return IaSettings::analysisProvider();
    }

    /**
     * Analiza el archivo del examen y devuelve la lectura de la IA.
     *
     * @param  array<string, mixed>  $exam
     * @return array{result: string, provider: string, model: string, analyzed_at: string}
     */
    public function analyze(array $exam, int|string|null $userId = null): array
    {
        $path = (string) ($exam['file_path'] ?? '');

        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            throw new RuntimeException('No se encontró el archivo del examen. Súbelo de nuevo.');
        }

        $name = trim((string) ($exam['file_name'] ?? ''));
        $name = $name !== '' ? $name : basename($path);
        $extension = mb_strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        $binary = (string) Storage::disk('public')->get($path);

        if ($binary === '') {
            throw new RuntimeException('El archivo del examen está vacío.');
        }

        // Las imágenes llevan una lectura radiológica de afuera hacia adentro.
        $prompt = $this->prompt($exam, isset(self::IMAGE_MIMES[$extension]));
        $document = null;

        if ($extension === 'doc') {
            throw new RuntimeException('El formato .doc no se puede leer. Guarda el archivo como .docx o PDF y súbelo de nuevo.');
        }

        if ($extension === 'docx') {
            $texto = $this->wordText($binary);

            if ($texto === null || trim($texto) === '') {
                throw new RuntimeException('No se pudo leer el texto del archivo Word. Guarda el estudio como PDF y súbelo de nuevo.');
            }

            $prompt .= "\n\nTexto extraído del archivo Word:\n" . Str::limit($texto, 30000, '');
        } elseif (isset(self::IMAGE_MIMES[$extension])) {
            $document = ['mime' => self::IMAGE_MIMES[$extension], 'data' => base64_encode($binary), 'kind' => 'image'];
        } elseif ($extension === 'pdf') {
            $document = ['mime' => 'application/pdf', 'data' => base64_encode($binary), 'kind' => 'pdf'];
        } else {
            throw new RuntimeException('El tipo de archivo no se puede analizar. Usa una imagen, un PDF o un Word .docx.');
        }

        $provider = $this->provider();

        $result = match ($provider) {
            'gemini' => $this->sendGemini($prompt, $document, $name),
            'deepseek' => $this->sendDeepSeek($prompt, $document, $name),
            default => $this->sendOpenAi($prompt, $document, $name),
        };

        $this->recordUsage(
            $userId,
            $provider,
            $result['model'],
            $result['prompt_tokens'],
            $result['completion_tokens']
        );

        return [
            'result' => $result['text'],
            'provider' => $provider,
            'model' => $result['model'],
            'analyzed_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * Instrucciones que recibe la IA: datos del paciente y del estudio.
     *
     * @param  array<string, mixed>  $exam
     * @param  bool  $isImage  La lectura de imágenes sigue un recorrido de afuera hacia adentro.
     */
    private function prompt(array $exam, bool $isImage = false): string
    {
        $edad = trim((string) ($exam['patient_age'] ?? ''));
        $sexo = trim((string) ($exam['patient_gender'] ?? ''));
        $tipo = trim((string) ($exam['exam_type'] ?? ''));
        $nombre = trim((string) ($exam['name'] ?? ''));
        $descripcion = trim((string) ($exam['description'] ?? ''));
        $indicaciones = trim((string) ($exam['instructions'] ?? ''));

        $datos = [];

        if ($edad !== '') {
            $datos[] = 'Edad: ' . $edad . '.';
        }

        if ($sexo !== '') {
            $datos[] = 'Sexo: ' . $sexo . '.';
        }

        if ($tipo !== '') {
            $datos[] = 'Tipo de examen: ' . $tipo . '.';
        }

        if ($nombre !== '') {
            $datos[] = 'Nombre del estudio: ' . $nombre . '.';
        }

        if ($descripcion !== '') {
            $datos[] = 'Motivo o descripción registrada por el doctor: ' . $descripcion;
        }

        if ($indicaciones !== '') {
            $datos[] = 'Indicaciones del doctor para esta lectura: ' . $indicaciones;
        }

        $contexto = $datos !== [] ? implode("\n", $datos) : 'Sin datos adicionales del paciente.';

        if ($isImage) {
            return <<<TEXT
Eres un asistente de apoyo clínico. Si el estudio es una radiografía, asume el papel de un radiólogo muy minucioso; si es de laboratorio, asume el papel de un especialista patólogo muy minucioso. Analiza la imagen del estudio que se adjunta y redacta una lectura ordenada, minuciosa y en español.

Datos del caso:
{$contexto}

Entrega la respuesta en estos puntos, en este orden y sin repetir el enunciado:
1. Tipo de estudio: identifica primero qué estudio es (radiografía, tomografía, resonancia, ecografía, fotografía clínica u otro), la región anatómica, la proyección o vista y si la imagen se puede leer. Si el tipo ya fue indicado en los datos del caso, confírmalo y usa esa información; si no fue indicado, dedúcelo de la imagen y dilo con claridad.
2. Calidad técnica: menciona si faltan zonas, si hay recortes, rotación, poco contraste, artefactos o cualquier limitación para leer la imagen.
3. Hallazgos de afuera hacia adentro: recorre la imagen desde los bordes hacia la zona de importancia, en este orden:
   a. Bordes y periferia: tejidos blandos, piel, contornos externos y todo lo que rodea la zona central.
   b. Estructuras intermedias: huesos, articulaciones, cavidades, órganos vecinos y planos de transición.
   c. Zona de interés: la región central o el órgano motivo del estudio, incluida la indicación del doctor si la hay.
   Si el tipo de estudio tiene una secuencia habitual de lectura, usa esa secuencia y dilo. No saltes ninguna zona del recorrido.
4. Hallazgos irregulares: enumera todos los hallazgos que no correspondan a lo esperado para ese tipo de estudio, incluso los pequeños o dudosos. Indica la ubicación (lado, cuadrante, tercio, pieza dental u otra referencia) y si el hallazgo es claro o dudoso. Si una zona no tiene hallazgos, escribe "sin hallazgos" en esa zona.
5. Impresión diagnóstica: qué sugiere el estudio, con lenguaje prudente ("compatible con", "sugiere", "no se descarta").
6. Recomendaciones: qué conviene revisar, repetir, medir o pedir.
7. Límites: qué no se puede afirmar solo con esta imagen.

Reglas:
- Si el estudio es una radiografía, actúa como un radiólogo muy minucioso. Si es de laboratorio, actúa como un especialista patólogo muy minucioso.
- Primero identifica el tipo de estudio; no empieces a describir hallazgos sin haberlo dicho.
- Analiza siempre de afuera hacia adentro, desde los bordes de la imagen hacia la zona de importancia, aunque el tipo de estudio no haya sido mencionado.
- Revisa la imagen de forma minuciosa y menciona todo lo irregular que encuentres para ese tipo de estudio. No omitas un hallazgo por ser pequeño.
- No inventes valores, medidas ni hallazgos que no estén en la imagen. Si un dato no se ve o no aparece, di que no se puede evaluar.
- No afirmes un diagnóstico definitivo. El médico tratante revisa, corrige y firma.
- Si la imagen no corresponde a un estudio clínico, dilo en el punto 1 y no inventes hallazgos.
- Usa frases cortas y ordenadas. No copies datos de identificación del paciente.
TEXT;
        }

        return <<<TEXT
Eres un asistente de apoyo clínico. Si el estudio es una radiografía, asume el papel de un radiólogo muy minucioso; si es de laboratorio, asume el papel de un especialista patólogo muy minucioso. Analiza el estudio o el resultado que se adjunta y redacta una lectura breve en español.

Datos del caso:
{$contexto}

Entrega la respuesta en estos puntos, en este orden y sin repetir el enunciado:
1. Estudio y calidad: qué tipo de estudio es y si la imagen o el archivo se puede leer.
2. Hallazgos: lo que se observa, incluidos los valores fuera de rango si es un resultado de laboratorio.
3. Impresión diagnóstica: qué sugiere el estudio, con lenguaje prudente ("compatible con", "sugiere", "no se descarta").
4. Recomendaciones: qué conviene revisar, repetir o pedir.
5. Límites: qué no se puede afirmar solo con este archivo.

Reglas:
- Si el estudio es una radiografía, actúa como un radiólogo muy minucioso. Si es de laboratorio, actúa como un especialista patólogo muy minucioso.
- No inventes valores, medidas ni hallazgos que no estén en el archivo. Si un dato no se ve o no aparece, di que no se puede evaluar.
- No afirmes un diagnóstico definitivo. El médico tratante revisa, corrige y firma.
- Si el archivo no corresponde a un estudio clínico, dilo en el punto 1 y no inventes hallazgos.
- Usa frases cortas y ordenadas. No copies datos de identificación del paciente.
TEXT;
    }

    /**
     * Envía el análisis a Gemini (generateContent).
     *
     * @param  array<string, string>|null  $document
     * @return array{text: string, model: string, prompt_tokens: int, completion_tokens: int}
     */
    private function sendGemini(string $prompt, ?array $document, string $fileName): array
    {
        $key = IaSettings::geminiApiKey();

        if ($key === null) {
            throw new RuntimeException('Falta configurar la API Key de Gemini en el parámetro IA-00012 del sistema.');
        }

        $parts = [];

        if ($document !== null) {
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $document['mime'],
                    'data' => $document['data'],
                ],
            ];
        }

        $parts[] = ['text' => $prompt];

        $model = IaSettings::geminiModel();
        $baseUrl = rtrim((string) config('ai.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');

        $response = Http::withQueryParameters(['key' => $key])
            ->timeout(max(120, (int) config('ai.gemini.timeout', 60)))
            ->acceptJson()
            ->post($baseUrl . '/models/' . rawurlencode($model) . ':generateContent', [
                'contents' => [
                    ['role' => 'user', 'parts' => $parts],
                ],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'maxOutputTokens' => max(1200, IaSettings::maxOutputTokens()),
                ],
            ]);

        if (! $response->successful()) {
            $detail = $response->json('error.message') ?: 'sin detalle';

            throw new RuntimeException('Gemini no pudo analizar el examen (' . $response->status() . '): ' . $detail);
        }

        $data = (array) $response->json();
        $usage = (array) ($data['usageMetadata'] ?? []);
        $partsOut = (array) ($data['candidates'][0]['content']['parts'] ?? []);
        $texts = [];

        foreach ($partsOut as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $texts[] = $part['text'];
            }
        }

        $text = trim(implode('', $texts));

        if ($text === '') {
            throw new RuntimeException('Gemini no devolvió una lectura del examen. Intenta de nuevo.');
        }

        return [
            'text' => $text,
            'model' => (string) ($data['modelVersion'] ?? $model),
            'prompt_tokens' => max(0, (int) ($usage['promptTokenCount'] ?? 0)),
            'completion_tokens' => max(0, (int) ($usage['candidatesTokenCount'] ?? 0)),
        ];
    }

    /**
     * Envía el análisis a OpenAI (Responses API).
     *
     * @param  array<string, string>|null  $document
     * @return array{text: string, model: string, prompt_tokens: int, completion_tokens: int}
     */
    private function sendOpenAi(string $prompt, ?array $document, string $fileName): array
    {
        $key = IaSettings::openAiApiKey();

        if ($key === null) {
            throw new RuntimeException('Falta configurar la API Key de OpenAI en el parámetro IA-00001 del sistema.');
        }

        $content = [
            ['type' => 'input_text', 'text' => $prompt],
        ];

        if ($document !== null) {
            $dataUrl = 'data:' . $document['mime'] . ';base64,' . $document['data'];

            $content[] = $document['kind'] === 'pdf'
                ? ['type' => 'input_file', 'filename' => $fileName, 'file_data' => $dataUrl]
                : ['type' => 'input_image', 'image_url' => $dataUrl];
        }

        $model = IaSettings::openAiModel();

        $response = Http::withToken($key)
            ->baseUrl(self::OPENAI_BASE_URL)
            ->timeout(max(120, (int) config('ai.openai.timeout', 60)))
            ->acceptJson()
            ->post('/responses', [
                'model' => $model,
                'input' => [
                    [
                        'role' => 'user',
                        'content' => $content,
                    ],
                ],
                'max_output_tokens' => max(1200, IaSettings::maxOutputTokens()),
                'temperature' => 0.2,
            ]);

        if (! $response->successful()) {
            $detail = $response->json('error.message') ?: 'sin detalle';

            throw new RuntimeException('OpenAI no pudo analizar el examen (' . $response->status() . '): ' . $detail);
        }

        $data = (array) $response->json();
        $usage = (array) ($data['usage'] ?? []);
        $text = $this->openAiText($data);

        if ($text === '') {
            throw new RuntimeException('OpenAI no devolvió una lectura del examen. Intenta de nuevo.');
        }

        return [
            'text' => $text,
            'model' => (string) ($data['model'] ?? $model),
            'prompt_tokens' => max(0, (int) ($usage['input_tokens'] ?? 0)),
            'completion_tokens' => max(0, (int) ($usage['output_tokens'] ?? 0)),
        ];
    }

    /**
     * Envía el análisis a DeepSeek (Responses API).
     *
     * Las imágenes viajan como data URL. Los PDF se suben a la Files API con
     * rich_layout_recognition para que el modelo vea también las figuras; el
     * archivo se borra al terminar. Los Word ya llegan como texto extraído.
     *
     * @param  array<string, string>|null  $document
     * @return array{text: string, model: string, prompt_tokens: int, completion_tokens: int}
     */
    private function sendDeepSeek(string $prompt, ?array $document, string $fileName): array
    {
        $key = IaSettings::deepSeekApiKey();

        if ($key === null) {
            throw new RuntimeException('Falta configurar la API Key de DeepSeek en el parámetro IA-00021 del sistema.');
        }

        $baseUrl = IaSettings::deepSeekBaseUrl();
        $model = IaSettings::deepSeekVisionModel();
        $fileId = null;
        $content = [
            ['type' => 'input_text', 'text' => $prompt],
        ];

        try {
            if ($document !== null) {
                if ($document['kind'] === 'pdf') {
                    $fileId = $this->uploadDeepSeekDocument($key, $baseUrl, $document['data'], $fileName);
                    $content[] = ['type' => 'input_file', 'file_id' => $fileId];
                } else {
                    $dataUrl = 'data:' . $document['mime'] . ';base64,' . $document['data'];
                    $content[] = ['type' => 'input_image', 'image_url' => $dataUrl, 'detail' => 'original'];
                }
            }

            $response = Http::withToken($key)
                ->baseUrl($baseUrl)
                ->timeout(max(180, (int) config('ai.deepseek.timeout', 120)))
                ->acceptJson()
                ->post('/responses', [
                    'model' => $model,
                    'input' => [
                        [
                            'role' => 'user',
                            'content' => $content,
                        ],
                    ],
                    // DeepSeek es modelo de razonamiento y gasta tokens de
                    // pensamiento dentro de max_output_tokens. Con 1200 se
                    // quedaba sin espacio para la lectura. Se deja margen y
                    // un razonamiento corto para responder más rápido.
                    'max_output_tokens' => max(8000, IaSettings::maxOutputTokens()),
                    'reasoning' => ['effort' => 'low'],
                    'temperature' => 0.2,
                ]);

            if (! $response->successful()) {
                $detail = $response->json('error.message') ?: 'sin detalle';

                throw new RuntimeException('DeepSeek no pudo analizar el examen (' . $response->status() . '): ' . $detail);
            }

            $data = (array) $response->json();
            $usage = (array) ($data['usage'] ?? []);
            $text = $this->openAiText($data);

            // Respuesta cortada por el límite de tokens (todo se gastó en razonamiento).
            if (($data['status'] ?? '') === 'incomplete') {
                throw new RuntimeException('DeepSeek no terminó la lectura del examen porque agotó el límite de tokens. Intenta de nuevo.');
            }

            if ($text === '') {
                throw new RuntimeException('DeepSeek no devolvió una lectura del examen. Intenta de nuevo.');
            }

            return [
                'text' => $text,
                'model' => (string) ($data['model'] ?? $model),
                'prompt_tokens' => max(0, (int) ($usage['input_tokens'] ?? 0)),
                'completion_tokens' => max(0, (int) ($usage['output_tokens'] ?? 0)),
            ];
        } finally {
            if ($fileId !== null) {
                $this->deleteDeepSeekFile($key, $baseUrl, $fileId);
            }
        }
    }

    /**
     * Sube un PDF a la Files API de DeepSeek y devuelve su file_id.
     */
    private function uploadDeepSeekDocument(string $key, string $baseUrl, string $base64, string $fileName): string
    {
        $binary = base64_decode($base64, true);

        if ($binary === false || $binary === '') {
            throw new RuntimeException('No se pudo preparar el PDF para DeepSeek. Súbelo de nuevo.');
        }

        $response = Http::withToken($key)
            ->timeout(300)
            ->acceptJson()
            ->attach('file', $binary, $fileName)
            ->post($baseUrl . '/files', ['purpose' => 'rich_layout_recognition']);

        if (! $response->successful()) {
            $detail = $response->json('error.message') ?: 'sin detalle';

            throw new RuntimeException('DeepSeek no pudo leer el documento (' . $response->status() . '): ' . $detail);
        }

        $fileId = trim((string) ($response->json('id') ?? ''));

        if ($fileId === '') {
            throw new RuntimeException('DeepSeek no devolvió el identificador del documento. Intenta de nuevo.');
        }

        return $fileId;
    }

    /**
     * Borra el documento temporal de DeepSeek. Un fallo no rompe la lectura.
     */
    private function deleteDeepSeekFile(string $key, string $baseUrl, string $fileId): void
    {
        try {
            Http::withToken($key)
                ->timeout(30)
                ->delete($baseUrl . '/files/' . rawurlencode($fileId));
        } catch (Throwable $exception) {
            Log::warning('DeepSeek: no se pudo borrar el archivo temporal: ' . $exception->getMessage());
        }
    }

    /**
     * Texto de la respuesta de la Responses API de OpenAI o DeepSeek.
     *
     * @param  array<string, mixed>  $data
     */
    private function openAiText(array $data): string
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
     * Texto de un archivo Word .docx (word/document.xml).
     */
    private function wordText(string $binary): ?string
    {
        $temp = tempnam(sys_get_temp_dir(), 'heal_docx_');

        if ($temp === false) {
            return null;
        }

        file_put_contents($temp, $binary);
        $zip = new ZipArchive();

        if ($zip->open($temp) !== true) {
            @unlink($temp);

            return null;
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($temp);

        if ($xml === false || $xml === '') {
            return null;
        }

        // Cada párrafo en una línea y sin etiquetas: texto plano para la IA.
        $text = preg_replace('/<w:p[^>]*>/u', "\n", $xml) ?? $xml;
        $text = strip_tags($text);

        return trim(html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8'));
    }

    /**
     * Suma el consumo a las estadísticas de IA, como módulo Salud. Nunca
     * rompe la respuesta al doctor.
     */
    private function recordUsage(
        int|string|null $userId,
        string $provider,
        string $model,
        int $promptTokens,
        int $completionTokens
    ): void {
        try {
            app(AiUsageRecorder::class)->recordTokens(
                $userId,
                $provider,
                $model,
                $promptTokens,
                $completionTokens,
                'heal:atencion:examen',
                'ok',
                null,
                null,
                null,
                AiPricing::cost($provider, $model, $promptTokens, $completionTokens),
                'health'
            );
        } catch (Throwable $exception) {
            Log::warning('Salud: no se pudo registrar el consumo del examen: ' . $exception->getMessage());
        }
    }
}
