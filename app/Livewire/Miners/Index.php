<?php

namespace App\Livewire\Miners;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Miners')]
class Index extends Component
{
    public function render(): View
    {
        return view('livewire.miners.index');
    }
}
