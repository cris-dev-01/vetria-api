<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithFrontendOrigin;
use Tests\TestCase;

class CsrfProtectionTest extends TestCase
{
    use InteractsWithFrontendOrigin;
    use RefreshDatabase;

    private const CREDENTIALS = ['email' => 'ana@example.com', 'password' => 'secret-password'];

    protected function setUp(): void
    {
        parent::setUp();

        // Laravel omite la verificación CSRF cuando el entorno es "testing"; aquí se quiere comprobarla de verdad.
        $this->app['env'] = 'local';

        User::factory()->create(self::CREDENTIALS);
        $this->fromFrontend(enforceCsrf: true);
    }

    public function test_a_mutating_request_from_the_frontend_without_a_csrf_token_is_rejected(): void
    {
        $this->postJson('/api/login', self::CREDENTIALS)->assertStatus(419);

        $this->assertGuest('web');
    }

    public function test_a_mutating_request_with_a_wrong_csrf_token_is_rejected(): void
    {
        $this->withSession(['_token' => self::CSRF_TOKEN])
            ->withHeader('X-CSRF-TOKEN', 'otro-token')
            ->postJson('/api/login', self::CREDENTIALS)
            ->assertStatus(419);

        $this->assertGuest('web');
    }

    public function test_a_mutating_request_with_a_valid_csrf_token_is_processed(): void
    {
        $this->withSession(['_token' => self::CSRF_TOKEN])
            ->withHeader('X-CSRF-TOKEN', self::CSRF_TOKEN)
            ->postJson('/api/login', self::CREDENTIALS)
            ->assertOk();
    }
}
