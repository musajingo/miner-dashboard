<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;

/**
 * When 2FA is turned on, log the user out everywhere else.
 * The current session stays logged in: it just proved the password and a code.
 */
class LogOutOtherSessions
{
    public function __construct(private Request $request) {}

    public function handle(TwoFactorAuthenticationConfirmed $event): void
    {
        /** @var User $user */
        $user = $event->user;

        $currentSessionId = null;

        if ($this->request->hasSession()) {
            $this->request->session()->regenerate();
            $currentSessionId = $this->request->session()->getId();
        }

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $user->getKey())
                ->when($currentSessionId, fn ($query) => $query->where('id', '!=', $currentSessionId))
                ->delete();
        }

        // Stops "remember me" cookies on other devices from logging back in.
        $user->setRememberToken(Str::random(60));
        $user->save();
    }
}
