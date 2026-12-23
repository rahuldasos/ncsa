<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class PageUrls
{
    public const BUILT_IN_SLUGS = [
        'about-us', 'mission-vision', 'recognition', 'facilities',
        'international-student-support', 'privacy-policy', 'terms-and-conditions',
        'refund-policy', 'shipping-policy',
    ];

    public static function isReserved(string $slug): bool
    {
        if (in_array($slug, self::BUILT_IN_SLUGS, true)) return false;
        if (in_array($slug, ['app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'storage', 'tests', 'tools', 'vendor', 'node_modules', 'public', 'assets', 'build', 'artisan', 'cgi-bin'], true)) return true;

        foreach (Route::getRoutes() as $route) {
            if ($route->getName() === 'public.page') continue;
            $first = explode('/', $route->uri())[0];
            if ($first === $slug) return true;
            if (str_contains($first, '{') && $route->matches(Request::create('/'.$slug, 'GET'))) return true;
        }

        return false;
    }

    public static function path(string $slug): string
    {
        // Keep pre-existing pages with reserved slugs reachable at their old URL.
        return (self::isReserved($slug) ? 'pages/' : '').$slug;
    }

    public static function normalizePath(string $path): string
    {
        return preg_match('~^/?pages/([a-z0-9]+(?:-[a-z0-9]+)*)/?$~', $path, $match)
            ? self::path($match[1]) : $path;
    }
}
