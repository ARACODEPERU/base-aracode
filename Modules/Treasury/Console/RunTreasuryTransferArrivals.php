<?php

namespace Modules\Treasury\Console;

use Illuminate\Console\Command;
use Modules\Treasury\Services\TreasuryTransferService;

/**
 * Registra en el libro los abonos de transferencias cuya fecha de llegada ya venció.
 */
class RunTreasuryTransferArrivals extends Command
{
    protected $signature = 'treasury:run-transfer-arrivals';

    protected $description = 'Registra las llegadas programadas de transferencias de tesorería';

    public function handle(TreasuryTransferService $service): int
    {
        $result = $service->processDueArrivals();

        $this->info("Llegadas registradas: {$result['processed']}; con error: {$result['failed']}");

        return self::SUCCESS;
    }
}
