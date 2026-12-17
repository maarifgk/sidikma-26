<?php

namespace App\Services\Security;

use Illuminate\Support\Facades\Http;

final class TurnstileVerifier
{
    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! config('turnstile.enabled')) {
            return true;
        }

        if (blank($token) || blank(config('turnstile.secret_key'))) {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post(config('turnstile.verify_url'), array_filter([
                'secret' => config('turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ], static fn (mixed $value): bool => filled($value)));
        } catch (\Throwable) {
            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }
}
