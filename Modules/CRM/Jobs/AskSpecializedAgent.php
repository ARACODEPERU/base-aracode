<?php

namespace Modules\CRM\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\Academic\Services\CourseAuthoringService;
use Modules\Academic\Services\OpenAiAssistantService;
use Modules\Ai\Entities\AiAgent;
use Modules\Ai\Entities\AiAgentQuery;
use Modules\Ai\Services\AiUsageRecorder;
use Modules\Ai\Support\AiPricing;
use Modules\CRM\Entities\CrmConversation;
use Modules\CRM\Entities\CrmMessage;
use Modules\CRM\Http\Controllers\CrmIaController;
use Throwable;

/**
 * Consulta a un agente especializado en segundo plano.
 *
 * El agente puede tardar varios minutos. Por eso la consulta va en cola: el
 * alumno puede cerrar la ventana y la respuesta se guarda igual en la
 * conversación. Al volver a abrir el chat, el mensaje ya está ahí.
 */
class AskSpecializedAgent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Una sola ejecución: un reintento duplicaría la respuesta. */
    public int $tries = 1;

    /** El agente puede tardar hasta 7 minutos; se deja margen. */
    public int $timeout = 900;

    public bool $failOnTimeout = true;

    public function __construct(
        public int $messageId,
        public int $agentId,
        public int $userId,
        public string $question
    ) {
        // Cola propia: una consulta puede tardar hasta 7 minutos y no debe
        // frenar los correos ni los demás trabajos de `default`.
        $this->onQueue('agents');
    }

    public function handle(): void
    {
        $agent = AiAgent::with('person')->find($this->agentId);

        if (! $agent || ! $agent->person_id) {
            Log::warning('AskSpecializedAgent: agente no encontrado o sin persona.', ['agent_id' => $this->agentId]);

            return;
        }

        $agentId = $agent->agentId();

        if ($agentId === null) {
            $this->saveAnswer(
                $agent,
                'El ' . $agent->name . ' todavía no está configurado. Pide al administrador que registre su ID en el parámetro ' . $agent->agent_id_parameter . '.',
                [],
                'error',
                'Falta el ID del agente en el parámetro ' . $agent->agent_id_parameter
            );

            return;
        }

        try {
            $result = app(OpenAiAssistantService::class)->sendPromptWithAgentCredentials(
                $this->userId,
                $this->question,
                $agentId,
                $agent->apiKey()
            );

            $this->saveAnswer($agent, $result['text'], $result['usage'] ?? []);
        } catch (Throwable $exception) {
            Log::error('AskSpecializedAgent: ' . $exception->getMessage(), [
                'agent_id' => $this->agentId,
                'message_id' => $this->messageId,
            ]);

            $this->saveAnswer(
                $agent,
                'El ' . $agent->name . ' no pudo responder en este momento. Intenta de nuevo en unos minutos.',
                [],
                'error',
                $exception->getMessage()
            );
        }
    }

    /**
     * El trabajo murió (tiempo agotado o worker detenido). Se guarda un aviso
     * para que el alumno no quede esperando una respuesta que no llegará.
     */
    public function failed(?Throwable $exception): void
    {
        $agent = AiAgent::find($this->agentId);

        if (! $agent) {
            return;
        }

        $this->saveAnswer(
            $agent,
            'El ' . $agent->name . ' no pudo responder en este momento. Intenta de nuevo en unos minutos.',
            [],
            'error',
            $exception?->getMessage()
        );
    }

    /**
     * Guarda la respuesta como mensaje del agente, la envía por socket y deja
     * el registro de la consulta en el historial de IA.
     *
     * @param  array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int}  $usage
     */
    private function saveAnswer(AiAgent $agent, string $text, array $usage = [], string $status = 'ok', ?string $error = null): void
    {
        $question = CrmMessage::find($this->messageId);

        if (! $question) {
            return;
        }

        $this->recordQuery($agent, $text, $usage, $status, $error);

        $message = CrmMessage::create([
            'conversation_id' => $question->conversation_id,
            'person_id' => $agent->person_id,
            'content' => $this->messageContent($text),
            'type' => 'text',
            'answer_ai' => true,
        ]);

        CrmConversation::where('id', $question->conversation_id)->update(['new_message' => true]);

        $studentUserId = User::where('person_id', $question->person_id)->value('id');

        if ($studentUserId) {
            app(CrmIaController::class)->broadcastSend([$studentUserId], $message, $agent->person_id);
        }
    }

    /**
     * El agente puede responder con HTML (tablas, listas, negritas). Se guarda
     * como HTML limpio porque el chat lo muestra con v-html. Si la respuesta
     * viene sin etiquetas, se escapa y se convierten los saltos de línea.
     */
    private function messageContent(string $text): string
    {
        $text = trim($text);

        if ($text === strip_tags($text)) {
            return nl2br(e($text));
        }

        return CourseAuthoringService::sanitizeHtml($text);
    }

    /**
     * Registra la consulta en `ai_agent_queries` y en el consumo general de IA.
     * El costo sale de la tarifa del agente en IA → Precios (0 si no se editó).
     *
     * @param  array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int}  $usage
     */
    private function recordQuery(AiAgent $agent, string $answer, array $usage, string $status, ?string $error): void
    {
        $promptTokens = (int) ($usage['prompt_tokens'] ?? 0);
        $completionTokens = (int) ($usage['completion_tokens'] ?? 0);
        $totalTokens = (int) ($usage['total_tokens'] ?? 0);
        $totalTokens = $totalTokens > 0 ? $totalTokens : $promptTokens + $completionTokens;
        $cost = AiPricing::cost('openai', $agent->name, $promptTokens, $completionTokens);
        $saleCost = AiPricing::saleCost('openai', $agent->name, $promptTokens, $completionTokens);

        try {
            if (Schema::hasTable('ai_agent_queries')) {
                AiAgentQuery::create([
                    'user_id' => $this->userId,
                    'ai_agent_id' => $agent->id,
                    'agent_name' => $agent->name,
                    'question' => $this->question,
                    'answer' => $answer,
                    'prompt_tokens' => $promptTokens,
                    'completion_tokens' => $completionTokens,
                    'total_tokens' => $totalTokens,
                    'cost_usd' => $cost,
                    'sale_cost_usd' => $saleCost,
                    'status' => $status,
                    'error' => $error,
                ]);
            }

            app(AiUsageRecorder::class)->recordTokens(
                $this->userId,
                'openai',
                $agent->name,
                $promptTokens,
                $completionTokens,
                'crm:chat:agente',
                $status === 'ok' ? 'ok' : 'error',
                $error,
                $this->question,
                $totalTokens,
                $cost,
                'crm',
                $agent->name
            );
        } catch (Throwable $exception) {
            Log::warning('AskSpecializedAgent: no se pudo registrar la consulta: ' . $exception->getMessage());
        }
    }
}
