<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BankMaster extends Model
{
    use SoftDeletes;

    protected $table = 'bank_masters';

    protected $fillable = [
        'bank_name',
        'account_number',
        'ifsc',
        'details',
        'status',
        'created_by',
        'updated_by',
    ];
}
