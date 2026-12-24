<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
        $this->assertStringNotContainsString('<script>', $response->getContent(), 'Inline scripts are blocked by the CSP.');
    }

    public function test_api_responses_send_security_headers(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_tokens_expire(): void
    {
        $this->assertGreaterThan(0, config('sanctum.expiration'));
    }

    public function test_login_is_limited_per_account(): void
    {
        User::factory()->create(['email' => 'sam@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'sam@example.com', 'password' => 'wrong'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'sam@example.com', 'password' => 'password'])->assertTooManyRequests();
    }

    public function test_weak_passwords_are_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Sam',
            'email' => 'sam@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertJsonValidationErrors('password');
    }

    public function test_demo_accounts_can_be_deleted_without_a_password(): void
    {
        $user = User::factory()->create(['is_demo' => true]);
        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/me')->assertNoContent();
    }

    public function test_csv_export_cannot_carry_spreadsheet_formulas(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create(['name' => '+cmd|calc']);
        Transaction::factory()->for($user)->for($category)->create(['description' => '=HYPERLINK("http://evil.test")']);
        Sanctum::actingAs($user);

        $csv = $this->get('/api/v1/transactions/export')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+cmd", $csv);
    }
}
