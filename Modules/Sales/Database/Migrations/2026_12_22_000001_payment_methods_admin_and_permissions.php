<?php

use App\Models\Modulo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Cuenta de Tesorería destino para un método de pago y permisos del
     * mantenimiento de métodos de pago (Ventas > Administración).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('payment_methods', 'treasury_account_id')) {
            Schema::table('payment_methods', function (Blueprint $table) {
                $table->unsignedBigInteger('treasury_account_id')
                    ->nullable()
                    ->after('bank_account_id')
                    ->comment('Cuenta de tesorería donde cae el dinero de este método');
                $table->index('treasury_account_id');
            });
        }

        $names = [
            'sale_medios_pago' => 'Ver métodos de pago',
            'sale_medios_pago_nuevo' => 'Crear método de pago',
            'sale_medios_pago_editar' => 'Editar método de pago',
            'sale_medios_pago_eliminar' => 'Eliminar método de pago',
        ];

        $role = Role::find(1);
        $modulo = Modulo::where('identifier', 'M002')->first();

        foreach ($names as $name => $description) {
            $permission = Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);

            if ($role && ! $role->hasPermissionTo($name)) {
                $role->givePermissionTo($permission);
            }

            if ($modulo) {
                $exists = DB::table('model_has_permissions')
                    ->where('permission_id', $permission->id)
                    ->where('model_type', Modulo::class)
                    ->where('model_id', $modulo->identifier)
                    ->exists();

                if (! $exists) {
                    DB::table('model_has_permissions')->insert([
                        'permission_id' => $permission->id,
                        'model_type' => Modulo::class,
                        'model_id' => $modulo->identifier,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payment_methods', 'treasury_account_id')) {
            Schema::table('payment_methods', function (Blueprint $table) {
                $table->dropIndex(['treasury_account_id']);
                $table->dropColumn('treasury_account_id');
            });
        }

        $names = [
            'sale_medios_pago',
            'sale_medios_pago_nuevo',
            'sale_medios_pago_editar',
            'sale_medios_pago_eliminar',
        ];

        $ids = Permission::whereIn('name', $names)->pluck('id')->all();

        if (! empty($ids)) {
            DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
            Permission::whereIn('id', $ids)->delete();
        }
    }
};
