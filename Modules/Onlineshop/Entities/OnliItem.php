<?php

namespace Modules\Onlineshop\Entities;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Academic\Entities\AcaCourse;

class OnliItem extends Model
{
    use HasFactory;

    /** Valor de entitie que guarda Productos Web para los cursos. */
    public const COURSE_ENTITIE = 'Modules-Academic-Entities-AcaCourse';

    protected $fillable = [
        'item_id',
        'entitie',
        'category_description',
        'name',
        'description',
        'scor',
        'price',
        'discount',
        'image',
        'status',
        'additional',
        'additional1',
        'additional2',
        'additional3',
        'additional4',
        'additional5'
    ];

    protected static function newFactory()
    {
        return \Modules\Onlineshop\Database\factories\OnliItemFactory::new();
    }

    public function getImageAttribute($value)
    {
        return ($value ? asset('storage/' . $value) : asset($value));
    }
    /**
     * Un curso y su producto web comparten visibilidad. Si se activa o
     * desactiva el producto, el curso cambia igual.
     */
    protected static function booted(): void
    {
        static::updated(function (OnliItem $item) {
            if ($item->wasChanged('status')) {
                $item->syncCourseStatus();
            }
        });
    }

    /** Si el producto web representa un curso del modulo Academico. */
    public function isCourseItem(): bool
    {
        return in_array(trim((string) $this->entitie), [self::COURSE_ENTITIE, AcaCourse::class], true);
    }

    /**
     * Copia el estado del producto web a su curso. Usa el query builder
     * para no disparar eventos de AcaCourse y evitar un ciclo entre modelos.
     */
    public function syncCourseStatus(): void
    {
        if (! $this->isCourseItem()) {
            return;
        }

        AcaCourse::query()
            ->whereKey($this->item_id)
            ->update(['status' => (bool) $this->status]);
    }

    public function images(): HasMany
    {
        return $this->hasMany(OnliItemImage::class, 'item_id');
    }

    public function product(): HasOne
    {
        return $this->hasOne(Product::class, 'id', 'item_id');
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(OnliItemSpecification::class, 'onli_item_id');
    }

    public function course(): HasOne
    {
        return $this->hasOne(AcaCourse::class, 'id', 'item_id');
    }
}
