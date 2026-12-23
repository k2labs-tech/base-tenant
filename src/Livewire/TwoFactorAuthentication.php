<?php

namespace Base\Tenant\Livewire;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Flux\Flux;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthentication extends Component
{
    public $showEnableModal = false;

    public $showDisableModal = false;

    public $showRecoveryCodesModal = false;

    public $showRecoveryCodesPasswordModal = false;

    /**
     * What the password modal unlocks once the password is right: 'view' or
     * 'regenerate'. Only the server sets it, so the browser cannot turn a
     * view into a regeneration or skip the password altogether.
     */
    #[Locked]
    public ?string $recoveryCodesIntent = null;

    /**
     * Whether the recovery codes are on screen right now, because they were
     * just generated or the password revealed them. Downloading needs it.
     */
    #[Locked]
    public bool $recoveryCodesRevealed = false;

    public $confirmationCode = '';

    public $password = '';

    public $qrCodeSvg = '';

    public $secret = '';

    /**
     * The codes on screen. Empty unless just generated or revealed with the
     * password, so they never travel in the page or the snapshot otherwise.
     */
    #[Locked]
    public array $recoveryCodes = [];

    /**
     * Failed password attempts allowed per minute before the recovery codes
     * modal locks the user out for a while.
     */
    protected const RECOVERY_CODES_MAX_ATTEMPTS = 5;

    protected $rules = [
        'confirmationCode' => 'required|string|size:6',
        'password' => 'required|string',
    ];

    public function render()
    {
        return view('base-tenant::livewire.two-factor-authentication', [
            'user' => auth()->user(),
        ]);
    }

    public function openEnableModal()
    {
        $this->reset(['confirmationCode', 'password']);
        $this->generateSecret();
        $this->showEnableModal = true;
    }

    public function openDisableModal()
    {
        $this->reset(['password']);
        $this->showDisableModal = true;
    }

    public function generateSecret()
    {
        $google2fa = new Google2FA;
        $this->secret = $google2fa->generateSecretKey();

        // Generate QR code
        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            auth()->user()->email,
            $this->secret
        );

        // Generate SVG QR code
        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd
        );
        $writer = new Writer($renderer);
        $this->qrCodeSvg = $writer->writeString($qrCodeUrl);
    }

    public function enable()
    {
        $this->validate([
            'confirmationCode' => 'required|string|size:6',
            'password' => 'required|string',
        ]);

        // Verify password
        if (! auth()->validate([
            'email' => auth()->user()->email,
            'password' => $this->password,
        ])) {
            $this->addError('password', __('base-tenant::auth.password'));

            return;
        }

        // Verify the code
        $google2fa = new Google2FA;
        $valid = $google2fa->verifyKey($this->secret, $this->confirmationCode);

        if (! $valid) {
            $this->addError('confirmationCode', __('base-tenant::auth.2fa.invalid_code'));

            return;
        }

        // Enable 2FA for the user
        $user = auth()->user();
        $user->enableTwoFactorAuthentication($this->secret);
        $user->confirmTwoFactorAuthentication();

        $this->showEnableModal = false;
        $this->revealRecoveryCodes();

        Flux::toast(
            variant: 'success',
            heading: __('base-tenant::auth.2fa.enabled_title'),
            text: __('base-tenant::auth.2fa.enabled_description'),
        );
    }

    public function disable()
    {
        $this->validate([
            'password' => 'required|string',
        ]);

        // Verify password
        if (! auth()->validate([
            'email' => auth()->user()->email,
            'password' => $this->password,
        ])) {
            $this->addError('password', __('base-tenant::auth.password'));

            return;
        }

        // Disable 2FA
        auth()->user()->disableTwoFactorAuthentication();

        $this->showDisableModal = false;
        $this->reset(['password', 'recoveryCodes', 'recoveryCodesRevealed', 'recoveryCodesIntent']);

        Flux::toast(
            variant: 'success',
            heading: __('base-tenant::auth.2fa.disabled_title'),
            text: __('base-tenant::auth.2fa.disabled_description'),
        );
    }

    public function openViewRecoveryCodesModal()
    {
        $this->openRecoveryCodesPasswordModal('view');
    }

    public function openRegenerateRecoveryCodesModal()
    {
        $this->openRecoveryCodesPasswordModal('regenerate');
    }

    /**
     * Check the password and carry out what the modal was opened for.
     */
    public function confirmRecoveryCodesPassword()
    {
        $user = auth()->user();

        if (! $user->hasTwoFactorEnabled() || ! in_array($this->recoveryCodesIntent, ['view', 'regenerate'], true)) {
            $this->showRecoveryCodesPasswordModal = false;

            return;
        }

        $this->validate([
            'password' => 'required|string',
        ]);

        $throttleKey = $this->recoveryCodesThrottleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, self::RECOVERY_CODES_MAX_ATTEMPTS)) {
            $this->addError('password', __('base-tenant::auth.2fa.recovery_codes_throttle', [
                'seconds' => RateLimiter::availableIn($throttleKey),
            ]));

            return;
        }

        if (! auth()->validate([
            'email' => $user->email,
            'password' => $this->password,
        ])) {
            RateLimiter::hit($throttleKey, 60);
            $this->addError('password', __('base-tenant::auth.password'));

            return;
        }

        RateLimiter::clear($throttleKey);

        $intent = $this->recoveryCodesIntent;

        $this->reset(['password', 'recoveryCodesIntent']);
        $this->showRecoveryCodesPasswordModal = false;

        if ($intent === 'regenerate') {
            $user->regenerateRecoveryCodes();

            Flux::toast(
                variant: 'success',
                heading: __('base-tenant::auth.2fa.recovery_codes_regenerated'),
            );
        }

        $this->revealRecoveryCodes();
    }

    /**
     * Hide the codes and drop them from the component state.
     */
    public function closeRecoveryCodes()
    {
        $this->showRecoveryCodesModal = false;
        $this->reset(['recoveryCodes', 'recoveryCodesRevealed']);
    }

    /**
     * The modal closing from the browser (escape, clicking outside) only
     * flips this flag, so the codes are cleared here as well.
     */
    public function updatedShowRecoveryCodesModal($value)
    {
        if (! $value) {
            $this->closeRecoveryCodes();
        }
    }

    public function downloadRecoveryCodes()
    {
        $user = auth()->user();

        abort_unless($this->recoveryCodesRevealed && $user->hasTwoFactorEnabled(), 403);

        // Read from storage, never from the component: what the browser
        // sends back is not to be trusted.
        $codes = implode("\n", $user->fresh()->two_factor_recovery_codes ?? []);
        $filename = 'recovery-codes-'.date('Y-m-d').'.txt';

        return response()->streamDownload(function () use ($codes) {
            echo $codes;
        }, $filename);
    }

    protected function openRecoveryCodesPasswordModal(string $intent): void
    {
        $this->reset(['password']);
        $this->resetErrorBag();
        $this->recoveryCodesIntent = $intent;
        $this->showRecoveryCodesPasswordModal = true;
    }

    protected function revealRecoveryCodes(): void
    {
        $this->recoveryCodes = auth()->user()->fresh()->two_factor_recovery_codes ?? [];
        $this->recoveryCodesRevealed = true;
        $this->showRecoveryCodesModal = true;
    }

    protected function recoveryCodesThrottleKey(): string
    {
        return 'two-factor-recovery-codes:'.auth()->id();
    }
}
