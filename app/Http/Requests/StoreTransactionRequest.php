<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'month_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'purpose' => ['required', 'string'],
            'note' => ['nullable', 'string'],
            'type' => ['required', Rule::in(['expense', 'income', 'transfer'])],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'distinct'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.account_id' => ['required', 'integer'],
            'lines.*.amount_in' => ['nullable', 'numeric', 'min:0'],
            'lines.*.amount_out' => ['nullable', 'numeric', 'min:0'],
            'lines.*.fee' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
