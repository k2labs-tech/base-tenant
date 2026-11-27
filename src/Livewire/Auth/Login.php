<?php

declare(strict_types=1);

namespace Base\Tenant\Livewire\Auth;

use Base\Tenant\Facades\EmailCode;
use Base\Tenant\Facades\MagicLink;
use Base\Tenant\Facades\Passkey;
use Base\Tenant\Livewire\Attributes\GuestLayout;
use Base\Tenant\Livewire\Forms\LoginForm;
use Base\Tenant\Support\Home;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Livewire\Component;

#[GuestLayout]
class Login extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        // Only redirect to dashboard if not already redirecting (e.g., to 2FA)
        if (! session()->has('2fa.user_id')) {
            Session::regenerate();
            $this->redirectIntended(default: Home::url(absolute: false), navigate: true);
        }
    }

    public function render()
    {
        return view('base-tenant::livewire.auth.login', [
            'magicLinksEnabled' => MagicLink::enabled() && Route::has('base-tenant.magic-link.request'),
            'passkeysEnabled' => Passkey::enabled() && Route::has('base-tenant.passkeys.login'),
            'emailCodesEnabled' => EmailCode::enabled() && Route::has('base-tenant.email-code.login'),
        ]);
    }
}
