{{--
    A one-line strip above the content saying what matters before reading it:
    what is at its limit, what is pending. For longer messages with a title use
    <flux:callout>.

    <x-base-tenant::notice variant="warning">{{ __('...') }}</x-base-tenant::notice>
--}}
@props([
    'variant' => 'info',
    'icon' => null,
])

@php
    $classes = match ($variant) {
        'danger' => 'border-danger-200 bg-danger-50 text-danger-800 dark:border-danger-900 dark:bg-danger-950/40 dark:text-danger-200',
        'warning' => 'border-warning-200 bg-warning-50 text-warning-800 dark:border-warning-900 dark:bg-warning-950/40 dark:text-warning-200',
        'success' => 'border-success-200 bg-success-50 text-success-800 dark:border-success-900 dark:bg-success-950/40 dark:text-success-200',
        default => 'border-info-200 bg-info-50 text-info-800 dark:border-info-900 dark:bg-info-950/40 dark:text-info-200',
    };

    $icon ??= match ($variant) {
        'danger' => 'exclamation-circle',
        'warning' => 'exclamation-triangle',
        'success' => 'check-circle',
        default => 'information-circle',
    };
@endphp

<div {{ $attributes->class(['flex items-center gap-2 rounded-lg border px-3 py-2 text-sm', $classes]) }} data-notice="{{ $variant }}">
    <flux:icon :icon="$icon" variant="micro" class="shrink-0" />
    <div class="min-w-0">{{ $slot }}</div>
</div>
