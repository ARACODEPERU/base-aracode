<?php

namespace Modules\Health\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Modules\Ai\Services\AiManager;
use Modules\Health\Entities\HealPatient;
use Modules\Health\Services\AttentionExamAiService;
use RuntimeException;
use Throwable;

/**
 * Archivo y lectura con IA de un examen complementario.
 *
 * El archivo se sube antes de guardar la atención: así el doctor puede pedir
 * el análisis y revisarlo. El resultado se guarda junto con el examen cuando
 * se guarda la atención.
 */
class HealAttentionExamAiController extends Controller
{
    /**
     * Sube el archivo del estudio (imagen, PDF o Word).
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx'],
        ], [
            'file.mimes' => 'El archivo debe ser una imagen (JPG, PNG, WEBP o GIF), un PDF o un Word (.doc o .docx).',
            'file.max' => 'El archivo no debe pasar de 10 MB.',
        ]);

        $file = $request->file('file');
        $path = $file->store('health/exams', 'public');

        if ($path === false) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo guardar el archivo. Intenta de nuevo.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'url' => asset('storage/' . $path),
        ]);
    }

    /**
     * Analiza el archivo con la IA elegida en el sistema.
     */
    public function analyze(Request $request, AttentionExamAiService $service, AiManager $ai): JsonResponse
    {
        $validated = $request->validate([
            'file_path' => ['required', 'string', 'max:255'],
            'file_name' => ['nullable', 'string', 'max:255'],
            'exam_type' => ['nullable', 'string', 'max:60'],
            'name' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'patient_id' => ['nullable', 'exists:heal_patients,id'],
        ]);

        // Solo archivos del módulo Salud: no se acepta cualquier ruta.
        if (! str_starts_with($validated['file_path'], 'health/exams/')) {
            return response()->json([
                'success' => false,
                'message' => 'El archivo indicado no pertenece a los exámenes de Salud.',
            ], 422);
        }

        if (! Storage::disk('public')->exists($validated['file_path'])) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró el archivo subido. Súbelo de nuevo.',
            ], 422);
        }

        $paciente = null;

        if (! empty($validated['patient_id'])) {
            $paciente = HealPatient::with('person')->find($validated['patient_id']);
        }

        $persona = $paciente?->person;

        $contexto = [
            'file_path' => $validated['file_path'],
            'file_name' => $validated['file_name'] ?? null,
            'exam_type' => $validated['exam_type'] ?? null,
            'name' => $validated['name'] ?? null,
            'description' => $validated['description'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'patient_age' => $this->ageLabel($persona?->birthdate),
            'patient_gender' => $this->genderLabel($persona?->gender),
        ];

        try {
            // Respeta el presupuesto y el límite diario del módulo de IA.
            $ai->assertWithinLimits((int) Auth::id());

            $result = $service->analyze($contexto, Auth::id());
        } catch (RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo analizar el examen. Intenta de nuevo.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            ...$result,
        ]);
    }

    /**
     * Edad en años y meses, igual que en el resumen del paciente.
     */
    private function ageLabel(?string $birthdate): ?string
    {
        if (! $birthdate) {
            return null;
        }

        $birth = Carbon::parse($birthdate)->startOfDay();
        $today = now()->startOfDay();

        if ($birth->greaterThan($today)) {
            return null;
        }

        $years = (int) $birth->diffInYears($today);
        $months = (int) $birth->copy()->addYears($years)->diffInMonths($today);

        return "{$years} años {$months} meses";
    }

    /**
     * Sexo en texto: el sistema guarda M o F.
     */
    private function genderLabel(?string $gender): ?string
    {
        return match (mb_strtoupper(trim((string) $gender))) {
            'M' => 'masculino',
            'F' => 'femenino',
            default => null,
        };
    }
}
