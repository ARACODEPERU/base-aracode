<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Precio de venta al usuario y separación del costo real.
 *
 * - El costo real (lo que cobra el proveedor) solo lo ve el rol `admin`.
 * - El precio de venta (lo que se cobra al usuario final) se guarda aparte y
 *   lo ve el rol que tenga el permiso `ia_precio_venta` (se concede a `admin`
 *   y `Administrador`; después se puede dar a otro rol desde Seguridad).
 * - Cada consumo guarda también su `sale_cost_usd` calculado con esas
 *   tarifas de venta.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_model_prices')) {
            Schema::table('ai_model_prices', function (Blueprint $table) {
                if (! Schema::hasColumn('ai_model_prices', 'sale_input_price_per_million')) {
                    $table->decimal('sale_input_price_per_million', 12, 6)->nullable()->after('output_price_per_million');
                }

                if (! Schema::hasColumn('ai_model_prices', 'sale_output_price_per_million')) {
                    $table->decimal('sale_output_price_per_million', 12, 6)->nullable()->after('sale_input_price_per_million');
                }
            });
        }

        if (Schema::hasTable('ai_speech_prices') && ! Schema::hasColumn('ai_speech_prices', 'sale_price_per_minute')) {
            Schema::table('ai_speech_prices', function (Blueprint $table) {
                $table->decimal('sale_price_per_minute', 12, 8)->nullable()->after('price_per_minute');
            });
        }

        if (Schema::hasTable('ai_usages') && ! Schema::hasColumn('ai_usages', 'sale_cost_usd')) {
            Schema::table('ai_usages', function (Blueprint $table) {
                $table->decimal('sale_cost_usd', 20, 10)->nullable()->after('cost_usd');
            });
        }

        if (Schema::hasTable('ai_agent_queries') && ! Schema::hasColumn('ai_agent_queries', 'sale_cost_usd')) {
            Schema::table('ai_agent_queries', function (Blueprint $table) {
                $table->decimal('sale_cost_usd', 20, 10)->nullable()->after('cost_usd');
            });
        }

        $this->crearPermisoVenta();
    }

    public function down(): void
    {
        if (Schema::hasTable('ai_model_prices')) {
            Schema::table('ai_model_prices', function (Blueprint $table) {
                $table->dropColumn(['sale_input_price_per_million', 'sale_output_price_per_million']);
            });
        }

        if (Schema::hasTable('ai_speech_prices')) {
            Schema::table('ai_speech_prices', function (Blueprint $table) {
                $table->dropColumn('sale_price_per_minute');
            });
        }

        if (Schema::hasTable('ai_usages')) {
            Schema::table('ai_usages', function (Blueprint $table) {
                $table->dropColumn('sale_cost_usd');
            });
        }

        if (Schema::hasTable('ai_agent_queries')) {
            Schema::table('ai_agent_queries', function (Blueprint $table) {
                $table->dropColumn('sale_cost_usd');
            });
        }

        if (Schema::hasTable('permissions')) {
            Permission::where('name', 'ia_precio_venta')->where('guard_name', 'web')->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    /**
     * Crea el permiso para ver y editar el precio de venta al usuario y lo
     * concede a los roles de administración. Se puede asignar a otros roles
     * desde Seguridad → Roles y permisos.
     */
    private function crearPermisoVenta(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $permiso = Permission::firstOrCreate([
            'name' => 'ia_precio_venta',
            'guard_name' => 'web',
        ]);

        foreach (['admin', 'Administrador'] as $rolNombre) {
            $rol = Role::where('name', $rolNombre)->where('guard_name', 'web')->first();

            if ($rol && ! $rol->hasPermissionTo($permiso)) {
                $rol->givePermissionTo($permiso);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
