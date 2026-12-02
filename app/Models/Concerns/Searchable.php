<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Model must declare:  protected array $searchable = ['name', 'email'];
 *                      protected array $sortable   = ['id', 'name', 'created_at'];
 */
trait Searchable
{
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            foreach ($this->searchable ?? [] as $column) {
                $q->orWhere($column, 'like', "%{$term}%");
            }
        });
    }

    public function scopeSortBy(Builder $query, ?string $column, ?string $direction = 'asc'): Builder
    {
        $column = in_array($column, $this->sortable ?? ['id'], true) ? $column : 'id';
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($column, $direction);
    }
}