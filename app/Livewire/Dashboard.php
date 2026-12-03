<?php

namespace App\Livewire;

use App\Models\MinerChangeLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * A summary of the user's miners and their recent pool changes.
 * Miner data needs 2FA, like the miner pages, so without it the view asks to turn it on.
 */
#[Title('Dashboard')]
class Dashboard extends Component
{
    public const RECENT_CHANGES = 5;

    #[Computed]
    public function hasTwoFactor(): bool
    {
        return $this->user()->hasEnabledTwoFactorAuthentication();
    }

    #[Computed]
    public function minerCount(): int
    {
        return $this->user()->miners()->count();
    }

    #[Computed]
    public function changesThisWeek(): int
    {
        return $this->ownChangeLogs()->where('created_at', '>=', now()->subDays(7))->count();
    }

    /**
     * @return Collection<int, MinerChangeLog>
     */
    #[Computed]
    public function recentChanges(): Collection
    {
        return $this->ownChangeLogs()
            ->with('miner')
            ->latest('created_at')
            ->latest('id')
            ->limit(self::RECENT_CHANGES)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard');
    }

    /**
     * Change log rows of the user's own miners only.
     *
     * @return Builder<MinerChangeLog>
     */
    private function ownChangeLogs(): Builder
    {
        return MinerChangeLog::query()->whereHas('miner', fn (Builder $miners) => $miners->whereBelongsTo($this->user()));
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
