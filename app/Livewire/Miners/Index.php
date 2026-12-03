<?php

namespace App\Livewire\Miners;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Miners')]
class Index extends Component
{
    /**
     * Only the logged-in user's miners, newest first.
     *
     * @return Collection<int, Miner>
     */
    #[Computed]
    public function miners(): Collection
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->miners()->latest()->get();
    }

    public function render(): View
    {
        return view('livewire.miners.index');
    }
}
