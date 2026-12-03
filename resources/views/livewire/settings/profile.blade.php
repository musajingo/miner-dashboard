<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        {{-- A plain form, not Livewire: the upload goes to AvatarController, which checks and redraws the image. --}}
        <form method="POST" action="{{ route('avatar.update') }}" enctype="multipart/form-data" class="my-6 flex items-center gap-4">
            @csrf

            <flux:avatar size="xl" :name="auth()->user()->name" :initials="auth()->user()->initials()" :src="auth()->user()->avatarUrl()" />

            <div class="space-y-2">
                <input
                    type="file"
                    name="avatar"
                    accept="image/jpeg,image/png,image/webp"
                    required
                    class="block text-sm text-zinc-600 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-1.5 file:text-sm dark:text-zinc-300 dark:file:bg-zinc-700"
                />
                <flux:text class="text-xs">{{ __('JPEG, PNG or WebP, up to 2 MB.') }}</flux:text>

                @if (session('errors')?->has('avatar'))
                    <flux:text class="text-xs text-red-600 dark:text-red-400">{{ session('errors')->first('avatar') }}</flux:text>
                @elseif (session('status') === 'avatar-updated')
                    <flux:text class="text-xs text-green-600 dark:text-green-400">{{ __('Picture updated.') }}</flux:text>
                @endif

                <flux:button size="sm" type="submit">{{ __('Upload picture') }}</flux:button>
            </div>
        </form>

        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            </div>
        </form>

        @if ($this->showDeleteUser)
            <livewire:settings.delete-user-form />
        @endif
    </x-settings.layout>
</section>
