<?php

namespace Modules\CRM\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Academic\Entities\AcaStudent;
use Modules\Academic\Services\SpecializedAgentsAccess;
use Modules\Ai\Entities\AiAgent;
use Modules\CRM\Entities\CrmMessage;
use Modules\CRM\Entities\CrmParticipant;
use Modules\CRM\Jobs\AskSpecializedAgent;

/**
 * Chat del alumno con los agentes especializados.
 *
 * El mensaje se guarda y la consulta va a la cola. La respuesta llega por
 * socket y también queda guardada: si el alumno cierra la ventana, la ve al
 * volver a entrar.
 */
class CrmAgentChatController extends Controller
{
    public function send(Request $request)
    {
        $this->validate($request, [
            'conversationId' => 'required',
            'agentPersonId' => 'required|integer',
            'text' => 'required|string|max:5000',
        ]);

        $student = AcaStudent::where('person_id', Auth::user()->person_id)->first();

        if (! SpecializedAgentsAccess::forStudent($student)) {
            return response()->json([
                'success' => false,
                'message' => 'Tu suscripción no incluye consultas a los agentes especializados.',
            ], 403);
        }

        $agent = AiAgent::query()
            ->where('person_id', (int) $request->get('agentPersonId'))
            ->where('active', true)
            ->first();

        if (! $agent) {
            return response()->json([
                'success' => false,
                'message' => 'El agente no está disponible.',
            ], 404);
        }

        $conversationId = $request->get('conversationId');

        $isParticipant = CrmParticipant::query()
            ->where('conversation_id', $conversationId)
            ->where('person_id', Auth::user()->person_id)
            ->exists();
        $agentIsInConversation = CrmParticipant::query()
            ->where('conversation_id', $conversationId)
            ->where('person_id', $agent->person_id)
            ->exists();

        if (! $isParticipant || ! $agentIsInConversation) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes acceso a esta conversación.',
            ], 403);
        }

        $message = CrmMessage::create([
            'conversation_id' => $conversationId,
            'person_id' => Auth::user()->person_id,
            'content' => $request->get('text'),
            'type' => 'text',
            'answer_ai' => false,
        ]);

        AskSpecializedAgent::dispatch(
            $message->id,
            $agent->id,
            (int) Auth::id(),
            (string) $request->get('text')
        );

        return response()->json([
            'success' => true,
            'message' => $message,
        ], 201);
    }

    /**
     * Mensajes nuevos de la conversación. El chat los pide mientras espera,
     * por si el socket no está disponible.
     */
    public function messages(Request $request)
    {
        $this->validate($request, [
            'conversationId' => 'required',
            'afterId' => 'nullable|integer',
        ]);

        $student = AcaStudent::where('person_id', Auth::user()->person_id)->first();

        if (! SpecializedAgentsAccess::forStudent($student)) {
            return response()->json(['success' => false, 'messages' => []], 403);
        }

        $conversationId = $request->get('conversationId');

        $isParticipant = CrmParticipant::query()
            ->where('conversation_id', $conversationId)
            ->where('person_id', Auth::user()->person_id)
            ->exists();
        $hasActiveAgent = CrmParticipant::query()
            ->where('conversation_id', $conversationId)
            ->whereIn('person_id', AiAgent::query()->where('active', true)->select('person_id'))
            ->exists();

        if (! $isParticipant || ! $hasActiveAgent) {
            return response()->json(['success' => false, 'messages' => []], 403);
        }

        $messages = CrmMessage::query()
            ->where('conversation_id', $conversationId)
            ->when($request->filled('afterId'), fn ($query) => $query->where('id', '>', (int) $request->get('afterId')))
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->each(fn (CrmMessage $message) => $message->makeHidden('sent_by_user_id'));

        return response()->json([
            'success' => true,
            'messages' => $messages,
        ]);
    }
}
