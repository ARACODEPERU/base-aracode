<?php

namespace Modules\Commercial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CompanyBilletera;
use App\Models\IdentityDocumentType;
use App\Models\Person;
use App\Models\Sale;
use App\Models\SaleDocument;
use App\Models\SaleDocumentItem;
use App\Models\SaleProduct;
use App\Models\User;
use App\Support\MailSender;
use App\Support\PersonUserPersistenceVerifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Modules\Academic\Entities\AcaCapRegistration;
use Modules\Academic\Entities\AcaCourse;
use Modules\Academic\Entities\AcaStudent;
use Modules\Academic\Entities\AcaStudentSubscription;
use Modules\Academic\Entities\AcaSubscriptionType;
use Modules\Academic\Http\Controllers\AcaSaleDocumentController;
use Modules\Commercial\Emails\CommercialNegotiationDocumentMail;
use Modules\Commercial\Entities\CommercialNegotiation;
use Modules\Commercial\Support\NegotiationWebhookPayload;
use Modules\Integrationhub\Entities\IntegrationError;
use Modules\Integrationhub\Http\Controllers\IntegrationhubController;
use Modules\Sales\Entities\SalePaymentSchedule;
use Modules\Treasury\Entities\TreasuryAccount;
use Modules\Treasury\Services\TreasuryAccountSyncService;
use Modules\Treasury\Services\TreasuryHooks;

class CommercialNegotiationProcessController extends Controller
{
    public function index($id)
    {
        $negotiation = CommercialNegotiation::with(['items', 'client', 'creator', 'verifier', 'invoice'])
            ->findOrFail($id);

        if ($negotiation->status !== 'confirmada') {
            return redirect()->route('comm_negotiations_show', $negotiation->id)
                ->with('error', 'Solo se pueden aprobar negociaciones confirmadas.');
        }

        return Inertia::render('Commercial::Negotiations/Process', [
            'negotiation' => $negotiation,
            'statuses' => $this->statuses(),
            'paymentMethods' => $this->paymentMethods(),
            'stepsStatus' => $this->stepStatuses($negotiation),
            'existingAccount' => $this->existingAccountInfo($negotiation),
            // Equivalente en soles cuando la negociacion esta en USD (PTM0004).
            'multiCurrencyEnabled' => app(\Modules\Sales\Services\ExchangeRateService::class)->isMultiCurrencyEnabled(),
            'exchangeRate' => (function () {
                try {
                    $rate = app(\Modules\Sales\Services\ExchangeRateService::class)->getCurrentRate('USD');

                    return $rate ? (float) $rate['rate'] : null;
                } catch (\Throwable $e) {
                    return null;
                }
            })(),
        ]);
    }

    /**
     * Detecta si el cliente de la negociacion ya tiene persona, cuenta de usuario
     * y/o registro de estudiante: la pantalla de proceso usa esto para mostrar
     * "Actualizar" en lugar de "Crear" y diferenciarlo con otro color.
     */
    private function existingAccountInfo(CommercialNegotiation $negotiation): array
    {
        try {
            $person = $negotiation->client_id ? Person::find($negotiation->client_id) : null;

            if (! $person) {
                return ['has_user' => false, 'has_student' => false];
            }

            $user = User::where('person_id', $person->id)->first();

            if (! $user && $person->email) {
                $user = User::where('email', trim($person->email))->first();
            }

            return [
                'has_user' => (bool) $user,
                'has_student' => AcaStudent::where('person_id', $person->id)->exists(),
            ];
        } catch (\Throwable $e) {
            return ['has_user' => false, 'has_student' => false];
        }
    }

    /**
     * Determina el estado real (done / skipped / pending) de cada paso del proceso
     * para persistir el progreso al recargar. La fuente unica es el campo
     * process_progress: si no existe ningun avance registrado, el proceso inicia
     * en cero (todos los pasos pending o skipped segun corresponda), aun cuando el
     * cliente ya exista o haya confirmado antes. Solo se retoma el progreso cuando
     * el administrador ya ejecuto algun paso y este quedo guardado en process_progress.
     *
     * @return array<string, string>
     */
    public function stepStatuses(CommercialNegotiation $negotiation): array
    {
        $progress = $negotiation->process_progress ?? [];
        $isInstallments = $negotiation->payment_type === 'installments';
        $isFree = (float) $negotiation->total_price === 0.0;

        $hasCourses = $negotiation->items->contains(fn ($item) => $item->item_type === 'course');
        $hasSubscriptions = $negotiation->items->contains(fn ($item) => $item->item_type === 'subscription');

        $statusOf = function (string $key, string $fallback = 'pending') use ($progress) {
            if (in_array($key, $progress, true)) {
                return 'done';
            }

            // Paso omitido manualmente desde la pantalla de proceso.
            if (in_array('skipped:'.$key, $progress, true)) {
                return 'omitted';
            }

            return $fallback;
        };

        return [
            'person' => $statusOf('person'),
            'user' => $statusOf('user'),
            'student' => $statusOf('student'),
            'registrations' => $hasCourses ? $statusOf('registrations') : 'skipped',
            'subscriptions' => $hasSubscriptions ? $statusOf('subscriptions') : 'skipped',
            'installments' => $isInstallments ? $statusOf('installments') : 'skipped',
            // Negociacion gratuita: no se registra venta ni se emite comprobante por 0.
            'document' => $isFree ? 'skipped' : $statusOf('document'),
            'email' => $statusOf('email'),
            'webhook' => $statusOf('webhook'),
            'complete' => $statusOf('complete'),
        ];
    }

    /**
     * Claves validas de los pasos del proceso de aprobacion.
     */
    private const PROCESS_KEYS = [
        'person', 'user', 'student', 'registrations', 'subscriptions',
        'installments', 'document', 'email', 'webhook', 'complete',
    ];

    /**
     * Marca un paso como omitido manualmente (error del paso + decision del
     * administrador de continuar con los demas). Se persiste en process_progress
     * con el prefijo "skipped:" para que al recargar la pantalla siga mostrandose
     * como omitido y el proceso no lo vuelva a intentar.
     */
    public function skipStep(Request $request, $id, $key)
    {
        if (! in_array($key, self::PROCESS_KEYS, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Paso invalido.',
            ], 422);
        }

        $negotiation = $this->negotiation($id);
        $progress = $negotiation->process_progress ?? [];

        if (in_array($key, $progress, true)) {
            return response()->json([
                'success' => true,
                'message' => 'El paso ya estaba completado.',
            ]);
        }

        $skippedKey = 'skipped:'.$key;

        if (! in_array($skippedKey, $progress, true)) {
            $progress[] = $skippedKey;
            $negotiation->update(['process_progress' => $progress]);
        }

        return response()->json([
            'success' => true,
            'skipped' => true,
            'message' => 'Paso omitido: se continuara con los pasos restantes.',
        ]);
    }

    /**
     * Guarda la fecha de emision del comprobante elegida por el administrador antes de
     * aprobar. Por defecto viene con la fecha en que el cliente registro sus datos; el
     * administrador puede ajustarla, por ejemplo si el pago fue el dia anterior.
     */
    public function saveEmissionDate(Request $request, $id)
    {
        $negotiation = CommercialNegotiation::findOrFail($id);

        if (! in_array($negotiation->status, ['confirmada', 'aprobada'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Solo se puede ajustar la fecha de emision de una negociacion confirmada.',
            ], 422);
        }

        if ($negotiation->sale_document_id) {
            return response()->json([
                'success' => false,
                'message' => 'El comprobante ya fue generado: la fecha de emision ya no puede cambiarse.',
            ], 422);
        }

        $data = $request->validate([
            'emission_date' => ['required', 'date'],
        ]);

        $negotiation->update([
            'document_emission_date' => $data['emission_date'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Fecha de emision del comprobante actualizada.',
            'document_emission_date' => $negotiation->document_emission_date?->format('Y-m-d'),
        ]);
    }

    /**
     * Fecha de emision del comprobante (y de la venta) para esta negociacion: la que el
     * administrador dejo antes de aprobar o, si no se ajusto, la fecha en que el cliente
     * registro sus datos. Como ultimo respaldo usa la fecha actual.
     */
    private function emissionDate(CommercialNegotiation $negotiation): string
    {
        return $negotiation->document_emission_date?->format('Y-m-d') ?? Carbon::now()->format('Y-m-d');
    }

    /**
     * Marca un paso del proceso como ejecutado en process_progress.
     */
    private function markStepDone(CommercialNegotiation $negotiation, string $key): void
    {
        $progress = $negotiation->process_progress ?? [];

        if (! in_array($key, $progress, true)) {
            $progress[] = $key;
            $negotiation->update(['process_progress' => $progress]);
        }
    }

    public function processPerson(Request $request, $id)
    {
        $negotiation = $this->negotiation($id);
        $data = $negotiation->client_data ?? [];

        if (! $negotiation->client_id) {
            throw new \Exception('La negociacion no tiene un cliente registrado.');
        }

        $person = Person::find($negotiation->client_id);

        if (! $person) {
            throw new \Exception('El cliente registrado no existe en la tabla people.');
        }

        $personPayload = [
            'short_name' => $data['short_name'] ?? $data['names'] ?? $person->short_name,
            'full_name' => $data['full_name'] ?? $person->full_name,
            'document_type_id' => $data['document_type_id'] ?? $person->document_type_id,
            'number' => $data['number'] ?? $person->number,
            'names' => $data['names'] ?? $person->names,
            'father_lastname' => $data['father_lastname'] ?? $person->father_lastname,
            'mother_lastname' => $data['mother_lastname'] ?? $person->mother_lastname,
            'gender' => $data['gender'] ?? $person->gender,
            'email' => $data['email'] ?? $person->email,
            'telephone' => $data['telephone'] ?? $person->telephone,
            'ocupacion' => $data['ocupacion'] ?? $person->ocupacion,
            'occupation_id' => $data['occupation_id'] ?? $person->occupation_id,
            // people.profession es la columna real del texto ('profesion' solo vive
            // en client_data, que es un json).
            'profession' => $data['profesion'] ?? $person->profession,
            'profession_id' => $data['profession_id'] ?? $person->profession_id,
            'company' => $data['company'] ?? $person->company,
            'industry_id' => $data['industry_id'] ?? $person->industry_id,
            'industry' => $data['industry'] ?? $person->industry,
            'birthdate' => $data['birthdate'] ?? $person->birthdate,
            'address' => $data['address'] ?? $person->address,
            'status' => true,
            'is_client' => true,
        ];

        // La ubicacion depende del tipo de documento: peruana (ubigeo) o extranjera (pais/estado/ciudad).
        $isForeignLocation = IdentityDocumentType::isForeignLocation($personPayload['document_type_id']);

        $locationPayload = $isForeignLocation
            ? [
                'ubigeo' => null,
                'ubigeo_description' => $data['ubigeo_description'] ?? $person->ubigeo_description,
                'foreign_country_id' => $data['foreign_country_id'] ?? $person->foreign_country_id,
                'foreign_state' => $data['foreign_state'] ?? $person->foreign_state,
                'foreign_city' => $data['foreign_city'] ?? $person->foreign_city,
            ]
            : [
                'ubigeo' => $data['ubigeo'] ?? $person->ubigeo,
                'ubigeo_description' => $data['ubigeo_description'] ?? $person->ubigeo_description,
                'foreign_country_id' => null,
                'foreign_state' => null,
                'foreign_city' => null,
            ];

        $person->update(array_filter($personPayload, fn ($value) => $value !== null && $value !== ''));

        // Se aplica completa (incluye nulls) para poder pasar de extranjero a Peru y viceversa.
        $person->update($locationPayload);

        $person = Person::query()->findOrFail($person->id);
        $user = User::where('person_id', $person->id)->first();

        if (! $user && $person->email) {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [strtolower(trim($person->email))])
                ->first();
            if ($user) {
                $user->update(['person_id' => $person->id]);
            }
        }

        if ($user) {
            $userData = [
                'name' => $person->full_name ?: $person->short_name,
                'email' => $person->email ?: $user->email,
                'person_id' => $person->id,
            ];
            $user->update($userData);

            PersonUserPersistenceVerifier::verify(
                $person,
                $user,
                array_merge(
                    array_filter($personPayload, fn ($value) => $value !== null && $value !== ''),
                    $locationPayload
                ),
                $userData
            );
        }

        $this->markStepDone($negotiation, 'person');

        return response()->json([
            'success' => true,
            'message' => 'Actualizar los datos del cliente en la tabla people: cliente ya existente.',
            'person_id' => $person->id,
        ]);
    }

    public function processUser(Request $request, $id)
    {
        $negotiation = $this->negotiation($id);
        $person = $this->person($negotiation);

        $user = User::where('person_id', $person->id)->first();

        // Si el correo ya tiene una cuenta registrada, se reutiliza esa cuenta en lugar
        // de crear un duplicado: se vincula a esta persona y se asigna el rol Alumno.
        if (! $user && $person->email) {
            $user = User::where('email', trim($person->email))->first();

            if ($user) {
                $user->update(['person_id' => $person->id, 'status' => true]);
            }
        }

        $existed = (bool) $user;

        if (! $user) {
            $email = $person->email ?: 'alumno' . $person->id . '@sistema.local';

            $user = User::create([
                'name' => $person->full_name ?: $person->short_name,
                'email' => $email,
                'password' => Hash::make($person->number),
                'local_id' => Auth::user()->local_id ?? 1,
                'person_id' => $person->id,
                'status' => true,
            ]);
        }

        $personData = [
            'document_type_id' => $person->document_type_id,
            'number' => $person->number,
            'full_name' => $person->full_name,
            'email' => $person->email,
        ];
        $userData = [
            'person_id' => $person->id,
            'name' => $person->full_name ?: $person->short_name,
            'email' => $person->email ?: $user->email,
            'status' => true,
        ];
        $user->update($userData);
        $user->assignRole('Alumno');

        $person->refresh();
        PersonUserPersistenceVerifier::verify(
            $person,
            $user,
            $personData,
            $userData
        );

        $this->markStepDone($negotiation, 'user');

        return response()->json([
            'success' => true,
            'message' => $existed
                ? 'Usuario actualizado correctamente: el alumno ya tenia una cuenta, no se creo una nueva.'
                : 'Usuario creado correctamente.',
            'user_id' => $user->id,
            'updated' => (bool) $existed,
        ]);
    }

    public function processStudent(Request $request, $id)
    {
        $negotiation = $this->negotiation($id);
        $person = $this->person($negotiation);

        $student = AcaStudent::where('person_id', $person->id)->first();
        $wasExisting = (bool) $student;

        if (! $student) {
            $student = AcaStudent::create([
                'student_code' => $person->number,
                'person_id' => $person->id,
            ]);
        } else {
            $student->update([
                'student_code' => $person->number ?? $student->student_code,
            ]);
        }

        $this->markStepDone($negotiation, 'student');

        return response()->json([
            'success' => true,
            'message' => $wasExisting
                ? 'Estudiante actualizado en aca_students: el alumno ya estaba registrado.'
                : 'Estudiante registrado en aca_students.',
            'student_id' => $student->id,
            'updated' => (bool) $wasExisting,
        ]);
    }

    public function processRegistrations(Request $request, $id)
    {
        $negotiation = $this->negotiation($id);
        $person = $this->person($negotiation);
        $student = AcaStudent::where('person_id', $person->id)->first();

        if (! $student) {
            throw new \Exception('Primero debe registrarse el estudiante.');
        }

        $isInstallments = $negotiation->payment_type === 'installments';
        $nextPaymentDate = $this->nextPaymentDate($negotiation);
        $courseItems = $negotiation->items->where('item_type', 'course');

        // Negociacion gratuita: el item conserva su costo de catalogo (es lo que el alumno
        // recibe), pero no pago nada, asi que la matricula queda en 0 y no genera deuda.
        $isFree = (float) $negotiation->total_price === 0.0;

        if ($courseItems->isEmpty()) {
            return response()->json([
                'success' => true,
                'skipped' => true,
                'message' => 'La negociacion no incluye cursos.',
            ]);
        }

        foreach ($courseItems as $item) {
            $amountPaid = $isFree ? 0.0 : (float) ($item->price ?? 0);
            $advancement = $isFree
                ? 0.0
                : ($isInstallments ? (float) ($negotiation->initial_amount ?? 0) : $amountPaid);

            AcaCapRegistration::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'course_id' => $item->item_id,
                ],
                [
                    'status' => true,
                    'date_start' => $isInstallments ? Carbon::now()->format('Y-m-d') : null,
                    'date_end' => $isInstallments ? $nextPaymentDate : null,
                    'unlimited' => ! $isInstallments,
                    'payment_installments' => $isInstallments,
                    'amount_paid' => $amountPaid,
                    'advancement' => $advancement,
                ]
            );
        }

        $this->markStepDone($negotiation, 'registrations');

        return response()->json([
            'success' => true,
            'message' => $isInstallments
                ? 'Matriculas registradas en cuotas con acceso hasta la siguiente cuota.'
                : 'Matriculas registradas con acceso ilimitado.',
        ]);
    }

    public function processSubscriptions(Request $request, $id)
    {
        $negotiation = $this->negotiation($id);
        $person = $this->person($negotiation);
        $student = AcaStudent::where('person_id', $person->id)->first();

        if (! $student) {
            throw new \Exception('Primero debe registrarse el estudiante.');
        }

        $isInstallments = $negotiation->payment_type === 'installments';
        $nextPaymentDate = $this->nextPaymentDate($negotiation);
        $subscriptionItems = $negotiation->items->where('item_type', 'subscription');

        // Negociacion gratuita: la suscripcion se entrega sin cobro.
        $isFree = (float) $negotiation->total_price === 0.0;

        if ($subscriptionItems->isEmpty()) {
            return response()->json([
                'success' => true,
                'skipped' => true,
                'message' => 'La negociacion no incluye suscripciones.',
            ]);
        }

        foreach ($subscriptionItems as $item) {
            $subscription = AcaSubscriptionType::find($item->item_id);

            if (! $subscription) {
                continue;
            }

            $dateStart = Carbon::today();

            if ($isInstallments) {
                $dateEnd = $nextPaymentDate ? Carbon::parse($nextPaymentDate) : null;
            } else {
                $dateEnd = $this->calculateDateEnd($subscription->period, $dateStart);
            }

            $amount = $isFree ? 0.0 : (float) ($item->price ?? 0);

            // `prices` ya viene decodificado por el cast 'array' del modelo: pasarlo por
            // json_decode() lanzaba un TypeError cuando el item no traia precio propio.
            if (! $amount && ! $isFree && is_array($subscription->prices) && $subscription->prices) {
                foreach ($subscription->prices as $price) {
                    if (is_array($price) && ($price['currency'] ?? null) === 'PEN') {
                        $amount = (float) ($price['amount'] ?? 0);
                    }
                }
            }

            $datosSuscripcion = [
                'date_start' => $dateStart->format('Y-m-d'),
                'date_end' => $dateEnd ? $dateEnd->format('Y-m-d') : null,
                'status' => true,
                'notes' => null,
                'renewals' => false,
                'registration_user_id' => Auth::id(),
                'amount_paid' => $amount,
            ];

            // AcaStudentSubscription usa clave primaria compuesta (student_id +
            // subscription_id), que Eloquent no soporta: updateOrCreate() al guardar el
            // modelo ejecuta $this->original[$this->getKeyName()] con un array y PHP lanza
            // "Cannot access offset of type array on array". Solo pasaba cuando la
            // suscripcion ya existia (cliente que ya tenia el plan), es decir en la rama de
            // actualizacion. Se actualiza o crea desde el query builder, como en el resto
            // del modulo (AcaCapRegistrationController / StudentSubscription).
            $suscripcionExistente = AcaStudentSubscription::where('student_id', $student->id)
                ->where('subscription_id', $item->item_id)
                ->exists();

            if ($suscripcionExistente) {
                AcaStudentSubscription::where('student_id', $student->id)
                    ->where('subscription_id', $item->item_id)
                    ->update($datosSuscripcion);
            } else {
                AcaStudentSubscription::create(array_merge([
                    'student_id' => $student->id,
                    'subscription_id' => $item->item_id,
                ], $datosSuscripcion));
            }
        }

        $this->markStepDone($negotiation, 'subscriptions');

        return response()->json([
            'success' => true,
            'message' => $isInstallments
                ? 'Suscripciones registradas con fecha de fin hasta la siguiente cuota.'
                : 'Suscripciones registradas segun el plan contratado.',
        ]);
    }

    /**
     * Registra la venta en cuotas en el modulo de cuentas por cobrar, creando el cronograma
     * acordado y marcando la primera cuota (pago inicial) como pagada.
     */
    public function processInstallments(Request $request, $id)
    {
        $negotiation = $this->negotiation($id);

        if ($negotiation->payment_type !== 'installments') {
            return response()->json([
                'success' => true,
                'skipped' => true,
                'message' => 'No aplica para pago unico.',
            ]);
        }

        if ($negotiation->sale_id) {
            return response()->json([
                'success' => true,
                'skipped' => true,
                'message' => 'La venta en cuotas ya fue registrada en cuentas por cobrar.',
            ]);
        }

        try {
            DB::transaction(function () use ($negotiation) {
                $person = $this->person($negotiation);
                $invoice = $negotiation->invoice;
                $isFactura = $invoice && $invoice->invoice_type === 'factura';
                $localId = Auth::user()->local_id ?? 1;
                $total = (float) $negotiation->total_price;

                // La primera cuota del cronograma acordado es el pago inicial que el cliente ya realizo.
                $schedule = $negotiation->schedule ?? [];
                $initialAmount = 0;

                if (is_array($schedule) && isset($schedule[0]['amount'])) {
                    $initialAmount = (float) $schedule[0]['amount'];
                }

                $sale = Sale::create([
                    // La venta se registra con la fecha de emision del comprobante (fecha en
                    // que el cliente registro sus datos, ajustable por el administrador).
                    'sale_date' => $this->emissionDate($negotiation),
                    'user_id' => Auth::id(),
                    'client_id' => $person->id,
                    'local_id' => $localId,
                    'total' => $total,
                    'advancement' => $initialAmount,
                    'total_discount' => 0,
                    'payments' => json_encode([]),
                    'petty_cash_id' => null,
                    'physical' => 1,
                    'invoice_type' => $isFactura ? 1 : 0,
                    'invoice_razon_social' => $invoice->razon_social ?? null,
                    'invoice_ruc' => $invoice->ruc ?? null,
                    'invoice_direccion' => $invoice->direccion ?? null,
                    'invoice_ubigeo' => $invoice->ubigeo ?? null,
                    'invoice_ubigeo_description' => trim(collect([$invoice->departamento, $invoice->provincia, $invoice->distrito])
                        ->filter()
                        ->implode(' - ')) ?: null,
                    'payment_installments' => true,
                ]);

                $this->createInstallmentSchedule($negotiation, $sale);

                $negotiation->update(['sale_id' => $sale->id]);
            });

            $this->markStepDone($negotiation, 'installments');

            return response()->json([
                'success' => true,
                'message' => 'Venta en cuotas registrada en cuentas por cobrar con su cronograma.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function processDocument(Request $request, $id)
    {
        $negotiation = $this->negotiation($id);

        $isInstallments = $negotiation->payment_type === 'installments';

        // Negociacion gratuita: el precio acordado es 0, asi que no hay venta que registrar
        // ni comprobante que emitir (un documento con importe 0 no corresponde).
        if ((float) $negotiation->total_price === 0.0) {
            return response()->json([
                'success' => true,
                'skipped' => true,
                'message' => 'Negociacion gratuita: no se emite comprobante.',
            ]);
        }

        if ($negotiation->sale_document_id) {
            return response()->json([
                'success' => true,
                'skipped' => true,
                'message' => 'El comprobante ya fue generado.',
            ]);
        }

        try {
            DB::transaction(function () use ($negotiation, $isInstallments) {
                $isInstallments = $negotiation->payment_type === 'installments';
                $person = $this->person($negotiation);
                $invoice = $negotiation->invoice;
                $isFactura = $invoice && $invoice->invoice_type === 'factura';

                // Boleta a nombre de una tercera persona (el cliente la pidio al confirmar).
                $boletaTercero = $invoice && $invoice->invoice_type === 'boleta'
                    && ! empty($invoice->boleta_numero)
                    && ! empty($invoice->boleta_nombre);

                $clientOverride = $boletaTercero ? [
                    'client_type_doc' => $invoice->boleta_documento_tipo ?: '1',
                    'client_number' => $invoice->boleta_numero,
                    'client_rzn_social' => $invoice->boleta_nombre,
                ] : null;
                $localId = Auth::user()->local_id ?? 1;
                $total = (float) $negotiation->total_price;

                // El comprobante en cuotas se emite por el valor de la primera cuota (pago inicial),
                // no por la totalidad de la deuda.
                $firstInstallmentAmount = $isInstallments
                    ? $this->firstInstallmentAmount($negotiation)
                    : null;

                // Monto base del documento (primera cuota en cuotas, total en pago unico).
                $documentTotal = $firstInstallmentAmount ?? $total;

                $payments = [['type' => 1, 'reference' => null, 'amount' => $documentTotal]];

                // Para pago unico creamos la venta aqui; para cuotas la venta ya fue creada
                // en el paso "crear cuotas en cuentas por cobrar" (sale_id guardado en la negociacion).
                $sale = $isInstallments
                    ? Sale::find($negotiation->sale_id)
                    : null;

                // En cuotas la venta guarda la deuda total; mientras generamos el comprobante
                // la ajustamos temporalmente al monto de la primera cuota y restauramos al final.
                $saleOriginalTotal = null;

                if ($isInstallments && $sale) {
                    $saleOriginalTotal = $sale->total;
                    $sale->total = $documentTotal;
                    $sale->save();
                }

                if (! $isInstallments) {
                    $sale = Sale::create([
                        // La venta se registra con la fecha de emision del comprobante (fecha en
                    // que el cliente registro sus datos, ajustable por el administrador).
                    'sale_date' => $this->emissionDate($negotiation),
                        'user_id' => Auth::id(),
                        'client_id' => $person->id,
                        'local_id' => $localId,
                        'total' => $total,
                        'advancement' => $negotiation->initial_amount ?? $total,
                        'total_discount' => 0,
                        'payments' => json_encode($payments),
                        'petty_cash_id' => null,
                        'physical' => 1,
                        'invoice_type' => $isFactura ? 1 : 0,
                        'invoice_razon_social' => $invoice->razon_social ?? null,
                        'invoice_ruc' => $invoice->ruc ?? null,
                        'invoice_direccion' => $invoice->direccion ?? null,
                        'invoice_ubigeo' => $invoice->ubigeo ?? null,
                        'invoice_ubigeo_description' => trim(collect([$invoice->departamento, $invoice->provincia, $invoice->distrito])
                            ->filter()
                            ->implode(' - ')) ?: null,
                        'payment_installments' => false,
                    ]);
                }

                $items = $negotiation->items;
                $presentationMode = \App\Helpers\Invoice\DocumentPresentation::modeForCount($items->count());
                $formattedDescription = \App\Helpers\Invoice\DocumentPresentation::descriptionForItems($items);

                // En cuotas el comprobante de la 1ra cuota lleva el prefijo "1ra cuota - ".
                // Solo cuando el cronograma tiene mas de una cuota (con una sola seria un pago unico).
                if ($isInstallments && count(is_array($negotiation->schedule) ? $negotiation->schedule : []) > 1) {
                    $formattedDescription = \App\Helpers\Invoice\DocumentPresentation::installmentLabel(1).' - '.$formattedDescription;
                }

                if ($presentationMode === 'list' || $presentationMode === 'summary') {
                    $firstItem = $items->first();
                    $entity = $firstItem->entityClass();
                    $product = $entity ? $entity::find($firstItem->item_id) : null;

                    if (! $entity || ! $product) {
                        throw new \Exception('No se encontro el producto ('.($entity ?: 'clase no resuelta').') de la clase '.($firstItem->entity_name_product ?? 'desconocida').' en la negociacion.');
                    }

                    $product->formatted_description = $formattedDescription;

                    SaleProduct::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'product' => json_encode($product),
                        'saleProduct' => json_encode($product),
                        'price' => $documentTotal,
                        'discount' => 0,
                        'quantity' => 1,
                        'total' => $documentTotal,
                        'entity_name_product' => $entity,
                    ]);
                } else {
                    // En cuotas el monto del documento se reparte entre los items para que sume la primera cuota.
                    $totalItems = $items->count();
                    $basePrice = $documentTotal / $totalItems;
                    $addedProducts = 0;

                    foreach ($items as $item) {
                        $entity = $item->entityClass();
                        $product = $entity ? $entity::find($item->item_id) : null;

                        if (! $entity || ! $product) {
                            continue;
                        }

                        $product->formatted_description = $formattedDescription;

                        // En cuotas el monto se reparte; el ultimo item absorbe el residuo para sumar exacto.
                        $price = round($basePrice, 2);

                        if ($item->is($items->last())) {
                            $assigned = $basePrice * ($totalItems - 1);
                            $price = round($documentTotal - $assigned, 2);
                        }

                        SaleProduct::create([
                            'sale_id' => $sale->id,
                            'product_id' => $product->id,
                            'product' => json_encode($product),
                            'saleProduct' => json_encode($product),
                            'price' => $price,
                            'discount' => 0,
                            'quantity' => 1,
                            'total' => $price,
                            'entity_name_product' => $entity,
                        ]);

                        $addedProducts++;
                    }

                    if ($addedProducts === 0) {
                        throw new \Exception('Ninguno de los items de la negociacion pudo resolverse a un producto valido para generar el comprobante.');
                    }
                }

                $pedido = [
                    'venta' => [
                        'id' => $sale->id,
                        'nota_sale_id' => $sale->id,
                    ],
                    'local' => $localId,
                    'serie' => null,
                    'documenttypeId' => $isFactura ? 1 : 2,
                    'userId' => Auth::id(),
                    'enline' => true,
                    // Moneda del comprobante: la elegida en la negociacion (PTM0004
                    // y el TC se validan dentro de generateBoleta).
                    'currency' => strtoupper((string) ($negotiation->currency ?? 'PEN')),
                    // Fecha de emision del comprobante: la de registro del cliente o la que
                    // el administrador ajusto antes de aprobar.
                    'emission_date' => $this->emissionDate($negotiation),
                ];

                // La boleta se emite con los datos del tercero indicado por el cliente.
                if ($clientOverride) {
                    $pedido['client_override'] = $clientOverride;
                }

                $internalRequest = Request::create(
                    '/commercial/negotiations/document/internal',
                    'POST',
                    ['pedido' => $pedido]
                );

                $response = app(AcaSaleDocumentController::class)->generateBoleta($internalRequest);
                $data = json_decode($response->getContent(), true);

                if (! ($data['success'] ?? false)) {
                    throw new \Exception($data['message'] ?? 'Error al generar el comprobante.');
                }

                $negotiation->update([
                    'sale_id' => $sale->id,
                    'sale_document_id' => $data['document']['id'],
                ]);

                // Tesoreria: el dinero ya entro por el medio acordado, asi que se registra
                // el ingreso en la cuenta que corresponde junto con el comprobante. En cuotas
                // el ingreso es la primera cuota (pago inicial); en pago unico, el total.
                $this->registerTreasuryIncome($negotiation, $sale, (int) $data['document']['id'], (float) $documentTotal);

                // En cuotas vinculamos el comprobante a la primera cuota (ya pagada).
                if ($isInstallments) {
                    $firstSchedule = SalePaymentSchedule::where('sale_id', $sale->id)
                        ->orderBy('installment_number')
                        ->first();

                    if ($firstSchedule) {
                        $firstSchedule->update([
                            'document_id' => $data['document']['id'],
                        ]);

                        // Vincular tambien el documento a la cuota (schedule_id) para
                        // que aparezca en "Ver Documentos de venta" del modulo de cuentas por cobrar.
                        SaleDocument::where('id', $data['document']['id'])
                            ->update(['schedule_id' => $firstSchedule->id]);
                    }

                    // Restauramos el total real de la venta en cuotas luego de emitir el comprobante.
                    $sale->total = $saleOriginalTotal;
                    $sale->save();
                }

                // La descripcion del detalle del comprobante queda ya formateada.
                foreach (SaleDocumentItem::where('document_id', $data['document']['id'])->get() as $documentItem) {
                    $documentItem->update([
                        'decription_product' => $formattedDescription,
                    ]);
                }

                // En paquetes el detalle del comprobante es una sola linea;
                // vinculamos el comprobante a todas las matriculas de cursos.
                if (in_array($presentationMode, ['list', 'summary'], true)) {
                    $student = $person ? AcaStudent::where('person_id', $person->id)->first() : null;

                    if ($student) {
                        foreach ($negotiation->items as $item) {
                            if ($item->entityClass() === AcaCourse::class) {
                                AcaCapRegistration::where('student_id', $student->id)
                                    ->where('course_id', $item->item_id)
                                    ->update(['document_id' => $data['document']['id']]);
                            }
                        }
                    }
                }
            });

            $this->markStepDone($negotiation, 'document');

            return response()->json([
                'success' => true,
                'message' => $isInstallments
                    ? 'Venta en cuotas y comprobante de venta generados correctamente.'
                    : 'Comprobante de venta generado correctamente.',
            ]);
        } catch (\Exception $e) {
            Log::error('CommercialNegotiation::processDocument error para negociacion '.$id, [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function processEmail(Request $request, $id)
    {
        $negotiation = $this->negotiation($id);

        // Negociacion gratuita: no se emite comprobante (importe 0), pero el correo con las
        // credenciales de acceso y el detalle del acuerdo debe salir igual; sin esto el paso
        // devolvia 422 y el proceso quedaba atascado antes de llegar al cliente.
        $isFree = (float) $negotiation->total_price === 0.0;

        if (! $negotiation->sale_document_id && ! $isFree) {
            return response()->json([
                'success' => false,
                'message' => 'Primero debe generarse el comprobante de venta.',
            ], 422);
        }

        // El paso puede ser ejecutado dos veces por doble clic o por una recarga.
        // email_sent_at representa que el correo ya fue aceptado por la cola;
        // el job se encarga de los reintentos SMTP posteriores.
        if ($negotiation->email_sent_at || in_array('email', $negotiation->process_progress ?? [], true)) {
            return response()->json([
                'success' => true,
                'queued' => true,
                'skipped' => true,
                'message' => 'El correo del cliente ya fue puesto en cola y no se duplicara.',
            ]);
        }

        $person = $this->person($negotiation);

        $recipient = $this->recipientEmail($negotiation, $person);

        if (! $recipient) {
            return response()->json([
                'success' => true,
                'skipped' => true,
                'message' => 'El correo no se envio: el cliente no tiene un correo electronico valido en su ficha, en la negociacion ni en su cuenta de alumno.',
            ]);
        }

        $document = $negotiation->sale_document_id ? SaleDocument::find($negotiation->sale_document_id) : null;

        $user = User::where('person_id', $person->id)->first();

        $credentials = $user ? [
            'username' => $user->email,
            'password' => $person->number,
        ] : null;

        try {
            $dataFile = $document ? app(AcaSaleDocumentController::class)->generateBoletaPDF($document->id) : [];

            $mail = new CommercialNegotiationDocumentMail($negotiation, $document, $dataFile, $credentials);
            $mailer = $document ? MailSender::comprobantesMailer() : null;

            if ($mailer) {
                // Con comprobante adjunto usa la cuenta configurada para comprobantes de pago.
                Mail::mailer($mailer)->to($recipient)->queue($mail);
            } else {
                Mail::to($recipient)->queue($mail);
            }

            // Se marca al aceptar la cola, no como confirmacion de entrega SMTP.
            $negotiation->update(['email_sent_at' => now()]);

            $this->markStepDone($negotiation, 'email');

            return response()->json([
                'success' => true,
                'queued' => true,
                'message' => $isFree
                    ? 'Correo con el detalle de la inscripcion gratuita y las credenciales de acceso puesto en cola correctamente.'
                    : 'Correo con los detalles del acuerdo, su comprobante y credenciales de acceso puesto en cola correctamente.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo enviar el correo: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Ultimo paso de trabajo del proceso: envia todos los datos de la negociacion a n8n
     * a traves de la integracion N8N_Global (endpoint n8n_post_negociacion).
     * Si falla, la negociacion no se marca como completada y el paso puede reintentarse.
     */
    public function processWebhook(Request $request, $id)
    {
        $negotiation = $this->negotiation($id);

        try {
            $person = $this->person($negotiation);

            // El paso "Finalizar" corre despues de este y es el que marcaba al aprobador,
            // asi que sin esto el JSON viajaba con aprobado_por en null.
            $this->registerApprover($negotiation);

            $payload = NegotiationWebhookPayload::forNegotiation($negotiation, $person);

            // Misma ejecucion por nombre de endpoint que usa el modulo Onlineshop.
            $response = app(IntegrationhubController::class)
                ->runEndpoint('n8n_post_negociacion', [], ['body' => $payload], true);

            $result = $response->getData(true);
            $statusCode = (int) ($result['status_code'] ?? 0);

            if ($response->getStatusCode() !== 200 || $statusCode < 200 || $statusCode >= 300) {
                $externalResponse = $result['response'] ?? null;
                $externalMessage = is_array($externalResponse)
                    ? ($externalResponse['message'] ?? $externalResponse['error'] ?? null)
                    : (is_string($externalResponse) ? $externalResponse : null);

                throw new \Exception(
                    $externalMessage
                        ? "n8n respondio con estado {$statusCode}: ".(is_string($externalMessage) ? $externalMessage : json_encode($externalMessage))
                        : ($result['message'] ?? "La integracion respondio con estado {$statusCode}.")
                );
            }

            $this->markStepDone($negotiation, 'webhook');

            return response()->json([
                'success' => true,
                'message' => 'Datos de la negociacion enviados a n8n correctamente.',
            ]);
        } catch (\Throwable $e) {
            IntegrationError::create([
                'message' => 'CommercialNegotiation::processWebhook (negociacion '.$id.'): '.$e->getMessage(),
                'source' => 'CommercialNegotiation::processWebhook',
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudieron enviar los datos a n8n: '.$e->getMessage(),
            ], 422);
        }
    }

    public function complete(Request $request, $id)
    {
        $negotiation = $this->negotiation($id);

        $negotiation->update([
            'status' => 'completada',
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'rejected_reason' => null,
        ]);

        $this->markStepDone($negotiation, 'complete');

        return response()->json([
            'success' => true,
            'message' => (float) $negotiation->total_price === 0.0
                ? 'Proceso completado: la inscripcion gratuita quedo registrada sin comprobante.'
                : 'Proceso completado: la negociacion y su comprobante quedaron registrados.',
        ]);
    }

    /**
     * Deja constancia de quien aprobo la negociacion. Si ya se aprobo antes desde
     * el detalle (boton "Aprobar"), se respeta ese registro y no se pisa.
     */
    private function registerApprover(CommercialNegotiation $negotiation): void
    {
        if ($negotiation->verified_by) {
            return;
        }

        $negotiation->update([
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);
    }

    private function negotiation($id): CommercialNegotiation
    {
        $negotiation = CommercialNegotiation::with(['items', 'client', 'invoice'])
            ->findOrFail($id);

        if (! in_array($negotiation->status, ['confirmada', 'aprobada'])) {
            abort(422, 'Solo se pueden procesar negociaciones confirmadas.');
        }

        return $negotiation;
    }

    /**
     * Correo del cliente al que se envia el comprobante: se usa el de su ficha y,
     * si no lo tiene (o es invalido), el que dejo en la negociacion o el de su
     * cuenta de alumno. Antes el paso se omitia en silencio cuando la ficha no
     * tenia correo y el cliente nunca recibia nada.
     */
    private function recipientEmail(CommercialNegotiation $negotiation, Person $person): ?string
    {
        $candidatos = [
            $person->email,
            $negotiation->client_data['email'] ?? null,
            $negotiation->email,
            User::where('person_id', $person->id)->value('email'),
        ];

        foreach ($candidatos as $candidato) {
            $candidato = trim((string) $candidato);

            if ($candidato !== '' && filter_var($candidato, FILTER_VALIDATE_EMAIL)) {
                return $candidato;
            }
        }

        return null;
    }

    private function person(CommercialNegotiation $negotiation): Person
    {
        if (! $negotiation->client_id) {
            throw new \Exception('La negociacion no tiene un cliente registrado.');
        }

        $person = Person::find($negotiation->client_id);

        if (! $person) {
            throw new \Exception('El cliente registrado no existe en la tabla people.');
        }

        return $person;
    }

    private function nextPaymentDate(CommercialNegotiation $negotiation): ?string
    {
        $schedule = $negotiation->schedule ?? [];

        if (! is_array($schedule) || count($schedule) === 0) {
            return null;
        }

        return $schedule[0]['due_date'] ?? null;
    }

    /**
     * Retorna el monto de la primera cuota del cronograma acordado en la negociacion.
     */
    private function firstInstallmentAmount(CommercialNegotiation $negotiation): ?float
    {
        $schedule = $negotiation->schedule ?? [];

        if (is_array($schedule) && isset($schedule[0]['amount'])) {
            return (float) $schedule[0]['amount'];
        }

        return null;
    }

    /**
     * Registra en tesoreria el dinero recibido de la negociacion. Es best-effort: si no
     * hay una cuenta configurada, el proceso sigue y queda el aviso en el log.
     */
    private function registerTreasuryIncome(
        CommercialNegotiation $negotiation,
        Sale $sale,
        int $documentId,
        float $amount,
    ): void {
        try {
            if (! $this->treasuryAvailable()) {
                return;
            }

            $account = $this->treasuryAccountFor($negotiation);

            if (! $account) {
                Log::warning('[Commercial] Sin cuenta de tesoreria para el ingreso de la negociacion '.$negotiation->id, [
                    'payment_method' => $negotiation->payment_method,
                ]);

                return;
            }

            TreasuryHooks::recordSaleIncomeInAccount(
                $sale,
                $amount,
                $account,
                $negotiation->payment_link,
                $documentId,
            );
        } catch (\Throwable $e) {
            Log::warning('[Commercial] No se registro el ingreso de la negociacion '.$negotiation->id.' en tesoreria: '.$e->getMessage());
        }
    }

    /**
     * Tesoreria es opcional: sin el modulo, sin sus tablas o con el registro automatico
     * apagado, la aprobacion sigue su curso y no se intenta escribir en el libro.
     */
    private function treasuryAvailable(): bool
    {
        if (! class_exists(TreasuryHooks::class) || ! class_exists(TreasuryAccount::class)) {
            return false;
        }

        // Respeta el interruptor del modulo (TREASURY_AUTO_INCOME / config treasury).
        if (! TreasuryHooks::enabled()) {
            return false;
        }

        foreach (['treasury_accounts', 'treasury_source_movements', 'treasury_transactions'] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Cuenta de tesoreria donde entro el dinero segun el medio acordado. La negociacion
     * no guarda un metodo de pago de ventas, asi que se deduce de la configuracion de la
     * empresa; cuando la eleccion no es inequivoca no se registra y se avisa en el log.
     */
    private function treasuryAccountFor(CommercialNegotiation $negotiation): ?TreasuryAccount
    {
        return match ($negotiation->payment_method) {
            'billetera_digital' => $this->negotiationWalletAccount($negotiation),
            'enlace' => $this->walletAccountForLink($negotiation),
            'mercadopago' => $this->mercadoPagoAccount(),
            'transferencia' => $this->bankAccountForNegotiation($negotiation),
            'efectivo' => TreasuryAccount::query()->active()->cash()->first(),
            default => null,
        };
    }

    /**
     * Cuenta de la billetera elegida en la negociacion. Si se marcaron varias, se
     * usa la que ofrece enlace de pago (por ahi entro el dinero); si no hay una
     * sola clara, no se registra para no atribuirlo a la cuenta equivocada.
     */
    private function negotiationWalletAccount(CommercialNegotiation $negotiation): ?TreasuryAccount
    {
        $billeteras = $negotiation->companyBilleteras;

        if ($billeteras->isEmpty()) {
            return $this->walletAccountForLink($negotiation);
        }

        $conEnlace = $billeteras->filter(fn (CompanyBilletera $billetera) => (bool) $billetera->has_payment_link);

        $elegida = match (true) {
            $conEnlace->count() === 1 => $conEnlace->first(),
            $billeteras->count() === 1 => $billeteras->first(),
            default => null,
        };

        if (! $elegida) {
            return null;
        }

        $account = TreasuryAccount::query()
            ->active()
            ->wallets()
            ->where('company_billetera_id', $elegida->id)
            ->first();

        if ($account) {
            return $account;
        }

        try {
            return app(TreasuryAccountSyncService::class)->ensureForWallet($elegida);
        } catch (\Throwable $e) {
            Log::warning('[Commercial] No se pudo crear la cuenta de tesoreria de la billetera '.$elegida->id.': '.$e->getMessage());

            return null;
        }
    }

    /**
     * Cuenta de un enlace de pago: si la URL delata la pasarela (MercadoPago,
     * Culqi, Yape, Plin) se usa esa billetera; si no, la unica con enlace.
     */
    private function walletAccountForLink(CommercialNegotiation $negotiation): ?TreasuryAccount
    {
        $link = mb_strtolower(trim((string) $negotiation->payment_link));

        $pasarela = match (true) {
            str_contains($link, 'mercadopago'),
            str_contains($link, 'mpago') => 'MERCADOPAGO',
            str_contains($link, 'culqi') => 'CULQI',
            str_contains($link, 'yape') => 'YAPE',
            str_contains($link, 'plin') => 'PLIN',
            default => null,
        };

        if (! $pasarela) {
            return $this->walletAccountWithPaymentLink();
        }

        return $this->walletAccountByName($pasarela) ?? $this->walletAccountWithPaymentLink();
    }

    /** Cuenta de la unica billetera que ofrece enlace de pago: por ahi se cobro. */
    private function walletAccountWithPaymentLink(): ?TreasuryAccount
    {
        $billeteras = CompanyBilletera::query()
            ->where('status', true)
            ->where('has_payment_link', true)
            ->get();

        if ($billeteras->count() !== 1) {
            return null;
        }

        return TreasuryAccount::query()
            ->active()
            ->wallets()
            ->where('company_billetera_id', $billeteras->first()->id)
            ->first();
    }

    /**
     * Cuenta de MercadoPago. Si el libro aún no la tiene, se crea a partir del
     * catálogo de billeteras: es la pasarela con la que trabaja el sistema.
     */
    private function mercadoPagoAccount(): ?TreasuryAccount
    {
        $account = $this->walletAccountByName('MERCADOPAGO');

        if ($account) {
            return $account;
        }

        try {
            return app(TreasuryAccountSyncService::class)->ensureMercadoPago();
        } catch (\Throwable $e) {
            Log::warning('[Commercial] No se pudo crear la cuenta de MercadoPago: '.$e->getMessage());

            return null;
        }
    }

    /** Cuenta de una billetera por su nombre corto (por ejemplo MERCADOPAGO). */
    private function walletAccountByName(string $shortName): ?TreasuryAccount
    {
        return TreasuryAccount::query()
            ->active()
            ->wallets()
            ->whereHas('companyBilletera.billetera', function ($query) use ($shortName) {
                $query->where('short_name', $shortName);
            })
            ->first();
    }

    /** Cuenta bancaria de la transferencia: la recomendada o la unica de la empresa. */
    private function bankAccountForNegotiation(CommercialNegotiation $negotiation): ?TreasuryAccount
    {
        if ($negotiation->recommended_bank_account_id) {
            return TreasuryAccount::query()
                ->active()
                ->banks()
                ->where('bank_account_id', (int) $negotiation->recommended_bank_account_id)
                ->first();
        }

        $accounts = TreasuryAccount::query()->active()->banks()->get();

        return $accounts->count() === 1 ? $accounts->first() : null;
    }

    /**
     * Crea el cronograma de cuotas en cuentas por cobrar a partir del cronograma acordado
     * en la negociacion. La primera cuota (pago inicial) queda registrada como pagada.
     */
    private function createInstallmentSchedule(CommercialNegotiation $negotiation, Sale $sale): void
    {
        $schedule = $negotiation->schedule ?? [];

        if (! is_array($schedule) || count($schedule) === 0) {
            throw new \Exception('La negociacion no tiene un cronograma de cuotas registrado.');
        }

        foreach ($schedule as $index => $row) {
            $amount = (int) round((float) ($row['amount'] ?? 0));
            $isFirst = $index === 0;

            SalePaymentSchedule::create([
                'sale_id' => $sale->id,
                'installment_number' => $index + 1,
                'payment_date' => $row['due_date'] ?? Carbon::now()->format('Y-m-d'),
                'amount_to_pay' => $amount,
                // La primera cuota (pago inicial) ya fue pagada por el cliente.
                'amount_paid' => $isFirst ? $amount : 0,
                'remaining_amount' => $isFirst ? 0 : $amount,
                'document_id' => null,
                'is_paid' => $isFirst,
            ]);
        }
    }

    private function calculateDateEnd(?string $period, Carbon $dateStart): ?Carbon
    {
        return match ($period) {
            'Mensual' => $dateStart->copy()->addMonth(),
            'Trimestral' => $dateStart->copy()->addMonths(3),
            'Semestral' => $dateStart->copy()->addMonths(6),
            'Anual' => $dateStart->copy()->addYear(),
            'Semanal' => $dateStart->copy()->addWeek(),
            'Diario' => $dateStart->copy()->addDay(),
            'Prueba gratuita', 'Única Vez' => null,
            default => null,
        };
    }

    private function statuses(): array
    {
        return [
            ['value' => 'pendiente', 'label' => 'Pendiente', 'color' => 'secondary'],
            ['value' => 'confirmada', 'label' => 'Confirmada', 'color' => 'primary'],
            ['value' => 'aprobada', 'label' => 'Aprobada', 'color' => 'success'],
            ['value' => 'completada', 'label' => 'Proceso completado', 'color' => 'success'],
            ['value' => 'rechazada', 'label' => 'Rechazada', 'color' => 'danger'],
            ['value' => 'cancelada', 'label' => 'Cancelada', 'color' => 'dark'],
        ];
    }

    private function paymentMethods(): array
    {
        return [
            ['value' => 'yape', 'label' => 'Yape'],
            ['value' => 'mercadopago', 'label' => 'Mercado Pago'],
            ['value' => 'transferencia', 'label' => 'Transferencia bancaria'],
            ['value' => 'enlace', 'label' => 'Enlace de pago'],
            // Negociacion gratuita: total 0, el cliente no paga nada.
            ['value' => 'gratis', 'label' => 'Gratis'],
        ];
    }
}
