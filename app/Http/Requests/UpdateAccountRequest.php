<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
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
        $accountId = $this->route('id') ?? $this->route('account');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('accounts', 'name')
                ->where(fn ($query) => $query->where('user_id', $this->user()?->id))
                ->ignore($accountId)],
            'type' => ['sometimes', 'required', Rule::in(['cash', 'mfs', 'bank'])],
            'color' => ['nullable', 'regex:/^#[A-Fa-f0-9]{6}$/'],
            'has_fee' => ['sometimes', 'boolean'],
            'fee_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
