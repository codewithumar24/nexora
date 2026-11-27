<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Country extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'dial_code',
        'currency',
        'region',
        'is_supported',
    ];

    protected function casts(): array
    {
        return [
            'is_supported' => 'boolean',
        ];
    }

    public $timestamps = false;
}
