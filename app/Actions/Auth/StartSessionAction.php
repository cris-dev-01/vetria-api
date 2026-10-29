<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Lorisleiva\Actions\Concerns\AsAction;

class StartSessionAction
{
    use AsAction;

    /**
     * Record the access and start the user's session, regenerating the session id to prevent fixation.
     */
    public function handle(User $user): void
    {
        $user->forceFill(['last_logged_in_at' => now()])->save();

        Auth::guard('web')->login($user);

        request()->session()->regenerate();
    }
}
