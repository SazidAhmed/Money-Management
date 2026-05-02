<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Month;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()
            ->transactions()
            ->with(['lines.account', 'categories'])
            ->orderBy('date')
            ->orderBy('id');

        if ($monthId = $request->query('month_id')) {
            $query->where('month_id', $monthId);
        }

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        $transactions = $query->get();

        return response()->json([
            'transactions' => TransactionResource::collection($transactions)->resolve(),
        ]);
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $month = $this->findOwnedEditableMonth($request, (int) $validated['month_id']);

        $transaction = DB::transaction(function () use ($request, $validated, $month): Transaction {
            $transaction = $request->user()->transactions()->create([
                'month_id' => $month->id,
                'date' => $validated['date'],
                'purpose' => $validated['purpose'],
                'note' => $validated['note'] ?? null,
                'type' => $validated['type'],
            ]);

            $this->syncLines($transaction, $validated['lines'], $request->user()->accounts()->pluck('id')->all());
            $transaction->categories()->sync($this->filterOwnedCategoryIds($request, $validated['category_ids'] ?? []));

            return $transaction->load(['lines.account', 'categories']);
        });

        return response()->json([
            'message' => 'Transaction created successfully.',
            'transaction' => TransactionResource::make($transaction)->resolve(),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $transaction = $this->findOwnedTransaction($request, $id);
        $transaction->load(['lines.account', 'categories']);

        return response()->json([
            'transaction' => TransactionResource::make($transaction)->resolve(),
        ]);
    }

    public function update(UpdateTransactionRequest $request, int $id): JsonResponse
    {
        $transaction = $this->findOwnedTransaction($request, $id);
        $validated = $request->validated();
        $month = $this->findOwnedEditableMonth($request, (int) $validated['month_id']);

        $transaction = DB::transaction(function () use ($request, $transaction, $validated, $month): Transaction {
            $transaction->update([
                'month_id' => $month->id,
                'date' => $validated['date'],
                'purpose' => $validated['purpose'],
                'note' => $validated['note'] ?? null,
                'type' => $validated['type'],
            ]);

            $transaction->lines()->delete();
            $this->syncLines($transaction, $validated['lines'], $request->user()->accounts()->pluck('id')->all());
            $transaction->categories()->sync($this->filterOwnedCategoryIds($request, $validated['category_ids'] ?? []));

            return $transaction->load(['lines.account', 'categories']);
        });

        return response()->json([
            'message' => 'Transaction updated successfully.',
            'transaction' => TransactionResource::make($transaction)->resolve(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $transaction = $this->findOwnedTransaction($request, $id);

        if ($transaction->month && $transaction->month->is_closed) {
            return response()->json([
                'message' => 'Closed months cannot be edited.',
            ], 422);
        }

        $transaction->delete();

        return response()->json([
            'message' => 'Transaction deleted successfully.',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<int, int>  $ownedAccountIds
     */
    private function syncLines(Transaction $transaction, array $lines, array $ownedAccountIds): void
    {
        foreach ($lines as $line) {
            if (! in_array((int) $line['account_id'], $ownedAccountIds, true)) {
                continue;
            }

            $transaction->lines()->create([
                'account_id' => $line['account_id'],
                'amount_in' => $line['amount_in'] ?? null,
                'amount_out' => $line['amount_out'] ?? null,
                'fee' => $line['fee'] ?? null,
            ]);
        }
    }

    /**
     * @param  array<int, mixed>  $categoryIds
     * @return array<int, int>
     */
    private function filterOwnedCategoryIds(Request $request, array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        return $request->user()
            ->categories()
            ->whereIn('id', $categoryIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function findOwnedEditableMonth(Request $request, int $monthId): Month
    {
        $month = $request->user()->months()->findOrFail($monthId);

        if ($month->is_closed) {
            abort(response()->json([
                'message' => 'Closed months cannot be edited.',
            ], 422));
        }

        return $month;
    }

    private function findOwnedTransaction(Request $request, int $id): Transaction
    {
        return $request->user()->transactions()->findOrFail($id);
    }
}
