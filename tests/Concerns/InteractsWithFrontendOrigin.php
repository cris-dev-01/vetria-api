<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

/**
 * Simulates requests coming from the SPA, which is the only origin Sanctum gives a session to.
 */
trait InteractsWithFrontendOrigin
{
    protected const FRONTEND_HOST = 'localhost:3000';

    protected const FRONTEND_ORIGIN = 'http://localhost:3000';

    protected const CSRF_TOKEN = 'frontend-csrf-token';

    /**
     * Send the following requests as the SPA does: from its origin.
     *
     * The test client keeps no cookies between requests, so a CSRF token cannot survive more than one request.
     * Unless `$enforceCsrf` is set, the CSRF check is skipped to stand in for a browser sending a valid token.
     */
    protected function fromFrontend(bool $enforceCsrf = false): void
    {
        config(['sanctum.stateful' => [self::FRONTEND_HOST]]);

        $this->withHeaders(['Origin' => self::FRONTEND_ORIGIN, 'Referer' => self::FRONTEND_ORIGIN.'/']);

        if (! $enforceCsrf) {
            $this->withoutMiddleware(ValidateCsrfToken::class);
        }
    }
}
