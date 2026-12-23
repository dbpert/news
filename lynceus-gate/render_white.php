<?php

/**
 * Include-mode white renderer for Worldframe.
 * Gate sets LYNCEUS_WHITE_TARGET to a same-site /article/... path.
 * Public /article/{slug} stays reachable; this only runs on hard from /articles/{slug}.
 */

use App\Support\LynceusGate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

$target = (string) ($_SERVER['LYNCEUS_WHITE_TARGET'] ?? '');
$local = class_exists(LynceusGate::class) ? LynceusGate::localWhitePath($target) : null;
if ($local === null) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Not Found</title></head><body></body></html>';
    exit;
}

$_SERVER['LYNCEUS_WHITE_RENDER'] = '1';
$_SERVER['REQUEST_URI'] = $local;
$_SERVER['PATH_INFO'] = parse_url($local, PHP_URL_PATH) ?: '/';
$query = parse_url($local, PHP_URL_QUERY);
$_SERVER['QUERY_STRING'] = is_string($query) ? $query : '';

$laravel_public = (string) ($_SERVER['LYNCEUS_LARAVEL_PUBLIC'] ?? dirname(__DIR__).'/public');
$laravel_root = (string) ($_SERVER['LYNCEUS_LARAVEL_ROOT'] ?? dirname(__DIR__));
$_SERVER['DOCUMENT_ROOT'] = $laravel_public;
$_SERVER['SCRIPT_FILENAME'] = $laravel_public.'/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

if (! function_exists('app')) {
    require $laravel_root.'/vendor/autoload.php';
    $app = require $laravel_root.'/bootstrap/app.php';
}

LynceusGate::bootLaravelForWhiteRender();

$kernel = app(Kernel::class);
$request = Request::capture();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
exit;
