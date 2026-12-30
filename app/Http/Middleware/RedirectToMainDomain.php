<?php

namespace FleetCart\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RedirectToMainDomain
{
    /**
     * Send visitors of an old domain (or www) to the same page on the main domain.
     *
     * Only page views are redirected: courier webhooks are POST requests and must keep working on the old address.
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethodSafe() && in_array($request->getHost(), config('app.redirect_hosts'), true)) {
            return redirect()->away(rtrim(config('app.url'), '/') . $request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
