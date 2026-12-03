<section class="w-full max-w-lg">
    <flux:heading size="xl" level="1">{{ __('Add miner') }}</flux:heading>
    <flux:subheading>{{ __('Tell us where the machine is and which pool it should mine for.') }}</flux:subheading>

    <form wire:submit="save" class="mt-6 space-y-6">
        <flux:input wire:model="name" :label="__('Name')" :placeholder="__('Rig 01')" required autofocus maxlength="100" />

        <flux:input wire:model="ip_address" :label="__('IP address')" placeholder="10.0.1.25" required maxlength="45" />

        <flux:input
            wire:model="pool_url"
            :label="__('Pool URL')"
            placeholder="stratum+tcp://btc.pool.com:3333"
            :description="__('Starts with stratum+tcp:// or stratum+ssl://, then the host and port.')"
            required
            maxlength="255"
        />

        <flux:input
            wire:model="worker_name"
            :label="__('Worker name')"
            placeholder="account.rig01"
            :description="__('Letters, numbers, dots, dashes and underscores.')"
            required
            maxlength="100"
        />

        <div class="flex items-center gap-4">
            <flux:button variant="primary" type="submit">{{ __('Add miner') }}</flux:button>
            <flux:button :href="route('miners.index')" variant="ghost" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
