<?php

namespace App\Traits;


use Illuminate\Database\Eloquent\Builder;

trait CommonQueryScopes
{
    /**
     * Filter records by date range
     * 
     **/
    public function scopeFilterByDate(Builder $query, ?string $from = null, ?string $to = null): Builder
    {
        if ($from) {
            $query->whereDate('date', '>=', $from);
        }

        if ($to) {
            $query->whereData('date', '<=', $to);
        }

        return $query;
    }

    /**
     * Search records by title (case-insensitive partial match)
     * 
     */
    public function scopeSeachByTitle(Builder $query, ?string $search = null): Builder
    {
        if ($search) {
            $query->where('title', 'LIKE', '%{$search}%');
        }

        return $query;
    }
}