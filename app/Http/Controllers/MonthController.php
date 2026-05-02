<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReconcileMonthRequest;
use App\Http\Requests\SaveMonthBalancesRequest;
use App\Http\Requests\StoreMonthRequest;
use App\Http\Resources\MonthBalanceResource;
use App\Http\Resources\MonthResource;
use App\Models\Account;
use App\Models\Month;
use App\Models\MonthBalance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MonthController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $months = $request->user()
            ->months()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        return response()->json([
            'months' => MonthResource::collection($months)->resolve(),
        ]);
    }

    public function store(StoreMonthRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $existing = $user->months()
            ->where('year', $validated['year'])
            ->where('month', $validated['month'])
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'This month already exists.',
                'month' => MonthResource::make($existing)->resolve(),
            ], 422);
        }

        $month = DB::transaction(function () use ($user, $validated): Month {
            $month = $user->months()->create([
                'year' => $validated['year'],
                'month' => $validated['month'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $previousMonth = $user->months()
                ->where(function ($query) use ($validated): void {
                    $query->where('year', '<', $validated['year'])
                        ->orWhere(function ($subQuery) use ($validated): void {
                            $subQuery->where('year', $validated['year'])
                                ->where('month', '<', $validated['month']);
                        });
                })
                ->orderByDesc('year')
                ->orderByDesc('month')
                ->first();

            $previousSummary = $previousMonth ? $this->buildSummary($previousMonth)->keyBy('account_id') : collect();

            $accounts = $user->accounts()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            foreach ($accounts as $account) {
                $remaining = (float) ($previousSummary->get($account->id)['remaining_balance'] ?? 0);

                $month->balances()->create([
                    'account_id' => $account->id,
                    'starting_balance' => $remaining,
                ]);
            }

            return $month;
        });

        $month->load('balances.account');

        return response()->json([
            'message' => 'Month created successfully.',
            'month' => MonthResource::make($month)->resolve(),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $month = $this->findOwnedMonth($request, $id);
        $month->load('balances.account');

        return response()->json([
            'month' => MonthResource::make($month)->resolve(),
        ]);
    }

    public function balances(Request $request, int $id): JsonResponse
    {
        $month = $this->findOwnedMonth($request, $id);
        $month->load('balances.account');

        return response()->json([
            'balances' => MonthBalanceResource::collection($month->balances)->resolve(),
        ]);
    }

    public function saveBalances(SaveMonthBalancesRequest $request, int $id): JsonResponse
    {
        $month = $this->findOwnedMonth($request, $id);

        if ($month->is_closed) {
            return response()->json([
                'message' => 'Closed months cannot be edited.',
            ], 422);
        }

        $balances = $request->validated()['balances'];
        $ownedAccountIds = $request->user()->accounts()->pluck('id')->all();

        DB::transaction(function () use ($month, $balances, $ownedAccountIds): void {
            foreach ($balances as $balance) {
                if (! in_array($balance['account_id'], $ownedAccountIds, true)) {
                    continue;
                }

                MonthBalance::updateOrCreate(
                    [
                        'month_id' => $month->id,
                        'account_id' => $balance['account_id'],
                    ],
                    [
                        'starting_balance' => $balance['starting_balance'],
                    ],
                );
            }
        });

        $month->load('balances.account');

        return response()->json([
            'message' => 'Month balances saved successfully.',
            'balances' => MonthBalanceResource::collection($month->balances)->resolve(),
        ]);
    }

    public function summary(Request $request, int $id): JsonResponse
    {
        $month = $this->findOwnedMonth($request, $id);

        return response()->json([
            'summary' => $this->buildSummary($month)->values()->all(),
        ]);
    }

    public function reconcile(ReconcileMonthRequest $request, int $id): JsonResponse
    {
        $month = $this->findOwnedMonth($request, $id);

        $balances = $request->validated()['balances'];
        $ownedAccountIds = $request->user()->accounts()->pluck('id')->all();

        DB::transaction(function () use ($month, $balances, $ownedAccountIds): void {
            foreach ($balances as $balance) {
                if (! in_array($balance['account_id'], $ownedAccountIds, true)) {
                    continue;
                }

                MonthBalance::where('month_id', $month->id)
                    ->where('account_id', $balance['account_id'])
                    ->update([
                        'actual_balance' => $balance['actual_balance'],
                    ]);
            }
        });

        return response()->json([
            'message' => 'Month reconciliation saved successfully.',
            'summary' => $this->buildSummary($month->fresh())->values()->all(),
        ]);
    }

    public function close(Request $request, int $id): JsonResponse
    {
        $month = $this->findOwnedMonth($request, $id);
        $month->forceFill(['is_closed' => true])->save();

        return response()->json([
            'message' => 'Month closed successfully.',
            'month' => MonthResource::make($month->fresh())->resolve(),
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function buildSummary(Month $month): Collection
    {
        $month->loadMissing([
            'balances.account',
            'transactions.lines',
        ]);

        $lineRows = $month->transactions
            ->flatMap(fn ($transaction) => $transaction->lines->map(fn ($line) => [
                'account_id' => $line->account_id,
                'type' => $transaction->type,
                'amount_in' => (float) ($line->amount_in ?? 0),
                'amount_out' => (float) ($line->amount_out ?? 0),
                'fee' => (float) ($line->fee ?? 0),
            ]));

        return $month->balances
            ->sortBy(fn (MonthBalance $balance) => $balance->account->sort_order)
            ->map(function (MonthBalance $balance) use ($lineRows): array {
                $accountRows = $lineRows->where('account_id', $balance->account_id);
                $incoming = (float) $accountRows->sum('amount_in');
                $outgoing = (float) $accountRows->sum('amount_out');
                $fees = (float) $accountRows->sum('fee');
                $transferIn = (float) $accountRows->where('type', 'transfer')->sum('amount_in');
                $transferOut = (float) $accountRows->where('type', 'transfer')->sum('amount_out');
                $remaining = (float) $balance->starting_balance + $incoming - $outgoing - $fees;
                $actual = $balance->actual_balance !== null ? (float) $balance->actual_balance : null;

                return [
                    'account_id' => $balance->account_id,
                    'account_name' => $balance->account->name,
                    'account_color' => $balance->account->color,
                    'starting_balance' => (float) $balance->starting_balance,
                    'incoming_total' => $incoming,
                    'outgoing_total' => $outgoing,
                    'transfer_in_total' => $transferIn,
                    'transfer_out_total' => $transferOut,
                    'fee_total' => $fees,
                    'remaining_balance' => $remaining,
                    'actual_balance' => $actual,
                    'difference' => $actual !== null ? $actual - $remaining : null,
                ];
            })
            ->values();
    }

    private function findOwnedMonth(Request $request, int $id): Month
    {
        return $request->user()->months()->findOrFail($id);
    }
}
