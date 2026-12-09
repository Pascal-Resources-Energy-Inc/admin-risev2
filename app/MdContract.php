<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class MdContract extends Model
{
    protected $table = 'md_contracts';

    protected $fillable = [
        'mega_dealer_id', 'original_name', 'file_path', 'mime_type', 'file_size', 'uploaded_by',
    ];
}
