<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Stove extends Model
{
    protected $fillable = ['serial_number', 'client_id'];

    protected static function boot()
    {
        parent::boot();
        static::addGlobalScope('assigned_mfis', function ($query) {
            if (\App\Support\MfiAccess::assignments() !== null) {
                $query->where(function ($query) {
                    $query->whereNull('stoves.client_id')->orWhereHas('client');
                });
            }
        });
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }
}
