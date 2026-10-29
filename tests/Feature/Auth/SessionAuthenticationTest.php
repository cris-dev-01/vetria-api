<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithFrontendOrigin;
use Tests\TestCase;

class SessionAuthenticationTest extends TestCase
{
    use InteractsWithFrontendOrigin;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['cors.allowed_origins' => [self::FRONTEND_ORIGIN]]);
        $this->fromFrontend();
    }

    public function test_csrf_cookie_endpoint_sets_the_xsrf_cookie(): void
    {
        $response = $this->get('/sanctum/csrf-cookie');

        $response->assertNoContent();
        $response->assertCookie('XSRF-TOKEN');
    }

    public function test_the_current_user_is_returned_for_an_active_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonStructure(['data' => ['id', 'name', 'last_name', 'email', 'email_verified_at', 'last_logged_in_at']])
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonMissingPath('data.password');
    }

    public function test_protected_routes_without_a_session_return_401_as_json(): void
    {
        $this->getJson('/api/user')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_logout_closes_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->postJson('/api/logout')->assertNoContent();

        $this->assertGuest('web');
    }

    public function test_login_sets_an_http_only_session_cookie(): void
    {
        User::factory()->create(['email' => 'ana@example.com', 'password' => 'secret-password']);

        $response = $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'secret-password'])->assertOk();

        $cookie = collect($response->headers->getCookies())->first(fn ($c) => $c->getName() === config('session.cookie'));
        $this->assertNotNull($cookie, 'La respuesta no establece la cookie de sesión.');
        $this->assertTrue($cookie->isHttpOnly());
    }

    public function test_cors_allows_credentials_only_from_the_configured_frontend_origin(): void
    {
        $this->get('/sanctum/csrf-cookie')
            ->assertHeader('Access-Control-Allow-Origin', self::FRONTEND_ORIGIN)
            ->assertHeader('Access-Control-Allow-Credentials', 'true');

        // El header nunca refleja un origen no configurado, por lo que el navegador bloquea la respuesta para ese origen.
        $response = $this->withHeaders(['Origin' => 'http://evil.example'])->get('/sanctum/csrf-cookie');

        $this->assertNotSame('http://evil.example', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('*', $response->headers->get('Access-Control-Allow-Origin'));
    }
}
