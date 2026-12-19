<?php

namespace Modules\Health\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Dental\Entities\DentAppointment;
use Modules\Health\Entities\HealAttention;
use Modules\Health\Entities\HealDoctor;
use Modules\Health\Entities\HealPatient;
use Modules\Health\Support\PendingSignatureReminder;

class HealthController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(): Response
    {
        $doctor = $this->canSeeAllDoctors() ? null : $this->currentDoctor();
        $today = Carbon::today();

        // Citas de hoy (sin canceladas). El doctor solo ve las suyas.
        $appointmentsQuery = DentAppointment::with(['patient', 'doctor'])
            ->whereDate('date_appointmen', $today->toDateString())
            ->where('status', '<>', '0')
            ->when($doctor, fn ($query) => $query->where('doctor_id', $doctor->id))
            ->orderBy('time_appointmen');

        $appointmentsToday = (clone $appointmentsQuery)->count();

        $todayAppointments = (clone $appointmentsQuery)
            ->limit(10)
            ->get()
            ->map(fn (DentAppointment $appointment) => [
                'id' => $appointment->id,
                'time' => $appointment->time_appointmen ? substr((string) $appointment->time_appointmen, 0, 5) : '',
                'patient' => $appointment->patient?->full_name,
                'doctor' => $appointment->doctor?->full_name,
                'status' => (string) $appointment->status,
            ])
            ->values()
            ->all();

        // Atenciones pendientes de firma del usuario (o de todos si es admin).
        $pendingSignaturesQuery = HealAttention::whereNull('signed_at')
            ->when(!$this->canSeeAllDoctors(), function ($query) use ($doctor) {
                if ($doctor) {
                    $query->where('doctor_id', $doctor->id);
                } else {
                    $query->whereRaw('1 = 0');
                }
            });

        $pendingSignaturesCount = (clone $pendingSignaturesQuery)->count();

        return Inertia::render('Health::Dashboard/Index', [
            'today' => $today->toDateString(),
            'stats' => [
                'appointments_today' => $appointmentsToday,
                'pending_signatures' => $pendingSignaturesCount,
                'patients_total' => HealPatient::count(),
            ],
            'todayAppointments' => $todayAppointments,
            'pendingSignatures' => PendingSignatureReminder::items(),
        ]);
    }

    private function canSeeAllDoctors(): bool
    {
        $user = Auth::user();

        return !$user || $user->hasAnyRole(['admin', 'Admin', 'Administrador', 'webAdmin']);
    }

    private function currentDoctor(): ?HealDoctor
    {
        $user = Auth::user();

        if (!$user) {
            return null;
        }

        return HealDoctor::query()
            ->where('user_id', $user->id)
            ->when($user->person_id, function ($query) use ($user) {
                $query->orWhere('person_id', $user->person_id);
            })
            ->first();
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('health::create');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('health::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('health::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        //
    }
}
