<?php

use App\Support\LynceusGate;
use Illuminate\Http\Request;

if (! defined('LARAVEL_START')) {
    define('LARAVEL_START', microtime(true));
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../vendor/autoload.php';

$request_uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$request_path = parse_url($request_uri, PHP_URL_PATH) ?: '/';
$maybe_gate = str_starts_with($request_path, '/articles/')
    || str_starts_with($request_path, '/assets/js/')
    || str_contains($request_uri, 'clo=verdict_update');

if ($maybe_gate) {
    if (is_file(__DIR__.'/../.env')) {
        Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
    }

    $gate_root = (string) ($_ENV['LYNCEUS_GATE_PATH'] ?? getenv('LYNCEUS_GATE_PATH') ?: '');
    LynceusGate::useRoot($gate_root !== '' ? $gate_root : dirname(__DIR__).'/lynceus-gate');

    if (LynceusGate::serveGateAsset($request_path)) {
        exit;
    }

    if (LynceusGate::shouldHandleRequest($request_uri)) {
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->bootstrapWith([
            \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class,
            \Illuminate\Foundation\Bootstrap\LoadConfiguration::class,
        ]);
        LynceusGate::run();
    }
}

$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
