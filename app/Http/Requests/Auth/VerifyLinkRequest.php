<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyLinkRequest extends FormRequest
{
    /**
     * Only requests from the configured frontend origins get a session (Sanctum stateful domains).
     * Checked before redeeming so a request that cannot start a session never consumes the link.
     */
    public function authorize(): bool
    {
        return $this->hasSession();
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
        ];
    }
}
