<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Permiso de la pantalla Textos base (módulo Security).
 *
 * conf_textos permite ver y editar los textos base que usan las pantallas
 * comerciales. Se concede a los roles de administración, igual que el resto de
 * permisos de configuración.
 *
 * Idempotente: si el permiso ya existe no se duplica.
 */
return new class extends Migration
{
    private const PERMISSION = 'conf_textos';

    public function up(): void
    {
        if (! class_exists(Permission::class)) {
            return;
        }

        $permission = Permission::firstOrCreate([
            'name' => self::PERMISSION,
            'guard_name' => 'web',
        ]);

        foreach (['Administrador', 'admin'] as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();

            if ($role && ! $role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }

        $this->linkToModule((int) $permission->id);
    }

    public function down(): void
    {
        if (! class_exists(Permission::class)) {
            return;
        }

        Permission::where('name', self::PERMISSION)
            ->where('guard_name', 'web')
            ->delete();
    }

    /**
     * Enlaza el permiso al módulo de Configuración y seguridad para que el
     * editor de roles lo agrupe ahí en lugar de dejarlo en "Otros permisos".
     */
    private function linkToModule(int $permissionId): void
    {
        $moduleExists = DB::table('modulos')->where('identifier', 'M019')->exists();

        if (! $moduleExists) {
            return;
        }

        $alreadyLinked = DB::table('model_has_permissions')
            ->where('permission_id', $permissionId)
            ->where('model_type', 'App\\Models\\Modulo')
            ->where('model_id', 'M019')
            ->exists();

        if ($alreadyLinked) {
            return;
        }

        DB::table('model_has_permissions')->insertOrIgnore([
            'permission_id' => $permissionId,
            'model_type' => 'App\\Models\\Modulo',
            'model_id' => 'M019',
        ]);
    }
};
