<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name_en',
        'category',
        'base_unit',
        'package_size',
        'price_bdt',
        'price_unit',
        'last_updated_at',
        'source_note',
    ];

    protected $casts = [
        'base_unit' => 'string',
        'price_unit' => 'string',
        'package_size' => 'decimal:3',
        'price_bdt' => 'decimal:2',
        'last_updated_at' => 'date',
    ];

    public function recipeIngredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }
}