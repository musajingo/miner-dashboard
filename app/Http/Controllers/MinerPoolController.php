<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMinerPoolRequest;
use App\Models\Miner;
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

    public function update(UpdateMinerPoolRequest $request, Miner $miner): RedirectResponse
    {
        $miner->update($request->validated());

        return redirect()
            ->route('miners.index')
            ->with('status', __('Pool settings for :name updated.', ['name' => $miner->name]));
    }
}
