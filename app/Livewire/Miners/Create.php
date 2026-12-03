<?php

namespace App\Livewire\Miners;

use App\Concerns\MinerValidationRules;
use App\Models\Miner;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Add miner')]
class Create extends Component
{
    use MinerValidationRules;

    public string $name = '';

    public string $ip_address = '';

    public string $pool_url = '';

    public string $worker_name = '';

    public function mount(): void
    {
        $this->authorize('create', Miner::class);
    }

    /**
     * Save the miner under the logged-in user. The owner never comes from the form.
     */
    public function save(): void
    {
        $this->authorize('create', Miner::class);

        foreach (['name', 'ip_address', 'pool_url', 'worker_name'] as $field) {
            $this->{$field} = trim($this->{$field});
        }

        $validated = $this->validate($this->minerRules());

        /** @var User $user */
        $user = Auth::user();
        $user->miners()->create($validated);

        Flux::toast(variant: 'success', text: __('Miner added.'));

        $this->redirectRoute('miners.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.miners.create');
    }
}
