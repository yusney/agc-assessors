<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MicrosoftLogin;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use SocialiteProviders\Microsoft\Provider;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

final class MicrosoftLoginController extends Controller
{
    public function redirect(): SymfonyRedirectResponse
    {
        abort_unless(MicrosoftLogin::isEnabled(), 404);

        return $this->provider()->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(MicrosoftLogin::isEnabled(), 404);

        // Microsoft returns without a code when the visitor cancels.
        if (! $request->filled('code')) {
            return $this->refuse('No se completó el acceso con Microsoft.');
        }

        try {
            $signInName = $this->verifiedSignInName();
        } catch (Throwable $exception) {
            report($exception);

            return $this->refuse('No se pudo comprobar la cuenta de Microsoft. Vuelve a intentarlo.');
        }

        $user = $this->panelUser($signInName);

        if ($user === null) {
            return $this->refuse('Esta cuenta de Microsoft no tiene acceso al panel. Pide a un administrador que la dé de alta.');
        }

        Filament::auth()->login($user);
        $request->session()->regenerate();

        return redirect()->intended(Filament::getUrl());
    }

    /**
     * The user principal name can only be assigned by the company. The contact
     * address is not used: it may belong to someone outside of it.
     */
    private function verifiedSignInName(): string
    {
        $provider = $this->provider();
        $account = $provider->user();

        if (Str::lower($provider->getClaims()->tid ?? '') !== Str::lower(config('services.microsoft.tenant'))) {
            throw new InvalidStateException('The Microsoft account does not belong to the configured tenant.');
        }

        return Str::lower((string) $account->getEmail());
    }

    private function panelUser(string $signInName): ?User
    {
        $matches = User::query()->whereRaw('lower(email) = ?', [$signInName])->limit(2)->get();

        if ($signInName === '' || $matches->count() !== 1) {
            return null;
        }

        $user = $matches->first();

        return $user->canAccessPanel(Filament::getCurrentOrDefaultPanel()) ? $user : null;
    }

    private function provider(): Provider
    {
        $provider = Socialite::driver('microsoft');
        assert($provider instanceof Provider);

        return $provider;
    }

    private function refuse(string $message): RedirectResponse
    {
        Notification::make()->title($message)->danger()->send();

        return redirect()->to(Filament::getLoginUrl());
    }
}
