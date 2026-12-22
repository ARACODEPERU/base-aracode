<?php

namespace Modules\Academic\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Academic\Database\Seeders\EmailTemplatesSeeder;
use Modules\Academic\Entities\AcaEmailTemplate;
use Modules\Academic\Entities\AcaEmailTemplateVersion;
use Modules\Academic\Support\EmailTemplateAttachments;
use Modules\Academic\Support\EmailTemplateCatalog;
use Modules\Academic\Support\EmailTemplateTester;
use Modules\Academic\Support\EmailTemplateValidator;
use Modules\Academic\Support\EmailTemplateVariables;

/**
 * Académico → Correos del módulo.
 *
 * Solo el rol `admin` con el permiso `aca_email_templates` entra aquí. Permite
 * ver los 13 correos, editarlos, revisar la sintaxis, ver la vista previa con
 * datos de prueba, enviar una prueba con adjuntos de relleno y volver a una
 * versión anterior.
 */
class AcaEmailTemplatesController extends Controller
{
    private const MAX_TESTS_PER_HOUR = 10;

    public function __construct(
        private readonly EmailTemplateValidator $validator,
        private readonly EmailTemplateTester $tester,
    ) {
    }

    public function index()
    {
        EmailTemplatesSeeder::ensure();

        $rows = AcaEmailTemplate::query()->get()->keyBy('key');
        $templates = [];

        foreach (EmailTemplateCatalog::all() as $key => $definition) {
            $row = $rows[$key] ?? null;
            $subject = (string) ($row->subject ?? $definition['subject']);
            $body = (string) ($row->body ?? EmailTemplateCatalog::seedHtml($key));
            $inspection = $this->validator->inspect($key, $subject, $body);

            $templates[] = [
                'key' => $key,
                'name' => $definition['name'],
                'group' => $definition['group'],
                'description' => $definition['description'],
                'subject' => $subject,
                'body' => $body,
                'active' => (bool) ($row->active ?? true),
                'variables' => $definition['tokens'],
                'lists' => $definition['loops'],
                'attachments' => array_intersect_key(EmailTemplateAttachments::LABELS, array_flip($definition['attachments'])),
                'errors' => $inspection['errors'],
                'warnings' => $inspection['warnings'],
                'versionsCount' => $row ? $row->versions()->count() : 0,
                'updatedAt' => $row?->updated_at?->format('d/m/Y H:i'),
            ];
        }

        return Inertia::render('Academic::Parametros/EmailTemplates', [
            'templates' => $templates,
            'variableGroups' => EmailTemplateVariables::groups(),
            'defaultTestEmail' => (string) (auth()->user()?->email ?? ''),
            'maxTestPerHour' => self::MAX_TESTS_PER_HOUR,
            'urls' => [
                'preview' => route('aca_email_templates_preview'),
                'test' => route('aca_email_templates_test'),
                'update' => route('aca_email_templates_update'),
                'restore' => route('aca_email_templates_restore'),
                'versions' => route('aca_email_templates_versions'),
                'restoreVersion' => route('aca_email_templates_version_restore'),
                'imageUpload' => route('aca_email_templates_image_upload'),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $this->validatedTemplate($request);
        $template = $this->template($data['key']);

        $this->guardSyntax($data);

        if ($template->subject !== $data['subject'] || (string) $template->body !== $data['body']) {
            $this->snapshot($template, 'Edición');
        }

        $template->update([
            'subject' => $data['subject'],
            'body' => $data['body'],
            'active' => (bool) ($data['active'] ?? true),
            'variables' => EmailTemplateCatalog::tokens($data['key']),
            'updated_by' => auth()->id(),
        ]);

        return back()->with('message', 'Plantilla guardada.');
    }

    public function preview(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', Rule::in(EmailTemplateCatalog::keys())],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        $inspection = $this->validator->inspect($data['key'], (string) ($data['subject'] ?? ''), $data['body']);
        $sample = EmailTemplateVariables::sample();
        $engine = app(\Modules\Academic\Support\EmailTemplateEngine::class);

        return response()->json([
            'subject' => $engine->render((string) ($data['subject'] ?? ''), $sample),
            'html' => $engine->render($data['body'], $sample),
            'errors' => $inspection['errors'],
            'warnings' => $inspection['warnings'],
        ]);
    }

    public function test(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', Rule::in(EmailTemplateCatalog::keys())],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'save_first' => ['nullable', 'boolean'],
        ]);

        $this->guardSyntax($data);

        $rateKey = 'aca-email-template-test:' . (auth()->id() ?? 'guest');

        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_TESTS_PER_HOUR)) {
            throw ValidationException::withMessages([
                'email' => 'Ya enviaste ' . self::MAX_TESTS_PER_HOUR . ' correos de prueba esta hora. Espera unos minutos.',
            ]);
        }

        $template = $this->template($data['key']);
        $engine = app(\Modules\Academic\Support\EmailTemplateEngine::class);
        $sample = EmailTemplateVariables::sample();
        $subject = $engine->render($data['subject'], $sample);
        $html = $engine->render($data['body'], $sample);

        if ($request->boolean('save_first')) {
            if ($template->subject !== $data['subject'] || (string) $template->body !== $data['body']) {
                $this->snapshot($template, 'Edición antes de la prueba');
            }

            $template->update([
                'subject' => $data['subject'],
                'body' => $data['body'],
                'variables' => EmailTemplateCatalog::tokens($data['key']),
                'updated_by' => auth()->id(),
            ]);
        }

        $result = $this->tester->send($data['key'], $data['email'], $subject, $html);

        if (! $result['ok']) {
            throw ValidationException::withMessages(['email' => $result['message']]);
        }

        RateLimiter::hit($rateKey, 3600);

        return response()->json([
            'message' => $result['message'],
            'attachments' => array_values(EmailTemplateAttachments::LABELS),
        ]);
    }

    public function restore(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', Rule::in(EmailTemplateCatalog::keys())],
        ]);

        $template = $this->template($data['key']);
        $definition = EmailTemplateCatalog::find($data['key']);
        $this->snapshot($template, 'Restaurado al diseño actual');

        $template->update([
            'subject' => $definition['subject'],
            'body' => EmailTemplateCatalog::seedHtml($data['key']),
            'variables' => EmailTemplateCatalog::tokens($data['key']),
            'updated_by' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'La plantilla volvió al diseño actual.',
            'subject' => $template->subject,
            'body' => $template->body,
        ]);
    }

    /**
     * Sube una imagen para el HTML del correo y devuelve su ruta pública.
     *
     * La imagen se guarda en el disco público (storage/app/public), que ya
     * está enlazado en /storage, para que el cliente de correo la pueda abrir.
     */
    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ], [
            'image.required' => 'Elige una imagen.',
            'image.mimes' => 'La imagen debe ser JPG, PNG, GIF o WebP.',
            'image.max' => 'La imagen no puede pesar más de 5 MB.',
        ]);

        $path = $request->file('image')->store('email-templates/' . now()->format('Y/m'), 'public');

        if (! $path) {
            throw ValidationException::withMessages(['image' => 'No se pudo guardar la imagen.']);
        }

        // Se arma con el dominio de la petición (no con APP_URL) para que la
        // ruta funcione en el correo aunque APP_URL no esté configurado.
        return response()->json([
            'url' => rtrim($request->getSchemeAndHttpHost(), '/') . '/storage/' . ltrim($path, '/'),
            'path' => $path,
        ]);
    }

    public function versions(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', Rule::in(EmailTemplateCatalog::keys())],
        ]);

        $template = $this->template($data['key']);

        return response()->json([
            'versions' => $template->versions()->limit(20)->get()->map(fn (AcaEmailTemplateVersion $version) => [
                'id' => $version->id,
                'subject' => $version->subject,
                'note' => $version->note,
                'created_at' => $version->created_at?->format('d/m/Y H:i'),
            ])->values(),
        ]);
    }

    public function restoreVersion(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', Rule::in(EmailTemplateCatalog::keys())],
            'version_id' => ['required', 'integer'],
        ]);

        $template = $this->template($data['key']);
        $version = $template->versions()->whereKey($data['version_id'])->firstOrFail();

        $this->snapshot($template, 'Restaurado a una versión anterior');

        $template->update([
            'subject' => $version->subject,
            'body' => $version->body,
            'updated_by' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Se restauró la versión del ' . $version->created_at?->format('d/m/Y H:i') . '.',
            'subject' => $template->subject,
            'body' => $template->body,
        ]);
    }

    /** @return array{key: string, subject: string, body: string, active?: bool} */
    private function validatedTemplate(Request $request): array
    {
        return $request->validate([
            'key' => ['required', 'string', Rule::in(EmailTemplateCatalog::keys())],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:400000'],
            'active' => ['nullable', 'boolean'],
        ]);
    }

    /** @param array<string, mixed> $data */
    private function guardSyntax(array $data): void
    {
        $inspection = $this->validator->inspect($data['key'], (string) $data['subject'], (string) $data['body']);

        if ($inspection['errors'] === []) {
            return;
        }

        throw ValidationException::withMessages([
            'body' => array_map(
                fn (array $error) => ($error['line'] > 0 ? 'Línea ' . $error['line'] . ': ' : '') . $error['message'],
                $inspection['errors'],
            ),
        ]);
    }

    private function template(string $key): AcaEmailTemplate
    {
        EmailTemplatesSeeder::ensure();

        return AcaEmailTemplate::query()->where('key', $key)->firstOrFail();
    }

    private function snapshot(AcaEmailTemplate $template, string $note): void
    {
        AcaEmailTemplateVersion::create([
            'template_id' => $template->id,
            'subject' => $template->subject,
            'body' => $template->body,
            'note' => $note,
            'changed_by' => auth()->id(),
        ]);
    }
}
