<?php

namespace App\Http\Middleware;

use App\Support\UserImpersonation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff acting as a member may look around, but not change how the member's account is signed in
 * to: that would outlast the acting.
 */
class RefuseWhileImpersonating
{
    public function __construct(private readonly UserImpersonation $impersonation) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_if($this->impersonation->active($request), 403, __('auth.errors.not_while_acting_as'));

        return $next($request);
    }
}
