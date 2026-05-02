<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFixedCostRequest;
use App\Http\Requests\UpdateFixedCostRequest;
use App\Http\Resources\FixedCostResource;
use App\Models\FixedCost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FixedCostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $fixedCosts = $request->user()
            ->fixedCosts()
            ->with('account')
            ->orderBy('day_of_month')
            ->orderBy('name')
            ->get();

        return response()->json([
            'fixed_costs' => FixedCostResource::collection($fixedCosts)->resolve(),
        ]);
    }

    public function store(StoreFixedCostRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $fixedCost = $user->fixedCosts()->create([
            'account_id' => $validated['account_id'],
            'name' => $validated['name'],
            'amount' => $validated['amount'],
            'day_of_month' => $validated['day_of_month'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Fixed cost created successfully.',
            'fixed_cost' => FixedCostResource::make($fixedCost)->resolve(),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $fixedCost = $this->findOwnedFixedCost($request, $id);

        return response()->json([
            'fixed_cost' => FixedCostResource::make($fixedCost)->resolve(),
        ]);
    }

    public function update(UpdateFixedCostRequest $request, int $id): JsonResponse
    {
        $fixedCost = $this->findOwnedFixedCost($request, $id);
        $validated = $request->validated();

        $fixedCost->fill([
            'account_id' => $validated['account_id'] ?? $fixedCost->account_id,
            'name' => $validated['name'] ?? $fixedCost->name,
            'amount' => $validated['amount'] ?? $fixedCost->amount,
            'day_of_month' => $validated['day_of_month'] ?? $fixedCost->day_of_month,
            'is_active' => $validated['is_active'] ?? $fixedCost->is_active,
        ]);
        $fixedCost->save();

        return response()->json([
            'message' => 'Fixed cost updated successfully.',
            'fixed_cost' => FixedCostResource::make($fixedCost->fresh())->resolve(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $fixedCost = $this->findOwnedFixedCost($request, $id);

        $fixedCost->delete();

        return response()->json([
            'message' => 'Fixed cost deleted successfully.',
        ]);
    }

    private function findOwnedFixedCost(Request $request, int $id): FixedCost
    {
        return $request->user()->fixedCosts()->findOrFail($id);
    }
}
