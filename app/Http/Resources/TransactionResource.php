<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'month_id' => $this->month_id,
            'user_id' => $this->user_id,
            'date' => optional($this->date)->toDateString(),
            'purpose' => $this->purpose,
            'note' => $this->note,
            'type' => $this->type,
            'lines' => $this->whenLoaded('lines', fn () => TransactionLineResource::collection($this->lines)->resolve()),
            'category_ids' => $this->whenLoaded('categories', fn () => $this->categories->pluck('id')->values()->all()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
