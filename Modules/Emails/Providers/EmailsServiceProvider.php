<?php

namespace Modules\Emails\Providers;

use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Emails\Console\PruneEmailLogs;
use Modules\Emails\Support\EmailConfigurator;
use Modules\Emails\Support\EmailLogRecorder;

class EmailsServiceProvider extends ServiceProvider
{
    protected $moduleName = 'Emails';

    protected $moduleNameLower = 'emails';

    public function boot(): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/Migrations'));

        // Aplica la configuración SMTP guardada en el módulo antes de cualquier envío.
        EmailConfigurator::applyMailConfig();

        // Registra todos los correos enviados (incluidos los de la cola).
        Event::listen(MessageSent::class, [EmailLogRecorder::class, 'handle']);

        if ($this->app->runningInConsole()) {
            $this->commands([
                PruneEmailLogs::class,
            ]);
        }
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            module_path($this->moduleName, 'Config/config.php') => config_path($this->moduleNameLower . '.php'),
        ], 'config');

        $this->mergeConfigFrom(
            module_path($this->moduleName, 'Config/config.php'),
            $this->moduleNameLower,
        );
    }

    protected function registerViews(): void
    {
        $sourcePath = module_path($this->moduleName, 'Resources/views');
        $this->loadViewsFrom([$sourcePath], $this->moduleNameLower);
    }

    protected function registerTranslations(): void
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
}
