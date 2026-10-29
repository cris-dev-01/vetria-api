<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use Illuminate\Routing\Router;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Tests\TestCase;

class StatefulAuthenticationModeTest extends TestCase
{
    /**
     * The stateful middleware is what adds session, cookies and CSRF verification for the frontend: it must stay
     * in the `api` group (without it, logging in from the SPA would fail for lack of a session).
     */
    public function test_api_group_uses_the_stateful_sanctum_middleware(): void
    {
        $api = app(Router::class)->getMiddlewareGroups()['api'] ?? [];

        $this->assertContains(EnsureFrontendRequestsAreStateful::class, $api);
    }
}
