<?php

namespace App\Http\Middleware;

use App\Support\LynceusGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LynceusGateMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! empty($_SERVER['LYNCEUS_WHITE_RENDER'])) {
            return $next($request);
        }

        $_SERVER['LYNCEUS_VIA_MIDDLEWARE'] = '1';
        LynceusGate::run(LynceusGate::slugFromPath('/'.$request->path()));
    }
}
