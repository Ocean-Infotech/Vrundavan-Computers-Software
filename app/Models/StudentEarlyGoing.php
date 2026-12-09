<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentEarlyGoing extends Model
{
    use SoftDeletes;

    protected $table = 'student_early_goings';

    protected $fillable = [
        'student_id',
        'gr_no',
        'date',
        'time',
        'reason',
        'faculty_id',
        'updated_by',
        'deleted_by',
    ];

    public function student()
    {
        return $this->belongsTo(Admission::class, 'student_id');
    }

    public function faculty()
    {
        return $this->belongsTo(User::class, 'faculty_id');
    }
}

