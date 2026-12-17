<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

/**
 * The layout pieces shared by package screens and host application screens.
 * A host builds its own screens out of them, so their markup is a contract:
 * these tests pin what each one renders and which parts are optional.
 */
test('the page header renders the title, count, description and actions', function () {
    $html = Blade::render(<<<'BLADE'
        <x-base-tenant::page.header title="Projects" :count="1234" description="Everything you translate.">
            <x-slot:actions><button>New project</button></x-slot:actions>
        </x-base-tenant::page.header>
        BLADE);

    expect($html)
        ->toContain('<h1')
        ->toContain('Projects')
        ->toContain('1,234')
        ->toContain('Everything you translate.')
        ->toContain('<button>New project</button>');
});

test('the page header leaves out what it is not given', function () {
    $html = Blade::render('<x-base-tenant::page.header title="Projects" />');

    expect($html)
        ->toContain('Projects')
        ->not->toContain('rounded-full')
        ->not->toContain('<p');
});

test('the panel renders its toolbar, body and footer', function () {
    $html = Blade::render(<<<'BLADE'
        <x-base-tenant::panel :padded="false">
            <x-slot:toolbar>search<x-base-tenant::panel.divider />filter</x-slot:toolbar>
            <table></table>
            <x-slot:footer>pagination</x-slot:footer>
        </x-base-tenant::panel>
        BLADE);

    expect($html)
        ->toContain('data-panel')
        ->toContain('search')
        ->toContain('aria-hidden="true"')
        ->toContain('<table></table>')
        ->toContain('pagination')
        ->not->toContain('p-4 sm:p-5');
});

test('the panel pads its body and shows a heading by default', function () {
    $html = Blade::render('<x-base-tenant::panel heading="Members" description="Who works here.">body</x-base-tenant::panel>');

    expect($html)
        ->toContain('<h2')
        ->toContain('Members')
        ->toContain('Who works here.')
        ->toContain('p-4 sm:p-5');
});

test('the form section puts the explanation next to the fields', function () {
    $html = Blade::render('<x-base-tenant::form-section heading="Profile" description="Your name.">fields</x-base-tenant::form-section>');

    expect($html)
        ->toContain('data-form-section')
        ->toContain('Profile')
        ->toContain('Your name.')
        ->toContain('fields');
});

test('a notice takes the colours of its variant', function (string $variant, string $scale) {
    $html = Blade::render("<x-base-tenant::notice variant=\"{$variant}\">Heads up</x-base-tenant::notice>");

    expect($html)
        ->toContain('Heads up')
        ->toContain("bg-{$scale}-50")
        ->toContain("data-notice=\"{$variant}\"");
})->with([
    ['danger', 'danger'],
    ['warning', 'warning'],
    ['success', 'success'],
    ['info', 'info'],
]);

test('the empty state names what is missing and offers the action', function () {
    $html = Blade::render(<<<'BLADE'
        <x-base-tenant::empty-state icon="folder" heading="No projects yet" description="Create one to start.">
            <x-slot:actions><button>Create</button></x-slot:actions>
        </x-base-tenant::empty-state>
        BLADE);

    expect($html)
        ->toContain('No projects yet')
        ->toContain('Create one to start.')
        ->toContain('<button>Create</button>');
});

test('a stat is a link only when it has somewhere to go', function () {
    $plain = Blade::render('<x-base-tenant::stat label="Keys" value="42" />');
    $linked = Blade::render('<x-base-tenant::stat label="Keys" value="42" href="/keys" hint="3 missing" />');

    expect($plain)->toContain('<div')->not->toContain('href=')
        ->and($linked)->toContain('href="/keys"')->toContain('3 missing');
});

test('a stat value stays neutral unless a tone flags it', function () {
    $neutral = Blade::render('<x-base-tenant::stat label="Balance" value="120" />');
    $danger = Blade::render('<x-base-tenant::stat label="Balance" value="-120" tone="danger" />');
    $warning = Blade::render('<x-base-tenant::stat label="Alerts" value="3" tone="warning" />');

    expect($neutral)->toContain('tabular-nums text-zinc-900 dark:text-white')
        ->not->toContain('text-danger-600')
        ->not->toContain('text-warning-600')
        ->not->toContain('text-success-600')
        ->not->toContain('text-info-600')
        ->and($danger)->toContain('tabular-nums text-danger-600 dark:text-danger-400')->not->toContain('text-zinc-900')
        ->and($warning)->toContain('tabular-nums text-warning-600 dark:text-warning-400');
});

test('a sortable column calls the sort action and marks the sorted one', function () {
    $sorted = Blade::render('<x-base-tenant::table.column sortable="name" sorted="name" direction="desc">Name</x-base-tenant::table.column>');
    $other = Blade::render('<x-base-tenant::table.column sortable="email" sorted="name" action="sortBy">Email</x-base-tenant::table.column>');
    $plain = Blade::render('<x-base-tenant::table.column>Status</x-base-tenant::table.column>');

    expect($sorted)->toContain("wire:click=\"sort('name')\"")->toContain('aria-sort="descending"')
        ->and($other)->toContain("wire:click=\"sortBy('email')\"")->not->toContain('aria-sort')
        ->and($plain)->toContain('Status')->not->toContain('<button');
});

test('hidden field labels use the form Flux understands', function () {
    // `label:sr-only="Search"` is not a Flux prop: it renders a stray HTML
    // attribute and no label at all, leaving the field without an accessible
    // name. The working form is `label="Search" label:sr-only`.
    $offending = collect(File::allFiles(dirname(__DIR__, 2).'/resources/views'))
        ->filter(fn ($file): bool => (bool) preg_match('/label:sr-only="/', $file->getContents()))
        ->map(fn ($file): string => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offending)->toBe([]);
});
