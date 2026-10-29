<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Data\Auth\LoginData;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

class LoginAction
{
    use AsAction;

    private static ?string $dummyHash = null;

    public function __construct(private readonly StartSessionAction $startSessionSrv) {}

    /**
     * Validate the credentials and start the session.
     *
     * @throws ValidationException
     */
    public function handle(LoginData $data): User
    {
        $user = User::where('email', $data->email)->first();

        // Always verify a hash so the response time does not reveal whether the email exists.
        $hash = $user?->password ?? (self::$dummyHash ??= Hash::make('dummy'));
        $valid = Hash::check($data->password, $hash);

        if ($user === null || ! $valid) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas no son válidas.'],
            ]);
        }

        $this->startSessionSrv->handle($user);

        return $user;
    }
}
