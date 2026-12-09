<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DealerContract extends Model
{
    protected $table = 'dealer_contracts';

    protected $fillable = [
        'dealer_id', 'original_name', 'file_path', 'mime_type', 'file_size', 'uploaded_by',
    ];
}
