<?php

namespace Pterodactyl\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Auth\AuthManager;

class RedirectIfAuthenticated
{
    /**
     * RedirectIfAuthenticated constructor.
     */
    public function __construct(private AuthManager $authManager)
    {
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, \Closure $next, ?string $guard = null): mixed
    {
        // A root administrator may preview the real login GET page without logging out.
        // POST login actions retain the ordinary guest restriction.
        if ($request->isMethod('GET') && $request->path()==='auth/login'
            && $request->query('raptor_preview')==='1' && $request->user()?->root_admin) {
            return $next($request);
        }
        if ($this->authManager->guard($guard)->check()) {
            return redirect()->route('index');
        }

        return $next($request);
    }
}
