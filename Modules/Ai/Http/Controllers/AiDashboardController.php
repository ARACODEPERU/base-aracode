<?php

namespace Modules\Ai\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Modules\Ai\Entities\AiUsage;
use Modules\Ai\Services\AiBudgetService;
use Modules\Ai\Services\AiUsageRecorder;
use Modules\Ai\Support\AccesoIa;
use Modules\Ai\Support\AiModules;
use Modules\Ai\Support\IaSettings;

/**
 * Panel del módulo de IA: proveedor activo, consumo del mes y últimos usos.
 */
class AiDashboardController extends Controller
{
    public function index(AiUsageRecorder $recorder, AiBudgetService $budgetService)
    {
        $user = request()->user();
        $canSeeCost = AccesoIa::puedeVerCostoReal($user);
        $canSeeSale = AccesoIa::puedeVerPrecioVenta($user);

        $hasTable = Schema::hasTable('ai_usages');

        $base = fn () => AiUsage::query()->where('created_at', '>=', now()->startOfMonth());

        $stats = [
            // El gasto real solo se calcula y se envía al rol admin.
            'spend_month' => $hasTable && $canSeeCost
                ? round((float) $base()->where('status', 'ok')->sum('cost_usd'), 6)
                : null,
            'requests_month' => $hasTable ? $base()->count() : 0,
            'tokens_month' => $hasTable ? (int) $base()->sum('total_tokens') : 0,
            'requests_today' => $hasTable ? AiUsage::query()->where('created_at', '>=', now()->startOfDay())->count() : 0,
            'errors_month' => $hasTable ? $base()->where('status', 'error')->count() : 0,
        ];

        $byProvider = $hasTable
            ? $base()
                ->selectRaw('provider, count(*) as requests, coalesce(sum(total_tokens), 0) as tokens, coalesce(sum(cost_usd), 0) as cost')
                ->groupBy('provider')
                ->orderByDesc('requests')
                ->get()
                ->map(function ($row) use ($canSeeCost) {
                    $fila = [
                        'provider' => $row->provider,
                        'requests' => (int) $row->requests,
                        'tokens' => (int) $row->tokens,
                    ];

                    if ($canSeeCost) {
                        $fila['cost'] = round((float) $row->cost, 6);
                    }

                    return $fila;
                })
                ->all()
            : [];

        $recent = $hasTable
            ? AiUsage::query()
                ->with('user.person')
                ->latest('id')
                ->limit(10)
                ->get()
                ->map(fn (AiUsage $usage) => $this->formatUsage($usage, $canSeeCost, $canSeeSale))
                ->all()
            : [];

        return Inertia::render('Ai::Dashboard/Index', [
            'stats' => $stats,
            'byProvider' => $byProvider,
            'recent' => $recent,
            'budget' => $canSeeCost ? IaSettings::monthlyBudgetUsd() : null,
            'dailyLimit' => IaSettings::dailyLimit(),
            'provider' => IaSettings::provider(),
            'openAiModel' => IaSettings::openAiModel(),
            'geminiModel' => IaSettings::geminiModel(),
            'openAiConfigured' => IaSettings::openAiApiKey() !== null,
            'geminiConfigured' => IaSettings::geminiApiKey() !== null,
            'hasTable' => $hasTable,
            'monthSpend' => $canSeeCost ? $recorder->monthlySpendUsd() : null,
            'budgetState' => $canSeeCost ? $budgetService->estado() : null,
            'budgetAlerts' => $canSeeCost ? $budgetService->alertasRecientes() : [],
            'canSeeCost' => $canSeeCost,
            'canSeeSale' => $canSeeSale,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUsage(AiUsage $usage, bool $canSeeCost, bool $canSeeSale): array
    {
        $persona = $usage->user?->person;

        $fila = [
            'id' => $usage->id,
            'fecha' => optional($usage->created_at)->format('d/m/Y H:i'),
            'usuario' => $persona?->full_name ?: ($usage->user?->name ?: 'Sistema'),
            'modulo' => AiModules::etiqueta(AiModules::deRegistro($usage->module, $usage->screen)),
            'proveedor' => $usage->provider,
            'modelo' => $usage->model,
            'pantalla' => $usage->screen,
            'tokens' => (int) $usage->total_tokens,
            'estado' => $usage->status,
        ];

        if ($canSeeCost) {
            $fila['costo'] = round((float) $usage->cost_usd, 6);
        }

        if ($canSeeSale) {
            $fila['precio_venta'] = $usage->sale_cost_usd !== null
                ? round((float) $usage->sale_cost_usd, 6)
                : null;
        }

        return $fila;
    }
}
