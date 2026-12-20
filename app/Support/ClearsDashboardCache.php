<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * For models the dashboard totals are built from: any save or delete drops the cached totals
 * (HomeController, key 'dashboard_totals'), so the dashboard shows the change at once.
 * Bulk query updates (Model::where()->update()) don't fire model events; forget the key by hand there.
 */
trait ClearsDashboardCache
{
    public static function bootClearsDashboardCache()
    {
        static::saved(fn () => Cache::forget('dashboard_totals'));
        static::deleted(fn () => Cache::forget('dashboard_totals'));
    }
}
