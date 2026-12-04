<?php

use App\Models\Modulo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos del mantenedor de documentos legales del CMS.
 *
 * El listado y la navegación usan `cms_documentos_legales`; las acciones
 * tienen permiso propio para poder darlas o quitarlas por separado desde
 * Configuraciones -> Roles. El seeder del módulo CMS también los crea; esta
 * migración se encarga de las bases ya instaladas.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'cms_documentos_legales',
        'cms_documentos_legales_nuevo',
        'cms_documentos_legales_editar',
        'cms_documentos_legales_publicar',
        'cms_documentos_legales_eliminar',
    ];

    public function up(): void
    {
        $modulo = Modulo::where('identifier', 'M005')->first();
        $creados = [];

        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);

            $creados[] = $permission;

            // Acceso inicial para los roles de administración; el resto puede
            // recibirlo después desde el editor de roles.
            foreach (['webAdmin', 'admin', 'Administrador'] as $roleName) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();

                if ($role && ! $role->hasPermissionTo($permission)) {
                    $role->givePermissionTo($permission);
                }
            }

            // Agrupar el permiso bajo el módulo CMS (M005), igual que hace
            // SeedPermissionsUsersTableSeeder.
            if ($modulo) {
                DB::table('model_has_permissions')->insertOrIgnore([
                    'permission_id' => $permission->id,
                    'model_type' => Modulo::class,
                    'model_id' => $modulo->identifier,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (['webAdmin', 'admin', 'Administrador'] as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();

            if (! $role) {
                continue;
            }

            foreach (self::PERMISSIONS as $name) {
                if ($role->hasPermissionTo($name)) {
                    $role->revokePermissionTo($name);
                }
            }
        }

        Permission::whereIn('name', self::PERMISSIONS)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
