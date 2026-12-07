<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TransactionDetail extends Model
{
    use \App\Scopes\HasDealerMfiAccess;

    protected static function boot()
    {
        parent::boot();
        static::addGlobalScope('assigned_customer_mfis', function ($query) {
            $assignments = \App\Support\MfiAccess::assignments();
            if ($assignments !== null) {
                $query->where(function ($query) use ($assignments) {
                    $query->whereNull('transaction_details.client_id')->orWhereExists(function ($client) use ($assignments) {
                        $client->selectRaw('1')->from('clients')->whereColumn('clients.id', 'transaction_details.client_id');
                        \App\Support\MfiAccess::constrain($client, 'clients.mfi', $assignments);
                    });
                });
            }
        });
    }
    public function dealer()
    {
        return $this->belongsTo(User::class,'dealer_id','id');
    }
    
    public function customer()
    {
        return $this->belongsTo(Client::class,'client_id','id');
    }
    
    public function client()
    {
        return $this->belongsTo(Client::class,'client_id','id');
    }
    
    public function product()
    {
        return $this->belongsTo(Product::class,'product_id','id');
    }

    public function adDealer()
    {
        return $this->belongsTo(Dealer::class,'dealer_id','user_id');
    }   
}
