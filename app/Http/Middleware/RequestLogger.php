<?php

namespace App\Http\Middleware;

use App\Constants\LogConstant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RequestLogger
{
    /**
     *
     * Summary: Handle an incoming request
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $unlogged = $request->is(...LogConstant::UNLOGGED_INPUT_PATHS);

        Log::info('Incoming Request', [
            'method' => $request->method(),
            'url' => $unlogged ? $request->url() : $request->fullUrl(),
            'ip' => $request->ip(),
            'headers' => collect($request->header())->except(LogConstant::SENSITIVE_HEADERS)->all(),
            'input' => $unlogged ? '[not logged]' : $request->except(LogConstant::SENSITIVE_FIELDS),
        ]);

        return $next($request);
    }
}
