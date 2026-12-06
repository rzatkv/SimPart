<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;

/**
 * Admin wallet: all users' transactions + summary totals.
 */
class AdminWalletTest extends AdminTestCase
{
    private function seedWallet(): Wallet
    {
        $user = User::factory()->create(['mobile' => '09122222222']);
        $wallet = Wallet::create(['user_id' => $user->id, 'balance' => 150000]);
        WalletTransaction::create([
            'wallet_id' => $wallet->id, 'type' => 'credit', 'amount' => 200000,
            'description' => 'شارژ آزمایشی',
        ]);
        WalletTransaction::create([
            'wallet_id' => $wallet->id, 'type' => 'debit', 'amount' => 50000,
            'description' => 'خرید',
        ]);

        return $wallet;
    }

    public function test_transactions_list_includes_user_mobile(): void
    {
        $this->loginAs('admin');
        $this->seedWallet();

        $response = $this->getJson('/api/v1/admin/wallet/transactions');

        $response->assertOk();
        $this->assertSame(2, $response->json('data.meta.total'));
        $this->assertSame('09122222222', $response->json('data.data.0.user_mobile'));
    }

    public function test_transactions_filter_by_type(): void
    {
        $this->loginAs('manager');
        $this->seedWallet();

        $response = $this->getJson('/api/v1/admin/wallet/transactions?type=credit');

        $response->assertOk();
        $this->assertSame(1, $response->json('data.meta.total'));
        $this->assertSame('credit', $response->json('data.data.0.type'));
    }

    public function test_summary_totals(): void
    {
        $this->loginAs('viewer');
        $this->seedWallet();

        $response = $this->getJson('/api/v1/admin/wallet/summary');

        $response->assertOk();
        $this->assertSame(200000, $response->json('data.total_credit'));
        $this->assertSame(50000, $response->json('data.total_debit'));
        $this->assertSame(150000, $response->json('data.total_balance'));
        $this->assertSame(1, $response->json('data.wallets_count'));
        $this->assertSame(2, $response->json('data.transactions_count'));
    }
}
