<?php

namespace App\Support;

// Server-side twin of resources/js/router.js parsePath() — resolves a
// request path to the SPA route { name, params, path } the Inertia App
// page receives as props. Keep both in sync when routes change.
class FrontendRoute
{
    public static function resolve(string $rawPath): array
    {
        $raw = '/'.ltrim($rawPath, '/');
        $parts = array_values(array_filter(explode('/', $raw), fn ($p) => $p !== ''));

        if ($parts === []) {
            return ['name' => 'home', 'params' => [], 'path' => '/'];
        }

        [$first, $second, $third, $fourth] = array_pad($parts, 4, null);

        if ($first === 'sim') {
            if ($second === null) {
                return ['name' => 'sim', 'params' => [], 'path' => '/sim'];
            }
            $params = ['operator' => $second];
            if ($third !== null) {
                $params['prefix'] = $third;
            }
            if ($fourth !== null) {
                $params['digit'] = $fourth;
            }

            return ['name' => 'sim', 'params' => $params, 'path' => $raw];
        }

        if ($first === 'blog' && $second !== null) {
            return ['name' => 'blog-article', 'params' => ['slug' => $second], 'path' => $raw];
        }

        if ($first === 'panel') {
            $sections = ['profile', 'change-password', 'contacts', 'bookmarks', 'messages', 'tickets', 'visits', 'orders', 'addresses', 'wallet', 'notifications', 'sessions'];
            if ($second === null) {
                return ['name' => 'panel', 'params' => ['section' => ''], 'path' => '/panel'];
            }
            if (in_array($second, $sections, true)) {
                return ['name' => 'panel', 'params' => ['section' => $second], 'path' => $raw];
            }

            return ['name' => 'panel', 'params' => ['section' => ''], 'path' => '/panel'];
        }

        if ($first === 'admin') {
            $sections = ['orders', 'catalog', 'users', 'tickets', 'wallet', 'content', 'settings', 'categories', 'campaigns', 'pages', 'groups', 'sessions'];
            if ($second === null) {
                return ['name' => 'admin', 'params' => ['section' => ''], 'path' => '/admin'];
            }
            if ($second === 'login') {
                return ['name' => 'admin-login', 'params' => [], 'path' => $raw];
            }
            if ($second === 'orders' && $third !== null && $fourth === 'label') {
                return ['name' => 'admin-label', 'params' => ['code' => $third], 'path' => $raw];
            }
            if ($second === 'pages' && $third !== null) {
                return ['name' => 'admin-builder', 'params' => ['pageId' => $third], 'path' => $raw];
            }
            if (in_array($second, $sections, true)) {
                return ['name' => 'admin', 'params' => ['section' => $second], 'path' => $raw];
            }

            return ['name' => 'admin', 'params' => ['section' => ''], 'path' => '/admin'];
        }

        if ($first === 'p' && $second !== null) {
            return ['name' => 'landing', 'params' => ['slug' => $second], 'path' => $raw];
        }

        $known = ['phones', 'accessories', 'cart', 'checkout', 'landline', 'domain', 'pricing', 'detector', 'blog', 'login'];
        if (in_array($first, $known, true)) {
            return ['name' => $first, 'params' => [], 'path' => $raw];
        }

        return ['name' => 'home', 'params' => [], 'path' => '/'];
    }
}
