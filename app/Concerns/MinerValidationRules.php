<?php

namespace App\Concerns;

use App\Rules\StratumUrl;
use Illuminate\Contracts\Validation\ValidationRule;

trait MinerValidationRules
{
    /**
     * Rules for adding a miner.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    protected function minerRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'ip_address' => ['required', 'string', 'ip'],
            'pool_url' => $this->poolUrlRules(),
            'worker_name' => $this->workerNameRules(),
        ];
    }

    /**
     * @return array<int, ValidationRule|string>
     */
    protected function poolUrlRules(): array
    {
        return ['required', 'string', new StratumUrl];
    }

    /**
     * Letters, digits, dots, dashes and underscores, e.g. "musa.rig01".
     *
     * @return array<int, ValidationRule|string>
     */
    protected function workerNameRules(): array
    {
        return ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/D'];
    }
}
