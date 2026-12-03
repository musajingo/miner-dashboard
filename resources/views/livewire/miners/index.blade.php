<section class="w-full">
    <div class="flex items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Miners') }}</flux:heading>
            <flux:subheading>{{ __('Your mining machines and where they send their work.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('miners.create')" wire:navigate>
            {{ __('Add miner') }}
        </flux:button>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" class="mt-6" :heading="session('status')" />
    @endif

    @if ($this->miners->isEmpty())
        <div class="mt-8 rounded-lg border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
            <flux:icon.cpu-chip class="mx-auto size-8 text-zinc-400" />
            <flux:heading class="mt-3">{{ __('No miners yet') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Add your first machine to start managing its pool.') }}</flux:text>
        </div>
    @else
        <flux:table class="mt-6">
            <flux:table.columns>
                <flux:table.column>{{ __('Name') }}</flux:table.column>
                <flux:table.column>{{ __('IP address') }}</flux:table.column>
                <flux:table.column>{{ __('Pool URL') }}</flux:table.column>
                <flux:table.column>{{ __('Worker') }}</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->miners as $miner)
                    <flux:table.row :key="$miner->id">
                        <flux:table.cell variant="strong">{{ $miner->name }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ $miner->ip_address }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ $miner->pool_url }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ $miner->worker_name }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('miners.pool.edit', $miner)">
                                {{ __('Change pool') }}
                            </flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif
</section>
