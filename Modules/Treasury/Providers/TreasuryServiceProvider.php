<?php

namespace Modules\Treasury\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Treasury\Console\BackfillTreasuryCommand;
use Modules\Treasury\Console\RetryTreasuryIntegrationCommand;
use Modules\Treasury\Console\RunTreasuryRecurringExpenses;
use Modules\Treasury\Console\RunTreasuryScheduledCharges;
use Modules\Treasury\Console\RunTreasuryWalletTransfers;
use Modules\Treasury\Console\RunTreasuryTransferArrivals;
use Modules\Treasury\Services\PaymentAccountResolver;
use Modules\Treasury\Services\TreasuryIntegrationService;
use Modules\Treasury\Services\TreasuryLedgerService;

class TreasuryServiceProvider extends ServiceProvider
{
    /**
     * @var string $moduleName
     */
    protected $moduleName = 'Treasury';

    /**
     * @var string $moduleNameLower
     */
    protected $moduleNameLower = 'treasury';

    /**
     * Boot the application events.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/Migrations'));

        if ($this->app->runningInConsole()) {
            $this->commands([
                BackfillTreasuryCommand::class,
                RetryTreasuryIntegrationCommand::class,
                RunTreasuryScheduledCharges::class,
                RunTreasuryRecurringExpenses::class,
                RunTreasuryWalletTransfers::class,
                RunTreasuryTransferArrivals::class,
            ]);
        }

        // Cada minuto se encolan los cobros programados y los gastos
        // recurrentes que correspondan. El worker (queue:work) hace el pago.
        $this->app->booted(function () {
            $schedule = $this->app->make(\Illuminate\Console\Scheduling\Schedule::class);

            $schedule->command('treasury:run-scheduled')
                ->everyMinute()
                ->withoutOverlapping()
                ->timezone('America/Lima');

            $schedule->command('treasury:run-recurring')
                ->everyMinute()
                ->withoutOverlapping()
                ->timezone('America/Lima');

            // Abona en las cuentas destino cuando vence el plazo hábil de llegada.
            $schedule->command('treasury:run-transfer-arrivals')
                ->everyMinute()
                ->withoutOverlapping()
                ->timezone('America/Lima');

            // Billeteras con plazo: traslada al banco cuando llega la fecha hábil.
            $schedule->command('treasury:run-wallet-transfers')
                ->everyMinute()
                ->withoutOverlapping()
                ->timezone('America/Lima');
        });
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->register(RouteServiceProvider::class);

        // Servicios del módulo como singletons para reutilizarlos desde Sales
        $this->app->singleton(PaymentAccountResolver::class);
        $this->app->singleton(TreasuryLedgerService::class);
        $this->app->singleton(TreasuryIntegrationService::class);
    }

    /**
     * Register config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->publishes([
            module_path($this->moduleName, 'Config/config.php') => config_path($this->moduleNameLower . '.php'),
        ], 'config');
        $this->mergeConfigFrom(
            module_path($this->moduleName, 'Config/config.php'), $this->moduleNameLower
        );
    }

    /**
     * Register views.
     *
     * @return void
     */
    public function registerViews()
    {
        $viewPath = resource_path('views/modules/' . $this->moduleNameLower);

        $sourcePath = module_path($this->moduleName, 'Resources/views');

        $this->publishes([
            $sourcePath => $viewPath
        ], ['views', $this->moduleNameLower . '-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->moduleNameLower);
    }

    /**
     * Register translations.
     *
     * @return void
     */
    public function registerTranslations()
    {
        $langPath = resource_path('lang/modules/' . $this->moduleNameLower);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
            $this->loadJsonTranslationsFrom($langPath);
        } else {
            $this->loadTranslationsFrom(module_path($this->moduleName, 'Resources/lang'), $this->moduleNameLower);
            $this->loadJsonTranslationsFrom(module_path($this->moduleName, 'Resources/lang'));
        }
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
    {
        return [];
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (\Config::get('view.paths') as $path) {
            if (is_dir($path . '/modules/' . $this->moduleNameLower)) {
                $paths[] = $path . '/modules/' . $this->moduleNameLower;
            }
        }
        return $paths;
    }
}
