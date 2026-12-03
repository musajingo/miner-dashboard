<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Miner pages require confirmed 2FA.
 */
class EnsureTwoFactorEnabled
{
    /**
     * Send users without confirmed 2FA to the security settings to turn it on.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->hasEnabledTwoFactorAuthentication()) {
            // Not a flash: the password-confirm step before the settings page would use it up.
            $request->session()->put('two_factor.notice', __('Enable 2FA to manage miners.'));

            return redirect()->route('security.edit');
        }

        return $next($request);
    }
}
