<?php

/**
 * Include-mode white renderer for Worldframe.
 * Gate sets LYNCEUS_WHITE_TARGET to a same-site article path:
 * /article/{slug}, /articles/{slug}/, /articles/{slug}/index.html
 * Keep the browser URL unchanged: Inertia reads REQUEST_URI as the page URL.
 */

use App\Support\LynceusGate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

$laravel_public = (string) ($_SERVER['LYNCEUS_LARAVEL_PUBLIC'] ?? '');
$laravel_root = (string) ($_SERVER['LYNCEUS_LARAVEL_ROOT'] ?? '');
if ($laravel_root === '' || ! is_file($laravel_root.'/vendor/autoload.php')) {
    foreach ([dirname(__DIR__), dirname(__DIR__, 2)] as $candidate) {
        if (is_file($candidate.'/vendor/autoload.php') && is_file($candidate.'/bootstrap/app.php')) {
            $laravel_root = $candidate;
            break;
        }
    }
}
if ($laravel_public === '' && $laravel_root !== '') {
    $laravel_public = $laravel_root.'/public';
}

if ($laravel_root === '' || ! is_file($laravel_root.'/vendor/autoload.php')) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Service Unavailable';
    exit;
}

if (! function_exists('app')) {
    require $laravel_root.'/vendor/autoload.php';
    $app = require $laravel_root.'/bootstrap/app.php';
}

$target = (string) ($_SERVER['LYNCEUS_WHITE_TARGET'] ?? '');
$local = class_exists(LynceusGate::class) ? LynceusGate::localWhitePath($target) : null;
if ($local === null) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Not Found</title></head><body></body></html>';
    exit;
}

$_SERVER['LYNCEUS_WHITE_RENDER'] = '1';
$_SERVER['LYNCEUS_WHITE_TARGET'] = $local;
$_SERVER['LYNCEUS_LARAVEL_PUBLIC'] = $laravel_public;
$_SERVER['LYNCEUS_LARAVEL_ROOT'] = $laravel_root;
$_SERVER['DOCUMENT_ROOT'] = $laravel_public;
$_SERVER['SCRIPT_FILENAME'] = $laravel_public.'/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

LynceusGate::bootLaravelForWhiteRender();

$kernel = app(Kernel::class);
$request = Request::capture();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
exit;
