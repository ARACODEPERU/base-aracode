<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Tarea para el módulo Académico: Verificar suscripciones vencidas
        // Se ejecutará a las 00:00 (medianoche) en la zona horaria de Chimbote.
        $schedule->command('academic:check-expired-subscriptions')
                    ->dailyAt('00:00')
                    ->timezone('America/Lima');

        // Limpieza del servidor MCP del Académico: códigos OAuth usados o
        // vencidos y auditoría antigua, para que las tablas no crezcan sin tope.
        $schedule->command('academic:prune-mcp-data')
                    ->dailyAt('03:10')
                    ->timezone('America/Lima');

        // Tarea de ventas: Se ejecutará unos minutos DESPUÉS de la tarea académica.
        // Sugiero 10 minutos para dar tiempo a que la primera finalice.
        $schedule->command('sales:daily-tasks')
                    ->dailyAt('00:20') // Cambiado a 00:10
                    ->timezone('America/Lima');

        $schedule->command('integrationhub:run-scheduled')
                    ->everyMinute()
                    ->withoutOverlapping()
                    ->timezone('America/Lima');

        // Avisos de citas de Salud: detecta cada minuto los recordatorios
        // vencidos y los encola (el envio real lo hace el worker de la cola).
        $schedule->command('health:send-appointment-notices')
                    ->everyMinute()
                    ->withoutOverlapping()
                    ->timezone('America/Lima');

        // Google Calendar: reconcilia la Agenda con el calendario del consultorio.
        // Es la red de seguridad de las notificaciones push de Google (que no
        // siempre llegan) y tambien el mecanismo real cuando el sistema esta en
        // local, porque Google solo notifica a URLs HTTPS publicas.
        $schedule->command('health:sync-google-calendar')
                    ->everyFiveMinutes()
                    ->withoutOverlapping()
                    ->timezone('America/Lima');

        // Google Calendar: renueva el canal de notificaciones push antes de que
        // expire (los canales de Google caducan en semanas).
        $schedule->command('health:google-calendar-refresh-channel')
                    ->dailyAt('03:00')
                    ->withoutOverlapping()
                    ->timezone('America/Lima');

        // Medición de almacenamiento para el indicador del dashboard (módulo Security).
        // El resultado queda en caché 24 h; el dashboard puede recalcular manualmente.
        $schedule->command('security:measure-storage')
                    ->dailyAt('01:00')
                    ->timezone('America/Lima');

        // Errores guardados por las alertas (módulo Security): borra los que
        // superan la retención configurada en Seguridad → Alertas para que el
        // contexto de los fallos no llene el disco. La purga se desactiva desde
        // la pantalla (o con retención 0 días).
        $schedule->command('security:prune-error-logs')
                    ->dailyAt('02:00')
                    ->withoutOverlapping()
                    ->timezone('America/Lima');

        // Rendimiento: avisa de imágenes nuevas y pesadas y purga las copias de
        // seguridad que superan la retención del módulo.
        $schedule->command('performance:audit')
                    ->dailyAt('06:10')
                    ->withoutOverlapping()
                    ->timezone('America/Lima');

        // Correos: elimina los enviados que superan el plazo de retención del
        // módulo Emails, respetando las protecciones por correo, dominio,
        // proveedor o marca manual.
        $schedule->command('emails:prune')
                    ->dailyAt('03:30')
                    ->withoutOverlapping()
                    ->timezone('America/Lima');

        // Tipo de cambio SUNAT (vía Migo) para ventas y facturación en dólares.
        // Corre 1 vez al día (después de las 06:00 cuando Migo ya tiene el dato
        // del día actualizado) y el valor queda activo todo el día.
        $schedule->command('sales:fetch-exchange-rate')
                    ->dailyAt('07:30')
                    ->timezone('America/Lima');

        // Consulta asincrona de tickets de resumenes diarios y bajas: SUNAT
        // procesa en segundo plano, asi que el estado se resuelve aqui.
        $schedule->command('sunat:check-tickets')
                    ->everyTenMinutes()
                    ->withoutOverlapping()
                    ->timezone('America/Lima');

    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
        $this->load(base_path('Modules/Sales/Console'));
        $this->load(base_path('Modules/Academic/Console'));
        $this->load(base_path('Modules/Security/Console'));
        $this->load(base_path('Modules/Health/Console'));
        require base_path('routes/console.php');
    }
}
