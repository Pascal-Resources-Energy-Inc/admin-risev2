<?php

namespace App\Support;

class MfiAccess
{
    /** Null means that the current user is not restricted by MFI. */
    public static function assignments()
    {
        $user = auth()->user();
        if (!$user || $user->role !== 'Admin' || !is_array($user->assigned_mfis) || !$user->assigned_mfis) {
            return null;
        }

        return array_values(array_unique(array_map(function ($name) {
            return mb_strtolower(trim((string) $name));
        }, $user->assigned_mfis)));
    }

    public static function allows($mfi)
    {
        $assignments = static::assignments();
        return $assignments === null || in_array(mb_strtolower(trim((string) $mfi)), $assignments, true);
    }

    public static function constrain($query, $column, array $assignments)
    {
        return $query->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(' . $column . '))'), $assignments);
    }

    public static function options($query)
    {
        $assignments = static::assignments();
        if ($assignments !== null) {
            static::constrain($query, 'name', $assignments);
        }
        return $query;
    }

    public static function constrainDealer($query, $dealerColumn, array $assignments)
    {
        return $query->where(function ($query) use ($dealerColumn, $assignments) {
            $query->whereExists(function ($dealer) use ($dealerColumn, $assignments) {
                $dealer->selectRaw('1')->from('dealers')->whereColumn('dealers.user_id', $dealerColumn);
                static::constrain($dealer, 'dealers.mfi', $assignments);
            })->orWhereExists(function ($dealer) use ($dealerColumn, $assignments) {
                $dealer->selectRaw('1')->from('mega_dealers')->whereColumn('mega_dealers.user_id', $dealerColumn)
                    ->whereNull('mega_dealers.deleted_at');
                static::constrain($dealer, 'mega_dealers.mfi', $assignments);
            });
        });
    }

    public static function constrainUser($query, $userColumn, array $assignments)
    {
        return $query->where(function ($query) use ($userColumn, $assignments) {
            foreach (['dealers', 'mega_dealers', 'clients', 'center_chiefs'] as $table) {
                $query->orWhereExists(function ($profile) use ($table, $userColumn, $assignments) {
                    $profile->selectRaw('1')->from($table)->whereColumn($table . '.user_id', $userColumn);
                    if ($table === 'mega_dealers') {
                        $profile->whereNull('mega_dealers.deleted_at');
                    }
                    static::constrain($profile, $table . '.mfi', $assignments);
                });
            }
        });
    }
}
