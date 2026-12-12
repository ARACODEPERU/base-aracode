<?php

use App\Models\Modulo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos de la pantalla CMS > LLMs / Robots.
 *
 * `cms_llms_robots` da acceso al listado y a la navegacion.
 * `cms_llms_robots_editar` permite guardar los archivos.
 * Se asignan a los roles de administracion en las bases ya instaladas; el
 * seeder del modulo CMS tambien los crea para instalaciones nuevas.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'cms_llms_robots',
        'cms_llms_robots_editar',
    ];

    private const ROLES = ['webAdmin', 'admin', 'Administrador'];

    public function up(): void
    {
        $modulo = Modulo::where('identifier', 'M005')->first();

        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);

            foreach (self::ROLES as $roleName) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();

                if ($role && ! $role->hasPermissionTo($permission)) {
                    $role->givePermissionTo($permission);
                }
            }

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
        foreach (self::ROLES as $roleName) {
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
