<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Permisos del módulo Emails y migración de las plantillas existentes.
 *
 * Copia las plantillas editadas de `aca_email_templates` (Académico) a la
 * nueva tabla única `emails_templates`, conservando lo que el admin ya había
 * cambiado. Después el catálogo del módulo agrega las plantillas que falten.
 */
return new class extends Migration
{
    private const PERMISSION = 'emails_module';

    public function up(): void
    {
        if (Schema::hasTable('permissions')) {
            foreach (['admin', 'Administrador'] as $roleName) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
                $permission = Permission::firstOrCreate([
                    'name' => self::PERMISSION,
                    'guard_name' => 'web',
                ]);

                if ($role && ! $role->hasPermissionTo($permission)) {
                    $role->givePermissionTo($permission);
                }
            }

            if (Schema::hasTable('model_has_permissions') && Schema::hasTable('modulos')) {
                $permission = Permission::where('name', self::PERMISSION)->first();

                if ($permission) {
                    DB::table('model_has_permissions')->insertOrIgnore([
                        'permission_id' => $permission->id,
                        'model_type' => \App\Models\Modulo::class,
                        'model_id' => 'M024',
                    ]);
                }
            }

            try {
                Artisan::call('permission:cache-reset');
            } catch (\Throwable $exception) {
                // Si el comando no existe todavia, el cache se limpia solo.
            }
        }

        // Copia de plantillas académicas ya editadas (si la tabla existe).
        if (Schema::hasTable('aca_email_templates') && Schema::hasTable('emails_templates')) {
            $rows = DB::table('aca_email_templates')->get();

            foreach ($rows as $row) {
                $exists = DB::table('emails_templates')->where('key', $row->key)->exists();

                if ($exists) {
                    continue;
                }

                DB::table('emails_templates')->insert([
                    'key' => $row->key,
                    'module' => 'Academic',
                    'module_label' => 'Académico',
                    'name' => $row->name,
                    'group' => 'Académico',
                    'description' => $row->description,
                    'view' => $row->view,
                    'subject' => $row->subject,
                    'body' => $row->body,
                    'variables' => $row->variables,
                    'active' => (bool) $row->active,
                    'seeded_at' => $row->seeded_at,
                    'updated_by' => $row->updated_by,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]);
            }
        }

        if (Schema::hasTable('emails_templates')) {
            \Modules\Emails\Support\EmailTemplateSeeder::ensure();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            foreach (['admin', 'Administrador'] as $roleName) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();

                if ($role && $role->hasPermissionTo(self::PERMISSION)) {
                    $role->revokePermissionTo(self::PERMISSION);
                }
            }

            Permission::where('name', self::PERMISSION)->delete();

            try {
                Artisan::call('permission:cache-reset');
            } catch (\Throwable $exception) {
            }
        }
    }
};
