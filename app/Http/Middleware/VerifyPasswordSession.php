<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Session\Middleware\AuthenticateSession;

class VerifyPasswordSession extends AuthenticateSession
{
    public function handle($request, Closure $next)
    {
        // A legacy session restored by a remember cookie may only contain the user ID.
        // Never initialize that stale session with the user's current password hash.
        if ($request->hasSession() && $request->user()
            && $request->session()->has($this->guard()->getName())
            && ! $this->guard()->viaRemember()
            && ! $request->session()->has('password_hash_'.$this->auth->getDefaultDriver())) {
            $this->logout($request);
        }

        return parent::handle($request, $next);
    }
}
