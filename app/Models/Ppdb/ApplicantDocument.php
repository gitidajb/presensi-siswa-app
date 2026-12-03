<?php

namespace App\Models\Ppdb;

use Illuminate\Database\Eloquent\Model;

class ApplicantDocument extends Model
{
    protected $table = 'ppdb_applicant_documents';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'size' => 'integer',
    ];

    public function applicant()
    {
        return $this->belongsTo(Applicant::class, 'applicant_id');
    }

    public function registrationDocument()
    {
        return $this->belongsTo(RegistrationDocument::class, 'registration_document_id');
    }
}