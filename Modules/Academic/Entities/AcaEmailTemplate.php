<?php

namespace Modules\Academic\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Correo editable del módulo Académico.
 *
 * `key` nunca cambia: los Mailables la usan para buscar su plantilla. Si la
 * fila no existe o no está activa, el correo sale con su Blade original.
 */
class AcaEmailTemplate extends Model
{
    protected $table = 'aca_email_templates';

    protected $fillable = [
        'key',
        'name',
        'description',
        'view',
        'subject',
        'body',
        'variables',
        'active',
        'seeded_at',
        'updated_by',
    ];

    protected $casts = [
        'variables' => 'array',
        'active' => 'boolean',
        'seeded_at' => 'datetime',
    ];

    public function versions()
    {
        return $this->hasMany(AcaEmailTemplateVersion::class, 'template_id')->latest('id');
    }

    /** Indica si la tabla ya existe en esta instalación. */
    public static function tableExists(): bool
    {
        return Schema::hasTable('aca_email_templates');
    }

    /**
     * Plantillas guardadas, indexadas por clave. Devuelve una lista vacía si la
     * tabla todavía no existe, para no romper ningún envío.
     *
     * @return array<string, self>
     */
    public static function keyed(): array
    {
        if (! self::tableExists()) {
            return [];
        }

        return self::query()->get()->keyBy('key')->all();
    }
}
