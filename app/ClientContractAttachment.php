<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ClientContractAttachment extends Model
{
    protected $fillable = [
        'original_name', 'file_path', 'mime_type', 'file_size', 'uploaded_by',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }
}
