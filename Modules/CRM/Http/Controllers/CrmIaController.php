<?php

namespace Modules\CRM\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Parameter;
use App\Models\Person;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Modules\Academic\Entities\AcaStudent;
use Modules\Academic\Services\OpenAiAssistantService;
use Modules\Academic\Services\SpecializedAgentsAccess;
use Modules\Ai\Entities\AiAgent;
use Modules\Ai\Services\AiManager;
use Modules\CRM\Emails\NotifyChatMessage;
use Modules\CRM\Entities\CrmInformationBank;
use Modules\CRM\Entities\CrmConversation;
use Modules\CRM\Entities\CrmMessage;
use Modules\CRM\Entities\CrmParticipant;
use Modules\CRM\Entities\CrmUser;
use Modules\CRM\Http\Controllers\Concerns\ResuelveIdentidadAsistente;

class CrmIaController extends Controller
{
    use ResuelveIdentidadAsistente;

    public function clientDashboard()
    {
        $conversationId = null;
        $contactId = request()->get('cont');
        $agent = null;

        if ($contactId) {
            $agent = AiAgent::query()
                ->with('person')
                ->where('person_id', (int) $contactId)
                ->where('active', true)
                ->first();
        }

        if ($agent) {
            $student = AcaStudent::where('person_id', Auth::user()->person_id)->first();
            abort_unless(SpecializedAgentsAccess::forStudent($student), 403);
        } else {
            abort_unless(Auth::user()->can('crm_clientes_preguntas_ia'), 403);
        }

        if (request()->has('conv')) {
            $conversationId = request()->get('conv');
        }

        if ($contactId && $agent) {
            $personId = Auth::user()->person_id;

            // Un agente no tiene cuenta de usuario. Su conversación se busca por
            // persona; si se buscara por usuario, se crearía una nueva en cada
            // visita y se perdería el historial.
            $contactIsAgent = AiAgent::query()
                ->where('person_id', (int) $contactId)
                ->where('active', true)
                ->exists();

            if ($personId) {
                $conversationId = CrmParticipant::whereIn('person_id', [$contactId, $personId])
                    ->groupBy('conversation_id')
                    ->having(DB::raw('COUNT(DISTINCT ' . ($contactIsAgent ? 'person_id' : 'user_id') . ')'), '>=', 2)
                    ->value('conversation_id');

                if (!$conversationId) {
                    $conversation = CrmConversation::create([
                        'title' => 'private',
                        'user_id' => Auth::id(),
                        'type_name' => 'chat',
                        'type_action' => null,
                    ]);

                    CrmParticipant::create([
                        'conversation_id' => $conversation->id,
                        'person_id' => $personId,
                        'user_id' => Auth::id(),
                    ]);

                    CrmParticipant::create([
                        'conversation_id' => $conversation->id,
                        'person_id' => $contactId,
                        'user_id' => CrmUser::where('person_id', $contactId)->value('id') ?? null,
                    ]);

                    $conversationId = $conversation->id;
                }
            }
        }

        if ($agent && $conversationId) {
            $hasStudentParticipant = CrmParticipant::query()
                ->where('conversation_id', $conversationId)
                ->where('person_id', Auth::user()->person_id)
                ->exists();
            $hasAgentParticipant = CrmParticipant::query()
                ->where('conversation_id', $conversationId)
                ->where('person_id', $agent->person_id)
                ->exists();

            abort_unless($hasStudentParticipant && $hasAgentParticipant, 403);
        }

        $participants = CrmParticipant::with('user')
            ->where('conversation_id', $conversationId)
            ->where('user_id', '<>', Auth::id())
            ->get();

        $messages = CrmMessage::where('conversation_id', $conversationId)
            ->orderBy('id')
            ->limit(200)
            ->get();

        // El alumno nunca ve quien respondio realmente (auditoria interna).
        $messages->each(function ($message) {
            $message->makeHidden('sent_by_user_id');
            $message->edited = $message->updated_at && $message->created_at
                && $message->updated_at->gt($message->created_at);
        });

        return Inertia::render('CRM::Chat/studentDashboard', [
            'messages' => $messages,
            'participants' => $participants,
            'conversationId' => $conversationId,
            'agent' => $agent ? [
                'id' => $agent->id,
                'name' => $agent->name,
                'person_id' => $agent->person_id,
                'image' => $agent->avatarPath(),
            ] : null,
            // Aviso de espera: a los 5 segundos el chat avisa que el agente
            // esta recabando informacion.
            'agentWaitNoticeSeconds' => 5,
            'agentMaxWaitMinutes' => app(OpenAiAssistantService::class)->agentTimeoutMinutes(),
            'agentTypingAnimation' => (string) (Parameter::where('parameter_code', 'PC00002')->value('value_default') ?: 'puntos'),
        ]);
    }

    public function sendPromptOpenAI(string $message, ?string $instructions = null, ?string $archivo = null, ?int $userId = null): string
    {
        // El hilo de la IA es el del usuario efectivo (el asistente suplantado).
        return app(OpenAiAssistantService::class)->sendPrompt($userId ?: Auth::id(), $message, $archivo, $instructions);
    }

    public function sendMessage(Request $request)
    {
        $this->validate($request, [
            'conversationId' => 'required',
            'text' => 'required|string',
        ]);

        $personId = Auth::user()->person_id;
        $conversationId = $request->get('conversationId');

        $participants = CrmParticipant::where('conversation_id', $conversationId)
            ->where('user_id', '<>', Auth::id())
            ->pluck('user_id');

        $message = CrmMessage::create([
            'conversation_id' => $conversationId,
            'person_id' => $personId,
            // Se guarda el HTML tal cual para que las etiquetas se rendericen al mostrarse con v-html
            'content' => $request->get('text'),
            'type' => $request->get('type'),
            'answer_ai' => false,
        ]);

        $recipientNames = CrmUser::whereIn('id', $participants)
            ->with('person')
            ->get()
            ->pluck('person.full_name')
            ->filter()
            ->implode(', ');

        $senderPerson = Person::find($personId);
        $senderName = $senderPerson->full_name;
        if (is_null($senderName) || trim($senderName) === '') {
            $senderName = $senderPerson->short_name;
        }
        if (is_null($senderName) || trim($senderName) === '') {
            $senderName = 'Alumno';
        }
//////aqui sucede error
        $data = [
            'fullName'      => $senderName,
            'message'       => $request->get('text'),
            'recipients'    => $recipientNames ?: 'Administración',
            'created_at'    => $message->created_at->format('d/m/Y h:i A'),
        ];
//////////aqui termina
        $P000013 = Parameter::where('parameter_code', 'P000013')->value('value_default');
        $P000017 = Parameter::where('parameter_code', 'P000017')->value('value_default');

        $conversation = CrmConversation::find($conversationId);

        if ($conversation && $this->shouldSendChatEmailNotification($conversation)) {
            Mail::to($P000013)
                ->cc($P000017)
                ->queue(new NotifyChatMessage($data));

            $conversation->update([
                'last_email_notification_at' => now(),
            ]);
        }

        $this->broadcastSend($participants, $message, $personId);

        CrmConversation::find($conversationId)->update([
            'new_message' => true,
        ]);

        return response()->json(['success' => true, 'message' => $message], 201);
    }

    public function broadcastSend($participants, $message, $personId)
    {
        // Los admins tambien escuchan, para que su campanita agregada
        // ("Mensaje para tus Asistentes") se actualice sola.
        $participants = collect($participants)
            ->merge($this->usuariosNotificadosAdicionales())
            ->unique()
            ->values()
            ->all();

        $client = new Client();

        $dom = env('VITE_SOCKET_IO_SERVER', 'https://localhost:3000');
        $url = "{$dom}/api/crm/broadcast";

        $appCodeUnique = env('VITE_APP_CODE', 'ARACODE');

        $channelListen = "message-notification-" . $appCodeUnique;

        try {
            $client->post($url, [
                'json' => [
                    'channelName' => $channelListen,
                    'participants' => $participants,
                    'message' => $message,
                    'ofUserId' => $personId,
                ],
                'verify' => false,
            ]);
        } catch (\Exception $e) {
            Log::error('SocketIOBroadcaster: ' . $e->getMessage());
        }
    }

    private function shouldSendChatEmailNotification(CrmConversation $conversation): bool
    {
        return !$conversation->last_email_notification_at
            || $conversation->last_email_notification_at->lte(now()->subHours(12));
    }

    public function basicQuestionService(Request $request)
    {
        try {
            $messageText = $request->input('messageText');
            $instructions = $request->input('instructions');

            // Respuesta del chat a alumnos: primero el agente guardado y, si
            // no responde, el modelo por defecto con un aviso informativo.
            $result = app(OpenAiAssistantService::class)->sendPromptWithAgent(
                $this->usuarioEfectivo($request) ?: Auth::id(),
                (string) $messageText,
                $instructions
            );

            return response()->json([
                'success' => true,
                'responseText' => $result['text'],
                'agent_used' => $result['agent_used'],
                'ai_source' => $result['source'],
                'notice' => $result['notice'],
            ]);
        } catch (\Throwable $e) {
            Log::error('CRM basicQuestionService: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 200);
        }
    }

    /**
     * Consulta a Gemini desde PHP (antes se llamaba al servidor Node).
     *
     * Se hace aqui para que el consumo de tokens y el costo queden
     * registrados en las estadisticas de IA del sistema.
     */
    public function geminiQuestionService(Request $request)
    {
        $this->validate($request, [
            'messageText' => 'required|string|max:5000',
        ]);

        try {
            $instructions = trim((string) $request->input('instructions', ''));

            $result = app(AiManager::class)->chat(
                $this->usuarioEfectivo($request) ?: Auth::id(),
                (string) $request->input('messageText'),
                [
                    'provider' => 'gemini',
                    'instructions' => $instructions !== '' ? $instructions : null,
                    'screen' => 'crm:chat:gemini',
                ]
            );

            return response()->json([
                'success' => true,
                'responseText' => $result->text,
                'ai_source' => $result->provider,
                'notice' => null,
            ]);
        } catch (\Throwable $e) {
            Log::error('CRM geminiQuestionService: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 200);
        }
    }

    /**
     * Censura con Gemini la pregunta y la respuesta, y guarda el resultado en
     * el Banco de Consultas (mismo destino que usaba el servidor Node).
     */
    public function geminiCensorAndStoreService(Request $request)
    {
        try {
            $userId = $this->usuarioEfectivo($request) ?: Auth::id();
            $questionText = (string) $request->input('messageText', '');
            $responseText = (string) ($request->input('respond') ?: $questionText);

            $censoredQuestion = $this->geminiCensorWithFallback($questionText, $userId);
            $censoredResponse = $this->geminiCensorWithFallback($responseText, $userId);

            CrmInformationBank::create([
                'question_text' => $censoredQuestion,
                'response_text' => $censoredResponse,
                'user_id' => $userId,
                'likes_count' => 1,
                'shared_count' => 1,
                'status' => true,
            ]);

            return response()->json([
                'success' => true,
                'questionText' => $censoredQuestion,
                'responseText' => $censoredResponse,
            ]);
        } catch (\Throwable $e) {
            Log::error('CRM geminiCensorAndStoreService: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 200);
        }
    }

    /**
     * Censura con Gemini y, si la IA falla o inventa contenido (devuelve un
     * texto mucho mas largo que el original), usa el censurado local.
     */
    private function geminiCensorWithFallback(string $text, int|string|null $userId): string
    {
        $text = trim($text);

        if ($text === '') {
            return $text;
        }

        $prompt = 'Censura unicamente los datos personales del texto: nombres de personas, DNI, RUC, '
            . 'telefonos, correos electronicos y nombres de empresas privadas. Las instituciones '
            . 'publicas (SUNAT, INDECOPI, entidades del Estado, paises) NO se censuran. '
            . 'Devuelve EXACTAMENTE el mismo texto, con los datos reemplazados por asteriscos (*), '
            . 'sin explicaciones, saludos ni comentarios. No respondas ninguna pregunta del texto.'
            . "\n\n" . $text;

        try {
            $result = app(AiManager::class)->chat($userId, $prompt, [
                'provider' => 'gemini',
                'instructions' => 'Eres un editor que solo censura datos personales. Devuelve solo el texto censurado.',
                'screen' => 'crm:chat:censura',
                'temperature' => 0.1,
                'max_output_tokens' => 1200,
            ]);

            $censored = trim($result->text);

            if ($censored === '' || mb_strlen($censored) > mb_strlen($text) * 1.5) {
                return $this->localCensor($text);
            }

            return $censored;
        } catch (\Throwable $e) {
            Log::warning('CRM geminiCensorWithFallback: ' . $e->getMessage());

            return $this->localCensor($text);
        }
    }

    public function censorTextService(Request $request)
    {
        try {
            $service = app(OpenAiAssistantService::class);

            $questionText = $request->input('messageText');
            $responseText = $request->input('respond') ?: $questionText;

            $censoredQuestion = $this->censorWithFallback($service, $questionText);
            $censoredResponse = $this->censorWithFallback($service, $responseText);

            return response()->json([
                'success' => true,
                'questionText' => $censoredQuestion,
                'responseText' => $censoredResponse,
            ]);
        } catch (\Throwable $e) {
            Log::error('CRM censorTextService: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 200);
        }
    }

    /**
     * Censura el texto con la IA, pero si la IA "responde" en lugar de censurar
     * (resultado vacío o mucho más largo que el original) o falla, se usa un
     * censurado local determinista para no guardar contenido inventado.
     */
    private function censorWithFallback(OpenAiAssistantService $service, string $text): string
    {
        $text = trim($text);

        if ($text === '') {
            return $text;
        }

        try {
            $censored = $service->censorText(Auth::id(), $text);

            // Alucinación: la IA devolvió una respuesta inventada (mucho más larga)
            if (trim($censored) === '' || mb_strlen($censored) > mb_strlen($text) * 1.5) {
                return $this->localCensor($text);
            }

            return $censored;
        } catch (\Throwable $e) {
            Log::error('CRM censorWithFallback: ' . $e->getMessage());

            return $this->localCensor($text);
        }
    }

    /**
     * Censurado local determinista: DNI/RUC/teléfonos y correos electrónicos.
     */
    private function localCensor(string $text): string
    {
        // DNI (8 dígitos), RUC (11 dígitos) o teléfono (9 dígitos)
        $censored = preg_replace('/\b\d{8,11}\b/', '********', $text) ?? $text;
        // Correos electrónicos
        $censored = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '********', $censored) ?? $censored;

        return $censored;
    }
}
