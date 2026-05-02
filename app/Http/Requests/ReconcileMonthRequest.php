<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReconcileMonthRequest extends FormRequest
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
            'balances.*.actual_balance' => ['nullable', 'numeric'],
        ];
    }
}
