<?php

namespace Modules\Ai\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Modules\Ai\Entities\AiAgentQuery;
use Modules\Ai\Entities\AiUsage;
use Modules\Ai\Support\AccesoIa;
use Modules\Ai\Support\AiModules;

/**
 * Consumo de IA: quién la usa, con qué proveedor y modelo, tokens y costo.
 *
 * Los filtros se comparten entre la pantalla y las exportaciones para que el
 * archivo descargado coincida exactamente con lo que se ve en pantalla.
 */
class AiConsumoController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->filtros($request);
        $canSeeCost = AccesoIa::puedeVerCostoReal($request->user());
        $canSeeSale = AccesoIa::puedeVerPrecioVenta($request->user());

        if (! Schema::hasTable('ai_usages')) {
            return Inertia::render('Ai::Consumo/Index', [
                'usages' => ['data' => [], 'links' => [], 'total' => 0],
                'totals' => ['requests' => 0, 'tokens' => 0, 'cost' => null, 'sale_cost' => null],
                'filters' => $filters,
                'users' => [],
                'agentQueries' => null,
                'agents' => [],
                'modules' => [],
                'models' => [],
                'sinTabla' => true,
                'canSeeCost' => $canSeeCost,
                'canSeeSale' => $canSeeSale,
            ]);
        }

        $query = $this->consulta($filters);
        $totals = $this->totales(clone $query);
        $totals['cost'] = $canSeeCost ? $totals['cost'] : null;
        $totals['sale_cost'] = $canSeeSale ? $this->totalVenta(clone $query) : null;

        $usages = $query->latest('id')->paginate(25)->withQueryString();
        $usages->through(fn (AiUsage $usage) => $this->fila($usage, $canSeeCost, $canSeeSale));

        $userIds = AiUsage::query()->whereNotNull('user_id')->distinct()->pluck('user_id');

        $users = User::query()
            ->whereIn('id', $userIds)
            ->with('person')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'nombre' => $user->person?->full_name ?: $user->name,
            ])
            ->sortBy('nombre')
            ->values()
            ->all();

        // Historial de los agentes especializados: pregunta, respuesta, tokens
        // y costo de cada consulta.
        $agentQueries = null;

        if (Schema::hasTable('ai_agent_queries')) {
            $agentQueries = $this->consultaAgentes($filters)
                ->latest('id')
                ->paginate(25, ['*'], 'agent_page')
                ->withQueryString();

            $agentQueries->through(fn (AiAgentQuery $query) => $this->filaAgente($query, $canSeeCost, $canSeeSale));
        }

        return Inertia::render('Ai::Consumo/Index', [
            'usages' => $usages,
            'totals' => $totals,
            'filters' => $filters,
            'users' => $users,
            'agentQueries' => $agentQueries,
            'agents' => $this->agentes(),
            'modules' => $this->modulos(),
            'models' => $this->modelos(),
            'sinTabla' => false,
            'canSeeCost' => $canSeeCost,
            'canSeeSale' => $canSeeSale,
        ]);
    }

    /**
     * Exporta el consumo filtrado como CSV compatible con Excel.
     */
    public function exportarCsv(Request $request)
    {
        abort_unless(Schema::hasTable('ai_usages'), 404);

        $canSeeCost = AccesoIa::puedeVerCostoReal($request->user());
        $canSeeSale = AccesoIa::puedeVerPrecioVenta($request->user());

        $usages = $this->consulta($this->filtros($request))
            ->latest('id')
            ->limit(10000)
            ->get();

        $nombre = 'consumo-ia-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($usages, $canSeeCost, $canSeeSale) {
            $salida = fopen('php://output', 'w');

            // BOM UTF-8: Excel abre las tildes correctamente.
            fwrite($salida, "\xEF\xBB\xBF");

            // Las columnas de precios solo salen si el usuario puede verlas.
            $cabecera = [
                'Fecha', 'Usuario', 'Módulo', 'Proveedor', 'Modelo', 'Agente', 'Pantalla',
                'Tokens entrada', 'Tokens salida', 'Tokens total',
            ];

            if ($canSeeCost) {
                $cabecera[] = 'Costo real USD';
            }

            if ($canSeeSale) {
                $cabecera[] = 'Precio usuario USD';
            }

            $cabecera[] = 'Estado';
            fputcsv($salida, $cabecera, ';');

            foreach ($usages as $usage) {
                $fila = $this->fila($usage, $canSeeCost, $canSeeSale);

                $valores = [
                    $fila['fecha'],
                    $fila['usuario'],
                    $fila['modulo'] ?: '',
                    $fila['proveedor'],
                    $fila['modelo'],
                    $fila['agente'] ?: '',
                    $fila['pantalla'] ?: '',
                    $fila['prompt_tokens'],
                    $fila['completion_tokens'],
                    $fila['total_tokens'],
                ];

                if ($canSeeCost) {
                    $valores[] = number_format($fila['costo'], 10, '.', '');
                }

                if ($canSeeSale) {
                    $valores[] = $fila['precio_venta'] !== null
                        ? number_format($fila['precio_venta'], 10, '.', '')
                        : '';
                }

                $valores[] = $fila['estado'];
                fputcsv($salida, $valores, ';');
            }

            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Exporta el consumo filtrado a PDF (máximo 2000 filas).
     */
    public function exportarPdf(Request $request)
    {
        abort_unless(Schema::hasTable('ai_usages'), 404);

        $canSeeCost = AccesoIa::puedeVerCostoReal($request->user());
        $canSeeSale = AccesoIa::puedeVerPrecioVenta($request->user());

        $query = $this->consulta($this->filtros($request));
        $totales = $this->totales(clone $query);
        $totales['cost'] = $canSeeCost ? $totales['cost'] : null;
        $totales['sale_cost'] = $canSeeSale ? $this->totalVenta(clone $query) : null;
        $usages = $query->latest('id')->limit(2000)->get();

        $pdf = Pdf::loadView('ai::consumo.pdf', [
            'filas' => $usages->map(fn (AiUsage $usage) => $this->fila($usage, $canSeeCost, $canSeeSale))->all(),
            'totales' => $totales,
            'filtros' => $this->filtros($request),
            'generado' => now()->format('d/m/Y H:i'),
            'canSeeCost' => $canSeeCost,
            'canSeeSale' => $canSeeSale,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('consumo-ia-' . now()->format('Ymd-His') . '.pdf');
    }

    /**
     * @return array{user_id: ?int, provider: ?string, module: ?string, model: ?string, agent: ?string, desde: ?string, hasta: ?string}
     */
    private function filtros(Request $request): array
    {
        return [
            'user_id' => $request->integer('user_id') ?: null,
            'provider' => in_array($request->input('provider'), ['openai', 'gemini', 'deepseek'], true)
                ? (string) $request->input('provider')
                : null,
            'module' => $this->texto($request->input('module'), 40),
            'model' => $this->texto($request->input('model'), 100),
            'agent' => $this->texto($request->input('agent'), 120),
            'desde' => $this->fecha($request->input('desde')),
            'hasta' => $this->fecha($request->input('hasta')),
        ];
    }

    /**
     * Módulos con consumo registrado, en orden alfabético.
     *
     * @return array<int, array{codigo: string, nombre: string}>
     */
    private function modulos(): array
    {
        return AiUsage::query()
            ->whereNotNull('module')
            ->distinct()
            ->pluck('module')
            ->map(fn (string $codigo) => [
                'codigo' => $codigo,
                'nombre' => AiModules::etiqueta($codigo) ?? $codigo,
            ])
            ->sortBy('nombre')
            ->values()
            ->all();
    }

    /**
     * Modelos usados, para el filtro.
     *
     * @return array<int, string>
     */
    private function modelos(): array
    {
        return AiUsage::query()
            ->distinct()
            ->orderBy('model')
            ->pluck('model')
            ->all();
    }

    /**
     * Agentes usados: los registrados en el consumo y los del historial.
     *
     * @return array<int, string>
     */
    private function agentes(): array
    {
        $nombres = AiUsage::query()->whereNotNull('agent')->distinct()->pluck('agent');

        if (Schema::hasTable('ai_agent_queries')) {
            $nombres = $nombres->merge(
                AiAgentQuery::query()->distinct()->pluck('agent_name')
            );
        }

        return $nombres
            ->filter(fn (?string $nombre) => trim((string) $nombre) !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Consultas del historial de agentes con los mismos filtros de fecha.
     *
     * @param  array{user_id: ?int, provider: ?string, module: ?string, model: ?string, agent: ?string, desde: ?string, hasta: ?string}  $filters
     */
    private function consultaAgentes(array $filters): Builder
    {
        $query = AiAgentQuery::query()->with('user.person');

        if ($filters['agent']) {
            $query->where('agent_name', $filters['agent']);
        }

        if ($filters['desde']) {
            $query->where('created_at', '>=', $filters['desde'] . ' 00:00:00');
        }

        if ($filters['hasta']) {
            $query->where('created_at', '<=', $filters['hasta'] . ' 23:59:59');
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function filaAgente(AiAgentQuery $query, bool $canSeeCost, bool $canSeeSale): array
    {
        $fila = [
            'id' => $query->id,
            'fecha' => optional($query->created_at)->format('d/m/Y H:i'),
            'agente' => $query->agent_name,
            'usuario' => $query->user?->person?->full_name ?: ($query->user?->name ?: 'Sistema'),
            'pregunta' => $query->question,
            'respuesta' => $query->answer,
            'prompt_tokens' => (int) $query->prompt_tokens,
            'completion_tokens' => (int) $query->completion_tokens,
            'total_tokens' => (int) $query->total_tokens,
            'estado' => $query->status,
            'error' => $query->error,
        ];

        if ($canSeeCost) {
            $fila['costo'] = round((float) $query->cost_usd, 10);
        }

        if ($canSeeSale) {
            $fila['precio_venta'] = $query->sale_cost_usd !== null
                ? round((float) $query->sale_cost_usd, 10)
                : null;
        }

        return $fila;
    }

    /**
     * @param  array{user_id: ?int, provider: ?string, module: ?string, model: ?string, agent: ?string, desde: ?string, hasta: ?string}  $filters
     */
    private function consulta(array $filters): Builder
    {
        $query = AiUsage::query()->with('user.person');

        if ($filters['user_id']) {
            $query->where('user_id', $filters['user_id']);
        }

        if ($filters['provider']) {
            $query->where('provider', $filters['provider']);
        }

        if ($filters['module']) {
            $query->where('module', $filters['module']);
        }

        if ($filters['model']) {
            $query->where('model', $filters['model']);
        }

        if ($filters['agent']) {
            $query->where('agent', $filters['agent']);
        }

        if ($filters['desde']) {
            $query->where('created_at', '>=', $filters['desde'] . ' 00:00:00');
        }

        if ($filters['hasta']) {
            $query->where('created_at', '<=', $filters['hasta'] . ' 23:59:59');
        }

        return $query;
    }

    /**
     * @return array{requests: int, tokens: int, cost: float}
     */
    private function totales(Builder $query): array
    {
        return [
            'requests' => (clone $query)->count(),
            'tokens' => (int) (clone $query)->sum('total_tokens'),
            'cost' => round((float) (clone $query)->sum('cost_usd'), 10),
        ];
    }

    /**
     * Suma del precio de venta al usuario final.
     */
    private function totalVenta(Builder $query): float
    {
        return round((float) (clone $query)->sum('sale_cost_usd'), 10);
    }

    /**
     * @return array<string, mixed>
     */
    private function fila(AiUsage $usage, bool $canSeeCost, bool $canSeeSale): array
    {
        $fila = [
            'id' => $usage->id,
            'fecha' => optional($usage->created_at)->format('d/m/Y H:i'),
            'usuario' => $usage->user?->person?->full_name ?: ($usage->user?->name ?: 'Sistema'),
            'modulo' => AiModules::etiqueta(AiModules::deRegistro($usage->module, $usage->screen)),
            'proveedor' => $usage->provider,
            'modelo' => $usage->model,
            'agente' => $usage->agent,
            'pantalla' => $usage->screen,
            'prompt_tokens' => (int) $usage->prompt_tokens,
            'completion_tokens' => (int) $usage->completion_tokens,
            'total_tokens' => (int) $usage->total_tokens,
            'estado' => $usage->status,
        ];

        if ($canSeeCost) {
            $fila['costo'] = round((float) $usage->cost_usd, 10);
        }

        if ($canSeeSale) {
            $fila['precio_venta'] = $usage->sale_cost_usd !== null
                ? round((float) $usage->sale_cost_usd, 10)
                : null;
        }

        return $fila;
    }

    /**
     * Texto de un filtro: se recorta y se limita al largo de su columna.
     */
    private function texto(mixed $value, int $max): ?string
    {
        $texto = trim((string) $value);

        return $texto !== '' ? mb_substr($texto, 0, $max) : null;
    }

    private function fecha(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
