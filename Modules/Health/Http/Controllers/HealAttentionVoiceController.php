<?php

namespace Modules\Health\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Ai\Services\AiManager;
use Modules\Health\Services\AttentionVoiceService;
use RuntimeException;
use Throwable;

/**
 * Dictado por voz de la atención.
 *
 * El navegador envía el audio grabado y aquí se transcribe y se ordena en
 * campos. No se escribe en la base: el formulario recibe los datos y el doctor
 * los revisa antes de guardar.
 */
class HealAttentionVoiceController extends Controller
{
    public function fill(Request $request, AttentionVoiceService $service, AiManager $ai): JsonResponse
    {
        $validated = $request->validate([
            'audio' => ['required', 'file', 'max:25600'],
            'service_type' => ['nullable', 'string', 'max:60'],
            'patient_name' => ['nullable', 'string', 'max:200'],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:600'],
        ]);

        try {
            // Respeta el presupuesto y el límite diario del módulo de IA.
            $ai->assertWithinLimits((int) Auth::id());

            $result = $service->fill(
                $request->file('audio'),
                [
                    'service_type' => $validated['service_type'] ?? null,
                    'patient_name' => $validated['patient_name'] ?? null,
                    'audio_seconds' => $validated['seconds'] ?? null,
                ],
                // El consumo queda a nombre del usuario que dictó.
                Auth::id()
            );
        } catch (RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo procesar el dictado. Intenta de nuevo.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'transcript' => $result['transcript'],
            'fields' => $result['fields'],
        ]);
    }
}
