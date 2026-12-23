<?php

namespace App\Support;

use Illuminate\Http\Request;

final class LynceusGate
{
    private static ?string $rootOverride = null;

    public static function useRoot(string $path): void
    {
        self::$rootOverride = rtrim($path, '/');
    }

    public static function rootPath(): string
    {
        if (self::$rootOverride !== null && self::$rootOverride !== '') {
            return self::$rootOverride;
        }

        if (function_exists('config')) {
            try {
                return rtrim((string) config('lynceus.gate_path', base_path('lynceus-gate')), '/');
            } catch (\Throwable) {
                // Early public/index.php may call this before the container is ready.
            }
        }

        return rtrim(dirname(__DIR__, 2).'/lynceus-gate', '/');
    }

    public static function isSafeSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
    }

    public static function slugFromPath(string $path): ?string
    {
        if (! preg_match('#^/articles/([^/]+)(?:/index\.html)?/?$#', $path, $matches)) {
            return null;
        }

        $slug = strtolower(rawurldecode($matches[1]));

        return self::isSafeSlug($slug) ? $slug : null;
    }

    public static function campaignPath(string $slug): string
    {
        return self::rootPath().'/'.$slug;
    }

    public static function indexPath(?string $slug = null): string
    {
        if ($slug === null || $slug === '') {
            return '';
        }

        return self::campaignPath($slug).'/index.php';
    }

    public static function isDeployed(?string $slug = null): bool
    {
        $index = self::indexPath($slug);

        return $index !== '' && is_file($index);
    }

    public static function requestPath(Request|string $request): string
    {
        $path = $request instanceof Request
            ? '/'.ltrim($request->path(), '/')
            : (parse_url($request, PHP_URL_PATH) ?: '/');

        return $path === '//' ? '/' : $path;
    }

    public static function shouldHandleRequest(Request|string $request): bool
    {
        if (! empty($_SERVER['LYNCEUS_WHITE_RENDER'])) {
            return false;
        }

        $path = self::requestPath($request);
        if (self::slugFromPath($path) !== null) {
            return true;
        }

        $query = $request instanceof Request
            ? (string) $request->getQueryString()
            : (string) (parse_url($request, PHP_URL_QUERY) ?? '');
        parse_str($query, $params);
        if (($params['clo'] ?? null) !== 'verdict_update') {
            return false;
        }

        return in_array($path, ['/index.php', '/'], true) && self::slugFromReferer() !== null;
    }

    public static function slugFromReferer(): ?string
    {
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($referer === '') {
            return null;
        }

        return self::slugFromPath(parse_url($referer, PHP_URL_PATH) ?: '');
    }

    public static function resolveSlug(Request|string|null $request = null): ?string
    {
        $path = $request === null
            ? self::requestPath((string) ($_SERVER['REQUEST_URI'] ?? '/'))
            : self::requestPath($request);

        return self::slugFromPath($path) ?? self::slugFromReferer();
    }

    public static function run(?string $slug = null): never
    {
        $slug ??= self::resolveSlug();
        if ($slug === null || ! self::isSafeSlug($slug)) {
            self::fail(404, 'Not Found');
        }

        $index = self::indexPath($slug);
        if (! is_file($index)) {
            self::fail(503, 'Service Unavailable');
        }

        if (! defined('CLO_ROOT')) {
            define('CLO_ROOT', self::campaignPath($slug));
        }

        $_SERVER['LYNCEUS_LARAVEL_PUBLIC'] = public_path();
        $_SERVER['LYNCEUS_LARAVEL_ROOT'] = base_path();
        $_SERVER['LYNCEUS_GATE_SLUG'] = $slug;

        require $index;
        exit;
    }

    public static function serveGateAsset(string $path): bool
    {
        if (! preg_match('#^/assets/js/([a-zA-Z0-9._-]+)$#', $path, $matches)) {
            return false;
        }

        $file = self::findGateAsset($matches[1]);
        if ($file === null) {
            return false;
        }

        header('Content-Type: application/javascript; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        readfile($file);

        return true;
    }

    public static function findGateAsset(string $basename): ?string
    {
        $root = self::rootPath();
        $direct = $root.'/assets/js/'.$basename;
        if (is_file($direct)) {
            return $direct;
        }

        foreach (glob($root.'/*/assets/js/'.$basename) ?: [] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public static function bootLaravelForWhiteRender(): void
    {
        $app = app();
        if ($app->bound('view')) {
            return;
        }

        $bootstrappers = [
            \Illuminate\Foundation\Bootstrap\HandleExceptions::class,
            \Illuminate\Foundation\Bootstrap\RegisterFacades::class,
            \Illuminate\Foundation\Bootstrap\RegisterProviders::class,
            \Illuminate\Foundation\Bootstrap\BootProviders::class,
        ];

        if (! $app->hasBeenBootstrapped()) {
            array_unshift(
                $bootstrappers,
                \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class,
                \Illuminate\Foundation\Bootstrap\LoadConfiguration::class,
            );
        } elseif (! $app->bound('config')) {
            array_unshift(
                $bootstrappers,
                \Illuminate\Foundation\Bootstrap\LoadConfiguration::class,
            );
        }

        $app->bootstrapWith($bootstrappers);
    }

    public static function localWhitePath(string $target): ?string
    {
        $target = trim($target);
        if ($target === '') {
            return null;
        }

        $path = $target;
        $query = '';
        if (preg_match('#^https?://#i', $target) === 1) {
            $parts = parse_url($target);
            if (! is_array($parts) || empty($parts['host'])) {
                return null;
            }
            $path = (string) ($parts['path'] ?? '/');
            $query = (string) ($parts['query'] ?? '');
        } elseif (str_starts_with($target, '/')) {
            $split = explode('?', $target, 2);
            $path = $split[0];
            $query = $split[1] ?? '';
        } else {
            return null;
        }

        $path = '/'.ltrim($path, '/');
        $normalized = self::normalizeWhiteArticlePath($path);
        if ($normalized === null) {
            return null;
        }

        return $query !== '' ? $normalized.'?'.$query : $normalized;
    }

    public static function articleSlugFromWhitePath(string $target): ?string
    {
        $local = self::localWhitePath($target);
        if ($local === null) {
            return null;
        }

        $path = (string) (parse_url($local, PHP_URL_PATH) ?: '');
        if (! preg_match('#^/articles?/([a-z0-9]+(?:-[a-z0-9]+)*)(?:/index\.html)?$#', $path, $matches)) {
            return null;
        }

        return $matches[1];
    }

    public static function normalizeWhiteArticlePath(string $path): ?string
    {
        $path = '/'.ltrim($path, '/');
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        if (str_contains($path, '..')) {
            return null;
        }

        if (! preg_match('#^/articles?/([a-z0-9]+(?:-[a-z0-9]+)*)(/index\.html)?$#', $path, $matches)) {
            return null;
        }

        $prefix = str_starts_with($path, '/articles/') ? '/articles/' : '/article/';

        return $prefix.$matches[1].($matches[2] ?? '');
    }

    private static function fail(int $status, string $message): never
    {
        if (! empty($_SERVER['LYNCEUS_VIA_MIDDLEWARE'])
            && function_exists('app')
            && app()->bound(\Illuminate\Contracts\Debug\ExceptionHandler::class)
            && app()->hasBeenBootstrapped()) {
            abort($status, $message);
        }

        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
        exit;
    }
}
