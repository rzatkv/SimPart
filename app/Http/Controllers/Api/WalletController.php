<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\OrderPricing;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Demo wallet — NO real payment, NO gateway, NO real money.
 *
 * The top-up endpoint adds demo credit only (the frontend panel.js topUp
 * does the same locally). Orders never charge the wallet: order
 * registration + SP- tracking only, as briefed.
 */
class WalletController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        $wallet = $this->walletFor($user);

        return $this->ok([
            'balance' => (int) $wallet->balance,
            'currency' => OrderPricing::CURRENCY,
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        $wallet = $this->walletFor($user);

        $perPage = max(1, min(50, $request->integer('per_page', 15)));

        $transactions = $wallet->transactions()->paginate($perPage);

        $items = $transactions->getCollection()->map(fn (WalletTransaction $tx) => [
            'id' => $tx->id,
            'type' => $tx->type,
            'amount' => (int) $tx->amount,
            'description' => $tx->description,
            'reference' => $tx->reference,
            'created_at' => $tx->created_at?->toIso8601String(),
        ])->all();

        return $this->ok([
            'balance' => (int) $wallet->balance,
            'currency' => OrderPricing::CURRENCY,
            'transactions' => $this->paginatorArray($transactions, $items),
        ]);
    }

    public function topUp(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        $validator = Validator::make($request->all(), [
            'amount' => ['required', 'integer', 'min:1000'],
        ], [
            'amount.required' => 'مبلغ شارژ را وارد کنید.',
            'amount.integer' => 'مبلغ شارژ معتبر نیست.',
            'amount.min' => 'مبلغ شارژ معتبر نیست؛ حداقل ۱٬۰۰۰ تومان است.',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $amount = (int) $request->input('amount');

        $result = DB::transaction(function () use ($user, $amount) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first()
                ?? Wallet::create(['user_id' => $user->id, 'balance' => 0]);

            $wallet->increment('balance', $amount);

            $tx = $wallet->transactions()->create([
                'type' => 'credit',
                'amount' => $amount,
                'description' => 'شارژ آزمایشی کیف پول',
                'reference' => null,
            ]);

            return [$wallet->fresh(), $tx];
        });

        [$wallet, $tx] = $result;

        return $this->ok([
            'balance' => (int) $wallet->balance,
            'currency' => OrderPricing::CURRENCY,
            'transaction' => [
                'id' => $tx->id,
                'type' => $tx->type,
                'amount' => (int) $tx->amount,
                'description' => $tx->description,
                'reference' => $tx->reference,
                'created_at' => $tx->created_at?->toIso8601String(),
            ],
        ]);
    }

    private function walletFor(User $user): Wallet
    {
        return Wallet::firstOrCreate(['user_id' => $user->id], ['balance' => 0]);
    }

    /** Standard Laravel paginator shape (API_SPEC.md): data/links/meta. */
    private function paginatorArray(\Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator, array $items): array
    {
        return [
            'data' => $items,
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    private function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $data], $status);
    }

    private function fail(string $code, string $message, int $status, array $fields = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];

        if ($fields !== []) {
            $error['fields'] = $fields;
        }

        return response()->json(['ok' => false, 'error' => $error], $status);
    }

    private function validationError(\Illuminate\Contracts\Validation\Validator $validator): JsonResponse
    {
        return $this->fail(
            'VALIDATION_ERROR',
            (string) $validator->errors()->first(),
            400,
            $validator->errors()->toArray()
        );
    }

    private function requireUser(Request $request): User
    {
        $user = $request->user('sanctum');

        if (! $user) {
            throw new HttpResponseException(
                $this->fail('UNAUTHENTICATED', 'برای دسترسی به این بخش وارد شوید.', 401)
            );
        }

        return $user;
    }
}
