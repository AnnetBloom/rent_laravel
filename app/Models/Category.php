<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Aimeos\Nestedset\NodeTrait;

class Category extends Model
{
    use NodeTrait;

    protected $fillable = [
        'name',
        'slug',
        'parent_id',
    ];

    /**
     * Оптимизация удаления NestedSet.
     * Отключает загрузку и удаление каждого потомка по отдельности.
     * Теперь все вложенные подкатегории удалятся ОДНИМ быстрым SQL-запросом.
     */
    protected function shouldFireDescendantEvents(): bool
    {
        return false;
    }

    /**
     * для автоматических действий
     */
    protected static function boot()
    {
        parent::boot();
    }

    /*public function products()
    {
        return $this->hasMany(Product::class);
    }*/
}


/**
 * $parent = App\Models\Category::create(['name' => 'Электроника']);
 * App\Models\Category::create(['name' => 'Смартфоны', 'parent_id' => $parent->id]);
 * 
 */
