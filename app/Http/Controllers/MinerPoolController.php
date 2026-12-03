<?php

namespace App\Http\Controllers;

use App\Actions\Miners\UpdateMinerPool;
use App\Http\Requests\UpdateMinerPoolRequest;
use App\Models\Miner;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * A plain controller, not Livewire: this route gets its own rate limit,
 * and Livewire sends every action to one shared URL.
 */
class MinerPoolController extends Controller
{
    public function edit(Miner $miner): View
    {
        Gate::authorize('view', $miner);

        return view('miners.edit-pool', ['miner' => $miner]);
    }

    public function update(UpdateMinerPoolRequest $request, Miner $miner, UpdateMinerPool $updateMinerPool): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{pool_url: string, worker_name: string} $validated */
        $validated = $request->validated();

        $changedFields = $updateMinerPool->handle(
            miner: $miner,
            changedBy: $user,
            poolUrl: $validated['pool_url'],
            workerName: $validated['worker_name'],
            ipAddress: (string) $request->ip(),
        );

        $status = $changedFields === 0
            ? __('No changes to save for :name.', ['name' => $miner->name])
            : __('Pool settings for :name updated.', ['name' => $miner->name]);

        return redirect()->route('miners.index')->with('status', $status);
    }
}
