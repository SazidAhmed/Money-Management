<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MonthBalanceResource extends JsonResource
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
            'starting_balance' => (float) $this->starting_balance,
            'actual_balance' => $this->actual_balance !== null ? (float) $this->actual_balance : null,
            'account' => $this->whenLoaded('account', fn () => AccountResource::make($this->account)->resolve()),
        ];
    }
}
