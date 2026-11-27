<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-2 text-center">
        <flux:heading size="lg">{{ __('base-tenant::passwordless.email_code.title') }}</flux:heading>
        <flux:subheading>
            @if($sent)
                {{ __('base-tenant::passwordless.email_code.sent_body', ['minutes' => $ttl]) }}
            @else
                {{ __('base-tenant::passwordless.email_code.subtitle') }}
            @endif
        </flux:subheading>
    </div>

    @if($sent)
        {{-- La misma pantalla exista o no la dirección: lo contrario convierte
             este formulario en una forma de preguntar si alguien es cliente. --}}
        <form wire:submit="verify" class="flex flex-col gap-6">
            <div class="rounded-lg border border-zinc-200 bg-zinc-50/60 px-4 py-3 text-sm text-zinc-700 dark:border-zinc-800 dark:bg-zinc-900/40 dark:text-zinc-300">
                <div class="flex items-center justify-between gap-2">
                    <span class="truncate">{{ $email }}</span>
                    <flux:link wire:click="changeEmail" as="button" variant="subtle" class="shrink-0 text-sm">
                        {{ __('base-tenant::passwordless.email_code.change_email') }}
                    </flux:link>
                </div>
            </div>

            <flux:input
                wire:model="code"
                :label="__('base-tenant::passwordless.email_code.code')"
                inputmode="numeric"
                pattern="[0-9 ]*"
                maxlength="7"
                placeholder="000000"
                autocomplete="one-time-code"
                required
                autofocus
            />

            <flux:checkbox wire:model="remember" :label="__('Remember me')" />

            <flux:button variant="primary" type="submit" class="w-full" wire:loading.attr="disabled">
                {{ __('base-tenant::passwordless.email_code.verify') }}
            </flux:button>
        </form>

        <div class="text-center text-sm text-zinc-500 dark:text-zinc-400">
            <flux:link wire:click="resend" as="button" variant="subtle">
                {{ __('base-tenant::passwordless.email_code.resend') }}
            </flux:link>
        </div>
    @else
        <form wire:submit="send" class="flex flex-col gap-6">
            <flux:input
                wire:model="email"
                type="email"
                required
                autofocus
                autocomplete="email"
                :label="__('base-tenant::auth.email')"
                placeholder="ada@example.com"
            />

            <flux:button variant="primary" type="submit" class="w-full" wire:loading.attr="disabled">
                {{ __('base-tenant::passwordless.email_code.send') }}
            </flux:button>
        </form>
    @endif

    <div class="text-center text-sm text-zinc-500 dark:text-zinc-400">
        <flux:link :href="route('base-tenant.login')" wire:navigate>
            {{ __('base-tenant::passwordless.use_password') }}
        </flux:link>
    </div>
</div>
