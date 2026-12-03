<x-layouts::app :title="__('Change pool')">
    <section class="w-full max-w-lg">
        <flux:heading size="xl" level="1">{{ __('Change pool') }}</flux:heading>
        <flux:subheading>{{ $miner->name }} &middot; <span class="font-mono">{{ $miner->ip_address }}</span></flux:subheading>

        <form method="POST" action="{{ route('miners.pool.update', $miner) }}" class="mt-6 space-y-6">
            @csrf
            @method('PATCH')

            <flux:input
                name="pool_url"
                :label="__('Pool URL')"
                :value="old('pool_url', $miner->pool_url)"
                :description="__('Starts with stratum+tcp:// or stratum+ssl://, then the host and port.')"
                required
                maxlength="255"
            />

            <flux:input
                name="worker_name"
                :label="__('Worker name')"
                :value="old('worker_name', $miner->worker_name)"
                :description="__('Letters, numbers, dots, dashes and underscores.')"
                required
                maxlength="100"
            />

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit">{{ __('Save pool settings') }}</flux:button>
                <flux:button :href="route('miners.index')" variant="ghost" wire:navigate>{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    </section>
</x-layouts::app>
