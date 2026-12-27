<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait CariNama
{
    /** Kolom yang berisi nama orang. */
    public function kolomNama(): string
    {
        return 'nama';
    }

    /**
     * Cocokkan setiap kata yang diketik dengan awal salah satu kata pada nama
     * (nama depan, tengah, atau belakang).
     */
    public function scopeCariNama(Builder $query, string $kata): void
    {
        $words = preg_split('/\s+/u', str_replace(['%', '_', '\\'], ' ', $kata), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $query->where(fn (Builder $query) => $query
                ->where($this->kolomNama(), 'like', $word.'%')
                ->orWhere($this->kolomNama(), 'like', '% '.$word.'%'));
        }
    }
}
