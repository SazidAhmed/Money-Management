<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFixedCostRequest extends FormRequest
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
            'account_id' => ['sometimes', 'integer', Rule::exists('accounts', 'id')->where(
                fn ($query) => $query->where('user_id', $this->user()?->id)
            )],
            'name' => ['sometimes', 'string', 'max:255'],
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'day_of_month' => ['sometimes', 'integer', 'min:1', 'max:31'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
