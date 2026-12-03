<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class AttendanceAutomaticPerson extends Model
{
    protected $table = 'core_auto_attendance_group_members';

    protected $fillable = [
        'group_id',
        'referenceable_type',
        'referenceable_id',
    ];

    public function automatic()
    {
        return $this->belongsTo(AttendanceAutomatic::class, 'group_id');
    }

    /** Student (sekarang) atau Teacher (pengembangan berikutnya). */
    public function referenceable()
    {
        return $this->morphTo();
    }
}
