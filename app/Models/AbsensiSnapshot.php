<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbsensiSnapshot extends Model
{
    protected $table = 'absensi_snapshots';
    protected $fillable = [
        'absensi_id',
        'snapshot',
    ];
}
