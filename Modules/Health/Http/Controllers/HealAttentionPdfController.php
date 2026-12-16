<?php

namespace Modules\Health\Http\Controllers;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Health\Entities\HealAttention;
use Modules\Health\Entities\HealSetting;
use Modules\Health\Support\HealthAudit;

class HealAttentionPdfController extends Controller
{
    public function download(int $id)
    {
        $attention = HealAttention::with([
            'patient.person',
            'doctor.person',
            'doctor.user',
            'history',
            'exams',
            'treatments',
            'cie10',
            'diagnoses',
        ])->findOrFail($id);

        // Consultar un documento clínico deja rastro auditable.
        $this->registrarConsulta($attention, 'pdf_atencion');

        $settings = HealSetting::first();
        $extra = $settings?->settings ?? [];

        $logoPath = $settings?->establishment_logo
            ? Storage::disk('public')->path($settings->establishment_logo)
            : null;

        $logoUrl = $logoPath && file_exists($logoPath)
            ? 'data:image/' . pathinfo($logoPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $vitalSigns = [];
        if ($attention->blood_pressure_systolic || $attention->blood_pressure_diastolic) {
            $vitalSigns['blood_pressure'] = ($attention->blood_pressure_systolic ?? '—') . '/' . ($attention->blood_pressure_diastolic ?? '—');
        }
        if ($attention->heart_rate) $vitalSigns['heart_rate'] = $attention->heart_rate . ' lpm';
        if ($attention->respiratory_rate) $vitalSigns['respiratory_rate'] = $attention->respiratory_rate . ' rpm';
        if ($attention->weight) $vitalSigns['weight'] = $attention->weight . ' kg';
        if ($attention->height) $vitalSigns['height'] = $attention->height . ' cm';
        if ($attention->body_mass_index) $vitalSigns['body_mass_index'] = $attention->body_mass_index . ' kg/m²';

        $diagnosis = collect();
        if ($attention->patient_story) $diagnosis->push("**Relato del paciente:**\n" . $attention->patient_story);
        if ($attention->diagnosis) $diagnosis->push("**Diagnóstico:**\n" . $attention->diagnosis);
        // Puede haber varios diagnósticos CIE10: se imprimen todos.
        if ($attention->diagnoses->isNotEmpty()) {
            foreach ($attention->diagnoses as $cie10Diagnosis) {
                $code = trim((string) $cie10Diagnosis->code);
                $description = trim((string) $cie10Diagnosis->description);
                $comment = trim((string) $cie10Diagnosis->comment);
                $line = ($code !== '' ? $code . ' - ' : '') . $description;

                if ($comment !== '') {
                    $line .= ' (' . $comment . ')';
                }

                $diagnosis->push("**CIE-10:** " . $line);
            }
        } elseif ($attention->cie10) {
            $diagnosis->push("**CIE-10:** " . $attention->cie10->cie10x . ' - ' . $attention->cie10->description);
        }

        $treatmentLines = collect();
        if ($attention->treatments) {
            foreach ($attention->treatments as $t) {
                $treatmentLines->push("- {$t->description}" . ($t->indications ? ": {$t->indications}" : ''));
            }
        }

        $observations = $attention->observations ?? $attention->evolution ?? null;

        // Exámenes complementarios: resultado, lectura de la IA y la imagen del
        // estudio si es una imagen guardada en el disco público.
        $examsPdf = [];

        foreach ($attention->exams as $exam) {
            if (empty($exam->name) && empty($exam->description) && empty($exam->result) && empty($exam->file_path) && empty($exam->ai_result)) {
                continue;
            }

            $imagen = null;
            $ruta = $exam->file_path ? Storage::disk('public')->path($exam->file_path) : null;
            $extension = $ruta ? strtolower((string) pathinfo($ruta, PATHINFO_EXTENSION)) : '';

            if ($ruta && is_file($ruta) && in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                $contenido = file_get_contents($ruta);

                if ($contenido !== false && strlen($contenido) <= 4 * 1024 * 1024) {
                    $mime = $extension === 'jpg' ? 'jpeg' : $extension;
                    $imagen = 'data:image/' . $mime . ';base64,' . base64_encode($contenido);
                }
            }

            $examsPdf[] = [
                'tipo' => ucfirst(str_replace('_', ' ', (string) ($exam->exam_type ?: 'otros'))),
                'nombre' => $exam->name,
                'descripcion' => $exam->description,
                'resultado' => $exam->result,
                'lectura_ia' => $exam->ai_result,
                'archivo' => $exam->file_name,
                'imagen' => $imagen,
            ];
        }

        $prescription = $extra['recipe_template'] ?? '';
        if ($attention->exams) {
            $examText = $attention->exams->pluck('name')->implode(', ');
            if ($examText) {
                $prescription .= "\n\nExámenes solicitados: {$examText}";
            }
        }

        $data = [
            'establishmentName' => $settings?->establishment_name ?? 'Mi Consultorio',
            'logoUrl' => $logoUrl,
            'ruc' => $extra['ruc'] ?? '',
            'address' => $settings?->address ?? '',
            'phone' => $settings?->phone ?? '',
            'email' => $settings?->notification_email ?? '',
            'primaryColor' => $extra['primary_color'] ?? '#4361ee',
            'printFooter' => $extra['print_footer'] ?? 'Documento generado por el sistema de gestión de salud.',
            'generatedAt' => Carbon::now()->format('d/m/Y H:i'),
            'patientName' => $attention->patient?->person?->full_name ?? '—',
            'patientDoc' => $this->documentoPaciente($attention),
            'doctorName' => $attention->doctor?->person?->full_name ?? '—',
            'doctorSpecialty' => $attention->doctor?->specialty ?? '—',
            'attentionDate' => $attention->attention_at?->format('d/m/Y H:i') ?? '—',
            'serviceType' => ucfirst(str_replace('_', ' ', $attention->service_type ?? 'General')),
            'signedAt' => $attention->signed_at?->format('d/m/Y H:i'),
            'vitalSigns' => !empty($vitalSigns) ? $vitalSigns : null,
            'diagnosis' => $diagnosis->count() ? $diagnosis->implode("\n\n") : null,
            'treatment' => $treatmentLines->count() ? $treatmentLines->implode("\n") : null,
            'observations' => $observations,
            'exams' => $examsPdf,
            'prescription' => $prescription ?: null,
            'prescriptionData' => $this->prescriptionData($attention, $settings, $extra, $logoUrl),
        ];

        $pdf = Pdf::loadView('health::pdf.attention', $data);
        $pdf->setPaper('A4', 'portrait');

        $fileName = 'atencion_' . $attention->id . '_' . now()->format('Ymd_His') . '.pdf';

        return $pdf->download($fileName);
    }

    public function prescription(Request $request, int $id)
    {
        $attention = HealAttention::with([
            'patient.person',
            'doctor.person',
            'treatments',
        ])->findOrFail($id);

        $this->registrarConsulta($attention, 'receta');

        $this->registrarConsulta($attention, 'receta');

        $settings = HealSetting::first();
        $extra = $settings?->settings ?? [];

        $logoPath = $settings?->establishment_logo
            ? Storage::disk('public')->path($settings->establishment_logo)
            : null;

        $logoUrl = $logoPath && file_exists($logoPath)
            ? 'data:image/' . pathinfo($logoPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        // Extract pharmacological treatments
        $pharmacologicalTreatments = [];
        if ($attention->treatments) {
            foreach ($attention->treatments as $t) {
                if ($t->treatment_type !== 'farmacologica') {
                    continue;
                }

                $pharmData = $t->pharmacological_data;

                $pharmacologicalTreatments[] = [
                    'active_ingredient' => $pharmData['active_ingredient'] ?? null,
                    'dosage' => $pharmData['dosage'] ?? null,
                    'frequency' => $pharmData['frequency'] ?? null,
                    'brand' => $pharmData['brand'] ?? null,
                    'administration_indications' => $pharmData['administration_indications'] ?? null,
                ];
            }
        }

        // Calculate patient age
        $patientAge = '—';
        if ($attention->patient?->person?->birthdate) {
            $birthDate = Carbon::parse($attention->patient->person->birthdate)->startOfDay();
            $today = now()->startOfDay();
            if ($birthDate->lessThanOrEqualTo($today)) {
                $years = (int) $birthDate->diffInYears($today);
                $months = (int) $birthDate->copy()->addYears($years)->diffInMonths($today);
                $patientAge = "{$years}a {$months}m";
            }
        }

        $data = [
            'establishmentName' => $settings?->establishment_name ?? 'Mi Consultorio',
            'logoUrl' => $logoUrl,
            'ruc' => $extra['ruc'] ?? '',
            'address' => $settings?->address ?? '',
            'phone' => $settings?->phone ?? '',
            'email' => $settings?->notification_email ?? '',
            'primaryColor' => $extra['primary_color'] ?? '#4361ee',
            'printFooter' => $extra['print_footer'] ?? 'Documento generado por el sistema de gestión de salud.',
            'generatedAt' => Carbon::now()->format('d/m/Y H:i'),
            'patientName' => $attention->patient?->person?->full_name ?? '—',
            'patientAge' => $patientAge,
            'doctorName' => $attention->doctor?->person?->full_name ?? '—',
            'doctorSpecialty' => $attention->doctor?->specialty ?? '—',
            'doctorTelephone' => $attention->doctor?->person?->telephone ?? null,
            'doctorAddress' => $attention->doctor?->person?->address ?? null,
            'colegiatura' => $attention->doctor?->colegiatura ?? null,
            'attentionDate' => $attention->attention_at?->format('d/m/Y') ?? '—',
            'pharmacologicalTreatments' => $pharmacologicalTreatments,
            'nonPharmacologicalIndications' => $attention->non_pharmacological_indications,
        ];

        $pdf = Pdf::loadView('health::pdf.prescription', $data);
        $pdf->setPaper('A4', 'portrait');

        $fileName = 'receta_' . $attention->id . '_' . now()->format('Ymd_His') . '.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }

    /**
     * Documento de identidad del paciente con el tipo real del catalogo.
     */
    private function documentoPaciente(HealAttention $attention): string
    {
        $persona = $attention->patient?->person;

        if (!$persona) {
            return '—';
        }

        $tipo = $persona->identityDocumentType?->description;
        $numero = $persona->number ?: '—';

        return $tipo ? $tipo . ': ' . $numero : $numero;
    }

    /**
     * Registra la consulta del documento clínico (categoría access).
     */
    private function registrarConsulta(HealAttention $attention, string $documento): void
    {
        HealthAudit::record('viewed', [
            'subject' => $attention,
            'patient_id' => (int) $attention->patient_id,
            'category' => HealthAudit::CATEGORY_ACCESS,
            'metadata' => [
                'documento' => $documento,
                'attention_id' => $attention->id,
                'subject_name' => 'Atención #' . $attention->id,
            ],
        ]);
    }

    private function prescriptionData(HealAttention $attention, ?HealSetting $settings, array $extra, ?string $logoUrl): array
    {
        $pharmacologicalTreatments = [];
        if ($attention->treatments) {
            foreach ($attention->treatments as $t) {
                if ($t->treatment_type !== 'farmacologica') {
                    continue;
                }

                $pharmData = $t->pharmacological_data;

                $pharmacologicalTreatments[] = [
                    'active_ingredient' => $pharmData['active_ingredient'] ?? null,
                    'dosage' => $pharmData['dosage'] ?? null,
                    'frequency' => $pharmData['frequency'] ?? null,
                    'brand' => $pharmData['brand'] ?? null,
                    'administration_indications' => $pharmData['administration_indications'] ?? null,
                ];
            }
        }

        $patientAge = '-';
        if ($attention->patient?->person?->birthdate) {
            $birthDate = Carbon::parse($attention->patient->person->birthdate)->startOfDay();
            $today = now()->startOfDay();
            if ($birthDate->lessThanOrEqualTo($today)) {
                $years = (int) $birthDate->diffInYears($today);
                $months = (int) $birthDate->copy()->addYears($years)->diffInMonths($today);
                $patientAge = "{$years}a {$months}m";
            }
        }

        return [
            'establishmentName' => $settings?->establishment_name ?? 'Mi Consultorio',
            'logoUrl' => $logoUrl,
            'ruc' => $extra['ruc'] ?? '',
            'address' => $settings?->address ?? '',
            'phone' => $settings?->phone ?? '',
            'email' => $settings?->notification_email ?? '',
            'primaryColor' => $extra['primary_color'] ?? '#4361ee',
            'printFooter' => $extra['print_footer'] ?? 'Documento generado por el sistema de gestion de salud.',
            'generatedAt' => Carbon::now()->format('d/m/Y H:i'),
            'patientName' => $attention->patient?->person?->full_name ?? '-',
            'patientAge' => $patientAge,
            'doctorName' => $attention->doctor?->person?->full_name ?? '-',
            'doctorSpecialty' => $attention->doctor?->specialty ?? '-',
            'doctorTelephone' => $attention->doctor?->person?->telephone ?? null,
            'doctorAddress' => $attention->doctor?->person?->address ?? null,
            'colegiatura' => $attention->doctor?->colegiatura ?? null,
            'attentionDate' => $attention->attention_at?->format('d/m/Y') ?? '-',
            'pharmacologicalTreatments' => $pharmacologicalTreatments,
            'nonPharmacologicalIndications' => $attention->non_pharmacological_indications,
        ];
    }
}
