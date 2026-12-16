<?php

declare(strict_types=1);

namespace Base\Tenant\Livewire;

use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Preferences extends Component
{
    public string $locale = '';

    public string $currency = '';

    public int $decimal_places = 2;

    /**
     * The empty string is "Automatic (by language)", stored as null: the
     * select cannot hold a null, and a space is a real separator.
     */
    public string $decimals_separator = '';

    public string $thousands_separator = '';

    public string $date_format = 'Y-m-d';

    public string $time_format = 'H:i:s';

    public string $timezone = '';

    public ?string $daily_notification_summary = '';

    /**
     * Available locales
     */
    #[Computed]
    public function locales(): array
    {
        return [
            'en' => 'English',
            'es' => 'Español',
        ];
    }

    /**
     * Available currencies
     */
    #[Computed]
    public function currencies(): array
    {
        $codes = ['USD', 'EUR', 'GBP', 'JPY', 'CAD', 'AUD', 'CHF', 'CNY', 'MXN', 'BRL'];

        return collect($codes)
            ->mapWithKeys(fn (string $code) => [$code => $code.' - '.__('base-tenant::app.profile.currencies.'.$code)])
            ->all();
    }

    /**
     * Available timezones
     */
    #[Computed]
    public function timezones(): array
    {
        $zones = [
            'UTC', 'America/New_York', 'America/Chicago', 'America/Denver',
            'America/Los_Angeles', 'America/Toronto', 'America/Mexico_City',
            'America/Sao_Paulo', 'Europe/London', 'Europe/Paris', 'Europe/Berlin',
            'Europe/Madrid', 'Europe/Rome', 'Europe/Moscow', 'Asia/Tokyo',
            'Asia/Shanghai', 'Asia/Hong_Kong', 'Asia/Singapore', 'Asia/Dubai',
            'Australia/Sydney', 'Pacific/Auckland',
        ];

        return collect($zones)
            ->mapWithKeys(fn (string $zone) => [$zone => __('base-tenant::app.profile.timezones.'.$zone)])
            ->all();
    }

    /**
     * Available separators. The empty key is "follow my language".
     */
    #[Computed]
    public function separators(): array
    {
        return [
            '' => __('base-tenant::app.profile.separator_automatic'),
            '.' => '. ('.__('base-tenant::users.dot').')',
            ',' => ', ('.__('base-tenant::users.comma').')',
            ' ' => __('base-tenant::users.space'),
        ];
    }

    /**
     * Available date formats
     */
    #[Computed]
    public function dateFormats(): array
    {
        return [
            'Y-m-d' => date('Y-m-d').' (Y-m-d)',
            'd/m/Y' => date('d/m/Y').' (d/m/Y)',
            'm/d/Y' => date('m/d/Y').' (m/d/Y)',
            'd-m-Y' => date('d-m-Y').' (d-m-Y)',
            'd.m.Y' => date('d.m.Y').' (d.m.Y)',
            'M d, Y' => date('M d, Y').' (M d, Y)',
            'd M Y' => date('d M Y').' (d M Y)',
            'F j, Y' => date('F j, Y').' (F j, Y)',
        ];
    }

    /**
     * Available time formats
     */
    #[Computed]
    public function timeFormats(): array
    {
        $formats = [
            'H:i:s' => '24h_seconds',
            'H:i' => '24h',
            'h:i:s A' => '12h_seconds',
            'h:i A' => '12h',
            'g:i A' => '12h_no_leading_zero',
        ];

        return collect($formats)
            ->mapWithKeys(fn (string $label, string $format) => [
                $format => date($format).' ('.__('base-tenant::app.profile.time_formats.'.$label).')',
            ])
            ->all();
    }

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $user = Auth::user();
        $this->locale = $user->locale ?? 'en';
        $this->currency = $user->currency ?? 'USD';
        $this->decimal_places = $user->decimal_places ?? 2;
        $this->decimals_separator = $user->decimals_separator ?? '';
        $this->thousands_separator = $user->thousands_separator ?? '';
        $this->date_format = $user->date_format ?? 'Y-m-d';
        $this->time_format = $user->time_format ?? 'H:i:s';
        $this->timezone = $user->timezone ?? 'UTC';
        $this->daily_notification_summary = $user->daily_notification_summary === null
            ? ''
            : (string) (int) $user->daily_notification_summary;
    }

    /**
     * Update user preferences.
     */
    public function updatePreferences(): void
    {
        $validated = $this->validate([
            'locale' => ['required', 'string', 'in:en,es'],
            'currency' => ['required', 'string', 'in:'.implode(',', array_keys($this->currencies()))],
            'decimal_places' => ['required', 'integer', 'min:0', 'max:4'],
            'decimals_separator' => ['nullable', 'string', Rule::in(array_keys($this->separators()))],
            'thousands_separator' => ['nullable', 'string', Rule::in(array_keys($this->separators()))],
            'date_format' => ['required', 'string', 'in:'.implode(',', array_keys($this->dateFormats()))],
            'time_format' => ['required', 'string', 'in:'.implode(',', array_keys($this->timeFormats()))],
            'timezone' => ['required', 'string', 'timezone'],
            'daily_notification_summary' => ['nullable', 'string', 'in:,0,1'],
        ]);

        // Convert string to proper boolean/null
        $dailySummary = $validated['daily_notification_summary'] === ''
            ? null
            : (bool) $validated['daily_notification_summary'];

        $validated['daily_notification_summary'] = $dailySummary;

        // "Automatic (by language)" is stored as no preference at all.
        foreach (['decimals_separator', 'thousands_separator'] as $separator) {
            $validated[$separator] = ($validated[$separator] ?? '') === '' ? null : $validated[$separator];
        }

        Auth::user()->update($validated);

        // Update the session locale immediately
        session(['locale' => $validated['locale']]);
        app()->setLocale($validated['locale']);

        Flux::toast(
            variant: 'success',
            heading: __('base-tenant::app.profile.preferences_updated'),
            text: __('base-tenant::app.profile.preferences_updated_description'),
        );

        $this->dispatch('preferences-updated');
    }

    public function render()
    {
        return view('base-tenant::livewire.preferences');
    }
}
