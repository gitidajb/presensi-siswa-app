<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleDriveFile extends Model
{
    protected $fillable = [
        'google_file_id',
        'folder',
        'filename',
        'mime',
        'size',
        'web_view_link',
        'web_content_link',
    ];
}