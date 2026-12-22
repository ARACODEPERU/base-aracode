<?php

namespace Modules\Commercial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mail\CommercialNegotiationConfirmedMail;
use App\Models\BankAccount;
use App\Models\Country;
use App\Models\District;
use App\Models\IdentityDocumentType;
use App\Models\Industry;
use App\Models\Parameter;
use App\Models\PaymentMethod;
use App\Models\Person;
use App\Models\User;
use App\Support\PersonUserPersistenceVerifier;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Academic\Entities\AcaCourse;
use Modules\Academic\Support\CourseSchedule;
use Modules\Commercial\Entities\CommercialNegotiation;
use Modules\Commercial\Entities\CommercialNegotiationInvoice;
use Modules\Commercial\Support\BaseTexts;
use Modules\Commercial\Support\LegalAcceptance;
use Modules\Commercial\Support\LegalChecks;
use Modules\Commercial\Support\NegotiationConfirmedRecipients;

class CommercialNegotiationPublicController extends Controller
{
    public function show($token)
    {
        $negotiation = CommercialNegotiation::with(['items', 'companyBilleteras.billetera'])
            ->where('token', $token)
            ->first();

        abort_unless($negotiation, 404);

        // Si el enlace vencio y aun estaba pendiente, se marca como "No hubo respuesta".
        if ($negotiation->status === 'pendiente'
            && $negotiation->link_expires_at
            && $negotiation->link_expires_at->isPast()) {
            $negotiation->update(['status' => 'sin_respuesta']);
            $negotiation->refresh();
        }

        return Inertia::render('Commercial::Negotiations/Public/Show', [
            'negotiation' => $this->negotiationPayload($negotiation),
            'recommendedBankAccountId' => $negotiation->recommended_bank_account_id,
            // Equivalente en soles para el cliente cuando la negociacion esta en USD.
            'multiCurrencyEnabled' => app(\Modules\Sales\Services\ExchangeRateService::class)->isMultiCurrencyEnabled(),
            'exchangeRate' => (function () {
                try {
                    $rate = app(\Modules\Sales\Services\ExchangeRateService::class)->getCurrentRate('USD');

                    return $rate ? (float) $rate['rate'] : null;
                } catch (\Throwable $e) {
                    return null;
                }
            })(),
            'identityDocumentTypes' => IdentityDocumentType::orderBy('id')->get()
                ->map(fn ($type) => [
                    'id' => $type->id,
                    'description' => $type->description,
                    'sunat_code' => $type->sunat_code,
                    'number_characters' => $type->number_characters,
                    'requires_foreign_location' => $type->requiresForeignLocation(),
                ])
                ->values(),
            'industries' => Industry::select('id', 'description')->orderBy('description')->get(),
            // Cargos en orden alfabetico: el cliente los busca escribiendo.
            'occupations' => DB::table('occupations')->select('id', 'description')->orderBy('description')->get(),
            // Profesiones en orden alfabetico: el cliente las busca escribiendo.
            'professions' => DB::table('professions')->select('id', 'description')->orderBy('description')->get(),
            'countries' => Country::where('status', true)->orderBy('description')->get(['id', 'description']),
            'ubigeo' => $this->ubigeo(),
            'paymentMethodCatalog' => PaymentMethod::with('bankAccount.bank')->get(),
            // Solo las cuentas de la misma moneda de la negociacion.
            'bankAccounts' => BankAccount::with('bank')
                ->where('status', 1)
                ->whereRaw('UPPER(currency_type_id) = ?', [strtoupper((string) ($negotiation->currency ?: 'PEN'))])
                ->get(),
            // Casillas legales visibles, editadas en Configuraciones > Textos base
            // (bloque F): llegan con su texto, su enlace ya resuelto y en el orden
            // en que se muestran en la ficha, filtradas por el curso cuando la
            // negociacion es de un unico curso.
            'legal_checks' => $this->legalChecks($this->negotiationCourseIds($negotiation)),
            // Datos de cada curso de la negociacion (inicio, fin, sesiones y
            // brochure) para el bloque de fechas, y los textos base editables en
            // Configuraciones.
            'course_details' => $this->courseDetails($negotiation),
            // Visibilidad por curso: la ficha solo respeta el check del curso cuando
            // la negociacion es de un unico curso. Con dos o mas cursos manda la
            // configuracion de Textos base.
            'base_texts' => BaseTexts::forNegotiation($this->negotiationCourseIds($negotiation)),
        ]);
    }

    public function store(Request $request, $token)
    {
        $negotiation = CommercialNegotiation::where('token', $token)->firstOrFail();

        // Visibilidad por curso: un solo curso respeta su check; con dos o mas
        // cursos manda Textos base.
        $courseIds = $this->negotiationCourseIds($negotiation);

        // Enlace vencido: se marca como "No hubo respuesta" y se bloquea el envio.
        if ($negotiation->status === 'pendiente'
            && $negotiation->link_expires_at
            && $negotiation->link_expires_at->isPast()) {
            $negotiation->update(['status' => 'sin_respuesta']);
        }

        if (in_array($negotiation->status, ['aprobada', 'cancelada', 'sin_respuesta'])) {
            return response()->json([
                'success' => false,
                'message' => 'Esta negociacion ya no acepta envios.',
            ], 422);
        }

        $data = $request->validate([
            'accepted' => ['required', 'accepted'],
            // Mercado Pago: 'card' (pago con tarjeta) o 'evidence' (el cliente ya pago
            // por fuera y adjunta la captura). En los otros medios no se envia.
            'payment_option' => ['nullable', Rule::in(['card', 'evidence'])],
            // Banco desde el que el cliente hizo la transferencia (debe coincidir con su voucher).
            'transfer_origin_bank' => [Rule::requiredIf(fn () => $negotiation->payment_method === 'transferencia'), 'nullable', 'string', 'max:100'],
            'invoice_type' => ['required', Rule::in(['boleta', 'factura'])],
            'document_type_id' => ['required', 'string', 'exists:identity_document_type,id'],
            'number' => ['required', 'string', 'max:20'],
            'full_name' => ['required_if:document_type_id,6', 'nullable', 'string', 'max:255'],
            'names' => ['required_unless:document_type_id,6', 'nullable', 'string', 'max:255'],
            'father_lastname' => ['required_unless:document_type_id,6', 'nullable', 'string', 'max:255'],
            'mother_lastname' => ['required_unless:document_type_id,6', 'nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'in:M,F'],
            'email' => ['nullable', 'email', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:20'],
            // El multiselect envia el objeto {id, description}: se valida el id por
            // separado. Un texto suelto (pagina en cache) sigue siendo valido.
            'ocupacion' => ['nullable'],
            'ocupacion.id' => ['nullable', 'integer', 'exists:occupations,id'],
            'ocupacion.description' => ['nullable', 'string', 'max:255'],
            // Profesion: mismo formato que el cargo (objeto {id, description} del
            // multiselect o texto suelto de una pagina en cache).
            'profesion' => ['nullable'],
            'profesion.id' => ['nullable', 'integer', 'exists:professions,id'],
            'profesion.description' => ['nullable', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:200'],
            'industry_id' => ['nullable'],
            // El multiselect envia el objeto {id, description}: se valida el id por separado.
            'industry_id.id' => ['nullable', 'integer', 'exists:industries,id'],
            'birthdate' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:255'],
            // Ubicacion: si el documento es extranjero se piden Pais / Depto.-Estado / Ciudad,
            // en caso contrario se usa el ubigeo peruano como en el resto de formularios.
            'ubigeo' => [Rule::requiredIf(fn () => ! IdentityDocumentType::isForeignLocation($request->input('document_type_id'))), 'nullable', 'string', 'max:10'],
            'ubigeo_description' => ['nullable', 'string', 'max:255'],
            'foreign_country_id' => [Rule::requiredIf(fn () => IdentityDocumentType::isForeignLocation($request->input('document_type_id'))), 'nullable', 'integer', 'exists:countries,id'],
            'foreign_state' => [Rule::requiredIf(fn () => IdentityDocumentType::isForeignLocation($request->input('document_type_id'))), 'nullable', 'string', 'max:255'],
            'foreign_city' => [Rule::requiredIf(fn () => IdentityDocumentType::isForeignLocation($request->input('document_type_id'))), 'nullable', 'string', 'max:255'],
            // Boleta a nombre de una tercera persona: el cliente pide que la boleta
            // salga a nombre de otra persona (DNI validado por RENIEC/migo).
            'boleta_documento_tipo' => ['nullable', 'string', 'max:10'],
            'boleta_numero' => ['nullable', 'string', 'max:20'],
            'boleta_nombre' => ['nullable', 'string', 'max:255'],
            'ruc' => ['required_if:invoice_type,factura', 'nullable', 'string', 'size:11'],
            'invoice_razon_social' => ['required_if:invoice_type,factura', 'nullable', 'string', 'max:255'],
            'invoice_direccion' => ['nullable', 'string', 'max:255'],
            'invoice_estado' => ['required_if:invoice_type,factura', 'nullable', 'string', Rule::in(['ACTIVO'])],
            'invoice_condicion' => ['required_if:invoice_type,factura', 'nullable', 'string', Rule::in(['HABIDO'])],
            'invoice_ubigeo' => ['nullable', 'string', 'max:10'],
            'invoice_distrito' => ['nullable', 'string', 'max:255'],
            'invoice_provincia' => ['nullable', 'string', 'max:255'],
            'invoice_departamento' => ['nullable', 'string', 'max:255'],
            // 'nullable' no es decorativo: el navegador envia la clave aunque el bloque del
            // voucher este oculto (Inertia manda los null del formulario como cadena vacia)
            // y con la clave presente la regla 'file' se ejecuta igual sobre el valor nulo
            // y rechaza el envio con un error sobre un campo que el cliente no ve. Con
            // 'nullable' las reglas de archivo solo corren cuando de verdad hay un archivo
            // adjunto; que sea obligatorio o no lo sigue decidiendo 'requiredIf'.
            'voucher' => [Rule::requiredIf(fn () => $this->voucherRequired($negotiation, $request->input('payment_option'))), 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        // Casillas legales: solo se exigen las visibles en la ficha. Una casilla
        // que el negocio oculto no llega al formulario y por eso no se pide.
        $request->validate($this->legalRules($courseIds));

        $isRuc = (string) $data['document_type_id'] === '6';

        $fullName = $isRuc
            ? trim((string) ($data['full_name'] ?? ''))
            : trim(($data['father_lastname'] ?? '') . ' ' . ($data['mother_lastname'] ?? '') . ' ' . ($data['names'] ?? ''));

        $person = Person::where('number', trim($data['number']))
            ->where('document_type_id', $data['document_type_id'])
            ->first();

        $isForeignLocation = IdentityDocumentType::isForeignLocation($data['document_type_id']);

        $industryInput = $data['industry_id'] ?? null;
        $industryId = is_array($industryInput) ? ($industryInput['id'] ?? null) : $industryInput;
        $industry = ! empty($industryId) ? Industry::find($industryId) : null;

        // Cargo u ocupacion: se guarda el texto del catalogo junto a su id.
        [$occupationId, $occupation] = $this->resolveCatalog($data['ocupacion'] ?? null, 'occupations');

        // Profesion: mismo tratamiento que el cargo (texto oficial del catalogo + id).
        [$professionId, $profession] = $this->resolveCatalog($data['profesion'] ?? null, 'professions');

        // El cliente extranjero guarda su ubicacion como "Pais - Estado - Ciudad".
        $foreignCountry = ($isForeignLocation && ! empty($data['foreign_country_id']))
            ? Country::where('id', $data['foreign_country_id'])->value('description')
            : null;

        // La ubicacion se guarda en columnas propias: peruana (ubigeo) o extranjera (pais/estado/ciudad).
        $locationPayload = $isForeignLocation
            ? [
                'ubigeo' => null,
                'ubigeo_description' => trim(($foreignCountry ?? '') . ' - ' . ($data['foreign_state'] ?? '') . ' - ' . ($data['foreign_city'] ?? '')),
                'foreign_country_id' => $data['foreign_country_id'] ?? null,
                'foreign_state' => $data['foreign_state'] ?? null,
                'foreign_city' => $data['foreign_city'] ?? null,
            ]
            : [
                'ubigeo' => $data['ubigeo'] ?? null,
                'ubigeo_description' => $data['ubigeo_description'] ?? null,
                'foreign_country_id' => null,
                'foreign_state' => null,
                'foreign_city' => null,
            ];

        // Solo se pisa la ubicacion guardada cuando el cliente envio datos de ubicacion.
        $hasLocationInput = $isForeignLocation
            ? (! empty($data['foreign_country_id']) || ! empty($data['foreign_state']) || ! empty($data['foreign_city']))
            : (! empty($data['ubigeo']) || ! empty($data['ubigeo_description']));

        $personPayload = array_merge([
            'short_name' => $data['names'] ?? ($fullName ?: $data['full_name']),
            'full_name' => $fullName ?: ($data['full_name'] ?? null),
            'document_type_id' => $data['document_type_id'],
            'number' => trim($data['number']),
            'names' => $data['names'] ?? null,
            'father_lastname' => $data['father_lastname'] ?? null,
            'mother_lastname' => $data['mother_lastname'] ?? null,
            'gender' => $data['gender'] ?? null,
            'email' => $data['email'] ?? null,
            'telephone' => $data['telephone'] ?? null,
            'ocupacion' => $occupation,
            'occupation_id' => $occupationId,
            // people.profession es la columna real del texto (profesion solo vive en
            // client_data, que es un json y no pasa por mass-assignment).
            'profession' => $profession,
            'profession_id' => $professionId,
            'company' => $data['company'] ?? null,
            'industry_id' => $industry?->id,
            'industry' => $industry?->description,
            'birthdate' => $data['birthdate'] ?? null,
            'address' => $data['address'] ?? null,
            'status' => true,
        ], $locationPayload);

        try {
            DB::beginTransaction();

            if ($person) {
                $person->update(array_filter($personPayload, fn ($value) => $value !== null && $value !== ''));

                if ($hasLocationInput) {
                    // Se aplica completo (incluye nulls) para poder pasar de extranjero a Peru y viceversa.
                    $person->update($locationPayload);
                }

                $clientId = $person->id;
            } else {
                $person = Person::create(array_merge($personPayload, [
                    'is_client' => true,
                    'is_provider' => false,
                ]));
                $clientId = $person->id;
            }

            $voucherPath = null;
            if ($request->hasFile('voucher')) {
                $voucherPath = $request->file('voucher')->store('negotiations/vouchers', 'public');

                if ($negotiation->voucher_path) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($negotiation->voucher_path);
                }
            }

            $negotiation->update([
                'status' => 'confirmada',
                'transfer_origin_bank' => $negotiation->payment_method === 'transferencia'
                    ? trim((string) ($data['transfer_origin_bank'] ?? ''))
                    : $negotiation->transfer_origin_bank,
                'client_id' => $clientId,
                'client_data' => array_merge($personPayload, [
                    'full_name' => $fullName ?: ($data['full_name'] ?? null),
                    // La profesion declarada viaja tambien como 'profesion' en el json del
                    // cliente: es la clave que lee el payload del webhook a n8n.
                    'profesion' => $profession,
                    // Mercado Pago liquidado por fuera: el cliente declara el pago y
                    // adjunta su evidencia, no hay transaccion procesada en el sistema.
                    'payment_declared' => $this->paymentDeclared($negotiation, $data['payment_option'] ?? null),
                    // Constancia de los documentos legales aceptados: nombre de cada
                    // aceptación, versión vigente del documento en el CMS, fecha y hora,
                    // datos de la persona, IP, navegador con su versión y ubicación
                    // declarada por el cliente.
                    'legal_accepted' => LegalAcceptance::record($request, [
                        'person' => array_merge(
                            array_filter($personPayload, fn ($value) => $value !== null && $value !== ''),
                            ['person_id' => $clientId]
                        ),
                        'declared_location' => $locationPayload['ubigeo_description'] ?? null,
                        'declared_country' => $isForeignLocation ? $foreignCountry : 'Perú',
                    ], $courseIds),
                ]),
                'voucher_path' => $voucherPath ?: $negotiation->voucher_path,
                // La fecha de emision del comprobante por defecto es la fecha en que el
                // cliente registro sus datos y su evidencia (el admin puede ajustarla luego).
                'document_emission_date' => now()->toDateString(),
                'rejected_reason' => null,
                'verified_by' => null,
                'verified_at' => null,
            ]);

            // Boleta a nombre de terceros: solo se guarda si el cliente la activo
            // y el DNI fue validado (numero + nombre completados por la consulta).
            $boletaTercero = $data['invoice_type'] === 'boleta'
                && ! empty($data['boleta_documento_tipo'])
                && ! empty($data['boleta_numero'])
                && ! empty($data['boleta_nombre']);

            // Negociacion gratuita: no se emite comprobante, asi que no se guarda el pedido
            // de boleta o factura (el cliente ya no elige el tipo en el formulario).
            $isFree = (float) $negotiation->total_price === 0.0;

            if ($isFree) {
                CommercialNegotiationInvoice::where('negotiation_id', $negotiation->id)->delete();
            } else {
                CommercialNegotiationInvoice::updateOrCreate(
                    ['negotiation_id' => $negotiation->id],
                    [
                        'invoice_type' => $data['invoice_type'],
                        'boleta_documento_tipo' => $boletaTercero ? $data['boleta_documento_tipo'] : null,
                        'boleta_numero' => $boletaTercero ? trim($data['boleta_numero']) : null,
                        'boleta_nombre' => $boletaTercero ? trim($data['boleta_nombre']) : null,
                        'ruc' => $data['invoice_type'] === 'factura' ? trim($data['ruc']) : null,
                        'razon_social' => $data['invoice_razon_social'] ?? null,
                        'direccion' => $data['invoice_direccion'] ?? null,
                        'estado' => $data['invoice_estado'] ?? null,
                        'condicion' => $data['invoice_condicion'] ?? null,
                        'ubigeo' => $data['invoice_ubigeo'] ?? null,
                        'distrito' => $data['invoice_distrito'] ?? null,
                        'provincia' => $data['invoice_provincia'] ?? null,
                        'departamento' => $data['invoice_departamento'] ?? null,
                    ]
                );
            }

            $user = User::query()->where('person_id', $person->id)->first();
            if (! $user && $person->email) {
                $user = User::query()->whereRaw('LOWER(email) = ?', [strtolower(trim($person->email))])->first();
            }
            if ($user) {
                $userData = [
                    'name' => $person->names ?: $person->full_name,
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

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            throw $e;
        }

        $this->notifyNegotiationRecipients($negotiation, $person);

        return redirect()->back()->with('success', 'Tu acuerdo fue enviado correctamente. El asesor revisara la confirmacion.');
    }

    public function searchPerson(Request $request, $token)
    {
        CommercialNegotiation::where('token', $token)->firstOrFail();

        $request->validate([
            'document_type_id' => 'nullable|string',
            'number' => 'nullable|string',
        ]);

        $person = Person::query()
            ->when($request->input('number'), function ($query, $number) use ($request) {
                $query->where('number', $number)
                    ->when($request->input('document_type_id'), function ($q, $documentTypeId) {
                        $q->where('document_type_id', $documentTypeId);
                    });
            })
            ->first();

        return response()->json([
            'status' => (bool) $person,
            'person' => $person,
            'message' => $person ? 'Cliente encontrado en la base de datos.' : 'No se encontro el cliente en la base de datos.',
        ]);
    }

    public function validateRuc(Request $request, $token)
    {
        CommercialNegotiation::where('token', $token)->firstOrFail();

        $request->validate([
            'ruc' => ['required', 'string', 'size:11'],
        ]);

        // Replica del metodo consultaRUCmigo del modulo de ventas (ApisnetPeController).
        $baseMigo = 'https://api.migo.pe/api';
        $tokenMigo = Parameter::where('parameter_code', 'P000023')->value('value_default');

        $client = new Client();

        try {
            $response = $client->post($baseMigo . '/v1/ruc', [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'token' => $tokenMigo,
                    'ruc' => $request->input('ruc'),
                ],
                'timeout' => 10,
            ]);

            $data = json_decode($response->getBody(), true);

            return response()->json([
                'success' => true,
                'person' => [
                    'razon_social' => $data['nombre_o_razon_social'],
                    'numero_documento' => $data['ruc'],
                    'direccion' => $data['direccion_simple'],
                    'estado' => $data['estado_del_contribuyente'],
                    'condicion' => $data['condicion_de_domicilio'],
                    'ubigeo' => $data['ubigeo'],
                    'distrito' => $data['distrito'],
                    'provincia' => $data['provincia'],
                    'departamento' => $data['departamento'],
                ],
            ]);
        } catch (ClientException $e) {
            $errorResponse = json_decode($e->getResponse()->getBody()->getContents(), true);
            $message = $errorResponse['message'] ?? 'Error desconocido';

            return response()->json([
                'success' => false,
                'error' => $message,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Ocurrió un error inesperado: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Indica si el correo ingresado ya tiene una cuenta de usuario registrada.
     * Si existe, devuelve los datos de la persona vinculada para precargarlos
     * en el formulario y que el cliente continue con esa misma cuenta.
     */
    public function checkEmail(Request $request, $token)
    {
        CommercialNegotiation::where('token', $token)->firstOrFail();

        $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = trim(strtolower((string) $request->input('email')));

        $user = \App\Models\User::where('email', $email)->first();

        if (! $user) {
            return response()->json([
                'exists' => false,
                'message' => 'El correo no tiene una cuenta registrada.',
            ]);
        }

        $person = $user->person_id ? Person::find($user->person_id) : null;

        return response()->json([
            'exists' => true,
            'has_person' => (bool) $person,
            'person' => $person, // Precarga el formulario con los datos de la cuenta existente.
            'message' => 'Este correo ya tiene una cuenta registrada'
                .($person?->full_name ? ' a nombre de '.$person->full_name : '')
                .'. Puedes continuar con esa cuenta y tus datos se actualizaran en ella.',
        ]);
    }

    /**
     * Consulta un DNI en RENIEC (apis.net.pe, token P000012) y como respaldo en migo.pe
     * (token P000023). Devuelve los nombres separados cuando la fuente los proporciona.
     */
    public function validateDni(Request $request, $token)
    {
        CommercialNegotiation::where('token', $token)->firstOrFail();

        $request->validate([
            'dni' => ['required', 'string', 'digits:8'],
        ]);

        $dni = trim((string) $request->input('dni'));

        // Fuente principal: RENIEC por apis.net.pe (nombres y apellidos separados).
        try {
            $tokenReniec = Parameter::where('parameter_code', 'P000012')->value('value_default');
            $client = new Client(['verify' => false, 'connect_timeout' => 5]);
            $response = $client->request('GET', 'https://api.apis.net.pe/v2/reniec/dni', [
                'headers' => [
                    'Authorization' => 'Bearer '.$tokenReniec,
                    'Referer' => 'https://apis.net.pe/api-consulta-dni',
                    'User-Agent' => 'laravel/guzzle',
                    'Accept' => 'application/json',
                ],
                'query' => ['numero' => $dni],
                'timeout' => 12,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (! empty($data['nombreCompleto']) || ! empty($data['nombres'])) {
                return response()->json([
                    'success' => true,
                    'source' => 'reniec',
                    'person' => [
                        'names' => $data['nombres'] ?? null,
                        'father_lastname' => $data['apellidoPaterno'] ?? null,
                        'mother_lastname' => $data['apellidoMaterno'] ?? null,
                        'full_name' => $data['nombreCompleto'] ?? null,
                        'document_number' => $data['numeroDocumento'] ?? $dni,
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            // Sin token, token vencido o servicio caido: se intenta el respaldo.
        }

        // Respaldo: migo.pe (devuelve el nombre completo en un solo campo).
        try {
            $tokenMigo = Parameter::where('parameter_code', 'P000023')->value('value_default');
            $client = new Client();
            $response = $client->post('https://api.migo.pe/api/v1/dni', [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'token' => $tokenMigo,
                    'dni' => $dni,
                ],
                'timeout' => 10,
            ]);

            $data = json_decode($response->getBody(), true);

            if (! empty($data['nombre'])) {
                return response()->json([
                    'success' => true,
                    'source' => 'migo',
                    'person' => [
                        'names' => null,
                        'father_lastname' => null,
                        'mother_lastname' => null,
                        'full_name' => $data['nombre'],
                        'document_number' => $data['dni'] ?? $dni,
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            // Se reporta como no disponible.
        }

        return response()->json([
            'success' => false,
            'error' => 'No se pudo validar el DNI con RENIEC en este momento. Intenta nuevamente.',
        ]);
    }

    /**
     * Ciudades peruanas (ubigeo) para el formulario publico.
     */
    private function ubigeo()
    {
        return District::join('provinces', 'province_id', 'provinces.id')
            ->join('departments', 'provinces.department_id', 'departments.id')
            ->select(
                'districts.id AS district_id',
                DB::raw("CONCAT(departments.name,'-',provinces.name,'-',districts.name) AS ubigeo_description")
            )
            ->get();
    }

    /**
     * El voucher (imagen) es obligatorio en todos los medios de pago, salvo en
     * Mercado Pago pagando con tarjeta. En Mercado Pago el cliente puede declarar
     * que ya pago por fuera ('evidence'): ahi la imagen vuelve a ser obligatoria,
     * igual que en una transferencia o billetera.
     *
     * En una negociacion gratuita (precio total 0) no hay pago que acreditar, asi que
     * el cliente envia solo sus datos y no se le pide ninguna evidencia.
     */
    private function voucherRequired(CommercialNegotiation $negotiation, ?string $paymentOption): bool
    {
        if ((float) $negotiation->total_price === 0.0) {
            return false;
        }

        if ($negotiation->payment_method !== 'mercadopago') {
            return true;
        }

        return $paymentOption === 'evidence';
    }

    /**
     * Marca el pago declarado por el cliente: Mercado Pago liquidado por fuera y
     * enviado como evidencia. El metodo de pago del registro sigue siendo 'mercadopago'.
     */
    private function paymentDeclared(CommercialNegotiation $negotiation, ?string $paymentOption): bool
    {
        return $negotiation->payment_method === 'mercadopago' && $paymentOption === 'evidence';
    }

    /**
     * Casillas legales visibles en la ficha, con su enlace ya resuelto a URL.
     * El carrito usa el mismo helper para pintar el bloque «Antes de pagar».
     *
     * @param  array<int, int|string>  $courseIds
     * @return array<int, array<string, mixed>>
     */
    private function legalChecks(array $courseIds = []): array
    {
        return LegalChecks::options($courseIds);
    }

    /**
     * Reglas de las aceptaciones legales: solo las casillas visibles en la ficha.
     *
     * @param  array<int, int|string>  $courseIds
     * @return array<string, array<int, string>>
     */
    private function legalRules(array $courseIds = []): array
    {
        return LegalChecks::rules($courseIds);
    }

    /**
     * Cursos asociados a la negociacion. La ficha respeta el check del curso
     * solo cuando hay exactamente un curso; con dos o mas (o ninguno) devuelve
     * la lista vacia y manda solo la configuracion de Textos base.
     *
     * @return array<int, int>
     */
    private function negotiationCourseIds(CommercialNegotiation $negotiation): array
    {
        $courseIds = $negotiation->items
            ->where('item_type', 'course')
            ->pluck('item_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        return count($courseIds) === 1 ? $courseIds : [];
    }

    /**
     * Valor de catalogo elegido en el formulario publico (cargo u ocupacion,
     * profesion).
     *
     * El multiselect envia {id, description}; el texto guardado sale del
     * catalogo (no de lo que venga en la peticion) para que la tabla people
     * quede siempre con el nombre oficial. Un texto suelto (pagina en cache)
     * se respeta tal cual, sin id.
     *
     * @return array{0: ?int, 1: ?string}
     */
    private function resolveCatalog($input, string $table): array
    {
        $id = is_array($input) ? ($input['id'] ?? null) : null;
        $texto = is_array($input) ? ($input['description'] ?? null) : $input;
        $description = is_string($texto) ? trim($texto) : null;

        if (! empty($id)) {
            $oficial = DB::table($table)->where('id', $id)->value('description');

            if ($oficial !== null) {
                return [(int) $id, $oficial];
            }
        }

        return [null, $description ?: null];
    }

    private function negotiationPayload(CommercialNegotiation $negotiation): array
    {
        return [
            'id' => $negotiation->id,
            'token' => $negotiation->token,
            'title' => $negotiation->title,
            'body' => $negotiation->body,
            'total_price' => (float) $negotiation->total_price,
            'currency' => $negotiation->currency,
            'payment_type' => $negotiation->payment_type,
            'initial_amount' => $negotiation->initial_amount !== null ? (float) $negotiation->initial_amount : null,
            'schedule' => $negotiation->schedule,
            'single_payment_days' => $negotiation->single_payment_days,
            // El canal de contacto y el asesor son datos internos: no viajan al
            // navegador del cliente para que no puedan verse en el payload.
            'payment_method' => $negotiation->payment_method,
            'payment_link' => $negotiation->payment_link,
            'status' => $negotiation->status,
            // La constancia de aceptaciones guarda IP y navegador: no viaja al
            // navegador en el payload público de la ficha.
            'client_data' => collect($negotiation->client_data ?? [])
                ->except('legal_accepted')
                ->all(),
            'link_days' => $negotiation->link_days,
            'link_expires_at' => $negotiation->link_expires_at?->toISOString(),
            'voucher_path' => $negotiation->voucher_path,
            'rejected_reason' => $negotiation->rejected_reason,
            'items' => $negotiation->items->map(fn ($item) => [
                // item_id es la llave con la que la ficha cruza cada fila del
                // acuerdo con las fechas de su curso: dos cursos pueden llamarse
                // igual y el titulo no sirve para identificarlos.
                'item_id' => (int) $item->item_id,
                'item_type' => $item->item_type,
                'title' => $item->title,
                'price' => (float) $item->price,
            ])->values(),
            'company_billeteras' => $negotiation->companyBilleteras
                ->map(fn ($cb) => [
                    'id' => $cb->id,
                    'nombre' => $cb->billetera?->full_name,
                    'short_name' => $cb->billetera?->short_name,
                    'titular' => $cb->account_name,
                    'numero' => $cb->account_number,
                    'qr_url' => $cb->qr_image ? asset('storage/' . $cb->qr_image) : null,
                    'tiene_enlace_pago' => (bool) $cb->has_payment_link,
                ])
                ->values(),
        ];
    }

    /**
     * Datos de cada curso de la negociacion (inicio, fin, sesiones y brochure)
     * para la ficha publica.
     *
     * Se envia una entrada por curso: antes llegaba solo el primero y el cliente
     * veia una unica linea de fechas para todos los cursos del acuerdo, con las
     * fechas de un curso que no era el suyo. Una negociacion de solo
     * suscripciones devuelve la lista vacia y la ficha no muestra el bloque D.
     *
     * @return array<int, array<string, mixed>>
     */
    private function courseDetails(CommercialNegotiation $negotiation): array
    {
        $courseItems = $negotiation->items->where('item_type', 'course')->values();

        if ($courseItems->isEmpty()) {
            return [];
        }

        $ids = $courseItems->pluck('item_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $courses = AcaCourse::with('brochure')->whereIn('id', $ids)->get()->keyBy('id');

        // El bloque D es el mismo texto configurable para todos los cursos: solo
        // cambian los marcadores {inicio}, {fin} y {sesiones} de cada uno.
        $template = BaseTexts::forNegotiation($this->negotiationCourseIds($negotiation))['D'] ?? null;

        return $courseItems->map(function ($item) use ($courses, $template) {
            $course = $courses->get((int) $item->item_id);

            if (! $course) {
                return null;
            }

            $inicio = null;

            if (filled($course->course_year) && filled($course->course_month) && filled($course->course_day)) {
                try {
                    $inicio = \Carbon\Carbon::createFromDate(
                        (int) $course->course_year,
                        (int) $course->course_month,
                        (int) $course->course_day
                    )->locale('es')->translatedFormat('j \\d\\e F \\d\\e Y');
                } catch (\Throwable) {
                    $inicio = null;
                }
            }

            $fin = $course->course_end_date
                ? \Carbon\Carbon::parse($course->course_end_date)->locale('es')->translatedFormat('j \\d\\e F \\d\\e Y')
                : null;

            // Un curso asincrono se dicta con clases grabadas: no lleva fechas y en
            // la ficha se muestra «Curso Asíncrono con N clases grabadas» en lugar del
            // bloque de inicio, fin y sesiones en vivo.
            $isAsync = (bool) $course->is_async;
            $classes = $course->sessions_count !== null ? (int) $course->sessions_count : null;

            $dates = [
                'inicio' => $isAsync ? null : $inicio,
                'fin' => $isAsync ? null : $fin,
                'sesiones' => $classes,
                'asincrono' => $isAsync,
                'clases' => $classes,
            ];

            return [
                'item_id' => (int) $item->item_id,
                'inicio' => $dates['inicio'],
                'fin' => $dates['fin'],
                'sesiones' => $dates['sesiones'],
                'dates_text' => $isAsync
                    ? CourseSchedule::asyncLabel($classes) . '.'
                    : ($template ? BaseTexts::fillDates($template, $dates) : null),
                'brochure_url' => filled($course->brochure?->path_file) ? $course->brochure->path_file : null,
            ];
        })->filter()->values()->all();
    }

    /**
     * Notifica que el cliente respondio la negociacion al equipo administrador (los
     * roles del modulo mas el buzon MAIL_ADMIN) y al asesor que la creo. Cada
     * destinatario se encola por separado para que un correo invalido o un fallo
     * puntual no impida notificar a los demas.
     */
    private function notifyNegotiationRecipients(CommercialNegotiation $negotiation, Person $client): void
    {
        // Los destinatarios (roles administradores, buzon MAIL_ADMIN y asesor) se
        // resuelven en NegotiationConfirmedRecipients, que valida y deduplica.
        $recipients = NegotiationConfirmedRecipients::forNegotiation($negotiation);

        if ($recipients === []) {
            // Sin destinatarios el aviso no sale: queda registrado para no perderlo
            // en silencio.
            Log::warning('Negociacion confirmada sin destinatarios para el aviso por correo.', [
                'negotiation_id' => $negotiation->id,
            ]);

            return;
        }

        foreach ($recipients as $email) {
            try {
                Mail::to($email)->queue(new CommercialNegotiationConfirmedMail($negotiation, $client));
            } catch (\Throwable $e) {
                // Un destinatario fallido no debe impedir los demas envios encolados.
                report($e);
            }
        }
    }
}
