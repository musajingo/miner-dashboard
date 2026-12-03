<section class="w-full">
    <flux:heading size="xl" level="1">{{ __('Dashboard') }}</flux:heading>
    <flux:subheading>{{ __('Your miners at a glance.') }}</flux:subheading>

    @if (! $this->hasTwoFactor)
        <flux:callout variant="warning" icon="shield-exclamation" class="mt-6">
            <flux:callout.heading>{{ __('Turn on two-factor authentication to manage miners') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Miners decide where your earnings go, so they need a second step at login.') }}</flux:callout.text>
            <x-slot name="actions">
                <flux:button variant="primary" size="sm" :href="route('security.edit')" wire:navigate>
                    {{ __('Turn on 2FA') }}
                </flux:button>
            </x-slot>
        </flux:callout>
    @else
        <div class="mt-6 grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text>{{ __('Miners') }}</flux:text>
                <flux:heading size="xl" class="mt-1">{{ $this->minerCount }}</flux:heading>
                @if ($this->minerCount === 0)
                    <flux:link :href="route('miners.create')" wire:navigate class="mt-2 inline-block text-sm">{{ __('Add your first miner') }}</flux:link>
                @else
                    <flux:link :href="route('miners.index')" wire:navigate class="mt-2 inline-block text-sm">{{ __('View miners') }}</flux:link>
                @endif
            </div>

            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text>{{ __('Miner changes, last 7 days') }}</flux:text>
                <flux:heading size="xl" class="mt-1">{{ $this->changesThisWeek }}</flux:heading>
                <flux:text class="mt-2 text-sm">{{ __('Every change is logged with its IP.') }}</flux:text>
            </div>

            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:text>{{ __('Two-factor authentication') }}</flux:text>
                <div class="mt-2">
                    <flux:badge color="green" icon="shield-check">{{ __('On') }}</flux:badge>
                </div>
            </div>
        </div>

        <flux:heading size="lg" level="2" class="mt-10">{{ __('Recent changes') }}</flux:heading>
        <flux:subheading>{{ __("Don't recognise a change? Change your password and check your miners.") }}</flux:subheading>

        @if ($this->recentChanges->isEmpty())
            <div class="mt-4 rounded-lg border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                <flux:text>{{ __('No changes yet') }}</flux:text>
            </div>
        @else
            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column>{{ __('When') }}</flux:table.column>
                    <flux:table.column>{{ __('Miner') }}</flux:table.column>
                    <flux:table.column>{{ __('Field') }}</flux:table.column>
                    <flux:table.column>{{ __('Old') }}</flux:table.column>
                    <flux:table.column>{{ __('New') }}</flux:table.column>
                    <flux:table.column>{{ __('IP address') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($this->recentChanges as $change)
                        <flux:table.row :key="$change->id">
                            <flux:table.cell>
                                <span title="{{ $change->created_at->toDayDateTimeString() }}">{{ $change->created_at->diffForHumans() }}</span>
                            </flux:table.cell>
                            <flux:table.cell variant="strong">{{ $change->miner?->name }}</flux:table.cell>
                            <flux:table.cell>{{ $change->field === 'pool_url' ? __('Pool URL') : __('Worker') }}</flux:table.cell>
                            <flux:table.cell class="max-w-44 truncate font-mono" title="{{ $change->old_value }}">{{ $change->old_value }}</flux:table.cell>
                            <flux:table.cell class="max-w-44 truncate font-mono" title="{{ $change->new_value }}">{{ $change->new_value }}</flux:table.cell>
                            <flux:table.cell class="font-mono">{{ $change->ip_address }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    @endif
</section>
