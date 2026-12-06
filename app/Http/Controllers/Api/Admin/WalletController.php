<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin wallet: all users' transactions + summary totals.
 * Roles: admin,manager,viewer (support excluded — route).
 */
class WalletController extends AdminBaseController
{
    // ------------------------------------------------------------------
    // GET /wallet/transactions (+?type)
    // ------------------------------------------------------------------

    public function transactions(Request $request): JsonResponse
    {
        $query = WalletTransaction::query()
            ->with(['wallet.user'])
            ->latest();

        $type = $request->query('type');
        if (is_string($type) && $type !== '') {
            $query->where('type', $type);
        }

        $transactions = $query->paginate($this->perPage($request));
        $items = $transactions->getCollection()->map(fn (WalletTransaction $tx) => [
            'id' => $tx->id,
            'wallet_id' => $tx->wallet_id,
            'user_id' => $tx->wallet?->user_id,
            'user_name' => $tx->wallet?->user?->name,
            'user_mobile' => $tx->wallet?->user?->mobile,
            'type' => $tx->type,
            'amount' => (int) $tx->amount,
            'description' => $tx->description,
            'reference' => $tx->reference,
            'created_at' => $tx->created_at?->toIso8601String(),
        ])->all();

        return $this->ok($this->paginatorArray($transactions, $items));
    }

    // ------------------------------------------------------------------
    // GET /wallet/summary — totals
    // ------------------------------------------------------------------

    public function summary(): JsonResponse
    {
        return $this->ok([
            'total_credit' => (int) WalletTransaction::query()->where('type', 'credit')->sum('amount'),
            'total_debit' => (int) WalletTransaction::query()->where('type', 'debit')->sum('amount'),
            'total_balance' => (int) Wallet::query()->sum('balance'),
            'wallets_count' => (int) Wallet::query()->count(),
            'transactions_count' => (int) WalletTransaction::query()->count(),
        ]);
    }
}
