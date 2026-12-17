<?php

namespace App\Http\Middleware;

use App\Services\JobOffersAccess;
use App\Services\StudentTestimonyAccess;
use App\Support\SupportWhatsapp;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): string|null
    {
        return parent::version($request);
    }

    /**
     * Estado del Modo Super Editor compartido con el frontend.
     *
     * Nunca debe tumbar una respuesta: si las tablas del modo todavía no
     * existen (o el usuario no es admin), se devuelve el modo inactivo.
     *
     * @return array<string, mixed>
     */
    protected function superEditorState(Request $request): array
    {
        try {
            return app(\Modules\Security\Services\SuperEditorService::class)->shareData($request);
        } catch (\Throwable $e) {
            return [
                'can_use' => false,
                'active' => false,
                'expires_at' => null,
                'ttl_minutes' => 30,
                'dirty' => 0,
                'roles' => [],
                'protected_permissions' => [],
                'role' => 'admin',
            ];
        }
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user(),
                'roles' => $request->user() ? $request->user()->roles->pluck('name') : [],
                'permissions' => $request->user() ? $request->user()->getPermissionsViaRoles()->pluck('name') : [],
            ],
            'hasActiveSubscription' => fn () => JobOffersAccess::hasActiveSubscription(
                JobOffersAccess::studentId($request->user())
            ),
            // Acceso a la vista "Ofertas Laborales": curso de pago o suscripcion activa y vigente
            'canViewJobOffers' => fn () => JobOffersAccess::canView($request->user()),
            // Acceso al apartado "Testimonios" del alumno (misma regla de acceso)
            'canLeaveTestimonials' => fn () => StudentTestimonyAccess::canParticipate($request->user()),
            // Enlace de WhatsApp del botón "Necesito Ayuda/Soporte" del alumno (parámetro PE).
            // Null si el parámetro no existe o está vacío: el botón no se muestra.
            'supportWhatsappUrl' => fn () => SupportWhatsapp::url(),
            'ziggy' => function () use ($request) {
                return array_merge((new Ziggy)->toArray(), [
                    'location' => $request->url(),
                ]);
            },
            'flash' => [
                'message' => fn () => $request->session()->get('message'),
                'diagnostics' => fn () => $request->session()->get('diagnostics'),
                'error' => fn () => $request->session()->get('error'),
                'success' => fn () => $request->session()->get('success'),
            ],
            'csrf_token' => fn () => csrf_token(),
            // Estado del Modo Super Editor (activo, borrador pendiente, vencimiento).
            // El frontend no guarda este estado: lo recibe en cada respuesta, así
            // que sobrevive a los reloads que vuelven a montar las directivas.
            'superEditor' => fn () => $this->superEditorState($request),
        ]);
    }
}
