<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderAccountsRequest;
use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Http\Resources\AccountResource;
use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $accounts = $request->user()
            ->accounts()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'accounts' => AccountResource::collection($accounts)->resolve(),
        ]);
    }

    public function store(StoreAccountRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $nextSortOrder = (int) $user->accounts()->max('sort_order') + 1;

        $account = $user->accounts()->create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'color' => $validated['color'] ?? '#64748B',
            'has_fee' => $validated['has_fee'] ?? false,
            'fee_percentage' => $validated['has_fee'] ?? false ? ($validated['fee_percentage'] ?? null) : null,
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => $validated['sort_order'] ?? $nextSortOrder,
        ]);

        return response()->json([
            'message' => 'Account created successfully.',
            'account' => AccountResource::make($account)->resolve(),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $account = $this->findOwnedAccount($request, $id);

        return response()->json([
            'account' => AccountResource::make($account)->resolve(),
        ]);
    }

    public function update(UpdateAccountRequest $request, int $id): JsonResponse
    {
        $account = $this->findOwnedAccount($request, $id);
        $validated = $request->validated();

        $account->fill([
            'name' => $validated['name'] ?? $account->name,
            'type' => $validated['type'] ?? $account->type,
            'color' => $validated['color'] ?? $account->color,
            'has_fee' => $validated['has_fee'] ?? $account->has_fee,
            'fee_percentage' => array_key_exists('fee_percentage', $validated)
                ? $validated['fee_percentage']
                : $account->fee_percentage,
            'is_active' => $validated['is_active'] ?? $account->is_active,
            'sort_order' => $validated['sort_order'] ?? $account->sort_order,
        ]);
        $account->save();

        return response()->json([
            'message' => 'Account updated successfully.',
            'account' => AccountResource::make($account->fresh())->resolve(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $account = $this->findOwnedAccount($request, $id);

        if ($account->monthBalances()->exists() || $account->transactionLines()->exists()) {
            return response()->json([
                'message' => 'This account has historical data and cannot be deleted.',
            ], 422);
        }

        $account->delete();

        return response()->json([
            'message' => 'Account deleted successfully.',
        ]);
    }

    public function toggle(Request $request, int $id): JsonResponse
    {
        $account = $this->findOwnedAccount($request, $id);
        $account->forceFill([
            'is_active' => ! $account->is_active,
        ])->save();

        return response()->json([
            'message' => 'Account status updated successfully.',
            'account' => AccountResource::make($account->fresh())->resolve(),
        ]);
    }

    public function reorder(ReorderAccountsRequest $request): JsonResponse
    {
        $accountIds = $request->validated()['account_ids'];
        $user = $request->user();

        $ownedCount = $user->accounts()->whereIn('id', $accountIds)->count();
        if ($ownedCount !== count($accountIds)) {
            return response()->json([
                'message' => 'One or more accounts do not belong to the authenticated user.',
            ], 422);
        }

        DB::transaction(function () use ($accountIds, $user): void {
            foreach ($accountIds as $index => $accountId) {
                $user->accounts()
                    ->where('id', $accountId)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json([
            'message' => 'Accounts reordered successfully.',
        ]);
    }

    private function findOwnedAccount(Request $request, int $id): Account
    {
        return $request->user()->accounts()->findOrFail($id);
    }
}
