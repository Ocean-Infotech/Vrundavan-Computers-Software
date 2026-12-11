<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudFee extends Model
{
    /**
     * Remote DB (vckgujco_bca) — Account Fee Collection / Rojmed fee rows.
     */
    protected $connection = 'stud_fee_db';

    public $table = 'stud_fee';

    protected $primaryKey = 'sfee_id';

    public $timestamps = false;

    protected $guarded = [];
}
