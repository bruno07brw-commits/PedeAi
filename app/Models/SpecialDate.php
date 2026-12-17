<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpecialDate extends Model
{
    protected $fillable = ['date', 'name', 'is_open', 'opens_at', 'closes_at'];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
        ];
    }
}
