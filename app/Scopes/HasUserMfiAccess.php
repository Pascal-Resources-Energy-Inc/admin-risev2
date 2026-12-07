<?php

namespace App\Scopes;

use App\Support\MfiAccess;
use Illuminate\Database\Eloquent\Builder;

trait HasUserMfiAccess
{
    protected static function bootHasUserMfiAccess()
    {
        static::addGlobalScope('assigned_mfis', function (Builder $query) {
            $assignments = MfiAccess::assignments();
            if ($assignments !== null) {
                MfiAccess::constrainUser($query, $query->getModel()->getTable() . '.user_id', $assignments);
            }
        });
    }
}
