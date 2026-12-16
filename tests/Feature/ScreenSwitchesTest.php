<?php

declare(strict_types=1);

use Base\Tenant\Facades\Menu;
use Base\Tenant\Menu\MenuItemDefinition;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;

/**
 * The feature overrides screen and the account settings editor have the same
 * kind of switch as the modules: off, neither the route nor the menu entry
 * exists. What they sit on (plan entitlements, `Settings::get()`) keeps
 * working, because the rest of the package reads it.
 */

/**
 * Route files are read when the application boots, before a test can change
 * the configuration: apply it and read them again over a collection without
 * the package routes.
 *
 * @param  array<string, mixed>  $config
 */
function reloadPackageRoutesWith(array $config): void
{
    config($config);

    $router = app('router');
    $others = new RouteCollection;

    foreach ($router->getRoutes() as $route) {
        if (! str_starts_with((string) $route->getName(), 'base-tenant.')) {
            $others->add($route);
        }
    }

    $router->setRoutes($others);

    foreach (['web', 'auth', 'subscriptions'] as $file) {
        require dirname(__DIR__, 2)."/routes/{$file}.php";
    }

    $router->getRoutes()->refreshNameLookups();
}

/** @return list<string> */
function settingsMenuKeys(): array
{
    return array_map(fn (MenuItemDefinition $item): string => $item->key, Menu::build('settings'));
}

test('both screens are on by default', function () {
    expect(config('base-tenant.features.enabled'))->toBeTrue()
        ->and(config('base-tenant.settings.enabled'))->toBeTrue()
        ->and(Route::has('base-tenant.features.index'))->toBeTrue()
        ->and(Route::has('base-tenant.settings.index'))->toBeTrue()
        ->and(settingsMenuKeys())->toContain('features', 'settings');
});

test('switching off the features screen removes its route and menu entry', function () {
    reloadPackageRoutesWith(['base-tenant.features.enabled' => false]);

    expect(Route::has('base-tenant.features.index'))->toBeFalse()
        ->and(Route::has('base-tenant.settings.index'))->toBeTrue()
        ->and(settingsMenuKeys())->not->toContain('features')
        ->and(settingsMenuKeys())->toContain('settings');
});

test('switching off the settings editor removes its route and menu entry', function () {
    reloadPackageRoutesWith(['base-tenant.settings.enabled' => false]);

    expect(Route::has('base-tenant.settings.index'))->toBeFalse()
        ->and(Route::has('base-tenant.features.index'))->toBeTrue()
        ->and(settingsMenuKeys())->not->toContain('settings')
        ->and(settingsMenuKeys())->toContain('features');
});

test('no link to the settings editor is rendered once it is off', function () {
    $this->withoutVite();
    $this->syncPermissions();

    $account = $this->createAccount();
    $admin = $this->createUser($account, 'customer-admin');
    $link = 'href="'.url('/settings').'"';

    $this->actingAsTenant($admin, $account);

    Menu::sync();
    $this->get(route('base-tenant.dashboard'))->assertOk()->assertSee($link, false);

    reloadPackageRoutesWith(['base-tenant.settings.enabled' => false]);
    Menu::sync();

    $this->get(route('base-tenant.dashboard'))->assertOk()->assertDontSee($link, false);
});
