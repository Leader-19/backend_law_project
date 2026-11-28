<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class CategoryCache
{
    public static function version(): int
    {
        return (int) Cache::get('category.cache.version', 1);
    }

    public static function invalidate(): void
    {
        Cache::add('category.cache.version', 1);
        Cache::increment('category.cache.version');
    }
}
