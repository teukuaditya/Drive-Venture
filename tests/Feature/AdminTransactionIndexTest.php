<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\MidtransPaymentSync;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminTransactionIndexTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_filter_transactions_by_search_and_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Transaction::create([
            'order_id' => 'ORD-FILTER-1',
            'user_id' => $user->id,
            'customer_name' => 'Budi Filter',
            'gross_amount' => 100000,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'shipping_status' => 'diproses',
        ]);
        Transaction::create([
            'order_id' => 'ORD-FILTER-2',
            'user_id' => $user->id,
            'customer_name' => 'Sari Lain',
            'gross_amount' => 200000,
            'payment_type' => 'qris',
            'transaction_status' => 'settlement',
            'shipping_status' => 'dikirim',
        ]);

        $resp = $this->actingAs($admin)->getJson('/admin/transactions?q=Budi&payment_status=pending', ['X-Requested-With' => 'XMLHttpRequest']);
        $resp->assertOk()->assertJsonStructure(['html', 'total']);
        $html = $resp->json('html');
        $this->assertStringContainsString('ORD-FILTER-1', $html);
        $this->assertStringNotContainsString('ORD-FILTER-2', $html);
    }

    public function test_admin_transactions_index_ajax_returns_json_html(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        Transaction::create([
            'order_id' => 'ORD-AJAX-1',
            'user_id' => $user->id,
            'customer_name' => 'Ajax User',
            'gross_amount' => 100000,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'shipping_status' => 'diproses',
        ]);

        $resp = $this->actingAs($admin)->getJson('/admin/transactions?q=ORD-AJAX-1', ['X-Requested-With' => 'XMLHttpRequest']);
        $resp->assertOk()->assertJsonStructure(['html', 'total']);
        $this->assertStringContainsString('ORD-AJAX-1', $resp->json('html'));
    }
}
