<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TblTransaction extends Model
{
    protected $table = 'tbl_transaction';

    protected $primaryKey = 't_id';

    public $timestamps = false;

    protected $guarded = [];
}
