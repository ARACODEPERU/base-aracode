<?php

namespace Modules\Integrationhub\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Integrationhub\Emails\BirthdayGreetingMail;
use Modules\Integrationhub\Entities\IntegrationBirthdaySend;
use Modules\Integrationhub\Entities\IntegrationError;
use Modules\Integrationhub\Http\Controllers\IntegrationhubController;
use Modules\Integrationhub\Entities\IntegrationFlowId;

class ProcessBirthdayWhatsapp implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Un solo intento: un reintento duplicaría el saludo. */
    public $tries = 1;

    public string $phone;
    public string $email;
    public string $name;
    public ?string $role;
    public ?int $personId = null;

    /**
     * Create a new job instance.
     */
    public function __construct(string $phone, string $email, string $name, ?string $role = null, ?int $personId = null)
    {
        $this->phone = $phone;
        $this->email = $email;
        $this->name = $name;
        $this->role = $role;
        $this->personId = $personId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $hub = app(IntegrationhubController::class);

        // Control de envío único por persona y día. Si el job llega repetido
        // (reintento, doble despacho), se descarta antes de llamar a la API.
        $send = null;

        if ($this->personId !== null) {
            $send = IntegrationBirthdaySend::firstOrCreate(
                [
                    'person_id' => $this->personId,
                    'sent_on' => now()->toDateString(),
                ],
                ['status' => 'queued']
            );

            $claimed = IntegrationBirthdaySend::where('id', $send->id)
                ->where('status', 'queued')
                ->update(['status' => 'sending', 'updated_at' => now()]);

            if ($claimed === 0) {
                return;
            }
        }

        try {
            // 1. Enviar correo de felicitación de cumpleaños
            //Mail::to($this->email)->send(new BirthdayGreetingMail($this->name));
            $flowId = '1780844285916';

            // Si la persona tiene rol Docente, usar el flow_id específico para docentes sino se presume es ALumno
            if ($this->role === 'Docente') {
                $flowId = IntegrationFlowId::where('key', 'birthday_greeting_teacher')->value('flow_id') ?? '1782495662257';
            }else{
                $flowId = IntegrationFlowId::where('key', 'birthday_greeting')->value('flow_id') ?? '1780844285916';
            }

            // 2. Crear contacto en la API externa e Iniciar flujo de WhatsApp de cumpleaños
            $response = $hub->runEndpoint('create_contact', [
                'phone' => $this->phone,
                'email' => $this->email,
                'first_name' => $this->name,
                'actions' => [
                    [
                        'action' => 'set_field_value',
                        'field_name' => 'Correo_electronico',
                        'value' => $this->email,
                    ],
                    [
                        'action' => 'send_flow',
                        'flow_id' => $flowId
                    ],
                ],
            ], [], true);

            $data = $response->getData(true);
            $statusCode = $data['status_code'] ?? $response->getStatusCode();

            if ($statusCode < 200 || $statusCode >= 300) {
                throw new \RuntimeException('create_contact respondió HTTP ' . $statusCode);
            }

            if ($send) {
                $send->update(['status' => 'sent', 'error_message' => null]);
            }
        } catch (\Throwable $th) {
            if ($send) {
                $send->update([
                    'status' => 'failed',
                    'error_message' => Str::limit($th->getMessage(), 500),
                ]);
            }

            IntegrationError::create([
                'message' => 'ProcessBirthdayWhatsapp: ' . $th->getMessage(),
                'source' => 'ProcessBirthdayWhatsapp',
            ]);
        }
    }
}
