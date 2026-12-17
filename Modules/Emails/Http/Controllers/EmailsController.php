<?php

namespace Modules\Emails\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\SaleDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Emails\Entities\EmailContact;
use Modules\Emails\Entities\EmailLog;
use Modules\Emails\Entities\EmailProtection;
use Modules\Emails\Entities\EmailTemplate;
use Modules\Emails\Entities\EmailTemplateVersion;
use Modules\Emails\Support\EmailComposer;
use Modules\Emails\Support\EmailConfigurator;
use Modules\Emails\Support\EmailTemplateAttachments;
use Modules\Emails\Support\EmailTemplateCatalog;
use Modules\Emails\Support\EmailTemplateRenderer;
use Modules\Emails\Support\EmailTemplateSeeder;
use Modules\Emails\Support\EmailTemplateTester;
use Modules\Emails\Support\EmailTemplateValidator;
use Modules\Emails\Support\EmailTemplateVariables;
use Modules\Emails\Support\ImapClient;

/**
 * Módulo Emails.
 *
 * Pestañas:
 * - Enviados: registro de todos los correos enviados, con protección y detalle.
 * - Redactar: envío libre o con plantilla, con variables y adjuntos.
 * - Facturas/Boletas: envío de comprobantes a contactos o correo nuevo.
 * - Plantillas: editor de todas las plantillas del sistema (antes en Académico).
 * - Recibidos: bandeja IMAP si está configurada.
 * - Configuración: SMTP principal, correo de comprobantes, retención, protección e IMAP.
 */
class EmailsController extends Controller
{
    public function __construct(
        private readonly EmailTemplateValidator $validator,
        private readonly EmailTemplateTester $tester,
        private readonly EmailComposer $composer,
    ) {
    }

    public function index()
    {
        EmailTemplateSeeder::ensure();

        return Inertia::render('Emails::Index', [
            'templates' => $this->templatesPayload(),
            'variableGroups' => EmailTemplateVariables::groups(),
            'defaultTestEmail' => (string) (auth()->user()?->email ?? ''),
            'maxTestPerHour' => (int) config('emails.max_tests_per_hour', 10),
            'settings' => EmailConfigurator::effective(),
            'protections' => EmailProtection::query()->orderByDesc('id')->get(),
            'contacts' => EmailContact::query()->orderBy('name')->get(),
            'documents' => $this->documentsPayload(),
            'imapConfigured' => EmailConfigurator::imapConfig() !== null,
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Enviados y protecciones                                             */
    /* ------------------------------------------------------------------ */

    public function logs(Request $request)
    {
        $query = EmailLog::query()->orderByDesc('sent_at')->orderByDesc('id');

        if ($search = trim((string) $request->get('search'))) {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('subject', 'like', $like)
                    ->orWhere('from_address', 'like', $like)
                    ->orWhere('to_emails', 'like', $like)
                    ->orWhere('cc_emails', 'like', $like);
            });
        }

        if ($status = trim((string) $request->get('status'))) {
            $query->where('status', $status);
        }

        if ($request->boolean('protected')) {
            $query->where('is_protected', true);
        }

        if ($from = $request->get('from')) {
            $query->whereDate('sent_at', '>=', $from);
        }

        if ($to = $request->get('to')) {
            $query->whereDate('sent_at', '<=', $to);
        }

        $rules = EmailProtection::query()->get();
        $page = $query->paginate((int) $request->get('per_page', 20));

        return response()->json([
            'data' => collect($page->items())->map(fn (EmailLog $log) => $this->logPayload($log, $rules))->values(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
            'retention_days' => EmailConfigurator::retentionDays(),
        ]);
    }

    public function showLog(int $id)
    {
        $log = EmailLog::query()->findOrFail($id);

        return response()->json([
            'log' => array_merge($this->logPayload($log), [
                'body_html' => $log->body_html,
                'body_text' => $log->body_text,
            ]),
        ]);
    }

    public function toggleProtect(Request $request, int $id)
    {
        $log = EmailLog::query()->findOrFail($id);
        $protected = $request->boolean('protected', ! $log->is_protected);

        if ($protected) {
            $log->is_protected = true;
            $log->protection_reason = 'Protegido manualmente';
        } else {
            // Al quitar la protección manual se revisa si alguna regla lo cubre.
            $log->is_protected = false;
            $log->protection_reason = null;
            $reason = EmailProtection::matchesLog($log);

            if ($reason) {
                $log->is_protected = true;
                $log->protection_reason = $reason;
            }
        }

        $log->save();

        return response()->json([
            'message' => $log->is_protected ? 'El correo quedó protegido y no se eliminará.' : 'El correo ya no está protegido.',
            'log' => $this->logPayload($log),
        ]);
    }

    public function destroyLog(int $id)
    {
        $log = EmailLog::query()->findOrFail($id);
        $reason = $log->is_protected
            ? ($log->protection_reason ?: 'Protegido manualmente')
            : EmailProtection::matchesLog($log);

        if ($reason) {
            throw ValidationException::withMessages([
                'log' => 'No se puede eliminar este correo: ' . $reason . '.',
            ]);
        }

        $log->delete();

        return response()->json(['message' => 'Correo eliminado del registro.']);
    }

    public function storeProtection(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(EmailProtection::TYPES)],
            'value' => ['required', 'string', 'max:190'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $value = strtolower(trim($data['value']));

        if ($data['type'] === 'email' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['value' => 'Escribe un correo electrónico válido.']);
        }

        if ($data['type'] === 'domain') {
            $value = ltrim($value, '@');

            if (! str_contains($value, '.')) {
                throw ValidationException::withMessages(['value' => 'Escribe un dominio válido, por ejemplo gmail.com.']);
            }
        }

        $protection = EmailProtection::query()->updateOrCreate(
            ['type' => $data['type'], 'value' => $value],
            ['note' => $data['note'] ?? null, 'created_by' => auth()->id()],
        );

        return response()->json([
            'message' => 'Regla de protección guardada.',
            'protection' => $protection,
        ]);
    }

    public function destroyProtection(int $id)
    {
        $protection = EmailProtection::query()->findOrFail($id);
        $protection->delete();

        return response()->json(['message' => 'Regla de protección eliminada.']);
    }

    /* ------------------------------------------------------------------ */
    /* Configuración                                                       */
    /* ------------------------------------------------------------------ */

    public function updateConfig(Request $request)
    {
        $data = $request->validate([
            'mailer' => ['nullable', 'string', 'max:40'],
            'host' => ['nullable', 'string', 'max:190'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['nullable', 'string', 'max:20'],
            'username' => ['nullable', 'string', 'max:190'],
            'password' => ['nullable', 'string', 'max:500'],
            'from_address' => ['nullable', 'email', 'max:190'],
            'from_name' => ['nullable', 'string', 'max:190'],
            'timeout' => ['nullable', 'integer', 'min:1', 'max:120'],
            'retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'imap_enabled' => ['nullable', 'boolean'],
            'imap_host' => ['nullable', 'string', 'max:190'],
            'imap_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'imap_encryption' => ['nullable', 'string', 'max:20'],
            'imap_username' => ['nullable', 'string', 'max:190'],
            'imap_password' => ['nullable', 'string', 'max:500'],
            'imap_folder' => ['nullable', 'string', 'max:100'],
            'payment_mailer' => ['nullable', 'string', Rule::in(['', 'smtp', 'sendmail', 'log'])],
            'payment_host' => ['nullable', 'string', 'max:190'],
            'payment_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'payment_encryption' => ['nullable', 'string', 'max:20'],
            'payment_username' => ['nullable', 'string', 'max:190'],
            'payment_password' => ['nullable', 'string', 'max:500'],
            'payment_from_address' => ['nullable', 'email', 'max:190'],
            'payment_from_name' => ['nullable', 'string', 'max:190'],
            'payment_timeout' => ['nullable', 'integer', 'min:1', 'max:120'],
            'clear_password' => ['nullable', 'boolean'],
            'clear_payment_password' => ['nullable', 'boolean'],
            'clear_imap_password' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('imap_enabled')) {
            if (trim((string) $request->get('imap_host')) === '' || trim((string) $request->get('imap_username')) === '') {
                throw ValidationException::withMessages([
                    'imap_host' => 'Para activar IMAP completa el servidor y el usuario.',
                ]);
            }
        }

        $data['mailer'] = $data['mailer'] ?? 'smtp';
        $data['imap_enabled'] = $request->boolean('imap_enabled');
        $data['clear_password'] = $request->boolean('clear_password');
        $data['clear_payment_password'] = $request->boolean('clear_payment_password');
        $data['clear_imap_password'] = $request->boolean('clear_imap_password');

        EmailConfigurator::save($data, auth()->id());

        return response()->json([
            'message' => 'Configuración de correo guardada.',
            'settings' => EmailConfigurator::effective(),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Redactar                                                            */
    /* ------------------------------------------------------------------ */

    public function compose(Request $request)
    {
        // Desde el formulario multipart las variables llegan como texto JSON.
        if (is_string($request->input('variables'))) {
            $decoded = json_decode($request->input('variables'), true);
            $request->merge(['variables' => is_array($decoded) ? $decoded : []]);
        }

        $data = $request->validate([
            'to' => ['required', 'email', 'max:190'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:400000'],
            'template_key' => ['nullable', 'string', Rule::in(EmailTemplateCatalog::keys())],
            'variables' => ['nullable', 'array'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'max:10240'],
        ], [
            'to.required' => 'Escribe el correo del destinatario.',
            'to.email' => 'El correo del destinatario no es válido.',
            'files.*.max' => 'Cada adjunto puede pesar como máximo 10 MB.',
        ]);

        $subject = $data['subject'];
        $html = $data['body'];

        if (! empty($data['template_key'])) {
            $renderer = app(EmailTemplateRenderer::class);
            $variables = EmailTemplateVariables::fromFlat((array) ($data['variables'] ?? []));
            $rendered = $renderer->preview($subject, $html, $variables);
            $subject = $rendered['subject'];
            $html = $rendered['html'];
        }

        $result = $this->composer->send($data['to'], $subject, $html, $request->file('files', []));

        if (! $result['ok']) {
            throw ValidationException::withMessages(['to' => $result['message']]);
        }

        return response()->json(['message' => $result['message']]);
    }

    /* ------------------------------------------------------------------ */
    /* Plantillas                                                          */
    /* ------------------------------------------------------------------ */

    public function updateTemplate(Request $request)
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

        return response()->json(['message' => 'Plantilla guardada.']);
    }

    public function previewTemplate(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', Rule::in(EmailTemplateCatalog::keys())],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        $inspection = $this->validator->inspect($data['key'], (string) ($data['subject'] ?? ''), $data['body']);
        $engine = app(\Modules\Emails\Support\EmailTemplateEngine::class);
        $sample = EmailTemplateVariables::sample();

        return response()->json([
            'subject' => $engine->render((string) ($data['subject'] ?? ''), $sample),
            'html' => $engine->render($data['body'], $sample),
            'errors' => $inspection['errors'],
            'warnings' => $inspection['warnings'],
        ]);
    }

    public function testTemplate(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', Rule::in(EmailTemplateCatalog::keys())],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'save_first' => ['nullable', 'boolean'],
        ], [
            'email.required' => 'Escribe el correo de destino de la prueba.',
            'email.email' => 'El correo de destino no es válido.',
        ]);

        $this->guardSyntax($data);

        $maxTests = (int) config('emails.max_tests_per_hour', 10);
        $rateKey = 'emails-template-test:' . (auth()->id() ?? 'guest');

        if (RateLimiter::tooManyAttempts($rateKey, $maxTests)) {
            throw ValidationException::withMessages([
                'email' => 'Ya enviaste ' . $maxTests . ' correos de prueba esta hora. Espera unos minutos.',
            ]);
        }

        $template = $this->template($data['key']);
        $engine = app(\Modules\Emails\Support\EmailTemplateEngine::class);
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

    public function restoreTemplate(Request $request)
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

    public function versionsTemplate(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', Rule::in(EmailTemplateCatalog::keys())],
        ]);

        $template = $this->template($data['key']);

        return response()->json([
            'versions' => $template->versions()->limit(20)->get()->map(fn (EmailTemplateVersion $version) => [
                'id' => $version->id,
                'subject' => $version->subject,
                'note' => $version->note,
                'created_at' => $version->created_at?->format('d/m/Y H:i'),
            ])->values(),
        ]);
    }

    public function restoreTemplateVersion(Request $request)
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

    public function uploadTemplateImage(Request $request)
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

        return response()->json([
            'url' => rtrim($request->getSchemeAndHttpHost(), '/') . '/storage/' . ltrim($path, '/'),
            'path' => $path,
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Contactos                                                           */
    /* ------------------------------------------------------------------ */

    public function contactsList()
    {
        return response()->json([
            'contacts' => EmailContact::query()->orderBy('name')->get(),
        ]);
    }

    public function storeContact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190', 'unique:emails_contacts,email'],
            'company' => ['nullable', 'string', 'max:190'],
            'phone' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Escribe el nombre del dueño del correo.',
            'email.unique' => 'Ese correo ya está registrado en la lista.',
        ]);

        $contact = EmailContact::create([...$data, 'created_by' => auth()->id()]);

        return response()->json(['message' => 'Contacto agregado.', 'contact' => $contact]);
    }

    public function updateContact(Request $request, int $id)
    {
        $contact = EmailContact::query()->findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190', Rule::unique('emails_contacts', 'email')->ignore($contact->id)],
            'company' => ['nullable', 'string', 'max:190'],
            'phone' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $contact->update($data);

        return response()->json(['message' => 'Contacto actualizado.', 'contact' => $contact]);
    }

    public function destroyContact(int $id)
    {
        EmailContact::query()->findOrFail($id)->delete();

        return response()->json(['message' => 'Contacto eliminado.']);
    }

    /* ------------------------------------------------------------------ */
    /* Facturas / Boletas                                                  */
    /* ------------------------------------------------------------------ */

    public function sendInvoice(Request $request)
    {
        $data = $request->validate([
            'document_ids' => ['required_without:document_id', 'array', 'min:1'],
            'document_ids.*' => ['integer', 'exists:sale_documents,id'],
            'document_id' => ['nullable', 'integer', 'exists:sale_documents,id'],
            'email' => ['required', 'email', 'max:190'],
            'name' => ['nullable', 'string', 'max:190'],
            'company' => ['nullable', 'string', 'max:190'],
            'contact_id' => ['nullable', 'integer', 'exists:emails_contacts,id'],
            'save_contact' => ['nullable', 'boolean'],
        ], [
            'document_ids.required_without' => 'Elige al menos un comprobante.',
            'document_ids.min' => 'Elige al menos un comprobante.',
            'email.required' => 'Elige un contacto o escribe el correo del destinatario.',
            'email.email' => 'El correo del destinatario no es válido.',
        ]);

        // Se acepta document_ids (varios) y document_id (uno) para no romper llamadas antiguas.
        $ids = collect($data['document_ids'] ?? [])
            ->push($data['document_id'] ?? null)
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $found = SaleDocument::with(['items', 'serie.documentType'])
            ->whereIn('id', $ids->all())
            ->get()
            ->keyBy('id');

        $documents = $ids->map(fn (int $id) => $found->get($id))->filter()->values();

        if ($documents->isEmpty()) {
            throw ValidationException::withMessages(['document_ids' => 'Elige al menos un comprobante.']);
        }

        $contact = ! empty($data['contact_id']) ? EmailContact::query()->find($data['contact_id']) : null;
        $first = $documents->first();

        $email = trim($data['email']);
        $name = trim((string) ($data['name'] ?? '')) ?: ($contact?->name ?: (string) $first->client_rzn_social) ?: 'cliente';
        $company = trim((string) ($data['company'] ?? '')) ?: ($contact?->company ?: '');

        $files = [];
        $warnings = [];

        foreach ($documents as $document) {
            $available = $this->invoiceAttachmentPaths($document);

            // La factura se puede enviar sin XML, pero se avisa al usuario.
            if ($this->invoiceTypeLabel($document) === 'FACTURA' && ! isset($available['xml'])) {
                $warnings[] = 'La factura ' . $this->invoiceLabel($document) . ' no tiene XML disponible.';
            }

            $documentFiles = $this->invoiceFiles($document);

            if ($documentFiles === []) {
                continue;
            }

            array_push($files, ...$documentFiles);
        }

        if ($request->boolean('save_contact') && ! $contact) {
            EmailContact::query()->updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'company' => $company ?: null, 'created_by' => auth()->id()],
            );
        }

        $this->ensureTemplate('factura_boleta_envio');

        $multiple = $documents->count() > 1;
        $tipos = $documents->map(fn (SaleDocument $document) => $this->invoiceTypeLabel($document))->unique()->values();
        $series = $documents->map(fn (SaleDocument $document) => $this->invoiceSerie($document))->filter()->unique()->values();
        $numeros = $documents->map(fn (SaleDocument $document) => $this->invoiceNumber($document))->filter()->unique()->values();
        $fechas = $documents->map(fn (SaleDocument $document) => $this->formatDate($document->invoice_broadcast_date ?: $document->created_at))->filter()->unique()->values();
        $total = $documents->sum(fn (SaleDocument $document) => (float) ($document->overall_total ?? $document->invoice_mto_imp_sale ?? 0));
        $items = [];
        $totalTexto = '';

        if ($multiple) {
            $titulo = $documents->count() . ' comprobantes electrónicos';
            $tipo = $tipos->implode(' / ');
            $serie = $series->implode(', ');
            $numero = $numeros->implode(', ');
            $fecha = $fechas->implode(', ');
            // Total por moneda: no se suman importes en soles con importes en dólares.
            $totalesPorMoneda = [];

            foreach ($documents as $document) {
                $itemFecha = $this->formatDate($document->invoice_broadcast_date ?: $document->created_at);
                $itemSerie = $this->invoiceSerie($document);
                $itemNumero = $this->invoiceNumber($document);
                $itemMoneda = strtoupper((string) ($document->invoice_type_currency ?: 'PEN'));
                $itemImporte = (float) ($document->overall_total ?? $document->invoice_mto_imp_sale ?? 0);
                $totalesPorMoneda[$itemMoneda] = ($totalesPorMoneda[$itemMoneda] ?? 0) + $itemImporte;

                $items[] = [
                    'titulo' => trim($this->invoiceTypeLabel($document) . ' ' . trim($itemSerie . '-' . $itemNumero) . ($itemFecha !== '' ? ' · ' . $itemFecha : '')),
                    'monto' => $this->currencySymbol($itemMoneda) . ' ' . number_format($itemImporte, 2),
                ];
            }

            $totalTexto = collect($totalesPorMoneda)
                ->map(fn (float $importe, string $moneda) => $this->currencySymbol($moneda) . ' ' . number_format($importe, 2))
                ->implode(' + ');
        } else {
            $tipo = (string) $tipos->first();
            $serie = (string) $series->first();
            $numero = (string) $numeros->first();
            $fecha = (string) $fechas->first();
            $titulo = trim($first->invoice_document_name ?: ($tipo . ' electrónica ' . trim($serie . '-' . $numero)));
            $moneda = strtoupper((string) ($first->invoice_type_currency ?: 'PEN'));
            $simbolo = $this->currencySymbol($moneda);

            foreach ($first->items as $item) {
                $items[] = [
                    'titulo' => (string) ($item->decription_product ?? $item->description ?? ''),
                    'monto' => $simbolo . ' ' . number_format((float) ($item->mto_total ?? 0), 2),
                ];
            }

            $totalTexto = $simbolo . ' ' . number_format((float) $total, 2);
        }

        $variables = [
            'cliente' => ['nombre' => $name, 'correo' => $email],
            'empresa' => ['nombre' => (string) config('app.name')],
            'comprobante' => [
                'titulo' => $titulo,
                'tipo' => $tipo,
                'serie' => $serie,
                'numero' => $numero,
                'fecha' => $fecha,
                'total' => $totalTexto,
                'cursos' => $items,
            ],
            'enlaces' => ['plataforma' => url('/login')],
        ];

        $template = EmailTemplate::query()->where('key', 'factura_boleta_envio')->first();
        $subject = (string) ($template?->subject ?: '{{comprobante.titulo}} - {{empresa.nombre}}');
        $body = (string) ($template?->body ?: EmailTemplateCatalog::seedHtml('factura_boleta_envio'));

        $rendered = app(EmailTemplateRenderer::class)->preview($subject, $body, $variables);

        $result = $this->composer->send($email, $rendered['subject'], $rendered['html'], [], $files, true);

        if (! $result['ok']) {
            throw ValidationException::withMessages(['email' => $result['message']]);
        }

        $message = $multiple
            ? 'Se enviaron ' . $documents->count() . ' comprobantes a ' . $email . '.'
            : 'Comprobante enviado a ' . $email . '.';

        return response()->json([
            'message' => $message,
            'warnings' => array_values(array_unique($warnings)),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Recibidos (IMAP)                                                    */
    /* ------------------------------------------------------------------ */

    public function imapMessages()
    {
        $config = EmailConfigurator::imapConfig();

        if (! $config) {
            return response()->json([
                'configured' => false,
                'messages' => [],
                'message' => 'IMAP no está configurado. Actívalo en Configuración para recibir correos.',
            ]);
        }

        try {
            $messages = (new ImapClient($config))->messages(40);

            return response()->json([
                'configured' => true,
                'messages' => $messages,
                'folder' => $config['folder'],
            ]);
        } catch (\Throwable $exception) {
            return response()->json([
                'configured' => true,
                'messages' => [],
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function imapMessage(int $uid)
    {
        $config = EmailConfigurator::imapConfig();

        if (! $config) {
            throw ValidationException::withMessages(['imap' => 'IMAP no está configurado.']);
        }

        try {
            $message = (new ImapClient($config))->message($uid);
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages(['imap' => $exception->getMessage()]);
        }

        return response()->json(['message' => $message]);
    }

    public function imapTest()
    {
        $config = EmailConfigurator::imapConfig();

        if (! $config) {
            throw ValidationException::withMessages(['imap' => 'Completa y activa la configuración IMAP primero.']);
        }

        try {
            (new ImapClient($config))->test();
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages(['imap' => 'No se pudo conectar: ' . $exception->getMessage()]);
        }

        return response()->json(['message' => 'Conexión IMAP correcta.']);
    }

    /* ------------------------------------------------------------------ */
    /* Auxiliares                                                          */
    /* ------------------------------------------------------------------ */

    /** @return array<int, array<string, mixed>> */
    private function templatesPayload(): array
    {
        $rows = EmailTemplate::query()->get()->keyBy('key');
        $templates = [];

        foreach (EmailTemplateCatalog::all() as $key => $definition) {
            $row = $rows[$key] ?? null;
            $subject = (string) ($row->subject ?? $definition['subject']);
            $body = (string) ($row->body ?? EmailTemplateCatalog::seedHtml($key));
            $inspection = $this->validator->inspect($key, $subject, $body);

            $templates[] = [
                'key' => $key,
                'module' => $definition['module'] ?? 'Core',
                'moduleLabel' => $definition['module_label'] ?? 'Sistema',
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

        return $templates;
    }

    /** @return array<string, mixed> */
    private function logPayload(EmailLog $log, ?iterable $rules = null): array
    {
        $protected = (bool) $log->is_protected;
        $reason = $log->protection_reason;

        if (! $protected) {
            $matched = EmailProtection::matchesLog($log, $rules);

            if ($matched) {
                $protected = true;
                $reason = $matched;
            }
        }

        $to = collect($log->to_emails ?? [])
            ->map(fn ($item) => is_array($item) ? ($item['address'] ?? '') : (string) $item)
            ->filter()
            ->values()
            ->all();

        return [
            'id' => $log->id,
            'subject' => $log->subject,
            'from_address' => $log->from_address,
            'from_name' => $log->from_name,
            'to' => $to,
            'cc' => $log->cc_emails ?? [],
            'bcc' => $log->bcc_emails ?? [],
            'status' => $log->status,
            'provider' => $log->provider,
            'mailer' => $log->mailer,
            'attachments' => $log->attachments ?? [],
            'is_protected' => $protected,
            'protection_reason' => $reason,
            'sent_at' => $log->sent_at?->format('d/m/Y H:i:s'),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function documentsPayload(): array
    {
        return SaleDocument::query()
            ->with('serie.documentType')
            ->where(function ($q) {
                $q->whereNotNull('invoice_pdf')
                    ->orWhereNotNull('invoice_xml')
                    ->orWhereNotNull('invoice_cdr');
            })
            ->where(function ($q) {
                $q->whereIn('invoice_type_doc', ['01', '03'])
                    ->orWhereNull('invoice_type_doc')
                    ->orWhere('invoice_type_doc', '');
            })
            ->orderByDesc('id')
            ->limit(150)
            ->get()
            ->map(function (SaleDocument $document) {
                $tipo = $this->invoiceTypeLabel($document);
                $serie = $this->invoiceSerie($document);
                $numero = $this->invoiceNumber($document);
                $moneda = strtoupper((string) ($document->invoice_type_currency ?: 'PEN'));
                $available = $this->invoiceAttachmentPaths($document);

                return [
                    'id' => $document->id,
                    'tipo' => $tipo,
                    'serie' => $serie,
                    'numero' => $numero,
                    'titulo' => trim($document->invoice_document_name ?: $tipo . ' ' . $serie . '-' . $numero),
                    'cliente' => (string) ($document->client_rzn_social ?: ''),
                    'cliente_email' => (string) ($document->client_email ?: ''),
                    'total' => number_format((float) ($document->overall_total ?? $document->invoice_mto_imp_sale ?? 0), 2),
                    'moneda' => $moneda,
                    'moneda_simbolo' => $this->currencySymbol($moneda),
                    'fecha' => $this->formatDate($document->invoice_broadcast_date ?: $document->created_at),
                    'has_pdf' => isset($available['pdf']),
                    'has_xml' => isset($available['xml']),
                    'has_cdr' => isset($available['cdr']),
                    'has_files' => $available !== [],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Símbolo de la moneda del comprobante para mostrar montos en la lista y los correos.
     */
    private function currencySymbol(?string $currency): string
    {
        return strtoupper((string) $currency) === 'USD' ? 'US$' : 'S/';
    }

    private function formatDate(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('d/m/Y');
        }

        if ($value === null || trim((string) $value) === '') {
            return '';
        }

        try {
            return \Carbon\Carbon::parse((string) $value)->format('d/m/Y');
        } catch (\Throwable $exception) {
            return (string) $value;
        }
    }

    private function invoiceTypeLabel(SaleDocument $document): string
    {
        $type = (string) ($document->invoice_type_doc ?: $document->serie?->documentType?->sunat_id ?: '');

        if ($type === '01') {
            return 'FACTURA';
        }

        if ($type === '03') {
            return 'BOLETA';
        }

        if (str_contains(strtoupper((string) $document->invoice_document_name), '-01-')) {
            return 'FACTURA';
        }

        return 'BOLETA';
    }

    private function invoiceSerie(SaleDocument $document): string
    {
        return (string) ($document->invoice_serie ?: $document->serie?->number ?: '');
    }

    private function invoiceNumber(SaleDocument $document): string
    {
        return (string) ($document->invoice_correlative ?: $document->number ?: '');
    }

    private function invoiceLabel(SaleDocument $document): string
    {
        $name = trim((string) ($document->invoice_document_name ?: ''));

        if ($name !== '') {
            return $name;
        }

        $serieNumero = trim($this->invoiceSerie($document) . '-' . $this->invoiceNumber($document));
        $label = trim($this->invoiceTypeLabel($document) . ' ' . $serieNumero);

        return $label !== '' ? $label : 'Comprobante #' . $document->id;
    }

    /** @return array<string, string> */
    private function invoiceAttachmentPaths(SaleDocument $document): array
    {
        $paths = [];

        foreach (['pdf' => $document->invoice_pdf, 'xml' => $document->invoice_xml, 'cdr' => $document->invoice_cdr] as $kind => $path) {
            $path = trim((string) ($path ?? ''));

            if ($path === '') {
                continue;
            }

            $absolute = $this->absolutePath($path);

            if ($absolute !== null) {
                $paths[$kind] = $absolute;
            }
        }

        return $paths;
    }

    private function invoiceFileBase(SaleDocument $document): string
    {
        $name = trim((string) ($document->invoice_document_name ?: ''));
        $name = preg_replace('/\.(pdf|xml|zip)$/i', '', $name);

        if ($name === '') {
            $name = 'comprobante-' . $document->id;
        }

        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?: ('comprobante-' . $document->id);

        return trim($name, '.-') ?: ('comprobante-' . $document->id);
    }

    /**
     * @return array<int, array{path: string, name: string}>
     */
    private function invoiceFiles(SaleDocument $document): array
    {
        $paths = $this->invoiceAttachmentPaths($document);
        $base = $this->invoiceFileBase($document);
        $files = [];

        if (isset($paths['pdf'])) {
            $files[] = ['path' => $paths['pdf'], 'name' => $base . '.pdf'];
        }

        if (isset($paths['xml'])) {
            $files[] = ['path' => $paths['xml'], 'name' => $base . '.xml'];
        }

        if (isset($paths['cdr'])) {
            $extension = strtolower((string) pathinfo($paths['cdr'], PATHINFO_EXTENSION)) ?: 'zip';

            if (! in_array($extension, ['zip', 'xml'], true)) {
                $extension = 'zip';
            }

            $files[] = ['path' => $paths['cdr'], 'name' => $base . '-CDR.' . $extension];
        }

        return $files;
    }

    private function absolutePath(string $path): ?string
    {
        $normalized = str_replace('\\', '/', trim($path));

        if ($normalized === '' || preg_match('#^https?://#i', $normalized)) {
            return null;
        }

        $candidates = [$normalized];
        $relative = null;

        // Rutas antiguas de otro servidor: se toma lo que sigue a public/storage
        // o storage/app/public para buscar el archivo en este servidor.
        foreach (['/public/storage/', '/storage/app/public/'] as $marker) {
            $position = stripos($normalized, $marker);

            if ($position !== false) {
                $relative = ltrim(substr($normalized, $position + strlen($marker)), '/');
                break;
            }
        }

        if ($relative === null && stripos($normalized, '/storage/') !== false) {
            $position = stripos($normalized, '/storage/');
            $relative = ltrim(substr($normalized, $position + strlen('/storage/')), '/');
        }

        if ($relative !== null && $relative !== '') {
            $candidates[] = storage_path('app/public/' . $relative);
            $candidates[] = public_path('storage/' . $relative);
            $candidates[] = storage_path('app/' . $relative);
        }

        $withoutRoot = ltrim($normalized, '/');
        $candidates[] = public_path($withoutRoot);
        $candidates[] = base_path($withoutRoot);
        $candidates[] = storage_path('app/' . $withoutRoot);

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function ensureTemplate(string $key): void
    {
        if (EmailTemplate::query()->where('key', $key)->exists()) {
            return;
        }

        EmailTemplateSeeder::ensure();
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

    private function template(string $key): EmailTemplate
    {
        EmailTemplateSeeder::ensure();

        return EmailTemplate::query()->where('key', $key)->firstOrFail();
    }

    private function snapshot(EmailTemplate $template, string $note): void
    {
        EmailTemplateVersion::create([
            'template_id' => $template->id,
            'subject' => $template->subject,
            'body' => $template->body,
            'note' => $note,
            'changed_by' => auth()->id(),
        ]);
    }
}
