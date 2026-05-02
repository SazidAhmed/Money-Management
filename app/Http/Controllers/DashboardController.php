<?php

namespace App\Http\Controllers;

use App\Models\Month;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $monthId = $request->integer('month_id');

        $month = $monthId
            ? $user->months()->findOrFail($monthId)
            : $user->months()->orderByDesc('year')->orderByDesc('month')->first();

        if (! $month) {
            return response()->json([
                'month' => null,
                'summary' => [],
                'recent_transactions' => [],
                'today_spending' => 0,
                'total_balance' => 0,
            ]);
        }

        $summary = app(MonthController::class)->buildSummary($month)->values();
        $recentTransactions = $user->transactions()
            ->with(['lines.account', 'categories'])
            ->where('month_id', $month->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $todaySpending = (float) $user->transactions()
            ->where('month_id', $month->id)
            ->whereDate('date', now()->toDateString())
            ->where('type', 'expense')
            ->with('lines')
            ->get()
            ->flatMap->lines
            ->sum(function ($line) {
                return (float) ($line->amount_out ?? 0) + (float) ($line->fee ?? 0);
            });

        return response()->json([
            'month' => [
                'id' => $month->id,
                'year' => $month->year,
                'month' => $month->month,
                'is_closed' => (bool) $month->is_closed,
            ],
            'summary' => $summary->all(),
            'recent_transactions' => \App\Http\Resources\TransactionResource::collection($recentTransactions)->resolve(),
            'today_spending' => $todaySpending,
            'total_balance' => (float) $summary->sum('remaining_balance'),
        ]);
    }
}
