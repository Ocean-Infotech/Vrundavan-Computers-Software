<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RojmedDenomination extends Model
{
    protected $fillable = [
        'date',
        'note_value',
        'note_count',
        'total',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'note_value' => 'integer',
        'note_count' => 'integer',
        'total' => 'decimal:2',
    ];
}
