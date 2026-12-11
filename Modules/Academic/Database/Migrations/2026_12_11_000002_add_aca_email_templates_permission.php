<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Permiso de la pestaña "Correos del módulo" (Académico).
 *
 * Solo se asigna al rol `admin`, como pidió el negocio: los demás roles no ven
 * ni entran a la pantalla, aunque tengan permisos académicos.
 */
return new class extends Migration
{
    private const PERMISSION = 'aca_email_templates';

    public function up(): void
    {
        Permission::firstOrCreate(['name' => self::PERMISSION, 'guard_name' => 'web']);

        $admin = Role::where('name', 'admin')->first();

        if ($admin && ! $admin->hasPermissionTo(self::PERMISSION)) {
            $admin->givePermissionTo(self::PERMISSION);
        }

        Artisan::call('permission:cache-reset');
    }

    public function down(): void
    {
        $admin = Role::where('name', 'admin')->first();

        if ($admin && $admin->hasPermissionTo(self::PERMISSION)) {
            $admin->revokePermissionTo(self::PERMISSION);
        }

        Permission::where('name', self::PERMISSION)->delete();

        Artisan::call('permission:cache-reset');
    }
};
