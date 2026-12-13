<?php

namespace Modules\Ai\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Modules\Ai\Entities\AiAgentQuery;
use Modules\Ai\Entities\AiUsage;
use Modules\Ai\Support\AiPricing;

/**
 * Recalcula el costo de los consumos guardados con costo cero.
 *
 * Las consultas registradas antes de cargar la tarifa quedaron en US$ 0. Este
 * comando toma los tokens guardados y aplica la tarifa actual de cada modelo o
 * agente. Solo toca las filas cuyo costo es cero; las demás no cambian. Las
 * filas sin tokens no se pueden calcular y se dejan igual.
 */
class RecalcularCostos extends Command
{
    protected $signature = 'ai:recalcular-costos {--todos : Recalcula también las filas que ya tienen costo}';

    protected $description = 'Recalcula el costo de las consultas de IA guardadas con costo cero';

    public function handle(): int
    {
        $todos = (bool) $this->option('todos');
        $cambiadas = 0;
        $sinTarifa = 0;

        if (! Schema::hasTable('ai_usages')) {
            $this->warn('No existe la tabla ai_usages.');

            return self::FAILURE;
        }

        // El consumo general guarda proveedor y modelo. El historial de agentes
        // guarda el nombre del agente, que es la tarifa en IA → Precios.
        $tablas = [
            'ai_usages' => [AiUsage::class, false],
            'ai_agent_queries' => [AiAgentQuery::class, true],
        ];

        foreach ($tablas as $tabla => [$clase, $esAgente]) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            $consulta = $clase::query()->where('total_tokens', '>', 0);

            if (! $todos) {
                $consulta->where('cost_usd', 0);
            }

            $consulta->chunkById(200, function ($filas) use (&$cambiadas, &$sinTarifa, $esAgente) {
                foreach ($filas as $fila) {
                    $provider = $esAgente ? 'openai' : (string) ($fila->provider ?? 'openai');
                    $model = $esAgente ? (string) $fila->agent_name : (string) $fila->model;

                    $costo = AiPricing::cost(
                        $provider,
                        $model,
                        (int) $fila->prompt_tokens,
                        (int) $fila->completion_tokens
                    );

                    if ($costo <= 0) {
                        $sinTarifa++;

                        continue;
                    }

                    $fila->cost_usd = $costo;
                    $fila->save();
                    $cambiadas++;
                }
            });

            $this->line($tabla . ': revisado');
        }

        $this->info('Filas actualizadas: ' . $cambiadas);
        $this->line('Filas sin tarifa (siguen en cero): ' . $sinTarifa);

        return self::SUCCESS;
    }
}
