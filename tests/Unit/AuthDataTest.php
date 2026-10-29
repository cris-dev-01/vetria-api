<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Actions\Auth\StartSessionAction;
use App\Data\Auth\LoginData;
use App\Data\Auth\RequestLinkData;
use App\Data\Auth\VerifyLinkData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class AuthDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_dtos_are_hydrated_from_validated_data(): void
    {
        $login = LoginData::from(['email' => 'ana@example.com', 'password' => 'secret']);
        $link = RequestLinkData::from(['email' => 'ana@example.com']);
        $verify = VerifyLinkData::from(['token' => 'abc']);

        $this->assertSame('ana@example.com', $login->email);
        $this->assertSame('secret', $login->password);
        $this->assertSame('ana@example.com', $link->email);
        $this->assertSame('abc', $verify->token);
    }

    public function test_start_session_action_authenticates_the_user_and_regenerates_the_session_id(): void
    {
        $user = User::factory()->create();

        $store = $this->app['session.store'];
        $store->start();
        $request = Request::create('/api/login', 'POST');
        $request->setLaravelSession($store);
        $this->app->instance('request', $request);
        $before = $store->getId();

        app(StartSessionAction::class)->handle($user);

        $this->assertNotNull($user->fresh()->last_logged_in_at);
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotSame($before, $store->getId());
    }
}
