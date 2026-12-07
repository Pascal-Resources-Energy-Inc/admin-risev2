<?php

namespace App\Scopes;

use App\Support\MfiAccess;
use Illuminate\Database\Eloquent\Builder;

trait HasDealerMfiAccess
{
    protected static function bootHasDealerMfiAccess()
    {
        static::addGlobalScope('assigned_mfis', function (Builder $query) {
            $assignments = MfiAccess::assignments();
            if ($assignments !== null) {
                MfiAccess::constrainDealer($query, $query->getModel()->getTable() . '.dealer_id', $assignments);
            }
        });
    }
}
