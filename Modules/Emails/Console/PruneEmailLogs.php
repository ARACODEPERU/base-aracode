<?php

namespace Modules\Emails\Console;

use Illuminate\Console\Command;
use Modules\Emails\Entities\EmailLog;
use Modules\Emails\Entities\EmailProtection;
use Modules\Emails\Support\EmailConfigurator;

/**
 * Elimina los correos registrados que superan el plazo de retención.
 *
 * Nunca borra los marcados como protegidos ni los que coinciden con una regla
 * de protección (por correo, dominio o proveedor).
 */
class PruneEmailLogs extends Command
{
    protected $signature = 'emails:prune {--dry-run : Solo muestra cuántos se eliminarían}';

    protected $description = 'Elimina los correos enviados que superan el plazo de retención del módulo Emails';

    public function handle(): int
    {
        if (! EmailLog::tableExists()) {
            $this->info('La tabla de correos del módulo Emails aún no existe.');

            return self::SUCCESS;
        }

        $days = EmailConfigurator::retentionDays();
        $cutoff = now()->subDays($days);
        $rules = EmailProtection::query()->get();

        $deleted = 0;
        $kept = 0;
        $dryRun = (bool) $this->option('dry-run');

        EmailLog::query()
            ->where('sent_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(200, function ($logs) use ($rules, $dryRun, &$deleted, &$kept) {
                foreach ($logs as $log) {
                    if ($log->is_protected) {
                        $kept++;

                        continue;
                    }

                    $reason = EmailProtection::matchesLog($log, $rules);

                    if ($reason) {
                        $kept++;

                        if (! $dryRun) {
                            $log->update([
                                'is_protected' => true,
                                'protection_reason' => $reason,
                            ]);
                        }

                        continue;
                    }

                    if (! $dryRun) {
                        $log->delete();
                    }

                    $deleted++;
                }
            });

        $this->info(($dryRun ? '[Simulación] ' : '') . "Retención: {$days} días. Eliminados: {$deleted}. Conservados por protección: {$kept}.");

        return self::SUCCESS;
    }
}
