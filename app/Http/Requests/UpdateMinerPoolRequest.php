<?php

namespace App\Http\Requests;

use App\Concerns\MinerValidationRules;
use App\Models\Miner;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Laravel runs authorize() before rules(), so a stranger always gets 403,
 * even when the data is invalid.
 */
class UpdateMinerPoolRequest extends FormRequest
{
    use MinerValidationRules;

    public function authorize(): bool
    {
        $miner = $this->route('miner');

        return $miner instanceof Miner && $this->user()?->can('update', $miner) === true;
    }

    /**
     * Only these two fields are ever taken from the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'pool_url' => $this->poolUrlRules(),
            'worker_name' => $this->workerNameRules(),
        ];
    }
}
