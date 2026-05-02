<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionLineResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'account_id' => $this->account_id,
            'amount_in' => $this->amount_in !== null ? (float) $this->amount_in : null,
            'amount_out' => $this->amount_out !== null ? (float) $this->amount_out : null,
            'fee' => $this->fee !== null ? (float) $this->fee : null,
            'account' => $this->whenLoaded('account', fn () => AccountResource::make($this->account)->resolve()),
        ];
    }
}
