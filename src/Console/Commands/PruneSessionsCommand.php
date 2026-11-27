<?php

declare(strict_types=1);

namespace Base\Tenant\Console\Commands;

use Base\Tenant\Console\Concerns\HasDeprecatedAlias;
use Base\Tenant\Facades\EmailCode;
use Base\Tenant\Facades\MagicLink;
use Base\Tenant\Facades\Sessions;
use Base\Tenant\Support\Module;
use Illuminate\Console\Command;

/**
 * Drop session records nobody will look at again.
 *
 * They hold an address and a device, so keeping them past their usefulness is
 * a liability rather than an asset.
 */
class PruneSessionsCommand extends Command
{
    use HasDeprecatedAlias;

    protected $signature = 'k2labs-base:prune-sessions {--days= : Keep this many days}';

    protected $description = 'Delete session records older than the retention window';

    public function handle(): int
    {
        Module::ensure(Module::SECURITY);

        $days = (int) ($this->option('days') ?? config('base-tenant.security.sessions.retention_days', 30));

        $deleted = Sessions::prune($days);

        $this->components->info(__('base-tenant::sessions.console.pruned', [
            'count' => $deleted,
            'days' => $days,
        ]));

        // Sign-in links are the same kind of record -- who asked to get in and
        // when -- so they are pruned on the same pass rather than needing a
        // second command and a second schedule entry.
        if (MagicLink::enabled()) {
            $linkDays = (int) config('base-tenant.passwordless.magic_links.retention_days', 7);

            $this->components->info(__('base-tenant::passwordless.console.pruned', [
                'count' => MagicLink::prune($linkDays),
                'days' => $linkDays,
            ]));
        }

        if (EmailCode::enabled()) {
            $codeDays = (int) config('base-tenant.passwordless.email_codes.retention_days', 7);

            $this->components->info(__('base-tenant::passwordless.console.pruned_codes', [
                'count' => EmailCode::prune($codeDays),
                'days' => $codeDays,
            ]));
        }

        return self::SUCCESS;
    }
}
