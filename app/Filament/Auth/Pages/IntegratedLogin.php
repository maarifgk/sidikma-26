<?php

namespace App\Filament\Auth\Pages;

use App\Models\User;
use App\Services\SchoolAdminMembershipService;
use App\Services\Security\TurnstileVerifier;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IntegratedLogin extends Login
{
    protected static string $layout = 'filament.auth.layouts.sidikma';

    private ?string $storedEmailForAuthentication = null;

    public function authenticate(): ?LoginResponse
    {
        if (config('turnstile.enabled') && ! app(TurnstileVerifier::class)->verify(
            data_get($this->data, 'turnstile_token'),
            request()->ip(),
        )) {
            throw ValidationException::withMessages([
                'data.turnstile_token' => 'Verifikasi keamanan kedaluwarsa atau tidak valid. Silakan coba lagi.',
            ]);
        }

        // Use the stored email for the guard as PostgreSQL compares email case-sensitively.
        $email = strtolower(trim((string) data_get($this->data, 'email')));
        $this->storedEmailForAuthentication = User::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->value('email');

        $this->upgradeLegacyPasswordHash();

        $response = parent::authenticate();

        if (! $response instanceof LoginResponse) {
            return null;
        }

        $user = Filament::auth()->user();

        if ($user instanceof User) {
            app(SchoolAdminMembershipService::class)->sync($user);

            if ((Filament::getCurrentOrDefaultPanel()->getId() === 'app') && $user->isAdminInduk()) {
                session()->put('url.intended', url('/admin'));
            } elseif ((Filament::getCurrentOrDefaultPanel()->getId() === 'admin') && (! $user->isAdminInduk())) {
                session()->put('url.intended', url('/app'));
            }
        }

        return $response;
    }

    /**
     * Keep the validated form email clean while supporting legacy rows that
     * contain surrounding whitespace or use a different letter case.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[\SensitiveParameter] array $data): array
    {
        return [
            'email' => $this->storedEmailForAuthentication ?? strtolower(trim((string) ($data['email'] ?? ''))),
            'password' => $data['password'],
        ];
    }

    private function upgradeLegacyPasswordHash(): void
    {
        $email = strtolower(trim((string) data_get($this->data, 'email')));
        $password = (string) data_get($this->data, 'password');

        if ($email === '' || $password === '') {
            return;
        }

        $user = User::query()->whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();

        if (! $user || Hash::info((string) $user->password)['algoName'] !== 'unknown') {
            return;
        }

        if (hash_equals((string) $user->password, $password)) {
            DB::table('users')->where('id', $user->id)->update([
                'password' => Hash::make($password),
                'updated_at' => now(),
            ]);
        }
    }

    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        if (
            ($user instanceof User)
            && (Filament::getCurrentOrDefaultPanel()->getId() === 'admin')
            && $user->canAccessPanel(Filament::getPanel('app'))
        ) {
            return true;
        }

        return parent::isUserAllowedToAccessPanel($user);
    }

    public function hasLogo(): bool
    {
        // Logo ditampilkan satu kali oleh layout SIDIKMA khusus.
        return false;
    }

    public function form(Schema $schema): Schema
    {
        $components = [
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
        ];

        if (config('turnstile.enabled')) {
            $components[] = TextInput::make('turnstile_token')->hidden()->dehydrated();
        }

        $components[] = $this->getRememberFormComponent();

        return $schema->components($components);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Login SIDIKMA';
    }

    public function getHeading(): string|Htmlable|null
    {
        return 'Masuk ke akun Anda';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Silakan gunakan email dan password yang terdaftar untuk melanjutkan ke dashboard.';
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Email')
            ->placeholder('Masukkan email Anda')
            ->prefixIcon('heroicon-o-envelope')
            ->email()
            ->trim()
            ->required()
            ->autocomplete('email')
            ->autofocus();
    }

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()
            ->label('Password')
            ->placeholder('Masukkan password')
            ->hint(new HtmlString('<a class="fi-link" href="'.e(filament()->getRequestPasswordResetUrl()).'">Lupa password?</a>'))
            ->prefixIcon('heroicon-o-lock-closed');
    }

    protected function getRememberFormComponent(): Component
    {
        return parent::getRememberFormComponent()->label('Ingat saya');
    }

    protected function getAuthenticateFormAction(): Action
    {
        return parent::getAuthenticateFormAction()->label('Masuk ke Dashboard');
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.email' => 'Email atau password yang Anda masukkan tidak sesuai.',
        ]);
    }
}
