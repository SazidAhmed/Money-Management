<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveMonthBalancesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'balances' => ['required', 'array', 'min:1'],
            'balances.*.account_id' => ['required', 'integer'],
            'balances.*.starting_balance' => ['required', 'numeric'],
        ];
    }
}
