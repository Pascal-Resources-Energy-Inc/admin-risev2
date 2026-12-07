<?php

namespace App\Scopes;

use App\Support\MfiAccess;
use Illuminate\Database\Eloquent\Builder;

trait HasMfiAccess
{
    protected static function bootHasMfiAccess()
    {
        static::addGlobalScope('assigned_mfis', function (Builder $query) {
            $assignments = MfiAccess::assignments();
            if ($assignments !== null) {
                MfiAccess::constrain($query, $query->getModel()->getTable() . '.mfi', $assignments);
            }
        });

        static::saving(function ($model) {
            abort_unless(MfiAccess::allows($model->mfi), 403, 'You do not have access to this MFI.');
        });
    }
}
