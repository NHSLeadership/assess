<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\ProfileApiService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileIsComplete
{
    public function __construct(private readonly ProfileApiService $profileApi) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('profile-incomplete')) {
            return $next($request);
        }

        if ($this->profileApi->missingMandatoryFields() !== []) {
            return redirect()->route('profile-incomplete');
        }

        return $next($request);
    }
}
