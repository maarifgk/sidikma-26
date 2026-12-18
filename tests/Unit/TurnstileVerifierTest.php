<?php

namespace Tests\Unit;

use App\Services\Security\TurnstileVerifier;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileVerifierTest extends TestCase
{
    public function test_disabled_turnstile_is_non_blocking(): void
    {
        config(['turnstile.enabled' => false]);

        $this->assertTrue(app(TurnstileVerifier::class)->verify(null));
    }

    public function test_enabled_turnstile_accepts_only_successful_siteverify_response(): void
    {
        config(['turnstile.enabled' => true, 'turnstile.secret_key' => 'test-secret']);
        Http::fakeSequence('challenges.cloudflare.com/*')
            ->push(['success' => true])
            ->push(['success' => false]);

        $this->assertTrue(app(TurnstileVerifier::class)->verify('valid-token', '127.0.0.1'));

        $this->assertFalse(app(TurnstileVerifier::class)->verify('reused-token', '127.0.0.1'));
    }

    public function test_enabled_turnstile_rejects_empty_token_without_calling_cloudflare(): void
    {
        config(['turnstile.enabled' => true, 'turnstile.secret_key' => 'test-secret']);
        Http::preventStrayRequests();

        $this->assertFalse(app(TurnstileVerifier::class)->verify('', '127.0.0.1'));
        Http::assertNothingSent();
    }

    public function test_expired_turnstile_token_is_rejected_by_siteverify_response(): void
    {
        config(['turnstile.enabled' => true, 'turnstile.secret_key' => 'test-secret']);
        Http::fake(['challenges.cloudflare.com/*' => ['success' => false, 'error-codes' => ['timeout-or-duplicate']]]);

        $this->assertFalse(app(TurnstileVerifier::class)->verify('expired-token', '127.0.0.1'));
    }
}
