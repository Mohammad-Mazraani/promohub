<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name_en',
        'name_ar',
        'name_fr',
        'slug',
        'icon_path',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function promotions()
    {
        return $this->hasMany(Promotion::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    // Name in the current language: $category->name
    public function getNameAttribute(): string
    {
        $column = 'name_' . app()->getLocale();

        return $this->{$column} ?? $this->name_en;
    }
}
